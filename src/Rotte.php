<?php
declare(strict_types=1);

namespace App;

use App\Controller as C;
use App\Http\Risposta;
use App\Http\Router;

/** Elenco di tutte le pagine dell'applicazione. */
final class Rotte
{
    public static function registra(Router $r): void
    {
        $r->aggiungi('GET', '/', fn () => Risposta::redirect('/admin'));

        // Installazione (attiva solo senza config/config.php)
        $r->aggiungi('GET', '/install', fn () => C\InstallController::mostra());
        $r->aggiungi('POST', '/install', fn () => C\InstallController::esegui());
    }
}
