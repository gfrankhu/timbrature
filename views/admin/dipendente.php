<p class="piccolo"><a href="<?= e(url('/admin/dipendenti')) ?>">← Dipendenti</a></p>
<h1><?= e($d['cognome'] . ' ' . $d['nome']) ?> <?= (int) $d['attivo'] ? '' : '<span class="etichetta">cessato</span>' ?></h1>

<div class="pannello">
    <h2>Ferie usate</h2>
    <?php $giorni = static fn (int $n) => $n . ($n === 1 ? ' giorno' : ' giorni'); ?>
    <p>Questo mese: <strong><?= e($giorni($ferie['mese_giorni'])) ?></strong> (<?= e(App\Tempo::formatoOre($ferie['mese_minuti'])) ?> ore)
        · Dal 1° gennaio: <strong><?= e($giorni($ferie['anno_giorni'])) ?></strong> (<?= e(App\Tempo::formatoOre($ferie['anno_minuti'])) ?> ore)</p>
    <p class="tenue piccolo">I giorni contano le ferie a giornata intera; le ore comprendono anche le ferie a ore e quelle già segnate per i prossimi giorni del mese.</p>
</div>

<div class="pannello">
    <h2>Telefono</h2>
    <?php if ($linkAttivazione !== null): ?>
        <div class="avviso avviso-ok">Link di attivazione generato. Valido 24 ore, si può usare una sola volta.</div>
        <div class="griglia">
            <div>
                <p>Fai inquadrare questo QR al dipendente con il <strong>suo</strong> telefono:</p>
                <img data-qr="<?= e($linkAttivazione) ?>" alt="QR code di attivazione">
            </div>
            <div>
                <p>Oppure invia il link (WhatsApp, email…):</p>
                <div class="token mono" id="link-attivazione"><?= e($linkAttivazione) ?></div>
                <div class="azioni"><button type="button" class="btn-secondario btn-piccolo" data-copia="#link-attivazione">Copia link</button></div>
                <p class="tenue piccolo">Il link non sarà più visibile dopo aver lasciato questa pagina.</p>
            </div>
        </div>
    <?php elseif ($dispositivo): ?>
        <p>Telefono attivo dal <?= e(App\Tempo::daUtc($dispositivo['creato_il'])->format('d/m/Y H:i')) ?>
            <?php if ($dispositivo['ultimo_uso']): ?> · ultima timbratura <?= e(App\Tempo::daUtc($dispositivo['ultimo_uso'])->format('d/m/Y H:i')) ?><?php endif; ?>
        </p>
        <p class="tenue piccolo"><?= e(mb_strimwidth((string) $dispositivo['user_agent'], 0, 120, '…')) ?></p>
    <?php else: ?>
        <p class="tenue">Nessun telefono attivo.</p>
    <?php endif; ?>
    <?php if ((int) $d['attivo']): ?>
        <div class="azioni">
            <form method="post" action="<?= e(url('/admin/dipendenti/' . $d['id'] . '/codice')) ?>" class="inline"
                <?= $dispositivo ? 'data-conferma="Il telefono attuale verrà disattivato quando il nuovo link sarà usato. Continuare?"' : '' ?>>
                <?= App\Http\Csrf::campo() ?>
                <button type="submit"><?= $dispositivo ? 'Attiva un nuovo telefono' : 'Genera link di attivazione' ?></button>
            </form>
            <?php if ($dispositivo): ?>
                <form method="post" action="<?= e(url('/admin/dipendenti/' . $d['id'] . '/revoca')) ?>" class="inline" data-conferma="Revocare il telefono? Non potrà più timbrare.">
                    <?= App\Http\Csrf::campo() ?>
                    <button type="submit" class="btn-pericolo">Revoca telefono</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<form class="pannello" method="post" action="<?= e(url('/admin/dipendenti/' . $d['id'])) ?>">
    <?= App\Http\Csrf::campo() ?>
    <h2>Anagrafica</h2>
    <?php $v = $d; include __DIR__ . '/_anagrafica.php'; ?>
    <label class="campo-check"><input type="checkbox" name="attivo" value="1" <?= (int) $d['attivo'] ? 'checked' : '' ?>> In servizio</label>
    <p class="tenue piccolo">Togliendo la spunta il dipendente risulta cessato: il telefono viene revocato e lo storico resta consultabile.</p>
    <div class="azioni"><button type="submit">Salva</button></div>
</form>

<div class="pannello">
    <h2>Orari contrattuali</h2>
    <div class="tabella-scroll">
        <table>
            <thead><tr><th>Dal</th><?php for ($g = 1; $g <= 7; $g++): ?><th class="num"><?= e(mb_substr(App\Formato::nomeGiorno($g), 0, 3)) ?></th><?php endfor; ?><th></th></tr></thead>
            <tbody>
            <?php foreach ($orari as $o): ?>
                <tr>
                    <td><?= e((new DateTimeImmutable($o['dal']))->format('d/m/Y')) ?></td>
                    <?php for ($g = 1; $g <= 7; $g++): ?><td class="num"><?= e(App\Tempo::formatoOre($o['minuti'][$g])) ?></td><?php endfor; ?>
                    <td class="num">
                        <?php if (count($orari) > 1): ?>
                            <form method="post" action="<?= e(url('/admin/dipendenti/' . $d['id'] . '/orario/elimina')) ?>" class="inline" data-conferma="Eliminare questo orario?">
                                <?= App\Http\Csrf::campo() ?>
                                <input type="hidden" name="dal" value="<?= e($o['dal']) ?>">
                                <button type="submit" class="btn-pericolo btn-piccolo">Elimina</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <form method="post" action="<?= e(url('/admin/dipendenti/' . $d['id'] . '/orario')) ?>">
        <?= App\Http\Csrf::campo() ?>
        <h2>Nuovo orario</h2>
        <p class="tenue piccolo">Un cambio d'orario vale dalla data indicata in poi: i mesi precedenti restano calcolati con l'orario vecchio.</p>
        <?php $orario = $orari[0]['minuti'] ?? []; $dal = $oggi; include __DIR__ . '/_orario.php'; ?>
        <div class="azioni"><button type="submit">Salva orario</button></div>
    </form>
</div>

<p><a href="<?= e(url('/admin/timbrature?dip=' . $d['id'])) ?>">Vedi timbrature del mese →</a></p>
