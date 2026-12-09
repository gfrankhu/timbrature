<?php
declare(strict_types=1);

namespace App\Db;

/** Applica in ordine i file migrations/NNN_*.sql non ancora applicati. */
final class Migratore
{
    /** Nome del lock MySQL che impedisce a due richieste di applicare le migrazioni insieme. */
    private const LOCK = 'timbrature_migrazioni';

    /**
     * @param int $attesa secondi di attesa massima se un'altra richiesta sta già migrando
     * @return list<string> nomi dei file applicati in questa chiamata
     */
    public static function applica(Db $db, string $cartella, int $attesa = 30): array
    {
        $preso = $db->uno('SELECT GET_LOCK(?, ?) AS l', [self::LOCK, $attesa]);
        if ((int) ($preso['l'] ?? 0) !== 1) {
            throw new \RuntimeException('Aggiornamento del database già in corso: riprova tra qualche secondo.');
        }
        try {
            return self::applicaConLock($db, $cartella);
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [self::LOCK]);
        }
    }

    /** @return list<string> */
    private static function applicaConLock(Db $db, string $cartella): array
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
