<?php
declare(strict_types=1);

namespace App\Servizi;

use App\Calcolo\ReportMese;
use App\Db\Db;
use App\Repo\AssenzeRepo;
use App\Repo\ChiusureRepo;
use App\Repo\DipendentiRepo;
use App\Repo\ImpostazioniRepo;
use App\Repo\OrariRepo;
use App\Repo\TimbratureRepo;
use App\Tempo;

/** Raccoglie dal database i dati per ReportMese. */
final class DatiReport
{
    public static function perDipendente(Db $db, array $dipendente, int $anno, int $mese): array
    {
        $id = (int) $dipendente['id'];
        $timbrature = (new TimbratureRepo($db))->delMese($id, $anno, $mese);
        $imp = (new ImpostazioniRepo($db))->tutte();
        return ReportMese::genera(
            $dipendente,
            $anno,
            $mese,
            array_column($timbrature, 'istante_locale'),
            (new AssenzeRepo($db))->delMese($id, $anno, $mese),
            (new OrariRepo($db))->perDipendente($id),
            (new ChiusureRepo($db))->date(),
            (int) $imp['arrotondamento_passo'],
            Tempo::adesso()->format('Y-m-d'),
            (int) $imp['arrotondamento_totale'],
        ) + ['timbrature' => $timbrature];
    }

    /** Report di tutti i dipendenti attivi più i cessati con timbrature nel mese, per cognome. */
    public static function perMese(Db $db, int $anno, int $mese): array
    {
        $out = [];
        foreach ((new DipendentiRepo($db))->tutti() as $d) {
            $r = self::perDipendente($db, $d, $anno, $mese);
            if ((int) $d['attivo'] || $r['timbrature'] !== []) {
                $out[] = $r;
            }
        }
        return $out;
    }

    /** 'YYYY-MM' valido oppure il mese corrente. @return array{0:int,1:int} */
    public static function meseDaTesto(string $s, \DateTimeImmutable $adesso): array
    {
        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $s, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }
        return [(int) $adesso->format('Y'), (int) $adesso->format('n')];
    }
}
