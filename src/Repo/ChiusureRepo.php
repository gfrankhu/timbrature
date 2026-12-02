<?php
declare(strict_types=1);

namespace App\Repo;

final class ChiusureRepo extends Repo
{
    /** @return list<string> */
    public function date(): array
    {
        return array_column($this->db->tutti('SELECT data FROM chiusure ORDER BY data'), 'data');
    }

    public function tutte(): array
    {
        return $this->db->tutti('SELECT * FROM chiusure ORDER BY data DESC');
    }

    public function aggiungi(string $data, string $descr): void
    {
        $this->db->query(
            'INSERT INTO chiusure (data, descrizione) VALUES (?, ?) ON DUPLICATE KEY UPDATE descrizione = VALUES(descrizione)',
            [$data, mb_substr($descr, 0, 100)],
        );
    }

    public function elimina(string $data): void
    {
        $this->db->query('DELETE FROM chiusure WHERE data = ?', [$data]);
    }
}
