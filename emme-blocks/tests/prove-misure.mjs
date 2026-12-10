/**
 * Le prove del comando «numero piu' unita'».
 *
 * Sono in JavaScript e non in PHP perche' questo pezzo vive solo
 * nell'editor: e' il punto in cui una misura si spezza in due caselle e si
 * rimette insieme, e se si spezza male il valore che finisce nella pagina e'
 * sbagliato senza che nessuno lo veda.
 *
 * Il caso che conta di piu' e' quello che NON si deve spezzare:
 * `calc(100% - 2rem)`, `var(--x)`, `auto`. Provare a dividerli in numero e
 * unita' li romperebbe, e li romperebbe **al salvataggio**, cioe' nel momento
 * in cui chi compone non sta guardando il valore ma il risultato.
 *
 * Si lancia da tests/prove.ps1 insieme alle altre.
 */

import { spezza, unisci, UNITA } from '../src/lib/misure.js';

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

console.log( '\nProve delle misure con unita\n============================' );

// ---------------------------------------------------------------------------
console.log( '\nSpezzare una misura' );

prova( 'numero e unita', { numero: '500', unita: 'px', libero: false }, spezza( '500px', UNITA.altezza ) );
prova( 'con i decimali', { numero: '1.5', unita: 'rem', libero: false }, spezza( '1.5rem', UNITA.spazio ) );
prova( 'la percentuale', { numero: '50', unita: '%', libero: false }, spezza( '50%', UNITA.larghezza ) );
prova( 'un numero negativo', { numero: '-12', unita: 'px', libero: false }, spezza( '-12px', UNITA.spazio ) );
prova( 'con gli spazi attorno', { numero: '24', unita: 'px', libero: false }, spezza( '  24px  ', UNITA.spazio ) );

// Il caso che ha fatto nascere tutto: un numero senza unita'. Si mostra con
// l'unita' proposta, cosi' uscendo dal campo diventa una misura vera.
prova( 'un numero nudo prende l unita proposta', { numero: '500', unita: 'px', libero: false }, spezza( '500', UNITA.altezza ) );
prova( 'e la proposta e la prima dell elenco', { numero: '500', unita: '%', libero: false }, spezza( '500', UNITA.larghezza ) );

prova( 'vuoto', { numero: '', unita: 'px', libero: false }, spezza( '', UNITA.altezza ) );
prova( 'niente', { numero: '', unita: '%', libero: false }, spezza( undefined, UNITA.larghezza ) );

// ---------------------------------------------------------------------------
console.log( '\nQuello che non si deve spezzare' );

prova( 'calc()', { numero: 'calc(100% - 2rem)', unita: '__espressione', libero: true }, spezza( 'calc(100% - 2rem)', UNITA.larghezza ) );
prova( 'una variabile', { numero: 'var(--emme-x)', unita: '__espressione', libero: true }, spezza( 'var(--emme-x)', UNITA.spazio ) );
prova( 'auto', { numero: 'auto', unita: '__espressione', libero: true }, spezza( 'auto', UNITA.larghezza ) );
prova( 'min()', { numero: 'min(50rem, 90vw)', unita: '__espressione', libero: true }, spezza( 'min(50rem, 90vw)', UNITA.larghezza ) );

// Un'unita' vera ma non ammessa in quel campo non si butta via in silenzio:
// si mostra com'e', cosi' chi l'aveva scritta la ritrova.
prova(
	'un unita non ammessa resta visibile',
	{ numero: '2em', unita: '__espressione', libero: true },
	spezza( '2em', UNITA.spessore )
);

// ---------------------------------------------------------------------------
console.log( '\nRimettere insieme' );

prova( 'numero e unita', '500px', unisci( '500', 'px' ) );
prova( 'la percentuale', '50%', unisci( '50', '%' ) );
prova( 'vuoto resta vuoto', '', unisci( '', 'px' ) );
prova( 'solo spazi', '', unisci( '   ', 'px' ) );

// Lo zero e' l'eccezione vera: «0» e' valido ovunque in CSS e «0px» e' rumore.
prova( 'lo zero resta nudo', '0', unisci( '0', 'px' ) );

// ---------------------------------------------------------------------------
console.log( '\nAndata e ritorno' );

const giro = [ '500px', '50%', '1.5rem', '0', 'calc(100% - 2rem)', 'auto', '-12px' ];
const rotti = [];

for ( const partenza of giro ) {
	const pezzi = spezza( partenza, UNITA.larghezza );
	const tornato = pezzi.libero ? pezzi.numero : unisci( pezzi.numero, pezzi.unita );

	if ( tornato !== partenza ) {
		rotti.push( `${ partenza } -> ${ tornato }` );
	}
}

prova( 'una misura spezzata e rimessa insieme non cambia', [], rotti );

// ---------------------------------------------------------------------------
console.log( '\nGli elenchi di unita' );

prova( 'uno spessore vuole solo i pixel', [ 'px' ], UNITA.spessore );
prova( 'un raggio accetta anche la percentuale', true, UNITA.raggio.includes( '%' ) );
prova( 'una larghezza propone la percentuale per prima', '%', UNITA.larghezza[ 0 ] );
prova( 'un testo non propone i pixel per primi', true, 'px' !== UNITA.testo[ 0 ] );

// ---------------------------------------------------------------------------
console.log( '\n============================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }\n` );

process.exit( fallite > 0 ? 1 : 0 );
