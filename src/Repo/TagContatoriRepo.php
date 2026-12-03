<?php
declare(strict_types=1);

namespace App\Repo;

final class TagContatoriRepo extends Repo
{
    /**
     * Accetta il tocco solo se il contatore del tag è più alto dell'ultimo visto.
     * Lo stesso tocco ricaricato dallo stesso telefono entro $secondi è ammesso (pagina ricaricata):
     * la regola del doppio tocco impedisce comunque una seconda timbratura.
     */
    public function accetta(string $uid, int $contatore, int $dispositivoId, string $istanteUtc, int $secondi): bool
    {
        return $this->db->transazione(function () use ($uid, $contatore, $dispositivoId, $istanteUtc, $secondi) {
            $riga = $this->db->uno('SELECT * FROM tag_contatori WHERE uid = ? FOR UPDATE', [$uid]);
            if ($riga === null) {
                $inserita = $this->db->query(
                    'INSERT IGNORE INTO tag_contatori (uid, contatore, dispositivo_id, istante) VALUES (?, ?, ?, ?)',
                    [$uid, $contatore, $dispositivoId, $istanteUtc],
                );
                return $inserita->rowCount() === 1;
            }
            $ultimo = (int) $riga['contatore'];
            if ($contatore > $ultimo) {
                $this->db->query(
                    'UPDATE tag_contatori SET contatore = ?, dispositivo_id = ?, istante = ? WHERE uid = ?',
                    [$contatore, $dispositivoId, $istanteUtc, $uid],
                );
                return true;
            }
            if ($contatore === $ultimo && (int) $riga['dispositivo_id'] === $dispositivoId) {
                $trascorsi = strtotime($istanteUtc . ' UTC') - strtotime($riga['istante'] . ' UTC');
                return $trascorsi >= 0 && $trascorsi <= $secondi;
            }
            return false;
        });
    }
}
