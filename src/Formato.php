<?php
declare(strict_types=1);

namespace App;

/** Nomi italiani di giorni e mesi (senza dipendere dall'estensione intl). */
final class Formato
{
    private const GIORNI = [1 => 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato', 'domenica'];
    private const MESI = [1 => 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio',
        'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];

    public static function dataLunga(\DateTimeImmutable $d): string
    {
        return self::GIORNI[(int) $d->format('N')] . ' ' . $d->format('j') . ' ' . self::MESI[(int) $d->format('n')] . ' ' . $d->format('Y');
    }

    public static function meseAnno(int $anno, int $mese): string
    {
        return ucfirst(self::MESI[$mese]) . ' ' . $anno;
    }

    public static function giornoBreve(\DateTimeImmutable $d): string
    {
        return mb_substr(self::GIORNI[(int) $d->format('N')], 0, 3);
    }

    public static function anomalia(string $codice): string
    {
        return match ($codice) {
            'manca_uscita' => 'manca uscita',
            'giorno_vuoto' => 'nessuna timbratura',
            'assenza_in_chiusura' => 'assenza in giorno di chiusura',
            default => $codice,
        };
    }

    public static function tipoAssenza(string $tipo): string
    {
        return match ($tipo) {
            'ferie' => 'Ferie',
            'malattia' => 'Malattia',
            default => 'Altra assenza',
        };
    }

    public static function siglaAssenza(string $tipo): string
    {
        return match ($tipo) {
            'ferie' => 'F',
            'malattia' => 'M',
            default => 'A',
        };
    }

    public static function nomeGiorno(int $iso): string
    {
        return self::GIORNI[$iso];
    }
}
