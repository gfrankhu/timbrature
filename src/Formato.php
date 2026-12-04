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

    /** Testo breve di una riga "prima"/"dopo" del registro modifiche (JSON della riga salvata). */
    public static function riassuntoRegistro(?string $json): string
    {
        if ($json === null) {
            return '—';
        }
        $v = json_decode($json, true) ?: [];
        if (isset($v['istante'])) {
            $s = Tempo::daUtc($v['istante'])->format('d/m/Y H:i');
            return !empty($v['annullata']) ? "$s (annullata)" : $s;
        }
        if (isset($v['data'])) {
            return (new \DateTimeImmutable($v['data']))->format('d/m/Y') . ' '
                . (!empty($v['giornata_intera']) ? 'giornata intera' : Tempo::formatoOre((int) $v['minuti']))
                . (isset($v['tipo']) ? ' · ' . self::tipoAssenza((string) $v['tipo']) : '');
        }
        return '';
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
