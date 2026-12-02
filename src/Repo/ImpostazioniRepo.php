<?php
declare(strict_types=1);

namespace App\Repo;

final class ImpostazioniRepo extends Repo
{
    public const DEFAULT = [
        'ragione_sociale' => '',
        'logo' => '',
        'arrotondamento_passo' => '0',
        'soglia_doppio_tocco' => '60',
        'ip_consentiti' => '',
        'link_comando_rapido' => '',
    ];

    /** @return array<string,string> */
    public function tutte(): array
    {
        $out = self::DEFAULT;
        foreach ($this->db->tutti('SELECT chiave, valore FROM impostazioni') as $r) {
            $out[$r['chiave']] = $r['valore'];
        }
        return $out;
    }

    public function imposta(string $chiave, string $valore): void
    {
        $this->db->query(
            'INSERT INTO impostazioni (chiave, valore) VALUES (?, ?) ON DUPLICATE KEY UPDATE valore = VALUES(valore)',
            [$chiave, $valore],
        );
    }

    /** @return list<string> */
    public function ipConsentiti(): array
    {
        $righe = preg_split('/\R/', $this->tutte()['ip_consentiti']);
        return array_values(array_filter(array_map('trim', $righe), static fn ($r) => $r !== ''));
    }
}
