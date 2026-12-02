<?php
declare(strict_types=1);

namespace App\Db;

/** Applica in ordine i file migrations/NNN_*.sql non ancora applicati. */
final class Migratore
{
    /** @return list<string> nomi dei file applicati in questa chiamata */
    public static function applica(Db $db, string $cartella): array
    {
        $db->query('CREATE TABLE IF NOT EXISTS migrazioni (
            nome VARCHAR(100) PRIMARY KEY,
            applicata_il DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $fatte = array_column($db->tutti('SELECT nome FROM migrazioni'), 'nome');
        $file = glob(rtrim($cartella, '/\\') . '/*.sql') ?: [];
        sort($file);

        $applicate = [];
        foreach ($file as $percorso) {
            $nome = basename($percorso);
            if (in_array($nome, $fatte, true)) {
                continue;
            }
            foreach (self::istruzioni((string) file_get_contents($percorso)) as $sql) {
                $db->pdo->exec($sql);
            }
            $db->query('INSERT INTO migrazioni (nome, applicata_il) VALUES (?, UTC_TIMESTAMP())', [$nome]);
            $applicate[] = $nome;
        }
        return $applicate;
    }

    /** Divide un file SQL in istruzioni (separatore: ';' a fine riga). Rimuove i commenti '--'. */
    private static function istruzioni(string $sql): array
    {
        $righe = array_filter(
            preg_split('/\R/', $sql),
            static fn (string $r) => !str_starts_with(ltrim($r), '--'),
        );
        $parti = preg_split('/;\s*$/m', implode("\n", $righe));
        return array_values(array_filter(array_map('trim', $parti), static fn (string $s) => $s !== ''));
    }
}
