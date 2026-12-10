/**
 * Toglie i commenti dai file che il sito manda al browser.
 *
 * SI LAVORA SULLA COPIA, NON SUL REPOSITORY.
 *
 * Il JavaScript e il CSS di `shared/` non vengono compilati: finiscono nel
 * pacchetto come sono e li scarica ogni visitatore di ogni sito costruito con
 * il plugin. I commenti che stanno li' dentro spiegano la logica del server,
 * il modello dei dati e le regole di funzionamento: serviti cosi', sono un
 * documento di progetto regalato a chiunque apra gli strumenti del browser.
 *
 * Il 10/12/2026 erano 283 blocchi di commento in 15 file, e uno nominava un
 * prodotto concorrente dicendo che un comportamento era «copiato» da un sito
 * fatto con quello.
 *
 * Il primo rimedio era stato toglierli dal repository. Sbagliato, e la
 * ragione e' la licenza: la GPL chiede che chi riceve il programma riceva
 * anche «la forma preferita per farci delle modifiche», e un sorgente
 * spogliato dei commenti quella forma non e'. Nel repository i commenti
 * restano - sono la parte che spiega perche' - e si tolgono soltanto dalla
 * copia che entra nel pacchetto. Lo fa `rilascio\crea-pacchetti.ps1`, che
 * chiama questo strumento sulla cartella di lavoro.
 *
 * COME LO FA, E PERCHE' NON CON UNA ESPRESSIONE REGOLARE
 *
 * Un'espressione regolare che cerca le due barre, o la barra con l'asterisco,
 * prima o poi incontra quelle sequenze dentro a una stringa o a una
 * espressione regolare del codice, e rompe il file. Qui si usano i parser
 * veri che il progetto ha gia' in casa - acorn per il JavaScript, postcss per
 * il CSS - che sanno dove finisce una stringa. Il risultato viene riletto
 * dallo stesso parser: se non si rilegge, il file non si scrive.
 *
 * USO
 *
 *     node strumenti/spoglia-commenti.mjs <cartella>
 *     node strumenti/spoglia-commenti.mjs <cartella> --controlla
 *
 * Senza cartella lavora su `shared/` del plugin, che e' il caso di chi vuole
 * solo vedere quanti commenti ci sono.
 */

import { readFileSync, writeFileSync, readdirSync, statSync } from 'node:fs';
import { dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const richiedi = createRequire( import.meta.url );
const acorn = richiedi( 'acorn' );
const postcss = richiedi( 'postcss' );

const QUI = dirname( fileURLToPath( import.meta.url ) );
const PLUGIN = join( QUI, '..' );

// Un carattere che in un sorgente non puo' esserci. Segna il posto in cui
// stava un commento, cosi' dopo si distingue la riga che era SOLO commento da
// quella che aveva del codice accanto.
const SEGNO = String.fromCharCode( 0 );

const argomenti = process.argv.slice( 2 );
const soloControllo = argomenti.includes( '--controlla' );
const indicata = argomenti.find( ( a ) => ! a.startsWith( '--' ) );
const CARTELLA = indicata ? indicata : join( PLUGIN, 'shared' );

/**
 * Tutti i file che il browser scarica davvero.
 *
 * @param {string} cartella Da dove partire.
 * @return {string[]} I percorsi, in ordine.
 */
function serviti( cartella ) {
	const trovati = [];

	for ( const voce of readdirSync( cartella ) ) {
		const percorso = join( cartella, voce );

		if ( statSync( percorso ).isDirectory() ) {
			trovati.push( ...serviti( percorso ) );
			continue;
		}

		if ( voce.endsWith( '.js' ) || voce.endsWith( '.css' ) ) {
			trovati.push( percorso );
		}
	}

	return trovati.sort();
}

/**
 * Legge un JavaScript e restituisce i tratti occupati dai commenti.
 *
 * @param {string} testo Il sorgente.
 * @return {Array<{inizio: number, fine: number}>} I commenti.
 */
function commentiJs( testo ) {
	let raccolti = [];

	const raccogli = ( blocco, contenuto, inizio, fine ) => {
		raccolti.push( { inizio, fine } );
	};

	// I file di shared/ sono script, non moduli: si prova prima cosi'.
	try {
		acorn.parse( testo, { ecmaVersion: 'latest', sourceType: 'script', onComment: raccogli } );
	} catch {
		raccolti = [];
		acorn.parse( testo, { ecmaVersion: 'latest', sourceType: 'module', onComment: raccogli } );
	}

	return raccolti;
}

/**
 * Riduce a una sola le righe vuote di fila, e toglie quelle in testa e in coda.
 *
 * @param {string[]} righe Le righe.
 * @return {string} Il testo.
 */
function ricuci( righe ) {
	const tenute = [];

	for ( const riga of righe ) {
		const primaEraVuota = tenute.length > 0 && '' === tenute[ tenute.length - 1 ];

		if ( '' === riga && primaEraVuota ) {
			continue;
		}

		tenute.push( riga );
	}

	while ( tenute.length && '' === tenute[ 0 ] ) {
		tenute.shift();
	}

	return tenute.join( '\n' ).replace( /\n+$/, '' ) + '\n';
}

/**
 * Toglie i tratti indicati e ripulisce le righe rimaste vuote.
 *
 * Una riga che conteneva SOLO un commento sparisce; una riga che aveva del
 * codice e un commento accanto resta, e al posto del commento ci va uno
 * spazio - se no due parole attaccate diventerebbero una sola.
 *
 * @param {string}                                testo  Il sorgente.
 * @param {Array<{inizio: number, fine: number}>} tratti I commenti.
 * @return {string} Il sorgente senza commenti.
 */
export function togliCommenti( testo, tratti ) {
	let fuori = '';
	let da = 0;

	for ( const tratto of [ ...tratti ].sort( ( a, b ) => a.inizio - b.inizio ) ) {
		fuori += testo.slice( da, tratto.inizio ) + SEGNO;
		da = tratto.fine;
	}

	fuori += testo.slice( da );

	const tenute = [];

	for ( const riga of fuori.split( '\n' ) ) {
		if ( ! riga.includes( SEGNO ) ) {
			tenute.push( riga.replace( /[ \t]+$/, '' ) );
			continue;
		}

		if ( '' === riga.split( SEGNO ).join( '' ).trim() ) {
			continue;
		}

		tenute.push( riga.split( SEGNO ).join( ' ' ).replace( /[ \t]+$/, '' ) );
	}

	return ricuci( tenute );
}

/**
 * Spoglia un sorgente, qualunque sia il suo tipo.
 *
 * @param {string} testo Il sorgente.
 * @param {string} tipo  'js' oppure 'css'.
 * @return {{testo: string, quanti: number}} Il risultato e quanti commenti c'erano.
 */
export function spoglia( testo, tipo ) {
	if ( 'js' === tipo ) {
		const tratti = commentiJs( testo );
		const nuovo = togliCommenti( testo, tratti );

		// Si rilegge con lo stesso parser: se non si rilegge, non si scrive.
		commentiJs( nuovo );

		return { testo: nuovo, quanti: tratti.length };
	}

	const radice = postcss.parse( testo );
	let quanti = 0;

	radice.walkComments( ( nodo ) => {
		quanti += 1;
		nodo.remove();
	} );

	const nuovo = ricuci(
		radice
			.toString()
			.split( '\n' )
			.map( ( riga ) => riga.replace( /[ \t]+$/, '' ) )
	);

	postcss.parse( nuovo );

	return { testo: nuovo, quanti };
}

// Quando questo file viene importato da una prova, qui sotto non si esegue
// niente: si lavora solo se e' stato lanciato da riga di comando.
const lanciatoDaSolo = process.argv[ 1 ] && process.argv[ 1 ].endsWith( 'spoglia-commenti.mjs' );

if ( lanciatoDaSolo ) {
	let toccati = 0;
	let inTutto = 0;

	for ( const file of serviti( CARTELLA ) ) {
		const testo = readFileSync( file, 'utf8' );
		const { testo: nuovo, quanti } = spoglia( testo, file.endsWith( '.js' ) ? 'js' : 'css' );

		if ( 0 === quanti ) {
			continue;
		}

		if ( ! soloControllo ) {
			writeFileSync( file, nuovo, 'utf8' );
		}

		toccati += 1;
		inTutto += quanti;

		console.log(
			'  ' + relative( CARTELLA, file ).padEnd( 34 ) + String( quanti ).padStart( 4 ) + ' commenti'
		);
	}

	console.log( '' );
	console.log(
		soloControllo
			? toccati + ' file con commenti (' + inTutto + ' in tutto).'
			: toccati + ' file spogliati, ' + inTutto + ' commenti tolti dalla copia.'
	);
}
