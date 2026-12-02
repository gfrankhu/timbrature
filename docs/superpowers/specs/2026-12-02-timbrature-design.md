# Timbrature — Design

Data: 2026-12-02 · Stato: approvato

## 1. Intento e perché

L'azienda oggi usa un timbratore a impronta digitale e vuole sostituirlo con un sistema **proprio, controllabile in tutto** (codice e dati suoi). Il dipendente timbra appoggiando il **proprio telefono** a un tag NFC fisso all'ingresso, oppure inquadrando un QR code. L'amministrazione gestisce l'anagrafica, corregge le anomalie e a fine mese estrae un riepilogo (PDF + file) con **timbrature e ore calcolate** da passare al consulente paghe.

Il progetto sarà **open source su GitHub (licenza GPL-3.0)**, pensato per essere riusato da altre piccole aziende con un normale hosting PHP/MySQL.

## 2. Obiettivi

- Timbratura con un gesto: telefono sbloccato → appoggio al tag → conferma. Nessuna app da installare.
- Funziona con telefoni **personali misti** (iPhone e Android).
- Calcolo automatico di ore lavorate, ordinarie, straordinarie, mancanti, assenze.
- Export mensile PDF (con ragione sociale e logo) e file dati.
- Installabile da chiunque su hosting condiviso (es. Aruba) via FTP, con installazione guidata.
- ~20 dipendenti, singola sede.

## 3. Non-obiettivi (v1)

- Tipologie di assenza (ferie/malattia/permesso): esiste solo "Assenza", la qualifica la fa il consulente.
- Turni notturni a cavallo della mezzanotte.
- Più sedi / più tag distinti con logiche diverse.
- Geolocalizzazione o tracciamento del telefono.
- Area personale del dipendente per consultare le proprie timbrature.
- App native iOS/Android.
- Tracciato specifico per il software paghe (si deciderà dopo; v1 ha un CSV generico e un punto di estensione).
- Multi-azienda (una installazione = una azienda).
- Postazione fissa (tablet + badge NFC) per chi non usa il telefono: rimandata a una versione successiva; il modello dati non deve impedirla.

## 4. Anti-obiettivi (sarebbe un fallimento anche se "funziona")

- Richiedere al dipendente passaggi a ogni timbratura oltre a sblocco + appoggio (su Android e su iPhone con Comandi rapidi).
- Richiedere terminale, Composer o build tool per installare/aggiornare.
- Credenziali o dati aziendali nel codice pubblicato.
- Perdere le timbrature originali: correzioni e arrotondamenti non devono mai cancellare il dato grezzo.
- Obbligare un dipendente a usare il proprio telefono senza alternativa (v1: l'admin può inserire timbrature manuali; postazione fissa prevista in futuro).

## 5. Vincoli

- Hosting condiviso: **PHP ≥ 8.1, MySQL/MariaDB, Apache con `.htaccess` e mod_rewrite**, niente SSH, niente cron garantito.
- **HTTPS obbligatorio** (cookie Secure, Comandi rapidi).
- Installazione in **sottocartella** del dominio principale (es. `https://tuodominio.it/presenze/`); il percorso base non va mai cablato.
- Le pagine web non possono leggere identificativi hardware del telefono: l'identità passa da un token salvato nel browser / nel comando rapido.
- iOS e Android non leggono NFC a schermo bloccato.
- Interfaccia in italiano.

## 6. Approcci considerati

| Approccio | Pro | Contro | Esito |
|---|---|---|---|
| **A. PHP 8 puro, nessun framework, librerie incluse nel repo** | Installazione = upload FTP; leggibile da chiunque sappia PHP; gira ovunque | Routing, CSRF, accesso DB da scrivere a mano (poche centinaia di righe) | **Scelto** |
| B. Micro-framework (Slim) + Composer | Struttura più standard | Composer va eseguito in locale e caricato via FTP: attrito per chi riusa | Scartato |
| C. Laravel o simili | Tutto pronto | Scomodo su hosting condiviso senza SSH e in sottocartella; sproporzionato | Scartato |

Scelto **A** dall'utente: per un progetto aperto su hosting economici conta più la facilità di installazione e lettura che l'eleganza.

## 7. Come funziona la timbratura

### 7.1 Identificazione del dipendente

- Ogni dipendente ha **un solo dispositivo attivo**. Un dispositivo = un **token** casuale (≥ 32 byte), salvato sul server solo come hash (SHA-256).
- **Abbinamento**: l'admin genera per il dipendente un **codice di attivazione monouso** (scadenza 24 h), mostrato come link e QR. Il dipendente lo apre dal telefono → pagina `/attiva/<codice>`:
  - il server crea il dispositivo, imposta il token in un **cookie** `HttpOnly; Secure; SameSite=Lax; Path=<base>`, durata lunga (es. 5 anni);
  - la pagina riconosce iPhone/Android e mostra le istruzioni giuste;
  - **su iPhone** mostra anche il token come "codice personale" (con pulsante copia) e il link al comando rapido (vedi 7.3).
- Abbinare un nuovo dispositivo **revoca** il precedente. Revoca manuale disponibile in admin.
- Se il token manca o è revocato → pagina "Telefono non riconosciuto, contatta l'amministratore", nessuna registrazione.

### 7.2 Android (e QR su qualsiasi telefono)

- Il tag NFC contiene solo l'URL `https://<dominio>/<base>/timbra` (record NDEF URI). Il QR code accanto contiene lo stesso URL.
- Il telefono apre l'URL nel browser → il cookie arriva al server → registrazione → pagina di conferma grande e leggibile ("✓ Buongiorno Mario — ENTRATA 08:52").
- La richiesta `GET /timbra` registra una timbratura: è voluto (il tag apre un link). Protezione dal doppio tocco: vedi 7.4.

### 7.3 iPhone con Comandi rapidi

- Il progetto fornisce un **comando rapido condiviso** (link iCloud pubblicato dal maintainer, sovrascrivibile in configurazione) con due "domande di importazione": URL dell'installazione e codice personale.
- Il comando fa `POST <base>/api/timbra` con header `Authorization: Bearer <token>`, riceve JSON (`{ok, nome, verso, ora, messaggio}`) e mostra una notifica.
- Il dipendente crea una **automazione personale "Tag NFC"** che esegue il comando con "Esegui immediatamente". La pagina di attivazione contiene una guida passo-passo.
- Senza automazione l'iPhone funziona comunque come in 7.2 (lettura NFC in background → notifica da toccare → pagina nel browser con il cookie).

### 7.4 Regole di registrazione

- **Ora = ora del server** (fuso `Europe/Rome`), mai quella del telefono.
- **Verso (entrata/uscita) derivato dall'ordine**: le timbrature valide del giorno, ordinate per ora, alternano E, U, E, U… Il verso **non è memorizzato come dato autorevole**: così le correzioni admin restano coerenti. La conferma al dipendente mostra il verso calcolato al momento.
- **Doppio tocco**: se lo stesso dipendente ha una timbratura negli ultimi **60 s** (configurabile), non se ne registra un'altra e si mostra di nuovo la conferma precedente.
- Ogni timbratura memorizza la **fonte** (`nfc_qr_web`, `shortcut`, `manuale`) e il dispositivo.
- **IP consentiti** (opzionale, disattivo di default): se configurati, le timbrature da dispositivi del dipendente sono accettate solo da quegli IP (es. Wi-Fi dell'ufficio).

## 8. Calcolo delle ore

Per ogni dipendente e giorno:

1. **Ore previste** = orario contrattuale per giorno della settimana (in anagrafica: lun…dom, in ore:minuti). Vale 0 nei **giorni di chiusura**: festività nazionali italiane calcolate automaticamente (inclusa Pasquetta) + date aggiuntive inserite in configurazione (patrono, chiusure aziendali).
2. **Coppie**: timbrature valide ordinate, accoppiate (1ª-2ª, 3ª-4ª…). Numero dispari → l'ultima resta spaiata, non conteggiata, **anomalia "manca uscita"**.
3. **Arrotondamento** (se attivo, passo 5/10/15/30 min): entrata arrotondata **per eccesso** al passo, uscita **per difetto**. Coppie che diventano negative valgono 0. Il dato originale resta invariato.
4. **Lavorate** = somma delle coppie.
5. **Assenza** = ore di assenza inserite dall'admin per quel giorno (una riga per giorno; "giornata intera" = ore previste del giorno).
6. **Dovute** = max(0, previste − assenza).
7. **Ordinarie** = min(lavorate, dovute). **Straordinario** = lavorate − ordinarie. **Mancanti** = max(0, dovute − lavorate).
8. **Anomalie**: timbrature dispari; giorno con previste > 0, nessuna timbratura e nessuna assenza; assenza su giorno con previste = 0.

Il calcolo è una funzione pura (input: timbrature, orario, assenza, impostazioni → output: totali + anomalie), testabile in isolamento.

## 9. Amministrazione

Accesso con utente e password (più amministratori possibili), sessione PHP, blocco temporaneo dopo tentativi falliti.

- **Oggi**: chi risulta dentro adesso, timbrature del giorno, anomalie del mese in corso.
- **Dipendenti**: anagrafica (nome, cognome, matricola, codice fiscale opzionale, email opzionale, attivo/cessato), orario settimanale, dispositivo attivo (con data abbinamento e ultimo uso), "genera codice di attivazione", "revoca dispositivo". I dipendenti cessati non si cancellano: si disattivano (lo storico resta).
- **Timbrature**: vista per dipendente e mese, giorno per giorno. Aggiungi timbratura manuale, modifica ora, annulla. Ogni intervento richiede una **nota** e viene registrato nel **registro modifiche** (chi, quando, prima/dopo). Le timbrature annullate restano in DB, escluse dal calcolo.
- **Assenze**: per dipendente e giorno, "giornata intera" oppure ore:minuti.
- **Report mensile**: anteprima a schermo con anomalie evidenziate; download **PDF** e **CSV**.
- **Configurazione**: ragione sociale, logo (PNG/JPG, max 1 MB), arrotondamento (on/off + passo), soglia doppio tocco, IP consentiti, giorni di chiusura aggiuntivi, link al comando rapido iOS.
- **Backup**: download di un dump SQL completo generato in PHP.
- **Amministratori**: aggiungi/rimuovi, cambio password.
- **Tag e QR**: pagina che mostra l'URL da scrivere nel tag e un QR stampabile.

## 10. Export

- **PDF mensile**: intestazione con logo e ragione sociale, mese. Una sezione per dipendente con tabella giornaliera (giorno, timbrature, lavorate, ordinarie, straordinario, mancanti, assenza, anomalie) e totali; pagina finale di riepilogo con i totali di tutti i dipendenti. Generato con **FPDF** (incluso nel repo).
- **CSV generico** (separatore `;`, UTF-8 con BOM per Excel): una riga per dipendente per giorno con le stesse colonne + matricola.
- **Punto di estensione**: gli export sono classi che implementano un'interfaccia comune (`Esportatore`) registrate in un elenco, così il futuro tracciato paghe si aggiunge come nuova classe senza toccare il resto.

## 11. Dati (MySQL/MariaDB, InnoDB, utf8mb4)

- `amministratori` (id, username, password_hash, creato_il)
- `dipendenti` (id, nome, cognome, matricola, codice_fiscale, email, attivo, creato_il)
- `orari` (dipendente_id, giorno_settimana 1–7, minuti_previsti) — con data di validità `dal` per permettere cambi d'orario senza alterare i mesi passati
- `dispositivi` (id, dipendente_id, token_hash, user_agent, creato_il, ultimo_uso, revocato_il)
- `codici_attivazione` (codice_hash, dipendente_id, scade_il, usato_il)
- `timbrature` (id, dipendente_id, istante UTC, fonte, dispositivo_id, annullata, creato_da_admin_id, nota)
- `assenze` (dipendente_id, data, minuti, giornata_intera)
- `impostazioni` (chiave, valore)
- `chiusure` (data, descrizione)
- `registro_modifiche` (id, admin_id, istante, entità, entità_id, prima JSON, dopo JSON, nota)
- `tentativi_login` (ip, istante)

## 12. Struttura, installazione, sicurezza

- Repository: `index.php` (front controller), `.htaccess` (rewrite verso index, blocco accesso a `src/`, `views/`, `vendor/`, `config/`, `storage/`), `src/` (logica), `views/` (template PHP), `assets/` (CSS/JS), `vendor/` (FPDF, libreria QR in PHP puro), `storage/` (logo caricato), `install/`, `tests/`, `docs/`, `LICENSE` (GPL-3.0), `README.md` in italiano.
- **Installazione guidata**: se manca `config/config.php`, ogni richiesta va a `/install`: verifica requisiti (versione PHP, estensioni, HTTPS, scrivibilità), dati DB, crea tabelle, primo admin, ragione sociale. Scrive `config/config.php` (escluso da Git) e si disattiva.
- **Aggiornamenti**: migrazioni SQL numerate applicate automaticamente al primo accesso admin dopo un upload di una nuova versione.
- **Sicurezza**: PDO con query preparate; `password_hash`; token CSRF su tutti i form admin; escape di ogni output; header di sicurezza; cookie sessione admin Secure/HttpOnly; upload logo validato per tipo reale e ridimensionato; nessun dato sensibile in log.

## 13. Decisioni prese dall'utente

- Tag NFC fisso + QR; timbratura con il telefono personale; nessuna app.
- Hosting Aruba esistente (PHP + MySQL), in **cartella** del dominio principale.
- Timbrature **e** ore calcolate nell'export; PDF + file (tracciato definitivo in futuro).
- Assenze senza tipologia, a giornata intera **o a ore**.
- Pagina configurazione con arrotondamento opzionale, ragione sociale, logo.
- Progetto open source su GitHub, licenza **GPL**.
- Approccio **A** (PHP puro).

## 14. Scelte mie (da verificare)

- Un dispositivo attivo per dipendente; abbinamento con codice monouso 24 h.
- Comando rapido iOS unico condiviso con domande di importazione.
- Verso E/U derivato dall'ordine, non memorizzato.
- Doppio tocco ignorato entro 60 s.
- Arrotondamento: entrata per eccesso, uscita per difetto.
- Festività nazionali automatiche + chiusure configurabili.
- Ordinarie/straordinario/mancanti come in §8.
- IP consentiti opzionali, disattivi di default.
- Orari con data di validità.
- FPDF per PDF; CSV `;` UTF-8 BOM.

## 15. Lasciato a chi costruisce

- Layout grafico delle pagine (sobrio, mobile-first per timbratura e attivazione).
- Libreria QR in PHP puro da includere (licenza compatibile GPL).
- Struttura interna di routing e template.
- Test: unitari sul calcolo ore e sulle regole di registrazione, eseguibili in locale con PHP CLI.
- Testi della guida di attivazione iPhone/Android.
