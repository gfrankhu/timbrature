<h1>Amministrazione</h1>
<p class="tenue">Accedi per gestire dipendenti e timbrature.</p>
<?php if ($errore): ?><div class="avviso avviso-errore"><?= e($errore) ?></div><?php endif; ?>
<form method="post" action="<?= e(url('/admin/login')) ?>">
    <?= App\Http\Csrf::campo() ?>
    <label for="username">Nome utente</label>
    <input id="username" name="username" type="text" required autocomplete="username" autofocus>
    <label for="password">Password</label>
    <input id="password" name="password" type="password" required autocomplete="current-password">
    <div class="azioni"><button type="submit">Accedi</button></div>
</form>
