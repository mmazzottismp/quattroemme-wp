/**
 * L'icona animata, guardata come la vedra' WordPress.
 *
 * Due cose si possono sbagliare e si vedono solo rendendo:
 *
 *   - l'animazione dentro a un `<img>`: se non parte, l'icona resta ferma e
 *     non lo dice nessuno. Qui si fotografa a tre momenti diversi, e se i
 *     tre scatti sono identici vuol dire che non si muove;
 *   - il 4M sul fondo scuro: i colori del rendering sono fatti per il crema.
 *
 * Si guarda anche accanto a un'icona ferma, perche' nella pagina degli
 * aggiornamenti la nostra sta in mezzo alle altre.
 *
 *   node strumenti\marchio-animato.mjs
 */

import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

import { chromium } from 'playwright';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const MARCHIO = join( QUI, '..', '..', 'marchio' );
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';

const svg = readFileSync( join( MARCHIO, 'icona-animata.svg' ), 'utf8' );
const comeImmagine = 'data:image/svg+xml;base64,' + Buffer.from( svg, 'utf8' ).toString( 'base64' );
const ferma = readFileSync( join( MARCHIO, 'icona-128.png' ) ).toString( 'base64' );

const pagina = `<!DOCTYPE html><meta charset="utf-8"><style>
	body { margin: 0; font: 13px system-ui, sans-serif; background: #f0f0f1; color: #3c434a; }
	.riga { display: flex; align-items: center; gap: 14px; background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 14px 16px; margin: 18px; }
	.riga img { width: 64px; height: 64px; border-radius: 6px; }
	.riga strong { display: block; font-size: 14px; color: #2271b1; }
	.misure { display: flex; gap: 22px; align-items: flex-end; padding: 0 18px 18px; }
	.misure figure { margin: 0; text-align: center; }
	.misure figcaption { margin-top: 6px; color: #646970; font-size: 12px; }
	img { display: block; }
</style>
<div class="riga">
	<img src="${ comeImmagine }" alt="">
	<div>
		<strong>quattroemme Blocks</strong>
		Hai la versione 0.39.1. È disponibile la 0.40.0.
	</div>
</div>
<div class="riga">
	<img src="data:image/png;base64,${ ferma }" alt="">
	<div>
		<strong>quattroemme Blocks</strong>
		La stessa icona ferma, per confronto.
	</div>
</div>
<div class="misure">
	${ [ 128, 64, 32 ]
		.map(
			( misura ) =>
				`<figure><img src="${ comeImmagine }" width="${ misura }" height="${ misura }" style="border-radius:${ Math.round( misura / 5 ) }px"><figcaption>${ misura } px</figcaption></figure>`
		)
		.join( '' ) }
</div>`;

const dove = join( MARCHIO, '_animata.html' );

writeFileSync( dove, pagina );

const browser = await chromium.launch( { executablePath: CHROME, headless: true } );
const scheda = await browser.newPage( { viewport: { width: 520, height: 330 }, deviceScaleFactor: 2 } );

await scheda.goto( pathToFileURL( dove ).href );

// Tre momenti a tre secondi di distanza: se il bagliore si muove, i tre
// scatti sono diversi fra loro.
const scatti = [];

for ( let i = 0; i < 3; i++ ) {
	await scheda.waitForTimeout( i === 0 ? 600 : 2600 );

	const nome = join( MARCHIO, `_animata-${ i + 1 }.png` );

	await scheda.screenshot( { path: nome } );
	scatti.push( readFileSync( nome ).toString( 'base64' ) );
}

await browser.close();

const diversi = new Set( scatti ).size;

console.log( `scritti tre scatti in marchio/_animata-*.png` );
console.log(
	diversi > 1
		? `l animazione si muove: ${ diversi } scatti diversi su 3`
		: 'ATTENZIONE: i tre scatti sono identici, l animazione non parte'
);

process.exit( diversi > 1 ? 0 : 1 );
