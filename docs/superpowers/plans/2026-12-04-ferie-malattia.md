# Ferie e malattia — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Tipo (Ferie / Malattia / Altra assenza) su ogni assenza, inserimento e rimozione per periodo, colonne separate in report/CSV/PDF, ferie usate nella scheda dipendente.

**Architecture:** Colonna `tipo` su `assenze` (una riga per giorno, come oggi). Il periodo è un ciclo in `GestioneTimbrature` che scrive una riga per ogni giorno con ore previste > 0. `EsitoGiorno` porta il tipo; `ReportMese` aggiunge totali per tipo; gli export leggono quei totali.

**Tech Stack:** PHP 8 senza framework, MariaDB/MySQL, FPDF, test con `php tests/run.php [filtro]` (DB di prova: MariaDB portable in `.superpowers/mariadb`, porta 3307).

**Spec:** `docs/superpowers/specs/2026-12-04-ferie-malattia-design.md`

## Global Constraints

- Tipi ammessi, valori DB esatti: `ferie`, `malattia`, `altra`. Default e valore delle righe esistenti: `altra`.
- Etichette: «Ferie», «Malattia», «Altra assenza». Sigle nella vista mensile: F, M, A.
- Ogni scrittura su `assenze` richiede nota non vuota e scrive una riga in `registro_modifiche` (entita `assenza`), in transazione.
- Periodo: `dal <= al`, al massimo 366 giorni, solo giorni con ore previste > 0, sempre a giornata intera, sovrascrive l'assenza già presente.
- Nessun residuo ferie / spettanti.
- PDF A4 orizzontale: ogni tabella somma esattamente 277 mm.

## Review Focus

1. Periodo a cavallo di mese/anno (es. 2026-12-28 → 2027-01-05): ogni giorno lavorativo segnato, festivi (1/1, 6/1) saltati.
2. Dipendente senza orario valido nel periodo: nessun giorno segnato, messaggio chiaro, nessuna riga nel registro.
3. Ferie prenotate su giorni futuri: `ReportMese::nonConcluso` deve conservare tipo e minuti dell'assenza, altrimenti i totali per tipo del mese corrente sbagliano.
4. Giorno con assenza a ore di altro tipo dentro un periodo: viene sostituita da giornata intera del nuovo tipo e il registro conserva il "prima".
5. Tipo non valido inviato a mano nel POST: errore, nessuna scrittura.

---

### Task 1: Tipo sulle assenze (DB, repo, salvataggio singolo giorno)

**Files:**
- Create: `migrations/003_tipo_assenza.sql`
- Modify: `src/Repo/AssenzeRepo.php`, `src/Timbratura/GestioneTimbrature.php`, `src/Controller/TimbratureController.php` (solo la chiamata in `salvaAssenzaPost`)
- Test: `tests/GestioneTimbratureTest.php`

**Interfaces:**
- Produces:
  - `GestioneTimbrature::TIPI_ASSENZA = ['ferie', 'malattia', 'altra']`
  - `AssenzeRepo::delMese(int $dipId, int $anno, int $mese): array<string, array{minuti:int, giornata_intera:bool, tipo:string}>`
  - `AssenzeRepo::salva(int $dipId, string $data, int $minuti, bool $intera, string $tipo): void`
  - `GestioneTimbrature::salvaAssenza(int $dipId, string $data, ?int $minuti, bool $intera, string $tipo, string $nota, ?int $adminId): void`

- [ ] **Step 1: Aggiorna `testAssenze` e aggiungi `testTipoAssenzaNonValido`**

`testAssenze`: le due `salvaAssenza` passano `'malattia'` e `'ferie'` come tipo; l'atteso di `delMese` diventa
`['2026-12-03' => ['minuti' => 120, 'giornata_intera' => false, 'tipo' => 'malattia'], '2026-12-04' => ['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'ferie']]`.
`testTipoAssenzaNonValido`: `salvaAssenza($dip, '2026-12-03', null, true, 'vacanza', 'x', $admin)` lancia `InvalidArgumentException`; `delMese` resta `[]`.

- [ ] **Step 2:** `php tests/run.php GestioneTimbrature` → FAIL (argomenti / chiave `tipo` mancante).

- [ ] **Step 3: Migrazione** — `ALTER TABLE assenze ADD COLUMN tipo ENUM('ferie','malattia','altra') NOT NULL DEFAULT 'altra' AFTER giornata_intera;` con commento di una riga in testa come in `002`.

- [ ] **Step 4: Repo e servizio** — `salva` scrive `tipo` anche nell'`ON DUPLICATE KEY UPDATE`; `delMese` lo restituisce. `salvaAssenza` valida il tipo contro `TIPI_ASSENZA` (messaggio: «Tipo di assenza non valido.») prima della transazione. Nel controller passa `Richiesta::post('tipo')`.

- [ ] **Step 5:** `php tests/run.php` → tutti PASS.

- [ ] **Step 6: Commit** — `feat: tipo di assenza (ferie, malattia, altra)`

---

### Task 2: Calcolo e totali per tipo

**Files:**
- Modify: `src/Calcolo/EsitoGiorno.php`, `src/Calcolo/CalcoloGiorno.php`, `src/Calcolo/ReportMese.php`
- Test: `tests/CalcoloGiornoTest.php`, `tests/ReportMeseTest.php`

**Interfaces:**
- Consumes: forma di `delMese` del Task 1 (`tipo` per data).
- Produces:
  - `EsitoGiorno` nuovo ultimo parametro `public readonly ?string $tipoAssenza = null` (null se `assenza === 0`).
  - `EsitoGiorno::assenzaDi(string $tipo): int` — minuti di assenza se `tipoAssenza === $tipo`, altrimenti 0.
  - `CalcoloGiorno::calcola(..., int $passoTotale = 0, string $tipoAssenza = 'altra')`
  - `ReportMese` `totali` con in più le chiavi `ferie`, `malattia`, `altra` (minuti) e `giorni_ferie` (n. giorni con ferie a giornata intera e previsti > 0). `assenza` resta il totale.

- [ ] **Step 1: Test**
  - `CalcoloGiornoTest::testTipoAssenza`: `calcola([], 480, null, true, 0, 0, 'ferie')` → `tipoAssenza === 'ferie'`, `assenzaDi('ferie') === 480`, `assenzaDi('malattia') === 0`; `calcola([], 480, null, false, 0)` → `tipoAssenza === null`.
  - `ReportMeseTest::testTotaliPerTipo`: dicembre 2026, orario 8h lun-ven, assenze `2026-12-01` ferie intera, `2026-12-02` ferie intera, `2026-12-03` malattia 120 min, `2026-12-04` altra intera → totali `ferie 960`, `malattia 120`, `altra 480`, `assenza 1560`, `giorni_ferie 2`.
  - `ReportMeseTest::testFerieFutureConservateNelMeseInCorso`: stesso orario, ferie intera il `2026-12-10`, `$oggi = '2026-12-05'` → `totali['ferie'] === 480`, `giorni['2026-12-10']->tipoAssenza === 'ferie'`.
- [ ] **Step 2:** `php tests/run.php Calcolo` e `php tests/run.php ReportMese` → FAIL.
- [ ] **Step 3: Implementa** — `ReportMese::genera` passa `$assenza['tipo'] ?? 'altra'`; `nonConcluso` propaga `tipoAssenza`; i totali per tipo si sommano con `assenzaDi`.
- [ ] **Step 4:** `php tests/run.php` → tutti PASS (i test esistenti non cambiano).
- [ ] **Step 5: Commit** — `feat: totali del mese separati per tipo di assenza`

---

### Task 3: Segna / togli periodo

**Files:**
- Modify: `src/Timbratura/GestioneTimbrature.php`
- Test: `tests/GestioneTimbratureTest.php`

**Interfaces:**
- Consumes: `AssenzeRepo::salva` (Task 1), `ReportMese::minutiPrevisti(string $data, array $orari, array $chiusureExtra): int`, `OrariRepo::perDipendente(int)`, `ChiusureRepo::date()`.
- Produces:
  - `GestioneTimbrature::segnaPeriodo(int $dipId, string $dal, string $al, string $tipo, string $nota, ?int $adminId): array{segnati:int, saltati:int}`
  - `GestioneTimbrature::togliPeriodo(int $dipId, string $dal, string $al, string $nota, ?int $adminId): int` (assenze tolte)

- [ ] **Step 1: Test** (dipendente da `creaDipendente`, 8h lun-ven dal 2026-01-01)
  - `testSegnaPeriodoSaltaChiusure`: ferie `2026-12-07`→`2026-12-13` → `['segnati' => 4, 'saltati' => 3]` (8/12 Immacolata, 12-13 weekend); `delMese` contiene 7, 9, 10, 11 tutti `giornata_intera true`, `tipo ferie`; registro = 4 righe.
  - `testSegnaPeriodoACavalloDAnno`: malattia `2026-12-28`→`2027-01-07` → giorni segnati: 28, 29, 30, 31 dic e 4, 5, 7 gen (1/1 e 6/1 festivi, 2-3 weekend) → `segnati 7`.
  - `testSegnaPeriodoSovrascrive`: `salvaAssenza` altra 120 min il `2026-12-09`, poi periodo ferie `2026-12-09`→`2026-12-09` → riga `ferie` intera; ultima riga di registro ha `prima` contenente `120`.
  - `testSegnaPeriodoErrori`: `dal > al`, data non valida, intervallo di 367 giorni, tipo `'x'`, nota vuota → `InvalidArgumentException`, tabella `assenze` vuota.
  - `testSegnaPeriodoSenzaOrario`: dipendente creato con `DipendentiRepo::crea` senza orario, periodo `2026-12-07`→`2026-12-11` → `['segnati' => 0, 'saltati' => 5]`, registro vuoto.
  - `testTogliPeriodo`: segna ferie 7→11 dic, `togliPeriodo` 9→10 → ritorna 2, restano 7 e 11.
- [ ] **Step 2:** `php tests/run.php GestioneTimbrature` → FAIL.
- [ ] **Step 3: Implementa** — validazioni prima della transazione (stessi messaggi di `data()`/`nota()`, più «La data di fine è prima di quella di inizio.» e «Periodo troppo lungo (massimo 366 giorni).»). Un'unica transazione; per ogni giorno con previsti > 0: `trova` → `salva(..., 0, true, $tipo)` → `registro->scrivi`. `togliPeriodo` riusa la stessa logica di `eliminaAssenza` per ogni giorno con assenza.
- [ ] **Step 4:** `php tests/run.php` → tutti PASS.
- [ ] **Step 5: Commit** — `feat: segna e togli assenze per periodo`

---

### Task 4: Interfaccia admin (pagina Timbrature)

**Files:**
- Modify: `src/Rotte.php`, `src/Controller/TimbratureController.php`, `views/admin/timbrature_mese.php`, `src/Formato.php`
- Test: `tests/HttpTest.php` se il suo stile copre le rotte admin, altrimenti verifica manuale (Step 4)

**Interfaces:**
- Consumes: `segnaPeriodo`, `togliPeriodo` (Task 3), `EsitoGiorno::tipoAssenza` (Task 2).
- Produces:
  - Rotte `POST /admin/assenze/periodo` → `TimbratureController::segnaPeriodoPost`, `POST /admin/assenze/togli-periodo` → `togliPeriodoPost`.
  - `Formato::tipoAssenza(string $tipo): string` (etichetta), `Formato::siglaAssenza(string $tipo): string` (F/M/A).

- [ ] **Step 1: Controller e rotte** — `esegui()` accetta come messaggio di successo una stringa o una `callable(mixed $risultato): string`. Messaggi: «Segnati N giorni.» più « Saltati M giorni non lavorativi.» se M > 0; se N = 0: «Nessun giorno lavorativo nel periodo.» come errore. Togli: «Tolte N assenze.».
- [ ] **Step 2: Vista** — sopra la tabella, pannello «Ferie, malattia, assenze per periodo» con select tipo (default Ferie), dal, al (type=date, default primo/ultimo giorno del mese mostrato), nota, bottone «Segna periodo»; secondo form con dal/al/nota e bottone pericolo «Togli assenze nel periodo». Nel form del singolo giorno: select tipo preselezionato sull'assenza esistente (default `altra`). Cella Assenza: ore + sigla (es. `8:00 F`, con `title` = etichetta).
- [ ] **Step 3:** `php tests/run.php` → tutti PASS.
- [ ] **Step 4: Verifica nel browser** sul DB di sviluppo (`timbrature_dev`): segna ferie su una settimana con un festivo, controlla messaggio, sigle, registro modifiche; togli due giorni; cambia il tipo di un giorno.
- [ ] **Step 5: Commit** — `feat: pannello periodo e tipo assenza nella pagina timbrature`

---

### Task 5: Report a video, CSV e PDF separati per tipo

**Files:**
- Modify: `views/admin/report.php`, `src/Export/EsportatoreCsv.php`, `src/Export/EsportatorePdf.php`
- Test: `tests/ExportTest.php`

**Interfaces:**
- Consumes: `totali['ferie'|'malattia'|'altra']`, `EsitoGiorno::assenzaDi()` (Task 2).

- [ ] **Step 1: Test**
  - `testCsvBomSeparatoreAccenti`: intestazione attesa `matricola;cognome;nome;data;timbrature;previste;lavorate;ordinarie;straordinario;mancanti;ferie;malattia;altra_assenza;anomalie`.
  - `testCsvColonneAssenzaPerTipo`: `reportDi` con assenza ferie intera il `2026-12-02` → la riga del 2 ha `8:00` nella colonna `ferie` e vuoto/`0:00` (come oggi per zero) in `malattia` e `altra_assenza`.
  - `testPdfValido` resta verde.
- [ ] **Step 2:** `php tests/run.php Export` → FAIL.
- [ ] **Step 3: Implementa** — CSV: tre colonne al posto di `assenza`. PDF giornaliero: `Assenza` → `Ferie`, `Malattia`, `Altra` da 15 mm; Timbrature 78→66, Anomalie 65→51 (totale 277). Riepilogo PDF: Dipendente 60, Matricola 20, cinque colonne ore da 22, Ferie/Malattia/Altra da 20, Anomalie 27 (totale 277); i totali riga usano le stesse tre colonne. `report.php`: tre colonne al posto di «Assenza».
- [ ] **Step 4:** `php tests/run.php` → tutti PASS; apri un PDF generato e controlla che le tabelle non escano dal margine.
- [ ] **Step 5: Commit** — `feat: ferie, malattia e altre assenze separate in report, CSV e PDF`

---

### Task 6: Ferie usate nella scheda dipendente

**Files:**
- Create: `src/Servizi/FerieUsate.php`
- Modify: `src/Controller/DipendentiController.php` (`scheda`), `views/admin/dipendente.php`
- Test: `tests/ReportMeseTest.php` (o nuovo `tests/FerieUsateTest.php`)

**Interfaces:**
- Consumes: `DatiReport::perDipendente(Db, array, int, int)`, `totali['ferie']`, `totali['giorni_ferie']` (Task 2).
- Produces: `FerieUsate::calcola(Db $db, array $dipendente, \DateTimeImmutable $oggi): array{mese_giorni:int, mese_minuti:int, anno_giorni:int, anno_minuti:int}` — mese = mese di `$oggi` intero; anno = da gennaio al mese di `$oggi` incluso (comprese ferie già prenotate in quel mese).

- [ ] **Step 1: Test** `testFerieUsateMeseEAnno`: ferie intere 2026-03-02, 2026-03-03, ferie 240 min il 2026-12-01, ferie intera 2026-12-10, `$oggi = 2026-12-05` → `mese_giorni 1`, `mese_minuti 720`, `anno_giorni 3`, `anno_minuti 1680`.
- [ ] **Step 2:** test → FAIL.
- [ ] **Step 3: Implementa** e mostra nella scheda un riquadro «Ferie usate»: «Questo mese: N giorni (H:MM)», «Dal 1° gennaio: N giorni (H:MM)». Le ore escono da `Tempo::formatoOre`.
- [ ] **Step 4:** `php tests/run.php` → tutti PASS; apri la scheda nel browser.
- [ ] **Step 5: Commit** — `feat: ferie usate nella scheda dipendente`

---

### Task 7: Documentazione

**Files:** Modify `README.md`, `docs/collaudo.md`

- [ ] **Step 1:** README: sostituisci la descrizione delle assenze senza tipologia con tipi + periodo + ferie usate. Collaudo: aggiungi i controlli del Task 4 Step 4 e dell'export.
- [ ] **Step 2: Commit** — `docs: ferie e malattia`
