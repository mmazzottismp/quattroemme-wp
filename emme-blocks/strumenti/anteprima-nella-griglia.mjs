/**
 * L'anteprima del tema come la vede chi apre Aspetto → Temi.
 *
 * PERCHE' SERVE UNO STRUMENTO APPOSTA. `screenshot.png` e' 1200 x 900, cioe'
 * 4:3, e guardato da solo sembra sempre a posto. Ma i due posti dove
 * WordPress lo mostra usano due riquadri diversi, e lo dice
 * `wp-admin/css/themes.css`:
 *
 *   - la GRIGLIA: `.theme-screenshot:after { padding-top: 66.66666% }`,
 *     cioe' 3:2, con `overflow: hidden` e l'immagine appoggiata in alto. Di
 *     900 px se ne vedono 800;
 *   - la scheda «Dettagli tema»: `padding-top: 75%`, cioe' 4:3. Li' si vede
 *     tutto.
 *
 * Il 22/11/2026 il marchio nell'angolo e' finito dentro ai 100 px che la
 * griglia taglia. Nella scheda grande c'era, nella griglia no, e dal file
 * non si vedeva.
 *
 * QUESTO STRUMENTO NON IMITA WORDPRESS: legge il suo foglio di stile vero da
 * un sito Local e lo applica a una scheda costruita con il suo stesso
 * markup. Se un domani WordPress cambia quel riquadro, lo scatto cambia da
 * solo.
 *
 *   node strumenti\anteprima-nella-griglia.mjs
 *   node strumenti\anteprima-nella-griglia.mjs --sito <nome del sito Local>
 */

import { readFileSync, existsSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { homedir } from 'node:os';

import { chromium } from 'playwright';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const PROGETTO = join( QUI, '..', '..' );
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';

const argomenti = process.argv.slice( 2 );
const sito = argomenti.includes( '--sito' )
	? argomenti[ argomenti.indexOf( '--sito' ) + 1 ]
	: 'quattroemme-dev';

const wpAdmin = join( homedir(), 'Local Sites', sito, 'app', 'public', 'wp-admin' );
const foglio = join( wpAdmin, 'css', 'themes.css' );

if ( ! existsSync( foglio ) ) {
	console.error( `Non trovo il foglio di stile di WordPress: ${ foglio }` );
	console.error( 'Serve un sito Local; con --sito <nome> se ne indica un altro.' );
	process.exit( 2 );
}

const anteprima = join( PROGETTO, 'emme-theme', 'screenshot.png' );

if ( ! existsSync( anteprima ) ) {
	console.error( 'Manca emme-theme/screenshot.png: lancia prima node strumenti\\anteprima.mjs' );
	process.exit( 2 );
}

const comeImmagine =
	'data:image/png;base64,' + readFileSync( anteprima ).toString( 'base64' );

/*
 * IL MARKUP E' QUELLO DI WORDPRESS, non una somiglianza: si legge in
 * `wp-admin/includes/theme.php` e nel modello `theme` di `theme.js`. Le
 * classi contano, perche' sono quelle su cui si appoggia il foglio di stile
 * che stiamo caricando.
 *
 * `.theme.active` e' la scheda del tema in uso, che e' il caso in cui Manuel
 * ha visto il difetto: li' la barra col nome diventa piena e colorata.
 */
const scheda = ( nome, attivo ) => `
	<div class="theme${ attivo ? ' active' : '' }" tabindex="0">
		<div class="theme-screenshot">
			<img src="${ comeImmagine }" alt="">
		</div>
		<div class="theme-id-container">
			<h2 class="theme-name">${
				attivo ? `<span>Tema attivo:</span> ${ nome }` : nome
			}</h2>
			<div class="theme-actions">
				<button class="button button-primary">Personalizza</button>
			</div>
		</div>
	</div>`;

const stili = readFileSync( foglio, 'utf8' );

/*
 * Lo schema colore «Moderno» dipinge di blu la barra del tema attivo. Non e'
 * il solo, ma e' quello che usa Manuel, ed e' il colore che si vede nella
 * sua schermata. La riga e' presa da `wp-admin/css/colors/modern/colors.css`.
 */
const pagina = `<!DOCTYPE html><meta charset="utf-8">
<style>
	body { margin: 0; background: #f0f0f1; font: 13px -apple-system, "Segoe UI", sans-serif; color: #3c434a; }
	.theme-browser { padding: 24px; overflow: hidden; }
	.theme-browser .theme { width: 30.6%; }
	.schermo { width: 1100px; }
	h1 { font: 400 23px -apple-system, "Segoe UI", sans-serif; padding: 0 24px; margin: 18px 0 0; }
</style>
<style>${ stili }</style>
<style>
	.theme-browser .theme.active .theme-name { background: #3858e9; }
</style>
<div class="schermo">
	<h1>Temi</h1>
	<div class="theme-browser rendered">
		${ scheda( 'quattroemme Theme', true ) }
		${ scheda( 'Twenty Twenty-Five', false ) }
		${ scheda( 'Twenty Twenty-Four', false ) }
	</div>
</div>`;

const dove = join( PROGETTO, 'marchio', '_griglia.html' );

writeFileSync( dove, pagina );

const browser = await chromium.launch( { executablePath: CHROME, headless: true } );
const scheda_ = await browser.newPage( {
	viewport: { width: 1140, height: 420 },
	deviceScaleFactor: 2,
} );

await scheda_.goto( pathToFileURL( dove ).href );
await scheda_.evaluate( () => document.fonts.ready );
await scheda_.waitForTimeout( 200 );

/*
 * QUANTO SE NE VEDE, misurato sulla scheda vera e non calcolato a mano.
 */
const misure = await scheda_.evaluate( () => {
	const riquadro = document.querySelector( '.theme.active .theme-screenshot' );
	const immagine = riquadro.querySelector( 'img' );

	return {
		riquadro: Math.round( riquadro.getBoundingClientRect().height ),
		immagine: Math.round( immagine.getBoundingClientRect().height ),
	};
} );

await scheda_.screenshot( { path: join( PROGETTO, 'marchio', '_griglia.png' ) } );
await browser.close();

const quota = misure.riquadro / misure.immagine;
const visibili = Math.round( 900 * quota );

console.log( '\nL anteprima dentro alla griglia dei temi' );
console.log( '=======================================\n' );
console.log( `  foglio di stile  ${ foglio }` );
console.log( `  del nostro file di 900 px se ne vedono ${ visibili }` );
console.log( `  gli ultimi ${ 900 - visibili } px la griglia li taglia` );
console.log( '\n  scritto marchio/_griglia.png: guardarlo.' );
