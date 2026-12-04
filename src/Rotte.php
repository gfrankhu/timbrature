<?php
declare(strict_types=1);

namespace App;

use App\Auth\AuthAdmin;
use App\Controller as C;
use App\Http\Risposta;
use App\Http\Router;

/** Elenco di tutte le pagine dell'applicazione. */
final class Rotte
{
    public static function registra(Router $r): void
    {
        // Pagina protetta: esegue $f(admin, parametri) solo con un amministratore autenticato.
        $admin = static fn (callable $f) => static function (array $p) use ($f) {
            $a = AuthAdmin::richiedi();
            return $a instanceof Risposta ? $a : $f($a, $p);
        };

        $r->aggiungi('GET', '/', fn () => Risposta::redirect('/admin'));

        // Installazione (attiva solo senza config/config.php)
        $r->aggiungi('GET', '/install', fn () => C\InstallController::mostra());
        $r->aggiungi('POST', '/install', fn () => C\InstallController::esegui());

        // Dipendenti: attivazione del telefono e timbratura
        $r->aggiungi('GET', '/attiva/{codice}', fn ($p) => C\TimbraController::mostraAttivazione($p['codice']));
        $r->aggiungi('POST', '/attiva/{codice}', fn ($p) => C\TimbraController::attiva($p['codice']));
        $r->aggiungi('GET', '/timbra', fn () => C\TimbraController::timbraWeb());
        $r->aggiungi('POST', '/api/timbra', fn () => C\TimbraController::timbraApi());
        $r->aggiungi('GET', '/logo', fn () => C\ConfigurazioneController::logo());

        // Accesso amministrazione
        $r->aggiungi('GET', '/admin/login', fn () => C\AdminAuthController::mostra());
        $r->aggiungi('POST', '/admin/login', fn () => C\AdminAuthController::accedi());
        $r->aggiungi('POST', '/admin/logout', fn () => C\AdminAuthController::esci());

        $r->aggiungi('GET', '/admin', $admin(fn ($a) => C\OggiController::mostra($a)));

        $r->aggiungi('GET', '/admin/amministratori', $admin(fn ($a) => C\AmministratoriController::elenco($a)));
        $r->aggiungi('POST', '/admin/amministratori/crea', $admin(fn ($a) => C\AmministratoriController::crea($a)));
        $r->aggiungi('POST', '/admin/amministratori/elimina', $admin(fn ($a) => C\AmministratoriController::elimina($a)));
        $r->aggiungi('POST', '/admin/amministratori/password', $admin(fn ($a) => C\AmministratoriController::cambiaPassword($a)));

        $r->aggiungi('GET', '/admin/dipendenti', $admin(fn ($a) => C\DipendentiController::elenco($a)));
        $r->aggiungi('GET', '/admin/dipendenti/nuovo', $admin(fn ($a) => C\DipendentiController::nuovo($a)));
        $r->aggiungi('POST', '/admin/dipendenti/nuovo', $admin(fn ($a) => C\DipendentiController::crea($a)));
        $r->aggiungi('GET', '/admin/dipendenti/{id}', $admin(fn ($a, $p) => C\DipendentiController::scheda($a, (int) $p['id'])));
        $r->aggiungi('POST', '/admin/dipendenti/{id}', $admin(fn ($a, $p) => C\DipendentiController::aggiorna($a, (int) $p['id'])));
        $r->aggiungi('POST', '/admin/dipendenti/{id}/orario', $admin(fn ($a, $p) => C\DipendentiController::salvaOrario($a, (int) $p['id'])));
        $r->aggiungi('POST', '/admin/dipendenti/{id}/orario/elimina', $admin(fn ($a, $p) => C\DipendentiController::eliminaOrario($a, (int) $p['id'])));
        $r->aggiungi('POST', '/admin/dipendenti/{id}/codice', $admin(fn ($a, $p) => C\DipendentiController::codice($a, (int) $p['id'])));
        $r->aggiungi('POST', '/admin/dipendenti/{id}/revoca', $admin(fn ($a, $p) => C\DipendentiController::revoca($a, (int) $p['id'])));

        $r->aggiungi('GET', '/admin/timbrature', $admin(fn ($a) => C\TimbratureController::mese($a)));
        $r->aggiungi('POST', '/admin/timbrature/aggiungi', $admin(fn ($a) => C\TimbratureController::aggiungiPost($a)));
        $r->aggiungi('POST', '/admin/timbrature/modifica', $admin(fn ($a) => C\TimbratureController::modificaPost($a)));
        $r->aggiungi('POST', '/admin/timbrature/annulla', $admin(fn ($a) => C\TimbratureController::annullaPost($a)));
        $r->aggiungi('POST', '/admin/assenze/salva', $admin(fn ($a) => C\TimbratureController::salvaAssenzaPost($a)));
        $r->aggiungi('POST', '/admin/assenze/elimina', $admin(fn ($a) => C\TimbratureController::eliminaAssenzaPost($a)));
        $r->aggiungi('POST', '/admin/assenze/periodo', $admin(fn ($a) => C\TimbratureController::segnaPeriodoPost($a)));
        $r->aggiungi('POST', '/admin/assenze/togli-periodo', $admin(fn ($a) => C\TimbratureController::togliPeriodoPost($a)));
        $r->aggiungi('GET', '/admin/registro', $admin(fn ($a) => C\TimbratureController::registro($a)));

        $r->aggiungi('GET', '/admin/report', $admin(fn ($a) => C\ReportController::anteprima($a)));
        $r->aggiungi('GET', '/admin/report/scarica', $admin(fn ($a) => C\ReportController::scarica($a)));

        $r->aggiungi('GET', '/admin/configurazione', $admin(fn ($a) => C\ConfigurazioneController::mostra($a)));
        $r->aggiungi('POST', '/admin/configurazione', $admin(fn ($a) => C\ConfigurazioneController::salva($a)));
        $r->aggiungi('POST', '/admin/chiusure/aggiungi', $admin(fn ($a) => C\ConfigurazioneController::aggiungiChiusura($a)));
        $r->aggiungi('POST', '/admin/chiusure/elimina', $admin(fn ($a) => C\ConfigurazioneController::eliminaChiusura($a)));
        $r->aggiungi('GET', '/admin/tag', $admin(fn ($a) => C\ConfigurazioneController::tag($a)));
        $r->aggiungi('POST', '/admin/tag/chiave', $admin(fn ($a) => C\ConfigurazioneController::rigeneraChiaveTag($a)));
        $r->aggiungi('POST', '/admin/backup', $admin(fn ($a) => C\ConfigurazioneController::backup($a)));
    }
}
