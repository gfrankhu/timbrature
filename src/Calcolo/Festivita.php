<?php
declare(strict_types=1);

namespace App\Calcolo;

/** Festività nazionali italiane e chiusure aziendali. */
final class Festivita
{
    /** @return array<string,string> 'Y-m-d' => nome */
    public static function nazionali(int $anno): array
    {
        $pasqua = self::pasqua($anno);
        $f = [
            "$anno-01-01" => 'Capodanno',
            "$anno-01-06" => 'Epifania',
            $pasqua->format('Y-m-d') => 'Pasqua',
            $pasqua->modify('+1 day')->format('Y-m-d') => "Lunedì dell'Angelo",
            "$anno-04-25" => 'Festa della Liberazione',
            "$anno-05-01" => 'Festa del Lavoro',
            "$anno-06-02" => 'Festa della Repubblica',
            "$anno-08-15" => 'Ferragosto',
            "$anno-11-01" => 'Ognissanti',
            "$anno-12-08" => 'Immacolata Concezione',
            "$anno-12-25" => 'Natale',
            "$anno-12-26" => 'Santo Stefano',
        ];
        ksort($f);
        return $f;
    }

    /** @param list<string> $chiusureExtra date 'Y-m-d' */
    public static function isChiusura(string $data, array $chiusureExtra): bool
    {
        return in_array($data, $chiusureExtra, true)
            || isset(self::nazionali((int) substr($data, 0, 4))[$data]);
    }

    /** Pasqua gregoriana (algoritmo di Meeus/Jones/Butcher), senza ext-calendar. */
    private static function pasqua(int $anno): \DateTimeImmutable
    {
        $a = $anno % 19;
        $b = intdiv($anno, 100);
        $c = $anno % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mese = intdiv($h + $l - 7 * $m + 114, 31);
        $giorno = (($h + $l - 7 * $m + 114) % 31) + 1;
        return new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $anno, $mese, $giorno));
    }
}
