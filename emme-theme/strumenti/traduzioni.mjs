/**
 * Produce i file di traduzione del tema.
 *
 * LA FONTE
 *
 * Una sola: `languages/it_IT.json`, un oggetto inglese -> italiano, scritto a
 * mano e versionato. Da li' escono gli altri file, che invece sono prodotti e
 * non si toccano.
 *
 * COSA TRADUCE, DAVVERO
 *
 * Quasi tutto quello che si legge del tema nell'editor non sta in una
 * chiamata di funzione: sta dentro `theme.json` e dentro le variazioni di
 * stile. Sono i **nomi** dei colori, delle spaziature, delle dimensioni del
 * testo, dei caratteri e delle ombre - quelli che compaiono passando il mouse
 * sopra un pallino della tavolozza.
 *
 * WordPress li sa tradurre da solo, ma li cerca con un **contesto** davanti,
 * e il contesto non lo scegliamo noi: e' dichiarato in
 * `wp-includes/theme-i18n.json` ed e' il nome del campo. Il nome di un colore
 * si cerca come `Color name` + 0x04 + il testo. Sbagliare contesto vuol dire
 * che la traduzione non si trova e resta l'inglese, senza che nessuno lo
 * segnali: e' il motivo per cui le chiavi del catalogo sono fatte cosi'.
 *
 * Il giro lo fa `WP_Theme_JSON_Resolver::translate()`, che chiama
 * `translate_settings_using_i18n_schema()` con il dominio del tema.
 *
 * IL NOME DEL FILE: `it_IT`, NON `emme-theme-it_IT`
 *
 * E' la differenza che ha tenuto il tema in inglese per giorni. **Un tema
 * che si porta le traduzioni nella propria cartella le nomina con il solo
 * nome della lingua**; il nome del dominio davanti lo vuole solo chi le mette
 * in `wp-content/languages`. Sta scritto nel core, in
 * `_load_textdomain_just_in_time()` (wp-includes/l10n.php):
 *
 *     // Themes with their language directory outside of WP_LANG_DIR
 *     // have a different file name.
 *     if ( str_starts_with( $path, $template_directory ) || ... ) {
 *         $mofile = "{$path}{$locale}.mo";
 *     } else {
 *         $mofile = "{$path}{$domain}-{$locale}.mo";
 *     }
 *
 * e poi `load_textdomain()` prova per primo lo stesso nome con `.l10n.php`
 * al posto di `.mo`. Quindi il file giusto e' `languages/it_IT.l10n.php`.
 *
 * Chiamandolo `emme-theme-it_IT.l10n.php` WordPress non lo cercava nemmeno:
 * nessun errore, nessun avviso, e tutti i nomi del tema - colori,
 * spaziature, ombre - mostrati in inglese nell'editor. Manuel se n'e' accorto
 * due volte, prima su «1 - smallest» e poi su «Light, Medium, Strong».
 *
 * I PLUGIN sono l'altro caso: loro il dominio davanti ce l'hanno, ed e' il
 * motivo per cui le stringhe del plugin si vedevano tradotte benissimo
 * mentre quelle del tema no.
 *
 * COSA PRODUCE
 *
 * 1. `it_IT.l10n.php` — le traduzioni che WordPress legge davvero.
 *    Formato introdotto dalla 6.5: un array con le intestazioni e la chiave
 *    `messages`. Si legge in
 *    wp-includes/l10n/class-wp-translation-file-php.php.
 *
 * 2. `it_IT.po` — non serve a WordPress, serve alle persone: e' il formato
 *    che aprono Poedit e Loco Translate, quindi e' il file da mandare a un
 *    traduttore il giorno che servira' il tedesco.
 *
 * Niente file JSON per gli script: il tema non ha JavaScript.
 *
 * PERCHE' UN GENERATORE E NON WP-CLI
 *
 * `wp i18n make-pot` e `make-php` stanno dentro WP-CLI, che su questo
 * computer non c'e' e non si puo' installare senza privilegi di
 * amministratore. I formati pero' sono documentati e leggibili dal codice di
 * WordPress. E comunque `make-pot` non leggerebbe `theme.json`.
 *
 * Si lancia con `node strumenti/traduzioni.mjs` dalla cartella del tema.
 * Nessuna dipendenza: solo Node.
 */

import { readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const TEMA = join( QUI, '..' );
const LINGUE = join( TEMA, 'languages' );

// Il carattere che separa il contesto dal testo in gettext. Scritto come
// escape e non alla lettera: alla lettera e' invisibile, e una cosa
// invisibile dentro un sorgente prima o poi sparisce.
const SEPARATORE = '\u0004';

const DOMINIO = 'emme-theme';
const LINGUA = 'it_IT';

/**
 * Una stringa come la scrive il PHP, fra apici singoli.
 *
 * Dentro gli apici singoli il PHP riconosce due soli scappamenti, la barra
 * rovesciata e l'apice stesso: tutto il resto, a capo compresi, e' letterale.
 * Le stringhe con un contesto portano dentro il carattere 0x04, che fra apici
 * singoli finirebbe nel file com'e', invisibile e facile da rompere con un
 * salvataggio distratto: per quelle si usano le virgolette doppie, dove
 * `\x04` si scrive e si rilegge.
 *
 * @param {string} testo Il testo.
 * @return {string} Il letterale PHP, virgolette comprese.
 */
function perPhp( testo ) {
	const s = String( testo );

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
	domain: DOMINIO,
	language: LINGUA,
	'plural-forms': 'nplurals=2; plural=(n != 1);',
	'x-generator': 'strumenti/traduzioni.mjs',
};

// 1. Il file PHP, quello che WordPress legge davvero.
const dati = { ...intestazioni, messages: Object.fromEntries( voci ) };

writeFileSync(
	join( LINGUE, `${ LINGUA }.l10n.php` ),
	'<?php\n' +
		'// Prodotto da strumenti/traduzioni.mjs: non si modifica a mano.\n' +
		'// La fonte e languages/it_IT.json.\n\n' +
		'return ' +
		arrayPhp( dati ) +
		';\n',
	'utf8'
);

// 2. Il PO, per le persone e per i traduttori che verranno.
//
// Il contesto qui NON va dentro al msgid: va scritto a parte, su una riga
// `msgctxt`. Mettendolo nel msgid, come se fosse parte del testo, Poedit
// mostrerebbe un carattere di controllo in mezzo alla frase e il file
// rimandato indietro non combacerebbe piu' con niente.
const righe = [
	'# Traduzione italiana di quattroemme Theme.',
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

for ( const [ chiave, it ] of voci ) {
	const pezzi = chiave.split( SEPARATORE );
	const en = pezzi.pop();
	const contesto = pezzi.join( SEPARATORE );

	if ( '' !== contesto ) {
		righe.push( `msgctxt "${ perPo( contesto ) }"` );
	}

	righe.push( `msgid "${ perPo( en ) }"`, `msgstr "${ perPo( it ) }"`, '' );
}

writeFileSync( join( LINGUE, `${ LINGUA }.po` ), righe.join( '\n' ), 'utf8' );

console.log( `Catalogo: ${ voci.length } stringhe.` );
console.log( `Scritti: ${ LINGUA }.l10n.php, ${ LINGUA }.po` );
