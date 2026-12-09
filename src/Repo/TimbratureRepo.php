<?php
declare(strict_types=1);

namespace App\Repo;

use App\Tempo;

final class TimbratureRepo extends Repo
{
    /** Timbrature valide del giorno locale, ordinate, con 'istante_locale'. */
    public function delGiorno(int $dipId, string $data): array
    {
        [$da, $a] = Tempo::intervalloGiornoUtc($data);
        return $this->intervallo($dipId, $da, $a);
    }

    public function delMese(int $dipId, int $anno, int $mese): array
    {
        $primo = sprintf('%04d-%02d-01', $anno, $mese);
        return $this->traDate($dipId, $primo, (new \DateTimeImmutable($primo))->format('Y-m-t'));
    }

    /** Timbrature valide dei giorni locali tra $dal e $al inclusi. */
    public function traDate(int $dipId, string $dal, string $al): array
    {
        [$da] = Tempo::intervalloGiornoUtc($dal);
        [$a] = Tempo::intervalloGiornoUtc((new \DateTimeImmutable($al))->modify('+1 day')->format('Y-m-d'));
        return $this->intervallo($dipId, $da, $a);
    }

    private function intervallo(int $dipId, string $daUtc, string $aUtc): array
    {
        $righe = $this->db->tutti(
            'SELECT * FROM timbrature WHERE dipendente_id = ? AND annullata = 0 AND istante >= ? AND istante < ? ORDER BY istante, id',
            [$dipId, $daUtc, $aUtc],
        );
        foreach ($righe as &$r) {
            $r['istante_locale'] = Tempo::daUtc($r['istante']);
        }
        return $righe;
    }

    public function inserisci(int $dipId, string $istanteUtc, string $fonte, ?int $dispId, ?int $adminId, ?string $nota): int
    {
        $this->db->query(
            'INSERT INTO timbrature (dipendente_id, istante, fonte, dispositivo_id, creato_da_admin_id, nota) VALUES (?, ?, ?, ?, ?, ?)',
            [$dipId, $istanteUtc, $fonte, $dispId, $adminId, $nota],
        );
        return $this->db->ultimoId();
    }

    public function aggiornaIstante(int $id, string $istanteUtc): void
    {
        $this->db->query('UPDATE timbrature SET istante = ? WHERE id = ?', [$istanteUtc, $id]);
    }

    public function annulla(int $id): void
    {
        $this->db->query('UPDATE timbrature SET annullata = 1 WHERE id = ?', [$id]);
    }

    public function trova(int $id): ?array
    {
        return $this->db->uno('SELECT * FROM timbrature WHERE id = ?', [$id]);
    }
}
