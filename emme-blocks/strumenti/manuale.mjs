/**
 * Produce il manuale d'uso dei blocchi, leggendolo da dove le cose sono
 * gia' scritte.
 *
 * PERCHE' SI GENERA INVECE DI SCRIVERLO
 *
 * Un manuale scritto a mano racconta il prodotto com'era il giorno in cui
 * qualcuno ha avuto voglia di scriverlo. Al terzo blocco nuovo e' gia'
 * vecchio, e un manuale vecchio e' peggio di nessun manuale: chi lo legge si
 * fida.
 *
 * Qui invece le fonti sono quattro, e sono tutte **quelle vere**:
 *
 * 1. `src/controls/ControlliEmmeStyle.js` - quali pannelli esistono e in che
 *    ordine compaiono. E' l'elenco che l'editor usa davvero.
 * 2. `src/controls/Pannello*.js` - le scritte che si vedono a schermo:
 *    titolo del pannello, nomi delle opzioni, testi di aiuto.
 * 3. `shared/emme-style.schema.json` - la spiegazione piu' profonda di ogni
 *    opzione, gia' scritta in italiano. E' il contratto del prodotto.
 * 4. `src/blocks/<nome>/block.json` e `edit.js` - quali blocchi ci sono e
 *    quali pannelli offre ognuno.
 *
 * Le scritte vengono tradotte con lo stesso catalogo che usa WordPress
 * (`languages/it_IT.json`), quindi il manuale dice **le stesse parole** che
 * si leggono nell'editor. Se una traduzione manca, il manuale lo segnala
 * invece di lasciare l'inglese di nascosto.
 *
 * QUELLO CHE IL GENERATORE NON PUO' SAPERE
 *
 * Il perche', le ricette, le combinazioni che funzionano. Quelle si scrivono
 * a mano in `manuale/`, e vengono infilate nei punti giusti: rigenerare non
 * le perde mai.
 *
 * Uso:  node strumenti/manuale.mjs
 */

import { readFileSync, writeFileSync, readdirSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const PLUGIN = join( dirname( fileURLToPath( import.meta.url ) ), '..' );
const SCRITTO_A_MANO = join( PLUGIN, 'manuale' );
const USCITA = join( PLUGIN, 'MANUALE.md' );

// --------------------------------------------------------------- le fonti

const leggi = ( ...pezzi ) => readFileSync( join( PLUGIN, ...pezzi ), 'utf8' );
const leggiJson = ( ...pezzi ) => JSON.parse( leggi( ...pezzi ) );

const catalogo = leggiJson( 'languages', 'it_IT.json' ).messaggi;
const schema = leggiJson( 'shared', 'emme-style.schema.json' );

const mancanti = new Set();

/** Il carattere che WordPress mette fra il contesto e il testo. */
const SEPARATORE = '\u0004';

/**
 * La stessa parola che si legge nell'editor italiano.
 *
 * IL CONTESTO NON E' UN OPZIONALE.
 *
 * Certe scritte stanno nel catalogo con un **contesto** davanti, separato da
 * un carattere di controllo (0x04). Non e' una nostra scelta: i nomi e le
 * descrizioni dei blocchi li traduce WordPress da solo, e li cerca cosi' -
 * `block title` e `block description`, dichiarati in
 * `wp-includes/block-i18n.json`.
 *
 * Cercare la chiave nuda non trova niente, e la cosa peggiore e' come
 * fallisce: il manuale resta in inglese e sembra che la traduzione manchi.
 * Successo il 13/11/2026 al primo giro, su tutti e 32 i nomi dei blocchi.
 *
 * @param {string} inglese  La stringa sorgente.
 * @param {string} contesto Il contesto, se ne ha uno.
 * @return {string} L'italiano, o l'inglese se la traduzione non c'e' davvero.
 */
function it( inglese, contesto = '' ) {
	if ( contesto && catalogo[ contesto + SEPARATORE + inglese ] !== undefined ) {
		return catalogo[ contesto + SEPARATORE + inglese ];
	}

	if ( catalogo[ inglese ] !== undefined ) {
		return catalogo[ inglese ];
	}

	// Potrebbe stare sotto un contesto che qui non conosciamo: si cerca per
	// come finisce la chiave prima di dichiararla mancante.
	const conContesto = Object.keys( catalogo ).find( ( chiave ) =>
		chiave.endsWith( SEPARATORE + inglese )
	);

	if ( conContesto ) {
		return catalogo[ conContesto ];
	}

	mancanti.add( inglese );

	return inglese;
}

/** Via i commenti: parlano del codice, non sono roba da manuale. */
const senzaCommenti = ( testo ) =>
	testo.replace( /\/\*[\s\S]*?\*\//g, '' ).replace( /^\s*\/\/.*$/gm, '' );

/**
 * I modi in cui una scritta arriva a schermo.
 *
 * Non e' una scelta di stile: sono i modi che i pannelli usano davvero, e
 * sono piu' di uno perche' alcune etichette arrivano da una variabile invece
 * che scritte sul posto. Guardare solo `label=` lasciava fuori tre pannelli
 * interi, in silenzio - trovato il 13/11/2026 misurando la copertura.
 *
 * Il primo che combacia decide il genere della scritta.
 */
const MODI = [
	[ 'titolo', String.raw`title=\{` ],
	// L'aiuto va riconosciuto PRIMA della chiave generica qui sotto, se no
	// un `help:` dentro a un oggetto finirebbe fra i nomi delle opzioni.
	[ 'aiuto', String.raw`help=\{` ],
	[ 'aiuto', String.raw`help:` ],
	[ 'nome', String.raw`label=\{` ],
	[ 'nome', String.raw`etichetta:` ],
	// `label:` dentro a un oggetto e' quasi sempre una VOCE di un menu a
	// tendina, non un'opzione per conto suo: «Svelta, poi rallenta» non e'
	// una cosa che si imposta, e' una delle risposte possibili.
	[ 'scelta', String.raw`label:` ],
	// Una tabella di scritte dentro a una funzione: e' il modo giusto di
	// scrivere un'etichetta che cambia con un valore, perche' ogni frase sta
	// intera dentro alla sua chiamata. Lo usa il pannello Visibilita'.
	[ 'nome', String.raw`[\w$]+:` ],
];

/**
 * Tutte le scritte di un pannello, con il genere di ciascuna.
 *
 * @param {string} sorgente Il file del pannello, gia' senza commenti.
 * @return {Map<string, string>} Scritta inglese -> genere.
 */
function scritteDi( sorgente ) {
	const visto = new Map();

	for ( const [ genere, prima ] of MODI ) {
		const re = new RegExp(
			prima + String.raw`\s*(?:\{\s*)?(?:segna\(\s*|aiuto\(\s*)?__\(\s*'((?:[^'\\]|\\.)*)'`,
			'g'
		);
		let trovato;

		while ( ( trovato = re.exec( sorgente ) ) ) {
			const scritta = trovato[ 1 ].replace( /\\'/g, "'" );

			if ( ! visto.has( scritta ) ) {
				visto.set( scritta, genere );
			}
		}
	}

	// Tutto il resto: le voci dei menu a tendina, gli avvisi, le unita'.
	for ( const trovato of sorgente.matchAll( /__\(\s*'((?:[^'\\]|\\.)*)'/g ) ) {
		const scritta = trovato[ 1 ].replace( /\\'/g, "'" );

		if ( ! visto.has( scritta ) ) {
			visto.set( scritta, 'altro' );
		}
	}

	return visto;
}

// ------------------------------------------------------------- i pannelli

/**
 * Quale gruppo dello schema descrive un pannello.
 *
 * I due vocabolari non coincidono - il pannello si chiama «spaziatura» e il
 * gruppo «spacing» - e la corrispondenza non si puo' dedurre: sta scritta
 * qui, ed e' controllata da una prova.
 */
const GRUPPO_DI = {
	layout: 'layout',
	spaziatura: 'spacing',
	dimensioni: 'size',
	tipografia: 'typography',
	posizione: 'position',
	scorrimento: 'scroll',
	sfondo: 'background',
	filtri: 'filters',
	bordo: 'border',
	hover: 'hover',
	visibilita: 'visibility',
	animazione: 'animation',
};

/** L'elenco dei pannelli, nell'ordine vero: lo dice l'editor, non noi. */
function pannelli() {
	const sorgente = senzaCommenti( leggi( 'src', 'controls', 'ControlliEmmeStyle.js' ) );
	const blocco = sorgente.match( /const PANNELLI = \[([\s\S]*?)\];/ );

	if ( ! blocco ) {
		throw new Error( 'Non trovo l elenco PANNELLI in ControlliEmmeStyle.js' );
	}

	return [ ...blocco[ 1 ].matchAll( /chiave: '([^']+)', componente: (\w+)/g ) ].map(
		( [ , chiave, componente ] ) => {
			const file = senzaCommenti( leggi( 'src', 'controls', `${ componente }.js` ) );
			const scritte = scritteDi( file );

			// E le scritte dei comandi che il pannello disegna ma che vivono
			// in un file loro: vedi comandiDentro().
			for ( const dentro of comandiDentro( file ) ) {
				for ( const [ scritta, genere ] of scritteDi(
					senzaCommenti( leggi( 'src', 'controls', `${ dentro }.js` ) )
				) ) {
					if ( ! scritte.has( scritta ) ) {
						scritte.set( scritta, genere );
					}
				}
			}

			const titolo = [ ...scritte ].find( ( [ , genere ] ) => genere === 'titolo' );

			return {
				chiave,
				componente,
				titolo: titolo ? titolo[ 0 ] : componente,
				scritte,
			};
		}
	);
}

/**
 * I comandi che un pannello disegna ma che stanno in un file loro.
 *
 * PERCHE' SERVE. Un pannello cresce finche' qualche comando non diventa
 * abbastanza complicato da meritarsi un file suo - «Ordine del contenuto»,
 * «Larghezza del contenuto», il selettore della posizione. Leggendo solo il
 * file del pannello quelle scritte sparivano dal manuale **in silenzio**: il
 * capitolo restava, solo senza quelle voci.
 *
 * Successo il 21/11/2026: spostando «Larghezza del contenuto» in un file suo,
 * il manuale ha smesso di nominarla e nessun collaudo lo ha detto. Da qui
 * anche la prova in `tests/prove-manuale.mjs`.
 *
 * Si guardano solo i comandi davvero DISEGNATI (`<Nome`), e solo quelli
 * nostri presi da `./`: un componente importato e mai usato non si vede a
 * schermo e non va nel manuale.
 *
 * @param {string} sorgente Il file del pannello, gia' senza commenti.
 * @return {string[]} I nomi dei file da leggere in piu'.
 */
function comandiDentro( sorgente ) {
	const fuori = [];

	for ( const trovato of sorgente.matchAll(
		/import\s+(\w+)(?:\s*,\s*\{[^}]*\})?\s+from\s+'\.\/(\w+)'/g
	) ) {
		const [ , nome, file ] = trovato;

		if ( ! /^(Controllo|Selettore|Avviso)/.test( nome ) ) {
			continue;
		}

		if ( new RegExp( `<${ nome }[\\s/>]` ).test( sorgente ) ) {
			fuori.push( file );
		}
	}

	return fuori;
}

/**
 * Le spiegazioni di un gruppo dello schema, appiattite.
 *
 * @param {string} gruppo Nome del gruppo.
 * @return {Array<{percorso: string, testo: string}>}
 */
function spiegazioniDi( gruppo ) {
	const partenza = schema.properties?.[ gruppo ];

	if ( ! partenza ) {
		return [];
	}

	/*
	 * Seguendo un riferimento si tiene la spiegazione SCRITTA SUL POSTO, se
	 * c'e'. Una proprieta' che punta a `responsivoLunghezza` eredita la
	 * forma - tre schermi, una misura ciascuno - ma non il significato:
	 * «Larghezza del contenuto» e «Spazio fra gli elementi» hanno la stessa
	 * forma e vogliono dire due cose diverse. Senza questa riga il manuale
	 * le descriveva tutte e due con «Un valore per schermo».
	 */
	const risolvi = ( nodo ) =>
		nodo?.$ref
			? { ...schema.$defs[ nodo.$ref.split( '/' ).pop() ], ...nodo }
			: nodo;

	const fuori = [];

	const scendi = ( nodo, strada ) => {
		const vero = risolvi( nodo );

		if ( ! vero ) {
			return;
		}

		if ( vero.description && strada ) {
			fuori.push( { percorso: strada, testo: vero.description } );
		}

		for ( const [ chiave, figlio ] of Object.entries( vero.properties || {} ) ) {
			scendi( figlio, strada ? `${ strada }.${ chiave }` : chiave );
		}
	};

	scendi( partenza, '' );

	return fuori;
}

// -------------------------------------------------------------- i blocchi

function blocchi() {
	const cartella = join( PLUGIN, 'src', 'blocks' );

	return readdirSync( cartella )
		.filter( ( nome ) => existsSync( join( cartella, nome, 'block.json' ) ) )
		.filter( ( nome ) => nome !== 'prova' )
		.map( ( nome ) => {
			const json = leggiJson( 'src', 'blocks', nome, 'block.json' );
			const editFile = join( cartella, nome, 'edit.js' );
			let esclusi = [];

			if ( existsSync( editFile ) ) {
				const trovato = senzaCommenti( readFileSync( editFile, 'utf8' ) ).match(
					/escludi=\{\s*\[([\s\S]*?)\]/
				);

				if ( trovato ) {
					esclusi = [ ...trovato[ 1 ].matchAll( /'([^']+)'/g ) ].map( ( m ) => m[ 1 ] );
				}
			}

			return {
				nome,
				titolo: json.title || nome,
				descrizione: json.description || '',
				figlio: !! json.parent,
				esclusi,
			};
		} )
		/*
		 * Prima quelli che si inseriscono da soli, poi quelli che vivono
		 * dentro a un altro. In ordine alfabetico puro la «Carta» finiva
		 * seconda, prima ancora del mazzo che la contiene, e chi legge non
		 * capisce cos'e'.
		 */
		.sort(
			( a, b ) =>
				Number( a.figlio ) - Number( b.figlio ) ||
				a.titolo.localeCompare( b.titolo, 'it' )
		);
}

// --------------------------------------------- le parti scritte a mano

/**
 * Un pezzo scritto a mano, se c'e'.
 *
 * @param {...string} pezzi Percorso dentro a manuale/.
 * @return {string} Il contenuto, o la stringa vuota.
 */
function aMano( ...pezzi ) {
	const file = join( SCRITTO_A_MANO, ...pezzi );

	return existsSync( file ) ? readFileSync( file, 'utf8' ).trim() + '\n\n' : '';
}

/**
 * Tutti i file di una cartella scritta a mano, in ordine di nome.
 *
 * @param {string} cartella Nome della cartella dentro a manuale/.
 * @return {string} I contenuti uno dopo l'altro.
 */
function tuttiAMano( cartella ) {
	const dove = join( SCRITTO_A_MANO, cartella );

	if ( ! existsSync( dove ) ) {
		return '';
	}

	return readdirSync( dove )
		.filter( ( nome ) => nome.endsWith( '.md' ) )
		.sort()
		.map( ( nome ) => readFileSync( join( dove, nome ), 'utf8' ).trim() )
		.join( '\n\n' ) + '\n\n';
}

// ------------------------------------------------------------- si scrive

const righe = [];
const scrivi = ( testo = '' ) => righe.push( testo );

const elencoPannelli = pannelli();
const elencoBlocchi = blocchi();

scrivi( '# Manuale dei blocchi quattroemme' );
scrivi();
scrivi(
	'> Questo file e\' **prodotto**: si rigenera con `npm run manuale` e le modifiche ' +
		'scritte qui dentro andrebbero perse. Le parti scritte a mano stanno in `manuale/`, ' +
		'e vengono infilate nei punti giusti a ogni giro.'
);
scrivi();

scrivi( aMano( '00-introduzione.md' ).trim() );
scrivi();

// --- i blocchi ---

scrivi( '## I blocchi' );
scrivi();
scrivi(
	`Sono ${ elencoBlocchi.filter( ( b ) => ! b.figlio ).length } piu' ` +
		`${ elencoBlocchi.filter( ( b ) => b.figlio ).length } che vivono solo dentro a un altro.`
);
scrivi();

for ( const blocco of elencoBlocchi ) {
	scrivi( `### ${ it( blocco.titolo ) }` );
	scrivi();

	if ( blocco.figlio ) {
		scrivi( '*Si usa solo dentro al blocco che lo ospita: non si inserisce da solo.*' );
		scrivi();
	}

	if ( blocco.descrizione ) {
		scrivi( it( blocco.descrizione ) );
		scrivi();
	}

	const offerti = elencoPannelli.filter( ( p ) => ! blocco.esclusi.includes( p.chiave ) );
	const tolti = elencoPannelli.filter( ( p ) => blocco.esclusi.includes( p.chiave ) );

	scrivi( `**Pannelli disponibili**: ${ offerti.map( ( p ) => it( p.titolo ) ).join( ', ' ) }.` );
	scrivi();

	if ( tolti.length ) {
		scrivi(
			`**Non ha**: ${ tolti
				.map( ( p ) => it( p.titolo ) )
				.join( ', ' ) }. Un pannello si toglie dove nessuno lo onorerebbe: ` +
				'un comando che non fa niente e\' peggio di un comando che non c\'e\'.'
		);
		scrivi();
	}

	const extra = aMano( 'blocchi', `${ blocco.nome }.md` );

	if ( extra ) {
		scrivi( extra.trim() );
		scrivi();
	}
}

// --- i pannelli ---

scrivi( '## I pannelli' );
scrivi();
scrivi(
	'Sono gli stessi su tutti i blocchi che li offrono: quello che si impara su uno vale ' +
		'ovunque. Qui sotto compaiono nell\'ordine in cui si trovano nell\'editor.'
);
scrivi();

for ( const pannello of elencoPannelli ) {
	scrivi( `### ${ it( pannello.titolo ) }` );
	scrivi();

	const su = elencoBlocchi.filter( ( b ) => ! b.esclusi.includes( pannello.chiave ) );
	scrivi( `**Lo trovi su**: ${ su.map( ( b ) => it( b.titolo ) ).join( ', ' ) }.` );
	scrivi();

	const nomi = [ ...pannello.scritte ].filter( ( [ , g ] ) => g === 'nome' );
	const aiuti = [ ...pannello.scritte ].filter( ( [ , g ] ) => g === 'aiuto' );
	const scelte = [ ...pannello.scritte ].filter( ( [ , g ] ) => g === 'scelta' );
	const altro = [ ...pannello.scritte ].filter( ( [ , g ] ) => g === 'altro' );

	if ( nomi.length ) {
		scrivi( '**Quello che si imposta**' );
		scrivi();
		for ( const [ scritta ] of nomi ) {
			scrivi( `- ${ it( scritta ) }` );
		}
		scrivi();
	}

	if ( aiuti.length ) {
		scrivi( '**Le spiegazioni che l\'editor mostra**' );
		scrivi();
		for ( const [ scritta ] of aiuti ) {
			scrivi( `- ${ it( scritta ) }` );
		}
		scrivi();
	}

	if ( scelte.length ) {
		scrivi( '**Le risposte possibili**' );
		scrivi();
		for ( const [ scritta ] of scelte ) {
			scrivi( `- ${ it( scritta ) }` );
		}
		scrivi();
	}

	if ( altro.length ) {
		scrivi( '**Gli avvisi e il resto**' );
		scrivi();
		for ( const [ scritta ] of altro ) {
			scrivi( `- ${ it( scritta ) }` );
		}
		scrivi();
	}

	const spiegazioni = spiegazioniDi( GRUPPO_DI[ pannello.chiave ] );

	if ( spiegazioni.length ) {
		scrivi( '**Nel dettaglio**' );
		scrivi();
		for ( const { percorso, testo } of spiegazioni ) {
			scrivi( `- \`${ percorso }\` — ${ testo }` );
		}
		scrivi();
	}

	const extra = aMano( 'pannelli', `${ pannello.chiave }.md` );

	if ( extra ) {
		scrivi( extra.trim() );
		scrivi();
	}
}

// --- le ricette ---

const ricette = tuttiAMano( 'ricette' ).trim();

if ( ricette ) {
	scrivi( '## Come si fanno le cose' );
	scrivi();
	scrivi( ricette );
	scrivi();
}

/*
 * SI CONTA QUELLO CHE SI SCRIVE, non quello che si e' accumulato.
 *
 * `righe` e' l'elenco dei pezzi, e una ricetta scritta a mano entra come
 * UNA voce lunga trenta righe. Contando le voci usciva «770» su un file
 * da 1107, e un numero cosi' fa credere che una ricetta aggiunta non sia
 * entrata.
 */
const testo = righe.join( '\n' ).replace( /\n{3,}/g, '\n\n' ).trim() + '\n';

writeFileSync( USCITA, testo, 'utf8' );

// Meno uno: il file finisce con un a capo, e lo spezzettamento lascia in
// fondo un pezzo vuoto, che una riga non e'.
const righeScritte = testo.split( '\n' ).length - 1;

// ----------------------------------------------------------- il resoconto

const senzaNomi = elencoPannelli.filter(
	( p ) => ! [ ...p.scritte.values() ].includes( 'nome' )
);

console.log( `Scritto MANUALE.md: ${ righeScritte } righe.` );
console.log( `Blocchi: ${ elencoBlocchi.length }. Pannelli: ${ elencoPannelli.length }.` );

if ( senzaNomi.length ) {
	console.log(
		`ATTENZIONE: ${ senzaNomi.length } pannelli senza nessuna opzione riconosciuta ` +
			`(${ senzaNomi.map( ( p ) => p.componente ).join( ', ' ) }). ` +
			'Nel manuale compaiono vuoti: o non hanno opzioni, o il modo in cui le scrivono ' +
			'non e\' fra quelli che il generatore riconosce.'
	);
}

if ( mancanti.size ) {
	console.log( `ATTENZIONE: ${ mancanti.size } scritte senza traduzione italiana, lasciate in inglese:` );
	for ( const scritta of [ ...mancanti ].slice( 0, 12 ) ) {
		console.log( `  - ${ scritta.slice( 0, 90 ) }` );
	}
	if ( mancanti.size > 12 ) {
		console.log( `  ... e altre ${ mancanti.size - 12 }.` );
	}
}
