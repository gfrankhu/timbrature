<?php
declare(strict_types=1);

namespace Tests;

use App\Auth\TagSicuro;
use App\Repo\ImpostazioniRepo;
use App\Repo\TagContatoriRepo;
use App\Timbratura\VerificaTag;

final class TagSicuroTest
{
    private const CHIAVE_ZERO = '00000000000000000000000000000000';

    /** Genera e/c come farebbe il tag (stesso schema di NXP AN12196), per provare la verifica. */
    private function tocco(string $chiaveHex, string $uidHex, int $contatore): array
    {
        $chiave = hex2bin($chiaveHex);
        $ctr = substr(pack('V', $contatore), 0, 3);
        $uid = hex2bin($uidHex);
        $e = openssl_encrypt("\xC7" . $uid . $ctr . str_repeat("\0", 5), 'aes-128-cbc', $chiave,
            OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 16));
        $sessione = TagSicuro::cmac($chiave, "\x3C\xC3\x00\x01\x00\x80" . $uid . $ctr);
        $mac = TagSicuro::cmac($sessione, '');
        $c = '';
        for ($i = 1; $i < 16; $i += 2) {
            $c .= $mac[$i];
        }
        return [strtoupper(bin2hex($e)), strtoupper(bin2hex($c))];
    }

    public function testCmacVettoriRfc4493(): void
    {
        $k = hex2bin('2b7e151628aed2a6abf7158809cf4f3c');
        Assert::uguale('bb1d6929e95937287fa37d129b756746', bin2hex(TagSicuro::cmac($k, '')));
        Assert::uguale('070a16b46b4d4144f79bdd9dd04a287c', bin2hex(TagSicuro::cmac($k, hex2bin('6bc1bee22e409f96e93d7e117393172a'))));
    }

    public function testVettoreUfficialeNxp(): void
    {
        // Esempio pubblicato da NXP (AN12196) con chiavi a zero.
        $r = TagSicuro::verifica(self::CHIAVE_ZERO, 'EF963FF7828658A599F3041510671E88', '94EED9EE65337086');
        Assert::uguale(['04DE5F1EACC040', 61], [$r['uid'] ?? null, $r['contatore'] ?? null]);
    }

    public function testToccoGeneratoDalTagEVerificato(): void
    {
        $k = bin2hex(random_bytes(16));
        [$e, $c] = $this->tocco($k, '04112233445566', 70000);
        $r = TagSicuro::verifica($k, $e, strtolower($c));
        Assert::uguale(['04112233445566', 70000], [$r['uid'], $r['contatore']]);
    }

    public function testRifiutaFirmaOChiaveSbagliata(): void
    {
        $k = bin2hex(random_bytes(16));
        [$e, $c] = $this->tocco($k, '04112233445566', 5);
        Assert::uguale(null, TagSicuro::verifica($k, $e, '0000000000000000'), 'firma alterata');
        Assert::uguale(null, TagSicuro::verifica(bin2hex(random_bytes(16)), $e, $c), 'altra chiave');
        [$e2] = $this->tocco($k, '04112233445566', 6);
        Assert::uguale(null, TagSicuro::verifica($k, $e2, $c), 'firma di un altro tocco');
    }

    public function testRifiutaIngressiMalformati(): void
    {
        $k = self::CHIAVE_ZERO;
        foreach ([['', ''], ['zz', 'yy'], ['EF963FF7828658A599F3041510671E', '94EED9EE65337086'],
                     ['EF963FF7828658A599F3041510671E88', '94EED9EE'], ['EF963FF7828658A599F3041510671E88', '94EED9EE65337086; DROP']] as [$e, $c]) {
            Assert::uguale(null, TagSicuro::verifica($k, $e, $c));
        }
        Assert::uguale(null, TagSicuro::verifica('', 'EF963FF7828658A599F3041510671E88', '94EED9EE65337086'), 'chiave assente');
        Assert::uguale(null, TagSicuro::verifica('abc', 'EF963FF7828658A599F3041510671E88', '94EED9EE65337086'), 'chiave non valida');
    }

    public function testContatoreSoloInCrescita(): void
    {
        $repo = new TagContatoriRepo(dbProva());
        $uid = '04112233445566';
        Assert::vero($repo->accetta($uid, 10, 1, '2026-12-03 08:00:00', 60), 'primo tocco');
        Assert::vero(!$repo->accetta($uid, 10, 2, '2026-12-03 08:00:30', 60), 'stesso tocco da un altro telefono');
        Assert::vero(!$repo->accetta($uid, 9, 1, '2026-12-03 08:00:30', 60), 'tocco più vecchio');
        Assert::vero($repo->accetta($uid, 11, 2, '2026-12-03 09:00:00', 60), 'tocco successivo');
    }

    public function testStessoToccoRicaricatoDalloStessoTelefono(): void
    {
        $repo = new TagContatoriRepo(dbProva());
        $uid = '04112233445566';
        Assert::vero($repo->accetta($uid, 10, 1, '2026-12-03 08:00:00', 60));
        Assert::vero($repo->accetta($uid, 10, 1, '2026-12-03 08:00:20', 60), 'ricarico entro 60 s');
        Assert::vero(!$repo->accetta($uid, 10, 1, '2026-12-03 08:05:00', 60), 'ricarico dopo 5 minuti = copia del link');
    }

    public function testChiaveGenerataUnaVolta(): void
    {
        $imp = new ImpostazioniRepo(dbProva());
        Assert::uguale('classico', $imp->tutte()['tipo_tag']);
        $k = $imp->assicuraChiaveTag();
        Assert::vero((bool) preg_match('/^[0-9a-f]{32}$/', $k));
        Assert::uguale($k, $imp->assicuraChiaveTag(), 'non si rigenera da sola');
        $nuova = $imp->rigeneraChiaveTag();
        Assert::vero($nuova !== $k && $nuova === $imp->tutte()['chiave_tag']);
    }

    private function imp(string $tipo, string $chiave = ''): array
    {
        return ['tipo_tag' => $tipo, 'chiave_tag' => $chiave, 'soglia_doppio_tocco' => '60'] + ImpostazioniRepo::DEFAULT;
    }

    public function testTagClassicoNonControllaNulla(): void
    {
        $ora = new \DateTimeImmutable('2026-12-03 08:00:00', new \DateTimeZone('UTC'));
        Assert::uguale(null, VerificaTag::controlla($this->imp('classico'), [], '', '', 1, dbProva(), $ora));
    }

    public function testTagCrittograficoAmmetteSoloTocchiFirmatiENuovi(): void
    {
        $db = dbProva();
        $k = bin2hex(random_bytes(16));
        $imp = $this->imp('crittografato', $k);
        $ora = new \DateTimeImmutable('2026-12-03 08:00:00', new \DateTimeZone('UTC'));
        [$e, $c] = $this->tocco($k, '04112233445566', 3);

        Assert::uguale(null, VerificaTag::controlla($imp, [], $e, $c, 1, $db, $ora), 'tocco valido');
        Assert::vero(VerificaTag::controlla($imp, [], $e, $c, 2, $db, $ora) !== null, 'stesso indirizzo da un altro telefono');
        Assert::vero(VerificaTag::controlla($imp, [], $e, '0000000000000000', 1, $db, $ora) !== null, 'firma falsa');
        [$e4, $c4] = $this->tocco($k, '04112233445566', 4);
        Assert::uguale(null, VerificaTag::controlla($imp, [], $e4, $c4, 2, $db, $ora), 'tocco successivo');
    }

    public function testSenzaFirmaSoloDaReteConsentita(): void
    {
        $db = dbProva();
        $imp = $this->imp('crittografato', bin2hex(random_bytes(16)));
        $ora = new \DateTimeImmutable('2026-12-03 08:00:00', new \DateTimeZone('UTC'));
        Assert::vero(VerificaTag::controlla($imp, [], '', '', 1, $db, $ora) !== null, 'QR senza reti configurate: rifiutato');
        Assert::uguale(null, VerificaTag::controlla($imp, ['93.40.1.2'], '', '', 1, $db, $ora), 'QR con reti: decide il controllo IP');
    }

    public function testToccoCifratoSaltaIlControlloReteMaIlQrNo(): void
    {
        $db = dbProva();
        \App\Contesto::impostaDb($db);
        $dip = creaDipendente($db);
        $disp = new \App\Auth\Dispositivi($db);
        $att = $disp->attiva($disp->generaCodice($dip), 'Android');
        $imp = new ImpostazioniRepo($db);
        $imp->imposta('tipo_tag', 'crittografato');
        $imp->imposta('ip_consentiti', "10.0.0.0/24\n"); // la richiesta di prova non arriva da qui
        $k = $imp->assicuraChiaveTag();
        $_COOKIE[\App\Auth\Dispositivi::COOKIE] = $att['token'];
        try {
            $_GET = [];
            Assert::uguale(403, \App\Controller\TimbraController::timbraWeb()->stato, 'QR fuori rete: rifiutato');
            Assert::uguale(0, (int) $db->uno('SELECT COUNT(*) AS n FROM timbrature')['n']);

            [$e, $c] = $this->tocco($k, '04112233445566', 1);
            $_GET = ['e' => $e, 'c' => $c];
            Assert::uguale(200, \App\Controller\TimbraController::timbraWeb()->stato, 'tag cifrato: rete ignorata');
            Assert::uguale(1, (int) $db->uno('SELECT COUNT(*) AS n FROM timbrature')['n']);
        } finally {
            $_COOKIE = [];
            $_GET = [];
            \App\Contesto::impostaDb(null);
        }
    }

    /** Percorso completo: telefono attivato, tag crittografato, tocco valido, ricaricato da un altro telefono, QR. */
    public function testControllerConTagCrittografato(): void
    {
        $db = dbProva();
        \App\Contesto::impostaDb($db);
        $dip = creaDipendente($db);
        $disp = new \App\Auth\Dispositivi($db);
        $att = $disp->attiva($disp->generaCodice($dip), 'Android');
        $imp = new ImpostazioniRepo($db);
        $imp->imposta('tipo_tag', 'crittografato');
        $k = $imp->assicuraChiaveTag();
        $_COOKIE[\App\Auth\Dispositivi::COOKIE] = $att['token'];
        try {
            [$e, $c] = $this->tocco($k, '04112233445566', 1);
            $_GET = ['e' => $e, 'c' => $c];
            $ok = \App\Controller\TimbraController::timbraWeb();
            Assert::uguale(200, $ok->stato);
            Assert::uguale(1, (int) $db->uno('SELECT COUNT(*) AS n FROM timbrature')['n']);

            $_GET = ['e' => $e, 'c' => '0000000000000000'];
            Assert::uguale(403, \App\Controller\TimbraController::timbraWeb()->stato, 'firma falsa');

            $_GET = [];
            Assert::uguale(403, \App\Controller\TimbraController::timbraWeb()->stato, 'QR senza reti consentite');
            $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer ' . $att['token'];
            Assert::uguale(403, \App\Controller\TimbraController::timbraApi()->stato, 'comando rapido senza reti consentite');
            Assert::uguale(1, (int) $db->uno('SELECT COUNT(*) AS n FROM timbrature')['n'], 'nessuna timbratura in più');
        } finally {
            $_COOKIE = [];
            $_GET = [];
            unset($_SERVER['HTTP_AUTHORIZATION']);
            \App\Contesto::impostaDb(null);
        }
    }
}
