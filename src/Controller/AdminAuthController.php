<?php
declare(strict_types=1);

namespace App\Controller;

use App\Auth\AuthAdmin;
use App\Http\Richiesta;
use App\Http\Risposta;
use App\Http\Vista;

final class AdminAuthController
{
    public static function mostra(): Risposta
    {
        if (AuthAdmin::standard()->adminCorrente() !== null) {
            return Risposta::redirect('/admin');
        }
        return self::form(null);
    }

    public static function accedi(): Risposta
    {
        $auth = AuthAdmin::standard();
        $ip = Richiesta::ip();
        if ($auth->accedi(Richiesta::post('username'), (string) ($_POST['password'] ?? ''), $ip)) {
            return Risposta::redirect('/admin');
        }
        $msg = $auth->bloccato($ip)
            ? 'Troppi tentativi falliti. Riprova tra ' . AuthAdmin::FINESTRA_MINUTI . ' minuti.'
            : 'Nome utente o password non corretti.';
        return self::form($msg, 401);
    }

    public static function esci(): Risposta
    {
        AuthAdmin::standard()->esci();
        return Risposta::redirect('/admin/login');
    }

    private static function form(?string $errore, int $stato = 200): Risposta
    {
        return Risposta::html(Vista::render('admin/login', ['titolo' => 'Accesso amministrazione', 'errore' => $errore]), $stato);
    }
}
