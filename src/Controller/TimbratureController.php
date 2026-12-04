<?php
declare(strict_types=1);

namespace App\Controller;

use App\Contesto;
use App\Http\Richiesta;
use App\Http\Risposta;
use App\Repo\DipendentiRepo;
use App\Repo\RegistroModificheRepo;
use App\Servizi\DatiReport;
use App\Tempo;
use App\Timbratura\GestioneTimbrature;

/** Vista mensile per dipendente con correzioni e assenze. */
final class TimbratureController
{
    public static function mese(array $admin): Risposta
    {
        $db = Contesto::db();
        $dipendenti = (new DipendentiRepo($db))->tutti();
        [$anno, $mese] = DatiReport::meseDaTesto(Richiesta::get('mese'), Tempo::adesso());
        $dipId = (int) Richiesta::get('dip');
        $dip = null;
        foreach ($dipendenti as $d) {
            if ((int) $d['id'] === $dipId) {
                $dip = $d;
            }
        }
        $report = null;
        $perGiorno = [];
        if ($dip !== null) {
            $report = DatiReport::perDipendente($db, $dip, $anno, $mese);
            foreach ($report['timbrature'] as $t) {
                $perGiorno[$t['istante_locale']->format('Y-m-d')][] = $t;
            }
        }
        return Pagina::admin('admin/timbrature_mese', [
            'titolo' => 'Timbrature',
            'dipendenti' => $dipendenti,
            'dip' => $dip,
            'meseTesto' => sprintf('%04d-%02d', $anno, $mese),
            'anno' => $anno,
            'mese' => $mese,
            'report' => $report,
            'perGiorno' => $perGiorno,
            'assenze' => $report === null ? [] : (new \App\Repo\AssenzeRepo($db))->delMese((int) $dip['id'], $anno, $mese),
        ], $admin, 'timbrature');
    }

    public static function aggiungiPost(array $admin): Risposta
    {
        return self::esegui($admin, fn (GestioneTimbrature $g) => $g->aggiungi(
            (int) Richiesta::post('dip'), Richiesta::post('data'), Richiesta::post('ora'), Richiesta::post('nota'), $admin['id'],
        ), 'Timbratura aggiunta.');
    }

    public static function modificaPost(array $admin): Risposta
    {
        return self::esegui($admin, fn (GestioneTimbrature $g) => $g->modifica(
            (int) Richiesta::post('id'), Richiesta::post('ora'), Richiesta::post('nota'), $admin['id'],
        ), 'Timbratura modificata.');
    }

    public static function annullaPost(array $admin): Risposta
    {
        return self::esegui($admin, fn (GestioneTimbrature $g) => $g->annulla(
            (int) Richiesta::post('id'), Richiesta::post('nota'), $admin['id'],
        ), 'Timbratura annullata.');
    }

    public static function salvaAssenzaPost(array $admin): Risposta
    {
        $intera = isset($_POST['giornata_intera']);
        $minuti = $intera ? null : Tempo::minutiDaTesto(Richiesta::post('ore'));
        return self::esegui($admin, fn (GestioneTimbrature $g) => $g->salvaAssenza(
            (int) Richiesta::post('dip'), Richiesta::post('data'), $minuti, $intera, Richiesta::post('tipo'), Richiesta::post('nota'), $admin['id'],
        ), 'Assenza salvata.');
    }

    public static function eliminaAssenzaPost(array $admin): Risposta
    {
        return self::esegui($admin, fn (GestioneTimbrature $g) => $g->eliminaAssenza(
            (int) Richiesta::post('dip'), Richiesta::post('data'), Richiesta::post('nota'), $admin['id'],
        ), 'Assenza eliminata.');
    }

    public static function segnaPeriodoPost(array $admin): Risposta
    {
        return self::esegui($admin, fn (GestioneTimbrature $g) => $g->segnaPeriodo(
            (int) Richiesta::post('dip'), Richiesta::post('dal'), Richiesta::post('al'), Richiesta::post('tipo'), Richiesta::post('nota'), $admin['id'],
        ), self::messaggioPeriodo(...));
    }

    /**
     * Messaggio per l'esito di segnaPeriodo; se non è stato segnato nessun giorno lancia l'errore da mostrare.
     * @param array{segnati:int, saltati:int, con_timbrature:int, senza_orario:bool} $esito
     */
    public static function messaggioPeriodo(array $esito): string
    {
        $n = $esito['segnati'];
        $m = $esito['saltati'];
        $t = $esito['con_timbrature'];
        if ($n === 0) {
            throw new \InvalidArgumentException(match (true) {
                $esito['senza_orario'] => 'Nessun giorno segnato: il dipendente non ha un orario settimanale valido per questo periodo. Inseriscilo nella sua scheda.',
                $t > 0 => 'Nessun giorno segnato: in tutti i giorni lavorativi del periodo il dipendente ha timbrato.',
                default => 'Nessun giorno lavorativo nel periodo (solo sabati, domeniche, festivi o chiusure).',
            });
        }
        return ($n === 1 ? 'Segnato 1 giorno.' : "Segnati $n giorni.")
            . ($m === 0 ? '' : ($m === 1 ? ' Saltato 1 giorno non lavorativo.' : " Saltati $m giorni non lavorativi."))
            . ($t === 0 ? '' : ($t === 1 ? ' Saltato 1 giorno con timbrature' : " Saltati $t giorni con timbrature") . ' (il dipendente ha lavorato).');
    }

    public static function togliPeriodoPost(array $admin): Risposta
    {
        return self::esegui($admin, fn (GestioneTimbrature $g) => $g->togliPeriodo(
            (int) Richiesta::post('dip'), Richiesta::post('dal'), Richiesta::post('al'), Richiesta::post('nota'), $admin['id'],
        ), static fn (int $n): string => $n === 1 ? 'Tolta 1 assenza.' : "Tolte $n assenze.");
    }

    public static function registro(array $admin): Risposta
    {
        return Pagina::admin('admin/registro', [
            'titolo' => 'Registro modifiche',
            'righe' => (new RegistroModificheRepo(Contesto::db()))->ultimi(200),
        ], $admin, 'registro');
    }

    /** @param string|callable(mixed): string $ok messaggio di successo, o funzione che lo ricava dal risultato */
    private static function esegui(array $admin, callable $azione, string|\Closure $ok): Risposta
    {
        try {
            $risultato = $azione(new GestioneTimbrature(Contesto::db()));
            flash(is_string($ok) ? $ok : $ok($risultato));
        } catch (\InvalidArgumentException $e) {
            flash($e->getMessage(), 'errore');
        }
        $ritorno = '/admin/timbrature?dip=' . (int) Richiesta::post('dip') . '&mese=' . rawurlencode(Richiesta::post('mese'));
        return Risposta::redirect($ritorno);
    }
}
