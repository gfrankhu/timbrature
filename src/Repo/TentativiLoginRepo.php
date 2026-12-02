<?php
declare(strict_types=1);

namespace App\Repo;

final class TentativiLoginRepo extends Repo
{
    public function registra(string $ip, string $utc): void
    {
        $this->db->query('INSERT INTO tentativi_login (ip, istante) VALUES (?, ?)', [$ip, $utc]);
    }

    public function conta(string $ip, string $daUtc): int
    {
        return (int) $this->db->uno('SELECT COUNT(*) AS n FROM tentativi_login WHERE ip = ? AND istante >= ?', [$ip, $daUtc])['n'];
    }

    public function pulisci(string $ip): void
    {
        $this->db->query('DELETE FROM tentativi_login WHERE ip = ?', [$ip]);
    }
}
