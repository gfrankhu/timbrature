<?php
declare(strict_types=1);

namespace App\Repo;

final class ImpostazioniRepo extends Repo
{
    public const DEFAULT = [
        'ragione_sociale' => '',
        'logo' => '',
        'arrotondamento_passo' => '0',
        'arrotondamento_totale' => '15',
        'soglia_doppio_tocco' => '60',
        'ip_consentiti' => '',
        'link_comando_rapido' => '',
        'tipo_tag' => 'classico',
        'chiave_tag' => '',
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

    /** Chiave AES del tag crittografato: la crea al primo bisogno, poi resta quella. */
    public function assicuraChiaveTag(): string
    {
        $k = $this->tutte()['chiave_tag'];
        return $k !== '' ? $k : $this->rigeneraChiaveTag();
    }

    /** Nuova chiave: i tag già programmati con la vecchia non funzioneranno più. */
    public function rigeneraChiaveTag(): string
    {
        $k = \App\Auth\TagSicuro::nuovaChiave();
        $this->imposta('chiave_tag', $k);
        return $k;
    }

    /** @return list<string> */
    public function ipConsentiti(): array
    {
        $righe = preg_split('/\R/', $this->tutte()['ip_consentiti']);
        return array_values(array_filter(array_map('trim', $righe), static fn ($r) => $r !== ''));
    }
}
