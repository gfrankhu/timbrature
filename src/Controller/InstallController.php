<?php
declare(strict_types=1);

namespace App\Controller;

use App\Http\Richiesta;
use App\Http\Risposta;
use App\Http\Vista;
use App\Install\Installatore;

final class InstallController
{
    public static function mostra(): Risposta
    {
        if (CONFIG !== null) {
            return self::nonDisponibile();
        }
        return self::form([], null);
    }

    public static function esegui(): Risposta
    {
        if (CONFIG !== null) {
            return self::nonDisponibile();
        }
        $v = [
            'db_host' => Richiesta::post('db_host', 'localhost'),
            'db_porta' => Richiesta::post('db_porta', '3306'),
            'db_nome' => Richiesta::post('db_nome'),
            'db_utente' => Richiesta::post('db_utente'),
            'username' => Richiesta::post('username', 'admin'),
            'ragione_sociale' => Richiesta::post('ragione_sociale'),
        ];
        $password = (string) ($_POST['password'] ?? '');
        if ($password !== (string) ($_POST['password2'] ?? '')) {
            return self::form($v, 'Le due password non coincidono.');
        }
        try {
            Installatore::installa([
                'db' => [
                    'host' => $v['db_host'],
                    'porta' => (int) $v['db_porta'],
                    'nome' => $v['db_nome'],
                    'utente' => $v['db_utente'],
                    'password' => (string) ($_POST['db_password'] ?? ''),
                ],
                'username' => $v['username'],
                'password' => $password,
                'ragione_sociale' => $v['ragione_sociale'],
            ], APP_ROOT . '/config/config.php');
        } catch (\InvalidArgumentException $e) {
            return self::form($v, $e->getMessage());
        } catch (\PDOException $e) {
            return self::form($v, 'Connessione al database non riuscita: controlla i dati. (' . $e->getMessage() . ')');
        }
        return Risposta::html(Vista::render('install/fatto', ['titolo' => 'Installazione completata']));
    }

    private static function form(array $valori, ?string $errore): Risposta
    {
        $requisiti = Installatore::requisiti();
        return Risposta::html(Vista::render('install/form', [
            'titolo' => 'Installazione',
            'requisiti' => $requisiti,
            'requisitiOk' => !in_array(false, array_column($requisiti, 'ok'), true),
            'v' => $valori,
            'errore' => $errore,
        ]), $errore === null ? 200 : 422);
    }

    private static function nonDisponibile(): Risposta
    {
        return Risposta::html(Vista::render('errore', ['titolo' => 'Pagina non trovata', 'messaggio' => 'La pagina richiesta non esiste.']), 404);
    }
}
