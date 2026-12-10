/**
 * Prove sullo strumento che toglie i commenti dai file serviti al browser.
 *
 * PERCHE' ESISTE QUESTO FILE
 *
 * Togliere i commenti con un'espressione regolare rompe i file: le due barre
 * dentro a una stringa non sono un commento, e un'espressione regolare non lo
 * sa. Lo strumento usa un parser vero proprio per questo, e queste prove sono
 * il modo di dimostrarlo invece di affermarlo.
 *
 * La prova che conta di piu' e' l'ultima: il codice spogliato deve fare
 * ancora quello che faceva. Un file che si rilegge senza errori ma che ha
 * perso un pezzo passerebbe tutti gli altri controlli.
 */

import { spoglia, togliCommenti } from '../strumenti/spoglia-commenti.mjs';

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
	const uguali = JSON.stringify( atteso ) === JSON.stringify( ottenuto );

	if ( uguali ) {
		passate += 1;
		console.log( `  ok   ${ nome }` );

		return;
	}

	fallite += 1;
	console.log( `  NO   ${ nome }` );
	console.log( `       atteso:   ${ JSON.stringify( atteso ) }` );
	console.log( `       ottenuto: ${ JSON.stringify( ottenuto ) }` );
}

console.log( '\nLo strumento che toglie i commenti\n==================================\n' );

console.log( 'Toglie quello che deve togliere' );

const conCommenti = [
	'/**',
	' * Spiegazione lunga che non deve arrivare al browser.',
	' */',
	'( function () {',
	"\t'use strict';",
	'',
	'\t// una nota di riga',
	'\tvar quanti = 3; // e una in coda',
	'} )();',
	'',
].join( '\n' );

const spogliato = spoglia( conCommenti, 'js' );

prova( 'conta tutti i commenti', 3, spogliato.quanti );
prova( 'la spiegazione in testa sparisce', false, spogliato.testo.includes( 'Spiegazione lunga' ) );
prova( 'la nota di riga sparisce', false, spogliato.testo.includes( 'una nota di riga' ) );
prova( 'la nota in coda sparisce', false, spogliato.testo.includes( 'e una in coda' ) );

console.log( '\nE lascia stare il codice' );

prova( "la direttiva 'use strict' resta", true, spogliato.testo.includes( "'use strict';" ) );
prova( 'la dichiarazione resta', true, spogliato.testo.includes( 'var quanti = 3;' ) );
prova( 'la riga che aveva un commento in coda non si attacca alla successiva', true,
	spogliato.testo.includes( 'var quanti = 3;\n} )();' ) );

console.log( '\nLe due barre dentro a una stringa NON sono un commento' );

const conStringhe = [
	'var indirizzo = "https://esempio.it/pagina";',
	"var finto = '/* questo non e un commento */';",
	'var schema = /\\/\\/+/;',
	'var vero = 1; /* questo si */',
	'',
].join( '\n' );

const stringheSpogliate = spoglia( conStringhe, 'js' );

prova( 'trova un commento solo', 1, stringheSpogliate.quanti );
prova( "l'indirizzo con le due barre resta intero", true,
	stringheSpogliate.testo.includes( 'https://esempio.it/pagina' ) );
prova( 'la stringa che sembra un commento resta', true,
	stringheSpogliate.testo.includes( "'/* questo non e un commento */'" ) );
prova( "l'espressione regolare resta", true, stringheSpogliate.testo.includes( 'var schema = /\\/\\/+/;' ) );
prova( 'e il commento vero se ne va', false, stringheSpogliate.testo.includes( 'questo si' ) );

console.log( '\nLo stesso sul CSS' );

const css = [
	'/* una spiegazione */',
	'.emme-cosa {',
	'\tcolor: red; /* e una nota */',
	"\tcontent: '/* dentro a una stringa */';",
	'}',
	'',
].join( '\n' );

const cssSpogliato = spoglia( css, 'css' );

prova( 'conta i due commenti', 2, cssSpogliato.quanti );
prova( 'la spiegazione sparisce', false, cssSpogliato.testo.includes( 'una spiegazione' ) );
prova( 'la regola resta', true, cssSpogliato.testo.includes( 'color: red;' ) );
prova( 'la stringa che sembra un commento resta', true,
	cssSpogliato.testo.includes( "'/* dentro a una stringa */'" ) );

console.log( '\nIl codice spogliato fa ancora quello che faceva' );

/*
 * Non basta che si rilegga: deve anche dare lo stesso risultato. Qui si
 * costruisce una funzione dal testo prima e dopo, e si confronta cosa
 * restituisce.
 */
const funzionante = [
	'/* un commento in testa */',
	'function somma( a, b ) {',
	'\t// si sommano',
	'\treturn a + b; /* ecco */',
	'}',
	'',
].join( '\n' );

const chiamata = '\nreturn somma( 2, 3 );';

const primaDi = Function( funzionante + chiamata )();
const dopoDi = Function( spoglia( funzionante, 'js' ).testo + chiamata )();

prova( 'prima dava 5', 5, primaDi );
prova( 'e dopo da ancora 5', 5, dopoDi );

console.log( '\nUn file senza commenti non si tocca' );

const pulito = "( function () {\n\t'use strict';\n} )();\n";

prova( 'zero commenti trovati', 0, spoglia( pulito, 'js' ).quanti );
prova( 'e il testo resta identico', pulito, spoglia( pulito, 'js' ).testo );

console.log( '\nLa funzione che taglia, da sola' );

prova( 'senza tratti da togliere non cambia niente', 'a = 1;\n', togliCommenti( 'a = 1;\n', [] ) );

console.log( `\n=================\nPassate: ${ passate }   Fallite: ${ fallite }\n` );

process.exit( fallite > 0 ? 1 : 0 );
