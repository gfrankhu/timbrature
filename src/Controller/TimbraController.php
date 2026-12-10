<?php
declare(strict_types=1);

namespace App\Controller;

use App\Auth\Dispositivi;
use App\Contesto;
use App\Formato;
use App\Http\Richiesta;
use App\Http\Risposta;
use App\Http\Vista;
use App\Repo\ImpostazioniRepo;
use App\Tempo;
use App\Timbratura\ServizioTimbratura;
use App\Timbratura\VerificaTag;

/** Pagine usate dai dipendenti: attivazione del telefono e timbratura. */
final class TimbraController
{
    private const DURATA_COOKIE = 5 * 365 * 24 * 3600;

    /** Pagina intermedia: il codice si consuma solo premendo il pulsante (le anteprime dei link non lo bruciano). */
    public static function mostraAttivazione(string $codice): Risposta
    {
        return Risposta::html(Vista::render('timbra/attiva_conferma', [
            'titolo' => 'Attiva il telefono',
            'codice' => $codice,
        ]))->conHeader('Cache-Control', 'no-store');
    }

    public static function attiva(string $codice): Risposta
    {
        $esito = (new Dispositivi(Contesto::db()))->attiva($codice, Richiesta::userAgent());
        if ($esito === null) {
            return Risposta::html(Vista::render('errore', [
                'titolo' => 'Link non valido',
                'messaggio' => 'Il link di attivazione è scaduto o è già stato usato. Chiedi all\'amministratore di generarne uno nuovo.',
            ]), 410);
        }
        $impostazioni = (new ImpostazioniRepo(Contesto::db()))->tutte();
        return Risposta::html(Vista::render('timbra/attiva', [
            'titolo' => 'Telefono attivato',
            'nome' => $esito['dipendente']['nome'],
            'token' => $esito['token'],
            'iphone' => (bool) preg_match('/iPhone|iPad|iPod/i', Richiesta::userAgent()),
            'urlInstallazione' => Richiesta::urlAssoluto(),
            'linkComandoRapido' => $impostazioni['link_comando_rapido'],
        ]))
            ->conHeader('Set-Cookie', self::cookie($esito['token']))
            ->conHeader('Cache-Control', 'no-store');
    }

    public static function timbraWeb(): Risposta
    {
        $token = $_COOKIE[Dispositivi::COOKIE] ?? null;
        $ric = (new Dispositivi(Contesto::db()))->riconosci(is_string($token) ? $token : null);
        if ($ric === null) {
            return Risposta::html(Vista::render('timbra/non_riconosciuto', ['titolo' => 'Telefono non riconosciuto']), 401)
                ->conHeader('Cache-Control', 'no-store');
        }
        $adesso = Tempo::adesso();
        $repo = new ImpostazioniRepo(Contesto::db());
        $impostazioni = $repo->tutte();
        $e = Richiesta::get('e');
        $c = Richiesta::get('c');
        $rifiuto = VerificaTag::controlla(
            $impostazioni, $repo->ipConsentiti(), $e, $c,
            (int) $ric['dispositivo']['id'], Contesto::db(), $adesso,
        );
        if ($rifiuto !== null) {
            return Risposta::html(Vista::render('errore', ['titolo' => 'Timbratura non registrata', 'messaggio' => $rifiuto]), 403)
                ->conHeader('Cache-Control', 'no-store');
        }
        $r = (new ServizioTimbratura(Contesto::db()))->timbra($ric['dispositivo'], $ric['dipendente'], 'nfc_qr_web', Richiesta::ip(), $adesso, !VerificaTag::toccoCifrato($impostazioni, $e, $c));
        return Risposta::html(Vista::render('timbra/conferma', [
            'titolo' => self::messaggio($r),
            'r' => $r,
            'data' => Formato::dataLunga($adesso),
            'saluto' => self::saluto($r, $adesso),
        ]), $r['esito'] === 'ip_non_consentito' ? 403 : 200)
            ->conHeader('Set-Cookie', self::cookie($token)) // rinnova la scadenza
            ->conHeader('Cache-Control', 'no-store');
    }

    public static function timbraApi(): Risposta
    {
        $ric = (new Dispositivi(Contesto::db()))->riconosci(Richiesta::bearer());
        if ($ric === null) {
            return Risposta::json(['ok' => false, 'messaggio' => 'Telefono non riconosciuto: contatta l\'amministratore.'], 401);
        }
        $repo = new ImpostazioniRepo(Contesto::db());
        $rifiuto = VerificaTag::controlla($repo->tutte(), $repo->ipConsentiti(), '', '', (int) $ric['dispositivo']['id'], Contesto::db(), Tempo::adesso());
        if ($rifiuto !== null) {
            return Risposta::json(['ok' => false, 'esito' => 'tag_non_valido', 'messaggio' => $rifiuto], 403);
        }
        $r = (new ServizioTimbratura(Contesto::db()))->timbra($ric['dispositivo'], $ric['dipendente'], 'shortcut', Richiesta::ip(), Tempo::adesso());
        return Risposta::json([
            'ok' => $r['esito'] !== 'ip_non_consentito',
            'esito' => $r['esito'],
            'nome' => $r['nome'],
            'verso' => $r['verso'],
            'ora' => $r['ora'],
            'messaggio' => self::messaggio($r),
        ], $r['esito'] === 'ip_non_consentito' ? 403 : 200);
    }

    /** @param array{esito:string, verso:?string, ora:string} $r */
    public static function messaggio(array $r): string
    {
        return match ($r['esito']) {
            'registra' => ($r['verso'] === 'E' ? 'Entrata' : 'Uscita') . ' registrata alle ' . $r['ora'],
            'duplicata' => 'Timbratura già registrata alle ' . $r['ora'],
            default => 'Timbratura non consentita da questa rete',
        };
    }

    private static function saluto(array $r, \DateTimeImmutable $t): string
    {
        if ($r['verso'] === 'U') {
            return 'Arrivederci ' . $r['nome'];
        }
        $h = (int) $t->format('G');
        return ($h < 13 ? 'Buongiorno ' : ($h < 18 ? 'Buon pomeriggio ' : 'Buonasera ')) . $r['nome'];
    }

    private static function cookie(string $token): string
    {
        $scadenza = gmdate('D, d M Y H:i:s', time() + self::DURATA_COOKIE) . ' GMT';
        return Dispositivi::COOKIE . '=' . rawurlencode($token)
            . '; Expires=' . $scadenza . '; Max-Age=' . self::DURATA_COOKIE
            . '; Path=' . (Richiesta::baseCorrente() ?: '') . '/'
            . (Richiesta::https() ? '; Secure' : '')
            . '; HttpOnly; SameSite=Lax';
    }
}
