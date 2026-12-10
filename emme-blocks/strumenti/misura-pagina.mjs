/**
 * Misura una pagina pubblica dall'esterno, senza credenziali.
 *
 * PERCHE' ESISTE
 *
 * Manuel, 21/11/2026, prima di toccare il sito vero del Sottomarino: «una
 * prova sul sito locale non so se e quanto possa essere esaustiva su quello
 * ufficiale. Tu riesci a simulare le prove?». La risposta e' che non serve
 * simularle: una pagina pubblica si apre, si misura e si confronta, e
 * questo strumento fa esattamente quello.
 *
 * Serve prima e dopo ogni migrazione: si misura la pagina com'e', si lancia
 * la migrazione, si rimisura, e si guarda cosa si e' spostato. Il confronto
 * e' di numeri, non di impressioni.
 *
 * COSA MISURA, per ogni blocco nostro che si vede:
 *
 * - quanto e' largo, e se arriva ai bordi della finestra;
 * - dove si ferma il contenuto che ha dentro, e se sta in mezzo;
 * - se qualcosa sborda dallo schermo, che sul telefono e' il difetto piu'
 *   comune e il piu' facile da non vedere.
 *
 * Due larghezze, perche' i difetti stanno quasi sempre su una sola: un
 * monitor e un telefono.
 *
 * NON TOCCA NIENTE e non ha bisogno di entrare da nessuna parte: apre un
 * indirizzo pubblico come lo aprirebbe un visitatore.
 *
 * Uso:
 *
 *   node strumenti\misura-pagina.mjs <indirizzo>
 *   node strumenti\misura-pagina.mjs <indirizzo> --salva misure.json
 *   node strumenti\misura-pagina.mjs <indirizzo> --confronta misure.json
 */

import { existsSync, readFileSync, writeFileSync } from 'node:fs';

import { chromium } from 'playwright';

const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';

const SCHERMI = [
	{ nome: 'monitor', width: 1440, height: 1000 },
	{ nome: 'telefono', width: 390, height: 844 },
];

const argomenti = process.argv.slice( 2 );
const indirizzo = argomenti.find( ( uno ) => uno.startsWith( 'http' ) );

const dove = ( nome ) =>
	argomenti.includes( nome ) ? argomenti[ argomenti.indexOf( nome ) + 1 ] : '';

const salvaIn = dove( '--salva' );
const confrontaCon = dove( '--confronta' );

if ( ! indirizzo ) {
	console.error( 'Serve un indirizzo: node strumenti\\misura-pagina.mjs https://...' );
	process.exit( 2 );
}

/**
 * Le misure di una pagina a una certa larghezza.
 *
 * Gira dentro al browser: qui non ci sono i nostri moduli, solo il DOM.
 *
 * @param {number} larghezza La larghezza della finestra.
 * @return {Object} Le misure.
 */
function misuraDentroAllaPagina( larghezza ) {
	const fuori = { larghezza, blocchi: {}, sbordano: [] };

	// Quello che sborda: si guarda su tutta la pagina, non solo sui nostri.
	for ( const elemento of document.querySelectorAll( 'body *' ) ) {
		const riquadro = elemento.getBoundingClientRect();

		if ( riquadro.width === 0 || riquadro.height === 0 ) {
			continue;
		}

		if ( riquadro.right > larghezza + 1 || riquadro.left < -1 ) {
			const classe = String( elemento.className || '' ).split( ' ' )[ 0 ];

			fuori.sbordano.push(
				`${ elemento.tagName.toLowerCase() }${ classe ? '.' + classe : '' } ` +
					`da ${ Math.round( riquadro.left ) } a ${ Math.round( riquadro.right ) }`
			);
		}
	}

	for ( const elemento of document.querySelectorAll( '[class*="emme-b-"]' ) ) {
		const trovato = String( elemento.className ).match( /emme-b-([a-z0-9]+)/ );

		if ( ! trovato ) {
			continue;
		}

		const riquadro = elemento.getBoundingClientRect();

		if ( riquadro.width === 0 ) {
			continue;
		}

		/*
		 * Il figlio piu' largo che sta nel flusso: e' quello che dice dove
		 * si ferma il contenuto. Chi e' in posizione assoluta - una
		 * decorazione che sborda apposta - non e' il contenuto.
		 */
		let dentro = null;

		for ( const figlio of elemento.children ) {
			const posizione = window.getComputedStyle( figlio ).position;

			if ( 'absolute' === posizione || 'fixed' === posizione ) {
				continue;
			}

			const suo = figlio.getBoundingClientRect();

			if ( suo.width > 0 && ( ! dentro || suo.width > dentro.width ) ) {
				dentro = suo;
			}
		}

		fuori.blocchi[ trovato[ 1 ] ] = {
			larga: Math.round( riquadro.width ),
			da: Math.round( riquadro.left ),
			contenuto: dentro ? Math.round( dentro.width ) : null,
			contenutoDa: dentro ? Math.round( dentro.left ) : null,
		};
	}

	return fuori;
}

const browser = await chromium.launch( {
	executablePath: existsSync( CHROME ) ? CHROME : undefined,
	headless: true,
} );

const misure = {};

for ( const schermo of SCHERMI ) {
	const pagina = await browser.newPage( {
		viewport: { width: schermo.width, height: schermo.height },
	} );

	await pagina.goto( indirizzo, { waitUntil: 'networkidle', timeout: 60000 } );

	// Le comparse a scalare partono entrando nello schermo: si scorre fino in
	// fondo e si torna su, se no meta' pagina resta trasparente e larga zero.
	await pagina.evaluate( async () => {
		for ( let y = 0; y < document.body.scrollHeight; y += 600 ) {
			window.scrollTo( 0, y );
			await new Promise( ( fine ) => setTimeout( fine, 60 ) );
		}

		window.scrollTo( 0, 0 );
	} );

	misure[ schermo.nome ] = await pagina.evaluate( misuraDentroAllaPagina, schermo.width );

	await pagina.close();
}

await browser.close();

/* ----------------------------------------------------------- il verdetto */

for ( const schermo of SCHERMI ) {
	const dati = misure[ schermo.nome ];
	const quanti = Object.keys( dati.blocchi ).length;

	console.log( `\n--- ${ schermo.nome.toUpperCase() }, ${ schermo.width } px ---` );
	console.log( `  ${ quanti } blocchi nostri in pagina` );

	const sbordano = [ ...new Set( dati.sbordano ) ];

	console.log(
		sbordano.length
			? `  SBORDANO ${ sbordano.length }: ${ sbordano.slice( 0, 5 ).join( ' | ' ) }`
			: '  niente sborda dallo schermo'
	);

	// Le fasce a tutta larghezza, con il loro contenuto.
	const fasce = Object.entries( dati.blocchi )
		.filter( ( [ , uno ] ) => uno.larga >= schermo.width - 1 && uno.contenuto )
		.sort( ( [ a ], [ b ] ) => a.localeCompare( b ) );

	console.log( `  fasce da bordo a bordo: ${ fasce.length }` );

	for ( const [ quale, uno ] of fasce ) {
		const margine = uno.contenutoDa;
		const destra = schermo.width - ( uno.contenutoDa + uno.contenuto );
		const inMezzo = Math.abs( margine - destra ) <= 1;

		console.log(
			`     ${ quale.padEnd( 14 ) } larga ${ String( uno.larga ).padStart( 4 ) }` +
				`  contenuto ${ String( uno.contenuto ).padStart( 4 ) }` +
				`  da ${ String( margine ).padStart( 4 ) }` +
				`  ${ inMezzo ? 'in mezzo' : 'NON in mezzo' }`
		);
	}
}

if ( salvaIn ) {
	writeFileSync( salvaIn, JSON.stringify( misure, null, '\t' ), 'utf8' );
	console.log( `\nMisure salvate in ${ salvaIn }` );
}

if ( confrontaCon && existsSync( confrontaCon ) ) {
	const prima = JSON.parse( readFileSync( confrontaCon, 'utf8' ) );

	console.log( '\n=== CONFRONTO CON ' + confrontaCon + ' ===' );

	for ( const schermo of SCHERMI ) {
		const a = prima[ schermo.nome ]?.blocchi || {};
		const b = misure[ schermo.nome ].blocchi;
		const mosse = [];

		for ( const quale of Object.keys( a ) ) {
			if ( ! b[ quale ] ) {
				mosse.push( `${ quale }: non c'e' piu'` );
				continue;
			}

			for ( const cosa of [ 'larga', 'da', 'contenuto', 'contenutoDa' ] ) {
				if ( Math.abs( ( a[ quale ][ cosa ] ?? 0 ) - ( b[ quale ][ cosa ] ?? 0 ) ) > 1 ) {
					mosse.push( `${ quale }.${ cosa }: ${ a[ quale ][ cosa ] } -> ${ b[ quale ][ cosa ] }` );
				}
			}
		}

		const nuovi = Object.keys( b ).filter( ( quale ) => ! a[ quale ] );

		console.log( `\n--- ${ schermo.nome } ---` );
		console.log( mosse.length ? `  spostati ${ mosse.length }:` : '  niente si e spostato' );
		mosse.slice( 0, 20 ).forEach( ( riga ) => console.log( `     ${ riga }` ) );

		if ( nuovi.length ) {
			console.log( `  comparsi: ${ nuovi.join( ', ' ) }` );
		}
	}
}
