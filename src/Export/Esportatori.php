<?php
declare(strict_types=1);

namespace App\Export;

/** Elenco dei formati disponibili. I nuovi tracciati si aggiungono qui. */
final class Esportatori
{
    /** @return array<string, Esportatore> */
    public static function tutti(): array
    {
        $out = [];
        foreach ([new EsportatorePdf(), new EsportatoreCsv()] as $e) {
            $out[$e->id()] = $e;
        }
        return $out;
    }
}
