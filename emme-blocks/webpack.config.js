/**
 * La compilazione, con un'aggiunta sola.
 *
 * PERCHE' ESISTE QUESTO FILE.
 *
 * `wp-scripts` trova da solo i punti di partenza leggendo i `block.json`:
 * ogni blocco ha il suo `editorScript`, e da li' nasce un file compilato. E'
 * il motivo per cui finora questo file non serviva.
 *
 * Il pannello dei campi personalizzati pero' **non e' un blocco**: e' un
 * riquadro nella colonna dell'editor, e nessun `block.json` lo nomina. Senza
 * questa aggiunta non verrebbe compilato affatto - e non con un errore, ma
 * semplicemente non esisterebbe.
 *
 * Il resto della configurazione resta quella di WordPress, presa com'e':
 * `entry` e' una funzione, va chiamata, e il risultato si allarga.
 *
 * Documentato in «Working with JavaScript for the Block Editor» e in
 * @wordpress/scripts, sezione «Extending the webpack config».
 */

const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

/**
 * I punti di partenza nostri, oltre a quelli dei blocchi.
 *
 * La chiave e' il nome del file che esce in `build/`, e lo stesso nome sta
 * in `inc/Campi/Registro.php`: una prova controlla che i due combacino.
 */
const NOSTRI = {
	'pannello-campi': path.resolve( __dirname, 'src/pannelli/campi/index.js' ),
};

/**
 * Aggiunge i nostri punti di partenza a una configurazione.
 *
 * @param {Object} configurazione Una configurazione di webpack.
 * @return {Object} La stessa, con i nostri punti di partenza in piu'.
 */
function conINostri( configurazione ) {
	const diPartenza =
		'function' === typeof configurazione.entry
			? configurazione.entry()
			: configurazione.entry;

	return {
		...configurazione,
		entry: { ...diPartenza, ...NOSTRI },
	};
}

/*
 * WordPress esporta un oggetto solo, oppure un elenco di due quando la
 * compilazione dei moduli sperimentali e' accesa. Noi non la accendiamo, ma
 * guardarlo costa una riga e evita una rottura silenziosa il giorno che
 * cambiasse.
 */
module.exports = Array.isArray( defaultConfig )
	? [ conINostri( defaultConfig[ 0 ] ), ...defaultConfig.slice( 1 ) ]
	: conINostri( defaultConfig );
