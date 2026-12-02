<?php
declare(strict_types=1);

namespace App\Repo;

final class DispositiviRepo extends Repo
{
    /** Dispositivo non revocato il cui dipendente è attivo. */
    public function attivoPerHash(string $hash): ?array
    {
        return $this->db->uno(
            'SELECT d.* FROM dispositivi d JOIN dipendenti p ON p.id = d.dipendente_id
             WHERE d.token_hash = ? AND d.revocato_il IS NULL AND p.attivo = 1',
            [$hash],
        );
    }

    public function attivoPerDipendente(int $id): ?array
    {
        return $this->db->uno('SELECT * FROM dispositivi WHERE dipendente_id = ? AND revocato_il IS NULL ORDER BY id DESC LIMIT 1', [$id]);
    }

    /** Crea il dispositivo revocando quelli precedenti del dipendente (un solo telefono attivo). */
    public function crea(int $dipId, string $hash, string $ua): int
    {
        return $this->db->transazione(function () use ($dipId, $hash, $ua) {
            $ora = self::adessoUtc();
            $this->db->query('UPDATE dispositivi SET revocato_il = ? WHERE dipendente_id = ? AND revocato_il IS NULL', [$ora, $dipId]);
            $this->db->query(
                'INSERT INTO dispositivi (dipendente_id, token_hash, user_agent, creato_il) VALUES (?, ?, ?, ?)',
                [$dipId, $hash, mb_substr($ua, 0, 255), $ora],
            );
            return $this->db->ultimoId();
        });
    }

    public function revoca(int $id): void
    {
        $this->db->query('UPDATE dispositivi SET revocato_il = ? WHERE id = ? AND revocato_il IS NULL', [self::adessoUtc(), $id]);
    }

    public function revocaPerDipendente(int $dipId): void
    {
        $this->db->query('UPDATE dispositivi SET revocato_il = ? WHERE dipendente_id = ? AND revocato_il IS NULL', [self::adessoUtc(), $dipId]);
    }

    public function tocca(int $id): void
    {
        $this->db->query('UPDATE dispositivi SET ultimo_uso = ? WHERE id = ?', [self::adessoUtc(), $id]);
    }
}
