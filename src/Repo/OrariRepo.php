<?php
declare(strict_types=1);

namespace App\Repo;

final class OrariRepo extends Repo
{
    /** @return list<array{dal:string, minuti:array<int,int>}> ordinati per data */
    public function perDipendente(int $id): array
    {
        $perData = [];
        foreach ($this->db->tutti('SELECT dal, giorno_settimana, minuti_previsti FROM orari WHERE dipendente_id = ? ORDER BY dal, giorno_settimana', [$id]) as $r) {
            $perData[$r['dal']][(int) $r['giorno_settimana']] = (int) $r['minuti_previsti'];
        }
        $out = [];
        foreach ($perData as $dal => $minuti) {
            $out[] = ['dal' => $dal, 'minuti' => $minuti + array_fill_keys(range(1, 7), 0)];
            ksort($out[array_key_last($out)]['minuti']);
        }
        return $out;
    }

    /** @param array<int,int> $minuti 1 = lunedì … 7 = domenica */
    public function salva(int $id, string $dal, array $minuti): void
    {
        $this->db->transazione(function () use ($id, $dal, $minuti) {
            $this->db->query('DELETE FROM orari WHERE dipendente_id = ? AND dal = ?', [$id, $dal]);
            for ($g = 1; $g <= 7; $g++) {
                $this->db->query(
                    'INSERT INTO orari (dipendente_id, dal, giorno_settimana, minuti_previsti) VALUES (?, ?, ?, ?)',
                    [$id, $dal, $g, max(0, (int) ($minuti[$g] ?? 0))],
                );
            }
        });
    }

    public function elimina(int $id, string $dal): void
    {
        $this->db->query('DELETE FROM orari WHERE dipendente_id = ? AND dal = ?', [$id, $dal]);
    }
}
