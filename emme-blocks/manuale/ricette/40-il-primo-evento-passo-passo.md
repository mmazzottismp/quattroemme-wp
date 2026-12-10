### Il primo evento, passo passo

Questa è la prova sul campo: si parte da un sito con una pagina Eventi già
fatta e si aggiunge un evento **senza toccare la pagina**. Se alla fine
compare da solo, vuol dire che il meccanismo è chiaro.

Serve mezz'ora, e non serve scrivere una riga di codice.

#### Prima di cominciare: le tre cose in gioco

| Cosa | Dove sta | Chi la scrive |
|---|---|---|
| L'**articolo** | Articoli > Tutti gli articoli | tu, uno per evento |
| I **campi personalizzati** | quattroemme > Campi personalizzati | tu, **una volta sola** |
| La **pagina** con l'elenco | Pagine > Eventi | tu, **una volta sola** |

La parte che si ripete è solo la prima. La pagina non si tocca più.

---

#### Passo 1 — Guarda cosa c'è già

Apri la pagina Eventi del sito. Vedi delle schede in griglia: locandina,
una pillola con il tipo di incontro, le date, il titolo, il luogo.

Ora apri la stessa pagina nell'editor: **Pagine > Eventi > Modifica**, e apri
l'elenco dei blocchi — l'icona a tre righe, in alto a sinistra.

#### Quello che trovi

Due blocchi in cima, non uno. Il primo è la **testata della pagina** e con gli
eventi non c'entra niente; il secondo è la **fascia dell'elenco**, ed è quello
che ci interessa.

```
Contenitore quattroemme             ← la testata della pagina
    Contenitore quattroemme
        Titolo        «Eventi»
        Paragrafo     «Home › Eventi»

Contenitore quattroemme             ← la fascia dell'elenco
    Contenitore quattroemme
        Elenco quattroemme          ← UNO
            Contenitore quattroemme ← LA SCHEDA, una sola
                Contenitore quattroemme      la locandina
                    Fotografia dell'articolo
                    Termini dell'articolo    (la pillola)
                Campo personalizzato         le date
                Titolo dell'articolo
                Campo personalizzato         il luogo
```

**Questo è il punto da capire.** Gli eventi pubblicati sono otto, e di schede
ce n'è **una**. Quella non è la scheda di un evento: è il *disegno* di una
scheda qualsiasi. WordPress la ridisegna una volta per ogni articolo e ogni
volta ci mette dentro un articolo diverso.

> Se cambi un colore o una misura su quella scheda, cambiano **tutte**. È il
> vantaggio e insieme la cosa a cui fare attenzione.

I due contenitori annidati che vedi prima dell'elenco non sono un pasticcio:
il primo tiene il colore di fondo a tutta larghezza, il secondo stringe il
contenuto alla colonna di lettura. È lo stesso schema di ogni fascia del sito.

Chiudi senza salvare.

---

#### Passo 2 — Guarda dove stanno le date

Apri uno degli eventi: **Articoli > Tutti gli articoli**, e cliccane uno.

Nella colonna di destra, scheda **Articolo**, scorri in fondo: c'è un
riquadro **«Campi quattroemme»** con dentro due caselle, **Date del corso** e
**Luogo**, già riempite.

Quelle due caselle sono il motivo per cui ogni scheda dell'elenco mostra la
*sua* data senza che nessuno la ricopi.

Prova: cambia il luogo, metti qualcosa di riconoscibile, clicca
**Aggiorna**, poi torna alla pagina Eventi sul sito e ricarica. La scheda di
quell'evento è cambiata. La pagina non l'hai aperta nemmeno.

> Se dopo aver scritto il pulsante **Aggiorna** resta spento, vuol dire che
> quello che hai scritto è **identico** a quello che era già salvato. Non è
> un difetto: WordPress dice che non c'è niente da salvare.

Rimetti il luogo com'era e aggiorna.

---

#### Passo 3 — Crea il tuo evento

**Articoli > Aggiungi articolo.**

1. **Titolo**: scrivilo nella riga grande in cima. Mettici qualcosa che
   riconosci al volo, tipo «Prova del 18 novembre».
2. **Testo**: due righe qualsiasi. Non finirà sulla scheda, ma la pagina di
   dettaglio senza niente è triste.
3. **Immagine in evidenza**: colonna di destra, scheda Articolo, riquadro
   **Immagine in evidenza** > *Imposta immagine in evidenza*. Scegline una
   dalla libreria.
   È **questa** che diventa la locandina nella scheda — non un'immagine
   messa dentro al testo.
4. **Categoria**: sempre a destra, riquadro **Categorie**. Spunta una delle
   tre che ci sono. È quella che finisce nella pillola in cima alla scheda.
5. **I due campi**: riquadro **Campi quattroemme**. Scrivi una data e un
   luogo.
6. **Pubblica**.

Ora vai sulla pagina Eventi e ricarica.

**C'è.** In cima, perché l'elenco è ordinato dal più recente e il tuo è di
oggi. Con la sua locandina, la sua pillola, la sua data, il suo luogo. E
cliccandolo si apre la sua pagina.

Non hai aperto la pagina Eventi nemmeno una volta.

---

#### Passo 4 — Prova a sbagliare apposta

Servono a capire cosa succede quando qualcosa manca, perché quando capiterà
per davvero non dovrai indovinare.

**Togli l'immagine in evidenza** e aggiorna. La scheda resta, senza
locandina: il posto della fotografia non lascia un buco, gli altri pezzi
salgono. *Un pezzo che non ha niente da dire non si disegna.*

**Togli la categoria** (WordPress ne rimetterà una di ripiego). La pillola
cambia o sparisce, e il resto non si muove.

**Svuota il campo Date del corso** e aggiorna. La riga della data sparisce e
la scheda si accorcia. *Un campo vuoto non lascia una riga alta per niente.*

Rimetti tutto a posto.

---

#### Passo 5 — Un campo nuovo, tutto tuo

Finora hai usato due campi che c'erano già. Adesso ne crei uno.

1. **quattroemme > Campi personalizzati**.
2. Nella riga vuota in fondo:
   - *Nome in WordPress*: `relatore` — minuscolo, senza spazi e senza
     accenti. È il nome tecnico, quello che il blocco va a cercare.
   - *Etichetta*: `Relatore` — questa è quella che si legge nel riquadro.
   - *Tipo*: Testo breve.
   - *Dove compare*: spunta **Articolo**.
   - *Testo di aiuto*: `Chi parla, nome e cognome.`
3. **Salva i campi**. Il messaggio ti dice quanti campi sono definiti.

Ora riapri il tuo articolo di prova: nel riquadro **Campi quattroemme** c'è
una casella in più. Riempila e aggiorna.

**Sulla scheda non compare.** Ed è giusto: definire un campo vuol dire
*poterlo riempire*, non *mostrarlo*. Mostrarlo è un'altra decisione, e si
prende sulla scheda.

Per mostrarlo:

1. **Pagine > Eventi > Modifica**.
2. Clicca sulla scheda dentro l'elenco, poi sul titolo dentro la scheda.
3. Aggiungi un blocco **Campo personalizzato quattroemme** subito sotto.
4. Nel suo pannello di destra, alla voce del nome del campo, scegli
   **Relatore** dal menu.
5. **Aggiorna**.

Guarda la pagina: il relatore compare sul **tuo** evento e su nessun altro,
perché gli altri quel campo non ce l'hanno — e un campo vuoto non si
disegna.

> Riempilo su un altro evento e comparirà anche lì, senza toccare più niente.

---

#### Passo 6 — La prova che devi saper rifare

Se hai capito, queste tre domande hanno una risposta sola e immediata:

1. **Voglio aggiungere un evento.** → Scrivo un articolo. La pagina non si
   tocca.
2. **Voglio che tutte le schede abbiano gli angoli arrotondati.** → Apro la
   pagina e cambio la scheda, una volta. Cambiano tutte.
3. **Voglio aggiungere il prezzo a tutti gli eventi.** → Definisco il campo
   una volta in *quattroemme > Campi personalizzati*, lo aggiungo una volta alla scheda, e
   poi lo riempio articolo per articolo.

La regola sotto a tutte e tre: **il contenuto sta negli articoli, l'aspetto
sta nella pagina.** Quando una cosa va fatta una volta sola e vale per
tutti, è aspetto. Quando cambia da un evento all'altro, è contenuto.

---

#### Se qualcosa non torna

| Succede | Quasi sempre è |
|---|---|
| Il campo non compare nel riquadro | Il campo non è spuntato su **Articolo** in *quattroemme > Campi personalizzati*, oppure l'editor era già aperto prima: ricarica la pagina |
| Il blocco Campo personalizzato resta vuoto in pagina | Il nome scelto non è quello riempito nell'articolo. Il blocco cerca per nome e non si lamenta |
| La scheda non compare nell'elenco | L'articolo è in bozza, o l'elenco è impostato su una categoria che quell'articolo non ha |
| Le schede sono tutte in colonna | **Quante colonne** va detto sull'**elenco**, non sulla scheda |
| Il pulsante Aggiorna resta spento | Quello che hai scritto è identico a quello già salvato: non c'è niente da salvare |
| Una scritta della scheda è coperta da un’altra | La pillola della categoria è appoggiata **sopra** la fotografia. Se quell’articolo la fotografia non ce l’ha, il suo posto si schiaccia a zero e la pillola finisce a coprire la riga sotto. O metti la fotografia, o sposti la pillola fuori dalla fotografia |
