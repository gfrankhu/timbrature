<?php
declare(strict_types=1);

namespace App\Servizi;

use App\Db\Db;

/** Ferie usate da un dipendente: nel mese di $oggi e da gennaio a fine del mese di $oggi (comprese quelle già segnate). */
final class FerieUsate
{
    /** @return array{mese_giorni:int, mese_minuti:int, anno_giorni:int, anno_minuti:int} */
    public static function calcola(Db $db, array $dipendente, \DateTimeImmutable $oggi): array
    {
        $anno = (int) $oggi->format('Y');
        $meseCorrente = (int) $oggi->format('n');
        $out = ['mese_giorni' => 0, 'mese_minuti' => 0, 'anno_giorni' => 0, 'anno_minuti' => 0];
        foreach (DatiReport::perMesi($db, $dipendente, $anno, 1, $meseCorrente, $oggi) as $m => $report) {
            $t = $report['totali'];
            $out['anno_giorni'] += $t['giorni_ferie'];
            $out['anno_minuti'] += $t['ferie'];
            if ($m === $meseCorrente) {
                $out['mese_giorni'] = $t['giorni_ferie'];
                $out['mese_minuti'] = $t['ferie'];
            }
        }
        return $out;
    }
}
