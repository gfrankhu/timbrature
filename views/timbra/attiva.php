<div class="esito esito-ok">
    <div class="icona" aria-hidden="true">✓</div>
    <h1>Telefono attivato</h1>
    <p>Ciao <?= e($nome) ?>, questo telefono ora è abbinato al tuo profilo.</p>
</div>

<?php if (!$iphone): ?>
    <h2>Come si timbra</h2>
    <ol>
        <li>Sblocca il telefono e controlla che l'NFC sia attivo.</li>
        <li>Avvicina il retro del telefono al tag all'ingresso.</li>
        <li>Si apre la pagina di conferma con l'ora registrata.</li>
    </ol>
    <p class="tenue piccolo">Se non hai l'NFC puoi inquadrare il QR code vicino al tag con la fotocamera. Non cancellare i dati del browser: il telefono andrebbe riattivato.</p>
<?php else: ?>
    <h2>Metodo semplice</h2>
    <ol>
        <li>Sblocca l'iPhone e avvicina la parte alta al tag all'ingresso.</li>
        <li>Tocca la notifica che compare: si apre la conferma con l'ora.</li>
    </ol>

    <h2>Metodo automatico (consigliato)</h2>
    <p>Con l'app <strong>Comandi Rapidi</strong> la timbratura avviene da sola appena avvicini l'iPhone al tag, senza toccare notifiche.</p>
    <ol>
        <?php if ($linkComandoRapido !== ''): ?>
            <li><a href="<?= e($linkComandoRapido) ?>">Installa il comando rapido «Timbra»</a>.</li>
        <?php else: ?>
            <li>Chiedi all'amministratore il link del comando rapido «Timbra» e installalo.</li>
        <?php endif; ?>
        <li>Durante l'installazione ti verranno chiesti due dati. Copiali da qui:
            <p class="piccolo mt"><strong>Indirizzo</strong></p>
            <div class="token mono" id="url-inst"><?= e($urlInstallazione) ?></div>
            <div class="azioni"><button type="button" class="btn-secondario btn-piccolo" data-copia="#url-inst">Copia indirizzo</button></div>
            <p class="piccolo mt"><strong>Codice personale</strong> (non condividerlo)</p>
            <div class="token mono" id="token"><?= e($token) ?></div>
            <div class="azioni"><button type="button" class="btn-secondario btn-piccolo" data-copia="#token">Copia codice</button></div>
        </li>
        <li>Apri Comandi Rapidi → <em>Automazione</em> → <em>Nuova automazione</em> → <em>NFC</em>, scansiona il tag dell'ingresso, scegli il comando «Timbra» e seleziona <em>Esegui immediatamente</em>.</li>
    </ol>
    <p class="tenue piccolo">Questa pagina non si potrà riaprire: se ti serve di nuovo il codice, chiedi all'amministratore una nuova attivazione.</p>
<?php endif; ?>
