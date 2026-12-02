<?php
declare(strict_types=1);

/*
 * Timbrature — sistema di rilevazione presenze.
 * Copyright (C) 2026 i contributori del progetto.
 * Distribuito con licenza GNU GPL v3 o successiva: vedi il file LICENSE.
 */

define('APP_ROOT', dirname(__DIR__));

date_default_timezone_set('Europe/Rome');
mb_internal_encoding('UTF-8');

require __DIR__ . '/helpers.php';

spl_autoload_register(static function (string $classe): void {
    if (!str_starts_with($classe, 'App\\')) {
        return;
    }
    $file = APP_ROOT . '/src/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$percorsoConfig = APP_ROOT . '/config/config.php';
define('CONFIG', is_file($percorsoConfig) ? require $percorsoConfig : null);
