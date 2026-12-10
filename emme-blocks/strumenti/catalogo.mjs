/**
 * Genera il catalogo dei blocchi: il documento scritto per una macchina.
 *
 * PERCHE' ESISTE QUESTO FILE
 *
 * `MANUALE.md` e' curatissimo e tagliato per il lettore sbagliato: parla per
 * titoli italiani («Fisarmonica quattroemme»), dice quali pannelli ha ogni
 * blocco, e non contiene un solo nome registrato ne' una riga di marcatura.
 * Dato in pasto a un modello non gli permette di scrivere una riga valida:
 * non sa come si chiama il blocco, non sa come si chiamano i suoi attributi,
 * non ha mai visto un `<!-- wp:emme/... -->`.
 *
 * Questo file genera l'altra meta': una scheda per blocco con il nome
 * registrato, gli attributi con tipo e valore predefinito, i vincoli di
 * annidamento, e soprattutto UN ESEMPIO DI MARCATURA SERIALIZZATA - il
 * commento con gli attributi cosi' come finisce dentro al contenuto del post.
 * Piu' il vocabolario degli stili, che e' gia' un JSON Schema, e i pattern
 * come esempi completi.
 *
 * Si genera, non si scrive: le fonti sono i block.json, lo schema degli stili
 * e i pattern, cioe' gli stessi file che il prodotto usa davvero. Un catalogo
 * scritto a mano racconterebbe il prodotto com'era il giorno in cui qualcuno
 * ha avuto voglia di scriverlo.
 *
 * USO
 *
 *     npm run catalogo
 */

import { readFileSync, writeFileSync, readdirSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const PLUGIN = join( QUI, '..' );
const BLOCCHI = join( PLUGIN, 'src', 'blocks' );
const USCITA = join( PLUGIN, 'CATALOGO.md' );

/**
 * Legge un file JSON.
 *
 * @param {...string} pezzi Il percorso.
 * @return {*} Il contenuto.
 */
function leggiJson( ...pezzi ) {
	return JSON.parse( readFileSync( join( PLUGIN, ...pezzi ), 'utf8' ) );
}

/**
 * Raccoglie tutto quello che si sa di ogni blocco.
 *
 * @return {Array<object>} I blocchi, in ordine di nome registrato.
 */
function raccogli() {
	const trovati = [];

	for ( const cartella of readdirSync( BLOCCHI ) ) {
		const file = join( BLOCCHI, cartella, 'block.json' );

		if ( ! existsSync( file ) ) {
			continue;
		}

		const dati = JSON.parse( readFileSync( file, 'utf8' ) );
		const indice = join( BLOCCHI, cartella, 'index.js' );
		const sorgente = existsSync( indice ) ? readFileSync( indice, 'utf8' ) : '';

		// Un blocco che salva `InnerBlocks.Content` contiene altri blocchi, e
		// nella marcatura ha un commento di apertura e uno di chiusura. Chi
		// salva `null` si scrive in un commento solo, che si chiude da se'.
		const annida = /return\s*<InnerBlocks\.Content\s*\/>/.test( sorgente );

		trovati.push( { cartella, annida, ...dati } );
	}

	return trovati.sort( ( a, b ) => a.name.localeCompare( b.name ) );
}

/*
 * Valori di esempio, per nome di attributo.
 *
 * Un esempio che mostra `{"testo":""}` non insegna niente: dice che
 * l'attributo esiste, non come si riempie. Qui ci sono i valori plausibili
 * per i nomi che tornano piu' spesso, cosi' la marcatura di esempio e' una
 * marcatura che si puo' incollare in una pagina e funziona.
 *
 * Quando il predefinito non e' vuoto si usa quello: e' gia' una risposta.
 */
const ESEMPI = {
	testo: 'Il testo che si legge',
	etichetta: 'Nome e cognome',
	descrizione: 'Una riga di spiegazione',
	segnaposto: 'Scrivi qui',
	url: 'https://esempio.it/pagina',
	nome: 'nome-campo',
	chiave: 'prezzo',
	prima: 'Prezzo: ',
	dopo: ' euro',
	separatore: ', ',
	titolo: 'Il titolo della scheda',
	icona: 'arrow-right',
	alt: 'Che cosa si vede nella fotografia',
	didascalia: 'La didascalia sotto la fotografia',
	tassonomia: 'category',
	tipo: 'testo',
	opzioni: [ 'Prima scelta', 'Seconda scelta' ],
	formato: 'j F Y',
};

/**
 * Scrive un valore di attributo come finisce dentro alla marcatura.
 *
 * @param {string} chiave      Il nome dell'attributo.
 * @param {object} definizione La definizione dell'attributo.
 * @return {*} Un valore di esempio.
 */
function valoreDiEsempio( chiave, definizione ) {
	const vuoto =
		undefined === definizione.default ||
		null === definizione.default ||
		'' === definizione.default;

	if ( ! vuoto ) {
		return definizione.default;
	}

	if ( undefined !== ESEMPI[ chiave ] ) {
		return ESEMPI[ chiave ];
	}

	// Un booleano ha due soli valori e si indovina; un numero pure.
	if ( 'boolean' === definizione.type ) {
		return false;
	}

	if ( 'number' === definizione.type || 'integer' === definizione.type ) {
		return 1;
	}

	/*
	 * Per il resto NON si inventa.
	 *
	 * Un attributo come `peso` o `allineamento` accetta una manciata di
	 * valori precisi, e il block.json non li dichiara: scrivere «un valore»
	 * sarebbe peggio di tacere, perche' un modello lo copierebbe e
	 * produrrebbe marcatura che WordPress ignora in silenzio - l'attributo
	 * sbagliato non da' errore, viene semplicemente buttato via.
	 *
	 * Finche' i valori ammessi non sono dichiarati nei block.json, questi
	 * attributi restano fuori dall'esempio e prendono il loro predefinito.
	 */
	return undefined;
}

/**
 * La marcatura di un blocco, com'e' scritta nel contenuto del post.
 *
 * @param {object}  blocco    Il blocco.
 * @param {object}  attributi Gli attributi da scrivere.
 * @param {string}  dentro    Quello che va fra apertura e chiusura.
 * @return {string} La marcatura.
 */
function marcatura( blocco, attributi, dentro = '' ) {
	const scritti = Object.keys( attributi ).length ? ' ' + JSON.stringify( attributi ) : '';

	if ( ! blocco.annida ) {
		return `<!-- wp:${ blocco.name }${ scritti } /-->`;
	}

	return [
		`<!-- wp:${ blocco.name }${ scritti } -->`,
		dentro || '\t<!-- wp:paragraph --><p>Il contenuto.</p><!-- /wp:paragraph -->',
		`<!-- /wp:${ blocco.name } -->`,
	].join( '\n' );
}

const blocchi = raccogli();
const schema = leggiJson( 'shared', 'emme-style.schema.json' );
const contratto = leggiJson( 'tests', 'contratto.json' );

const righe = [];

righe.push( '# Catalogo dei blocchi quattroemme' );
righe.push( '' );
righe.push( '> Questo file e\' **prodotto**: si rigenera con `npm run catalogo`. Non si' );
righe.push( '> modifica a mano, perche\' la prossima generazione cancella tutto.' );
righe.push( '' );
righe.push( 'E\' il documento scritto **per una macchina**: nomi registrati, attributi con' );
righe.push( 'tipo e valore predefinito, e la marcatura cosi\' come finisce dentro al' );
righe.push( 'contenuto del post. Il documento per le persone e\' `MANUALE.md`.' );
righe.push( '' );

righe.push( '## Le tre regole che non si indovinano' );
righe.push( '' );
righe.push( '1. **Tutti i blocchi sono dinamici.** Nel contenuto del post finisce solo il' );
righe.push( '   commento con gli attributi: il markup lo compone `render.php` quando la' );
righe.push( '   pagina viene servita. Non si scrive HTML dentro ai nostri blocchi.' );
righe.push( '2. **L\'aspetto sta tutto in `emmeStyle`**, un attributo che ogni blocco ha.' );
righe.push( '   E\' un oggetto con dentro i gruppi elencati piu\' sotto. Non esistono altri' );
righe.push( '   attributi di aspetto.' );
righe.push( '3. **Un blocco figlio non sa il suo posto.** Chi annida dichiara `parent` o' );
righe.push( '   `ancestor`: quei blocchi si inseriscono solo dentro al loro genitore.' );
righe.push( '' );

righe.push( '## I blocchi' );
righe.push( '' );
righe.push( `${ blocchi.length } blocchi. Il nome registrato e\' quello che va scritto nella marcatura.` );
righe.push( '' );

for ( const blocco of blocchi ) {
	righe.push( `### \`${ blocco.name }\`` );
	righe.push( '' );
	righe.push( `**${ blocco.title }** — ${ blocco.description }` );
	righe.push( '' );

	const fatti = [];

	fatti.push( `- Annida altri blocchi: **${ blocco.annida ? 'si' : 'no' }**` );

	if ( blocco.parent ) {
		fatti.push( `- Si inserisce solo dentro a: \`${ blocco.parent.join( '`, `' ) }\`` );
	}

	if ( blocco.ancestor ) {
		fatti.push( `- Deve avere fra i suoi antenati: \`${ blocco.ancestor.join( '`, `' ) }\`` );
	}

	if ( blocco.usesContext ) {
		fatti.push( `- Legge dal contesto: \`${ blocco.usesContext.join( '`, `' ) }\`` );
	}

	if ( blocco.providesContext ) {
		fatti.push( `- Da' al contesto: \`${ Object.keys( blocco.providesContext ).join( '`, `' ) }\`` );
	}

	if ( blocco.keywords ) {
		fatti.push( `- Parole chiave: ${ blocco.keywords.join( ', ' ) }` );
	}

	righe.push( ...fatti );
	righe.push( '' );

	righe.push( '| Attributo | Tipo | Predefinito |' );
	righe.push( '|---|---|---|' );

	for ( const [ chiave, definizione ] of Object.entries( blocco.attributes || {} ) ) {
		const predefinito =
			undefined === definizione.default ? '—' : '`' + JSON.stringify( definizione.default ) + '`';

		righe.push( `| \`${ chiave }\` | ${ definizione.type } | ${ predefinito } |` );
	}

	righe.push( '' );

	// La marcatura minima: solo il nome, niente attributi.
	righe.push( 'Marcatura minima:' );
	righe.push( '' );
	righe.push( '```html' );
	righe.push( marcatura( blocco, {} ) );
	righe.push( '```' );
	righe.push( '' );

	// La marcatura con gli attributi propri del blocco, senza emmeStyle e
	// senza emmeId, che sono di tutti e si spiegano una volta sola.
	const propri = {};
	const senzaEsempio = [];

	for ( const [ chiave, definizione ] of Object.entries( blocco.attributes || {} ) ) {
		if ( 'emmeStyle' === chiave || 'emmeId' === chiave ) {
			continue;
		}

		const valore = valoreDiEsempio( chiave, definizione );

		if ( undefined !== valore ) {
			propri[ chiave ] = valore;
		} else {
			senzaEsempio.push( chiave );
		}
	}

	if ( Object.keys( propri ).length ) {
		righe.push( 'Marcatura di esempio, da incollare cosi\' com\'e\':' );
		righe.push( '' );
		righe.push( '```html' );
		righe.push( marcatura( blocco, propri ) );
		righe.push( '```' );
		righe.push( '' );
	}

	if ( senzaEsempio.length ) {
		righe.push(
			'Fuori dall\'esempio perche\' accettano una lista chiusa di valori che il ' +
				'`block.json` non dichiara ancora: `' +
				senzaEsempio.join( '`, `' ) +
				'`. Senza, prendono il loro predefinito.'
		);
		righe.push( '' );
	}
}

righe.push( '## `emmeStyle`: il vocabolario dell\'aspetto' );
righe.push( '' );
righe.push( 'Ogni blocco ha l\'attributo `emmeStyle`. E\' un oggetto diviso in gruppi, e' );
righe.push( 'ogni gruppo ha le sue proprieta\'. La fonte e\' `shared/emme-style.schema.json`,' );
righe.push( 'che e\' un JSON Schema vero: niente di quello che non e\' dichiarato li\' viene' );
righe.push( 'letto da nessuno.' );
righe.push( '' );
righe.push( 'Le proprieta\' che accettano uno schermo (`desktop`, `tablet`, `mobile`) si' );
righe.push( 'scrivono come oggetto: `{"top": {"desktop": "2rem", "mobile": "1rem"}}`.' );
righe.push( '' );

for ( const [ gruppo, definizione ] of Object.entries( schema.properties || {} ) ) {
	righe.push( `### \`emmeStyle.${ gruppo }\`` );
	righe.push( '' );

	if ( definizione.description ) {
		righe.push( definizione.description );
		righe.push( '' );
	}

	const dentro = definizione.properties || {};

	if ( ! Object.keys( dentro ).length ) {
		continue;
	}

	righe.push( '| Proprieta | Tipo | Valori ammessi |' );
	righe.push( '|---|---|---|' );

	for ( const [ nome, prop ] of Object.entries( dentro ) ) {
		const tipo = prop.type || ( prop.$ref ? prop.$ref.split( '/' ).pop() : '—' );
		const ammessi = prop.enum
			? '`' + prop.enum.join( '`, `' ) + '`'
			: prop.minimum !== undefined
				? `da ${ prop.minimum } a ${ prop.maximum }`
				: '—';

		righe.push( `| \`${ nome }\` | ${ tipo } | ${ ammessi } |` );
	}

	righe.push( '' );
}

righe.push( '## Il contratto dei nomi' );
righe.push( '' );
righe.push( `I nomi dei blocchi e dei loro attributi sono congelati dal ${ contratto.congelato_dal }` );
righe.push( `(e dal ${ contratto.congelato_anche } per quelli nati dopo): sono scritti dentro al` );
righe.push( 'database dei siti gia\' consegnati, e cambiarne uno non rompe il codice — rompe' );
righe.push( 'le pagine. Quello che si impara da questo catalogo vale anche fra un anno.' );
righe.push( '' );
righe.push( `Congelati oggi: **${ Object.keys( contratto.blocchi ).length } blocchi**, ` );
righe.push( `**${ Object.values( contratto.blocchi ).reduce( ( t, a ) => t + a.length, 0 ) } attributi**.` );
righe.push( '' );

writeFileSync( USCITA, righe.join( '\n' ) + '\n', 'utf8' );

console.log( `Scritto CATALOGO.md: ${ righe.length } righe.` );
console.log( `Blocchi: ${ blocchi.length }. Gruppi di emmeStyle: ${ Object.keys( schema.properties || {} ).length }.` );
