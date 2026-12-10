# Manuale dei blocchi quattroemme

> Questo file e' **prodotto**: si rigenera con `npm run manuale` e le modifiche scritte qui dentro andrebbero perse. Le parti scritte a mano stanno in `manuale/`, e vengono infilate nei punti giusti a ogni giro.

## Come si legge questo manuale

Tre parti, e si usano in tre momenti diversi.

**I blocchi** dicono cosa si può inserire in una pagina e, per ognuno, quali
pannelli di impostazioni porta con sé. Si guarda quando ci si chiede «quale
blocco mi serve».

**I pannelli** sono le impostazioni, e sono **gli stessi su tutti i blocchi
che li offrono**: quello che si impara sul contenitore vale sul titolo e
sull'immagine. Si guarda quando ci si chiede «cosa fa questo comando».

**Come si fanno le cose** sono le ricette: le combinazioni che funzionano,
quelle che un elenco di comandi non può raccontare perché nascono
dall'incrocio di due o tre pannelli diversi.

## Due cose da sapere prima di cominciare

**I pannelli non ci sono tutti su tutti i blocchi.** Non è una dimenticanza:
un pannello si toglie dove nessuno lo onorerebbe. Un pulsante non dispone
niente al proprio interno, quindi il pannello Layout gli mostrerebbe solo
comandi che non fanno niente — e un comando che non fa niente è peggio di un
comando che non c'è.

**Quasi tutto si imposta per schermo.** I pannelli in cima — Layout, Spazio
interno, Dimensioni, Testo, Posizione, Scorrimento — hanno in alto un
selettore con tre schermi: grande, tablet, telefono. Quello che si imposta
sullo schermo grande vale anche per gli altri due, finché non si imposta
qualcosa di diverso lì sopra. Gli altri pannelli valgono dappertutto.

## I blocchi

Sono 20 piu' 3 che vivono solo dentro a un altro.

### Fisarmonica quattroemme

Domande che si aprono e si chiudono. È costruita sull’elemento che il browser ha per questa cosa, quindi funziona senza nessun JavaScript e la tastiera la governa da sola. Il gruppo decide l’aspetto di tutte le righe e se ne possa restare aperta una sola.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Visibilita, Animazione.

**Non ha**: Layout, Al passaggio del mouse. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Pulsante quattroemme

Un pulsante con l'icona accanto al testo, o la sola icona. Forma, colori e spaziature arrivano dal tema e cambiano insieme allo stile scelto; i pannelli quattroemme servono per le eccezioni.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout, Posizione nella pagina. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Carosello in profondita quattroemme

Diapositive in fila nello spazio: quella al centro e dritta e davanti, le altre scalano indietro e si girano verso il centro. Si gira cliccando una diapositiva DI LATO, trascinando, con le frecce o con la tastiera; quella al centro non reagisce al clic perche e il posto dei contenuti. Ogni diapositiva e un contenitore quattroemme, quindi ha tutti i suoi pannelli. Senza JavaScript resta una pila leggibile.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Visibilita, Animazione.

**Non ha**: Layout, Al passaggio del mouse. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Modulo di contatto quattroemme

Un modulo fatto di blocchi: i campi si aggiungono, si tolgono e si spostano come qualunque altro blocco, e si dispongono su piu' colonne con un contenitore quattroemme. I messaggi si salvano nel sito e arrivano per posta. Funziona senza JavaScript e non chiama nessun server esterno.

**Pannelli disponibili**: Layout, Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Visibilita, Animazione.

**Non ha**: Al passaggio del mouse. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Contenitore quattroemme

Sezione, riga o colonna. Dispone quello che ha dentro impilato, in fila o su una griglia a dodici colonne, con spaziature diverse per desktop, tablet e telefono. Si annida.

**Pannelli disponibili**: Layout, Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

### Contatore quattroemme

Un numero che sale quando entra nello schermo. La cifra finale è scritta nella pagina, quindi senza JavaScript il numero giusto c’è lo stesso, fermo.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Campo personalizzato quattroemme

Un campo personalizzato dell’articolo che si sta disegnando, letto per nome: le date di un corso, un luogo, un prezzo. Legge il campo direttamente da WordPress, quindi funziona sia che il campo sia stato riempito a mano sia con un plugin di campi personalizzati, e non dipende da nessuno di loro.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout, Allo scorrimento. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Mazzo quattroemme

Una carta che si apre in tante. Da ferme le carte stanno in un mucchio, ognuna che sporge da sotto alla prima; al passaggio del mouse o al clic volano fuori attorno a lei, come carte lanciate su un tavolo. Dove va a finire ognuna si calcola quando si scrive la pagina, e il volo è solo CSS: niente JavaScript.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Visibilita, Animazione.

**Non ha**: Layout, Al passaggio del mouse. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Campo di un modulo quattroemme

Una domanda dentro a un modulo quattroemme: una riga di testo, un indirizzo email, un numero di telefono, un messaggio lungo, un elenco da cui scegliere, delle caselle, oppure la spunta del consenso. Funziona solo dentro a un modulo.

**Pannelli disponibili**: Layout, Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Visibilita, Animazione.

**Non ha**: Al passaggio del mouse. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Titolo quattroemme

Un titolo in cui l’aspetto e il livello sono due scelte separate. L’aspetto arriva da sei forme dichiarate dal tema, quindi restano uguali su tutto il sito; il livello è la struttura del documento, e segue quello che serve alla pagina, non quanto deve essere grande il testo.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Icona quattroemme

Un'icona disegnata dentro la pagina, dalla libreria quattroemme. Prende il colore del testo che la circonda e si può chiudere in un cerchio colorato con i pannelli Sfondo, Spazio interno e Bordo.

**Pannelli disponibili**: Spazio interno, Dimensioni, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout, Testo, Posizione nella pagina. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Immagine quattroemme

Un'immagine con bordi, angoli, ombra, rapporto imposto e ritaglio. Prende le misure giuste da WordPress, così il telefono scarica il file piccolo e il desktop quello grande.

**Pannelli disponibili**: Spazio interno, Dimensioni, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout, Testo, Posizione nella pagina. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Elenco quattroemme

Va a prendere gli articoli del sito e ripete una scheda per ognuno. La scheda la disegni una volta sola, dentro; lui la riempie con un articolo diverso ogni volta. In uno stampo di archivio prende cosa pescare dall’indirizzo che si apre.

**Pannelli disponibili**: Layout, Spazio interno, Dimensioni, Posizione nella pagina, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Testo, Allo scorrimento. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Data dell’articolo quattroemme

La data dell’articolo che si sta disegnando. Segue il formato scelto nelle impostazioni del sito, quindi cambiandolo lì cambia dappertutto, e può mostrare l’ultima modifica invece della pubblicazione.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout, Allo scorrimento. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Riassunto dell’articolo quattroemme

Qualche riga dell’articolo che si sta disegnando: il riassunto scritto a mano se c’è, se no l’inizio del testo, tagliato a parola intera. Scegli tu quante parole e cosa dice il collegamento dopo.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout, Allo scorrimento. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Fotografia dell’articolo quattroemme

La fotografia in evidenza dell’articolo che si sta disegnando. WordPress consegna la copia giusta per ogni schermo, così un telefono scarica il file piccolo e uno schermo grande quello grande. Il ritaglio e il rapporto imposto arrivano dal pannello Dimensioni, come per qualunque altra immagine.

**Pannelli disponibili**: Spazio interno, Dimensioni, Posizione nella pagina, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout, Testo, Allo scorrimento. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Termini dell’articolo quattroemme

Le categorie, le etichette, o qualunque altro raggruppamento dell’articolo che si sta disegnando. È la pillola che si vede su una scheda. L’aspetto della pillola arriva dai pannelli Sfondo, Spazio interno e Bordo, come su qualunque altro blocco.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout, Allo scorrimento. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Schede quattroemme

Contenuto diviso in schede, una visibile alla volta. È costruito sul gruppo di pulsanti di scelta del browser, quindi funziona senza una riga di JavaScript e le frecce spostano da una scheda all’altra da sole. Il gruppo decide l’aspetto di tutte le linguette.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Visibilita, Animazione.

**Non ha**: Layout, Al passaggio del mouse. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Titolo preso dall’articolo

Qui non si scrive: il testo è il titolo dell’articolo che si sta disegnando, e cambia da solo. Dentro a un elenco cambia a ogni giro; nello stampo dell’articolo singolo è quello che si sta leggendo. Per cambiare le parole si modifica l’articolo. Ha le sei forme dichiarate dal tema, come qualunque titolo quattroemme.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Layout, Allo scorrimento. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Scheda a due facce quattroemme

Una scheda che si gira e mostra il retro. Davanti il titolo, dietro la spiegazione o il pulsante. Le due facce sono due contenitori quattroemme, quindi hanno tutti i loro pannelli: sfondo, spaziatura, bordo, perfino lo sfondo animato.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Allo scorrimento, Sfondo, Filtri grafici, Bordo e ombra, Visibilita, Animazione.

**Non ha**: Layout, Al passaggio del mouse. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Riga della fisarmonica

*Si usa solo dentro al blocco che lo ospita: non si inserisce da solo.*

Una domanda e la sua risposta. Dentro ci va qualunque cosa: testo, immagini, un modulo. Funziona solo dentro a una Fisarmonica quattroemme.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Sfondo, Filtri grafici, Bordo e ombra, Visibilita, Animazione.

**Non ha**: Layout, Allo scorrimento, Al passaggio del mouse. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Carta

*Si usa solo dentro al blocco che lo ospita: non si inserisce da solo.*

Una carta del mazzo. Dentro ci va di tutto: un titolo, una fotografia, una riga di testo. La prima carta è quella centrale, quella che resta ferma e apre il mazzo. Funziona solo dentro a Mazzo quattroemme.

**Pannelli disponibili**: Layout, Spazio interno, Dimensioni, Testo, Sfondo, Filtri grafici, Bordo e ombra, Al passaggio del mouse, Visibilita, Animazione.

**Non ha**: Posizione nella pagina, Allo scorrimento. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

### Scheda

*Si usa solo dentro al blocco che lo ospita: non si inserisce da solo.*

Una linguetta e il pannello che le sta dietro. Dentro ci va di tutto: testo, immagini, un modulo. Funziona solo dentro a Schede quattroemme.

**Pannelli disponibili**: Spazio interno, Dimensioni, Testo, Posizione nella pagina, Sfondo, Filtri grafici, Bordo e ombra, Visibilita, Animazione.

**Non ha**: Layout, Allo scorrimento, Al passaggio del mouse. Un pannello si toglie dove nessuno lo onorerebbe: un comando che non fa niente e' peggio di un comando che non c'e'.

## I pannelli

Sono gli stessi su tutti i blocchi che li offrono: quello che si impara su uno vale ovunque. Qui sotto compaiono nell'ordine in cui si trovano nell'editor.

### Layout

**Lo trovi su**: Modulo di contatto quattroemme, Contenitore quattroemme, Campo di un modulo quattroemme, Elenco quattroemme, Carta.

**Quello che si imposta**

- Disposizione
- Verso
- Va a capo quando non ci sta
- Spazio fra gli elementi
- Quante colonne
- Colonne occupate (su 12)
- Come questo blocco si allinea dentro al suo contenitore
- Larghezza del contenuto
- Quanti dodicesimi (su 12)
- Dove sta il contenuto
- Ordine del contenuto
- Distribuisci lo spazio che avanza

**Le spiegazioni che l'editor mostra**

- In quante colonne uguali si divide questa griglia. Impostandola, i contenuti vanno da soli quanti ne hai detto per riga, e nessuno di loro deve dichiarare quanto spazio occupa. È l’unico modo di disporre un elenco di articoli, dove le caselle le scrive il blocco e non si possono toccare una per una.
- Vale solo se questo contenitore sta dentro un altro impostato a griglia. 12 significa tutta la larghezza, 6 la meta, 4 un terzo.
- Vale solo se questo blocco sta dentro a un contenitore disposto in riga o a griglia. Serve quando un elemento deve stare in fondo o in cima mentre gli altri restano dove sono.
- Quanto è largo quello che questo contenitore ha dentro. Il contenitore resta largo com'è — quello si imposta nella barra sopra al blocco o nel pannello Dimensioni — così il suo colore e la sua fotografia arrivano ai bordi dello schermo, mentre quello che ha dentro si ferma a questa larghezza. È quello che permette a una fascia di fare da sola il lavoro che prima voleva un contenitore dentro a un contenitore. Le due larghezze del tema non sono numeri copiati: seguono il tema, quindi cambiando il tema cambiano anche le fasce. Un pezzo che deve uscire imposta la sua larghezza massima, che vince su questa.
- 12 è tutto il contenitore, 6 è la metà, 4 un terzo. È lo stesso modo di contare della griglia a dodici colonne, ma qui dice quanto è largo il contenuto dentro a questo contenitore, non quanto spazio prende questo blocco dentro a quello sopra.
- Una misura fissa (1240px, 60rem) tiene la riga di testo sempre della stessa lunghezza su ogni schermo; una percentuale (80%) cresce e cala insieme al contenitore.
- Di solito i pezzi qui dentro si leggono nell’ordine in cui li hai messi. Qui puoi farli leggere in un altro ordine solo su questo schermo, senza spostare niente: la fotografia accanto al testo dove c’è spazio, e sopra al testo quando le colonne vanno una sotto l’altra.
- Clicca dove vuoi che stia. Ricliccando la stessa casella si torna a non impostato.
- Invece di ammucchiare il contenuto da una parte, sparge lo spazio fra gli elementi. Prende il posto della posizione lungo la direzione in cui vanno.

**Le risposte possibili**

- Impilata
- In fila
- A griglia (12 colonne)
- Non impostato
- Orizzontale
- Verticale
- All'inizio
- In mezzo
- In fondo
- Allungato
- Sulla linea del testo
- Come il contenitore
- La colonna di lettura del tema
- La larghezza larga del tema
- In dodicesimi del contenitore
- A sinistra
- A destra
- Valore mio…
- Come li ho messi
- Al contrario
- Lo scelgo io, uno per uno
- No, usa la posizione qui sopra
- Ai due estremi
- Spazio uguale attorno a ognuno
- Spazi tutti uguali
- Ognuno la sua

**Gli avvisi e il resto**

- Blocco
- In alto a sinistra
- In alto
- In alto a destra
- Al centro a sinistra
- Al centro
- Al centro a destra
- In basso a sinistra
- In basso
- In basso a destra
- Larghezza degli elementi
- Altezza degli elementi
- Tutti larghi uguali
- Tutti alti uguali

**Nel dettaglio**

- `display` — block: uno sotto l'altro. flex: in fila, con allineamenti. grid: griglia a dodici colonne, dove ogni figlio dichiara quante ne occupa.
- `direction` — Solo con display flex: in riga o in colonna.
- `wrap` — Solo con display flex: se gli elementi vanno a capo quando non ci stanno.
- `justify` — Allineamento lungo la direzione principale.
- `align` — Allineamento lungo la direzione trasversale.
- `gap` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `gap.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `gap.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `gap.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `larghezzaContenuto` — Quanto e largo quello che sta DENTRO a questo contenitore. Il contenitore resta largo quanto e, cosi il suo colore e la sua fotografia arrivano ai bordi dello schermo, ma i pezzi che ha dentro si fermano a questa larghezza. E quello che permette a una fascia di fare da sola il lavoro che prima voleva un contenitore dentro a un contenitore. Vuoto vuol dire «come il contenitore». Le due colonne dichiarate dal tema si scrivono var:style|global|content-size e var:style|global|wide-size, cosi cambiando il tema cambiano anche le fasce; i dodicesimi del contenitore si scrivono calc(100% * N / 12). Non tocca i pezzi che hanno gia una larghezza massima loro.
- `larghezzaContenuto.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `larghezzaContenuto.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `larghezzaContenuto.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `posizioneContenuto` — Dove sta il contenuto dentro al contenitore, quando e piu stretto di lui. Vale solo insieme a larghezzaContenuto: se il contenuto e largo quanto il contenitore non c e niente da spostare. Senza indicazione sta in mezzo.
- `colonne` — In quante colonne uguali si divide questa griglia. Vale solo con la disposizione a griglia, e fa a meno dello span sui figli: dicendo 3 qui, i figli vanno tre per riga senza doverlo dichiarare uno per uno. E l unico modo di disporre un elenco di articoli, dove le caselle le scrive il blocco e non si possono toccare una per una.
- `span` — Quante colonne su dodici occupa questo contenitore dentro un contenitore a griglia.
- `alignSelf` — Come QUESTO blocco si allinea dentro il contenitore che lo contiene, lungo la direzione trasversale. E' il contrario di `align`, che riguarda i figli: serve quando in una riga un solo elemento deve stare in fondo o in cima e gli altri no.
- `ordineContenuto` — In che ordine si leggono i pezzi dentro a questo contenitore, schermo per schermo. Serve quando gli stessi pezzi devono stare in un ordine a monitor e in un altro sul telefono: la fotografia a destra dove c'e' spazio, e sopra al testo quando le colonne si impilano. L'ordine lo dichiara il CONTENITORE e non i pezzi, perche' un pezzo non puo' sapere di essere il terzo.
- `ordineContenuto.desktop` — Come si leggono i pezzi dentro a questo contenitore su questo schermo. «naturale» vuol dire nell'ordine in cui sono stati messi; un elenco di numeri dice quale pezzo va per primo, quale per secondo e cosi via, contando i pezzi come stanno nel contenitore.
- `ordineContenuto.tablet` — Come si leggono i pezzi dentro a questo contenitore su questo schermo. «naturale» vuol dire nell'ordine in cui sono stati messi; un elenco di numeri dice quale pezzo va per primo, quale per secondo e cosi via, contando i pezzi come stanno nel contenitore.
- `ordineContenuto.mobile` — Come si leggono i pezzi dentro a questo contenitore su questo schermo. «naturale» vuol dire nell'ordine in cui sono stati messi; un elenco di numeri dice quale pezzo va per primo, quale per secondo e cosi via, contando i pezzi come stanno nel contenitore.

### Spazio interno

**Lo trovi su**: Fisarmonica quattroemme, Pulsante quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Icona quattroemme, Immagine quattroemme, Elenco quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Fotografia dell’articolo quattroemme, Termini dell’articolo quattroemme, Schede quattroemme, Titolo preso dall’articolo, Scheda a due facce quattroemme, Riga della fisarmonica, Carta, Scheda.

**Quello che si imposta**

- Sopra
- Sotto

**Le risposte possibili**

- Non impostato
- Valore mio…

**Nel dettaglio**

- `padding.desktop` — I quattro lati di un riquadro. I lati non indicati non producono nessuna regola.
- `padding.desktop.top` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.desktop.right` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.desktop.bottom` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.desktop.left` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.tablet` — I quattro lati di un riquadro. I lati non indicati non producono nessuna regola.
- `padding.tablet.top` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.tablet.right` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.tablet.bottom` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.tablet.left` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.mobile` — I quattro lati di un riquadro. I lati non indicati non producono nessuna regola.
- `padding.mobile.top` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.mobile.right` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.mobile.bottom` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `padding.mobile.left` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.desktop` — I quattro lati di un riquadro. I lati non indicati non producono nessuna regola.
- `margin.desktop.top` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.desktop.right` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.desktop.bottom` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.desktop.left` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.tablet` — I quattro lati di un riquadro. I lati non indicati non producono nessuna regola.
- `margin.tablet.top` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.tablet.right` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.tablet.bottom` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.tablet.left` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.mobile` — I quattro lati di un riquadro. I lati non indicati non producono nessuna regola.
- `margin.mobile.top` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.mobile.right` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.mobile.bottom` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `margin.mobile.left` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.

### Dimensioni

**Lo trovi su**: Fisarmonica quattroemme, Pulsante quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Icona quattroemme, Immagine quattroemme, Elenco quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Fotografia dell’articolo quattroemme, Termini dell’articolo quattroemme, Schede quattroemme, Titolo preso dall’articolo, Scheda a due facce quattroemme, Riga della fisarmonica, Carta, Scheda.

**Quello che si imposta**

- Larghezza
- Larghezza massima
- Larghezza minima
- Altezza minima
- Per esempio 100%, 40rem. Meglio le percentuali dei pixel.
- Oltre questa misura il contenitore smette di allargarsi.
- Sotto questa misura smette di stringersi. Utile a una colonna che non deve diventare troppo stretta.
- Per esempio 60vh, cioe sei decimi dell altezza dello schermo.
- I px sono i punti dello schermo: una misura fissa, uguale dappertutto.
- Un em è la dimensione del testo di questo blocco, preso una volta.
- Un rem è la dimensione del testo della pagina, preso una volta.
- Un vw è un centesimo della larghezza della finestra.
- Un vh è un centesimo dell’altezza della finestra.
- Un ch è la larghezza di uno zero nel carattere in uso.

**Gli avvisi e il resto**

- La percentuale è una quota del contenitore: cresce e cala insieme a lui.
- Qualunque cosa il CSS accetti: calc(), var(), auto, min().

**Nel dettaglio**

- `width` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `width.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `width.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `width.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `maxWidth` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `maxWidth.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `maxWidth.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `maxWidth.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `minHeight` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `minHeight.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `minHeight.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `minHeight.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `minWidth` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `minWidth.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `minWidth.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `minWidth.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `aspectRatio` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `aspectRatio.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `aspectRatio.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `aspectRatio.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `objectFit` — Come l immagine riempie il riquadro quando ha un rapporto imposto. Vale solo sulle immagini e sui video.
- `objectPosition` — Quale parte dell immagine resta visibile quando viene ritagliata. Per esempio: center, top, 50% 20%.

### Testo

**Lo trovi su**: Fisarmonica quattroemme, Pulsante quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Termini dell’articolo quattroemme, Schede quattroemme, Titolo preso dall’articolo, Scheda a due facce quattroemme, Riga della fisarmonica, Carta, Scheda.

**Quello che si imposta**

- Dimensione
- Spessore
- Interlinea
- Allineamento
- Carattere
- Maiuscole e minuscole
- Spazio fra le lettere
- Sottolineatura
- Colore del testo
- Alone dietro al testo
- Tema
- Predefiniti
- Personalizzati
- Colore dell’ombra
- Sfumatura
- Spostamento verso destra
- Spostamento verso il basso
- Quanto si allarga

**Le spiegazioni che l'editor mostra**

- Un numero senza unita: 1.2 stretta, 1.6 comoda.
- Preso dai set del tema: cambiando stile al sito, cambia anche questo.
- Per esempio 0.08em. Il maiuscolo senza un po di spazio si legge male; sui titoli grandi un valore negativo come -0.02em li compatta.
- Serve soprattutto a togliere la sottolineatura dai collegamenti dentro il blocco.
- Vale su tutti gli schermi.
- Questa ombra è scritta a mano, oppure ce n’è più di una: resta com’è.
- Sono i colori della tavolozza del sito, gli stessi che trovi in Stili, Colori.
- Con zero esce una copia netta del testo; più è alto, più l’alone è morbido e largo.
- Lascialo a zero per un alone tutt’intorno. Un numero negativo sposta l’ombra a sinistra.
- Lascialo a zero per un alone tutt’intorno. Un numero negativo sposta l’ombra in alto.
- L’ombra cresce oltre al blocco su tutti i lati prima di sfumare.

**Le risposte possibili**

- Non impostato
- Leggero
- Normale
- Medio
- Semigrassetto
- Grassetto
- Molto grassetto
- Nero
- A sinistra
- Al centro
- A destra
- Quello del tema
- Come scritto
- TUTTO MAIUSCOLO
- tutto minuscolo
- Iniziali Maiuscole
- Nessuna
- Sottolineato
- Barrato
- Valore mio…

**Gli avvisi e il resto**

- Per il testo che sta sopra una fotografia: un alone del colore della pagina lo stacca dallo sfondo senza coprirlo.
- Vale su tutti gli schermi, e il testo dei blocchi dentro lo eredita.
- Ricomincia dai campi

**Nel dettaglio**

- `fontSize` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `fontSize.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `fontSize.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `fontSize.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `lineHeight` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `lineHeight.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `lineHeight.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `lineHeight.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `color` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.
- `fontFamily` — Il carattere, preso dai set dichiarati nel tema: var:preset|font-family|display. Serve a dare a una sezione un carattere diverso dal resto senza toccare il tema.
- `letterSpacing` — Spazio fra le lettere, per esempio 0.08em. Negativo stringe. Sui titoli grandi un valore negativo appena percettibile fa molto.
- `textTransform` — Maiuscole, minuscole o iniziali maiuscole. Da usare insieme a letterSpacing: il maiuscolo senza spaziatura si legge male.
- `textDecoration` — Sottolineatura o barratura. Serve soprattutto a togliere la sottolineatura dai collegamenti dentro un blocco.
- `textShadow` — Un alone dietro al testo, per esempio "0 0 12px #ffffff". Serve quando il testo sta sopra una fotografia: un alone del colore della pagina lo stacca dallo sfondo senza coprirlo, e funziona anche dove la fotografia cambia colore.

### Posizione nella pagina

**Lo trovi su**: Fisarmonica quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Elenco quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Fotografia dell’articolo quattroemme, Termini dell’articolo quattroemme, Schede quattroemme, Titolo preso dall’articolo, Scheda a due facce quattroemme, Riga della fisarmonica, Scheda.

**Quello che si imposta**

- Come sta nella pagina
- A che distanza dal bordo si ferma
- Sopra o sotto il resto

**Le spiegazioni che l'editor mostra**

- Zero lo incolla al bordo. Se il sito ha una barra fissa in cima, qui va la sua altezza.
- Chi sta davanti quando due cose si sovrappongono. Si alza solo se si vede passare qualcosa sopra.

**Le risposte possibili**

- In fila con gli altri
- In fila, e fa da riferimento a chi gli si sovrappone
- Sopra agli altri, fuori dalla fila
- Sempre nello stesso punto dello schermo
- Attaccato in cima mentre la pagina scorre
- Non impostato
- Valore mio…

**Gli avvisi e il resto**

- In fila con gli altri: il blocco occupa il suo spazio e spinge in basso quello che viene dopo. È così che sta tutto, se non si dice diversamente.
- Il riferimento non sposta niente: il blocco resta dov’è, ma un blocco sovrapposto che sta dentro di lui conta le distanze dai suoi bordi invece che dalla finestra. Si mette sul contenitore, non sul pezzo che si sovrappone.
- Sopra agli altri: il blocco esce dalla fila, smette di occupare spazio suo e passa sopra a quello che trova. È così che si fa sconfinare una figura su una fotografia.
- Attaccato in cima: il blocco scorre insieme alla pagina finché non arriva alla distanza che hai indicato dal bordo di sopra, e lì si ferma. È così che una barra o una colonna restano in vista mentre si legge.
- A vedersi non cambia niente, ed è giusto così: questo blocco è diventato il bordo da cui chi gli si sovrappone, qui dentro, conta le proprie distanze.
- Distanza dalla cima
- Distanza da destra
- Distanza dal basso
- Distanza da sinistra
- Riempi solo i lati che ti servono e lascia vuoti gli altri. Una distanza negativa (-80px) lo spinge fuori dal contenitore, ed e cosi che una figura si fa sconfinare su una fotografia.
- Un blocco fisso esce dal flusso: la pagina non gli tiene piu' il posto, e quello che viene dopo ci passa sotto. Dai alla prima fascia qui sotto un riempimento di sopra alto quanto questo blocco, e a questo uno sfondo pieno, se no il contenuto si legge attraverso.
- Se non si muove: quasi sempre e perche un contenitore piu esterno taglia quello che esce dai suoi bordi, oppure perche il contenitore che lo contiene e alto quanto lui e quindi non c e spazio in cui scorrere.
- Se finisce lontano da dove te lo aspetti: il contenitore che lo contiene deve essere su «Normale, e fa da riferimento a chi si sovrappone». Senza, le distanze si contano dalla finestra.

**Nel dettaglio**

- `top` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `top.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `top.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `top.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `right` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `right.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `right.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `right.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `bottom` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `bottom.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `bottom.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `bottom.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `left` — Un valore per schermo. Il desktop e la base; tablet e telefono lo sovrascrivono solo se indicati.
- `left.desktop` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `left.tablet` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `left.mobile` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.

### Allo scorrimento

**Lo trovi su**: Fisarmonica quattroemme, Pulsante quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Icona quattroemme, Immagine quattroemme, Schede quattroemme, Scheda a due facce quattroemme.

**Quello che si imposta**

- Resta in cima mentre la pagina scorre
- Come si rimpicciolisce
- Dopo quanto scorrimento compare
- Altezza quando e tutta ridotta
- Quanto resta delle immagini dentro (%)
- Si nasconde scendendo e torna salendo
- Distanza dalla cima
- Sfondo da ancorata
- Quanto sta sopra al resto
- Tema
- Predefiniti
- Personalizzati

**Le spiegazioni che l'editor mostra**

- Lo spazio che lascia resta occupato, cosi il contenuto sotto non salta mai.
- Lascialo vuoto e compare quando la pagina ha scorso quanto e alta la barra.
- Lascia tutto lo schermo alla lettura, e riporta il menu appena lo si cerca.
- Lascia spazio a una barra di amministrazione o a un avviso che sta sopra.
- Serve: senza sfondo il contenuto scorre sotto e si vede attraverso il menu.
- Se qualcosa le passa ancora davanti, alza questo numero.

**Le risposte possibili**

- Resta della sua misura
- Si riduce mentre scorri
- Scivola dentro gia piccola
- Non impostato
- Valore mio…

**Gli avvisi e il resto**

- Resta intera fino alla soglia, poi compare gia piccola scivolando dall alto.
- Un pixel di altezza per ogni pixel scorso, fino al minimo. Segue il dito, quindi non si nota mentre si legge.
- Con 30, un’immagine alta 100 pixel finisce a 30. Tutte le immagini dentro al blocco si rimpiccioliscono nella stessa proporzione, insieme al blocco.
- In una testata l’immagine dentro è il logo, ed è per quello che è nato. In qualunque altro blocco sono le immagini che ci stanno dentro.

**Nel dettaglio**

- `pin` — Resta in cima mentre la pagina scorre. E la sola proprieta responsive del gruppo: una testata ancorata su telefono mangia schermo, e spesso si spegne.
- `mode` — Come si comporta mentre resta in cima. `shrink`: si accorcia di un pixel per ogni pixel scorso, fino al minimo, e non si nota perche' segue il dito. `slide`: resta intera finche' non si supera la soglia, poi compare gia' ridotta scivolando dall'alto. Senza, resta ancorata alla sua altezza.
- `threshold` — Solo con `slide`: dopo quanto scorrimento la barra compare. Senza, compare quando la pagina ha scorso quanto e alta la barra.
- `minHeight` — Dove si ferma mentre si riduce.
- `contentMin` — Quanto resta del contenuto quando e tutta ridotta, da 0,1 a 1. A 0,3 un logo alto 100 arriva a 30.
- `top` — Distanza dalla cima quando e ancorata, per lasciare spazio a una barra di amministrazione o a un avviso.
- `zIndex` — Quanto sta sopra al resto. Senza, il contenuto le passa davanti.
- `background` — Lo sfondo da ancorata, che puo essere diverso da quello a riposo: `transparent` e un valore ammesso.
- `shadow` — L'ombra da ancorata, nella forma var:preset|shadow|media. Serve a staccarla dal contenuto che le scorre sotto.
- `hideDown` — Si nasconde quando si scende e torna quando si risale. Si puo usare anche senza la riduzione.

### Sfondo

**Lo trovi su**: Fisarmonica quattroemme, Pulsante quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Icona quattroemme, Immagine quattroemme, Elenco quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Fotografia dell’articolo quattroemme, Termini dell’articolo quattroemme, Schede quattroemme, Titolo preso dall’articolo, Scheda a due facce quattroemme, Riga della fisarmonica, Carta, Scheda.

**Quello che si imposta**

- Colore di sfondo
- Come riempie
- Dove si allinea
- Sfondo animato
- Primo colore
- Secondo colore
- Terzo colore
- Velocita
- Intensita
- Quando il blocco si alza
- Velo colorato sopra lo sfondo
- Quanto copre
- Tema
- Predefiniti
- Personalizzati

**Le spiegazioni che l'editor mostra**

- Disegnato dalla scheda grafica, non e una immagine: pesa pochi chilobyte e non cresce se il contenitore e grande.
- 100 e la velocita normale.
- Quanto il disegno si allontana dalla sfumatura ferma. Bassa resta discreto, alta diventa il protagonista.
- Serve a far risaltare il testo. Su uno sfondo animato e quasi sempre necessario: il disegno si muove, e con lui il contrasto.

**Le risposte possibili**

- Riempie tutto (puo ritagliare)
- Si vede tutta (puo lasciare spazi)
- Dimensione originale
- Al centro
- In alto
- In basso
- A sinistra
- A destra
- Il disegno si stira con lui
- Il disegno tiene la sua misura

**Gli avvisi e il resto**

- Cambia immagine di sfondo
- Scegli un immagine di sfondo
- Togli
- Il primo tiene il disegno incollato ai bordi: il blocco cresce e il disegno si stira con lui, quindi sembra che zoomi. È come è sempre stato.
- Il secondo dà al disegno una misura sua: il blocco cresce e se ne scopre di più, con la stessa grana. Due blocchi di altezza diversa si somigliano.
- Qui si vede la sfumatura ferma: il movimento si guarda sul sito. Chi ha chiesto al proprio computer di ridurre le animazioni vedra anche li lo sfondo fermo.

**Nel dettaglio**

- `color` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.
- `image.size` — cover, contain, auto, oppure una misura: `768px auto`, `110% auto`, `80%`.
- `overlay` — Velo colorato sopra l'immagine, per far risaltare il testo.
- `overlay.color` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.
- `animato` — Sfondo animato disegnato dalla scheda grafica. L'elenco dei tipi e la sola fonte e sta in shared/sfondi.json: una prova tiene allineato l'elenco qui sotto. I tre colori arrivano dalla tavolozza del tema, quindi cambiano da soli passando da una variante all'altra. Velocita e intensita sono percentuali: 100 e il valore normale.
- `animato.misura` — Che cosa fa il disegno quando il blocco cambia altezza. Con "riquadro" il disegno e incollato ai bordi e si stira: aprendo una riga di fisarmonica sembra che zoomi. Con "larghezza" il disegno tiene la propria misura e crescendo se ne scopre di piu. Vale solo per i disegni che in shared/sfondi.json dichiarano misura: true - le onde sono una sfumatura e si stirano per definizione.
- `animato.colore1` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.
- `animato.colore2` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.
- `animato.colore3` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.

### Filtri grafici

**Lo trovi su**: Fisarmonica quattroemme, Pulsante quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Icona quattroemme, Immagine quattroemme, Elenco quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Fotografia dell’articolo quattroemme, Termini dell’articolo quattroemme, Schede quattroemme, Titolo preso dall’articolo, Scheda a due facce quattroemme, Riga della fisarmonica, Carta, Scheda.

**Quello che si imposta**

- Cambiano al passaggio del mouse
- Bianco e nero
- Luminosita
- Contrasto
- Intensita dei colori
- Sfocatura

**Le spiegazioni che l'editor mostra**

- Per la foto in bianco e nero che torna a colori: metti Bianco e nero a 100 qui sopra, e a 0 qui sotto. Sul telefono non succede niente, perche non c e un mouse.

**Nel dettaglio**

- `grayscale` — Quanto bianco e nero, da 0 (colori veri) a 100 (tutto grigio).
- `brightness` — Luminosita in percentuale. 100 e l originale, meno scurisce, piu schiarisce.
- `contrast` — Contrasto in percentuale. 100 e l originale.
- `saturate` — Intensita dei colori in percentuale. 100 e l originale.
- `blur` — Sfocatura in pixel. 0 e nitido.

### Bordo e ombra

**Lo trovi su**: Fisarmonica quattroemme, Pulsante quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Icona quattroemme, Immagine quattroemme, Elenco quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Fotografia dell’articolo quattroemme, Termini dell’articolo quattroemme, Schede quattroemme, Titolo preso dall’articolo, Scheda a due facce quattroemme, Riga della fisarmonica, Carta, Scheda.

**Quello che si imposta**

- Tipo di bordo
- Colore del bordo
- Angoli diversi fra loro
- Angoli arrotondati
- Ombra
- Spessore in alto
- Spessore a destra
- Spessore in basso
- Spessore a sinistra
- Angolo in alto a sinistra
- Angolo in alto a destra
- Angolo in basso a destra
- Angolo in basso a sinistra
- Tema
- Predefiniti
- Personalizzati
- I px sono i punti dello schermo: una misura fissa, uguale dappertutto.
- Un em è la dimensione del testo di questo blocco, preso una volta.
- Un rem è la dimensione del testo della pagina, preso una volta.
- Un vw è un centesimo della larghezza della finestra.
- Un vh è un centesimo dell’altezza della finestra.
- Un ch è la larghezza di uno zero nel carattere in uso.
- L’ombra di questo blocco

**Le spiegazioni che l'editor mostra**

- Vuoto vuol dire nessun bordo su questo lato.
- Serve per le forme con due angoli arrotondati e due squadrati.
- Un valore per tutti e quattro. La percentuale fa un cerchio: 50%.

**Le risposte possibili**

- Non impostato
- Continuo
- Tratteggiato
- Puntinato
- Un’ombra solo per questo blocco

**Gli avvisi e il resto**

- Le ombre del tema tengono tutto il sito con un’aria sola, e seguono la variante di stile: cambiandola cambiano anche le pagine già fatte.
- «La mia ombra» è una in più del tema, fatta apposta per essere cambiata in un posto e vista cambiare dappertutto.
- Un’ombra solo per questo blocco è l’eccezione: vive qui e da nessun’altra parte.
- La percentuale è una quota del contenitore: cresce e cala insieme a lui.
- Qualunque cosa il CSS accetti: calc(), var(), auto, min().
- Nessuna
- Vive solo su questo blocco: cambiando la variante di stile del sito lei non cambia. Le ombre del tema sì.

**Nel dettaglio**

- `width` — I quattro lati di un riquadro. I lati non indicati non producono nessuna regola.
- `width.top` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `width.right` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `width.bottom` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `width.left` — Una misura CSS (16px, 2rem, 50%, clamp(...)) oppure un riferimento a un preset del tema nella forma var:preset|spacing|40.
- `color` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.
- `radius` — Un valore solo per tutti e quattro gli angoli, oppure un oggetto con i quattro angoli separati. Sui siti esistenti di Manuel la forma con due angoli arrotondati e due squadrati compare 132 volte: serve davvero.
- `shadow` — Ombra presa dai preset del tema, nella forma var:preset|shadow|media.

### Al passaggio del mouse

**Lo trovi su**: Pulsante quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Titolo quattroemme, Icona quattroemme, Immagine quattroemme, Elenco quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Fotografia dell’articolo quattroemme, Termini dell’articolo quattroemme, Titolo preso dall’articolo, Carta.

**Quello che si imposta**

- Scatta quando il mouse è sopra
- Colore di sfondo
- Colore del testo
- Colore del bordo
- Ombra
- Si solleva di
- Si ingrandisce di
- Gira di
- Si inclina nello spazio di
- Trasparenza
- Durata del passaggio (millesimi di secondo)
- Come si distribuisce il cambiamento nel tempo
- Fai da gruppo per i blocchi dentro
- Tema
- Predefiniti
- Personalizzati
- L’ombra di questo blocco

**Le spiegazioni che l'editor mostra**

- L’ultima è il modo per spegnere tutte le schede tranne quella puntata: il cambiamento vale per tutto il gruppo e si ferma sul blocco che sta sotto il mouse.
- Per esempio 4px. E l effetto della scheda che si stacca dalla pagina.
- Pochissimo funziona meglio di tanto: 1,03 si nota appena ed e giusto cosi.
- Gradi di rotazione. Due o tre si notano appena ed e quello che serve; oltre i cinque diventa un effetto, non un dettaglio.
- Gradi di inclinazione in profondita: la scheda si alza verso di te come una carta sollevata dal tavolo. Porta con se la prospettiva.
- La prima parte svelta e rallenta in fondo, e si legge piu rapida. Una curva uniforme si legge piu calma a parita di durata.
- I blocchi dentro possono così reagire al mouse che passa in un punto qualsiasi di questo, scegliendo il gruppo nel loro pannello del passaggio del mouse. Da solo non cambia niente di come si vede questo blocco.

**Le risposte possibili**

- Questo blocco
- Il gruppo che lo contiene
- Il gruppo, ma non questo blocco
- Svelta, poi rallenta
- Uniforme, lenta alle due estremita
- Sempre alla stessa velocita
- Va oltre e torna indietro
- Un’ombra solo per questo blocco

**Gli avvisi e il resto**

- Perché funzioni, un blocco che contiene questo deve essere dichiarato gruppo, con l’interruttore in fondo al suo pannello del passaggio del mouse.
- Invariata
- L’ombra che il blocco prende mentre il puntatore ci sta sopra. Insieme a un piccolo sollevamento è quello che fa sembrare che una scheda si stacchi dalla pagina.
- Un’ombra solo per questo blocco vive qui e da nessun’altra parte; quelle del tema seguono la variante di stile del sito.
- Nell editor non si vede: provalo sul sito. Sul telefono non succede niente, perche non c e un mouse.
- Nessuna
- Vive solo su questo blocco: cambiando la variante di stile del sito lei non cambia. Le ombre del tema sì.

**Nel dettaglio**

- `background` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.
- `color` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.
- `borderColor` — Un colore CSS (#0f766e, rgba(...)) oppure un riferimento a un preset nella forma var:preset|color|primary.
- `lift` — Di quanto si solleva, per esempio 4px. Il classico effetto della scheda che si stacca dalla pagina.
- `scale` — Di quanto si ingrandisce. 1.03 e un ingrandimento appena percettibile, che e quello che funziona.
- `rotate` — Di quanti gradi gira al passaggio del mouse. Due o tre bastano: una rotazione che si nota e una rotazione che da fastidio.
- `tilt` — Di quanti gradi si inclina nello spazio, come una carta che si alza verso chi guarda. Porta con se la prospettiva.
- `filters` — I filtri grafici da applicare al passaggio del mouse. L uso classico e la foto in bianco e nero che torna a colori: si mette grayscale 100 nei filtri normali e grayscale 0 qui.
- `filters.grayscale` — Quanto bianco e nero, da 0 (colori veri) a 100 (tutto grigio).
- `filters.brightness` — Luminosita in percentuale. 100 e l originale, meno scurisce, piu schiarisce.
- `filters.contrast` — Contrasto in percentuale. 100 e l originale.
- `filters.saturate` — Intensita dei colori in percentuale. 100 e l originale.
- `filters.blur` — Sfocatura in pixel. 0 e nitido.
- `duration` — Durata del passaggio, in millesimi di secondo.
- `easing` — La curva del tempo del passaggio del mouse: come si distribuisce il cambiamento dall inizio alla fine. Senza, e morbida (ease). Le voci offerte sono le stesse della comparsa, per non avere due vocabolari.
- `trigger` — Chi deve stare sotto il mouse perche l effetto scatti. Senza, questo blocco. Con gruppo, il blocco contenitore che si e dichiarato gruppo: e cosi che una scheda ingrandisce la sua fotografia mentre il mouse sta sulla scheda. Con altri, scatta sul gruppo ma si ferma quando il mouse arriva proprio qui: serve a spegnere i fratelli lasciando acceso quello puntato.
- `group` — Dichiara questo blocco un gruppo: i blocchi dentro possono reagire al mouse che passa su di lui, scegliendo gruppo o altri nel loro campo trigger. Da solo non cambia niente di come si vede il blocco.

### Visibilita

**Lo trovi su**: Fisarmonica quattroemme, Pulsante quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Icona quattroemme, Immagine quattroemme, Elenco quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Fotografia dell’articolo quattroemme, Termini dell’articolo quattroemme, Schede quattroemme, Titolo preso dall’articolo, Scheda a due facce quattroemme, Riga della fisarmonica, Carta, Scheda.

**Quello che si imposta**

- Nascondi su schermo grande
- Nascondi su tablet
- Nascondi su telefono

**Gli avvisi e il resto**

- Cosi il blocco non si vede su nessuno schermo. Se non ti serve piu, conviene cancellarlo.

### Animazione

**Lo trovi su**: Fisarmonica quattroemme, Pulsante quattroemme, Carosello in profondita quattroemme, Modulo di contatto quattroemme, Contenitore quattroemme, Contatore quattroemme, Campo personalizzato quattroemme, Mazzo quattroemme, Campo di un modulo quattroemme, Titolo quattroemme, Icona quattroemme, Immagine quattroemme, Elenco quattroemme, Data dell’articolo quattroemme, Riassunto dell’articolo quattroemme, Fotografia dell’articolo quattroemme, Termini dell’articolo quattroemme, Schede quattroemme, Titolo preso dall’articolo, Scheda a due facce quattroemme, Riga della fisarmonica, Carta, Scheda.

**Quello che si imposta**

- Come compare
- Durata (millesimi di secondo)
- Da quanto lontano arriva
- Come si distribuisce il movimento nel tempo
- Ritardo (millesimi di secondo)
- Una volta sola

**Le spiegazioni che l'editor mostra**

- Vuoto vuol dire 2rem. Una percentuale si conta sull altezza del blocco stesso, quindi 15% fa arrivare una scheda alta da piu lontano di una bassa, in proporzione.
- La prima parte svelta e rallenta in fondo, e si legge piu rapida. Una curva uniforme si legge piu calma a parita di durata.
- Su piu blocchi affiancati, ritardi crescenti li fanno comparire a cascata.
- Spento, l animazione si ripete ogni volta che il blocco rientra nello schermo.

**Le risposte possibili**

- Svelta, poi rallenta
- Uniforme, lenta alle due estremita
- Sempre alla stessa velocita
- Va oltre e torna indietro
- Non impostato
- Valore mio…

**Gli avvisi e il resto**

- Nell editor non si vede: provala sul sito. Chi ha chiesto al proprio computer di ridurre le animazioni non ne vedra nessuna.

**Nel dettaglio**

- `type` — L elenco vero sta in shared/animazioni.json, che lo leggono anche il PHP e l editor. Qui e' ricopiato perche' lo schema deve poter essere letto da solo, e una prova controlla che i due restino uguali.
- `distance` — Da quanto lontano arriva il blocco. Accetta qualunque misura CSS; una percentuale si conta sull altezza del blocco stesso, quindi 15% fa arrivare una scheda alta da piu lontano di una bassa, in proporzione. Senza, sono 2rem per le dissolvenze e gli scorrimenti e 30px per gli scoprimenti.
- `easing` — La curva del tempo: come si distribuisce il movimento dall inizio alla fine. Senza, parte svelta e rallenta in fondo, che e la curva delle interfacce. Una curva simmetrica come ease-in-out, o cubic-bezier(0.42, 0, 0.58, 1), si legge piu calma a parita di durata.
- `duration` — Durata in millesimi di secondo.
- `delay` — Ritardo prima di partire, in millesimi di secondo.
- `once` — Se vera, l'animazione avviene una volta sola e non si ripete tornando indietro.

## Come si fanno le cose

### Una scheda che si clicca tutta

Sui siti curati le piastrelle si cliccano **dove capita**: sulla fotografia,
sull'angolo vuoto, sul numerino. Non solo sulla scritta.

1. Si prende un **Contenitore quattroemme** e dentro ci si mette quello che
   serve: una fotografia, un titolo, una riga di testo.
2. Nel pannello **Collegamento** del contenitore si scrive l'**indirizzo**.
   Da quel momento tutta la scheda è cliccabile, e il tag del blocco diventa
   `a` — si vede cambiato anche nel selettore sotto «Avanzate».
3. Se l'indirizzo porta su un altro sito, conviene accendere **Apri in una
   scheda nuova**.

**Quello che non si può metterci dentro**: un'altra cosa su cui si clicca.
Un pulsante, una fisarmonica, un'immagine che a sua volta ha un indirizzo, o
un collegamento scritto dentro a un paragrafo. L'HTML vieta un collegamento
dentro a un collegamento, e il browser non protesta: spezza il blocco da solo
e la scheda si disfa. **L'editor avvisa** quando trova qualcosa del genere
dentro: quell'avviso va preso sul serio, non è un consiglio.

**Se serve proprio un pulsante dentro alla scheda**, allora la scheda non può
essere un collegamento: si mette l'indirizzo sul titolo o sulla fotografia, e
si rinuncia al bersaglio grande.

### Il mouse sulla scheda, e si muove quello che c'è dentro

L'effetto che si vede su quasi tutti i siti curati: si passa il mouse su una
piastrella — **in un punto qualsiasi** — e la fotografia dentro ingrandisce
un po', mentre la cornice resta ferma.

Servono **due impostazioni su due blocchi diversi**, ed è la cosa che
confonde di più.

1. Sul **contenitore** (la piastrella): pannello *Al passaggio del mouse*, in
   fondo, si accende **Fai da gruppo per i blocchi dentro**. Da solo non
   cambia niente di come si vede: serve a quelli dentro.
2. Sulla **fotografia** (o sul titolo, o su quello che deve muoversi): stesso
   pannello, in cima, **Scatta quando il mouse è sopra → Il gruppo che lo
   contiene**. Poi si imposta l'effetto: *Si ingrandisce di 1,05*, oppure
   un'ombra, oppure un colore.

Il contenitore **apre la porta**, i figli decidono **cosa fare**. Il numero
sta su ogni figlio, non sul contenitore: si possono avere due figli che
reagiscono in modo diverso, o con quantità diverse.

#### Quando NON serve il gruppo

Se si vuole che **tutto ingrandisca insieme**, cornice compresa, il gruppo
non serve: basta mettere *Si ingrandisce di* **sul contenitore**, e quello
che ha dentro cresce con lui. Un'impostazione sola invece di tre.

Il gruppo serve solo quando i figli devono muoversi **diversamente** dalla
cornice: la fotografia cresce e il riquadro resta fermo, oppure la fotografia
si muove e il titolo no.

#### Spegnere tutti tranne quello puntato

La terza scelta, **Il gruppo, ma non questo blocco**, serve a un effetto
preciso: con il mouse su un gruppo di collegamenti, tutti si spengono a metà
e resta acceso solo quello puntato. Si imposta *Trasparenza 0,7* con quella
scelta, sui blocchi che devono spegnersi.

#### Due avvertenze

- **Nell'editor non si vede**: il passaggio del mouse si guarda sul sito.
- **Sul telefono non succede niente**, perché non c'è nessun mouse da far
  passare sopra. Un effetto che nasconde un'informazione importante dietro al
  passaggio del mouse, sul telefono la nasconde e basta.

### Una fascia che mostra gli ultimi articoli

L'elenco va a prendere gli articoli del sito e ripete **una scheda sola** per
ognuno. Tu disegni la scheda una volta; lui la riempie con un articolo
diverso ogni giro.

1. Inserisci **Elenco quattroemme**. Dentro ci trovi già una scheda di
   partenza: un contenitore con fotografia, categoria e titolo.
2. Nel pannello **Quali articoli** scegli quanti, in che ordine, e — se
   serve — di quale categoria.
3. La scheda la componi come qualunque altra cosa: il contenitore ha i suoi
   pannelli, e dentro ci puoi mettere quello che vuoi, non solo i pezzi
   dell'articolo.
4. Per metterle in griglia, il pannello **Layout** **sull'elenco**:
   disposizione a griglia e **Quante colonne**. Le colonne si dicono
   sull'elenco e non sulla scheda: dentro a un elenco, fra la griglia e la
   tua scheda c'è una casella che scrive il blocco, e «Colonne occupate»
   messa sulla scheda parlerebbe a quella casella, cioè a nessuno.

Sotto alla scheda, nell'editor, una riga dice quante ne usciranno sul sito.

#### I pezzi dell'articolo

Sono sei, e si riconoscono perché cominciano tutti con lo stesso nome:
**Titolo**, **Fotografia**, **Termini**, **Campo personalizzato**, **Data**,
**Riassunto** dell'articolo.

Fuori da un elenco non disegnano niente — e nell'editor te lo dicono invece
di sparire e basta. L'eccezione è lo stampo dell'articolo singolo: lì
disegnano l'articolo che si sta leggendo, ed è esattamente quello che serve
per costruire la pagina di dettaglio.

#### Il collegamento: una regola che vale sempre

Un collegamento non può contenerne un altro. Quindi **o la scheda intera è
cliccabile, o lo sono i pezzi dentro — mai tutti e due.**

- **Scheda intera cliccabile**: indirizzo sul contenitore, e sul titolo e
  sulla fotografia spegni «Porta all'articolo».
- **Solo il titolo cliccabile**: niente indirizzo sul contenitore, e lasci
  acceso il collegamento del titolo.

La prima dà un bersaglio molto più grande, ed è quella che usano i siti
curati. L'editor ti avvisa se sbagli.

#### In uno stampo di archivio

Lì non scegli tu cosa pescare: lo dice l'indirizzo che il visitatore apre.
Accendi **«Prendilo dall'indirizzo che si apre»** e tutte le altre scelte
spariscono, perché non servono più.

#### Due cose da sapere

**Cinquanta al massimo.** Non è prudenza: un elenco senza limite, su un sito
con migliaia di articoli, li carica tutti e la pagina non si apre più, senza
che niente spieghi perché.

**Un elenco vuoto sparisce**, a meno che tu non scriva cosa dire quando non
c'è niente. È voluto: una fascia «ultime news» su un sito che non ha ancora
notizie non deve lasciare un riquadro vuoto. Su una pagina di archivio
invece il messaggio scrivilo, se no una pagina bianca sembra rotta.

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
