# Collaudo su hosting reale

Checklist da eseguire **sull'hosting di produzione con HTTPS**, prima di consegnare i telefoni ai dipendenti.

Servono:
- un telefono Android;
- un iPhone;
- un tag NFC NTAG213/215;
- un dipendente di prova.

Annotare data, esito e note per ogni voce.

## Installazione

- [ ] `https://tuodominio.it/presenze/` apre l'installazione guidata e tutti i requisiti sono verdi, HTTPS compreso.
- [ ] Dati DB errati → messaggio chiaro e nessun file `config/config.php` creato.
- [ ] Installazione completata → `/install` non è più raggiungibile (pagina non trovata).
- [ ] `https://tuodominio.it/presenze/config/config.php` e `…/storage/` rispondono «non trovato».
- [ ] Accesso admin con password sbagliata 5 volte → blocco temporaneo.

## Configurazione

- [ ] Ragione sociale e logo salvati. Il logo compare in *Configurazione*.
- [ ] Un file non immagine rinominato `.png` viene rifiutato.
- [ ] Aggiunta di una chiusura aziendale: quel giorno nel report risulta senza ore previste.

## Abbinamento e timbratura

- [ ] **Android**: link di attivazione aperto in Chrome → «Telefono attivato».
  - [ ] Riaprendo lo stesso link → «scaduto o già usato».
- [ ] **Tag NFC** scritto con NXP TagWriter dalla pagina *Tag e QR*. Android avvicinato → pagina con **ENTRATA** e ora corretta.
- [ ] Secondo tocco entro 60 secondi → «Timbratura già registrata», e nessuna nuova riga nella pagina *Oggi*.
- [ ] Tocco dopo più di 60 secondi → **USCITA**.
- [ ] **QR** stampato inquadrato con la fotocamera → stessa pagina di conferma.
- [ ] **iPhone senza automazione**: attivazione da Safari, poi tag → notifica → tocco → pagina di conferma.
- [ ] **iPhone con comando rapido** e automazione «Tag NFC» (vedi `ios-comando-rapido.md`): tag → solo notifica «Entrata registrata alle …».
- [ ] Telefono mai attivato (o revocato) → «Telefono non riconosciuto». Comando rapido con codice errato → notifica di errore.
- [ ] Nuovo abbinamento per lo stesso dipendente → il telefono precedente non è più riconosciuto.
- [ ] Se usati gli **IP consentiti**:
  - [ ] da Wi-Fi dell'ufficio → registrata;
  - [ ] da rete mobile → «non consentita».

## Amministrazione

- [ ] *Oggi* mostra chi è in ufficio e le timbrature del giorno.
- [ ] Correzione di una timbratura (aggiunta, spostamento, annullamento) con nota → compare nel *Registro* con prima/dopo.
- [ ] Assenza a giornata intera e a ore → ore mancanti azzerate o ridotte nel report.
- [ ] Segna ferie per una settimana che contiene un festivo → il messaggio dice quanti giorni sono stati segnati e saltati; nella tabella compare «F» solo sui giorni lavorativi.
- [ ] Togli assenze su parte del periodo → spariscono solo quei giorni; il Registro mostra ogni giorno tolto.
- [ ] Cambia il tipo di un singolo giorno (es. da ferie a malattia) → la sigla passa da «F» a «M».
- [ ] Report, PDF e CSV → colonne Ferie, Malattia e Altra separate; il PDF sta nei margini.
- [ ] Scheda dipendente → «Ferie usate» con giorni e ore del mese e dal 1° gennaio.
- [ ] Giorno con una sola timbratura (passato) → anomalia «manca l'uscita».

## Report e backup

- [ ] Report del mese in **PDF**:
  - [ ] logo e ragione sociale presenti;
  - [ ] una pagina per dipendente;
  - [ ] totali corretti su un caso calcolato a mano.
- [ ] Report in **CSV** aperto con Excel:
  - [ ] accenti corretti;
  - [ ] colonne separate;
  - [ ] ore in formato `7:30`.
- [ ] *Scarica backup* → il file `.sql` si importa con phpMyAdmin in un database vuoto senza errori.

## Aggiornamento

- [ ] Caricamento dei file di una nuova versione via FTP senza toccare `config/` e `storage/`.
- [ ] Al primo accesso admin il sito funziona e i dati sono intatti.
