<h1>Amministratori</h1>

<div class="pannello">
    <table>
        <thead><tr><th>Nome utente</th><th>Creato il</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($elenco as $a): ?>
            <tr>
                <td><?= e($a['username']) ?><?= (int) $a['id'] === $admin['id'] ? ' <span class="etichetta etichetta-ok">tu</span>' : '' ?></td>
                <td><?= e(App\Tempo::daUtc($a['creato_il'])->format('d/m/Y')) ?></td>
                <td class="num">
                    <?php if ((int) $a['id'] !== $admin['id']): ?>
                        <form method="post" action="<?= e(url('/admin/amministratori/elimina')) ?>" class="inline" data-conferma="Eliminare l'amministratore <?= e($a['username']) ?>?">
                            <?= App\Http\Csrf::campo() ?>
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button class="btn-pericolo btn-piccolo" type="submit">Elimina</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="griglia">
    <form class="pannello" method="post" action="<?= e(url('/admin/amministratori/crea')) ?>">
        <?= App\Http\Csrf::campo() ?>
        <h2>Nuovo amministratore</h2>
        <label for="n_username">Nome utente</label>
        <input id="n_username" name="username" type="text" required maxlength="60" autocomplete="off">
        <label for="n_password">Password (almeno <?= App\Install\Installatore::PASSWORD_MIN ?> caratteri)</label>
        <input id="n_password" name="password" type="password" required autocomplete="new-password">
        <div class="azioni"><button type="submit">Crea</button></div>
    </form>

    <form class="pannello" method="post" action="<?= e(url('/admin/amministratori/password')) ?>">
        <?= App\Http\Csrf::campo() ?>
        <h2>Cambia la tua password</h2>
        <label for="attuale">Password attuale</label>
        <input id="attuale" name="attuale" type="password" required autocomplete="current-password">
        <label for="nuova">Nuova password</label>
        <input id="nuova" name="nuova" type="password" required autocomplete="new-password">
        <label for="nuova2">Ripeti nuova password</label>
        <input id="nuova2" name="nuova2" type="password" required autocomplete="new-password">
        <div class="azioni"><button type="submit">Aggiorna</button></div>
    </form>
</div>
