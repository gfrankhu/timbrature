<?php
declare(strict_types=1);

namespace App\Calcolo;

use App\Tempo;

/** Calcolo puro delle ore di un singolo giorno (spec §8). */
final class CalcoloGiorno
{
    public const MANCA_USCITA = 'manca_uscita';
    public const GIORNO_VUOTO = 'giorno_vuoto';
    public const ASSENZA_IN_CHIUSURA = 'assenza_in_chiusura';

    /**
     * @param list<\DateTimeImmutable> $timbrature orari locali dello stesso giorno, ordine qualsiasi
     * @param int $passoArrotondamento 0 = disattivo, altrimenti minuti (5/10/15/30): entrata per eccesso, uscita per difetto
     * @param int $passoTotale 0 = disattivo, altrimenti il totale lavorato del giorno è portato per difetto a questo passo
     */
    public static function calcola(
        array $timbrature,
        int $minutiPrevisti,
        ?int $minutiAssenza,
        bool $assenzaGiornataIntera,
        int $passoArrotondamento,
        int $passoTotale = 0,
        string $tipoAssenza = 'altra',
    ): EsitoGiorno {
        usort($timbrature, static fn ($a, $b) => $a <=> $b);

        $coppie = [];
        $lavorati = 0;
        $n = count($timbrature);
        for ($i = 0; $i + 1 < $n; $i += 2) {
            $in = Tempo::minutoDelGiorno($timbrature[$i]);
            $out = Tempo::minutoDelGiorno($timbrature[$i + 1]);
            if ($passoArrotondamento > 0) {
                $in = (int) (ceil($in / $passoArrotondamento) * $passoArrotondamento);
                $out = intdiv($out, $passoArrotondamento) * $passoArrotondamento;
            }
            $lavorati += max(0, $out - $in);
            $coppie[] = [$timbrature[$i]->format('H:i'), $timbrature[$i + 1]->format('H:i')];
        }
        if ($passoTotale > 0) {
            $lavorati = intdiv($lavorati, $passoTotale) * $passoTotale;
        }
        $spaiata = $n % 2 === 1 ? $timbrature[$n - 1]->format('H:i') : null;

        $assenza = $assenzaGiornataIntera ? $minutiPrevisti : max(0, (int) $minutiAssenza);
        $dovuti = max(0, $minutiPrevisti - $assenza);
        $ordinari = min($lavorati, $dovuti);

        $anomalie = [];
        if ($spaiata !== null) {
            $anomalie[] = self::MANCA_USCITA;
        }
        if ($minutiPrevisti > 0 && $n === 0 && $assenza === 0) {
            $anomalie[] = self::GIORNO_VUOTO;
        }
        if ($minutiPrevisti === 0 && $assenza > 0) {
            $anomalie[] = self::ASSENZA_IN_CHIUSURA;
        }

        return new EsitoGiorno(
            previsti: $minutiPrevisti,
            assenza: $assenza,
            dovuti: $dovuti,
            lavorati: $lavorati,
            ordinari: $ordinari,
            straordinari: $lavorati - $ordinari,
            mancanti: max(0, $dovuti - $lavorati),
            coppie: $coppie,
            spaiata: $spaiata,
            anomalie: $anomalie,
            tipoAssenza: $assenza > 0 ? $tipoAssenza : null,
        );
    }
}
