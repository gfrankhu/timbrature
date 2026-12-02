<h1>Registro modifiche</h1>
<p class="tenue">Ogni correzione fatta dall'amministrazione, con il motivo indicato. Ultimi 200 interventi.</p>
<div class="pannello tabella-scroll">
    <?php if ($righe === []): ?>
        <p class="tenue">Nessuna modifica registrata.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Quando</th><th>Chi</th><th>Cosa</th><th>Prima</th><th>Dopo</th><th>Motivo</th></tr></thead>
            <tbody>
            <?php
            $riassunto = static function (?string $json): string {
                if ($json === null) {
                    return '—';
                }
                $v = json_decode($json, true) ?: [];
                if (isset($v['istante'])) {
                    $s = App\Tempo::daUtc($v['istante'])->format('d/m/Y H:i');
                    return !empty($v['annullata']) ? "$s (annullata)" : $s;
                }
                if (isset($v['data'])) {
                    return (new DateTimeImmutable($v['data']))->format('d/m/Y') . ' ' . (!empty($v['giornata_intera']) ? 'giornata intera' : App\Tempo::formatoOre((int) $v['minuti']));
                }
                return '';
            };
            foreach ($righe as $r): ?>
                <tr>
                    <td><?= e(App\Tempo::daUtc($r['istante'])->format('d/m/Y H:i')) ?></td>
                    <td><?= e($r['username'] ?? '—') ?></td>
                    <td><?= e($r['entita']) ?></td>
                    <td><?= e($riassunto($r['prima'])) ?></td>
                    <td><?= e($riassunto($r['dopo'])) ?></td>
                    <td><?= e($r['nota']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
