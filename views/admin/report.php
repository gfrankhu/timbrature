<?php
use App\Formato;
use App\Tempo;

$anomalieTotali = array_sum(array_map(static fn ($r) => $r['totali']['anomalie'], $reports));
?>
<h1>Report mensile</h1>

<form class="pannello azioni" method="get" action="<?= e(url('/admin/report')) ?>">
    <div>
        <label for="mese">Mese</label>
        <input id="mese" name="mese" type="month" value="<?= e($meseTesto) ?>">
    </div>
    <div class="allinea-basso"><button type="submit">Mostra</button></div>
</form>

<h2><?= e(Formato::meseAnno($anno, $mese)) ?></h2>
<?php if ($anomalieTotali > 0): ?>
    <div class="avviso avviso-attenzione">Ci sono <?= (int) $anomalieTotali ?> anomalie: controllale prima di inviare il report al consulente.</div>
<?php endif; ?>

<div class="pannello tabella-scroll">
    <table>
        <thead>
        <tr><th>Dipendente</th><th class="num">Previste</th><th class="num">Lavorate</th><th class="num">Ordinarie</th>
            <th class="num">Straord.</th><th class="num">Mancanti</th><th class="num">Ferie</th><th class="num">Malattia</th><th class="num">Altra ass.</th><th class="num">Anomalie</th></tr>
        </thead>
        <tbody>
        <?php foreach ($reports as $r): $t = $r['totali']; $d = $r['dipendente']; ?>
            <tr class="<?= $t['anomalie'] > 0 ? 'anomalia' : '' ?>">
                <td><a href="<?= e(url('/admin/timbrature?dip=' . $d['id'] . '&mese=' . $meseTesto)) ?>"><?= e($d['cognome'] . ' ' . $d['nome']) ?></a></td>
                <td class="num"><?= e(Tempo::formatoOre($t['previsti'])) ?></td>
                <td class="num"><?= e(Tempo::formatoOre($t['lavorati'])) ?></td>
                <td class="num"><?= e(Tempo::formatoOre($t['ordinari'])) ?></td>
                <td class="num"><?= e(Tempo::formatoOre($t['straordinari'])) ?></td>
                <td class="num"><?= e(Tempo::formatoOre($t['mancanti'])) ?></td>
                <td class="num"><?= e(Tempo::formatoOre($t['ferie'])) ?></td>
                <td class="num"><?= e(Tempo::formatoOre($t['malattia'])) ?></td>
                <td class="num"><?= e(Tempo::formatoOre($t['altra'])) ?></td>
                <td class="num"><?= (int) $t['anomalie'] ?: '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="azioni">
    <?php foreach ($esportatori as $id => $esp): ?>
        <a class="btn <?= $id === 'pdf' ? '' : 'btn-secondario' ?>" href="<?= e(url('/admin/report/scarica?mese=' . $meseTesto . '&formato=' . $id)) ?>">Scarica <?= e($esp->nome()) ?></a>
    <?php endforeach; ?>
</div>
