<?php
declare(strict_types=1);

/**
 * Prepara le righe del superutente da incollare in config/config.php.
 * Si esegue sul proprio PC (non serve caricarlo su Aruba):  php strumenti/superutente.php
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
$leggi = static function (string $domanda): string {
    fwrite(STDOUT, $domanda);
    return trim((string) fgets(STDIN));
};
$utente = $leggi('Nome utente del superutente: ');
$password = $leggi('Password (almeno 12 caratteri; sarà visibile mentre la scrivi): ');
if ($utente === '' || mb_strlen($utente) > 60 || mb_strlen($password) < 12) {
    fwrite(STDERR, "Nome utente obbligatorio (max 60) e password di almeno 12 caratteri.\n");
    exit(1);
}
echo "\nIncolla questo blocco in config/config.php, dentro l'array principale (accanto a 'db'):\n\n";
echo "  'superutente' => [\n";
echo "    'username' => " . var_export($utente, true) . ",\n";
echo "    'password_hash' => " . var_export(password_hash($password, PASSWORD_DEFAULT), true) . ",\n";
echo "  ],\n\n";
echo "Poi cancella la password dal terminale (cronologia) e non scriverla in nessun file.\n";
