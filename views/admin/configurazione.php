<?php
use App\Http\Csrf;
?>
<h1>Configurazione</h1>

<?php if ($errori !== []): ?>
    <div class="avviso avviso-errore">
        <?php foreach ($errori as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<form class="pannello" method="post" action="<?= e(url('/admin/configurazione')) ?>" enctype="multipart/form-data">
    <?= Csrf::campo() ?>
    <h2>Azienda</h2>
    <label for="ragione_sociale">Ragione sociale</label>
    <input id="ragione_sociale" name="ragione_sociale" maxlength="200" required value="<?= e($v['ragione_sociale']) ?>">

    <label for="logo">Logo <span class="tenue">(PNG o JPEG, massimo 1 MB; compare nel PDF del report)</span></label>
    <?php if ($haLogo): ?>
        <p><img src="<?= e(url('/logo')) ?>" alt="Logo attuale" class="logo-anteprima"></p>
        <label class="campo-check"><input type="checkbox" name="rimuovi_logo" value="1"> Rimuovi il logo</label>
    <?php endif; ?>
    <input id="logo" name="logo" type="file" accept="image/png,image/jpeg">

    <h2 class="mt">Calcolo delle ore</h2>
    <div class="griglia">
        <div>
            <label for="arrotondamento_passo">Arrotondamento</label>
            <select id="arrotondamento_passo" name="arrotondamento_passo">
                <?php foreach ($passi as $p): ?>
                    <option value="<?= $p ?>" <?= (string) $p === (string) $v['arrotondamento_passo'] ? 'selected' : '' ?>>
                        <?= $p === 0 ? 'Nessuno (minuti esatti)' : "A {$p} minuti" ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="soglia_doppio_tocco">Ignora un secondo tocco entro (secondi)</label>
            <input id="soglia_doppio_tocco" name="soglia_doppio_tocco" type="number" min="0" max="600" value="<?= e($v['soglia_doppio_tocco']) ?>">
        </div>
    </div>
    <div class="griglia">
        <div>
            <label for="arrotondamento_totale">Totale giornaliero, per difetto</label>
            <select id="arrotondamento_totale" name="arrotondamento_totale">
                <?php foreach ($passi as $p): ?>
                    <option value="<?= $p ?>" <?= (string) $p === (string) $v['arrotondamento_totale'] ? 'selected' : '' ?>>
                        <?= $p === 0 ? 'Nessuno (minuti esatti)' : "A {$p} minuti" ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <p class="tenue piccolo">Con l'arrotondamento l'entrata va al blocco successivo e l'uscita al precedente
        (es. a 15 minuti: entrata 8:07 → 8:15, uscita 17:08 → 17:00). Le timbrature originali restano salvate.<br>
        Il totale giornaliero si arrotonda dopo, sempre per difetto (es. a 15 minuti: 8 h 07 → 8 h 00, 7 h 56 → 7 h 45) e così i totali del mese sono sempre multipli del passo.</p>

    <h2 class="mt">Sicurezza della timbratura</h2>
    <label for="tipo_tag">Tipo di tag NFC</label>
    <select id="tipo_tag" name="tipo_tag">
        <option value="classico" <?= $v['tipo_tag'] === 'classico' ? 'selected' : '' ?>>Classico (NTAG213/215): indirizzo fisso</option>
        <option value="crittografato" <?= $v['tipo_tag'] === 'crittografato' ? 'selected' : '' ?>>Crittografato (NTAG 424 DNA): indirizzo diverso a ogni tocco</option>
    </select>
    <p class="tenue piccolo">Con il tag crittografato un indirizzo copiato non funziona più. QR code e comando rapido, che non
        passano dal tag, timbrano solo dalle reti indicate qui sotto; se l'elenco è vuoto non timbrano. Il tocco del tag
        crittografato è già garantito dalla firma, quindi non è soggetto al controllo sulle reti. La chiave e le istruzioni
        sono nella pagina <a href="<?= e(url('/admin/tag')) ?>">Tag e QR</a>.</p>

    <label for="ip_consentiti">Reti da cui si può timbrare <span class="tenue">(una per riga; vuoto = da qualsiasi rete)</span></label>
    <textarea id="ip_consentiti" name="ip_consentiti" rows="3" placeholder="93.40.1.2&#10;192.168.1.0/24"><?= e($v['ip_consentiti']) ?></textarea>
    <p class="tenue piccolo">Il tuo indirizzo attuale è <strong><?= e($ipAttuale) ?></strong>
        <?= $ipAttualeConsentito ? '(consentito)' : '(non consentito con le impostazioni salvate)' ?>.
        Se il telefono è collegato al Wi-Fi dell'ufficio, di solito vede l'IP pubblico della connessione aziendale.</p>

    <label for="link_comando_rapido">Link al comando rapido per iPhone <span class="tenue">(facoltativo)</span></label>
    <input id="link_comando_rapido" name="link_comando_rapido" type="url" placeholder="https://www.icloud.com/shortcuts/…" value="<?= e($v['link_comando_rapido']) ?>">

    <div class="azioni mt"><button type="submit">Salva</button></div>
</form>

<div class="pannello">
    <h2>Chiusure aziendali</h2>
    <p class="tenue piccolo">Le festività nazionali (Capodanno, Pasqua e Pasquetta, 25 aprile, 1° maggio, 2 giugno, Ferragosto,
        Ognissanti, 8, 25 e 26 dicembre) sono già considerate. Qui aggiungi ponti, ferie collettive e il santo patrono.</p>
    <form class="azioni" method="post" action="<?= e(url('/admin/chiusure/aggiungi')) ?>">
        <?= Csrf::campo() ?>
        <div>
            <label for="data">Data</label>
            <input id="data" name="data" type="date" required>
        </div>
        <div class="spinto">
            <label for="descrizione">Descrizione</label>
            <input id="descrizione" name="descrizione" maxlength="100" placeholder="es. Santo patrono">
        </div>
        <div class="allinea-basso"><button type="submit">Aggiungi</button></div>
    </form>
    <?php if ($chiusure !== []): ?>
        <table class="mt">
            <tbody>
            <?php foreach ($chiusure as $c): ?>
                <tr>
                    <td><?= e((new DateTimeImmutable($c['data']))->format('d/m/Y')) ?></td>
                    <td><?= e($c['descrizione']) ?></td>
                    <td class="num">
                        <form method="post" action="<?= e(url('/admin/chiusure/elimina')) ?>" class="inline" data-conferma="Eliminare la chiusura?">
                            <?= Csrf::campo() ?>
                            <input type="hidden" name="data" value="<?= e($c['data']) ?>">
                            <button type="submit" class="btn-secondario btn-piccolo">Elimina</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="pannello">
    <h2>Backup</h2>
    <p class="tenue piccolo">Scarica una copia completa del database (dipendenti, timbrature, configurazione). Per ripristinarla
        si importa il file con phpMyAdmin. Conservala in un posto sicuro: contiene dati personali.</p>
    <form method="post" action="<?= e(url('/admin/backup')) ?>">
        <?= Csrf::campo() ?>
        <button type="submit" class="btn-secondario">Scarica backup</button>
    </form>
</div>
