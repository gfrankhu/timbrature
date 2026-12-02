<?php
declare(strict_types=1);

/*
 * Timbrature — punto di ingresso unico.
 * Copyright (C) 2026 i contributori del progetto. Licenza GNU GPL v3 o successiva.
 */

// Server di sviluppo PHP (php -S): serve direttamente i file statici.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && str_starts_with(realpath($file), __DIR__ . DIRECTORY_SEPARATOR . 'assets')) {
        return false;
    }
}

require __DIR__ . '/src/bootstrap.php';

App\Kernel::gestisci()->invia();
