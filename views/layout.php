<?php /** Layout delle pagine pubbliche (timbratura, attivazione, installazione). */ ?>
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($titolo ?? 'Timbrature') ?></title>
    <link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>">
</head>
<body class="pubblica">
<main class="scheda">
    <?= $contenuto ?>
</main>
<script src="<?= e(url('/assets/app.js')) ?>"></script>
</body>
</html>
