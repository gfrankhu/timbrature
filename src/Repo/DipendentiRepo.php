<?php
declare(strict_types=1);

namespace App\Repo;

final class DipendentiRepo extends Repo
{
    private const CAMPI = ['nome', 'cognome', 'matricola', 'codice_fiscale', 'email', 'attivo'];

    public function tutti(bool $soloAttivi = false): array
    {
        return $this->db->tutti('SELECT * FROM dipendenti' . ($soloAttivi ? ' WHERE attivo = 1' : '') . ' ORDER BY cognome, nome');
    }

    public function trova(int $id): ?array
    {
        return $this->db->uno('SELECT * FROM dipendenti WHERE id = ?', [$id]);
    }

    /** Blocca la riga fino a fine transazione (serializza le timbrature dello stesso dipendente). */
    public function perUpdate(int $id): ?array
    {
        return $this->db->uno('SELECT * FROM dipendenti WHERE id = ? FOR UPDATE', [$id]);
    }

    public function crea(array $d): int
    {
        $d = array_intersect_key($d, array_flip(self::CAMPI)) + ['attivo' => 1];
        $d['creato_il'] = self::adessoUtc();
        $campi = array_keys($d);
        $this->db->query(
            'INSERT INTO dipendenti (' . implode(', ', $campi) . ') VALUES (' . implode(', ', array_fill(0, count($campi), '?')) . ')',
            array_values($d),
        );
        return $this->db->ultimoId();
    }

    public function aggiorna(int $id, array $d): void
    {
        $d = array_intersect_key($d, array_flip(self::CAMPI));
        if ($d === []) {
            return;
        }
        $set = implode(', ', array_map(static fn ($c) => "$c = ?", array_keys($d)));
        $this->db->query("UPDATE dipendenti SET $set WHERE id = ?", [...array_values($d), $id]);
    }
}
