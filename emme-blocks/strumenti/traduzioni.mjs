/**
 * Produce i file di traduzione che WordPress sa leggere.
 *
 * LA FONTE
 *
 * Una sola: `languages/it_IT.json`, un oggetto inglese -> italiano, scritto a
 * mano e versionato. Da li' escono tutti gli altri file, che invece sono
 * prodotti e non si toccano.
 *
 * PERCHE' UN GENERATORE NOSTRO
 *
 * Gli strumenti standard (`wp i18n make-pot`, `make-php`, `make-json`) stanno
 * dentro WP-CLI, che su questo computer non c'e' e non si puo' installare
 * senza privilegi di amministratore. I formati pero' sono documentati e
 * leggibili dal codice di WordPress, quindi si producono da qui. Niente di
 * magico: un file PHP che restituisce un array e dei file JSON.
 *
 * COSA PRODUCE
 *
 * 1. `emme-blocks-it_IT.l10n.php` — le traduzioni del PHP. Formato
 *    introdotto da WordPress 6.5: un array con le intestazioni e la chiave
 *    `messages`. Si legge in wp-includes/l10n/class-wp-translation-file-php.php.
 *
 * 2. `emme-blocks-it_IT-<md5>.json` — una per ogni script compilato, nel
 *    formato JED 1.x. L'md5 e' quello del percorso del file DENTRO il
 *    plugin, senza `.min`: lo calcola cosi' `_load_script_textdomain_from_src`
 *    in wp-includes/l10n.php, e il nome va indovinato esatto o il file non
 *    viene nemmeno cercato.
 *
 * 3. `emme-blocks-it_IT.po` — non serve a WordPress, serve alle persone: e'
 *    il formato che aprono Poedit e Loco Translate, quindi e' il file da
 *    mandare a un traduttore il giorno che servira' il tedesco.
 *
 * Si lancia con `npm run traduzioni`, dopo `npm run build`.
 */

import { createHash } from 'node:crypto';
import { readdirSync, readFileSync, writeFileSync, existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const PLUGIN = join( QUI, '..' );
const LINGUE = join( PLUGIN, 'languages' );

// Il carattere che separa il contesto dal testo in gettext. Scritto come
// escape e non alla lettera: alla lettera e invisibile, e una cosa
// invisibile dentro un sorgente prima o poi sparisce.
const SEPARATORE = '\u0004';

const DOMINIO = 'emme-blocks';
const LINGUA = 'it_IT';

/**
 * Elenca i file JavaScript compilati, con il percorso che usa WordPress.
 *
 * Il percorso e' relativo alla cartella del plugin e con le barre in avanti,
 * perche' e' quello che finisce nell'md5. Su Windows le barre vanno girate a
 * mano: un md5 calcolato su `build\blocks\...` non corrisponde a niente.
 *
 * @param {string} cartella Da dove partire.
 * @param {string} prefisso Percorso gia' accumulato.
 * @return {string[]} I percorsi relativi.
 */
/**
 * Le stringhe che uno script compilato chiede di tradurre.
 *
 * NON «le parole che compaiono nel file»: quelle che vengono PASSATE a
 * una funzione di traduzione con il nostro dominio. Compilato,
 * `__( 'Testo', 'emme-blocks' )` diventa `"Testo","emme-blocks"`, e
 * `_x( 'Testo', 'contesto', 'emme-blocks' )` diventa tre pezzi.
 *
 * La differenza non e' accademica: cercare le parole come testo
 * semplice porta dentro anche quelle che compaiono per caso - un nome
 * di classe, un pezzo di commento - e sono decine.
 *
 * @param {string} sorgente Il file compilato.
 * @return {Set<string>} Le chiavi del catalogo, con il contesto davanti.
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

			// Tre pezzi: il secondo e' il contesto, e nel catalogo sta
			// davanti al testo, separato dal carattere 0x04.
			const contesto = JSON.parse( '"' + trovata[ 2 ] + '"' );

			fuori.add( contesto + SEPARATORE + testo );
		} catch {
			// Una stringa che non si riesce a rileggere non e' una nostra
			// chiamata: si salta.
			continue;
		}
	}

	return fuori;
}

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
 * Una stringa come la scrive il PHP, fra apici singoli.
 *
 * Dentro gli apici singoli il PHP riconosce due soli scappamenti, la barra
 * rovesciata e l'apice stesso: tutto il resto, a capo compresi, e' letterale.
 *
 * @param {string} testo Il testo.
 * @return {string} Il letterale PHP, virgolette comprese.
 */
function perPhp( testo ) {
	const s = String( testo );

	// Le stringhe con un contesto portano dentro il carattere di controllo
	// 0x04, che separa il contesto dal testo (lo compone cosi'
	// WP_Translation_Controller::translate). Dentro gli apici singoli quel
	// carattere finirebbe nel file cosi' com'e', invisibile e facile da
	// rompere con un salvataggio distratto: per quelle si usano le virgolette
	// doppie, dove \x04 si scrive e si legge.
	if ( s.includes( SEPARATORE ) ) {
		return (
			'"' +
			s
				.replace( /\\/g, '\\\\' )
				.replace( /"/g, '\\"' )
				.replace( /\$/g, '\\$' )
				.split( SEPARATORE )
				.join( '\\x04' ) +
			'"'
		);
	}

	return "'" + s.replace( /\\/g, '\\\\' ).replace( /'/g, "\\'" ) + "'";
}

/**
 * Un array PHP scritto a mano, invece che rattoppando del JSON.
 *
 * Lo scrive riga per riga perche' il risultato lo deve poter leggere una
 * persona: e' un file che finisce nel pacchetto e che un giorno qualcuno
 * aprira' per capire perche' una parola non e' tradotta.
 *
 * @param {Object} oggetto Le coppie da scrivere.
 * @param {string} rientro Rientro di partenza.
 * @return {string} Il testo dell'array.
 */
function arrayPhp( oggetto, rientro = '' ) {
	const dentro = rientro + '\t';
	const righe = [];

	for ( const [ chiave, valore ] of Object.entries( oggetto ) ) {
		const scritto =
			null !== valore && 'object' === typeof valore && ! Array.isArray( valore )
				? arrayPhp( valore, dentro )
				: perPhp( valore );

		righe.push( `${ dentro }${ perPhp( chiave ) } => ${ scritto },` );
	}

	return `array(\n${ righe.join( '\n' ) }\n${ rientro })`;
}

/**
 * Una stringa come la scrive il formato PO: virgolette doppie e scappamenti.
 *
 * @param {string} testo Il testo.
 * @return {string} Il testo pronto per il file.
 */
function perPo( testo ) {
	return testo
		.replace( /\\/g, '\\\\' )
		.replace( /"/g, '\\"' )
		.replace( /\n/g, '\\n' )
		.replace( /\t/g, '\\t' );
}

const catalogo = JSON.parse( readFileSync( join( LINGUE, `${ LINGUA }.json` ), 'utf8' ) );
const voci = Object.entries( catalogo.messaggi ?? {} );

if ( 0 === voci.length ) {
	console.error( 'Il catalogo e vuoto: non c e niente da generare.' );
	process.exit( 1 );
}

// Le intestazioni che WordPress si aspetta di trovare. `plural-forms` serve
// anche senza plurali: il lettore la cerca e senza di lei usa un ripiego.
const intestazioni = {
	'domain': DOMINIO,
	'language': LINGUA,
	'plural-forms': 'nplurals=2; plural=(n != 1);',
	'x-generator': 'strumenti/traduzioni.mjs',
};

// 1. Il file PHP, quello che WordPress legge davvero.
const messaggi = Object.fromEntries( voci );
const dati = { ...intestazioni, messages: messaggi };

writeFileSync(
	join( LINGUE, `${ DOMINIO }-${ LINGUA }.l10n.php` ),
	'<?php\n' +
		'// Prodotto da strumenti/traduzioni.mjs: non si modifica a mano.\n' +
		'// La fonte e languages/it_IT.json.\n\n' +
		'return ' +
		arrayPhp( dati ) +
		';\n',
	'utf8'
);

// 2. Un JSON per ogni script compilato, con DENTRO SOLO LE SUE PAROLE.
//
// Fino al 19/11/2026 ognuno si portava il catalogo intero: venticinque
// file identici da 116 kB, cioe' 2,8 MB su 2,9 di roba ripetuta, che
// cresceva di 116 kB a ogni blocco nuovo. Adesso ogni file ha le stringhe
// che quello script chiede davvero: 772 kB in tutto, il 73% in meno.
//
// Il rischio di sbagliare - una parola in inglese in mezzo
// all'italiano - lo tiene `tests/prove-lingue.mjs`, che controlla che
// ogni chiamata di ogni script abbia la sua traduzione nel suo file.
const jedCon = ( scelte ) => ( {
	'translation-revision-date': catalogo.aggiornato ?? '',
	generator: 'strumenti/traduzioni.mjs',
	domain: 'messages',
	locale_data: {
		messages: {
			'': {
				domain: 'messages',
				lang: LINGUA,
				'plural-forms': intestazioni[ 'plural-forms' ],
			},
			...Object.fromEntries( scelte.map( ( [ en, it ] ) => [ en, [ it ] ] ) ),
		},
	},
} );

const script = scriptCompilati( join( PLUGIN, 'build' ), 'build' );
let scritti = 0;
let parole = 0;

for ( const relativo of script ) {
	const md5 = createHash( 'md5' ).update( relativo ).digest( 'hex' );

	const chieste = chiamateDi( readFileSync( join( PLUGIN, relativo ), 'utf8' ) );
	const sue = voci.filter( ( [ chiave ] ) => chieste.has( chiave ) );

	writeFileSync(
		join( LINGUE, `${ DOMINIO }-${ LINGUA }-${ md5 }.json` ),
		JSON.stringify( jedCon( sue ) ),
		'utf8'
	);

	parole += sue.length;
	scritti++;
}

// 3. Il PO, per le persone e per i traduttori che verranno.
const righe = [
	'# Traduzione italiana di quattroemme Blocks.',
	'# Prodotto da strumenti/traduzioni.mjs: la fonte e languages/it_IT.json.',
	'msgid ""',
	'msgstr ""',
	...Object.entries( intestazioni ).map(
		( [ chiave, valore ] ) => `"${ chiave }: ${ perPo( valore ) }\\n"`
	),
	'"MIME-Version: 1.0\\n"',
	'"Content-Type: text/plain; charset=UTF-8\\n"',
	'"Content-Transfer-Encoding: 8bit\\n"',
	'',
];

// Il contesto NON va dentro al msgid: va scritto a parte, su una riga
// `msgctxt`. Mettendocelo dentro, come se fosse parte del testo, Poedit
// mostra un carattere di controllo in mezzo alla frase e il file rimandato
// indietro da un traduttore non combacia piu' con niente. Il file PHP qui
// sopra invece la chiave composta la vuole proprio cosi', con lo 0x04:
// sono due formati diversi e vanno scritti ciascuno come vuole lui.
for ( const [ chiave, it ] of voci ) {
	const pezzi = chiave.split( SEPARATORE );
	const en = pezzi.pop();
	const contesto = pezzi.join( SEPARATORE );

	if ( '' !== contesto ) {
		righe.push( `msgctxt "${ perPo( contesto ) }"` );
	}

	righe.push( `msgid "${ perPo( en ) }"`, `msgstr "${ perPo( it ) }"`, '' );
}

writeFileSync( join( LINGUE, `${ DOMINIO }-${ LINGUA }.po` ), righe.join( '\n' ), 'utf8' );

console.log( `Catalogo: ${ voci.length } stringhe.` );
console.log( `Scritti: ${ DOMINIO }-${ LINGUA }.l10n.php, ${ scritti } file JSON, ${ DOMINIO }-${ LINGUA }.po` );
console.log( `Nei JSON, ${ parole } traduzioni in tutto invece di ${ scritti * voci.length }: ogni script si porta solo le sue.` );

if ( 0 === scritti ) {
	console.log( 'Nessuno script in build/: lancia prima "npm run build".' );
}
