<?php
declare(strict_types=1);

namespace Tests;

use App\Auth\Dispositivi;
use App\Auth\Token;
use App\Repo\ImpostazioniRepo;
use App\Timbratura\ServizioTimbratura;

final class TimbraturaTest
{
    private function contaTimbrature(\App\Db\Db $db): int
    {
        return (int) $db->uno('SELECT COUNT(*) AS n FROM timbrature')['n'];
    }

    public function testToken(): void
    {
        $t = Token::nuovo();
        Assert::vero((bool) preg_match('/^[0-9a-f]{64}$/', $t));
        Assert::vero($t !== Token::nuovo());
        Assert::uguale(hash('sha256', $t), Token::hash($t));
    }

    public function testAttivazioneETimbratura(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        $disp = new Dispositivi($db);
        $codice = $disp->generaCodice($dip);
        $att = $disp->attiva($codice, 'iPhone');
        Assert::uguale($dip, (int) $att['dipendente']['id']);
        Assert::uguale(null, $disp->attiva($codice, 'iPhone'), 'codice monouso');

        $ric = $disp->riconosci($att['token']);
        Assert::uguale($dip, (int) $ric['dipendente']['id']);

        $s = new ServizioTimbratura($db);
        $r1 = $s->timbra($ric['dispositivo'], $ric['dipendente'], 'nfc_qr_web', '1.2.3.4', t('08:52'));
        Assert::uguale(['esito' => 'registra', 'verso' => 'E', 'ora' => '08:52', 'nome' => 'Mario'], $r1);
        $r2 = $s->timbra($ric['dispositivo'], $ric['dipendente'], 'shortcut', '1.2.3.4', t('12:52'));
        Assert::uguale('U', $r2['verso']);
        Assert::uguale(2, $this->contaTimbrature($db));
        Assert::uguale('shortcut', $db->uno('SELECT fonte FROM timbrature ORDER BY id DESC LIMIT 1')['fonte']);
        Assert::uguale('2026-12-02 07:52:00', $db->uno('SELECT istante FROM timbrature ORDER BY id LIMIT 1')['istante']);
    }

    public function testTokenRevocatoNonRegistra(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        $disp = new Dispositivi($db);
        $vecchio = $disp->attiva($disp->generaCodice($dip), 'A')['token'];
        $disp->attiva($disp->generaCodice($dip), 'B');
        Assert::uguale(null, $disp->riconosci($vecchio));
        Assert::uguale(null, $disp->riconosci('token-inventato'));
        Assert::uguale(0, $this->contaTimbrature($db));
    }

    public function testTokenNulloOVuoto(): void
    {
        $db = dbProva();
        $disp = new Dispositivi($db);
        Assert::uguale(null, $disp->riconosci(null));
        Assert::uguale(null, $disp->riconosci(''));
    }

    public function testDuplicataNonInserisce(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        $disp = new Dispositivi($db);
        $ric = $disp->riconosci($disp->attiva($disp->generaCodice($dip), 'A')['token']);
        $s = new ServizioTimbratura($db);
        $s->timbra($ric['dispositivo'], $ric['dipendente'], 'nfc_qr_web', 'x', new \DateTimeImmutable('2026-12-02 08:52:00'));
        $r = $s->timbra($ric['dispositivo'], $ric['dipendente'], 'nfc_qr_web', 'x', new \DateTimeImmutable('2026-12-02 08:52:40'));
        Assert::uguale(['esito' => 'duplicata', 'verso' => 'E', 'ora' => '08:52', 'nome' => 'Mario'], $r);
        Assert::uguale(1, $this->contaTimbrature($db));
    }

    public function testIpNonConsentitoNonInserisce(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        (new ImpostazioniRepo($db))->imposta('ip_consentiti', "10.0.0.0/24\n");
        $disp = new Dispositivi($db);
        $ric = $disp->riconosci($disp->attiva($disp->generaCodice($dip), 'A')['token']);
        $s = new ServizioTimbratura($db);
        Assert::uguale('ip_non_consentito', $s->timbra($ric['dispositivo'], $ric['dipendente'], 'nfc_qr_web', '8.8.8.8', t('08:00'))['esito']);
        Assert::uguale('registra', $s->timbra($ric['dispositivo'], $ric['dipendente'], 'nfc_qr_web', '10.0.0.9', t('08:00'))['esito']);
        Assert::uguale(1, $this->contaTimbrature($db));
    }

    public function testSenzaControlloReteIgnoraLeReti(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db);
        (new ImpostazioniRepo($db))->imposta('ip_consentiti', "10.0.0.0/24\n");
        $disp = new Dispositivi($db);
        $ric = $disp->riconosci($disp->attiva($disp->generaCodice($dip), 'A')['token']);
        $s = new ServizioTimbratura($db);
        Assert::uguale('registra', $s->timbra($ric['dispositivo'], $ric['dipendente'], 'nfc_qr_web', '8.8.8.8', t('08:00'), false)['esito']);
        Assert::uguale(1, $this->contaTimbrature($db));
    }
}
