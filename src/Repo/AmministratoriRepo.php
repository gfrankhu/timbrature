<?php
declare(strict_types=1);

namespace App\Repo;

final class AmministratoriRepo extends Repo
{
    public function perUsername(string $u): ?array
    {
        return $this->db->uno('SELECT * FROM amministratori WHERE username = ?', [$u]);
    }

    public function trova(int $id): ?array
    {
        return $this->db->uno('SELECT * FROM amministratori WHERE id = ?', [$id]);
    }

    public function tutti(): array
    {
        return $this->db->tutti('SELECT id, username, creato_il FROM amministratori ORDER BY username');
    }

    public function crea(string $u, string $hash): int
    {
        $this->db->query('INSERT INTO amministratori (username, password_hash, creato_il) VALUES (?, ?, ?)', [$u, $hash, self::adessoUtc()]);
        return $this->db->ultimoId();
    }

    public function aggiornaPassword(int $id, string $hash): void
    {
        $this->db->query('UPDATE amministratori SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }

    public function elimina(int $id): void
    {
        $this->db->transazione(function () use ($id) {
            $n = (int) $this->db->uno('SELECT COUNT(*) AS n FROM amministratori FOR UPDATE')['n'];
            if ($n <= 1) {
                throw new \RuntimeException("Non si può eliminare l'ultimo amministratore.");
            }
            $this->db->query('DELETE FROM amministratori WHERE id = ?', [$id]);
        });
    }
}
