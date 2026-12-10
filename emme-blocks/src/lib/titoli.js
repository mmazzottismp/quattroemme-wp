/**
 * Gli aspetti di un titolo, dal lato dell'editor.
 *
 * Il comportamento sta in shared/titoli.json, che legge anche il PHP: una
 * fonte sola, quindi il menu non puo' offrire un aspetto che il sito poi non
 * conosce. Qui ci sono i **nomi** e le **spiegazioni**, che stanno nel
 * JavaScript dentro `__()` perche' in un file di dati non le raccoglie
 * nessuno - vedi la stessa storia su animazioni, sfondi e icone.
 */

import { __ } from '@wordpress/i18n';

import libreria from '../../shared/titoli.json' with { type: 'json' };

/**
 * Il nome di ogni aspetto, nell'ordine in cui si mostrano.
 *
 * I nomi dicono **a cosa serve** quella forma, non quanto e' grande: e' la
 * differenza che tiene separati l'aspetto e il livello. «Sezione» si sceglie
 * perche' quello e' il titolo di una sezione, non perche' si vuole un testo
 * da 2,25 rem.
 *
 * @return {Object} chiave dell'aspetto => nome leggibile.
 */
export function nomiAspetti() {
	return {
		apertura: __( 'Opening', 'emme-blocks' ),
		titolo: __( 'Title', 'emme-blocks' ),
		sezione: __( 'Section', 'emme-blocks' ),
		sottosezione: __( 'Subsection', 'emme-blocks' ),
		occhiello: __( 'Eyebrow', 'emme-blocks' ),
		sottotitolo: __( 'Standfirst', 'emme-blocks' ),
	};
}

/**
 * A cosa serve ogni aspetto.
 *
 * @return {Object} chiave dell'aspetto => una riga che lo spiega.
 */
export function noteAspetti() {
	return {
		apertura: __( 'The heading that opens a page, the big one. One per page.', 'emme-blocks' ),
		titolo: __( 'The main heading of a band.', 'emme-blocks' ),
		sezione: __( 'The heading of a section inside the page.', 'emme-blocks' ),
		sottosezione: __( 'A smaller heading, inside a section.', 'emme-blocks' ),
		occhiello: __( 'The small spaced-out line that goes ABOVE a heading. It is not a heading: it is a label.', 'emme-blocks' ),
		sottotitolo: __( 'The line that goes BELOW a heading and explains it. Large but not bold.', 'emme-blocks' ),
	};
}

/**
 * La nota di un aspetto, se c'e'.
 *
 * @param {string} aspetto Chiave dell'aspetto.
 * @return {string} La nota, oppure la stringa vuota.
 */
export function notaAspetto( aspetto ) {
	return noteAspetti()[ aspetto ] || '';
}

/**
 * Le voci del menu degli aspetti.
 *
 * @return {Array} Le opzioni.
 */
export function opzioniAspetto() {
	const nomi = nomiAspetti();

	return Object.keys( libreria.aspetti || {} ).map( ( chiave ) => ( {
		value: chiave,
		label: nomi[ chiave ] || chiave,
	} ) );
}

/**
 * Le voci del menu dei livelli.
 *
 * I livelli non si traducono - `h2` si chiama `h2` in ogni lingua - ma «p»
 * ha bisogno di essere spiegato, perche' sceglierlo vuol dire «questo non e'
 * un titolo».
 *
 * @return {Array} Le opzioni.
 */
export function opzioniLivello() {
	return ( libreria.livelli || [] ).map( ( livello ) => ( {
		value: livello,
		label: 'p' === livello ? __( 'none (plain text)', 'emme-blocks' ) : livello.toUpperCase(),
	} ) );
}

/**
 * Le voci del menu del peso.
 *
 * @return {Array} Le opzioni.
 */
export function opzioniPeso() {
	const nomi = {
		400: __( 'Normal', 'emme-blocks' ),
		500: __( 'Medium', 'emme-blocks' ),
		600: __( 'Semi-bold', 'emme-blocks' ),
		700: __( 'Bold', 'emme-blocks' ),
	};

	const elenco = [ { value: '', label: __( 'As the style decides', 'emme-blocks' ) } ];

	for ( const peso of libreria.pesi || [] ) {
		elenco.push( { value: peso, label: nomi[ peso ] || peso } );
	}

	return elenco;
}
