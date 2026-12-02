<?php
declare(strict_types=1);

namespace App\Controller;

use App\Contesto;
use App\Http\Risposta;
use App\Repo\DipendentiRepo;
use App\Repo\TimbratureRepo;
use App\Servizi\DatiReport;
use App\Tempo;

/** Pagina iniziale dell'amministrazione: chi è in ufficio, timbrature di oggi, anomalie del mese. */
final class OggiController
{
    public static function mostra(array $admin): Risposta
    {
        $db = Contesto::db();
        $adesso = Tempo::adesso();
        $oggi = $adesso->format('Y-m-d');
        $repoT = new TimbratureRepo($db);

        $presenti = [];
        $righe = [];
        $anomalie = [];
        foreach ((new DipendentiRepo($db))->tutti(true) as $d) {
            $orari = array_column($repoT->delGiorno((int) $d['id'], $oggi), 'istante_locale');
            if (count($orari) % 2 === 1) {
                $presenti[] = ['dipendente' => $d, 'dalle' => end($orari)];
            }
            foreach ($orari as $i => $t) {
                $righe[] = ['dipendente' => $d, 'ora' => $t, 'verso' => $i % 2 === 0 ? 'Entrata' : 'Uscita'];
            }
            $r = DatiReport::perDipendente($db, $d, (int) $adesso->format('Y'), (int) $adesso->format('n'));
            foreach ($r['giorni'] as $data => $esito) {
                foreach ($esito->anomalie as $codice) {
                    $anomalie[] = ['dipendente' => $d, 'data' => $data, 'codice' => $codice];
                }
            }
        }
        usort($righe, static fn ($a, $b) => $b['ora'] <=> $a['ora']);

        return Pagina::admin('admin/oggi', [
            'titolo' => 'Oggi',
            'adesso' => $adesso,
            'meseTesto' => $adesso->format('Y-m'),
            'presenti' => $presenti,
            'righe' => $righe,
            'anomalie' => $anomalie,
        ], $admin, 'oggi');
    }
}
