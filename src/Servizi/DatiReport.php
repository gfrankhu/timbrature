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
        return self::perMesi($db, $dipendente, $anno, $mese, $mese, Tempo::adesso())[$mese];
    }

    /**
     * Report dei mesi da $daMese ad $aMese dello stesso anno, con le stesse query di un mese solo.
     * @return array<int, array> indicizzato per mese
     */
    public static function perMesi(Db $db, array $dipendente, int $anno, int $daMese, int $aMese, \DateTimeImmutable $oggi): array
    {
        $id = (int) $dipendente['id'];
        $dal = sprintf('%04d-%02d-01', $anno, $daMese);
        $al = (new \DateTimeImmutable(sprintf('%04d-%02d-01', $anno, $aMese)))->format('Y-m-t');
        $tutteTimbrature = (new TimbratureRepo($db))->traDate($id, $dal, $al);
        $tutteAssenze = (new AssenzeRepo($db))->traDate($id, $dal, $al);
        $imp = (new ImpostazioniRepo($db))->tutte();
        $orari = (new OrariRepo($db))->perDipendente($id);
        $chiusure = (new ChiusureRepo($db))->date();

        $out = [];
        for ($m = $daMese; $m <= $aMese; $m++) {
            $prefisso = sprintf('%04d-%02d-', $anno, $m);
            $timbrature = array_values(array_filter(
                $tutteTimbrature,
                static fn (array $t) => str_starts_with($t['istante_locale']->format('Y-m-d'), $prefisso),
            ));
            $assenze = array_filter($tutteAssenze, static fn (string $d) => str_starts_with($d, $prefisso), ARRAY_FILTER_USE_KEY);
            $out[$m] = ReportMese::genera(
                $dipendente,
                $anno,
                $m,
                array_column($timbrature, 'istante_locale'),
                $assenze,
                $orari,
                $chiusure,
                (int) $imp['arrotondamento_passo'],
                $oggi->format('Y-m-d'),
                (int) $imp['arrotondamento_totale'],
            ) + ['timbrature' => $timbrature];
        }
        return $out;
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
