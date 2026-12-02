<?php
declare(strict_types=1);

namespace Tests;

use App\Db\Db;
use App\Db\Migratore;

/** Database di prova vuoto con lo schema applicato. Salta il test se non configurato. */
function dbProva(): Db
{
    $file = __DIR__ . '/../db.local.php';
    if (!is_file($file)) {
        throw new Skip('tests/db.local.php assente: nessun database di prova');
    }
    $db = Db::da(require $file);
    $db->query('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($db->tutti('SHOW TABLES') as $riga) {
        $db->query('DROP TABLE `' . array_values($riga)[0] . '`');
    }
    $db->query('SET FOREIGN_KEY_CHECKS = 1');
    Migratore::applica($db, APP_ROOT . '/migrations');
    return $db;
}

/** Crea un dipendente con orario 8h lun-ven e ne restituisce l'id. */
function creaDipendente(Db $db, string $nome = 'Mario', string $cognome = 'Rossi'): int
{
    $id = (new \App\Repo\DipendentiRepo($db))->crea(['nome' => $nome, 'cognome' => $cognome, 'matricola' => '7']);
    (new \App\Repo\OrariRepo($db))->salva($id, '2026-01-01', [1 => 480, 2 => 480, 3 => 480, 4 => 480, 5 => 480, 6 => 0, 7 => 0]);
    return $id;
}
