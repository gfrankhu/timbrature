<h1>Installazione</h1>
<p class="tenue">Prima configurazione del sistema di timbrature.</p>

<h2>Requisiti</h2>
<table>
    <?php foreach ($requisiti as $r): ?>
        <tr>
            <td><?= e($r['nome']) ?></td>
            <td><span class="etichetta <?= $r['ok'] ? 'etichetta-ok' : '' ?>"><?= $r['ok'] ? 'OK' : 'NO' ?></span></td>
            <td class="tenue piccolo"><?= e($r['dettaglio']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<?php if (!$requisitiOk): ?>
    <div class="avviso avviso-attenzione mt">Risolvi i requisiti mancanti prima di proseguire, poi ricarica la pagina.</div>
<?php else: ?>
    <form method="post" action="<?= e(url('/install')) ?>">
        <?= App\Http\Csrf::campo() ?>
        <?php if ($errore): ?><div class="avviso avviso-errore mt"><?= e($errore) ?></div><?php endif; ?>

        <h2>Database MySQL</h2>
        <p class="tenue piccolo">I dati si trovano nel pannello del tuo hosting (su Aruba: Pannello di controllo → Database MySQL).</p>
        <label for="db_host">Host</label>
        <input id="db_host" name="db_host" type="text" required value="<?= e($v['db_host'] ?? 'localhost') ?>">
        <label for="db_porta">Porta</label>
        <input id="db_porta" name="db_porta" type="number" required value="<?= e($v['db_porta'] ?? '3306') ?>">
        <label for="db_nome">Nome database</label>
        <input id="db_nome" name="db_nome" type="text" required value="<?= e($v['db_nome'] ?? '') ?>">
        <label for="db_utente">Utente</label>
        <input id="db_utente" name="db_utente" type="text" required value="<?= e($v['db_utente'] ?? '') ?>" autocomplete="off">
        <label for="db_password">Password database</label>
        <input id="db_password" name="db_password" type="password" autocomplete="off">

        <h2>Azienda</h2>
        <label for="ragione_sociale">Ragione sociale</label>
        <input id="ragione_sociale" name="ragione_sociale" type="text" required value="<?= e($v['ragione_sociale'] ?? '') ?>">

        <h2>Primo amministratore</h2>
        <label for="username">Nome utente</label>
        <input id="username" name="username" type="text" required maxlength="60" value="<?= e($v['username'] ?? 'admin') ?>" autocomplete="username">
        <label for="password">Password (almeno <?= App\Install\Installatore::PASSWORD_MIN ?> caratteri)</label>
        <input id="password" name="password" type="password" required minlength="<?= App\Install\Installatore::PASSWORD_MIN ?>" autocomplete="new-password">
        <label for="password2">Ripeti password</label>
        <input id="password2" name="password2" type="password" required autocomplete="new-password">

        <div class="azioni"><button type="submit">Installa</button></div>
    </form>
<?php endif; ?>
