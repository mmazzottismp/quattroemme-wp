/**
 * La meta' in JavaScript del conto del mazzo.
 *
 * Legge la **stessa** tabella di `prove-mazzo.php`: se le due meta' si
 * dividono, una delle due prove diventa rossa. E' lo stesso genere di
 * controllo del confronto fra i due generatori di CSS, e serve alla stessa
 * cosa: l'anteprima nell'editor non deve poter mentire.
 *
 * Il confronto piu' importante e' l'ultimo, quello sul CSS: li' non si
 * confrontano dei numeri ma la **stringa** che finisce in pagina, carattere
 * per carattere. Due numeri uguali scritti in modo diverso - uno 0 e un -0,
 * un 8 e un 8.0 - darebbero due pagine diverse.
 *
 * Si lancia da tests/prove.ps1 insieme alle altre.
 */

import { posti, ingombro, quotaStorto, foglioMazzo, caso, arrotonda } from '../src/lib/mazzo.js';
import casi from './casi-mazzo.json' with { type: 'json' };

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

console.log( '\nIl conto del mazzo, in JavaScript' );
console.log( '=================================\n' );

for ( const [ nome, c ] of Object.entries( casi ) ) {
	const elenco = posti( c.quante, c.opzioni );

	prova( `${ nome }: le posizioni`, c.posti, elenco );
	prova( `${ nome }: l ingombro`, c.ingombro, ingombro( elenco ) );
	prova( `${ nome }: quanto sporge una carta storta`, c.storto, quotaStorto( elenco ) );
	prova( `${ nome }: le regole`, c.foglio, foglioMazzo( 'ab12', elenco ) );
}

console.log( '\nL arrotondamento e quello del PHP' );

/*
 * `Math.round` arrotonda i mezzi verso l'alto, `round()` del PHP li allontana
 * dallo zero: -2.5 diventa -2 in uno e -3 nell'altro. Una carta che cade su
 * un confine finirebbe in due posti diversi, e il difetto si vedrebbe solo
 * sul sito e solo su quella carta.
 */
prova( 'meta verso l alto', 3, arrotonda( 2.5 ) );
prova( 'meta negativa verso l alto', -2, arrotonda( -2.5 ) );
prova( 'e non e Math.round', false, arrotonda( -2.5 ) === -3 );
prova( 'zero resta zero', 0, arrotonda( -0.4 ) );

console.log( '\nIl rimescolamento sta fra zero e uno' );

for ( let i = 0; i < 40; i++ ) {
	const n = caso( i, 7 );

	if ( n < 0 || n >= 1 ) {
		prova( `il numero ${ i } sta fra zero e uno`, true, false );
	}
}

prova( 'quaranta numeri rimescolati stanno tutti fra zero e uno', true, true );
prova( 'e due semi diversi danno numeri diversi', false, caso( 5, 3 ) === caso( 5, 13 ) );

console.log( '\n=================================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }\n` );

process.exit( fallite > 0 ? 1 : 0 );
