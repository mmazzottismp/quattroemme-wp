/**
 * Chi riconosce il collegamento dentro al collegamento.
 *
 * PERCHE' ESISTE
 *
 * Un contenitore puo' diventare lui stesso un collegamento, cosi' che tutta
 * la scheda si clicchi - e' come sono fatte le piastrelle di orange1.eu,
 * misurato il 13/11/2026: il tag piu' esterno e' proprio un `<a>`.
 *
 * L'HTML pero' vieta un collegamento dentro a un collegamento, e quando
 * capita **il browser non protesta**: spezza l'annidamento da solo e la
 * scheda si disfa. Un difetto che non si annuncia si deve intercettare
 * mentre si compone, e questo e' il pezzo che lo riconosce.
 *
 * IL CASO CHE CONTA PIU' DI TUTTI e' l'ultimo gruppo: un collegamento
 * scritto **dentro a un paragrafo**. Non e' un blocco, non ha un nome, e un
 * elenco di nomi di blocchi non lo vedrebbe mai - mentre e' la cosa piu'
 * comune che ci sia.
 *
 * Si lancia da tests/prove.ps1 insieme alle altre.
 */

import { primoInterattivo } from '../src/lib/interattivi.js';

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
	if ( atteso === ottenuto ) {
		passate++;
		console.log( `  ok   ${ nome }` );

		return;
	}

	fallite++;
	console.log( `  NO   ${ nome }` );
	console.log( `       atteso:   ${ JSON.stringify( atteso ) }` );
	console.log( `       ottenuto: ${ JSON.stringify( ottenuto ) }` );
}

/**
 * Scorciatoia per scrivere un blocco finto.
 *
 * @param {string} name       Nome del blocco.
 * @param {Object} attributes Attributi.
 * @param {Array}  innerBlocks Blocchi dentro.
 * @return {Object} Il blocco.
 */
const b = ( name, attributes = {}, innerBlocks = [] ) => ( { name, attributes, innerBlocks } );

console.log( '\nIl collegamento dentro al collegamento' );
console.log( '======================================\n' );

console.log( 'Quello che non da fastidio' );

prova( 'niente dentro, niente da dire', null, primoInterattivo( [] ) );
prova( 'un elenco che non esiste non rompe niente', null, primoInterattivo( undefined ) );
prova(
	'una scheda fatta di titolo e immagine va benissimo',
	null,
	primoInterattivo( [
		b( 'emme/heading', { content: 'Filosofia' } ),
		b( 'emme/image', { id: 12, alt: 'Un motore' } ),
	] )
);

console.log( '\nQuello che rompe' );

prova(
	'un pulsante dentro',
	'emme/button',
	primoInterattivo( [ b( 'emme/heading' ), b( 'emme/button', { testo: 'Vai' } ) ] )
);
prova(
	'una fisarmonica dentro',
	'emme/fisarmonica',
	primoInterattivo( [ b( 'emme/fisarmonica' ) ] )
);
prova(
	'e lo trova anche in fondo a tre livelli di contenitori',
	'core/button',
	primoInterattivo( [
		b( 'emme/container', {}, [ b( 'emme/container', {}, [ b( 'core/button' ) ] ) ] ),
	] )
);

console.log( '\nQuelli che dipendono da come sono impostati' );

/*
 * L'immagine e' la cosa piu' comune dentro a una scheda. Avvisare sempre su
 * di lei vorrebbe dire avvisare sempre, e un avviso che c'e' sempre non lo
 * legge piu' nessuno.
 */
prova(
	'un immagine normale non e un problema',
	null,
	primoInterattivo( [ b( 'emme/image', { id: 7 } ) ] )
);
prova(
	'un immagine con un suo indirizzo si',
	'emme/image',
	primoInterattivo( [ b( 'emme/image', { id: 7, href: 'https://esempio.it/' } ) ] )
);
prova(
	'e anche un immagine che apre la lightbox, che e un pulsante',
	'emme/image',
	primoInterattivo( [ b( 'emme/image', { id: 7, lightbox: true } ) ] )
);
prova(
	'un contenitore dentro, se e lui stesso un collegamento',
	'emme/container',
	primoInterattivo( [ b( 'emme/container', { href: 'https://esempio.it/' } ) ] )
);
prova(
	'ma un contenitore normale no',
	null,
	primoInterattivo( [ b( 'emme/container', { href: '' } ) ] )
);

console.log( '\nIl caso che un elenco di nomi non vedrebbe mai' );

prova(
	'un collegamento scritto dentro a un paragrafo',
	'core/paragraph',
	primoInterattivo( [
		b( 'core/paragraph', { content: 'Leggi la <a href="/privacy/">privacy</a> prima.' } ),
	] )
);
prova(
	'anche dentro a un titolo nostro',
	'emme/heading',
	primoInterattivo( [ b( 'emme/heading', { content: 'Vai <a href="/x/">qui</a>' } ) ] )
);
prova(
	'ma la parola «a» dentro a un testo normale no',
	null,
	primoInterattivo( [ b( 'core/paragraph', { content: 'Andiamo a casa, a piedi.' } ) ] )
);
prova(
	'e nemmeno un testo che parla di una classe che comincia per a',
	null,
	primoInterattivo( [ b( 'core/paragraph', { content: 'La classe abc<b>no</b>' } ) ] )
);

console.log( '\n=================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }` );

process.exit( fallite > 0 ? 1 : 0 );
