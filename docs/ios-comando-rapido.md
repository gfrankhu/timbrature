# iPhone: comando rapido «Timbra»

Su iPhone avvicinare il telefono al tag mostra una notifica da toccare. Con il comando rapido «Timbra» e un'automazione personale, la timbratura avviene **senza aprire niente**: compare solo una notifica con l'esito.

Il comando rapido chiama l'indirizzo `POST <installazione>/api/timbra`, con il **codice personale** del dipendente nell'header `Authorization: Bearer <codice>`. Il codice è mostrato una sola volta, sull'iPhone, al momento dell'attivazione.

## 1. Creare e pubblicare il comando (una volta sola, a cura dell'amministratore)

Sull'iPhone dell'amministratore apri **Comandi Rapidi** → **+** → nome «Timbra». Aggiungi queste azioni, nell'ordine:

1. **Testo**: incolla l'indirizzo dell'installazione, ad esempio `https://tuodominio.it/presenze`, senza `/` finale.
2. **Testo**: scrivi `CODICE`. Sarà sostituito dal codice personale di ogni dipendente.
3. **Ottieni contenuti dell'URL**:
   - URL: la variabile del primo *Testo* seguita da `/api/timbra`;
   - Metodo: `POST`;
   - Intestazioni: chiave `Authorization`, valore `Bearer ` (con lo spazio) seguito dalla variabile del secondo *Testo*.
4. **Ottieni valore dizionario**: chiave `messaggio` da *Contenuti dell'URL*.
5. **Mostra notifica**: testo = *Valore dizionario*.

Poi, nelle impostazioni del comando (icona ⓘ) → **Configura comando rapido** → *Aggiungi domanda di importazione*, crea due domande:

- sul primo *Testo*: «Indirizzo dell'installazione (es. https://tuodominio.it/presenze)»;
- sul secondo *Testo*: «Il tuo codice personale (lo trovi nella pagina di attivazione)».

Infine **Condividi → Copia link iCloud** e incolla il link in *Configurazione → Link al comando rapido per iPhone*. Da quel momento la pagina di attivazione dei dipendenti iPhone mostra il link per installarlo.

> Prova: esegui il comando a mano dall'app Comandi Rapidi.
>
> | Situazione | Notifica attesa |
> |---|---|
> | Codice valido | «Entrata registrata alle 08:52» |
> | Codice sbagliato | «Telefono non riconosciuto: contatta l'amministratore.» |

### Risposte del server

| Caso | Stato HTTP | Corpo JSON |
|---|---|---|
| Registrata | 200 | `{"ok":true,"esito":"registra","nome":"Mario","verso":"E","ora":"08:52","messaggio":"Entrata registrata alle 08:52"}` |
| Doppio tocco | 200 | `{"ok":true,"esito":"duplicata",…,"messaggio":"Timbratura già registrata alle 08:52"}` |
| Rete non consentita | 403 | `{"ok":false,"esito":"ip_non_consentito",…}` |
| Codice non valido o revocato | 401 | `{"ok":false,"messaggio":"Telefono non riconosciuto: contatta l'amministratore."}` |

## 2. Installazione sul telefono del dipendente

1. L'amministratore genera il link di attivazione e il dipendente lo apre **in Safari**.
2. La pagina mostra il **codice personale**: tocca *Copia codice*.
3. Tocca *Installa il comando rapido «Timbra»* e rispondi alle due domande. Incolla il codice personale nella seconda.

## 3. Automazione «Tag NFC» (sul telefono del dipendente)

1. Comandi Rapidi → **Automazione** → **Nuova automazione** → **NFC**.
2. **Scansiona** il tag dell'ingresso e dagli un nome, ad esempio «Ingresso ufficio».
3. Scegli **Esegui immediatamente**. Se vuoi, disattiva *Notifica quando viene eseguito*: la notifica del comando basta.
4. Come azione scegli **Esegui comando rapido → Timbra**.

D'ora in poi basta avvicinare l'iPhone sbloccato al tag.

## Note

- Se l'amministratore attiva un nuovo telefono per il dipendente, il vecchio codice smette di funzionare. Dopo una nuova attivazione il comando va reinstallato con il nuovo codice.
- Il codice personale equivale a una chiave: non va condiviso.
- Se il sito usa limiti per rete (IP consentiti), il telefono deve essere collegato al Wi-Fi dell'ufficio.
