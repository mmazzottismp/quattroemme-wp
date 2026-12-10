/**
 * Guarda dentro a una fascia: ogni figlio, quanto e' largo e perche' sta li'.
 *
 * Serve quando una misura dice che qualcosa non e' in mezzo e non si capisce
 * chi lo tiene fermo: stampa, per ogni figlio, la larghezza, il bordo
 * sinistro, i margini calcolati e la larghezza massima che il browser gli
 * applica davvero.
 *
 * Uso:
 *
 *   node strumenti\sonda-fascia.mjs <indirizzo> <id> [<id> ...]
 */

import { existsSync } from 'node:fs';

import { chromium } from 'playwright';

const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';

const argomenti = process.argv.slice( 2 );
const indirizzo = argomenti.find( ( uno ) => uno.startsWith( 'http' ) );
const quali = argomenti.filter( ( uno ) => ! uno.startsWith( 'http' ) );

if ( ! indirizzo || ! quali.length ) {
	console.error( 'Uso: node strumenti\\sonda-fascia.mjs https://... cifre aiuto' );
	process.exit( 2 );
}

const browser = await chromium.launch( {
	executablePath: existsSync( CHROME ) ? CHROME : undefined,
	headless: true,
} );

const pagina = await browser.newPage( { viewport: { width: 1440, height: 1000 } } );

await pagina.goto( indirizzo, { waitUntil: 'networkidle', timeout: 60000 } );

await pagina.evaluate( async () => {
	for ( let y = 0; y < document.body.scrollHeight; y += 600 ) {
		window.scrollTo( 0, y );
		await new Promise( ( fine ) => setTimeout( fine, 60 ) );
	}

	window.scrollTo( 0, 0 );
} );

const esito = await pagina.evaluate( ( elenco ) => {
	const fuori = {};

	for ( const quale of elenco ) {
		const fascia = document.querySelector( '.emme-b-' + quale );

		if ( ! fascia ) {
			fuori[ quale ] = { errore: 'non trovata' };
			continue;
		}

		const suo = window.getComputedStyle( fascia );
		const riquadro = fascia.getBoundingClientRect();

		fuori[ quale ] = {
			fascia: {
				larga: Math.round( riquadro.width ),
				da: Math.round( riquadro.left ),
				riempimento: suo.paddingLeft + ' / ' + suo.paddingRight,
				disposizione: suo.display,
				allineamento: suo.justifyContent + ' ' + suo.alignItems,
			},
			figli: [],
		};

		for ( const figlio of fascia.children ) {
			const stile = window.getComputedStyle( figlio );
			const box = figlio.getBoundingClientRect();
			const classe = String( figlio.className || '' )
				.split( ' ' )
				.find( ( c ) => c.startsWith( 'emme-b-' ) ) || figlio.tagName.toLowerCase();

			fuori[ quale ].figli.push( {
				chi: classe,
				larga: Math.round( box.width ),
				da: Math.round( box.left ),
				maxWidth: stile.maxWidth,
				margini: stile.marginLeft + ' / ' + stile.marginRight,
				posizione: stile.position,
				display: stile.display,
			} );
		}
	}

	return fuori;
}, quali );

await browser.close();

for ( const [ quale, dati ] of Object.entries( esito ) ) {
	console.log( `\n--- ${ quale } ---` );

	if ( dati.errore ) {
		console.log( '   ' + dati.errore );
		continue;
	}

	console.log(
		`   la fascia: larga ${ dati.fascia.larga }, da ${ dati.fascia.da },` +
			` riempimento ${ dati.fascia.riempimento },` +
			` ${ dati.fascia.disposizione } ${ dati.fascia.allineamento }`
	);

	for ( const uno of dati.figli ) {
		console.log(
			`      ${ uno.chi.padEnd( 22 ) } larga ${ String( uno.larga ).padStart( 4 ) }` +
				`  da ${ String( uno.da ).padStart( 4 ) }` +
				`  max ${ uno.maxWidth.padEnd( 9 ) }` +
				`  margini ${ uno.margini.padEnd( 17 ) }` +
				`  ${ uno.display } ${ uno.posizione }`
		);
	}
}
