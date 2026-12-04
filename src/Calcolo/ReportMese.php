<?php
declare(strict_types=1);

namespace App\Calcolo;

/** Aggrega i giorni di un dipendente in un mese. */
final class ReportMese
{
    private const CAMPI_TOTALI = ['previsti', 'assenza', 'dovuti', 'lavorati', 'ordinari', 'straordinari', 'mancanti'];
    /** Totali separati per tipo di assenza (minuti); 'giorni_ferie' conta le giornate intere di ferie. */
    public const TIPI_ASSENZA = ['ferie', 'malattia', 'altra'];

    /**
     * @param array $dipendente riga DB (id, nome, cognome, matricola)
     * @param list<\DateTimeImmutable> $timbrature orari locali del mese, non annullate
     * @param array<string, array{minuti:int, giornata_intera:bool, tipo?:string}> $assenze per data
     * @param list<array{dal:string, minuti:array<int,int>}> $orari
     * @param list<string> $chiusureExtra
     * @param int $passoTotale 0 = disattivo; altrimenti il totale lavorato di ogni giorno scende al multiplo inferiore
     * @param ?string $oggi 'Y-m-d': da questo giorno in poi (giornata in corso e futuro) niente anomalie né ore mancanti
     * @return array{dipendente:array, anno:int, mese:int, giorni:array<string,EsitoGiorno>, totali:array<string,int>}
     */
    public static function genera(
        array $dipendente,
        int $anno,
        int $mese,
        array $timbrature,
        array $assenze,
        array $orari,
        array $chiusureExtra,
        int $passo,
        ?string $oggi = null,
        int $passoTotale = 0,
    ): array {
        $perGiorno = [];
        foreach ($timbrature as $t) {
            $perGiorno[$t->format('Y-m-d')][] = $t;
        }

        $totali = array_fill_keys(self::CAMPI_TOTALI, 0)
            + array_fill_keys(self::TIPI_ASSENZA, 0) + ['giorni_ferie' => 0, 'anomalie' => 0];
        $giorni = [];
        $giorniNelMese = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $anno, $mese)))->format('t');
        for ($g = 1; $g <= $giorniNelMese; $g++) {
            $data = sprintf('%04d-%02d-%02d', $anno, $mese, $g);
            $assenza = $assenze[$data] ?? null;
            $esito = CalcoloGiorno::calcola(
                $perGiorno[$data] ?? [],
                self::minutiPrevisti($data, $orari, $chiusureExtra),
                $assenza['minuti'] ?? null,
                (bool) ($assenza['giornata_intera'] ?? false),
                $passo,
                $passoTotale,
                $assenza['tipo'] ?? 'altra',
            );
            if ($oggi !== null && $data >= $oggi) {
                $esito = self::nonConcluso($esito);
            }
            $giorni[$data] = $esito;
            foreach (self::CAMPI_TOTALI as $campo) {
                $totali[$campo] += $esito->$campo;
            }
            foreach (self::TIPI_ASSENZA as $tipo) {
                $totali[$tipo] += $esito->assenzaDi($tipo);
            }
            if ($esito->previsti > 0 && $esito->tipoAssenza === 'ferie' && ($assenza['giornata_intera'] ?? false)) {
                $totali['giorni_ferie']++;
            }
            $totali['anomalie'] += count($esito->anomalie);
        }

        return ['dipendente' => $dipendente, 'anno' => $anno, 'mese' => $mese, 'giorni' => $giorni, 'totali' => $totali];
    }

    /** Giornata non ancora conclusa: le ore mancanti e le anomalie non sono ancora definitive. */
    private static function nonConcluso(EsitoGiorno $e): EsitoGiorno
    {
        return new EsitoGiorno(
            $e->previsti, $e->assenza, $e->dovuti, $e->lavorati, $e->ordinari,
            $e->straordinari, 0, $e->coppie, $e->spaiata, [], $e->tipoAssenza,
        );
    }

    /** @param list<array{dal:string, minuti:array<int,int>}> $orari */
    public static function minutiPrevisti(string $data, array $orari, array $chiusureExtra): int
    {
        if (Festivita::isChiusura($data, $chiusureExtra)) {
            return 0;
        }
        $valido = null;
        foreach ($orari as $o) {
            if ($o['dal'] <= $data && ($valido === null || $o['dal'] > $valido['dal'])) {
                $valido = $o;
            }
        }
        if ($valido === null) {
            return 0;
        }
        $giornoSettimana = (int) (new \DateTimeImmutable($data))->format('N');
        return (int) ($valido['minuti'][$giornoSettimana] ?? 0);
    }
}

