<?php
declare(strict_types=1);

namespace App;

/** Conversioni tra UTC (database) e ora locale Europe/Rome (applicazione). */
final class Tempo
{
    public const FUSO = 'Europe/Rome';
    private const FORMATO = 'Y-m-d H:i:s';

    public static function locale(): \DateTimeZone
    {
        return new \DateTimeZone(self::FUSO);
    }

    public static function utc(): \DateTimeZone
    {
        return new \DateTimeZone('UTC');
    }

    public static function adesso(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', self::locale());
    }

    public static function daUtc(string $utc): \DateTimeImmutable
    {
        return (new \DateTimeImmutable($utc, self::utc()))->setTimezone(self::locale());
    }

    public static function aUtc(\DateTimeImmutable $t): string
    {
        return $t->setTimezone(self::utc())->format(self::FORMATO);
    }

    /** @return array{0:string,1:string} inizio incluso, fine esclusa, in UTC */
    public static function intervalloGiornoUtc(string $data): array
    {
        $inizio = new \DateTimeImmutable($data . ' 00:00:00', self::locale());
        return [self::aUtc($inizio), self::aUtc($inizio->modify('+1 day'))];
    }

    public static function minutoDelGiorno(\DateTimeImmutable $t): int
    {
        return (int) $t->format('G') * 60 + (int) $t->format('i');
    }

    /** 494 → '8:14' */
    public static function formatoOre(int $minuti): string
    {
        $segno = $minuti < 0 ? '-' : '';
        $minuti = abs($minuti);
        return sprintf('%s%d:%02d', $segno, intdiv($minuti, 60), $minuti % 60);
    }

    /** Durata scritta come '8:30' o '8' (ore intere), massimo 24 ore. Vuoto = 0. Non valida = null. */
    public static function minutiDaTesto(string $testo): ?int
    {
        $testo = trim($testo);
        if ($testo === '') {
            return 0;
        }
        if (!preg_match('/^(\d{1,2})(?::(\d{2}))?$/', $testo, $m)) {
            return null;
        }
        $ore = (int) $m[1];
        $min = isset($m[2]) ? (int) $m[2] : 0;
        if ($min > 59 || $ore * 60 + $min > 24 * 60) {
            return null;
        }
        return $ore * 60 + $min;
    }
}
