<?php /** Campi orario settimanale. Variabili: $orario (array 1..7 => minuti), $dal (data). */ ?>
<label for="dal">Valido dal</label>
<input id="dal" name="dal" type="date" required value="<?= e($dal) ?>">
<div class="griglia griglia-giorni">
    <?php for ($g = 1; $g <= 7; $g++): ?>
        <div>
            <label for="g<?= $g ?>"><?= e(ucfirst(App\Formato::nomeGiorno($g))) ?></label>
            <input id="g<?= $g ?>" name="g<?= $g ?>" type="text" inputmode="numeric" placeholder="0:00"
                   value="<?= e(App\Tempo::formatoOre((int) ($orario[$g] ?? 0))) ?>">
        </div>
    <?php endfor; ?>
</div>
<p class="tenue piccolo">Ore previste per ciascun giorno, ad esempio 8 oppure 7:30. Lascia 0:00 nei giorni non lavorativi.</p>
