<?php
$voci = [
    'oggi' => ['/admin', 'Oggi'],
    'dipendenti' => ['/admin/dipendenti', 'Dipendenti'],
    'timbrature' => ['/admin/timbrature', 'Timbrature'],
    'report' => ['/admin/report', 'Report'],
    'configurazione' => ['/admin/configurazione', 'Configurazione'],
    'tag' => ['/admin/tag', 'Tag e QR'],
    'registro' => ['/admin/registro', 'Registro'],
    'amministratori' => ['/admin/amministratori', 'Amministratori'],
];
?>
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($titolo ?? 'Amministrazione') ?> · Timbrature</title>
    <link rel="stylesheet" href="<?= e(url('/assets/app.css')) ?>">
</head>
<body class="admin">
<header class="barra">
    <span class="marchio">Timbrature</span>
    <nav>
        <?php foreach ($voci as $chiave => [$href, $etichetta]): ?>
            <a href="<?= e(url($href)) ?>" class="<?= ($sezione ?? '') === $chiave ? 'attiva' : '' ?>"><?= e($etichetta) ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="post" action="<?= e(url('/admin/logout')) ?>">
        <?= App\Http\Csrf::campo() ?>
        <button type="submit" title="Esci">Esci (<?= e($admin['username']) ?>)</button>
    </form>
</header>
<main class="contenitore">
    <?php if (!empty($flash)): ?>
        <div class="avviso avviso-<?= $flash['tipo'] === 'errore' ? 'errore' : 'ok' ?>"><?= e($flash['testo']) ?></div>
    <?php endif; ?>
    <?= $contenuto ?>
</main>
<script src="<?= e(url('/assets/vendor/qrcode.js')) ?>"></script>
<script src="<?= e(url('/assets/app.js')) ?>"></script>
</body>
</html>
