/**
 * Il marchio nel menu della bacheca, alla misura in cui si vedra' davvero.
 *
 * Si disegna e si guarda: a 20 px le proporzioni mentono quando le si legge
 * nel codice, e l'unico modo di sapere com'e' un marchio e' vederlo reso.
 *
 * QUI SI RIPRODUCE QUELLO CHE FA WORDPRESS, non un'approssimazione. Letto da
 * `wp-admin/menu-header.php` e da `wp-admin/css/admin-menu.css`:
 *
 *   - l'icona finisce come **sfondo** di un `div` largo 36 e alto 34;
 *   - `background-size: 20px auto`, centrata, non ripetuta;
 *   - WordPress **non la ricolora**: le sue icone sono caratteri di un
 *     carattere tipografico e quelle le colora, un'immagine no.
 *
 * STA QUI E NON IN `marchio/` per un motivo pratico: Playwright e' installato
 * sotto `emme-blocks/node_modules`, e Node cerca i moduli risalendo dalla
 * cartella del file. Uno strumento in `marchio/` non lo troverebbe.
 *
 *   node strumenti\marchio-piccolo.mjs
 */

import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

import { chromium } from 'playwright';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const MARCHIO = join( QUI, '..', '..', 'marchio' );
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';

const svg = readFileSync( join( MARCHIO, 'icona-menu.svg' ), 'utf8' );
const comeSfondo =
	'data:image/svg+xml;base64,' + Buffer.from( svg, 'utf8' ).toString( 'base64' );

/**
 * Una voce di menu, come la scrive WordPress.
 *
 * @param {string} nome    Il testo della voce.
 * @param {number} misura  La misura dello sfondo, in pixel.
 * @param {string} classe  Classi in piu' sulla voce.
 * @return {string} Il markup.
 */
const voce = ( nome, misura, classe = '' ) => `
	<li class="menu-top ${ classe }">
		<a class="menu-top">
			<div class="wp-menu-image svg" style="background-image:url('${ comeSfondo }'); background-size: ${ misura }px auto"></div>
			<div class="wp-menu-name">${ nome }</div>
		</a>
	</li>`;

const pagina = `<!DOCTYPE html><meta charset="utf-8"><style>
	body { margin: 0; font: 13px -apple-system, "Segoe UI", sans-serif; background: #f0f0f1; }

	/* Le misure vere del menu di WordPress. */
	#adminmenu { width: 160px; background: #1d2327; margin: 0; padding: 0; list-style: none; float: left; }
	#adminmenu a { display: block; color: #f0f0f1; text-decoration: none; padding: 0; }
	#adminmenu .menu-top { min-height: 34px; position: relative; }
	#adminmenu .wp-menu-image { float: left; width: 36px; height: 34px; background-repeat: no-repeat; background-position: center; }
	#adminmenu .wp-menu-name { padding: 8px 0; }
	#adminmenu .current { background: #2271b1; }

	.accanto { margin-left: 180px; padding: 16px; }
	.accanto figure { margin: 0 0 14px; display: flex; align-items: center; gap: 12px; color: #50575e; }
	.accanto img { display: block; }
</style>
<ul id="adminmenu">
	${ voce( 'Bacheca', 20 ) }
	${ voce( 'quattroemme', 20, 'current' ) }
	${ voce( 'Articoli', 20 ) }
</ul>
<div class="accanto">
	${ [ 20, 32, 48, 64 ]
		.map(
			( misura ) =>
				`<figure><img src="${ comeSfondo }" width="${ misura }" height="${ misura }"><figcaption>${ misura } px</figcaption></figure>`
		)
		.join( '' ) }
</div>`;

const dove = join( MARCHIO, '_prova.html' );

writeFileSync( dove, pagina );

const browser = await chromium.launch( { executablePath: CHROME, headless: true } );
const scheda = await browser.newPage( {
	viewport: { width: 420, height: 230 },
	deviceScaleFactor: 3,
} );

await scheda.goto( pathToFileURL( dove ).href );
await scheda.screenshot( { path: join( MARCHIO, '_prova.png' ) } );
await browser.close();

console.log( 'scritto marchio/_prova.png' );
