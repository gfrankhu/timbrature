<?php
declare(strict_types=1);

namespace App\Repo;

final class CodiciAttivazioneRepo extends Repo
{
    public function crea(int $dipId, string $hash, string $scadeUtc): void
    {
        $this->db->query('INSERT INTO codici_attivazione (codice_hash, dipendente_id, scade_il) VALUES (?, ?, ?)', [$hash, $dipId, $scadeUtc]);
    }

    /** Marca il codice come usato. Ritorna il dipendente se era valido, non usato e non scaduto. */
    public function consuma(string $hash, string $oraUtc): ?int
    {
        $st = $this->db->query(
            'UPDATE codici_attivazione SET usato_il = ? WHERE codice_hash = ? AND usato_il IS NULL AND scade_il > ?',
            [$oraUtc, $hash, $oraUtc],
        );
        if ($st->rowCount() !== 1) {
            return null;
        }
        return (int) $this->db->uno('SELECT dipendente_id FROM codici_attivazione WHERE codice_hash = ?', [$hash])['dipendente_id'];
    }
}
