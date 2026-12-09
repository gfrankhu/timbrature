# Timbrature

Rilevazione presenze per piccoli uffici: i dipendenti timbrano entrata e uscita **avvicinando il proprio telefono a un tag NFC** fisso (o inquadrando un QR code). L'amministrazione gestisce l'anagrafica, corregge le timbrature, segna le assenze ed esporta il mese per il consulente paghe in **PDF** o **CSV**.

- Funziona su un normale **hosting condiviso PHP + MySQL** (es. Aruba), in una cartella del sito.
- Nessuna app da installare: Android apre una pagina web, iPhone può usare un comando rapido.
- Nessuna geolocalizzazione, nessun dato biometrico.
- Software libero con licenza **GPL-3.0**.

## Come funziona

1. L'amministratore crea il dipendente e genera un **link di attivazione** (valido 24 ore, usabile una sola volta), da aprire sul telefono del dipendente. Da quel momento il telefono è riconosciuto.
2. All'ingresso c'è un **tag NFC** con scritto l'indirizzo `https://tuodominio.it/presenze/timbra`, e accanto lo stesso indirizzo come **QR code**.
3. Il dipendente avvicina il telefono: si apre la pagina di conferma con nome, **ENTRATA** o **USCITA** e l'ora del server.
   - Entrata e uscita sono dedotte dall'ordine delle timbrature del giorno.
   - Un secondo tocco entro 60 secondi viene ignorato.
4. A fine mese l'amministratore controlla le anomalie (uscite mancanti, giorni senza timbrature), corregge e scarica il report.

| Telefono | Cosa succede |
|---|---|
| Android | Avvicina il telefono sbloccato: si apre la pagina di conferma. |
| iPhone | Compare una notifica da toccare, poi la pagina di conferma. Con il comando rapido e un'automazione la timbratura è immediata (vedi [docs/ios-comando-rapido.md](docs/ios-comando-rapido.md)). |
| Qualsiasi | Inquadra il QR code con la fotocamera. |

## Requisiti

- PHP **8.1** o superiore con le estensioni `pdo_mysql`, `mbstring`, `gd`.
- MySQL 5.7+ o MariaDB 10.3+.
- Apache con `.htaccess` e `mod_rewrite` attivi (standard su Aruba).
- **HTTPS** (certificato SSL) obbligatorio.
- Tag NFC **NTAG213** o **NTAG215** (adesivi o portachiavi).

## Installazione su Aruba, passo per passo

1. **SSL**: nel pannello Aruba attiva il certificato SSL del dominio e verifica che `https://tuodominio.it` funzioni.
2. **PHP**: in *Hosting Linux → Pannello di controllo → Gestione PHP* scegli la versione **8.1 o superiore**.
3. **Database**: in *Database MySQL* crea un database (o usa quello esistente) e annota host, nome, utente e password.
4. **Caricamento dei file**: scarica il progetto, rinomina la cartella in `presenze` (o il nome che preferisci) e caricala via FTP nella radice del sito (`/www.tuodominio.it/presenze/`).
   - **Non caricare** le cartelle `tests/` e `.superpowers/`, se presenti.
   - La cartella `storage/` deve essere scrivibile da PHP (su Aruba lo è normalmente).
5. **Installazione guidata**: apri `https://tuodominio.it/presenze/`. Si apre la procedura che:
   - controlla i requisiti;
   - chiede i dati del database;
   - chiede la ragione sociale;
   - crea il primo amministratore (password di almeno 10 caratteri).

   Al termine scrive `config/config.php` e la procedura si disattiva.
6. Entra in `https://tuodominio.it/presenze/admin`.

## Primi passi

1. **Configurazione**: imposta il logo (facoltativo), l'arrotondamento di entrata/uscita (facoltativo) e quello del totale giornaliero, che di norma scende ai 15 minuti (8 h 07 → 8 h 00, 7 h 56 → 7 h 45), le chiusure aziendali (ponti, santo patrono) e, se vuoi, gli IP da cui è consentito timbrare. Le festività nazionali sono già incluse.
2. **Dipendenti**: crea ogni dipendente con il suo orario settimanale, ad esempio 8 ore dal lunedì al venerdì. Gli orari hanno una data di inizio validità, quindi un cambio di contratto non altera i mesi passati.
3. **Abbinamento del telefono**: nella scheda del dipendente premi *Genera link di attivazione*. Il dipendente può:
   - inquadrare il QR mostrato a schermo;
   - oppure aprire il link ricevuto per messaggio.

   Va aperto dal browser predefinito del telefono: Safari su iPhone, Chrome su Android. Ogni dipendente ha **un solo telefono attivo**, e un nuovo abbinamento disattiva il precedente.
4. **Tag NFC e QR**: apri *Tag e QR*. Lì trovi:
   - l'indirizzo da scrivere nel tag;
   - il cartello con il QR code da stampare;
   - le istruzioni per scrivere il tag con l'app gratuita **NXP TagWriter**.

## Uso quotidiano

- **Oggi**: chi è in ufficio, le timbrature del giorno, le anomalie del mese.
- **Timbrature**: vista mensile per dipendente. Si possono aggiungere, spostare o annullare timbrature e segnare assenze (giornata intera o a ore) di tipo **Ferie**, **Malattia** o **Altra assenza**. Con «Ferie, malattia, assenze per periodo» si segna un intervallo di date in un colpo solo: sabati, domeniche, festivi, chiusure e giorni con timbrature vengono saltati. Ogni correzione richiede una nota e finisce nel **Registro**. Nulla viene mai cancellato davvero.
- **Report**: riepilogo del mese con ore previste, lavorate, ordinarie, straordinarie e mancanti, e le assenze separate in ferie, malattia e altre. Si scarica in PDF o in CSV (separatore `;`, apribile con Excel).

## Aggiornamento

1. Fai un **backup** (Configurazione → *Scarica backup*).
2. Carica via FTP i file della nuova versione **sovrascrivendo** quelli esistenti, ma **senza toccare** `config/config.php` e la cartella `storage/`.
3. Entra nell'amministrazione: eventuali modifiche al database vengono applicate automaticamente.

## Backup

Da *Configurazione → Scarica backup* ottieni un file `.sql` con tutto il database. Per ripristinarlo lo importi con phpMyAdmin (pannello Aruba) in un database vuoto. Il file contiene dati personali: conservalo in un posto sicuro.

## Privacy

Prima di usarlo, consegna ai dipendenti un'**informativa** sul trattamento dei dati di presenza.

| Cosa viene salvato | Cosa non viene salvato |
|---|---|
| Nome, cognome e matricola | Posizione |
| Orari di timbratura | Dati biometrici |
| Un identificativo casuale del telefono | Contenuti del telefono |
| L'indirizzo IP di rete al momento della timbratura | |
| Le correzioni fatte dagli amministratori | |

- L'identificativo del telefono è un codice salvato nel browser, non l'IMEI né altri dati del dispositivo.
- L'indirizzo IP serve solo se attivi la limitazione per rete.

## Sviluppo

- PHP puro, nessun framework e nessun Composer. Le librerie sono incluse nel progetto.
- I test si avviano con `php tests/run.php`. Quelli che usano il database leggono la configurazione da `tests/db.local.php`; partire da `tests/db.local.example.php`, **mai** il database di produzione, perché i test cancellano le tabelle. Senza quel file i test di database vengono saltati.
- Server di prova: `php -S 127.0.0.1:8000 index.php`.

## Licenza e crediti

Distribuito con licenza **GNU GPL v3.0**, vedi [LICENSE](LICENSE).

Librerie incluse:
- [FPDF](http://www.fpdf.org) 1.86, licenza libera FPDF, per la generazione dei PDF.
- [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) 1.4.4 di Kazuhiko Arase, licenza MIT, per i QR code.

## Superutente nascosto (facoltativo)

Un amministratore che non compare in nessun elenco, nel backup o nel registro delle modifiche: vive solo in `config/config.php`, non nel database.
Sul proprio PC esegui `php strumenti/superutente.php`, poi incolla nel file di configurazione sull'hosting il blocco `'superutente'` che stampa.
Per toglierlo basta cancellare il blocco. Ha gli stessi permessi degli altri amministratori; le sue correzioni nel registro compaiono senza nome ("—").

## Tag crittografato NTAG 424 DNA (facoltativo)

In *Configurazione → Tipo di tag NFC* si sceglie tra tag **classico** (NTAG213/215, indirizzo fisso) e **crittografato** (NTAG 424 DNA).
Con il crittografato il tag genera a ogni tocco un indirizzo diverso e firmato (`?e=…&c=…`, Secure Unique NFC di NXP, nota AN12196):
il server controlla la firma con una chiave segreta creata dall'app e rifiuta un tocco già visto, quindi un indirizzo copiato non timbra.
La chiave e le istruzioni per programmare il tag sono nella pagina *Tag e QR*.

Su Android il tag si programma con l'app **Tag Timbrature**: un fork dell'app open source (MIT)
[AndroidCrypto/Ntag424SdmFeature](https://github.com/AndroidCrypto/Ntag424SdmFeature), tenuto nel progetto separato
`Ntag424Timbrature` (vedi il suo `docs/timbrature.md`). Si incollano indirizzo e chiave e si avvicina il tag: l'app scrive
l'indirizzo, attiva il messaggio dinamico sulla chiave 2 e sostituisce le chiavi 0 e 2 con quella dell'app.

QR code e comando rapido per iPhone non passano dal tag e non possono essere firmati: con il tag crittografato timbrano **solo dalle reti
consentite** (*Configurazione → Reti da cui si può timbrare*) e, se l'elenco è vuoto, non timbrano affatto.
