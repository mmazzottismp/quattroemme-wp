/**
 * La classe che l'editor scrive deve essere quella che il generatore cerca.
 *
 * IL DIFETTO DA CUI NASCE QUESTA PROVA (20/11/2026).
 *
 * Un blocco porta addosso `emme-b-<identificativo>` e il generatore scrive le
 * sue regole su `.emme-b-<identificativo>`. Due pezzi di codice diversi che
 * si devono incontrare su una stringa. Il generatore ripuliva
 * l'identificativo - via tutto quello che non e' lettera minuscola o cifra -
 * e l'editor lo scriveva grezzo.
 *
 * Non si e' visto per settimane perche' gli identificativi che l'editor
 * genera da solo sono sei caratteri fra lettere e cifre: ripuliti o no, sono
 * uguali. Si e' visto con le pagine composte da copione, dove gli
 * identificativi hanno un trattino (`at1-i`): l'editor scriveva
 * `emme-b-at1-i`, il generatore cercava `.emme-b-at1i`, e il blocco restava
 * senza stili **solo nell'editor**. Da li' «nell'editor si vede diverso dal
 * sito».
 *
 * Le 1.387 prove di allora non potevano vederlo: nessuna usava un
 * identificativo sporco, e nessuna confrontava la classe con il selettore.
 *
 * Si lancia da tests/prove.ps1 insieme alle altre.
 */

import { readdirSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

import { classeBlocco, ripulisciId } from '../src/lib/classe.js';
import { foglioBlocco, regoleBlocco } from '../src/lib/css.js';
import { foglioMazzo, posti } from '../src/lib/mazzo.js';

let passate = 0;
let fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param {string} nome     Descrizione della prova.
 * @param {*}      atteso   Valore atteso.
 * @param {*}      ottenuto Valore ottenuto.
 */
function prova( nome, atteso, ottenuto ) {
	const a = JSON.stringify( atteso );
	const b = JSON.stringify( ottenuto );

	if ( a === b ) {
		passate++;
		console.log( `  ok   ${ nome }` );
		return;
	}

	fallite++;
	console.log( `  NO   ${ nome }` );
	console.log( `       atteso:   ${ a }` );
	console.log( `       ottenuto: ${ b }` );
}

const QUI = dirname( fileURLToPath( import.meta.url ) );
const SORGENTI = join( QUI, '..', 'src' );

// Identificativi veri, presi dagli script che compongono i due siti: il
// trattino ci sta perche' serve a chi legge il copione.
const SPORCHI = [ 'at1-i', 'ft1ac7w', 'HD-DX', 'ev_lo', 'casa 1' ];

console.log( '\nLa classe dell editor e il selettore del generatore' );
console.log( '==================================================\n' );

prova( 'il trattino sparisce', 'emme-b-at1i', classeBlocco( 'at1-i' ) );
prova( 'le maiuscole scendono', 'emme-b-hddx', classeBlocco( 'HD-DX' ) );
prova( 'un identificativo vuoto non da nessuna classe', '', classeBlocco( '' ) );
prova( 'e nemmeno uno fatto di soli segni', '', classeBlocco( '--' ) );

// ---------------------------------------------------------------------------
console.log( '\nLa classe sta dentro al selettore, per ogni identificativo' );

const style = { spacing: { padding: { desktop: { top: '10px' } } } };
const fuori = [];

for ( const id of SPORCHI ) {
	const classe = classeBlocco( id );
	const regole = regoleBlocco( id, style );
	const selettori = Object.values( regole ).flatMap( ( uno ) => Object.keys( uno ) );

	if ( ! selettori.length || ! selettori.every( ( uno ) => uno.includes( `.${ classe }` ) ) ) {
		fuori.push( { id, classe, selettori } );
	}
}

prova( 'nessun identificativo resta scoperto', [], fuori );

// Il foglio vero e proprio, che e' quello che finisce nella pagina.
const foglio = foglioBlocco( 'at1-i', style, { tablet: 1024, mobile: 767 } );

prova( 'il foglio aggancia la classe ripulita', true, foglio.includes( '.emme-b-at1i' ) );
prova( 'e non quella grezza', false, foglio.includes( 'emme-b-at1-i' ) );

// Il mazzo si scrive il suo foglio per conto suo: stessa storia.
const foglioDelMazzo = foglioMazzo( 'at1-i', posti( 3, { disposizione: 'cerchio' } ) );

prova( 'anche il mazzo aggancia la classe ripulita', true, foglioDelMazzo.includes( '.emme-b-at1i ' ) );
prova( 'e nemmeno lui quella grezza', false, foglioDelMazzo.includes( 'emme-b-at1-i' ) );

// ---------------------------------------------------------------------------
/*
 * LA SORVEGLIANZA, che e' la parte che difende davvero.
 *
 * Le prove qui sopra passano anche se domani un blocco nuovo si scrive la
 * classe a mano: userebbe la sua stringa e nessuno la guarderebbe. Quindi si
 * controlla il contrario - che **nessuno** la costruisca fuori da
 * `lib/classe.js` - leggendo i sorgenti.
 */
console.log( '\nNessuno si scrive la classe per conto suo' );

/**
 * Tutti i file JavaScript sotto una cartella.
 *
 * @param {string} cartella Da dove partire.
 * @return {Array<string>} I percorsi trovati.
 */
function tuttiIFile( cartella ) {
	const trovati = [];

	for ( const voce of readdirSync( cartella, { withFileTypes: true } ) ) {
		const percorso = join( cartella, voce.name );

		if ( voce.isDirectory() ) {
			trovati.push( ...tuttiIFile( percorso ) );
			continue;
		}

		if ( voce.name.endsWith( '.js' ) ) {
			trovati.push( percorso );
		}
	}

	return trovati;
}

const AMMESSI = [ join( 'lib', 'classe.js' ) ];
const aMano = [];

for ( const percorso of tuttiIFile( SORGENTI ) ) {
	if ( AMMESSI.some( ( fine ) => percorso.endsWith( fine ) ) ) {
		continue;
	}

	const righe = readFileSync( percorso, 'utf8' ).split( '\n' );

	righe.forEach( ( riga, numero ) => {
		// Solo il codice: nei commenti la classe si nomina per spiegarla.
		const pulita = riga.trim();

		if ( pulita.startsWith( '*' ) || pulita.startsWith( '//' ) ) {
			return;
		}

		if ( /emme-b-\$\{/.test( riga ) || /['"`]emme-b-['"`]/.test( riga ) ) {
			aMano.push( `${ percorso.replace( SORGENTI, 'src' ) }:${ numero + 1 }` );
		}
	} );
}

prova( 'la classe si costruisce in un posto solo', [], aMano );

// E la ripulitura deve restare quella del gemello PHP, che e'
// preg_replace( '/[^a-z0-9]/', '', strtolower( $emme_id ) ).
const builder = readFileSync( join( QUI, '..', 'inc', 'Css', 'Builder.php' ), 'utf8' );

prova(
	'il gemello PHP ripulisce allo stesso modo',
	true,
	builder.includes( "preg_replace( '/[^a-z0-9]/', '', strtolower( $emme_id ) )" )
);

prova( 'e la nostra fa quello che dice', 'at1i', ripulisciId( 'At1-I' ) );

// ---------------------------------------------------------------------------
console.log( '\n=================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }\n` );

process.exit( fallite > 0 ? 1 : 0 );
