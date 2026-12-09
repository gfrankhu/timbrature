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

    public function testSegnaPeriodoSaltaChiusure(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $esito = (new GestioneTimbrature($db))->segnaPeriodo($dip, '2026-12-07', '2026-12-13', 'ferie', 'Ferie natalizie', $admin);
        Assert::uguale(['segnati' => 4, 'saltati' => 3, 'con_timbrature' => 0, 'senza_orario' => false], $esito);
        $ass = (new AssenzeRepo($db))->delMese($dip, 2026, 12);
        Assert::uguale(['2026-12-07', '2026-12-09', '2026-12-10', '2026-12-11'], array_keys($ass));
        foreach ($ass as $a) {
            Assert::uguale(['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'ferie'], $a);
        }
        Assert::uguale(4, count($this->righeRegistro($db)));
    }

    public function testSegnaPeriodoACavalloDAnno(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $esito = (new GestioneTimbrature($db))->segnaPeriodo($dip, '2026-12-28', '2027-01-07', 'malattia', 'Influenza', $admin);
        Assert::uguale(['segnati' => 7, 'saltati' => 4, 'con_timbrature' => 0, 'senza_orario' => false], $esito);
        $repo = new AssenzeRepo($db);
        Assert::uguale(['2026-12-28', '2026-12-29', '2026-12-30', '2026-12-31'], array_keys($repo->delMese($dip, 2026, 12)));
        Assert::uguale(['2027-01-04', '2027-01-05', '2027-01-07'], array_keys($repo->delMese($dip, 2027, 1)));
    }

    public function testSegnaPeriodoSovrascrive(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $g = new GestioneTimbrature($db);
        $g->salvaAssenza($dip, '2026-12-09', 120, false, 'altra', 'Permesso', $admin);
        $g->segnaPeriodo($dip, '2026-12-09', '2026-12-09', 'ferie', 'Ferie', $admin);
        Assert::uguale(['2026-12-09' => ['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'ferie']], (new AssenzeRepo($db))->delMese($dip, 2026, 12));
        $reg = $this->righeRegistro($db);
        Assert::vero(str_contains((string) end($reg)['prima'], '120'));
    }

    public function testSegnaPeriodoErrori(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $g = new GestioneTimbrature($db);
        foreach ([
            ['2026-12-10', '2026-12-09', 'ferie', 'x'],
            ['2026-12-32', '2026-12-31', 'ferie', 'x'],
            ['2026-01-01', '2027-01-03', 'ferie', 'x'],
            ['2026-12-07', '2026-12-08', 'x', 'x'],
            ['2026-12-07', '2026-12-08', 'ferie', ' '],
        ] as [$dal, $al, $tipo, $nota]) {
            Assert::eccezione(\InvalidArgumentException::class, fn () => $g->segnaPeriodo($dip, $dal, $al, $tipo, $nota, $admin));
        }
        Assert::uguale(0, (int) $db->uno('SELECT COUNT(*) n FROM assenze')['n']);
    }

    public function testSegnaPeriodoSenzaOrario(): void
    {
        [$db, , $admin] = $this->prepara();
        $dip = (new \App\Repo\DipendentiRepo($db))->crea(['nome' => 'Anna', 'cognome' => 'Bianchi', 'matricola' => '8']);
        $esito = (new GestioneTimbrature($db))->segnaPeriodo($dip, '2026-12-07', '2026-12-11', 'ferie', 'Ferie', $admin);
        Assert::uguale(['segnati' => 0, 'saltati' => 5, 'con_timbrature' => 0, 'senza_orario' => true], $esito);
        Assert::uguale([], $this->righeRegistro($db));
    }

    public function testTogliPeriodo(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $g = new GestioneTimbrature($db);
        $g->segnaPeriodo($dip, '2026-12-07', '2026-12-11', 'ferie', 'Ferie', $admin);
        Assert::uguale(2, $g->togliPeriodo($dip, '2026-12-09', '2026-12-10', 'Rientrato', $admin));
        Assert::uguale(['2026-12-07', '2026-12-11'], array_keys((new AssenzeRepo($db))->delMese($dip, 2026, 12)));
    }

    public function testRegistroMostraIlTipoDiAssenza(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $g = new GestioneTimbrature($db);
        $g->salvaAssenza($dip, '2026-12-11', null, true, 'ferie', 'Ferie', $admin);
        $g->salvaAssenza($dip, '2026-12-11', null, true, 'malattia', 'Era malato', $admin);
        $ultima = $this->righeRegistro($db)[1];
        Assert::uguale('11/12/2026 giornata intera · Ferie', \App\Formato::riassuntoRegistro($ultima['prima']));
        Assert::uguale('11/12/2026 giornata intera · Malattia', \App\Formato::riassuntoRegistro($ultima['dopo']));
        Assert::uguale('—', \App\Formato::riassuntoRegistro(null));
    }

    public function testSegnaPeriodoSaltaGiorniConTimbrature(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $repo = new TimbratureRepo($db);
        $repo->inserisci($dip, '2026-12-10 07:52:00', 'nfc_qr_web', null, null, null);
        $annullata = $repo->inserisci($dip, '2026-12-11 07:52:00', 'nfc_qr_web', null, null, null);
        $repo->annulla($annullata);
        $esito = (new GestioneTimbrature($db))->segnaPeriodo($dip, '2026-12-09', '2026-12-11', 'ferie', 'Ferie', $admin);
        Assert::uguale(['segnati' => 2, 'saltati' => 0, 'con_timbrature' => 1, 'senza_orario' => false], $esito);
        Assert::uguale(['2026-12-09', '2026-12-11'], array_keys((new AssenzeRepo($db))->delMese($dip, 2026, 12)));
    }

    public function testMessaggioPeriodo(): void
    {
        $m = [\App\Controller\TimbratureController::class, 'messaggioPeriodo'];
        Assert::uguale('Segnati 4 giorni. Saltati 3 giorni non lavorativi.',
            $m(['segnati' => 4, 'saltati' => 3, 'con_timbrature' => 0, 'senza_orario' => false]));
        Assert::uguale('Segnato 1 giorno. Saltato 1 giorno con timbrature (il dipendente ha lavorato).',
            $m(['segnati' => 1, 'saltati' => 0, 'con_timbrature' => 1, 'senza_orario' => false]));
        Assert::eccezione(\InvalidArgumentException::class,
            fn () => $m(['segnati' => 0, 'saltati' => 5, 'con_timbrature' => 0, 'senza_orario' => false]));
        try {
            $m(['segnati' => 0, 'saltati' => 5, 'con_timbrature' => 0, 'senza_orario' => true]);
            Assert::vero(false);
        } catch (\InvalidArgumentException $e) {
            Assert::vero(str_contains($e->getMessage(), "orario"));
        }
    }
    public function testAssenzaUgualeNonScriveRegistro(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $g = new GestioneTimbrature($db);
        $g->salvaAssenza($dip, '2026-12-02', null, true, 'ferie', 'Ferie', $admin);
        $g->salvaAssenza($dip, '2026-12-02', null, true, 'ferie', 'Risalvata uguale', $admin);
        $g->salvaAssenza($dip, '2026-12-03', 120, false, 'altra', 'Permesso', $admin);
        $g->salvaAssenza($dip, '2026-12-03', 120, false, 'altra', 'Risalvata uguale', $admin);
        Assert::uguale(2, count($this->righeRegistro($db)));
        $g->salvaAssenza($dip, '2026-12-03', 120, false, 'malattia', 'Cambiato tipo', $admin);
        Assert::uguale(3, count($this->righeRegistro($db)));
    }

    public function testPeriodoNonRiscriveGiorniGiaUguali(): void
    {
        [$db, $dip, $admin] = $this->prepara();
        $g = new GestioneTimbrature($db);
        $g->salvaAssenza($dip, '2026-12-01', null, true, 'ferie', 'Ferie', $admin); // martedì
        $esito = $g->segnaPeriodo($dip, '2026-12-01', '2026-12-02', 'ferie', 'Ferie', $admin);
        Assert::uguale(2, $esito['segnati']);
        Assert::uguale(2, count($this->righeRegistro($db)), 'solo il 1° e il 2: il 1° ripetuto non si registra');
    }

    public function testTipiAssenzaInUnSoloPunto(): void
    {
        Assert::uguale(\App\Calcolo\ReportMese::TIPI_ASSENZA, GestioneTimbrature::TIPI_ASSENZA);
        $vista = (string) file_get_contents(APP_ROOT . '/views/admin/timbrature_mese.php');
        Assert::vero(!str_contains($vista, "['ferie', 'malattia', 'altra']"), 'la vista non deve ripetere l elenco dei tipi');
    }
}
