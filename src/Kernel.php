<?php
declare(strict_types=1);

namespace App;

use App\Http\Csrf;
use App\Http\Richiesta;
use App\Http\Risposta;
use App\Http\Router;
use App\Http\Vista;

/** Gestione di una richiesta: sessione, sicurezza, instradamento, errori. */
final class Kernel
{
    /** Percorsi POST che non usano la sessione (autenticati con Bearer). */
    private const SENZA_CSRF = ['/api/timbra'];

    public static function gestisci(): Risposta
    {
        $base = Richiesta::base((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        Richiesta::impostaBase($base);
        $percorso = Richiesta::percorso((string) ($_SERVER['REQUEST_URI'] ?? '/'), $base);
        $metodo = Richiesta::metodo();

        try {
            $risposta = self::instrada($metodo, $percorso);
        } catch (\Throwable $e) {
            error_log('[timbrature] ' . $e);
            $risposta = Risposta::html(Vista::render('errore', [
                'titolo' => 'Errore',
                'messaggio' => 'Si è verificato un errore imprevisto. Riprova o contatta l\'amministratore.',
            ]), 500);
        }
        return self::conHeaderSicurezza($risposta);
    }

    private static function instrada(string $metodo, string $percorso): Risposta
    {
        if (!str_starts_with($percorso, '/api/')) {
            self::avviaSessione();
        }

        if (CONFIG === null && !str_starts_with($percorso, '/install')) {
            return Risposta::redirect('/install');
        }

        if ($metodo === 'POST' && !in_array($percorso, self::SENZA_CSRF, true) && !Csrf::verifica($_POST['_csrf'] ?? null)) {
            return Risposta::html(Vista::render('errore', [
                'titolo' => 'Sessione scaduta',
                'messaggio' => 'La pagina è rimasta aperta troppo a lungo. Torna indietro, ricarica e riprova.',
            ]), 419);
        }

        $router = new Router();
        Rotte::registra($router);
        $trovata = $router->risolvi($metodo, $percorso);
        if ($trovata === null) {
            $stato = $router->esistePercorso($percorso) ? 405 : 404;
            return Risposta::html(Vista::render('errore', [
                'titolo' => 'Pagina non trovata',
                'messaggio' => 'La pagina richiesta non esiste.',
            ]), $stato);
        }
        [$azione, $parametri] = $trovata;
        $r = $azione($parametri);
        return $r instanceof Risposta ? $r : Risposta::html((string) $r);
    }

    private static function avviaSessione(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('timbrature_sess');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => (Richiesta::baseCorrente() ?: '') . '/',
            'secure' => Richiesta::https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    private static function conHeaderSicurezza(Risposta $r): Risposta
    {
        return $r
            ->conHeader('X-Content-Type-Options', 'nosniff')
            ->conHeader('Referrer-Policy', 'same-origin')
            ->conHeader('X-Frame-Options', 'DENY')
            ->conHeader('Content-Security-Policy', "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; frame-ancestors 'none'");
    }
}
