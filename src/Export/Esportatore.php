<?php
declare(strict_types=1);

namespace App\Export;

/**
 * Formato di esportazione del mese. Per aggiungere un tracciato (es. per il software paghe)
 * crea una nuova classe che implementa questa interfaccia e registrala in Esportatori::tutti().
 */
interface Esportatore
{
    /** Identificativo usato nell'URL, es. 'csv'. */
    public function id(): string;

    /** Nome mostrato sul pulsante di download. */
    public function nome(): string;

    public function estensione(): string;

    public function mime(): string;

    /**
     * @param array{ragione_sociale:string, logo_percorso:?string} $azienda
     * @param list<array> $reports output di ReportMese::genera, ordinati per cognome
     */
    public function genera(array $azienda, array $reports): string;
}
