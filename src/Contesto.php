<?php
declare(strict_types=1);

namespace App;

use App\Db\Db;

/** Servizi condivisi della richiesta (connessione al database). */
final class Contesto
{
    private static ?Db $db = null;

    public static function db(): Db
    {
        if (self::$db === null) {
            if (!is_array(CONFIG) || !isset(CONFIG['db'])) {
                throw new \RuntimeException('Configurazione del database assente.');
            }
            self::$db = Db::da(CONFIG['db']);
        }
        return self::$db;
    }

    public static function impostaDb(?Db $db): void
    {
        self::$db = $db;
    }
}
