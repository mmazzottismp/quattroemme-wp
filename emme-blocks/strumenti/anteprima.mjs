/**
 * L'anteprima del tema: si fotografa una pagina vera, non si disegna.
 *
 * COS'E' L'ANTEPRIMA. Nella griglia dei temi di WordPress ogni tema si
 * presenta con `screenshot.png`, 1200 x 900. La nostra era un segnaposto -
 * una fascia verde e tre rettangoli grigi - messo li' il 04/11/2026 e mai
 * piu' toccato. Accanto a quelle dei temi fatti bene, che sono la fotografia di una
 * pagina finita, faceva la figura che faceva.
 *
 * COSA FA QUESTO. Apre la pagina composta da `vetrina/componi-anteprima.php`
 * a 1200 x 900 esatti, le appoggia il marchio nell'angolo e la salva. Si
 * rifa' con un comando ogni volta che il tema cambia, invece di invecchiare.
 *
 * DUE ATTENZIONI IMPARATE SUL CAMPO:
 *
 *   - si aspetta `document.fonts.ready` prima di scattare. Con
 *     `font-display: swap` il browser dispone il testo con il carattere di
 *     ripiego e lo rifa' quando arriva quello vero: chi scatta prima
 *     fotografa il ripiego, e le righe vanno a capo in un altro punto;
 *   - il marchio si appoggia **dentro alla pagina** prima dello scatto, non
 *     sopra all'immagine dopo. Cosi' e' il browser a comporlo, con la sua
 *     ombra e la sua trasparenza, e non c'e' un secondo strumento che deve
 *     indovinare le stesse misure.
 *
 *   node strumenti\anteprima.mjs
 *   node strumenti\anteprima.mjs --indirizzo http://altro-sito.local/pagina/
 */

import { readFileSync, existsSync, statSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

import { chromium } from 'playwright';

import { stiliDelTema } from '../banco/stili-tema.mjs';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const PROGETTO = join( QUI, '..', '..' );
const CHROME = 'C:/Program Files/Google/Chrome/Application/chrome.exe';

/* Le misure che WordPress si aspetta per `screenshot.png`. */
const LARGHEZZA = 1200;
const ALTEZZA = 900;

/*
 * IL FONDO DELL'ANTEPRIMA NON SI VEDE, E NON DI POCO.
 *
 * Il file e' 1200 x 900, cioe' 4:3, ed e' la misura che WordPress chiede. Ma
 * i due posti dove si vede lo mostrano in due riquadri DIVERSI, e si legge
 * in `wp-admin/css/themes.css`:
 *
 *   - la GRIGLIA dei temi: `.theme-screenshot:after { padding-top:
 *     66.66666% }`, cioe' **3:2**, con `overflow: hidden` e l'immagine
 *     appoggiata in alto. Di 900 px se ne vedono 800: gli ultimi 100
 *     spariscono;
 *   - la scheda «Dettagli tema»: `padding-top: 75%`, cioe' 4:3. Li' si vede
 *     tutto.
 *
 * Il 22/11/2026 Manuel ha notato che il marchio spariva quando il tema e'
 * attivo. Non lo copriva niente: stava a 26 px dal fondo, dentro ai 100 px
 * che la griglia taglia via, e quel che restava sbucava proprio dove
 * comincia la barra blu col nome del tema attivo. Nella scheda grande si
 * vedeva intero, ed e' per questo che sembrava a posto.
 *
 * Quindi il marchio si appoggia dentro alla parte che si vede SEMPRE, e il
 * numero si calcola invece di scriverlo a mano.
 */
const RIQUADRO_GRIGLIA = 3 / 2;
const ALTEZZA_VISIBILE = Math.round( LARGHEZZA / RIQUADRO_GRIGLIA );
const TAGLIATI = ALTEZZA - ALTEZZA_VISIBILE;

/* L'aria fra il marchio e il bordo utile. */
const ARIA = 26;

/*
 * E DOVE LO SI METTE, VISTO CHE IN FONDO NON SI PUO'.
 *
 * Spostarlo e basta non bastava: tirato su di 100 px finiva **sopra alla
 * terza scheda**, e un marchio che copre del testo e' un difetto diverso ma
 * altrettanto brutto.
 *
 * Quindi non si sceglie: si MISURA. Lo strumento cerca le fasce orizzontali
 * vuote nella meta' destra della pagina - dove non c'e' testo, immagini,
 * pulsanti ne' schede col loro fondo - e appoggia il marchio nella piu'
 * bassa in cui ci sta, dentro alla parte che la griglia mostra.
 *
 * Sulla pagina del 22/11/2026 la fascia buona e' fra 498 e 643: lo spazio
 * fra il riquadro scuro dell'eroe e la fila delle schede, alto 145 px. Ma il
 * numero non si scrive qui: se un domani la pagina cambia, lo strumento ne
 * trova un'altra da solo.
 */
const META = 600;
const FASCIA_MINIMA = 20;

const argomenti = process.argv.slice( 2 );
const dove = argomenti.includes( '--indirizzo' )
	? argomenti[ argomenti.indexOf( '--indirizzo' ) + 1 ]
	: 'http://quattroemme-dev.local/anteprima-tema/';

const marchio = join( PROGETTO, 'marchio', 'marchio-360.png' );

if ( ! existsSync( marchio ) ) {
	console.error( 'Manca marchio/marchio-360.png: lancia prima python marchio\\prepara-marchio.py' );
	process.exit( 2 );
}

if ( ! existsSync( CHROME ) ) {
	console.error( `Non trovo Chrome in ${ CHROME }.` );
	process.exit( 2 );
}

const comeImmagine =
	'data:image/png;base64,' + readFileSync( marchio ).toString( 'base64' );

const browser = await chromium.launch( {
	executablePath: CHROME,
	headless: true,
	// Local risponde solo su IPv4, e il file hosts di Windows mette ::1 per
	// primo: senza questa riga Chrome prova l'indirizzo sbagliato e aspetta.
	args: [ '--host-resolver-rules=MAP *.local 127.0.0.1' ],
} );

const pagina = await browser.newPage( {
	viewport: { width: LARGHEZZA, height: ALTEZZA },
	deviceScaleFactor: 2,
} );

const risposta = await pagina.goto( dove, { waitUntil: 'networkidle', timeout: 45000 } ).catch( () => null );

if ( ! risposta || ! risposta.ok() ) {
	console.error( `La pagina non risponde: ${ dove }` );
	console.error( 'Il sito e acceso in Local? La pagina e stata composta?' );
	await browser.close();
	process.exit( 2 );
}

/*
 * FUORI LA TESTATA E IL PIE' DEL SITO.
 *
 * Il modello «pagina intera» del tema toglie il titolo, non la testata: nel
 * primo scatto, sopra all'anteprima, c'era il nome del sito di prova e il
 * menu con dentro tutte le pagine di collaudo - «Diagnosi carosello»,
 * «Rotazioni e 3D, guardale bene». Roba nostra, non roba da mostrare.
 *
 * Non si aggiunge un modello al tema per questo: l'anteprima e' una
 * fotografia, e si decide qui cosa inquadrare.
 */
await pagina.evaluate( () => {
	document.querySelectorAll( 'body > header, body > footer, .wp-site-blocks > header, .wp-site-blocks > footer' ).forEach( ( pezzo ) => pezzo.remove() );

	// E la barra di amministrazione, se chi fotografa e' collegato.
	document.getElementById( 'wpadminbar' )?.remove();
	document.documentElement.style.setProperty( 'margin-top', '0', 'important' );
} );

/*
 * I COLORI DI FABBRICA, e non quelli del sito di prova.
 *
 * Il sito dove la pagina viene composta ha una variante di stile attiva -
 * 4MStudio, applicata da `componi-vetrina.php` - e quella variante cambia la
 * tavolozza: nel primo scatto il verde salvia del tema usciva **mattone**.
 * Un'anteprima che mostra colori che il tema non ha appena installato
 * promette una cosa per un'altra.
 *
 * Si rimettono quindi le variabili dichiarate dal `theme.json`, cioe'
 * esattamente quelle che vede chi installa il tema e non tocca niente. La
 * funzione e' la stessa che usa il controllo automatico dell'editor.
 */
const variabili = stiliDelTema( join( PROGETTO, 'emme-theme', 'theme.json' ), 'body' );

await pagina.addStyleTag( { content: variabili } );

// I caratteri, prima di tutto. Vedi la nota in testa.
await pagina.evaluate( () => document.fonts.ready );
await pagina.waitForTimeout( 400 );

/*
 * QUANTO E' ALTA LA PAGINA si misura ADESSO, non dopo.
 *
 * Prima il controllo stava in fondo, dopo aver appoggiato il marchio: e
 * diceva «la pagina sborda» anche quando era alta esattamente 900, perche'
 * il marchio e' aggiunto al corpo della pagina. Un avviso che grida al lupo
 * si smette di leggere, e allora tanto vale non averlo.
 */
const dimensioni = await pagina.evaluate( () => ( {
	larghezza: document.documentElement.clientWidth,
	altezza: document.documentElement.clientHeight,
	quantoSborda: Math.max( 0, document.documentElement.scrollHeight - window.innerHeight ),
} ) );

/*
 * DOVE C'E' POSTO, misurato sulla pagina.
 *
 * Si guardano le righe della meta' destra una per una: occupata e' una riga
 * dove passa del testo, un'immagine, un pulsante o una scheda col suo fondo.
 * Quello che resta sono le fasce vuote, e il marchio va nella piu' bassa in
 * cui ci sta per intero, dentro alla parte che la griglia dei temi mostra.
 */
const fasceVuote = await pagina.evaluate( ( [ meta, minima, fino ] ) => {
	const occupata = new Array( fino ).fill( false );

	document.querySelectorAll( '*' ).forEach( ( pezzo ) => {
		const r = pezzo.getBoundingClientRect();

		// Le fasce larghe quanto la pagina sono fondi, non contenuto.
		if ( r.width < 4 || r.height < 4 || r.width > 1150 || r.right < meta ) {
			return;
		}

		const stile = getComputedStyle( pezzo );
		const siVede =
			stile.backgroundColor !== 'rgba(0, 0, 0, 0)' ||
			stile.backgroundImage !== 'none' ||
			stile.borderTopWidth !== '0px' ||
			[ 'IMG', 'SVG', 'VIDEO' ].includes( pezzo.tagName ) ||
			( pezzo.children.length === 0 && pezzo.textContent.trim() !== '' );

		if ( ! siVede ) {
			return;
		}

		for ( let y = Math.max( 0, Math.round( r.top ) ); y < Math.min( fino, Math.round( r.bottom ) ); y++ ) {
			occupata[ y ] = true;
		}
	} );

	const fasce = [];
	let inizio = null;

	for ( let y = 0; y <= fino; y++ ) {
		const piena = y === fino || occupata[ y ];

		if ( ! piena && inizio === null ) {
			inizio = y;
		}

		if ( piena && inizio !== null ) {
			if ( y - inizio >= minima ) {
				fasce.push( { da: inizio, a: y } );
			}

			inizio = null;
		}
	}

	return fasce;
}, [ META, FASCIA_MINIMA, ALTEZZA_VISIBILE ] );

/*
 * IL MARCHIO, dove l'ha chiesto Manuel il 21/11/2026: a destra, su una
 * pastiglia chiara con un'ombra morbida, perche' il rendering ha i suoi
 * volumi e appoggiato direttamente sulla pagina si confonderebbe con le
 * schede.
 *
 * L'altezza della pastiglia si conosce solo dopo averla messa, quindi si
 * appoggia prima in fondo alla parte visibile e poi la si sposta nella
 * fascia vuota buona.
 */
const fondoDelMarchio = await pagina.evaluate( ( [ immagine, daSotto ] ) => {
	const angolo = document.createElement( 'div' );

	angolo.setAttribute(
		'style',
		[
			'position: fixed',
			'right: 26px',
			`bottom: ${ daSotto }px`,
			'z-index: 9999',
			'background: rgba(251, 251, 249, .94)',
			'border-radius: 22px',
			'padding: 14px 20px',
			'box-shadow: 0 10px 30px rgba(45, 42, 38, .18)',
			'line-height: 0',
		].join( ';' )
	);

	const img = document.createElement( 'img' );

	img.src = immagine;
	img.width = 118;
	img.alt = '';
	img.style.display = 'block';

	angolo.appendChild( img );
	angolo.id = 'marchio-dell-anteprima';
	document.body.appendChild( angolo );

	const r = angolo.getBoundingClientRect();

	return { alto: Math.round( r.height ), basso: Math.round( r.bottom ) };
}, [ comeImmagine, TAGLIATI + ARIA ] );

/*
 * E ADESSO NELLA FASCIA VUOTA PIU' BASSA IN CUI CI STA.
 *
 * Piu' bassa perche' un marchio e' una firma: sta in fondo, non in mezzo
 * alla pagina. Se nessuna fascia lo contiene resta dov'e', appena sopra al
 * taglio, e il verdetto in fondo lo dice.
 */
const buona = fasceVuote
	.filter( ( fascia ) => fascia.a - fascia.da >= fondoDelMarchio.alto )
	.pop();

if ( buona ) {
	const alto = buona.da + Math.round( ( buona.a - buona.da - fondoDelMarchio.alto ) / 2 );

	await pagina.evaluate(
		( [ sotto ] ) => {
			document.getElementById( 'marchio-dell-anteprima' ).style.bottom = `${ sotto }px`;
		},
		[ ALTEZZA - alto - fondoDelMarchio.alto ]
	);

	fondoDelMarchio.basso = alto + fondoDelMarchio.alto;
}

await pagina.waitForTimeout( 250 );

const destinazione = join( PROGETTO, 'emme-theme', 'screenshot.png' );
const prima = existsSync( destinazione ) ? statSync( destinazione ).size : 0;

await pagina.screenshot( { path: destinazione, scale: 'css' } );

await browser.close();

const dopo = statSync( destinazione ).size;

console.log( '\nL anteprima del tema' );
console.log( '====================\n' );
console.log( `  pagina     ${ dove }` );
console.log( `  misure     ${ dimensioni.larghezza } x ${ dimensioni.altezza }` );
console.log( `  scritta    emme-theme/screenshot.png, ${ ( dopo / 1024 ).toFixed( 1 ) } kB${ prima ? ` (prima erano ${ ( prima / 1024 ).toFixed( 1 ) })` : '' }` );

/*
 * IL MARCHIO DEVE STARE DENTRO ALLA PARTE CHE SI VEDE.
 *
 * Non e' un dettaglio di stile: nella griglia dei temi il fondo
 * dell'immagine non esiste, e un marchio appoggiato li' sparisce senza che
 * nessuno se ne accorga. E' successo, e l'ha visto Manuel.
 */
const dentro = fondoDelMarchio.basso <= ALTEZZA_VISIBILE;

console.log( '\n  La griglia dei temi mostra solo i primi' );
console.log( `  ${ ALTEZZA_VISIBILE } px dei ${ ALTEZZA }: gli ultimi ${ TAGLIATI } li taglia.` );
console.log(
	`  fasce vuote a destra: ${
		fasceVuote.map( ( f ) => `${ f.da }-${ f.a }` ).join( ', ' ) || 'nessuna'
	}`
);
console.log(
	buona
		? `  il marchio sta nella fascia ${ buona.da }-${ buona.a }, e finisce a ${ fondoDelMarchio.basso } px.`
		: `  ATTENZIONE: nessuna fascia vuota lo contiene; e rimasto sopra al taglio, a ${ fondoDelMarchio.basso } px.`
);
console.log( dentro ? '  si vede tutto.' : '  ATTENZIONE: finisce nel pezzo tagliato.' );

if ( dimensioni.quantoSborda > 2 ) {
	console.log( `\n  ATTENZIONE: la pagina e piu alta della finestra di ${ dimensioni.quantoSborda } px.` );
	console.log( '  Quello che sta sotto non entra nell anteprima: accorciarla.' );
}

process.exit( dentro ? 0 : 1 );
