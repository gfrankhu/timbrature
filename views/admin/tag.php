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

<?php if ($cripto): ?>
    <?php if (!$reteLimitata): ?>
        <div class="avviso avviso-attenzione non-stampare">Con il tag crittografato il QR code qui sopra non timbra finché non indichi le
            <a href="<?= e(url('/admin/configurazione')) ?>">reti consentite</a>. Se non ti serve, non stampare il cartello.</div>
    <?php endif; ?>
    <div class="pannello non-stampare">
        <h2>Programmare il tag crittografato (NTAG 424 DNA)</h2>
        <p><strong>Con Android:</strong> installa l'app «Tag Timbrature» (fornita insieme a questo programma, non è sul Play Store),
            incolla l'indirizzo e la chiave qui sotto con i pulsanti <em>Copia</em>, avvicina il tag e tienilo fermo finché compare «✓ FATTO».
            L'app fa da sola tutti i passi elencati sotto; anche la chiave principale del tag diventa uguale a questa chiave.
            Controlla bene l'indirizzo: se è sbagliato, toccando il tag compare «Not Found».</p>
        <p>Con un'altra app che sa configurare il tag (NXP TagXplorer con lettore USB, oppure «NFC Developer App» su iPhone) imposta:</p>
        <ol>
            <li><strong>Indirizzo (modello):</strong> <span class="token piccolo" id="url-modello"><?= e($urlModello) ?></span>
                <button type="button" class="btn-secondario btn-piccolo" data-copia="#url-modello">Copia</button></li>
            <li><strong>Messaggio dinamico (SDM):</strong> attivo, con UID e contatore cifrati al posto di <code>e=…</code> e la firma CMAC al posto di <code>c=…</code>.
                Non inserire altri dati nel messaggio.</li>
            <li><strong>Chiave AES-128</strong> da mettere sia nella chiave «SDM meta read» sia in «SDM file read»:
                <span class="token piccolo" id="chiave-tag"><?= e($chiaveTag) ?></span>
                <button type="button" class="btn-secondario btn-piccolo" data-copia="#chiave-tag">Copia</button></li>
            <li>Cambia anche la chiave principale del tag (di fabbrica è tutta a zeri) e conservala: serve per riscrivere il tag.</li>
        </ol>
        <p class="tenue piccolo">Questa chiave è segreta: non pubblicarla e non incollarla in chat. Compare anche nel backup del database.
            Prova con il tag: avvicina un telefono già attivato, deve comparire la conferma; riaprendo lo stesso indirizzo copiato
            dalla cronologia, dopo un minuto, la timbratura viene rifiutata.</p>
        <form method="post" action="<?= e(url('/admin/tag/chiave')) ?>" data-conferma="Creare una nuova chiave? I tag già programmati smetteranno di funzionare finché non li riprogrammi. Prima copia e conserva la chiave attuale: l'app Android la chiede («Chiave attuale del tag») per riprogrammarli.">
            <?= \App\Http\Csrf::campo() ?>
            <button type="submit" class="btn-secondario">Crea una nuova chiave</button>
        </form>
    </div>
<?php else: ?>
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
<?php endif; ?>
