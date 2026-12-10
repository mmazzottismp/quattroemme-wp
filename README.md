# quattroemme — tema e blocchi per WordPress

Un tema a blocchi e un plugin di blocchi per WordPress, scritti da zero.
Gratuiti, senza funzioni a pagamento e senza niente che chiami un server che
non sia il tuo.

| | |
|---|---|
| **quattroemme Theme** | `emme-theme/` — il tema a blocchi |
| **quattroemme Blocks** | `emme-blocks/` — 23 blocchi, i pannelli di aspetto, i campi personalizzati, i tipi di contenuto |
| Licenza | GPL-2.0-or-later ([LICENSE](LICENSE)) |
| WordPress | 6.6 o successivo |
| PHP | 8.1 o successivo |

Questo repository contiene **i sorgenti**. I pacchetti pronti da installare si
scaricano da <https://mmazzottismp.github.io/quattroemme-updates/>, e i siti
che hanno il tema o il plugin installati si aggiornano da soli da lì.

## Cosa c'è dentro

```
emme-theme/        il tema: theme.json, modelli, parti, varianti di stile, caratteri
emme-blocks/
  src/blocks/      i 23 blocchi, uno per cartella
  src/controls/    i comandi che compaiono nei pannelli dell'editor
  shared/          quello che il sito manda al browser: fogli di stile e script
  inc/             il PHP che gira sul sito
  patterns/        17 composizioni pronte
  tests/           le prove automatiche
  strumenti/       quello che genera manuale, traduzioni e versioni
```

## Come si compila

Serve Node. Dentro a `emme-blocks/`:

```
npm install
npm run build
```

La compilazione riscrive `build/`, che è la cartella che WordPress legge
davvero. Lancia anche `strumenti/versioni.mjs`, che allinea il numero di
versione dentro a ogni `block.json`: non si toccano a mano, perché WordPress
usa quel numero come marcatore della cache del foglio di stile di ogni blocco.

## Come si provano

```
powershell -ExecutionPolicy Bypass -File emme-blocks\tests\prove.ps1
```

Oltre 1.700 controlli, fra cui un confronto carattere per carattere fra il
generatore di CSS scritto in PHP e il suo gemello in JavaScript — è il modo in
cui si dimostra che l'anteprima nell'editor non mente.

Tre uscite: **0** tutto fatto e tutto passato, **1** qualcosa è fallito, **2**
niente è fallito ma qualcosa non si è potuto provare. Il 2 esiste perché un
controllo che non gira conta zero fallite, cioè sembra verde.

## Due cose da sapere prima di metterci le mani

**Tutti i blocchi sono dinamici.** Nessuno salva il proprio HTML nel contenuto
del post: lì finisce solo il commento con gli attributi, e il markup lo compone
`render.php` quando la pagina viene servita. Vuol dire che cambiare il markup
di un blocco non rompe le pagine già scritte, e che le *deprecations* non
servono.

**I nomi sono un contratto.** I nomi dei blocchi e dei loro attributi sono
scritti dentro al database dei siti già consegnati. Cambiarne uno non rompe il
codice — le prove restano verdi — rompe le pagine, e lo si scopre settimane
dopo. Quello che è congelato sta in `emme-blocks/tests/contratto.json`, e una
prova diventa rossa se qualcosa sparisce o cambia nome.

## Segnalare un problema

Un difetto normale: apri una segnalazione qui.

Un problema di **sicurezza**: non qui, si legge [SECURITY.md](SECURITY.md).

## Dove sta il resto

Il repository di lavoro, con il diario del progetto e i siti costruiti con
questo stack, è privato. Qui c'è il prodotto, che è la parte che la licenza
chiede di dare a chi lo riceve — e la ragione per cui esiste questo
repository: se un giorno smetto, chiunque può prendere questo codice e
continuare.
