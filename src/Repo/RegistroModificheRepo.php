<?php
declare(strict_types=1);

namespace App\Repo;

final class RegistroModificheRepo extends Repo
{
    public function scrivi(?int $adminId, string $entita, int $id, ?array $prima, ?array $dopo, string $nota): void
    {
        $json = static fn (?array $v) => $v === null ? null : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->db->query(
            'INSERT INTO registro_modifiche (admin_id, istante, entita, entita_id, prima, dopo, nota) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$adminId, self::adessoUtc(), $entita, $id, $json($prima), $json($dopo), mb_substr($nota, 0, 255)],
        );
    }

    public function ultimi(int $n = 100): array
    {
        return $this->db->tutti(
            'SELECT r.*, a.username FROM registro_modifiche r LEFT JOIN amministratori a ON a.id = r.admin_id
             ORDER BY r.id DESC LIMIT ' . max(1, $n),
        );
    }
}
