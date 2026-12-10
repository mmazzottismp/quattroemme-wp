/**
 * Mette nel contratto pubblico i blocchi che ancora non ci sono.
 *
 * PERCHE' ESISTE QUESTO FILE
 *
 * `tests/contratto.json` elenca i nomi che sono scritti dentro al contenuto
 * delle pagine dei clienti: il nome di ogni blocco e il nome di ogni suo
 * attributo. Rinominarne uno non rompe il nostro codice - tutte le prove
 * restano verdi - rompe le pagine gia' consegnate, e lo si scopre settimane
 * dopo.
 *
 * Il contratto era fermo all'09/11/2026, con otto blocchi dentro. I quindici
 * nati dopo non erano congelati da niente: si potevano rinominare senza che
 * nessuna prova diventasse rossa. E sono proprio quelli piu' recenti, cioe'
 * quelli su cui si mette ancora le mani.
 *
 * Questo strumento legge i block.json su disco e aggiunge al contratto quello
 * che manca, con la data del giorno in cui lo si congela. Quello che c'e'
 * gia' NON lo tocca: un attributo sparito deve continuare a far diventare
 * rossa la prova, non a sistemarsi da solo.
 *
 * USO
 *
 *     node strumenti/congela-contratto.mjs             congela quello che manca
 *     node strumenti/congela-contratto.mjs --controlla dice solo cosa manca
 */

import { readFileSync, writeFileSync, readdirSync, existsSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const PLUGIN = join( QUI, '..' );
const BLOCCHI = join( PLUGIN, 'src', 'blocks' );
const CONTRATTO = join( PLUGIN, 'tests', 'contratto.json' );

const soloControllo = process.argv.includes( '--controlla' );

// La data si passa da fuori, perche' uno strumento che la prende dall'orologio
// scrive un file diverso a ogni lancio e non si puo' provare.
const oggi = process.argv.find( ( a ) => /^\d{4}-\d{2}-\d{2}$/.test( a ) ) || '2026-12-10';

const contratto = JSON.parse( readFileSync( CONTRATTO, 'utf8' ) );

const suDisco = {};

for ( const cartella of readdirSync( BLOCCHI ) ) {
	const file = join( BLOCCHI, cartella, 'block.json' );

	if ( ! existsSync( file ) ) {
		continue;
	}

	const dati = JSON.parse( readFileSync( file, 'utf8' ) );

	suDisco[ dati.name ] = Object.keys( dati.attributes || {} ).sort();
}

const esclusi = Object.keys( contratto.esclusi || {} );
const daCongelare = Object.keys( suDisco )
	.filter( ( nome ) => ! ( nome in contratto.blocchi ) && ! esclusi.includes( nome ) )
	.sort();

// Un blocco che sta nel contratto e non sta piu' su disco e' un guaio serio:
// vuol dire che e' stato tolto un blocco che i siti usano. Non lo si sistema
// qui, lo si dice.
const spariti = Object.keys( contratto.blocchi ).filter( ( nome ) => ! ( nome in suDisco ) );

console.log( '' );
console.log( 'Blocchi su disco:   ' + Object.keys( suDisco ).length );
console.log( 'Gia nel contratto:  ' + Object.keys( contratto.blocchi ).length );
console.log( 'Esclusi di proposito: ' + esclusi.length );
console.log( '' );

if ( spariti.length ) {
	console.error( 'ATTENZIONE: nel contratto ci sono blocchi che su disco non esistono piu:' );

	for ( const nome of spariti ) {
		console.error( '  ' + nome );
	}

	console.error( '' );
	console.error( 'Un blocco consegnato non si toglie: le pagine che lo usano restano vuote.' );
	console.error( 'Se e stato tolto di proposito, va spostato a mano in "esclusi" con il perche.' );

	process.exit( 1 );
}

if ( 0 === daCongelare.length ) {
	console.log( 'Non manca niente: tutti i blocchi sono congelati.' );
	process.exit( 0 );
}

console.log( 'Da congelare (' + daCongelare.length + '):' );

for ( const nome of daCongelare ) {
	console.log( '  ' + nome.padEnd( 26 ) + suDisco[ nome ].length + ' attributi' );
}

if ( soloControllo ) {
	console.log( '' );
	console.log( '(--controlla: non ho scritto niente)' );
	process.exit( 1 );
}

for ( const nome of daCongelare ) {
	contratto.blocchi[ nome ] = suDisco[ nome ];
}

// I blocchi si ordinano per nome: un file che cambia ordine a ogni lancio
// rende illeggibile il confronto fra due versioni.
const ordinati = {};

for ( const nome of Object.keys( contratto.blocchi ).sort() ) {
	ordinati[ nome ] = contratto.blocchi[ nome ];
}

contratto.blocchi = ordinati;

// La data del primo congelamento resta, e accanto si scrive quella di questo
// giro: servono tutte e due a capire da quando un nome e' un impegno.
contratto.congelato_anche = oggi;

writeFileSync( CONTRATTO, JSON.stringify( contratto, null, '\t' ) + '\n', 'utf8' );

console.log( '' );
console.log( 'Congelati. Adesso il contratto copre ' + Object.keys( contratto.blocchi ).length + ' blocchi.' );
