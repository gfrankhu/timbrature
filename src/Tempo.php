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
}
