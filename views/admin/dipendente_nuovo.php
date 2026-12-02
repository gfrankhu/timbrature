<h1>Nuovo dipendente</h1>
<?php if ($errore): ?><div class="avviso avviso-errore"><?= e($errore) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/admin/dipendenti/nuovo')) ?>">
    <?= App\Http\Csrf::campo() ?>
    <div class="pannello">
        <h2>Anagrafica</h2>
        <?php include __DIR__ . '/_anagrafica.php'; ?>
    </div>
    <div class="pannello">
        <h2>Orario contrattuale</h2>
        <?php $dal = $_POST['dal'] ?? App\Tempo::adesso()->format('Y-m-01'); include __DIR__ . '/_orario.php'; ?>
    </div>
    <div class="azioni">
        <button type="submit">Crea dipendente</button>
        <a class="btn btn-secondario" href="<?= e(url('/admin/dipendenti')) ?>">Annulla</a>
    </div>
</form>
