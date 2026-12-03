<?php
declare(strict_types=1);

namespace App\Servizi;

use App\Timbratura\RegoleTimbratura;

/** Validazione dei valori della pagina Configurazione. */
final class Configurazione
{
    public const PASSI = [0, 5, 10, 15, 30];

    /**
     * @param array<string,string> $input
     * @return array{0:array<string,string>, 1:list<string>} valori normalizzati, errori
     */
    public static function valida(array $input): array
    {
        $errori = [];
        $v = [];

        $v['ragione_sociale'] = trim((string) ($input['ragione_sociale'] ?? ''));
        if ($v['ragione_sociale'] === '' || mb_strlen($v['ragione_sociale']) > 200) {
            $errori[] = 'La ragione sociale è obbligatoria (massimo 200 caratteri).';
        }

        $passo = trim((string) ($input['arrotondamento_passo'] ?? '0'));
        if (!ctype_digit($passo) || !in_array((int) $passo, self::PASSI, true)) {
            $errori[] = 'Arrotondamento non valido.';
        }
        $v['arrotondamento_passo'] = (string) (int) $passo;

        $totale = trim((string) ($input['arrotondamento_totale'] ?? '15'));
        if (!ctype_digit($totale) || !in_array((int) $totale, self::PASSI, true)) {
            $errori[] = 'Arrotondamento del totale giornaliero non valido.';
        }
        $v['arrotondamento_totale'] = (string) (int) $totale;

        $tipoTag = trim((string) ($input['tipo_tag'] ?? 'classico'));
        if (!in_array($tipoTag, ['classico', 'crittografato'], true)) {
            $errori[] = 'Tipo di tag non valido.';
        }
        $v['tipo_tag'] = $tipoTag;

        $soglia = trim((string) ($input['soglia_doppio_tocco'] ?? '60'));
        if (!ctype_digit($soglia) || (int) $soglia > 600) {
            $errori[] = 'La soglia del doppio tocco deve essere un numero di secondi tra 0 e 600.';
        }
        $v['soglia_doppio_tocco'] = (string) (int) $soglia;

        $ip = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($input['ip_consentiti'] ?? ''))), static fn ($r) => $r !== ''));
        foreach ($ip as $voce) {
            if (!RegoleTimbratura::voceValida($voce)) {
                $errori[] = "Indirizzo IP non valido: «{$voce}». Usa un IP (es. 93.40.1.2) o una rete (es. 192.168.1.0/24).";
            }
        }
        $v['ip_consentiti'] = implode("\n", $ip);

        $link = trim((string) ($input['link_comando_rapido'] ?? ''));
        if ($link !== '' && (!str_starts_with($link, 'https://') || filter_var($link, FILTER_VALIDATE_URL) === false)) {
            $errori[] = 'Il link del comando rapido deve iniziare con https://';
        }
        $v['link_comando_rapido'] = $link;

        return [$v, $errori];
    }
}
