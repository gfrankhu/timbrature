<?php
declare(strict_types=1);

namespace App\Controller;

use App\Backup;
use App\Contesto;
use App\Http\Richiesta;
use App\Http\Risposta;
use App\Logo;
use App\Repo\ChiusureRepo;
use App\Repo\ImpostazioniRepo;
use App\Servizi\Configurazione;
use App\Tempo;
use App\Timbratura\RegoleTimbratura;

/** Configurazione, chiusure aziendali, logo, pagina Tag e QR, backup. */
final class ConfigurazioneController
{
    public static function mostra(array $admin, array $valori = [], array $errori = []): Risposta
    {
        $db = Contesto::db();
        $imp = (new ImpostazioniRepo($db))->tutte();
        $ip = Richiesta::ip();
        return Pagina::admin('admin/configurazione', [
            'titolo' => 'Configurazione',
            'v' => $valori + $imp,
            'errori' => $errori,
            'passi' => Configurazione::PASSI,
            'haLogo' => $imp['logo'] !== '' && is_file(self::percorsoLogo()),
            'chiusure' => (new ChiusureRepo($db))->tutte(),
            'ipAttuale' => $ip,
            'ipAttualeConsentito' => RegoleTimbratura::ipConsentito($ip, (new ImpostazioniRepo($db))->ipConsentiti()),
        ], $admin, 'configurazione', $errori === [] ? 200 : 422);
    }

    public static function salva(array $admin): Risposta
    {
        [$valori, $errori] = Configurazione::valida($_POST);
        $logo = $_FILES['logo'] ?? null;
        $caricato = is_array($logo) && ($logo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($caricato && $logo['error'] !== UPLOAD_ERR_OK) {
            $errori[] = 'Caricamento del logo non riuscito (massimo 1 MB).';
        }
        if ($errori !== []) {
            return self::mostra($admin, $valori, $errori);
        }

        $repo = new ImpostazioniRepo(Contesto::db());
        if ($caricato) {
            try {
                $repo->imposta('logo', Logo::salva((string) $logo['tmp_name'], APP_ROOT . '/storage'));
            } catch (\InvalidArgumentException $e) {
                return self::mostra($admin, $valori, [$e->getMessage()]);
            }
        } elseif (Richiesta::post('rimuovi_logo') === '1') {
            $repo->imposta('logo', '');
            if (is_file(self::percorsoLogo())) {
                @unlink(self::percorsoLogo());
            }
        }
        foreach ($valori as $chiave => $valore) {
            $repo->imposta($chiave, $valore);
        }
        if ($valori['tipo_tag'] === 'crittografato') {
            $repo->assicuraChiaveTag();
        }
        flash('Configurazione salvata.');
        return Risposta::redirect('/admin/configurazione');
    }

    public static function aggiungiChiusura(array $admin): Risposta
    {
        $data = Richiesta::post('data');
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $data);
        if ($d === false || $d->format('Y-m-d') !== $data) {
            flash('Data della chiusura non valida.', 'errore');
        } else {
            (new ChiusureRepo(Contesto::db()))->aggiungi($data, trim(Richiesta::post('descrizione')));
            flash('Chiusura aggiunta: quel giorno non sono previste ore.');
        }
        return Risposta::redirect('/admin/configurazione');
    }

    public static function eliminaChiusura(array $admin): Risposta
    {
        (new ChiusureRepo(Contesto::db()))->elimina(Richiesta::post('data'));
        flash('Chiusura eliminata.');
        return Risposta::redirect('/admin/configurazione');
    }

    public static function tag(array $admin): Risposta
    {
        $url = Richiesta::urlAssoluto('/timbra');
        $imp = (new ImpostazioniRepo(Contesto::db()))->tutte();
        $cripto = $imp['tipo_tag'] === 'crittografato';
        return Pagina::admin('admin/tag', [
            'titolo' => 'Tag e QR',
            'urlTimbra' => $url,
            'https' => str_starts_with($url, 'https://'),
            'ragioneSociale' => $imp['ragione_sociale'],
            'cripto' => $cripto,
            'chiaveTag' => $cripto ? (new ImpostazioniRepo(Contesto::db()))->assicuraChiaveTag() : '',
            'urlModello' => $url . '?e=' . str_repeat('0', 32) . '&c=' . str_repeat('0', 16),
            'reteLimitata' => (new ImpostazioniRepo(Contesto::db()))->ipConsentiti() !== [],
        ], $admin, 'tag');
    }

    public static function rigeneraChiaveTag(array $admin): Risposta
    {
        (new ImpostazioniRepo(Contesto::db()))->rigeneraChiaveTag();
        flash('Nuova chiave creata: riprogramma i tag con la chiave mostrata qui sotto. I tag vecchi non timbrano più.');
        return Risposta::redirect('/admin/tag');
    }

    public static function backup(array $admin): Risposta
    {
        return Risposta::file(
            Backup::dump(Contesto::db()),
            'application/sql',
            'backup-' . Tempo::adesso()->format('Ymd-Hi') . '.sql',
        );
    }

    /** Logo servito dall'applicazione: la cartella storage non è accessibile dal web. */
    public static function logo(): Risposta
    {
        $percorso = self::percorsoLogo();
        if (!is_file($percorso)) {
            return Risposta::html('', 404);
        }
        return (new Risposta((string) file_get_contents($percorso), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-cache',
        ]));
    }

    private static function percorsoLogo(): string
    {
        return APP_ROOT . '/storage/' . Logo::NOME_FILE;
    }
}
