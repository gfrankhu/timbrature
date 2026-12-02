<?php
declare(strict_types=1);

namespace App;

use App\Db\Db;

/** Dump SQL completo del database, generato in PHP (gli hosting condivisi non hanno mysqldump). */
final class Backup
{
    private const BLOCCO = 200;

    public static function dump(Db $db): string
    {
        $out = [
            '-- Backup Timbrature del ' . Tempo::adesso()->format('d/m/Y H:i'),
            '-- Per ripristinare: importare questo file con phpMyAdmin in un database vuoto.',
            'SET NAMES utf8mb4;',
            "SET time_zone = '+00:00';",
            'SET FOREIGN_KEY_CHECKS = 0;',
            '',
        ];
        foreach ($db->tutti('SHOW TABLES') as $riga) {
            $tabella = (string) array_values($riga)[0];
            $create = $db->uno("SHOW CREATE TABLE `$tabella`");
            $out[] = "DROP TABLE IF EXISTS `$tabella`;";
            $out[] = $create['Create Table'] . ';';

            $st = $db->pdo->query("SELECT * FROM `$tabella`");
            $valori = [];
            $colonne = null;
            while (($r = $st->fetch(\PDO::FETCH_ASSOC)) !== false) {
                $colonne ??= '(`' . implode('`, `', array_keys($r)) . '`)';
                $valori[] = '(' . implode(', ', array_map(
                    static fn ($v) => $v === null ? 'NULL' : $db->pdo->quote((string) $v),
                    $r,
                )) . ')';
                if (count($valori) === self::BLOCCO) {
                    $out[] = "INSERT INTO `$tabella` $colonne VALUES\n" . implode(",\n", $valori) . ';';
                    $valori = [];
                }
            }
            if ($valori !== []) {
                $out[] = "INSERT INTO `$tabella` $colonne VALUES\n" . implode(",\n", $valori) . ';';
            }
            $out[] = '';
        }
        $out[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        return implode("\n", $out) . "\n";
    }
}
