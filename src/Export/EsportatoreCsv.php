<?php
declare(strict_types=1);

namespace App\Export;

use App\Formato;
use App\Tempo;

/** CSV generico, pensato per Excel in italiano: UTF-8 con BOM, separatore ';', righe CRLF. */
final class EsportatoreCsv implements Esportatore
{
    private const INTESTAZIONE = ['matricola', 'cognome', 'nome', 'data', 'timbrature', 'previste', 'lavorate',
        'ordinarie', 'straordinario', 'mancanti', 'ferie', 'malattia', 'altra_assenza', 'anomalie'];

    public function id(): string
    {
        return 'csv';
    }

    public function nome(): string
    {
        return 'CSV (Excel)';
    }

    public function estensione(): string
    {
        return 'csv';
    }

    public function mime(): string
    {
        return 'text/csv; charset=utf-8';
    }

    public function genera(array $azienda, array $reports): string
    {
        $righe = [self::riga(self::INTESTAZIONE)];
        foreach ($reports as $r) {
            $d = $r['dipendente'];
            foreach ($r['giorni'] as $data => $g) {
                $righe[] = self::riga([
                    (string) ($d['matricola'] ?? ''),
                    (string) $d['cognome'],
                    (string) $d['nome'],
                    $data,
                    implode(' ', array_map(static fn ($c) => $c[0] . '-' . $c[1], $g->coppie))
                        . ($g->spaiata !== null ? ($g->coppie ? ' ' : '') . $g->spaiata . '-?' : ''),
                    Tempo::formatoOre($g->previsti),
                    Tempo::formatoOre($g->lavorati),
                    Tempo::formatoOre($g->ordinari),
                    Tempo::formatoOre($g->straordinari),
                    Tempo::formatoOre($g->mancanti),
                    Tempo::formatoOre($g->assenzaDi('ferie')),
                    Tempo::formatoOre($g->assenzaDi('malattia')),
                    Tempo::formatoOre($g->assenzaDi('altra')),
                    implode(', ', array_map([Formato::class, 'anomalia'], $g->anomalie)),
                ]);
            }
        }
        return "\xEF\xBB\xBF" . implode("\r\n", $righe) . "\r\n";
    }

    /** @param list<string> $campi */
    private static function riga(array $campi): string
    {
        return implode(';', array_map(static function (string $c): string {
            // Evita che Excel interpreti un campo come formula.
            if ($c !== '' && in_array($c[0], ['=', '+', '-', '@'], true) && !preg_match('/^-?\d/', $c)) {
                $c = "'" . $c;
            }
            return preg_match('/[;"\r\n]/', $c) ? '"' . str_replace('"', '""', $c) . '"' : $c;
        }, $campi));
    }
}
