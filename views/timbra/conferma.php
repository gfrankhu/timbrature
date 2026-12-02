<?php
$classe = match ($r['esito']) {
    'registra' => 'esito-ok',
    'duplicata' => 'esito-attenzione',
    default => 'esito-errore',
};
$icona = match ($r['esito']) {
    'registra' => '✓',
    'duplicata' => '✓',
    default => '!',
};
?>
<div class="esito <?= $classe ?>">
    <div class="icona" aria-hidden="true"><?= $icona ?></div>
    <?php if ($r['esito'] === 'ip_non_consentito'): ?>
        <h1>Timbratura non registrata</h1>
        <p>Per timbrare collegati alla rete Wi-Fi dell'ufficio e riprova.</p>
    <?php else: ?>
        <h1><?= e($saluto) ?></h1>
        <p class="verso"><?= $r['verso'] === 'E' ? 'ENTRATA' : 'USCITA' ?></p>
        <p class="ora"><?= e($r['ora']) ?></p>
        <p class="data"><?= e($data) ?></p>
        <?php if ($r['esito'] === 'duplicata'): ?>
            <p class="tenue piccolo">Timbratura già registrata pochi secondi fa: non è stata duplicata.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
