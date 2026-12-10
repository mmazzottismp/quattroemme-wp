/**
 * Il manuale dice la verita'?
 *
 * PERCHE' SERVE UNA PROVA SU UN DOCUMENTO
 *
 * Perche' un manuale sbagliato e' peggio di nessun manuale: chi lo legge si
 * fida, e quello che ci legge non lo va a verificare. Il modo in cui invecchia
 * e' sempre lo stesso - si aggiunge un blocco, o si aggiunge un pannello, e
 * nessuno rigenera - e nessun errore lo segnala.
 *
 * Queste prove controllano tre cose, e tutte e tre diventano rosse proprio in
 * quel caso:
 *
 * 1. nel manuale c'e' **un capitolo per ogni blocco** che esiste davvero;
 * 2. c'e' **un capitolo per ogni pannello** che l'editor mostra davvero;
 * 3. la tabella che lega i pannelli ai gruppi dello schema **li copre tutti**:
 *    se ne manca uno, quel pannello perde la parte «Nel dettaglio» senza che
 *    nessuno se ne accorga.
 *
 * Si lancia da tests/prove.ps1 insieme alle altre.
 */

import { readFileSync, readdirSync, existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const PLUGIN = join( dirname( fileURLToPath( import.meta.url ) ), '..' );

let passate = 0;
let fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param {string} nome     Descrizione della prova.
 * @param {*}      atteso   Valore atteso.
 * @param {*}      ottenuto Valore ottenuto.
 */
function prova( nome, atteso, ottenuto ) {
	const uguali = JSON.stringify( atteso ) === JSON.stringify( ottenuto );

	if ( uguali ) {
		passate++;
		console.log( `  ok   ${ nome }` );

		return;
	}

	fallite++;
	console.log( `  NO   ${ nome }` );
	console.log( `       atteso:   ${ JSON.stringify( atteso ) }` );
	console.log( `       ottenuto: ${ JSON.stringify( ottenuto ) }` );
}

const leggi = ( ...pezzi ) => readFileSync( join( PLUGIN, ...pezzi ), 'utf8' );
const senzaCommenti = ( testo ) =>
	testo.replace( /\/\*[\s\S]*?\*\//g, '' ).replace( /^\s*\/\/.*$/gm, '' );

console.log( '\nIl manuale' );
console.log( '==========\n' );

const esiste = existsSync( join( PLUGIN, 'MANUALE.md' ) );

prova( 'il manuale esiste', true, esiste );

if ( ! esiste ) {
	console.log( '\nSenza il manuale non si puo controllare altro: `npm run manuale`.' );
	process.exit( 1 );
}

const manuale = leggi( 'MANUALE.md' );
const catalogo = JSON.parse( leggi( 'languages', 'it_IT.json' ) ).messaggi;
const SEPARATORE = '\u0004';

/**
 * La parola italiana, cercata anche sotto un contesto.
 *
 * @param {string} inglese La stringa sorgente.
 * @return {string} L'italiano, o l'inglese se non c'e'.
 */
function it( inglese ) {
	if ( catalogo[ inglese ] !== undefined ) {
		return catalogo[ inglese ];
	}

	const conContesto = Object.keys( catalogo ).find( ( chiave ) =>
		chiave.endsWith( SEPARATORE + inglese )
	);

	return conContesto ? catalogo[ conContesto ] : inglese;
}

console.log( 'Un capitolo per ogni blocco' );

const cartellaBlocchi = join( PLUGIN, 'src', 'blocks' );
const titoliBlocchi = readdirSync( cartellaBlocchi )
	.filter( ( nome ) => nome !== 'prova' )
	.filter( ( nome ) => existsSync( join( cartellaBlocchi, nome, 'block.json' ) ) )
	.map( ( nome ) => {
		const json = JSON.parse( readFileSync( join( cartellaBlocchi, nome, 'block.json' ), 'utf8' ) );
		return { nome, titolo: it( json.title || nome ) };
	} );

const blocciFuori = titoliBlocchi
	.filter( ( { titolo } ) => ! manuale.includes( `### ${ titolo }` ) )
	.map( ( { nome } ) => nome );

prova( `tutti e ${ titoliBlocchi.length } i blocchi hanno il loro capitolo`, [], blocciFuori );

console.log( '\nUn capitolo per ogni pannello' );

const controlli = senzaCommenti( leggi( 'src', 'controls', 'ControlliEmmeStyle.js' ) );
const elenco = controlli.match( /const PANNELLI = \[([\s\S]*?)\];/ );

prova( 'l elenco dei pannelli si trova', true, !! elenco );

const chiaviPannelli = elenco
	? [ ...elenco[ 1 ].matchAll( /chiave: '([^']+)', componente: (\w+)/g ) ].map(
			( [ , chiave, componente ] ) => ( { chiave, componente } )
	  )
	: [];

const pannelliFuori = chiaviPannelli
	.filter( ( { componente } ) => {
		const file = senzaCommenti( leggi( 'src', 'controls', `${ componente }.js` ) );
		const titolo = file.match(
			/title=\{\s*(?:segna\(\s*)?__\(\s*'((?:[^'\\]|\\.)*)'/
		);

		return ! titolo || ! manuale.includes( `### ${ it( titolo[ 1 ].replace( /\\'/g, "'" ) ) }` );
	} )
	.map( ( { componente } ) => componente );

prova( `tutti e ${ chiaviPannelli.length } i pannelli hanno il loro capitolo`, [], pannelliFuori );

console.log( '\nI comandi che stanno in un file loro' );

/*
 * UN PANNELLO NON E' SOLO IL SUO FILE.
 *
 * Quando un comando diventa complicato si prende un file suo - «Ordine del
 * contenuto», «Larghezza del contenuto», il selettore della posizione - e il
 * generatore del manuale, che leggeva solo il file del pannello, smetteva di
 * nominarlo. In silenzio: il capitolo restava, solo senza quella voce.
 *
 * Successo il 21/11/2026 spostando «Larghezza del contenuto» in un file suo.
 * Questa prova guarda ogni comando DISEGNATO da un pannello e pretende che
 * la sua etichetta sia nel manuale.
 */
const etichetteFuori = [];

for ( const { componente } of chiaviPannelli ) {
	const pannello = senzaCommenti( leggi( 'src', 'controls', `${ componente }.js` ) );

	for ( const trovato of pannello.matchAll(
		/import\s+(\w+)(?:\s*,\s*\{[^}]*\})?\s+from\s+'\.\/(\w+)'/g
	) ) {
		const [ , nome, file ] = trovato;

		if ( ! /^(Controllo|Selettore|Avviso)/.test( nome ) ) {
			continue;
		}

		if ( ! new RegExp( `<${ nome }[\\s/>]` ).test( pannello ) ) {
			continue;
		}

		const dentro = senzaCommenti( leggi( 'src', 'controls', `${ file }.js` ) );

		for ( const etichetta of dentro.matchAll(
			/label=\{\s*(?:segna\(\s*|aiuto\(\s*)?__\(\s*'((?:[^'\\]|\\.)*)'/g
		) ) {
			const scritta = it( etichetta[ 1 ].replace( /\\'/g, "'" ) );

			if ( ! manuale.includes( scritta ) ) {
				etichetteFuori.push( `${ file }: ${ scritta }` );
			}
		}
	}
}

prova( 'ogni comando disegnato da un pannello e nominato nel manuale', [], etichetteFuori );

console.log( '\nLa tabella che lega i pannelli allo schema' );

/*
 * Se un pannello non ha il suo gruppo, il manuale perde la parte piu' utile -
 * «Nel dettaglio», che e' quella scritta per esteso nel contratto - e non lo
 * dice a nessuno: il capitolo c'e', solo piu' povero.
 */
const generatore = leggi( 'strumenti', 'manuale.mjs' );
const tabella = generatore.match( /const GRUPPO_DI = \{([\s\S]*?)\};/ );

prova( 'la tabella si trova', true, !! tabella );

const coperti = tabella
	? [ ...tabella[ 1 ].matchAll( /(\w+):\s*'(\w+)'/g ) ].map( ( [ , chiave ] ) => chiave )
	: [];

prova(
	'ogni pannello sa quale gruppo dello schema lo descrive',
	[],
	chiaviPannelli.map( ( p ) => p.chiave ).filter( ( chiave ) => ! coperti.includes( chiave ) )
);

const schema = JSON.parse( leggi( 'shared', 'emme-style.schema.json' ) );
const gruppi = tabella
	? [ ...tabella[ 1 ].matchAll( /(\w+):\s*'(\w+)'/g ) ].map( ( [ , , gruppo ] ) => gruppo )
	: [];

prova(
	'e quel gruppo esiste davvero nello schema',
	[],
	gruppi.filter( ( gruppo ) => ! schema.properties?.[ gruppo ] )
);

console.log( '\nLe parti scritte a mano' );

/*
 * Il manuale si rigenera di continuo. Se le parti scritte a mano non
 * arrivassero nell'uscita, nessuno se ne accorgerebbe guardando il
 * generatore: il file c'e', il contenuto no.
 */
const aMano = join( PLUGIN, 'manuale' );
const ricette = existsSync( join( aMano, 'ricette' ) )
	? readdirSync( join( aMano, 'ricette' ) ).filter( ( n ) => n.endsWith( '.md' ) )
	: [];

const ricetteFuori = ricette.filter( ( nome ) => {
	const primaRiga = readFileSync( join( aMano, 'ricette', nome ), 'utf8' )
		.split( '\n' )
		.find( ( riga ) => riga.startsWith( '#' ) );

	return primaRiga ? ! manuale.includes( primaRiga.trim() ) : false;
} );

prova( `tutte e ${ ricette.length } le ricette sono finite nel manuale`, [], ricetteFuori );

prova(
	'e anche l introduzione',
	true,
	! existsSync( join( aMano, '00-introduzione.md' ) ) ||
		manuale.includes( '## Come si legge questo manuale' )
);

console.log( '\n=================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }` );

process.exit( fallite > 0 ? 1 : 0 );
