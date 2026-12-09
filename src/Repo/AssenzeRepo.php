<?php
declare(strict_types=1);

namespace App\Repo;

final class AssenzeRepo extends Repo
{
    /** @return array<string, array{minuti:int, giornata_intera:bool, tipo:string}> */
    public function delMese(int $dipId, int $anno, int $mese): array
    {
        $primo = sprintf('%04d-%02d-01', $anno, $mese);
        return $this->traDate($dipId, $primo, (new \DateTimeImmutable($primo))->format('Y-m-t'));
    }

    /** Assenze tra due date incluse, indicizzate per data. */
    public function traDate(int $dipId, string $dal, string $al): array
    {
        $out = [];
        foreach ($this->db->tutti('SELECT * FROM assenze WHERE dipendente_id = ? AND data BETWEEN ? AND ?', [$dipId, $dal, $al]) as $r) {
            $out[$r['data']] = ['minuti' => (int) $r['minuti'], 'giornata_intera' => (bool) $r['giornata_intera'], 'tipo' => (string) $r['tipo']];
        }
        return $out;
    }

    public function trova(int $dipId, string $data): ?array
    {
        return $this->db->uno('SELECT * FROM assenze WHERE dipendente_id = ? AND data = ?', [$dipId, $data]);
    }

    public function salva(int $dipId, string $data, int $minuti, bool $intera, string $tipo): void
    {
        $this->db->query(
            'INSERT INTO assenze (dipendente_id, data, minuti, giornata_intera, tipo) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE minuti = VALUES(minuti), giornata_intera = VALUES(giornata_intera), tipo = VALUES(tipo)',
            [$dipId, $data, $intera ? 0 : max(0, $minuti), $intera ? 1 : 0, $tipo],
        );
    }

    public function elimina(int $dipId, string $data): void
    {
        $this->db->query('DELETE FROM assenze WHERE dipendente_id = ? AND data = ?', [$dipId, $data]);
    }
}
