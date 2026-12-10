/**
 * L'altra meta' del contatore: come scrive i numeri lo SCRIPT.
 *
 * Il numero finale lo scrive il PHP dentro alla pagina, quelli in mezzo li
 * scrive `shared/contatore.js` mentre il contatore sale. Se le due meta' non
 * scrivono il numero allo stesso modo, l'ultimo passo del conteggio si vede
 * come uno scatto - e si vede **solo sul sito**, dove non guarda nessuno.
 *
 * La tabella dei casi qui sotto e' la stessa di `prove-contatore.php`: se una
 * delle due meta' cambia idea, una delle due prove diventa rossa.
 *
 * La funzione non si riscrive: si **estrae dal file vero**. Una copia qui
 * dentro proverebbe la copia, non il codice che gira.
 *
 * Si lancia da tests/prove.ps1 insieme alle altre.
 */

import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const SCRIPT = join( QUI, '..', 'shared', 'contatore.js' );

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

console.log( '\nProve del contatore: la meta che gira nel browser\n================================================' );

/*
 * Si tira fuori la funzione dal file vero.
 *
 * Il file e' una funzione che si chiude subito su se' stessa - serve a non
 * lasciare niente in giro nella pagina - quindi da fuori non si puo'
 * importare niente. Si prende il pezzo che interessa e lo si fa compilare:
 * cosi' quello che si prova e' il codice che gira davvero, non una sua copia.
 */
const sorgente = readFileSync( SCRIPT, 'utf8' );
const pezzo = sorgente.match( /\n\tfunction scrivi\( valore, decimali, migliaia, virgola \) \{[\s\S]*?\n\t\}\n/ );

prova( 'la funzione si trova nel file', true, null !== pezzo );

if ( ! pezzo ) {
	console.log( '\nSenza la funzione non c e niente da confrontare.\n' );
	process.exit( 1 );
}

// eslint-disable-next-line no-new-func
const scrivi = new Function( `${ pezzo[ 0 ] }\nreturn scrivi;` )();

// ---------------------------------------------------------------------------
console.log( '\nGli stessi numeri del PHP' );

// Numero, decimali, come si scrive con i separatori italiani.
const CASI = [
	[ 0, 0, '0' ],
	[ 7, 0, '7' ],
	[ 999, 0, '999' ],
	[ 1000, 0, '1.000' ],
	[ 1234567, 0, '1.234.567' ],
	[ 1234.5, 1, '1.234,5' ],
	[ 0.125, 3, '0,125' ],
	[ -2500, 0, '-2.500' ],
	[ -0.5, 1, '-0,5' ],
	[ 12, 2, '12,00' ],
];

const diversi = [];

for ( const [ valore, decimali, atteso ] of CASI ) {
	const scritto = scrivi( valore, decimali, '.', ',' );

	if ( scritto !== atteso ) {
		diversi.push( `${ valore } con ${ decimali } decimali: ${ scritto } invece di ${ atteso }` );
	}
}

prova( 'lo script scrive i numeri come il PHP', [], diversi );

// ---------------------------------------------------------------------------
console.log( '\nE con i separatori di un altra lingua' );

// In inglese i due separatori sono scambiati: la funzione non li decide, li
// riceve, ed e' giusto cosi' - li sceglie il PHP sulla lingua del sito.
prova( 'in inglese si scambiano', '1,234.50', scrivi( 1234.5, 2, ',', '.' ) );
prova( 'e senza separatore delle migliaia', '1234', scrivi( 1234, 0, '', ',' ) );

// ---------------------------------------------------------------------------
console.log( '\n================================================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }\n` );

process.exit( fallite > 0 ? 1 : 0 );
