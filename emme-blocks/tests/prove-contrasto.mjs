/**
 * Confronto fra i due calcoli del contrasto.
 *
 * inc/Contrasto.php e src/lib/contrasto.js fanno lo stesso conto, e devono
 * dare lo stesso numero: l'avviso nell'editor e la prova sulle varianti
 * parlerebbero altrimenti di due contrasti diversi, e quello sbagliato
 * sarebbe impossibile da indovinare.
 *
 * La prova in PHP controlla che le costanti ci siano tutte; questa esegue
 * davvero i due calcoli e confronta i risultati. Si lancia da prove.ps1, che
 * le passa il file con i numeri prodotti dal PHP.
 */

import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

import { rapporto } from '../src/lib/contrasto.js';
import { verdettoContrasto } from '../src/lib/contrasto-blocco.js';
import { risolviColore } from '../src/lib/preset.js';

const qui = dirname( fileURLToPath( import.meta.url ) );

const daPhp = JSON.parse( readFileSync( process.argv[ 2 ], 'utf8' ) );
const coppie = JSON.parse(
	readFileSync( join( qui, '..', 'shared', 'coppie-colore.json' ), 'utf8' )
);

let passate = 0;
let fallite = 0;

console.log( '\nConfronto fra i due calcoli del contrasto' );
console.log( '=========================================\n' );

for ( const [ chiave, attesoPhp ] of Object.entries( daPhp ) ) {
	const [ uno, altro ] = chiave.split( '|' );
	const ottenuto = rapporto( uno, altro );

	// I due linguaggi arrotondano l'ultima cifra in modo diverso: si
	// confrontano a dieci decimali, che e' mille volte piu' preciso di
	// qualunque soglia.
	const uguali =
		( null === attesoPhp && null === ottenuto ) ||
		( null !== attesoPhp &&
			null !== ottenuto &&
			Math.abs( attesoPhp - ottenuto ) < 1e-10 );

	if ( uguali ) {
		passate++;
		console.log( `  ok   ${ uno } / ${ altro }` );
	} else {
		fallite++;
		console.log( `  NO   ${ uno } / ${ altro }` );
		console.log( `       PHP:        ${ attesoPhp }` );
		console.log( `       JavaScript: ${ ottenuto }` );
	}
}

// Le soglie si leggono dallo stesso file da tutte e due le parti: se qui non
// ci fossero, l'avviso nell'editor userebbe un numero inventato.
const soglieOk =
	coppie.soglie?.aa === 4.5 && typeof coppie.testo_predefinito === 'string';

if ( soglieOk ) {
	passate++;
	console.log( '  ok   le soglie e il testo predefinito si leggono dal file condiviso' );
} else {
	fallite++;
	console.log( '  NO   le soglie e il testo predefinito si leggono dal file condiviso' );
}

/**
 * Registra l'esito di una prova.
 *
 * @param {string}  nome   Descrizione.
 * @param {boolean} giusto Se e' andata bene.
 * @param {*}       [dato] Cosa si e' ottenuto, da mostrare quando fallisce.
 */
function prova( nome, giusto, dato ) {
	if ( giusto ) {
		passate++;
		console.log( `  ok   ${ nome }` );
	} else {
		fallite++;
		console.log( `  NO   ${ nome }` );
		console.log( `       ottenuto: ${ JSON.stringify( dato ) }` );
	}
}

/*
 * L'avviso nell'editor non si puo' collaudare da riga di comando — l'editor
 * dei blocchi vive nel browser — ma la DECISIONE si', perche' sta in una
 * funzione sua. Qui si prova con la palette vera del tema.
 */
console.log( '\nQuando l avviso deve comparire' );

const tema = JSON.parse(
	readFileSync( join( qui, '..', '..', 'emme-theme', 'theme.json' ), 'utf8' )
);
const palette = tema.settings.color.palette;
const preset = ( slug ) => `var:preset|color|${ slug }`;

// La palette si legge: senza questo le prove che seguono sarebbero tutte
// verdi per il motivo sbagliato (nessun colore risolto, nessun avviso).
prova(
	'la palette del tema si risolve',
	risolviColore( preset( 'base' ), palette ) === '#fbfbf9',
	risolviColore( preset( 'base' ), palette )
);

prova(
	'senza sfondo non dice niente',
	null === verdettoContrasto( { typography: { color: preset( 'base-2' ) } }, palette )
);

prova(
	'testo del tema su sfondo del tema: nessun avviso',
	null === verdettoContrasto( { background: { color: preset( 'base-2' ) } }, palette )
);

/*
 * Questo caso l'avevo scritto aspettandomi che tacesse, e invece avvisa: e'
 * la prima cosa vera che l'avviso ha trovato, il 09/11/2026.
 *
 * Il colore d'accento del tema e' pensato per portare testo CHIARO: bianco su
 * accento fa 4,91 e va bene. Ma chi mette "accento" come sfondo di una fascia
 * e non tocca il testo si tiene quello predefinito, che e' scuro, e scuro su
 * bronzo fa 2,81 — illeggibile. Nessuna prova sulla palette poteva vederlo,
 * perche' la coppia sbagliata non e' una di quelle che il tema dichiara: la
 * costruisce l'utente con due clic.
 */
const accentoConTestoDelTema = verdettoContrasto(
	{ background: { color: preset( 'accent' ) } },
	palette
);

prova(
	'accento come sfondo senza toccare il testo: avvisa',
	null !== accentoConTestoDelTema && accentoConTestoDelTema.misura < 3,
	accentoConTestoDelTema
);

// Il caso vero: lo sfondo diventa chiaro quanto il testo. E' quello che
// succede scegliendo "sfondo alternativo" e poi "testo secondario".
const chiaroSuChiaro = verdettoContrasto(
	{
		background: { color: preset( 'base-2' ) },
		typography: { color: '#d8d2c8' },
	},
	palette
);

prova( 'chiaro su chiaro: avvisa', null !== chiaroSuChiaro, chiaroSuChiaro );
prova(
	'e dice un numero sotto la soglia',
	null !== chiaroSuChiaro && chiaroSuChiaro.misura < coppie.soglie.aa,
	chiaroSuChiaro
);

// Fra 3 e 4,5 il testo grande e' ammesso: l'avviso deve cambiare tono invece
// di dire semplicemente "no".
const soloTitoli = verdettoContrasto(
	{
		background: { color: preset( 'base' ) },
		typography: { color: '#8a8a8a' },
	},
	palette
);

prova(
	'fra 3 e 4,5 lo segnala come buono solo per i titoli',
	null !== soloTitoli && true === soloTitoli.grande,
	soloTitoli
);

// Quando il testo non e' stato scelto, l'avviso deve dirlo: altrimenti chi
// legge non capisce con cosa e' stato confrontato.
const senzaTesto = verdettoContrasto(
	{ background: { color: '#3a3a3a' } },
	palette
);

prova(
	'sfondo scuro senza testo scelto: avvisa e lo dichiara',
	null !== senzaTesto && true === senzaTesto.testoDalTema,
	senzaTesto
);

console.log( '\nQuello su cui non si puo calcolare non avvisa' );

for ( const valore of [
	'linear-gradient(red, blue)',
	'rgba(0,0,0,.5)',
	'var(--wp--preset--color--base)',
	'var:preset|color|non-esiste',
] ) {
	prova(
		valore,
		null ===
			verdettoContrasto(
				{ background: { color: valore }, typography: { color: '#eee' } },
				palette
			)
	);
}

/*
 * LO SFONDO DEL CONTENITORE SOPRA.
 *
 * Il buco chiuso il 22/11/2026: un titolo bianco dentro a un contenitore
 * bianco non lo segnalava nessuno. Il contenitore controlla la SUA coppia -
 * il suo sfondo contro il testo del tema - e quella e' giusta; il bianco
 * scelto sul figlio non l'aveva mai visto nessuno.
 */
console.log( '\nQuando lo sfondo e del contenitore sopra' );

const biancoSuBianco = verdettoContrasto(
	{ typography: { color: preset( 'base' ) } },
	palette,
	preset( 'base' )
);

prova(
	'testo bianco su contenitore bianco: adesso avvisa',
	null !== biancoSuBianco && biancoSuBianco.misura < coppie.soglie.aa,
	biancoSuBianco
);

prova(
	'e dichiara che lo sfondo non e suo',
	null !== biancoSuBianco && true === biancoSuBianco.sfondoDalGenitore,
	biancoSuBianco
);

/*
 * E NON SI RIPETE SU OGNI FIGLIO.
 *
 * Un blocco che non sceglie ne' lo sfondo ne' il testo ha esattamente la
 * coppia che il contenitore controlla gia'. Avvisare anche li' vorrebbe dire
 * dire sei volte la stessa cosa dentro a una fascia con sei schede, e un
 * avviso che grida al lupo si smette di leggere.
 */
prova(
	'un figlio che non sceglie niente non ripete l avviso',
	null === verdettoContrasto( {}, palette, '#3a3a3a' ),
	verdettoContrasto( {}, palette, '#3a3a3a' )
);

// Lo sfondo proprio batte quello di sopra: e' quello che si vede davvero.
const proprioVinceSopra = verdettoContrasto(
	{
		background: { color: '#111111' },
		typography: { color: '#ffffff' },
	},
	palette,
	preset( 'base' )
);

prova(
	'lo sfondo del blocco vince su quello del contenitore',
	null === proprioVinceSopra,
	proprioVinceSopra
);

// Senza nessuno sfondo, ne' suo ne' sopra, si tace come prima: non si sa
// cosa ci sia dietro e un numero inventato sarebbe peggio del silenzio.
prova(
	'senza sfondo da nessuna parte si tace',
	null === verdettoContrasto( { typography: { color: '#ffffff' } }, palette, null )
);

// E quello su cui non si puo' calcolare non avvisa nemmeno se arriva da sopra.
prova(
	'un gradiente del contenitore non fa avvisare',
	null ===
		verdettoContrasto(
			{ typography: { color: '#eeeeee' } },
			palette,
			'linear-gradient(red, blue)'
		)
);

console.log( '\n=========================================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }\n` );

process.exit( fallite > 0 ? 1 : 0 );
