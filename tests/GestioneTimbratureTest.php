<?php
declare(strict_types=1);

namespace Tests;

use App\Repo\AmministratoriRepo;
use App\Repo\AssenzeRepo;
use App\Repo\TimbratureRepo;
use App\Timbratura\GestioneTimbrature;

final class GestioneTimbratureTest
{
    /** @return array{0:\App\Db\Db, 1:int, 2:int} */
    private function prepara(): array
    {
        $db = dbProva();
        $admin = (new AmministratoriRepo($db))->crea('admin', 'x');
        return [$db, creaDipendente($db), $admin];
    }

    private function righeRegistro(\App\Db\Db $db): array
    {
        return $db->tutti('SELECT * FROM registro_modifiche ORDER BY id');
    }

    public function testAggiuntaManualeScriveRegistro(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $id = (new GestioneTimbrature($db))->aggiungi($dip, '2026-12-02', '08:30', 'Dimenticata entrata', $admin);
        $t = (new TimbratureRepo($db))->trova($id);
        Assert::uguale('manuale', $t['fonte']);
        Assert::uguale($admin, (int) $t['creato_da_admin_id']);
        Assert::uguale('2026-12-02 07:30:00', $t['istante']);
        Assert::uguale('Dimenticata entrata', $t['nota']);
        $reg = $this->righeRegistro($db);
        Assert::uguale(1, count($reg));
        Assert::uguale('timbratura', $reg[0]['entita']);
        Assert::uguale(null, $reg[0]['prima']);
    }

    public function testNotaObbligatoria(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $g = new GestioneTimbrature($db);
        Assert::eccezione(\InvalidArgumentException::class, fn () => $g->aggiungi($dip, '2026-12-02', '08:30', '  ', $admin));
        Assert::eccezione(\InvalidArgumentException::class, fn () => $g->aggiungi($dip, '2026-12-02', '25:30', 'x', $admin));
        Assert::eccezione(\InvalidArgumentException::class, fn () => $g->aggiungi($dip, '2026-02-30', '08:30', 'x', $admin));
        Assert::uguale(0, (int) $db->uno('SELECT COUNT(*) n FROM timbrature')['n']);
    }

    public function testModificaMantieneLaData(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $repo = new TimbratureRepo($db);
        $id = $repo->inserisci($dip, '2026-12-02 07:52:00', 'nfc_qr_web', null, null, null);
        (new GestioneTimbrature($db))->modifica($id, '08:00', 'Arrotondata a mano', $admin);
        Assert::uguale('2026-12-02 07:00:00', $repo->trova($id)['istante']);
        $reg = $this->righeRegistro($db);
        Assert::vero(str_contains($reg[0]['prima'], '07:52:00'));
        Assert::vero(str_contains($reg[0]['dopo'], '07:00:00'));
    }

    public function testAnnullaNonCancella(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $repo = new TimbratureRepo($db);
        $id = $repo->inserisci($dip, '2026-12-02 07:52:00', 'nfc_qr_web', null, null, null);
        (new GestioneTimbrature($db))->annulla($id, 'Doppia', $admin);
        Assert::uguale(1, (int) $repo->trova($id)['annullata']);
        Assert::uguale([], $repo->delGiorno($dip, '2026-12-02'));
        Assert::uguale(1, count($this->righeRegistro($db)));
    }

    public function testAssenze(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $g = new GestioneTimbrature($db);
        $g->salvaAssenza($dip, '2026-12-03', 120, false, 'malattia', 'Visita medica', $admin);
        $g->salvaAssenza($dip, '2026-12-04', null, true, 'ferie', 'Assente', $admin);
        Assert::uguale([
            '2026-12-03' => ['minuti' => 120, 'giornata_intera' => false, 'tipo' => 'malattia'],
            '2026-12-04' => ['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'ferie'],
        ], (new AssenzeRepo($db))->delMese($dip, 2026, 12));
        Assert::eccezione(\InvalidArgumentException::class, fn () => $g->salvaAssenza($dip, '2026-12-05', 0, false, 'altra', 'x', $admin));
        $g->eliminaAssenza($dip, '2026-12-03', 'Errore', $admin);
        Assert::uguale(1, count((new AssenzeRepo($db))->delMese($dip, 2026, 12)));
        Assert::uguale(3, count($this->righeRegistro($db)));
    }

    public function testTipoAssenzaNonValido(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $g = new GestioneTimbrature($db);
        Assert::eccezione(\InvalidArgumentException::class, fn () => $g->salvaAssenza($dip, '2026-12-03', null, true, 'vacanza', 'x', $admin));
        Assert::uguale([], (new AssenzeRepo($db))->delMese($dip, 2026, 12));
    }
}
