<h1>Tag NFC e QR code</h1>

<?php if (!$https): ?>
    <div class="avviso avviso-attenzione non-stampare">Il sito non è aperto in HTTPS: attiva il certificato SSL sull'hosting prima di
        scrivere il tag, altrimenti i telefoni non conserveranno il riconoscimento.</div>
<?php endif; ?>

<div class="pannello centro">
    <h2><?= e($ragioneSociale !== '' ? $ragioneSociale : 'Timbratura') ?></h2>
    <p>Avvicina il telefono al tag oppure inquadra il QR code</p>
    <img data-qr="<?= e($urlTimbra) ?>" alt="QR code per timbrare">
    <p class="token piccolo" id="url-timbra"><?= e($urlTimbra) ?></p>
</div>

<div class="azioni">
    <button type="button" data-stampa>Stampa il cartello</button>
    <button type="button" class="btn-secondario" data-copia="#url-timbra">Copia l'indirizzo</button>
</div>

<div class="pannello non-stampare">
    <h2>Come scrivere il tag NFC</h2>
    <ol>
        <li>Procurati un tag NFC <strong>NTAG213 o NTAG215</strong> (adesivo o portachiavi, costano pochi euro).</li>
        <li>Installa sul telefono l'app gratuita <strong>NXP TagWriter</strong> (Android e iPhone).</li>
        <li>Apri l'app, scegli <em>Write tags → New dataset → Link / URL</em> e incolla l'indirizzo qui sopra.</li>
        <li>Avvicina il telefono al tag per scriverlo. Se l'app lo propone, puoi proteggere il tag in sola lettura
            (<em>Protect</em>) così nessuno potrà riscriverlo.</li>
        <li>Prova: avvicina un telefono già attivato al tag, deve aprirsi la pagina di conferma della timbratura.</li>
    </ol>
    <p class="tenue piccolo">Su Android basta avvicinare il telefono sbloccato. Su iPhone compare una notifica da toccare;
        per timbrare senza toccare nulla si può configurare l'automazione del comando rapido (vedi la scheda del dipendente).</p>
</div>
