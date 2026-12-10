/**
 * L'elenco degli sfondi animati, dal lato dell'editor.
 *
 * Come per le animazioni: il comportamento sta in shared/sfondi.json, che
 * legge anche il PHP; i nomi stanno qui dentro `__()`, se no su un sito che
 * non e' in italiano restano in italiano.
 */

import { __ } from '@wordpress/i18n';

import libreria from '../../shared/sfondi.json' with { type: 'json' };

/**
 * Il nome di ogni sfondo.
 *
 * @return {Object} chiave => nome leggibile.
 */
export function nomiSfondi() {
	return {
		onde: __( 'Waves', 'emme-blocks' ),
		aurora: __( 'Aurora', 'emme-blocks' ),
		nebbia: __( 'Mist', 'emme-blocks' ),
	};
}

/**
 * Il nome di ogni gruppo.
 *
 * @return {Object} chiave => nome leggibile.
 */
export function nomiGruppiSfondo() {
	return {
		morbidi: __( 'Moving gradients', 'emme-blocks' ),
	};
}

/**
 * Come e' fatto ogni sfondo, per sceglierlo senza doverli provare tutti.
 *
 * @return {Object} chiave => spiegazione.
 */
export function noteSfondi() {
	return {
		onde: __( 'Bands of colour drifting slowly, like water seen from above. The calmest of the three: it sits well behind a heading without stealing attention from it.', 'emme-blocks' ),
		aurora: __( 'Three patches of colour that move and blend into one another. It is the background seen on the sites of modern software: it has no recognisable shape, it just breathes.', 'emme-blocks' ),
		nebbia: __( 'Colour that gathers and thins out, with no direction. The slowest and the darkest of the three: it holds up well under light text.', 'emme-blocks' ),
	};
}

/**
 * Le voci del menu, divise per gruppo come le vuole SelectControl.
 *
 * @return {Array} Le opzioni, con i gruppi.
 */
export function opzioniSfondo() {
	const nomi = nomiSfondi();
	const etichette = nomiGruppiSfondo();
	const tipi = Object.entries( libreria.tipi || {} );

	const fuori = [ { value: '', label: __( 'No animated background', 'emme-blocks' ) } ];

	for ( const chiave of libreria.gruppi || [] ) {
		const dentro = tipi.filter( ( [ , voce ] ) => voce.gruppo === chiave );

		if ( ! dentro.length ) {
			continue;
		}

		fuori.push( {
			label: etichette[ chiave ] || chiave,
			options: dentro.map( ( [ nome ] ) => ( { value: nome, label: nomi[ nome ] || nome } ) ),
		} );
	}

	return fuori;
}

/**
 * La nota che spiega com'e' fatto uno sfondo, se ce l'ha.
 *
 * @param {string} tipo Nome dello sfondo.
 * @return {string} La nota, oppure la stringa vuota.
 */
export function notaSfondo( tipo ) {
	return noteSfondi()[ tipo ] || '';
}

/**
 * Se questo disegno cambia grana quando il blocco cambia altezza.
 *
 * Solo su quelli si offre la scelta fra «si stira» e «tiene la sua misura»:
 * le onde non rispondono, perche' nel fondo hanno una sfumatura dall'alto al
 * basso e una sfumatura deve coprire il blocco per definizione. Lo dichiara
 * `shared/sfondi.json`, che e' la sola fonte.
 *
 * @param {string} tipo Nome dello sfondo.
 * @return {boolean} Vero se la scelta ha effetto.
 */
export function sfondoHaMisura( tipo ) {
	return true === libreria.tipi?.[ tipo ]?.misura;
}
