/**
 * Ogni script ha nel suo file di lingua tutte le parole che chiede.
 *
 * PERCHE' ESISTE QUESTO FILE.
 *
 * Fino al 19/11/2026 ogni script compilato si portava il catalogo INTERO:
 * venticinque file identici da 116 kB, cioe' 2,8 MB su 2,9 di roba ripetuta.
 * Adesso ognuno ha solo le sue parole, e si e' passati a 772 kB.
 *
 * Il guadagno porta con se' un rischio preciso: se il filtro sbaglia, una
 * parola resta in inglese in mezzo all'italiano - e **non lo dice nessuno**.
 * WordPress, quando non trova una traduzione, mostra l'originale: e'
 * esattamente quello che deve fare, e per questo il difetto e' invisibile.
 *
 * Questa prova chiude quel buco. Per ogni script compilato cerca le stringhe
 * che vengono **passate a una funzione di traduzione con il nostro dominio**
 * - non quelle che compaiono nel file per caso - e controlla che ognuna
 * abbia la sua riga nel file di lingua di quello script.
 *
 * I NOMI DEI FILE LI DECIDE WORDPRESS: `emme-blocks-it_IT-<md5>.json`, dove
 * l'md5 e' quello del percorso dello script DENTRO al plugin, con le barre in
 * avanti. Un md5 calcolato su `build\blocks\...` non corrisponde a niente.
 *
 * @package EmmeBlocks
 */

import { createHash } from 'node:crypto';
import { readdirSync, readFileSync, existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const PLUGIN = join( QUI, '..' );
const LINGUE = join( PLUGIN, 'languages' );

const DOMINIO = 'emme-blocks';
const LINGUA = 'it_IT';
const SEPARATORE = String.fromCharCode( 4 );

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

/**
 * Gli script compilati, con il percorso che usa WordPress.
 *
 * @param {string} cartella Da dove partire.
 * @param {string} prefisso Percorso gia' accumulato.
 * @return {string[]} I percorsi relativi al plugin.
 */
function scriptCompilati( cartella, prefisso = '' ) {
	const trovati = [];

	if ( ! existsSync( cartella ) ) {
		return trovati;
	}

	for ( const voce of readdirSync( cartella, { withFileTypes: true } ) ) {
		const relativo = prefisso ? `${ prefisso }/${ voce.name }` : voce.name;

		if ( voce.isDirectory() ) {
			trovati.push( ...scriptCompilati( join( cartella, voce.name ), relativo ) );
		} else if ( voce.name.endsWith( '.js' ) ) {
			trovati.push( relativo );
		}
	}

	return trovati;
}

/**
 * Le stringhe che uno script chiede di tradurre.
 *
 * La stessa lettura che fa il generatore, scritta qui apposta: se un giorno
 * qualcuno cambiasse il filtro del generatore, questa resta a dire se il
 * risultato e' ancora buono.
 *
 * @param {string} sorgente Il file compilato.
 * @return {Set<string>} Le chiavi, con il contesto davanti dove c'e'.
 */
function chiamateDi( sorgente ) {
	const fuori = new Set();
	const regola = /"((?:[^"\\]|\\.)*?)"(?:,"((?:[^"\\]|\\.)*?)")?,"emme-blocks"/g;

	let trovata;

	while ( ( trovata = regola.exec( sorgente ) ) !== null ) {
		try {
			const testo = JSON.parse( '"' + trovata[ 1 ] + '"' );

			if ( undefined === trovata[ 2 ] ) {
				fuori.add( testo );
				continue;
			}

			fuori.add( JSON.parse( '"' + trovata[ 2 ] + '"' ) + SEPARATORE + testo );
		} catch {
			continue;
		}
	}

	return fuori;
}

console.log( '\nOgni script ha le parole che chiede' );
console.log( '===================================' );

const catalogo = JSON.parse( readFileSync( join( LINGUE, `${ LINGUA }.json` ), 'utf8' ) ).messaggi;
const script = scriptCompilati( join( PLUGIN, 'build' ), 'build' );

if ( 0 === script.length ) {
	console.log( '  --   non c\'e\' la cartella build/: si fa con "npm run build"' );
	console.log( '\n=================' );
	console.log( `Passate: ${ passate }   Fallite: ${ fallite }` );
	process.exit( 0 );
}

prova( 'ci sono script compilati da controllare', true, script.length > 10 );

const mancanti = [];
const senzaFile = [];
let chiesteInTutto = 0;

for ( const relativo of script ) {
	const md5 = createHash( 'md5' ).update( relativo ).digest( 'hex' );
	const file = join( LINGUE, `${ DOMINIO }-${ LINGUA }-${ md5 }.json` );

	if ( ! existsSync( file ) ) {
		senzaFile.push( relativo );
		continue;
	}

	const dentro = JSON.parse( readFileSync( file, 'utf8' ) ).locale_data?.messages ?? {};
	const chieste = chiamateDi( readFileSync( join( PLUGIN, relativo ), 'utf8' ) );

	chiesteInTutto += chieste.size;

	for ( const chiave of chieste ) {
		/*
		 * Una chiamata che nel catalogo non c'e' NON e' un difetto di questa
		 * prova: vuol dire che quella stringa non e' ancora stata tradotta, e
		 * c'e' gia' `prove-traduzioni.php` a dirlo. Qui si controlla solo che
		 * quello che il catalogo sa, lo script ce l'abbia.
		 */
		if ( ! ( chiave in catalogo ) ) {
			continue;
		}

		if ( ! ( chiave in dentro ) ) {
			mancanti.push( `${ relativo }: ${ chiave.split( SEPARATORE ).join( ' » ' ).slice( 0, 60 ) }` );
		}
	}
}

prova( 'ogni script ha il suo file di lingua', [], senzaFile );
prova( 'nessuna parola chiesta e lasciata in inglese', [], mancanti.slice( 0, 8 ) );
prova( 'le chiamate trovate sono tante', true, chiesteInTutto > 1000 );

console.log( '\nIl peso, che e\' la ragione per cui si filtra' );
console.log( '============================================' );

let peso = 0;
let quanti = 0;

for ( const nome of readdirSync( LINGUE ) ) {
	if ( nome.startsWith( `${ DOMINIO }-${ LINGUA }-` ) && nome.endsWith( '.json' ) ) {
		peso += readFileSync( join( LINGUE, nome ) ).length;
		quanti++;
	}
}

const intero = Buffer.byteLength(
	JSON.stringify( Object.fromEntries( Object.entries( catalogo ).map( ( [ e, i ] ) => [ e, [ i ] ] ) ) )
);

console.log( `       ${ quanti } file, ${ Math.round( peso / 1024 ) } kB in tutto` );
console.log( `       senza filtro sarebbero ${ Math.round( ( intero * quanti ) / 1024 ) } kB` );

/*
 * SE I FILE TORNASSERO TUTTI UGUALI, il filtro non sta filtrando piu'. Si
 * guarda la misura invece di fidarsi: con il catalogo intero in ognuno, il
 * totale sarebbe il peso del catalogo moltiplicato per quanti sono.
 */
prova( 'il filtro sta davvero filtrando', true, peso < intero * quanti * 0.6 );

console.log( '\n=================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }` );

process.exit( fallite > 0 ? 1 : 0 );
