<div class="azioni">
    <h1 class="spinto">Dipendenti</h1>
    <a class="btn" href="<?= e(url('/admin/dipendenti/nuovo')) ?>">Nuovo dipendente</a>
</div>

<div class="pannello tabella-scroll">
    <?php if ($dipendenti === []): ?>
        <p class="tenue">Nessun dipendente. Inizia creando il primo.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Cognome e nome</th><th>Matricola</th><th>Telefono</th><th>Stato</th></tr></thead>
            <tbody>
            <?php foreach ($dipendenti as $d): ?>
                <tr>
                    <td><a href="<?= e(url('/admin/dipendenti/' . $d['id'])) ?>"><?= e($d['cognome'] . ' ' . $d['nome']) ?></a></td>
                    <td><?= e($d['matricola']) ?></td>
                    <td>
                        <?php if ($d['dispositivo']): ?>
                            <span class="etichetta etichetta-ok">attivo</span>
                        <?php elseif ((int) $d['attivo']): ?>
                            <span class="etichetta">da attivare</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $d['attivo'] ? 'In servizio' : '<span class="tenue">Cessato</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
