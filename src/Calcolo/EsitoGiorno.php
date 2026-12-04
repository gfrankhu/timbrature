<?php
declare(strict_types=1);

namespace App\Calcolo;

/** Risultato del calcolo di un giorno. Tutti i valori sono in minuti. */
final class EsitoGiorno
{
    /**
     * @param list<array{0:string,1:string}> $coppie orari originali 'H:i'
     * @param list<string> $anomalie codici anomalia
     */
    public function __construct(
        public readonly int $previsti,
        public readonly int $assenza,
        public readonly int $dovuti,
        public readonly int $lavorati,
        public readonly int $ordinari,
        public readonly int $straordinari,
        public readonly int $mancanti,
        public readonly array $coppie,
        public readonly ?string $spaiata,
        public readonly array $anomalie,
        public readonly ?string $tipoAssenza = null,
    ) {
    }

    /** Minuti di assenza del tipo indicato ('ferie', 'malattia', 'altra'), 0 se il giorno ha un altro tipo. */
    public function assenzaDi(string $tipo): int
    {
        return $this->tipoAssenza === $tipo ? $this->assenza : 0;
    }
}
