<h1>Attiva questo telefono</h1>
<p>Premi il pulsante per abbinare <strong>questo telefono</strong> al tuo profilo. Dopo l'attivazione potrai timbrare avvicinando il telefono al tag all'ingresso.</p>
<p class="tenue piccolo">Fallo dal tuo telefono personale, con il browser che usi di solito. Il link funziona una sola volta.</p>
<form method="post" action="<?= e(url('/attiva/' . rawurlencode($codice))) ?>">
    <?= App\Http\Csrf::campo() ?>
    <div class="azioni"><button type="submit">Attiva questo telefono</button></div>
</form>
