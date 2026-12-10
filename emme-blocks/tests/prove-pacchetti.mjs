/**
 * I pacchetti che escono devono essere aperti da WordPress.
 *
 * PERCHE' ESISTE QUESTO FILE.
 *
 * Il 19/11/2026, facendo il plugin di migrazione, ho creato lo zip con
 * `[ZipFile]::CreateFromDirectory()`. Su Windows quella scrive i nomi dei
 * file con la barra ROVESCIATA. Lo standard ZIP vuole la barra normale: un
 * server Linux avrebbe estratto un file chiamato davvero `passi\avvio.php`,
 * e il plugin sarebbe stato inservibile.
 *
 * La lezione era gia' scritta nel progetto da dieci giorni - sta dentro a
 * `rilascio/crea-pacchetti.ps1`, che fa la cosa giusta - ma **una lezione
 * che vive dentro a un file non protegge il file accanto**. Se n'e' accorto
 * `unzip` con un avviso, non una prova.
 *
 * Adesso c'e' la prova, e guarda dentro ai pacchetti veri.
 *
 * NON USA NESSUNA LIBRERIA: legge l'indice dello zip a mano. Sono trenta
 * righe, e si legge l'INDICE e non i singoli pezzi, perche' il contenuto di
 * un file puo' contenere per caso la firma che segna l'inizio di un pezzo -
 * l'indice no, l'indice dice quanti sono e dove stanno.
 *
 * SE IN `dist/` NON C'E' NIENTE non fallisce: su una copia appena clonata i
 * pacchetti non sono ancora stati fatti.
 *
 * @package EmmeBlocks
 */

import { readdirSync, readFileSync, existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join, extname } from 'node:path';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const DIST = join( QUI, '..', '..', 'dist' );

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
 * I nomi dei file dentro a uno zip, letti dal suo indice.
 *
 * L'indice - la «central directory» - sta in fondo al file, e un blocchetto
 * finale dice dove comincia e quante voci ha. Ogni voce comincia con la
 * firma `PK\x01\x02`, e il nome sta dopo quarantasei byte di intestazione.
 *
 * @param {string} percorso Il file zip.
 * @return {string[]} I nomi, cosi' come sono scritti dentro.
 */
function nomiDentro( percorso ) {
	const dati = readFileSync( percorso );

	// Il blocchetto finale si cerca dal fondo: dopo di lui c'e' al massimo il
	// commento dello zip, che noi non mettiamo.
	let fine = -1;

	for ( let i = dati.length - 22; i >= 0 && i > dati.length - 70000; i-- ) {
		if ( 0x06054b50 === dati.readUInt32LE( i ) ) {
			fine = i;
			break;
		}
	}

	if ( fine < 0 ) {
		throw new Error( 'non trovo l indice dello zip' );
	}

	const quante = dati.readUInt16LE( fine + 10 );
	let dove = dati.readUInt32LE( fine + 16 );

	const nomi = [];

	for ( let n = 0; n < quante; n++ ) {
		if ( 0x02014b50 !== dati.readUInt32LE( dove ) ) {
			throw new Error( `voce ${ n } dell indice malformata` );
		}

		const lungoNome = dati.readUInt16LE( dove + 28 );
		const lungoExtra = dati.readUInt16LE( dove + 30 );
		const lungoCommento = dati.readUInt16LE( dove + 32 );

		nomi.push( dati.toString( 'utf8', dove + 46, dove + 46 + lungoNome ) );

		dove += 46 + lungoNome + lungoExtra + lungoCommento;
	}

	return nomi;
}

console.log( '\nI pacchetti si aprono su un server vero' );
console.log( '=======================================' );

if ( ! existsSync( DIST ) ) {
	console.log( '  --   non c\'e\' la cartella dist/: i pacchetti non sono stati fatti' );
	console.log( '\n=================' );
	console.log( `Passate: ${ passate }   Fallite: ${ fallite }` );
	process.exit( 0 );
}

const zip = readdirSync( DIST ).filter( ( n ) => n.endsWith( '.zip' ) );

if ( 0 === zip.length ) {
	console.log( '  --   dist/ e\' vuota: i pacchetti non sono stati fatti' );
	console.log( '\n=================' );
	console.log( `Passate: ${ passate }   Fallite: ${ fallite }` );
	process.exit( 0 );
}

console.log( `       ${ zip.length } pacchetti in dist/` );

const conBarraRovesciata = [];
const senzaRadice = [];
const radiciStrane = [];

for ( const nome of zip ) {
	let nomi;

	try {
		nomi = nomiDentro( join( DIST, nome ) );
	} catch ( errore ) {
		fallite++;
		console.log( `  NO   ${ nome }: ${ errore.message }` );
		continue;
	}

	if ( nomi.some( ( n ) => n.includes( '\\' ) ) ) {
		conBarraRovesciata.push( nome );
	}

	/*
	 * UNA CARTELLA SOLA IN CIMA, con il nome del prodotto: e' quella che
	 * WordPress usa come nome della cartella del plugin o del tema. Due
	 * cartelle in cima, o nessuna, e l'installazione esce storta.
	 */
	const radici = new Set( nomi.map( ( n ) => n.split( '/' )[ 0 ] ) );

	if ( 1 !== radici.size ) {
		senzaRadice.push( `${ nome }: ${ [ ...radici ].join( ', ' ) }` );
		continue;
	}

	const radice = [ ...radici ][ 0 ];
	const atteso = nome.replace( /-\d+\.\d+\.\d+\.zip$/, '' );

	if ( radice !== atteso ) {
		radiciStrane.push( `${ nome }: dentro c'e' «${ radice }»` );
	}
}

prova( 'nessun nome con la barra rovesciata', [], conBarraRovesciata );
prova( 'ognuno ha una cartella sola in cima', [], senzaRadice );
prova( 'e si chiama come il pacchetto', [], radiciStrane );
console.log( '\nNessun file comincia con il marcatore invisibile' );
console.log( '================================================' );

/*
 * IL BOM, TRE BYTE CHE SPENGONO UN SITO.
 *
 * Il 19/11/2026 ho alzato la versione del plugin con `Set-Content -Encoding
 * utf8` di Windows PowerShell 5.1. Quel comando scrive tre byte invisibili
 * davanti al file - EF BB BF, il «marcatore di ordine dei byte».
 *
 * In un file PHP quei byte sono USCITA, stampata prima di `<?php`. Quindi
 * `declare( strict_types = 1 )` non e' piu' la prima istruzione, e PHP si
 * ferma con un errore fatale. Il sito di Manuel e' rimasto giu' finche' non
 * l'abbiamo tolto - e il pacchetto che avevo gia' pubblicato se lo portava
 * dentro, quindi avrebbe spento qualunque sito l'avesse installato.
 *
 * La trappola era gia' scritta nel progetto, dentro a `prove.ps1`: «Non si
 * usa Out-File: scrive un marcatore invisibile all'inizio del file». Valeva
 * anche per `Set-Content`, e nessuno lo controllava.
 *
 * Si controllano i SORGENTI e non i pacchetti: se nessun sorgente ce l'ha,
 * nessun pacchetto puo' averlo, e un sorgente si guarda senza aprire uno zip.
 */
// Le cartelle del progetto che esistono davvero: si guardano tutte quelle
// di primo livello, saltando quelle che non sono nostre. Prima qui c'era un
// elenco scritto a mano con dentro i nomi di due cartelle di clienti, che
// nel repository pubblico non devono comparire e su un'altra macchina non
// esistono nemmeno.
const PROGETTO = join( QUI, '..', '..' );

const FUORI = [ 'node_modules', '.git', 'dist', 'pubblico', 'scaffale', '.playwright-mcp' ];
const CARTELLE = readdirSync( PROGETTO, { withFileTypes: true } )
	.filter( ( voce ) => voce.isDirectory() && ! FUORI.includes( voce.name ) )
	.map( ( voce ) => voce.name );
const SALTA = new Set( [ 'node_modules', '.git', 'build', 'dist', 'riferimento', 'immagini', 'originale', 'com-e-adesso', 'generata', 'scatti' ] );
const DA_GUARDARE = new Set( [ '.php', '.js', '.mjs', '.json', '.css', '.scss', '.ps1' ] );

const conMarcatore = [];
let guardati = 0;

/**
 * Scende nelle cartelle e segna i file che cominciano con il marcatore.
 *
 * @param {string} cartella Da dove.
 */
function cerca( cartella ) {
	if ( ! existsSync( cartella ) ) {
		return;
	}

	for ( const voce of readdirSync( cartella, { withFileTypes: true } ) ) {
		if ( SALTA.has( voce.name ) ) {
			continue;
		}

		const percorso = join( cartella, voce.name );

		if ( voce.isDirectory() ) {
			cerca( percorso );
			continue;
		}

		if ( ! DA_GUARDARE.has( extname( voce.name ) ) ) {
			continue;
		}

		++guardati;

		const primi = readFileSync( percorso ).subarray( 0, 3 );

		if ( 0xef === primi[ 0 ] && 0xbb === primi[ 1 ] && 0xbf === primi[ 2 ] ) {
			conMarcatore.push( percorso.replace( PROGETTO, '' ).replace( /\\/g, '/' ) );
		}
	}
}

for ( const cartella of CARTELLE ) {
	cerca( join( PROGETTO, cartella ) );
}

console.log( `       ${ guardati } file guardati` );

prova( 'nessuno comincia con il marcatore invisibile', [], conMarcatore );
prova( 'e ne ha guardati parecchi', true, guardati > 100 );

console.log( '\n=================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }` );

process.exit( fallite > 0 ? 1 : 0 );
