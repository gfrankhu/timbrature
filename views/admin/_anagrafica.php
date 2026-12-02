<?php /** Campi anagrafici condivisi. Variabile: $v (valori correnti). */ ?>
<div class="griglia">
    <div>
        <label for="nome">Nome</label>
        <input id="nome" name="nome" type="text" required maxlength="100" value="<?= e($v['nome'] ?? '') ?>">
    </div>
    <div>
        <label for="cognome">Cognome</label>
        <input id="cognome" name="cognome" type="text" required maxlength="100" value="<?= e($v['cognome'] ?? '') ?>">
    </div>
    <div>
        <label for="matricola">Matricola</label>
        <input id="matricola" name="matricola" type="text" maxlength="30" value="<?= e($v['matricola'] ?? '') ?>">
    </div>
    <div>
        <label for="codice_fiscale">Codice fiscale <span class="tenue">(facoltativo)</span></label>
        <input id="codice_fiscale" name="codice_fiscale" type="text" maxlength="16" value="<?= e($v['codice_fiscale'] ?? '') ?>">
    </div>
    <div>
        <label for="email">Email <span class="tenue">(facoltativa)</span></label>
        <input id="email" name="email" type="email" maxlength="190" value="<?= e($v['email'] ?? '') ?>">
    </div>
</div>
