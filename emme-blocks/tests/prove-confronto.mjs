/**
 * La prova piu' importante della Fase 1: PHP e JavaScript devono produrre lo
 * STESSO CSS, carattere per carattere.
 *
 * Il sito lo genera il PHP, l'anteprima nell'editor la genera il JavaScript.
 * Se i due divergono anche di poco, l'anteprima mente: si compone una pagina
 * che a video sembra giusta e sul sito e' diversa. E' esattamente il difetto
 * che il gate della Fase 1 deve escludere.
 *
 * Si lancia da prove.ps1, che gli passa il file prodotto da genera-css-php.php.
 */

import { readFileSync } from 'node:fs';
import { foglioBlocco } from '../src/lib/css.js';
import casi from './casi.json' with { type: 'json' };

const percorsoPhp = process.argv[ 2 ];

if ( ! percorsoPhp ) {
	console.error( 'Manca il file con il CSS generato dal PHP.' );
	process.exit( 2 );
}

// Il ﻿ iniziale e' il marcatore invisibile che Windows mette in testa ai
// file di testo: JSON.parse lo rifiuta, quindi si toglie.
const daPhp = JSON.parse( readFileSync( percorsoPhp, 'utf8' ).replace( /^﻿/, '' ) );
const breakpoints = { tablet: 1024, mobile: 767 };

let passate = 0;
let fallite = 0;

console.log( '\nConfronto fra il generatore PHP e quello JavaScript' );
console.log( '===================================================\n' );

for ( const [ nome, style ] of Object.entries( casi ) ) {
	if ( nome.startsWith( '_' ) || ! style || typeof style !== 'object' ) {
		continue;
	}

	const attesoPhp = daPhp[ nome ];
	const ottenutoJs = foglioBlocco( 'prova01', style, breakpoints );

	if ( attesoPhp === undefined ) {
		fallite++;
		console.log( `  NO   ${ nome }: il PHP non ha prodotto niente per questo caso` );
		continue;
	}

	if ( attesoPhp === ottenutoJs ) {
		passate++;
		console.log( `  ok   ${ nome }` );
		continue;
	}

	fallite++;
	console.log( `  NO   ${ nome }` );
	console.log( `       PHP: ${ attesoPhp }` );
	console.log( `       JS : ${ ottenutoJs }` );
}

console.log( '\n===================================================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }\n` );

process.exit( fallite > 0 ? 1 : 0 );
