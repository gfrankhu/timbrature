<?php
declare(strict_types=1);

namespace Tests;

use App\Install\Installatore;
use App\Repo\AmministratoriRepo;
use App\Repo\ImpostazioniRepo;

final class InstallatoreTest
{
    public function testScriviConfigRileggibile(): void
    {
        $dir = sys_get_temp_dir() . '/timbr_' . bin2hex(random_bytes(4));
        mkdir($dir);
        $file = "$dir/config.php";
        $db = ['host' => 'localhost', 'porta' => 3306, 'nome' => "d'b", 'utente' => 'u"x', 'password' => 'p\'$a\\b'];
        Installatore::scriviConfig($file, $db);
        $letto = require $file;
        Assert::uguale($db, $letto['db']);
        unlink($file);
        rmdir($dir);
    }

    public function testRequisitiElencoCompleto(): void
    {
        $nomi = array_column(Installatore::requisiti(), 'nome');
        foreach (['PHP 8.1 o superiore', 'Estensione pdo_mysql', 'Estensione mbstring', 'Estensione gd', 'Connessione HTTPS', 'Cartella config scrivibile', 'Cartella storage scrivibile'] as $n) {
            Assert::vero(in_array($n, $nomi, true), $n);
        }
    }

    public function testInstallaCreaAdmin(): void
    {
        $db = dbProva();
        $dir = sys_get_temp_dir() . '/timbr_' . bin2hex(random_bytes(4));
        mkdir($dir);
        $cfg = require APP_ROOT . '/tests/db.local.php';
        Installatore::installa([
            'db' => $cfg,
            'username' => 'admin',
            'password' => 'unaPasswordLunga',
            'ragione_sociale' => 'Ditta Esempio Srl',
        ], "$dir/config.php");
        Assert::vero(is_file("$dir/config.php"));
        $admin = (new AmministratoriRepo($db))->perUsername('admin');
        Assert::vero(password_verify('unaPasswordLunga', $admin['password_hash']));
        Assert::uguale('Ditta Esempio Srl', (new ImpostazioniRepo($db))->tutte()['ragione_sociale']);
        unlink("$dir/config.php");
        rmdir($dir);
    }

    public function testPasswordCortaRifiutata(): void
    {
        $cfg = is_file(APP_ROOT . '/tests/db.local.php') ? require APP_ROOT . '/tests/db.local.php' : [];
        Assert::eccezione(\InvalidArgumentException::class, fn () => Installatore::installa([
            'db' => $cfg, 'username' => 'admin', 'password' => 'corta', 'ragione_sociale' => 'X',
        ], sys_get_temp_dir() . '/non_scritto.php'));
        Assert::vero(!is_file(sys_get_temp_dir() . '/non_scritto.php'));
    }
}
