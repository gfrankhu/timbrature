<?php
declare(strict_types=1);

namespace App\Install;

use App\Db\Db;
use App\Db\Migratore;
use App\Http\Richiesta;
use App\Repo\AmministratoriRepo;
use App\Repo\ImpostazioniRepo;

/** Prima installazione: verifica requisiti, crea le tabelle, il primo admin e config/config.php. */
final class Installatore
{
    public const PASSWORD_MIN = 10;

    /** @return list<array{nome:string, ok:bool, dettaglio:string}> */
    public static function requisiti(): array
    {
        $ext = static fn (string $e) => ['nome' => "Estensione $e", 'ok' => extension_loaded($e), 'dettaglio' => extension_loaded($e) ? 'presente' : 'mancante'];
        $scrivibile = static fn (string $d) => [
            'nome' => "Cartella $d scrivibile",
            'ok' => is_dir(APP_ROOT . "/$d") && is_writable(APP_ROOT . "/$d"),
            'dettaglio' => is_writable(APP_ROOT . "/$d") ? 'ok' : 'impostare i permessi di scrittura',
        ];
        return [
            ['nome' => 'PHP 8.1 o superiore', 'ok' => PHP_VERSION_ID >= 80100, 'dettaglio' => PHP_VERSION],
            $ext('pdo_mysql'),
            $ext('mbstring'),
            $ext('gd'),
            ['nome' => 'Connessione HTTPS', 'ok' => Richiesta::https() || PHP_SAPI === 'cli' || PHP_SAPI === 'cli-server',
             'dettaglio' => Richiesta::https() ? 'attiva' : 'attivare il certificato SSL sul dominio'],
            $scrivibile('config'),
            $scrivibile('storage'),
        ];
    }

    public static function scriviConfig(string $percorso, array $db): void
    {
        $contenuto = "<?php\n// Generato dall'installazione. NON pubblicare questo file.\nreturn "
            . var_export(['db' => $db], true) . ";\n";
        if (file_put_contents($percorso, $contenuto, LOCK_EX) === false) {
            throw new \RuntimeException('Impossibile scrivere il file di configurazione.');
        }
        @chmod($percorso, 0640);
    }

    /**
     * @param array{db:array, username:string, password:string, ragione_sociale:string} $dati
     */
    public static function installa(array $dati, string $percorsoConfig): void
    {
        $username = trim($dati['username']);
        if ($username === '' || mb_strlen($username) > 60) {
            throw new \InvalidArgumentException('Il nome utente è obbligatorio (massimo 60 caratteri).');
        }
        if (mb_strlen($dati['password']) < self::PASSWORD_MIN) {
            throw new \InvalidArgumentException('La password deve avere almeno ' . self::PASSWORD_MIN . ' caratteri.');
        }

        $db = Db::da($dati['db']);
        Migratore::applica($db, APP_ROOT . '/migrations');
        $admin = new AmministratoriRepo($db);
        if ($admin->perUsername($username) === null) {
            $admin->crea($username, password_hash($dati['password'], PASSWORD_DEFAULT));
        }
        (new ImpostazioniRepo($db))->imposta('ragione_sociale', trim($dati['ragione_sociale']));

        // Per ultimo: finché il file non esiste l'installazione resta ripetibile.
        self::scriviConfig($percorsoConfig, $dati['db']);
    }
}
