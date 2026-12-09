<?php
declare(strict_types=1);

namespace Tests;

use App\Db\Migratore;
use App\Repo\AmministratoriRepo;
use App\Repo\AssenzeRepo;
use App\Repo\ChiusureRepo;
use App\Repo\CodiciAttivazioneRepo;
use App\Repo\DispositiviRepo;
use App\Repo\ImpostazioniRepo;
use App\Repo\OrariRepo;
use App\Repo\TimbratureRepo;

final class DbTest
{
    public function testMigrazioniIdempotenti(): void
    {
        $db = dbProva();
        Assert::uguale([], Migratore::applica($db, APP_ROOT . '/migrations'));
        Assert::vero(count($db->tutti('SHOW TABLES')) >= 12);
    }

    public function testCodiceAttivazioneMonouso(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        $repo = new CodiciAttivazioneRepo($db);
        $repo->crea($dip, str_repeat('a', 64), '2026-12-03 10:00:00');
        Assert::uguale($dip, $repo->consuma(str_repeat('a', 64), '2026-12-02 10:00:00'));
        Assert::uguale(null, $repo->consuma(str_repeat('a', 64), '2026-12-02 10:01:00'), 'secondo uso');
        $repo->crea($dip, str_repeat('b', 64), '2026-12-03 10:00:00');
        Assert::uguale(null, $repo->consuma(str_repeat('b', 64), '2026-12-03 10:00:01'), 'scaduto');
    }

    public function testNuovoDispositivoRevocaIlPrecedente(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        $repo = new DispositiviRepo($db);
        $primo = $repo->crea($dip, str_repeat('1', 64), 'UA1');
        Assert::uguale($primo, $repo->attivoPerHash(str_repeat('1', 64))['id']);
        $secondo = $repo->crea($dip, str_repeat('2', 64), 'UA2');
        Assert::uguale(null, $repo->attivoPerHash(str_repeat('1', 64)));
        Assert::uguale($secondo, $repo->attivoPerDipendente($dip)['id']);
    }

    public function testDispositivoDiDipendenteCessatoNonValido(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        (new DispositiviRepo($db))->crea($dip, str_repeat('1', 64), 'UA');
        (new \App\Repo\DipendentiRepo($db))->aggiorna($dip, ['attivo' => 0]);
        Assert::uguale(null, (new DispositiviRepo($db))->attivoPerHash(str_repeat('1', 64)));
    }

    public function testTimbratureDelGiornoUsaGiornoLocale(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        $repo = new TimbratureRepo($db);
        $repo->inserisci($dip, '2026-12-01 23:30:00', 'nfc_qr_web', null, null, null); // 00:30 del 2 dicembre
        $repo->inserisci($dip, '2026-12-01 22:59:00', 'nfc_qr_web', null, null, null); // 23:59 del 1 dicembre
        $giorno = $repo->delGiorno($dip, '2026-12-02');
        Assert::uguale(1, count($giorno));
        Assert::uguale('00:30', $giorno[0]['istante_locale']->format('H:i'));
        Assert::uguale(2, count($repo->delMese($dip, 2026, 12)));
    }

    public function testAnnullataEsclusa(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        $repo = new TimbratureRepo($db);
        $id = $repo->inserisci($dip, '2026-12-02 08:00:00', 'nfc_qr_web', null, null, null);
        $repo->annulla($id);
        Assert::uguale([], $repo->delGiorno($dip, '2026-12-02'));
        Assert::uguale(1, (int) $repo->trova($id)['annullata']);
    }

    public function testUltimoAdminNonEliminabile(): void
    {
        $db = dbProva();
        $repo = new AmministratoriRepo($db);
        $a = $repo->crea('admin', password_hash('x', PASSWORD_DEFAULT));
        Assert::eccezione(\RuntimeException::class, fn () => $repo->elimina($a));
        $b = $repo->crea('altro', password_hash('x', PASSWORD_DEFAULT));
        $repo->elimina($a);
        Assert::uguale(1, count($repo->tutti()));
        Assert::uguale($b, (int) $repo->perUsername('altro')['id']);
    }

    public function testOrariAssenzeImpostazioniChiusure(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        (new OrariRepo($db))->salva($dip, '2026-12-16', [1 => 240, 2 => 240, 3 => 240, 4 => 240, 5 => 240, 6 => 0, 7 => 0]);
        $orari = (new OrariRepo($db))->perDipendente($dip);
        Assert::uguale(2, count($orari));
        Assert::uguale(['dal' => '2026-12-16', 'minuti' => [1 => 240, 2 => 240, 3 => 240, 4 => 240, 5 => 240, 6 => 0, 7 => 0]], $orari[1]);

        $ass = new AssenzeRepo($db);
        $ass->salva($dip, '2026-12-02', 120, false, 'altra');
        $ass->salva($dip, '2026-12-02', 0, true, 'ferie'); // sovrascrive
        Assert::uguale(['2026-12-02' => ['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'ferie']], $ass->delMese($dip, 2026, 12));

        $imp = new ImpostazioniRepo($db);
        Assert::uguale('60', $imp->tutte()['soglia_doppio_tocco']);
        $imp->imposta('arrotondamento_passo', '15');
        Assert::uguale('15', $imp->tutte()['arrotondamento_passo']);

        $ch = new ChiusureRepo($db);
        $ch->aggiungi('2026-08-14', 'Ponte');
        Assert::uguale(['2026-08-14'], $ch->date());
    }

    public function testMigrazioniAspettanoIlLock(): void
    {
        $db = dbProva();
        $altra = \App\Db\Db::da(require APP_ROOT . '/tests/db.local.php');
        Assert::uguale(1, (int) $altra->uno("SELECT GET_LOCK('timbrature_migrazioni', 0) AS l")['l']);
        try {
            Assert::eccezione(\RuntimeException::class, fn () => Migratore::applica($db, APP_ROOT . '/migrations', 1));
        } finally {
            $altra->query("SELECT RELEASE_LOCK('timbrature_migrazioni')");
        }
        Assert::uguale([], Migratore::applica($db, APP_ROOT . '/migrations', 1));
    }
}
