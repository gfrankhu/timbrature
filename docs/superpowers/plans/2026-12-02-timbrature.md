# Timbrature Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Web app PHP/MySQL open source (GPL-3.0) per timbrature da telefono (tag NFC / QR / Comandi rapidi iOS) con amministrazione, calcolo ore ed export mensile PDF/CSV.

**Architecture:** PHP 8.1+ senza framework, front controller `index.php` + router minimale, logica di calcolo in classi pure testabili senza DB, repository PDO sottili, template PHP. Tutte le librerie esterne (FPDF, PHP QR Code) sono copiate in `vendor/` e versionate: installazione = upload FTP + procedura guidata.

**Tech Stack:** PHP ≥ 8.1, MySQL/MariaDB (InnoDB, utf8mb4), Apache + `.htaccess`/mod_rewrite, FPDF 1.86, PHP QR Code 1.1.4 (LGPL-3.0, compatibile GPL), JavaScript vanilla minimo. Test: runner PHP CLI scritto nel repo (`php tests/run.php`), nessun Composer.

**Spec:** `docs/superpowers/specs/2026-12-02-timbrature-design.md` (leggerlo insieme a questo piano: le sezioni §N citate sotto si riferiscono a lì).

## Global Constraints

- PHP ≥ 8.1; nessuna dipendenza installata con Composer; nessun build step.
- Licenza GPL-3.0 (`LICENSE` con testo completo); ogni libreria inclusa deve avere licenza compatibile.
- Installazione in sottocartella: il percorso base si ricava da `$_SERVER['SCRIPT_NAME']`, mai cablato.
- HTTPS obbligatorio; cookie `Secure; HttpOnly; SameSite=Lax; Path=<base>`.
- Fuso orario applicativo `Europe/Rome`; nel DB gli istanti sono `DATETIME` in **UTC**.
- Interfaccia e testi in italiano; identificatori del codice in italiano come nello spec (`dipendenti`, `timbrature`, …).
- `config/config.php` escluso da Git; nessuna credenziale o dato aziendale nel repo.
- Le timbrature non si cancellano mai: si annullano (`annullata = 1`). Il verso E/U non si memorizza.
- Tempi nei calcoli: **minuti interi** (secondi troncati).
- Codici anomalia: `manca_uscita`, `giorno_vuoto`, `assenza_in_chiusura`.
- Fonti timbratura: `nfc_qr_web`, `shortcut`, `manuale`.
- Soglia doppio tocco default **60 s**; codice attivazione valido **24 h**; login bloccato dopo **5** errori in **15 min** per IP, per 15 min.
- Ambito v1: niente postazione tablet/kiosk, niente tipologie di assenza, niente turni oltre mezzanotte.

## Review Focus

1. **Cambio ora legale** (ultima domenica di marzo/ottobre): le timbrature vanno raggruppate per giorno locale, e un giorno da 23/25 h non deve perdere o duplicare timbrature → test `testIntervalloGiornoUtcCambioOra` (Task 2).
2. **Timbratura manuale inserita "in mezzo"** (admin aggiunge un'entrata dimenticata prima di quelle esistenti, input non ordinato): l'accoppiamento deve seguire l'ordine orario → test `testTimbratureNonOrdinate` (Task 3).
3. **Cambio d'orario contrattuale a metà mese**: i giorni prima usano il vecchio orario → test `testOrarioCambiaAMetaMese` (Task 4).
4. **Richiesta a `/timbra` senza cookie, con token revocato o con Bearer errato** (anche anteprime di link di app di messaggistica): nessuna registrazione, risposta 401 → test `testTokenRevocatoNonRegistra` (Task 10).
5. **CSV aperto con Excel italiano**: nomi accentati e separatore corretti → test `testCsvBomSeparatoreAccenti` (Task 12).

---

## File Structure

```
index.php                     front controller: bootstrap, installer redirect, router dispatch
.htaccess                     rewrite → index.php; nega accesso a src/ views/ vendor/ config/ storage/ migrations/ tests/ docs/
LICENSE, README.md, .gitignore
config/.htaccess              Deny from all (anche in cartelle protette, difesa doppia)
src/bootstrap.php             autoload (namespace App\ → src/), timezone, error handling, carica config
src/Tempo.php                 conversioni UTC↔Europe/Rome, intervalli di giorno
src/Calcolo/Festivita.php     festività nazionali + chiusure
src/Calcolo/EsitoGiorno.php   value object risultato giornaliero
src/Calcolo/CalcoloGiorno.php calcolo puro di un giorno
src/Calcolo/ReportMese.php    aggrega i giorni di un dipendente nel mese
src/Timbratura/RegoleTimbratura.php   decisione pura: registra / duplicata / ip non consentito
src/Timbratura/ServizioTimbratura.php orchestration con DB (transazione, lock)
src/Db/Db.php                 wrapper PDO
src/Db/Migratore.php          applica migrations/NNN_*.sql
src/Repo/*.php                un repository per tabella
src/Auth/Token.php            generazione/hash token
src/Auth/Dispositivi.php      attivazione e riconoscimento
src/Auth/AuthAdmin.php        login, rate limit, sessione
src/Http/Router.php, Richiesta.php, Csrf.php, Vista.php
src/Controller/*.php          un controller per area
src/Export/Esportatore.php (interfaccia), EsportatorePdf.php, EsportatoreCsv.php, Esportatori.php (registro)
src/Backup.php                dump SQL
src/Install/Installatore.php
migrations/001_schema.sql
views/…                       template (layout.php, timbra/*, admin/*, install/*)
assets/app.css, assets/app.js
vendor/fpdf/, vendor/phpqrcode/
storage/.htaccess, storage/ (logo)
tests/run.php, tests/Assert.php, tests/*Test.php
docs/ios-comando-rapido.md
```

---

### Task 1: Repository, runner di test, bootstrap

**Files:**
- Create: `.gitignore`, `LICENSE`, `src/bootstrap.php`, `tests/run.php`, `tests/Assert.php`, `tests/BootstrapTest.php`

**Interfaces:**
- Produces: autoload `App\X\Y` → `src/X/Y.php`; `tests/run.php [filtro]` esegue ogni metodo `test*` delle classi `tests/*Test.php`, stampa `PASS/FAIL/SKIP nome`, exit code 1 se almeno un FAIL. Classe `Tests\Assert` con `uguale($atteso, $reale, string $msg = '')`, `vero(bool $c, string $msg = '')`, `eccezione(string $classe, callable $f)`; `Tests\Skip` eccezione per test saltati.

- [ ] **Step 1:** `git init` nella radice `Orario/`; `.gitignore` con `config/config.php`, `storage/*` (tranne `.htaccess`), `.idea/`, `.vscode/`. `LICENSE` = testo integrale GPL-3.0 da https://www.gnu.org/licenses/gpl-3.0.txt.
- [ ] **Step 2: Test che fallisce** — `tests/BootstrapTest.php`: `testAutoloadETimezone()` asserisce `date_default_timezone_get() === 'Europe/Rome'` e `class_exists(\App\Tempo::class)` è falso finché Task 2 non esiste → per ora asserire solo il fuso.
- [ ] **Step 3:** `php tests/run.php` → FAIL (bootstrap assente).
- [ ] **Step 4:** Implementare `src/bootstrap.php` (spl_autoload_register, `date_default_timezone_set('Europe/Rome')`, `mb_internal_encoding('UTF-8')`; carica `config/config.php` se esiste in costante `CONFIG` array, altrimenti `null`) e il runner.
- [ ] **Step 5:** `php tests/run.php` → `PASS BootstrapTest::testAutoloadETimezone`.
- [ ] **Step 6: Commit** — includere anche `docs/superpowers/` (spec e piano). `git commit -m "chore: struttura progetto, licenza GPL-3.0, runner test"`

### Task 2: Tempo e festività

**Files:**
- Create: `src/Tempo.php`, `src/Calcolo/Festivita.php`, `tests/TempoTest.php`, `tests/FestivitaTest.php`

**Interfaces:**
- Produces:
  - `Tempo::daUtc(string $utc): DateTimeImmutable` (input `'Y-m-d H:i:s'` UTC → oggetto in Europe/Rome)
  - `Tempo::aUtc(DateTimeImmutable $t): string` (→ `'Y-m-d H:i:s'` UTC)
  - `Tempo::intervalloGiornoUtc(string $data): array{0:string,1:string}` (inizio incluso, fine esclusa, in UTC)
  - `Tempo::minutoDelGiorno(DateTimeImmutable $t): int` (ore*60+minuti, secondi troncati)
  - `Festivita::nazionali(int $anno): array<string,string>` (`'Y-m-d' => nome`)
  - `Festivita::isChiusura(string $data, array $chiusureExtra): bool` (`$chiusureExtra` = lista di `'Y-m-d'`)

- [ ] **Step 1: Test che falliscono**

```php
function testIntervalloGiornoUtcCambioOra() {
    [$a, $b] = Tempo::intervalloGiornoUtc('2026-10-25');   // 25 ore
    Assert::uguale('2026-10-24 22:00:00', $a);
    Assert::uguale('2026-10-25 23:00:00', $b);
    [$a, $b] = Tempo::intervalloGiornoUtc('2026-03-29');   // 23 ore
    Assert::uguale('2026-03-28 23:00:00', $a);
    Assert::uguale('2026-03-29 22:00:00', $b);
}
function testConversioni() {
    Assert::uguale('08:52', Tempo::daUtc('2026-12-02 07:52:40')->format('H:i'));
    Assert::uguale('2026-07-01 06:30:00', Tempo::aUtc(new DateTimeImmutable('2026-07-01 08:30:00')));
    Assert::uguale(532, Tempo::minutoDelGiorno(new DateTimeImmutable('2026-12-02 08:52:59')));
}
function testFestivita2026() {
    $f = Festivita::nazionali(2026);
    foreach (['2026-01-01','2026-01-06','2026-04-05','2026-04-06','2026-04-25','2026-05-01',
              '2026-06-02','2026-08-15','2026-11-01','2026-12-08','2026-12-25','2026-12-26'] as $d)
        Assert::vero(isset($f[$d]), $d);
    Assert::uguale(12, count($f));
    Assert::vero(isset(Festivita::nazionali(2027)['2027-03-29'])); // Pasquetta 2027
    Assert::vero(Festivita::isChiusura('2026-08-14', ['2026-08-14']));
    Assert::vero(!Festivita::isChiusura('2026-12-02', []));
}
```

- [ ] **Step 2:** `php tests/run.php Tempo` e `php tests/run.php Festivita` → FAIL.
- [ ] **Step 3:** Implementare. Pasqua con `easter_days()` se l'estensione calendar esiste, altrimenti algoritmo di Gauss/Meeus (gli hosting non garantiscono `ext-calendar`: implementare direttamente Meeus e non usare `easter_days`).
- [ ] **Step 4:** Test → PASS.
- [ ] **Step 5: Commit** `feat: conversioni orarie e festività nazionali`

### Task 3: Calcolo di un giorno

**Files:**
- Create: `src/Calcolo/EsitoGiorno.php`, `src/Calcolo/CalcoloGiorno.php`, `tests/CalcoloGiornoTest.php`

**Interfaces:**
- Consumes: `Tempo::minutoDelGiorno`
- Produces:
  - `CalcoloGiorno::calcola(array $timbrature, int $minutiPrevisti, ?int $minutiAssenza, bool $assenzaGiornataIntera, int $passoArrotondamento): EsitoGiorno`
    - `$timbrature`: `list<DateTimeImmutable>` locali dello stesso giorno, ordine qualsiasi; `$passoArrotondamento` 0 = disattivo, altrimenti 5/10/15/30.
  - `EsitoGiorno` (proprietà pubbliche readonly): `int $previsti, $assenza, $dovuti, $lavorati, $ordinari, $straordinari, $mancanti`; `array $coppie` (`list<array{0:string,1:string}>` orari originali `'H:i'`); `?string $spaiata`; `array $anomalie` (`list<string>` codici).

Regole: §8 dello spec. Arrotondamento su minuti troncati: entrata `ceil(m/passo)*passo`, uscita `floor(m/passo)*passo`, coppia = `max(0, out-in)`. Assenza: giornata intera → `previsti`, altrimenti i minuti indicati. Anomalie: dispari → `manca_uscita`; `previsti>0`, zero timbrature, assenza nulla → `giorno_vuoto`; `previsti==0` e assenza > 0 → `assenza_in_chiusura`.

- [ ] **Step 1: Test che falliscono** (helper `t('08:52')` → `DateTimeImmutable('2026-12-02 08:52')`)

```php
function testGiornataNormale() {
    $e = CalcoloGiorno::calcola([t('08:52'),t('13:01'),t('14:00'),t('18:05')], 480, null, false, 0);
    Assert::uguale([494, 480, 14, 0], [$e->lavorati, $e->ordinari, $e->straordinari, $e->mancanti]);
    Assert::uguale([['08:52','13:01'],['14:00','18:05']], $e->coppie);
    Assert::uguale([], $e->anomalie);
}
function testArrotondamento15() {
    $e = CalcoloGiorno::calcola([t('08:52'),t('13:01'),t('14:00'),t('18:05')], 480, null, false, 15);
    Assert::uguale([480, 0], [$e->lavorati, $e->straordinari]);
    Assert::uguale(['08:52','13:01'], $e->coppie[0]);        // originali invariati
}
function testArrotondamentoCoppiaNegativa() {
    Assert::uguale(0, CalcoloGiorno::calcola([t('08:58'),t('09:05')], 480, null, false, 15)->lavorati);
}
function testTimbratureDispari() {
    $e = CalcoloGiorno::calcola([t('08:55'),t('13:02'),t('14:00')], 480, null, false, 0);
    Assert::uguale(247, $e->lavorati);
    Assert::uguale('14:00', $e->spaiata);
    Assert::uguale(['manca_uscita'], $e->anomalie);
}
function testTimbratureNonOrdinate() {
    $e = CalcoloGiorno::calcola([t('14:00'),t('18:00'),t('08:00'),t('12:00')], 480, null, false, 0);
    Assert::uguale([['08:00','12:00'],['14:00','18:00']], $e->coppie);
    Assert::uguale(480, $e->lavorati);
}
function testAssenzaAOre() {
    $e = CalcoloGiorno::calcola([t('08:00'),t('12:00'),t('13:00'),t('16:00')], 480, 120, false, 0);
    Assert::uguale([420, 120, 360, 360, 60, 0], [$e->lavorati,$e->assenza,$e->dovuti,$e->ordinari,$e->straordinari,$e->mancanti]);
}
function testAssenzaGiornataIntera() {
    $e = CalcoloGiorno::calcola([], 480, null, true, 0);
    Assert::uguale([480, 0, 0], [$e->assenza, $e->dovuti, $e->mancanti]);
    Assert::uguale([], $e->anomalie);
}
function testGiornoVuoto() {
    $e = CalcoloGiorno::calcola([], 480, null, false, 0);
    Assert::uguale(480, $e->mancanti);
    Assert::uguale(['giorno_vuoto'], $e->anomalie);
}
function testLavoroInChiusura() {
    $e = CalcoloGiorno::calcola([t('09:00'),t('11:00')], 0, null, false, 0);
    Assert::uguale([120, 0, 120], [$e->lavorati, $e->ordinari, $e->straordinari]);
    Assert::uguale(['assenza_in_chiusura'], CalcoloGiorno::calcola([], 0, 60, false, 0)->anomalie);
}
```

- [ ] **Step 2:** `php tests/run.php CalcoloGiorno` → FAIL.
- [ ] **Step 3:** Implementare.
- [ ] **Step 4:** → PASS.
- [ ] **Step 5: Commit** `feat: calcolo ore giornaliero`

### Task 4: Report mensile di un dipendente

**Files:**
- Create: `src/Calcolo/ReportMese.php`, `tests/ReportMeseTest.php`

**Interfaces:**
- Consumes: `CalcoloGiorno::calcola`, `Festivita::isChiusura`, `Festivita::nazionali`
- Produces:
  - `ReportMese::genera(array $dipendente, int $anno, int $mese, array $timbrature, array $assenze, array $orari, array $chiusureExtra, int $passo): array`
    - `$dipendente`: riga DB (`id, nome, cognome, matricola`)
    - `$timbrature`: `list<DateTimeImmutable>` locali del mese (non annullate)
    - `$assenze`: `array<'Y-m-d', array{minuti:int, giornata_intera:bool}>`
    - `$orari`: `list<array{dal:'Y-m-d', minuti: array<int 1..7,int>}>` (1 = lunedì, ISO)
    - ritorna `['dipendente'=>…, 'anno'=>…, 'mese'=>…, 'giorni'=> array<'Y-m-d', EsitoGiorno>, 'totali'=> array{previsti,assenza,dovuti,lavorati,ordinari,straordinari,mancanti,anomalie:int}]`
  - `ReportMese::minutiPrevisti(string $data, array $orari, array $chiusureExtra): int` (0 se chiusura o nessun orario valido; orario = quello con `dal` massimo ≤ data)

- [ ] **Step 1: Test che falliscono**

```php
function testOrarioCambiaAMetaMese() {
    $orari = [['dal'=>'2026-01-01','minuti'=>[1=>480,2=>480,3=>480,4=>480,5=>480,6=>0,7=>0]],
              ['dal'=>'2026-12-16','minuti'=>[1=>240,2=>240,3=>240,4=>240,5=>240,6=>0,7=>0]]];
    Assert::uguale(480, ReportMese::minutiPrevisti('2026-12-15', $orari, []));
    Assert::uguale(240, ReportMese::minutiPrevisti('2026-12-16', $orari, []));
    Assert::uguale(0, ReportMese::minutiPrevisti('2026-12-08', $orari, []));   // Immacolata
    Assert::uguale(0, ReportMese::minutiPrevisti('2025-12-01', $orari, []));   // prima di ogni orario
}
function testTotaliMese() {
    // dicembre 2026, orario 8h lun-ven, nessuna timbratura, assenza intera il 2
    $r = ReportMese::genera(['id'=>1,'nome'=>'Mario','cognome'=>'Rossi','matricola'=>'7'], 2026, 12, [],
        ['2026-12-02'=>['minuti'=>0,'giornata_intera'=>true]],
        [['dal'=>'2026-01-01','minuti'=>[1=>480,2=>480,3=>480,4=>480,5=>480,6=>0,7=>0]]], [], 0);
    Assert::uguale(31, count($r['giorni']));
    // giorni lavorativi dic 2026: 23 feriali − 8,25 = 21 → 21*480 = 10080
    Assert::uguale(10080, $r['totali']['previsti']);
    Assert::uguale(480, $r['totali']['assenza']);
    Assert::uguale(9600, $r['totali']['mancanti']);
    Assert::uguale(20, $r['totali']['anomalie']);    // giorni_vuoti
}
```

- [ ] **Step 2:** → FAIL. **Step 3:** implementare (raggruppare timbrature per `format('Y-m-d')`). **Step 4:** → PASS.
- [ ] **Step 5: Commit** `feat: report mensile`

### Task 5: Regole di registrazione

**Files:**
- Create: `src/Timbratura/RegoleTimbratura.php`, `tests/RegoleTimbraturaTest.php`

**Interfaces:**
- Produces: `RegoleTimbratura::valuta(DateTimeImmutable $ora, array $timbratureOggi, int $sogliaSecondi, array $ipConsentiti, string $ip): array{esito:'registra'|'duplicata'|'ip_non_consentito', verso:?string}`
  - `$timbratureOggi`: `list<DateTimeImmutable>` valide del giorno locale, ordine qualsiasi.
  - `verso` per `registra`: `'E'` se il numero di timbrature di oggi è pari, `'U'` se dispari; per `duplicata`: il verso dell'ultima esistente.
  - `$ipConsentiti` vuoto = nessun filtro; voci IPv4 esatte o CIDR (`192.168.1.0/24`), IPv6 solo esatte.
  - `RegoleTimbratura::ipConsentito(string $ip, array $consentiti): bool`

- [ ] **Step 1: Test che falliscono**

```php
function testPrimaDelGiornoEntrata()   { Assert::uguale(['esito'=>'registra','verso'=>'E'], RegoleTimbratura::valuta(t('08:50'), [], 60, [], '1.2.3.4')); }
function testSecondaUscita()           { Assert::uguale('U', RegoleTimbratura::valuta(t('13:00'), [t('08:50')], 60, [], '1.2.3.4')['verso']); }
function testDoppioTocco()             { Assert::uguale(['esito'=>'duplicata','verso'=>'E'], RegoleTimbratura::valuta(new DateTimeImmutable('2026-12-02 08:50:59'), [t('08:50')], 60, [], 'x')); }
function testOltreSoglia()             { Assert::uguale('registra', RegoleTimbratura::valuta(new DateTimeImmutable('2026-12-02 08:51:01'), [t('08:50')], 60, [], 'x')['esito']); }
function testIp() {
    Assert::vero(RegoleTimbratura::ipConsentito('192.168.1.77', ['192.168.1.0/24']));
    Assert::vero(!RegoleTimbratura::ipConsentito('192.168.2.1', ['192.168.1.0/24', '10.0.0.1']));
    Assert::uguale('ip_non_consentito', RegoleTimbratura::valuta(t('08:50'), [], 60, ['10.0.0.1'], '10.0.0.2')['esito']);
}
```

- [ ] **Step 2:** → FAIL. **Step 3:** implementare. **Step 4:** → PASS.
- [ ] **Step 5: Commit** `feat: regole di registrazione timbrature`

### Task 6: Database, schema, repository

**Files:**
- Create: `migrations/001_schema.sql`, `src/Db/Db.php`, `src/Db/Migratore.php`, `src/Repo/{Dipendenti,Orari,Dispositivi,CodiciAttivazione,Timbrature,Assenze,Impostazioni,Chiusure,RegistroModifiche,Amministratori,TentativiLogin}Repo.php`, `tests/DbTest.php`, `tests/support/db.php`

**Interfaces:**
- Produces:
  - `Db::__construct(PDO $pdo)`; `Db::da(array $config): Db` (`ERRMODE_EXCEPTION`, `utf8mb4`, `SET time_zone = '+00:00'`); `query(string $sql, array $p = []): PDOStatement`; `uno(...)`: `?array`; `tutti(...)`: `array`; `transazione(callable $f): mixed`.
  - `Migratore::applica(Db $db, string $cartella): list<string>` — tabella `migrazioni(nome PK, applicata_il)`; applica in ordine i file non ancora applicati, ritorna i nomi applicati.
  - Repository (costruttore `(Db $db)`), metodi minimi usati dai task successivi:
    - `DipendentiRepo`: `tutti(bool $soloAttivi=false)`, `trova(int $id)`, `crea(array $d): int`, `aggiorna(int $id, array $d)`, `perUpdate(int $id): ?array` (`SELECT … FOR UPDATE`)
    - `OrariRepo`: `perDipendente(int $id): list<array{dal,minuti}>` (formato di Task 4), `salva(int $id, string $dal, array $minuti)`
    - `DispositiviRepo`: `attivoPerHash(string $hash): ?array` (join dipendente attivo, `revocato_il IS NULL`), `attivoPerDipendente(int $id): ?array`, `crea(int $dipId, string $hash, string $ua): int` (revoca prima gli altri del dipendente), `revoca(int $id)`, `tocca(int $id)`
    - `CodiciAttivazioneRepo`: `crea(int $dipId, string $hash, string $scadeUtc)`, `consuma(string $hash, string $oraUtc): ?int` (ritorna dipendente_id se valido, non usato, non scaduto; marca usato)
    - `TimbratureRepo`: `delGiorno(int $dipId, string $data): list<array>` e `delMese(int $dipId, int $anno, int $mese): list<array>` (non annullate, con `istante_locale` DateTimeImmutable aggiunto), `inserisci(int $dipId, string $istanteUtc, string $fonte, ?int $dispId, ?int $adminId, ?string $nota): int`, `aggiornaIstante(int $id, string $istanteUtc)`, `annulla(int $id)`, `trova(int $id)`
    - `AssenzeRepo`: `delMese(int $dipId, int $anno, int $mese)` (formato di Task 4), `salva(int $dipId, string $data, int $minuti, bool $intera)`, `elimina(int $dipId, string $data)`
    - `ImpostazioniRepo`: `tutte(): array` con default `['ragione_sociale'=>'', 'logo'=>'', 'arrotondamento_passo'=>'0', 'soglia_doppio_tocco'=>'60', 'ip_consentiti'=>'', 'link_comando_rapido'=>'']`, `imposta(string $k, string $v)`
    - `ChiusureRepo`: `date(): list<string>`, `tutte()`, `aggiungi(string $data, string $descr)`, `elimina(string $data)`
    - `RegistroModificheRepo`: `scrivi(int $adminId, string $entita, int $id, ?array $prima, ?array $dopo, string $nota)`, `ultimi(int $n = 100)`
    - `AmministratoriRepo`: `perUsername`, `tutti`, `crea(string $u, string $hash)`, `aggiornaPassword`, `elimina` (rifiuta se è l'ultimo)
    - `TentativiLoginRepo`: `registra(string $ip, string $utc)`, `conta(string $ip, string $daUtc): int`, `pulisci(string $ip)`

Schema = §11 dello spec, senza campi kiosk; `orari` con chiave `(dipendente_id, dal, giorno_settimana)`; `assenze` chiave `(dipendente_id, data)`; indice `timbrature(dipendente_id, istante)`; `dispositivi.token_hash` e `codici_attivazione.codice_hash` UNIQUE `CHAR(64)`.

- [ ] **Step 1:** `tests/support/db.php`: crea `Db` da env `TIMBRATURE_TEST_DSN`, `_USER`, `_PASS`; se assente lancia `Tests\Skip`. Ogni test ricrea il DB di prova (DROP di tutte le tabelle) e applica le migrazioni.
- [ ] **Step 2: Test che falliscono** — `testMigrazioniIdempotenti` (seconda `applica` ritorna `[]`), `testCodiceAttivazioneMonouso` (seconda `consuma` → null; codice scaduto → null), `testNuovoDispositivoRevocaIlPrecedente`, `testTimbratureDelGiornoUsaGiornoLocale` (istante UTC `2026-12-01 23:30:00` compare in `delGiorno(…, '2026-12-02')`), `testAnnullataEsclusa`, `testUltimoAdminNonEliminabile`.
- [ ] **Step 3:** Prerequisito: un MariaDB/MySQL di prova. In locale non c'è: installare MariaDB portable (zip da mariadb.org) oppure usare un DB di prova su Aruba; impostare le variabili d'ambiente. Run `php tests/run.php Db` → FAIL.
- [ ] **Step 4:** Implementare schema, `Db`, `Migratore`, repository.
- [ ] **Step 5:** → PASS (non SKIP: se SKIP il task non è verificato).
- [ ] **Step 6: Commit** `feat: schema MySQL, migrazioni e repository`

### Task 7: Nucleo HTTP

**Files:**
- Create: `index.php`, `.htaccess`, `config/.htaccess`, `storage/.htaccess`, `src/Http/{Router,Richiesta,Csrf,Vista}.php`, `views/layout.php`, `views/errore.php`, `assets/app.css`, `tests/HttpTest.php`

**Interfaces:**
- Produces:
  - `Richiesta::base(string $scriptName): string` (`/presenze/index.php` → `/presenze`; `/index.php` → `''`), `Richiesta::percorso(string $requestUri, string $base): string` (senza base né query, sempre con `/` iniziale), `Richiesta::ip(): string` (`REMOTE_ADDR`; non fidarsi di `X-Forwarded-For`)
  - `Router::aggiungi(string $metodo, string $schema, callable $azione)`; schema con parametri `{nome}`; `Router::risolvi(string $metodo, string $percorso): ?array{0:callable,1:array}`
  - `Csrf::token(): string`, `Csrf::verifica(?string $t): bool`, `Csrf::campo(): string` (input hidden)
  - `Vista::render(string $template, array $dati = [], string $layout = 'layout'): string`; helper globale `e(string $s): string` (htmlspecialchars), `url(string $percorso): string` (prefissa la base)
  - Header di sicurezza inviati da `index.php`: `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `X-Frame-Options: DENY`, CSP `default-src 'self'; img-src 'self' data:`.

- [ ] **Step 1: Test che falliscono** — `testBase` (casi sopra), `testPercorso` (`/presenze/timbra?x=1` con base `/presenze` → `/timbra`; `/presenze` → `/`), `testRouterParametri` (`/admin/dipendenti/{id}` con `/admin/dipendenti/12` → `['id'=>'12']`; metodo sbagliato → null), `testCsrf`.
- [ ] **Step 2:** → FAIL. **Step 3:** implementare; `index.php` reindirizza a `/install` se `CONFIG === null`. `.htaccess` principale con `RewriteBase` non cablato (usare `RewriteCond %{REQUEST_FILENAME} !-f` + `RewriteRule ^ index.php [L,QSA]`) e `RedirectMatch 404` per le cartelle interne. **Step 4:** → PASS.
- [ ] **Step 5:** Verifica manuale: `php -S localhost:8000` nella radice (il server integrato ignora `.htaccess`: usare `php -S localhost:8000 index.php`) → la pagina di errore/installer si apre.
- [ ] **Step 6: Commit** `feat: front controller, router, CSRF, viste`

### Task 8: Installazione guidata

**Files:**
- Create: `src/Install/Installatore.php`, `src/Controller/InstallController.php`, `views/install/{requisiti,form,fatto}.php`, `tests/InstallatoreTest.php`

**Interfaces:**
- Consumes: `Db::da`, `Migratore::applica`, `AmministratoriRepo::crea`, `ImpostazioniRepo::imposta`
- Produces:
  - `Installatore::requisiti(): list<array{nome:string, ok:bool, dettaglio:string}>` — PHP ≥ 8.1, estensioni `pdo_mysql`, `mbstring`, `gd` (per logo e QR), HTTPS attivo, `config/` e `storage/` scrivibili
  - `Installatore::scriviConfig(string $percorso, array $db): void` — file PHP che ritorna array, `var_export`, permessi 0640 se possibile
  - `Installatore::installa(array $dati): void` — connessione, migrazioni, primo admin (password ≥ 10 caratteri), ragione sociale, scrittura config **per ultima**
  - Route `GET/POST /install` attive solo se `CONFIG === null`; altrimenti 404.

- [ ] **Step 1: Test che falliscono** — `testScriviConfigRileggibile` (scrive in cartella temporanea, `require` ritorna lo stesso array, valori con apici sono preservati), `testInstallaCreaAdmin` (DB di prova, Skip senza DB).
- [ ] **Step 2:** → FAIL. **Step 3:** implementare. **Step 4:** → PASS.
- [ ] **Step 5:** Verifica manuale con DB di prova: installazione completa, poi `/install` → 404.
- [ ] **Step 6: Commit** `feat: installazione guidata`

### Task 9: Accesso amministratori

**Files:**
- Create: `src/Auth/AuthAdmin.php`, `src/Controller/AdminAuthController.php`, `src/Controller/AmministratoriController.php`, `views/admin/{login,amministratori}.php`, `views/admin/layout.php`, `tests/AuthAdminTest.php`

**Interfaces:**
- Consumes: `AmministratoriRepo`, `TentativiLoginRepo`
- Produces:
  - `AuthAdmin::accedi(string $u, string $p, string $ip): bool` (blocco: ≥ 5 tentativi falliti in 15 min → false senza verificare; successo pulisce i tentativi; `session_regenerate_id(true)`)
  - `AuthAdmin::adminCorrente(): ?array`, `AuthAdmin::richiedi(): array` (redirect a `/admin/login` se assente), `AuthAdmin::esci()`
  - Sessione: nome `timbrature_admin`, cookie Secure/HttpOnly/SameSite=Lax, path = base.
  - Route: `GET/POST /admin/login`, `POST /admin/logout`, `GET/POST /admin/amministratori` (crea, elimina, cambio propria password).
  - Layout admin con menu: Oggi, Dipendenti, Timbrature, Report, Configurazione, Tag e QR, Backup, Amministratori.

- [ ] **Step 1: Test che falliscono** (DB) — `testLoginCorretto`, `testBloccoDopoCinqueErrori` (6° tentativo con password giusta → false), `testSbloccoDopoQuindiciMinuti` (tentativi con istante vecchio di 16 min non contano).
- [ ] **Step 2:** → FAIL. **Step 3:** implementare (`AuthAdmin` riceve un `callable $adesso` per i test). **Step 4:** → PASS.
- [ ] **Step 5: Commit** `feat: login amministratori con limite tentativi`

### Task 10: Dipendenti, attivazione telefono, timbratura

**Files:**
- Create: `src/Auth/Token.php`, `src/Auth/Dispositivi.php`, `src/Timbratura/ServizioTimbratura.php`, `src/Controller/DipendentiController.php`, `src/Controller/TimbraController.php`, `views/admin/{dipendenti,dipendente}.php`, `views/timbra/{attiva,conferma,non_riconosciuto}.php`, `vendor/phpqrcode/`, `src/Qr.php`, `tests/TimbraturaTest.php`

**Interfaces:**
- Consumes: Task 5 `RegoleTimbratura::valuta`, Task 6 repository, Task 2 `Tempo`
- Produces:
  - `Token::nuovo(): string` (64 hex da `random_bytes(32)`), `Token::hash(string $t): string` (sha256 hex)
  - `Dispositivi::generaCodice(int $dipId): string` (codice in chiaro, scade tra 24 h), `Dispositivi::attiva(string $codice, string $ua): ?array{token:string, dipendente:array}`, `Dispositivi::riconosci(?string $token): ?array{dispositivo:array, dipendente:array}`
  - `ServizioTimbratura::timbra(array $dispositivo, array $dipendente, string $fonte, string $ip, DateTimeImmutable $ora): array{esito:string, verso:?string, ora:string 'H:i', nome:string}` — in `Db::transazione` con `DipendentiRepo::perUpdate` (serializza tocchi simultanei), poi `RegoleTimbratura::valuta`, inserisce se `registra`, `DispositiviRepo::tocca`.
  - `Qr::png(string $testo, int $scala = 6): string` (bytes PNG), `Qr::dataUri(string $testo): string`
  - Route pubbliche: `GET /attiva/{codice}` (imposta cookie `timbrature_dispositivo`, 5 anni, mostra istruzioni Android o iPhone in base allo User-Agent; su iPhone mostra il token con pulsante copia e il `link_comando_rapido`), `GET /timbra` (cookie; risposta HTML `conferma` o `non_riconosciuto` 401), `POST /api/timbra` (header `Authorization: Bearer`, JSON `{ok, nome, verso, ora, messaggio}`; 401 JSON se non riconosciuto; `messaggio` es. `"Entrata registrata alle 08:52"`, `"Timbratura già registrata alle 08:52"`, `"Timbratura non consentita da questa rete"`).
  - `GET /timbra` e `POST /api/timbra` con `Cache-Control: no-store`.
  - Route admin: `GET /admin/dipendenti`, `GET/POST /admin/dipendenti/nuovo`, `GET/POST /admin/dipendenti/{id}` (anagrafica + orario settimanale con data `dal`, attivo/cessato), `POST /admin/dipendenti/{id}/codice` (mostra link + QR di attivazione), `POST /admin/dipendenti/{id}/revoca`.

- [ ] **Step 1: Test che falliscono** (DB) — `testAttivazioneETimbratura` (codice → token → `riconosci` ok → `timbra` due volte a 4 h di distanza → E poi U), `testTokenRevocatoNonRegistra` (dopo nuova attivazione il vecchio token → `riconosci` null; nessuna riga inserita), `testTokenNulloOVuoto` (`riconosci(null)` e `riconosci('')` → null senza query), `testDuplicataNonInserisce`.
- [ ] **Step 2:** → FAIL. **Step 3:** implementare (scaricare PHP QR Code 1.1.4 in `vendor/phpqrcode/` con la sua licenza). **Step 4:** → PASS.
- [ ] **Step 5:** Verifica manuale in locale: crea dipendente, genera codice, apri `/attiva/…`, poi `/timbra` → conferma "ENTRATA"; ricarica entro 60 s → "già registrata"; `curl -X POST -H "Authorization: Bearer <token>" …/api/timbra` → JSON.
- [ ] **Step 6: Commit** `feat: anagrafica, attivazione telefono e timbratura`

### Task 11: Gestione timbrature e assenze

**Files:**
- Create: `src/Controller/TimbratureController.php`, `views/admin/timbrature_mese.php`, `tests/GestioneTimbratureTest.php`

**Interfaces:**
- Consumes: `TimbratureRepo`, `AssenzeRepo`, `RegistroModificheRepo`, `ReportMese::genera`
- Produces:
  - `TimbratureController::aggiungi(int $dipId, string $data, string $ora 'H:i', string $nota, int $adminId)`, `::modifica(int $id, string $ora, string $nota, int $adminId)`, `::annulla(int $id, string $nota, int $adminId)`, `::salvaAssenza(int $dipId, string $data, ?int $minuti, bool $intera, string $nota, int $adminId)`, `::eliminaAssenza(...)` — nota obbligatoria (stringa vuota → eccezione `InvalidArgumentException`); ogni operazione scrive `registro_modifiche` con prima/dopo.
  - Route: `GET /admin/timbrature?dip={id}&mese=YYYY-MM` (tabella giorno per giorno da `ReportMese`, anomalie evidenziate, azioni inline), `POST /admin/timbrature/aggiungi|modifica|annulla`, `POST /admin/assenze/salva|elimina`, `GET /admin/registro`.

- [ ] **Step 1: Test che falliscono** (DB) — `testAggiuntaManualeScriveRegistro` (fonte `manuale`, `creato_da_admin_id` valorizzato, una riga di registro), `testNotaObbligatoria`, `testAnnullaNonCancella` (riga ancora presente con `annullata=1`, esclusa da `delGiorno`).
- [ ] **Step 2:** → FAIL. **Step 3:** implementare. **Step 4:** → PASS.
- [ ] **Step 5: Commit** `feat: correzione timbrature, assenze e registro modifiche`

### Task 12: Report ed export

**Files:**
- Create: `src/Export/{Esportatore,Esportatori,EsportatorePdf,EsportatoreCsv}.php`, `src/Servizi/DatiReport.php`, `src/Controller/ReportController.php`, `views/admin/report.php`, `vendor/fpdf/`, `tests/ExportTest.php`

**Interfaces:**
- Consumes: `ReportMese::genera`, repository
- Produces:
  - `interface Esportatore { public function id(): string; public function nome(): string; public function estensione(): string; public function mime(): string; public function genera(array $azienda, array $reports): string; }` — `$azienda = ['ragione_sociale'=>…, 'logo_percorso'=>?string]`, `$reports` = lista di output di `ReportMese::genera` ordinata per cognome.
  - `Esportatori::tutti(): array<string, Esportatore>` (registro statico: `pdf`, `csv`; aggiungere qui i futuri tracciati)
  - `DatiReport::perMese(Db $db, int $anno, int $mese): array` (report di tutti i dipendenti attivi + cessati con timbrature nel mese)
  - `Tempo::formatoOre(int $minuti): string` (`494` → `'8:14'`, `0` → `'0:00'`) — aggiungere a `src/Tempo.php`
  - CSV: BOM UTF-8, separatore `;`, intestazione `matricola;cognome;nome;data;timbrature;previste;lavorate;ordinarie;straordinario;mancanti;assenza;anomalie`; timbrature come `08:52-13:01 14:00-18:05`; ore con `formatoOre`; anomalie separate da `,`.
  - PDF (FPDF, A4 orizzontale, font core con `iconv('UTF-8','windows-1252//TRANSLIT')`): intestazione logo + ragione sociale + "Presenze <Mese Anno>"; una sezione per dipendente con tabella §10 e riga totali; pagina finale di riepilogo; piè di pagina "Pagina n/N".
  - Route: `GET /admin/report?mese=YYYY-MM` (anteprima, conteggio anomalie in evidenza), `GET /admin/report/scarica?mese=YYYY-MM&formato={id}` (nome file `presenze-YYYY-MM.<ext>`).

- [ ] **Step 1: Test che falliscono** (puri). Helper `reportDi(string $nome, string $cognome): array` = `ReportMese::genera` per dicembre 2026, matricola `'7'`, orario 8h lun–ven dal `2026-01-01`, timbrature 2026-12-01 `08:52, 13:01, 14:00, 18:05`, nessuna assenza, passo 0.

```php
function testCsvBomSeparatoreAccenti() {
    $csv = (new EsportatoreCsv)->genera(['ragione_sociale'=>'Ditta','logo_percorso'=>null], [reportDi('Niccolò','D\'Agostino')]);
    Assert::uguale("\xEF\xBB\xBF", substr($csv, 0, 3));
    Assert::vero(str_contains($csv, "D'Agostino;Niccolò;2026-12-01;"));
}
function testCsvRigaGiornataNormale() { /* riga del 2026-12-01 contiene "08:52-13:01 14:00-18:05;8:00;8:14;8:00;0:14;0:00;0:00;" */ }
function testPdfValido() {
    $pdf = (new EsportatorePdf)->genera(['ragione_sociale'=>'Ditta Srl','logo_percorso'=>null], [reportDi('Mario','Rossi')]);
    Assert::uguale('%PDF', substr($pdf, 0, 4));
}
function testFormatoOre() { Assert::uguale(['8:14','0:00','152:30'], [Tempo::formatoOre(494), Tempo::formatoOre(0), Tempo::formatoOre(9150)]); }
```

- [ ] **Step 2:** → FAIL. **Step 3:** implementare (scaricare FPDF 1.86 in `vendor/fpdf/`). **Step 4:** → PASS.
- [ ] **Step 5:** Verifica manuale: aprire il PDF generato e il CSV in Excel; accenti e colonne corretti.
- [ ] **Step 6: Commit** `feat: report mensile PDF e CSV`

### Task 13: Configurazione, Tag e QR, pagina Oggi, Backup

**Files:**
- Create: `src/Controller/{ConfigurazioneController,TagController,OggiController,BackupController}.php`, `src/Backup.php`, `src/Logo.php`, `views/admin/{configurazione,tag,oggi}.php`, `tests/ConfigurazioneTest.php`

**Interfaces:**
- Consumes: `ImpostazioniRepo`, `ChiusureRepo`, `Qr`, `ReportMese`, `RegoleTimbratura::ipConsentito`
- Produces:
  - `Logo::salva(string $tmpPath, string $cartellaStorage): string` — accetta solo PNG/JPEG verificati con `getimagesize`, max 1 MB, ridimensiona a max 600×200 con GD, salva come `logo.png`; altrimenti `InvalidArgumentException` con messaggio italiano. Servito da `GET /logo` (non dalla cartella `storage/`).
  - `Configurazione` valida: `arrotondamento_passo ∈ {0,5,10,15,30}`, `soglia_doppio_tocco` intero 0–600, ogni riga di `ip_consentiti` (una per riga) IP o CIDR valido, `link_comando_rapido` vuoto o URL `https://`.
  - `Backup::dump(Db $db): string` — `SET FOREIGN_KEY_CHECKS=0`, per ogni tabella `CREATE TABLE` (da `SHOW CREATE TABLE`) + `INSERT` a blocchi di 200 righe con `PDO::quote`.
  - Route: `GET/POST /admin/configurazione` (+ `POST /admin/chiusure/aggiungi|elimina`), `GET /admin/tag` (URL `https://…/<base>/timbra` da scrivere nel tag + QR stampabile, istruzioni per scrivere il tag con l'app gratuita NXP TagWriter), `GET /admin` = Oggi (chi è dentro ora = dipendenti con numero dispari di timbrature oggi; timbrature di oggi; anomalie del mese corrente), `POST /admin/backup` (download `backup-YYYYMMDD-HHMM.sql`).

- [ ] **Step 1: Test che falliscono** — `testLogoRifiutaNonImmagine` (file di testo rinominato `.png` → eccezione), `testLogoRidimensiona` (PNG 1200×400 generato con GD → 600×200), `testValidazioneConfigurazione` (passo 7 → errore; `192.168.1.0/24` ok; `abc` errore), `testBackupRipristinabile` (DB: dump, DROP, esecuzione del dump, stessi conteggi righe).
- [ ] **Step 2:** → FAIL. **Step 3:** implementare. **Step 4:** → PASS.
- [ ] **Step 5: Commit** `feat: configurazione, logo, tag/QR, pagina oggi, backup`

### Task 14: Documentazione e collaudo finale

**Files:**
- Create: `README.md`, `docs/ios-comando-rapido.md`, `docs/collaudo.md`

- [ ] **Step 1:** `README.md` in italiano: cos'è, requisiti (§5), installazione su Aruba passo-passo (attivare SSL, PHP ≥ 8.1, creare DB, caricare la cartella `presenze/` via FTP, aprire `https://dominio/presenze/`), scrittura del tag NFC, abbinamento telefoni, aggiornamento (caricare nuovi file mantenendo `config/` e `storage/`), backup, nota privacy (informativa ai dipendenti, nessuna geolocalizzazione), licenza GPL-3.0 e crediti librerie.
- [ ] **Step 2:** `docs/ios-comando-rapido.md`: come il maintainer costruisce e pubblica il comando rapido (azioni: "Ottieni contenuti URL" POST su `<URL>/api/timbra` con header `Authorization: Bearer <codice>`, "Ottieni valore dizionario" `messaggio`, "Mostra notifica"; due domande di importazione: URL installazione, codice personale) e come il dipendente crea l'automazione "Tag NFC" con "Esegui immediatamente".
- [ ] **Step 3:** `docs/collaudo.md`: checklist manuale su hosting reale con HTTPS — installazione; tag NFC su un Android (apertura e conferma); iPhone senza automazione (notifica → conferma); iPhone con comando rapido (conferma silenziosa); QR; doppio tocco; correzione admin; report PDF/CSV; backup.
- [ ] **Step 4:** `php tests/run.php` con DB di prova configurato → tutti PASS, nessuno SKIP.
- [ ] **Step 5: Commit** `docs: README, guida comando rapido iOS, collaudo`
