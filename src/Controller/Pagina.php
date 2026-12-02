<?php
declare(strict_types=1);

namespace App\Controller;

use App\Http\Risposta;
use App\Http\Vista;

/** Rendering delle pagine di amministrazione con il layout comune. */
final class Pagina
{
    public static function admin(string $template, array $dati, array $admin, string $sezione, int $stato = 200): Risposta
    {
        return Risposta::html(Vista::render($template, $dati + [
            'admin' => $admin,
            'sezione' => $sezione,
            'flash' => flash(),
        ], 'admin/layout'), $stato);
    }
}
