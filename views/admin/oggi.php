<?php
use App\Formato;

$nome = static fn (array $d): string => $d['cognome'] . ' ' . $d['nome'];
$linkMese = static fn (array $d): string => url('/admin/timbrature?dip=' . $d['id'] . '&mese=' . $meseTesto);
?>
<h1><?= e(ucfirst(Formato::dataLunga($adesso))) ?></h1>

<div class="griglia">
    <div class="pannello">
        <h2>In ufficio ora (<?= count($presenti) ?>)</h2>
        <?php if ($presenti === []): ?>
            <p class="tenue">Nessuno risulta entrato.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($presenti as $p): ?>
                    <li><?= e($nome($p['dipendente'])) ?> <span class="tenue">dalle <?= e($p['dalle']->format('H:i')) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="pannello">
        <h2>Timbrature di oggi</h2>
        <?php if ($righe === []): ?>
            <p class="tenue">Ancora nessuna timbratura.</p>
        <?php else: ?>
            <table>
                <tbody>
                <?php foreach ($righe as $r): ?>
                    <tr>
                        <td class="num"><?= e($r['ora']->format('H:i')) ?></td>
                        <td><?= e($r['verso']) ?></td>
                        <td><a href="<?= e($linkMese($r['dipendente'])) ?>"><?= e($nome($r['dipendente'])) ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<div class="pannello">
    <h2>Anomalie del mese (<?= count($anomalie) ?>)</h2>
    <?php if ($anomalie === []): ?>
        <p class="tenue">Nessuna anomalia nei giorni già trascorsi.</p>
    <?php else: ?>
        <table>
            <tbody>
            <?php foreach ($anomalie as $a): ?>
                <tr class="anomalia">
                    <td><?= e((new DateTimeImmutable($a['data']))->format('d/m')) ?></td>
                    <td><a href="<?= e($linkMese($a['dipendente'])) ?>"><?= e($nome($a['dipendente'])) ?></a></td>
                    <td><?= e(Formato::anomalia($a['codice'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
