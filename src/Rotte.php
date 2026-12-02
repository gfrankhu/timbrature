<?php
declare(strict_types=1);

namespace App;

use App\Http\Risposta;
use App\Http\Router;

/** Elenco di tutte le pagine dell'applicazione. */
final class Rotte
{
    public static function registra(Router $r): void
    {
        $r->aggiungi('GET', '/', fn () => Risposta::redirect('/admin'));
    }
}
