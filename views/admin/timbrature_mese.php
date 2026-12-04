<?php
use App\Formato;
use App\Http\Csrf;
use App\Tempo;

$sceltaTipo = static function (string $selezionato): string {
    $html = '<select name="tipo" required>';
    foreach (['ferie', 'malattia', 'altra'] as $t) {
        $html .= '<option value="' . $t . '"' . ($t === $selezionato ? ' selected' : '') . '>' . e(Formato::tipoAssenza($t)) . '</option>';
    }
    return $html . '</select>';
};
$nascosti = static fn () => Csrf::campo()
    . '<input type="hidden" name="dip" value="' . (int) ($dip['id'] ?? 0) . '">'
    . '<input type="hidden" name="mese" value="' . e($meseTesto) . '">';
?>
<h1>Timbrature</h1>

<form class="pannello azioni" method="get" action="<?= e(url('/admin/timbrature')) ?>">
    <div>
        <label for="dip">Dipendente</label>
        <select id="dip" name="dip" required>
            <option value="">— scegli —</option>
            <?php foreach ($dipendenti as $d): ?>
                <option value="<?= (int) $d['id'] ?>" <?= (int) ($dip['id'] ?? 0) === (int) $d['id'] ? 'selected' : '' ?>>
                    <?= e($d['cognome'] . ' ' . $d['nome']) ?><?= (int) $d['attivo'] ? '' : ' (cessato)' ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="mese">Mese</label>
        <input id="mese" name="mese" type="month" value="<?= e($meseTesto) ?>">
    </div>
    <div class="allinea-basso"><button type="submit">Mostra</button></div>
</form>

<?php if ($report !== null): $tot = $report['totali']; ?>
    <h2><?= e($dip['cognome'] . ' ' . $dip['nome']) ?> — <?= e(Formato::meseAnno($anno, $mese)) ?></h2>
    <?php if ($tot['anomalie'] > 0): ?>
        <div class="avviso avviso-attenzione"><?= (int) $tot['anomalie'] ?> anomalie da controllare (righe evidenziate).</div>
    <?php endif; ?>

    <?php $primoDelMese = sprintf('%04d-%02d-01', $anno, $mese); $ultimoDelMese = (new DateTimeImmutable($primoDelMese))->format('Y-m-t'); ?>
    <details class="pannello">
        <summary><strong>Ferie, malattia, assenze per periodo</strong></summary>
        <p class="tenue piccolo">Segna a giornata intera tutti i giorni lavorativi del periodo; sabati, domeniche, festivi e chiusure vengono saltati. Un'assenza già presente in quei giorni viene sostituita.</p>
        <form class="azioni" method="post" action="<?= e(url('/admin/assenze/periodo')) ?>">
            <?= $nascosti() ?>
            <?= $sceltaTipo('ferie') ?>
            <label>dal <input type="date" name="dal" required value="<?= e($primoDelMese) ?>"></label>
            <label>al <input type="date" name="al" required value="<?= e($ultimoDelMese) ?>"></label>
            <input type="text" name="nota" required placeholder="Nota (es. ferie estive)">
            <button type="submit">Segna periodo</button>
        </form>
        <form class="azioni" method="post" action="<?= e(url('/admin/assenze/togli-periodo')) ?>">
            <?= $nascosti() ?>
            <label>dal <input type="date" name="dal" required value="<?= e($primoDelMese) ?>"></label>
            <label>al <input type="date" name="al" required value="<?= e($ultimoDelMese) ?>"></label>
            <input type="text" name="nota" required placeholder="Motivo">
            <button type="submit" class="btn-pericolo">Togli assenze nel periodo</button>
        </form>
    </details>

    <div class="pannello tabella-scroll">
        <table>
            <thead>
            <tr>
                <th>Giorno</th><th>Timbrature</th>
                <th class="num">Previste</th><th class="num">Lavorate</th><th class="num">Ord.</th>
                <th class="num">Straord.</th><th class="num">Mancanti</th><th class="num">Assenza</th><th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($report['giorni'] as $data => $g):
                $giorno = new DateTimeImmutable($data);
                $classi = [];
                if ($g->previsti === 0) { $classi[] = 'festivo'; }
                if ($g->anomalie !== []) { $classi[] = 'anomalia'; }
                ?>
                <tr class="<?= implode(' ', $classi) ?>">
                    <td><?= e(Formato::giornoBreve($giorno)) ?> <?= $giorno->format('d') ?></td>
                    <td>
                        <?php foreach ($perGiorno[$data] ?? [] as $i => $t): ?>
                            <details class="timbratura">
                                <summary class="mono" title="<?= e($t['fonte']) ?>"><?= $i % 2 === 0 ? 'E' : 'U' ?> <?= e($t['istante_locale']->format('H:i')) ?><?= $t['fonte'] === 'manuale' ? '*' : '' ?></summary>
                                <form method="post" action="<?= e(url('/admin/timbrature/modifica')) ?>">
                                    <?= $nascosti() ?>
                                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                    <input type="time" name="ora" required value="<?= e($t['istante_locale']->format('H:i')) ?>">
                                    <input type="text" name="nota" required placeholder="Motivo della correzione">
                                    <button type="submit" class="btn-piccolo">Modifica</button>
                                </form>
                                <form method="post" action="<?= e(url('/admin/timbrature/annulla')) ?>">
                                    <?= $nascosti() ?>
                                    <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                                    <input type="text" name="nota" required placeholder="Motivo dell'annullamento">
                                    <button type="submit" class="btn-pericolo btn-piccolo">Annulla timbratura</button>
                                </form>
                            </details>
                        <?php endforeach; ?>
                        <?php foreach ($g->anomalie as $a): ?><span class="etichetta"><?= e(Formato::anomalia($a)) ?></span> <?php endforeach; ?>
                    </td>
                    <td class="num"><?= $g->previsti ? e(Tempo::formatoOre($g->previsti)) : '' ?></td>
                    <td class="num"><?= $g->lavorati ? e(Tempo::formatoOre($g->lavorati)) : '' ?></td>
                    <td class="num"><?= $g->ordinari ? e(Tempo::formatoOre($g->ordinari)) : '' ?></td>
                    <td class="num"><?= $g->straordinari ? e(Tempo::formatoOre($g->straordinari)) : '' ?></td>
                    <td class="num"><?= $g->mancanti ? e(Tempo::formatoOre($g->mancanti)) : '' ?></td>
                    <td class="num"><?php if ($g->assenza): ?><span title="<?= e(Formato::tipoAssenza((string) $g->tipoAssenza)) ?>"><?= e(Tempo::formatoOre($g->assenza)) ?> <?= e(Formato::siglaAssenza((string) $g->tipoAssenza)) ?></span><?php endif; ?></td>
                    <td>
                        <details class="azioni-giorno">
                            <summary>Modifica</summary>
                            <form method="post" action="<?= e(url('/admin/timbrature/aggiungi')) ?>">
                                <?= $nascosti() ?>
                                <input type="hidden" name="data" value="<?= e($data) ?>">
                                <strong class="piccolo">Aggiungi timbratura</strong>
                                <input type="time" name="ora" required>
                                <input type="text" name="nota" required placeholder="Motivo (es. dimenticata)">
                                <button type="submit" class="btn-piccolo">Aggiungi</button>
                            </form>
                            <form method="post" action="<?= e(url('/admin/assenze/salva')) ?>">
                                <?= $nascosti() ?>
                                <input type="hidden" name="data" value="<?= e($data) ?>">
                                <strong class="piccolo">Assenza</strong>
                                <?php $ass = $assenze[$data] ?? null; ?>
                                <?= $sceltaTipo($ass['tipo'] ?? 'altra') ?>
                                <label class="campo-check"><input type="checkbox" name="giornata_intera" value="1" data-giornata-intera="#ore-<?= e($data) ?>" <?= $ass && $ass['giornata_intera'] ? 'checked' : '' ?>> Giornata intera</label>
                                <input type="text" id="ore-<?= e($data) ?>" name="ore" placeholder="Ore, es. 2:00" inputmode="numeric"
                                       value="<?= $ass && !$ass['giornata_intera'] ? e(Tempo::formatoOre($ass['minuti'])) : '' ?>" <?= $ass && $ass['giornata_intera'] ? 'disabled' : '' ?>>
                                <input type="text" name="nota" required placeholder="Motivo">
                                <button type="submit" class="btn-piccolo">Salva assenza</button>
                            </form>
                            <?php if ($ass): ?>
                                <form method="post" action="<?= e(url('/admin/assenze/elimina')) ?>">
                                    <?= $nascosti() ?>
                                    <input type="hidden" name="data" value="<?= e($data) ?>">
                                    <input type="text" name="nota" required placeholder="Motivo">
                                    <button type="submit" class="btn-pericolo btn-piccolo">Togli assenza</button>
                                </form>
                            <?php endif; ?>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
            <tr>
                <th colspan="2">Totali</th>
                <th class="num"><?= e(Tempo::formatoOre($tot['previsti'])) ?></th>
                <th class="num"><?= e(Tempo::formatoOre($tot['lavorati'])) ?></th>
                <th class="num"><?= e(Tempo::formatoOre($tot['ordinari'])) ?></th>
                <th class="num"><?= e(Tempo::formatoOre($tot['straordinari'])) ?></th>
                <th class="num"><?= e(Tempo::formatoOre($tot['mancanti'])) ?></th>
                <th class="num"><?= e(Tempo::formatoOre($tot['assenza'])) ?></th>
                <th></th>
            </tr>
            </tfoot>
        </table>
    </div>
    <p class="tenue piccolo">E = entrata, U = uscita, * = inserita a mano. Clicca su un orario per modificarlo o annullarlo.</p>
<?php endif; ?>
