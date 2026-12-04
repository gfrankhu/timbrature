# Ferie e malattia — design (modifica piccola)

## Perché
1. Mandare al consulente ferie e malattia **già separate** (PDF/CSV).
2. Vedere **quante ferie ha usato** ogni dipendente.

Rivede la decisione del design del 2026-12-02 ("esiste solo Assenza, la qualifica la fa il consulente").

## Obiettivi
- Ogni assenza ha un **tipo**: Ferie, Malattia, Altra assenza.
- L'admin può segnare **uno o più giorni** (periodo dal/al) in un colpo solo.
- Report a video, CSV e PDF mostrano Ferie / Malattia / Altra separate.
- Scheda dipendente: ferie usate nel mese corrente e da inizio anno (giorni e ore).

## Non obiettivi
- Residuo ferie, ferie spettanti, maturazione, ROL (lo tiene il consulente; si può aggiungere dopo).
- Permessi come tipo a sé (rientrano in "Altra assenza").
- Periodi salvati come oggetto unico.

## Anti-obiettivi
- Non deve sporcare il report con anomalie "assenza in giorno di chiusura" quando si inserisce un periodo.
- Nessuna perdita di tracciabilità: nota obbligatoria e registro modifiche come oggi.

## Approcci considerati
1. **Tipo su ogni riga di `assenze`** — scelto. Il periodo genera una riga per giorno lavorativo; ogni giorno resta modificabile da solo; calcolo e export restano per giorno.
2. Tabella dei periodi (dal/al/tipo) espansa al calcolo — scartato: non si sposa con assenze a ore ed eccezioni sul singolo giorno, richiede di rifare calcolo/report/export.

## Decisioni
- **Migrazione 003**: `assenze.tipo ENUM('ferie','malattia','altra') NOT NULL DEFAULT 'altra'`. Le righe esistenti diventano `altra`. Resta una riga per dipendente/giorno (chiave invariata).
- **Singolo giorno** (menu "Modifica" della riga): al form esistente si aggiunge la scelta del tipo. Ferie e malattia ammesse anche a ore.
- **Periodo**: riquadro "Segna periodo" in testa alla pagina Timbrature del dipendente: tipo, dal, al, nota obbligatoria. Crea assenze a **giornata intera** solo nei giorni con ore previste > 0 (salta weekend/festivi/chiusure secondo orario e chiusure). Se un giorno ha già un'assenza, viene sovrascritta (il registro conserva il "prima"). Ogni giorno scritto finisce nel registro modifiche con la stessa nota. Tutto in una transazione. Messaggio finale: "Segnati N giorni (saltati M non lavorativi)".
- **Togli periodo**: stesso riquadro, azione "Togli assenze dal/al", nota obbligatoria, elimina le assenze nell'intervallo (di qualunque tipo).
- **Limite**: intervallo massimo 366 giorni; dal ≤ al.
- **Calcolo**: `EsitoGiorno` conserva `assenza` (totale) e aggiunge il tipo; `ReportMese` aggiunge i totali `ferie`, `malattia`, `altra` (minuti) più i **giorni** di ferie a giornata intera. Le ore di dovuto restano calcolate come oggi.
- **Report a video / CSV / PDF**: la colonna "Assenza" diventa tre colonne Ferie / Malattia / Altra (giornaliero e totali). Nella vista mensile la cella mostra ore + sigla del tipo.
- **Scheda dipendente**: riquadro "Ferie usate" — mese corrente e anno corrente: giorni interi + ore totali (ore calcolate con l'orario del giorno, quindi tramite il calcolo mensile esistente sui mesi dell'anno).

## Lasciato al builder
- Etichette, sigle (F/M/A) e stile delle celle.
- Ordine esatto delle colonne nel PDF, rispettando la larghezza pagina.
- Test: migrazione, inserimento periodo che salta le chiusure, sovrascrittura, totali per tipo, export.
