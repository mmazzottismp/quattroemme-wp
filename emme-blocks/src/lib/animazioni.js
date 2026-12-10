/**
 * L'elenco delle animazioni di comparsa, dal lato dell'editor.
 *
 * Il COMPORTAMENTO sta in shared/animazioni.json, che legge anche il PHP: una
 * fonte sola, quindi il menu non puo' offrire un'animazione che il sito poi
 * rifiuta. I NOMI stanno qui, dentro `__()`, e non nel JSON: chi raccoglie le
 * stringhe da tradurre cerca la chiamata a `__()` con il testo scritto per esteso dentro, e
 * un nome dentro a un file di dati non lo trova. Finche' sono stati li', su un
 * sito in inglese le animazioni comparivano in italiano - Manuel l'ha visto
 * l'11/11/2026, e aveva ragione.
 */

import { __ } from '@wordpress/i18n';

import libreria from '../../shared/animazioni.json' with { type: 'json' };

/**
 * Il nome di ogni animazione.
 *
 * @return {Object} chiave => nome leggibile.
 */
export function nomiAnimazioni() {
	return {
		fade: __( 'Fade', 'emme-blocks' ),
		'fade-up': __( 'Fade from below', 'emme-blocks' ),
		'fade-down': __( 'Fade from above', 'emme-blocks' ),
		'fade-left': __( 'Fade from the right', 'emme-blocks' ),
		'fade-right': __( 'Fade from the left', 'emme-blocks' ),
		'fade-up-blur': __( 'Fade from below, blurred', 'emme-blocks' ),
		'slide-up': __( 'Slide from below', 'emme-blocks' ),
		'slide-down': __( 'Slide from above', 'emme-blocks' ),
		'slide-left': __( 'Slide from the right', 'emme-blocks' ),
		'slide-right': __( 'Slide from the left', 'emme-blocks' ),
		'wipe-left': __( 'Wipes open from the right', 'emme-blocks' ),
		'wipe-right': __( 'Wipes open from the left', 'emme-blocks' ),
		'zoom-in': __( 'Grows', 'emme-blocks' ),
		'zoom-out': __( 'Shrinks', 'emme-blocks' ),
		'rotate-in': __( 'Straightens up clockwise', 'emme-blocks' ),
		'rotate-in-left': __( 'Straightens up anticlockwise', 'emme-blocks' ),
		'flip-up': __( 'Lifts off the table', 'emme-blocks' ),
		'flip-left': __( 'Closes like a door', 'emme-blocks' ),
		'tilt-in': __( 'Arrives tilted', 'emme-blocks' ),
	};
}

/**
 * Il nome di ogni gruppo, nell'ordine in cui si mostrano.
 *
 * @return {Object} chiave => nome leggibile.
 */
export function nomiGruppiAnimazione() {
	return {
		dissolvenza: __( 'Fades', 'emme-blocks' ),
		scorrimento: __( 'Slides', 'emme-blocks' ),
		scoprimento: __( 'Reveals', 'emme-blocks' ),
		zoom: __( 'Zooms', 'emme-blocks' ),
		rotazione: __( 'Rotations', 'emme-blocks' ),
		tridimensionale: __( 'Three-dimensional', 'emme-blocks' ),
	};
}

/**
 * Le spiegazioni, dove il nome da solo non basta a capire che effetto fa.
 *
 * @return {Object} chiave => spiegazione.
 */
export function noteAnimazioni() {
	return {
		'rotate-in': __( 'It arrives six degrees crooked and straightens up turning to the right. Barely noticeable: it is the gesture of someone straightening a print hung askew.', 'emme-blocks' ),
		'rotate-in-left': __( 'The same the other way round. Alternating the two on cards side by side gives the deck-of-cards effect.', 'emme-blocks' ),
		'flip-up': __( 'Hinged on the bottom edge: it arrives lying down towards the viewer and pulls itself up, so as it rises the top moves away. It is the movement of a card on the table standing up.', 'emme-blocks' ),
		'flip-left': __( 'The same, but hinged on the left edge: it arrives wide open towards the viewer and closes flush with the page.', 'emme-blocks' ),
		'tilt-in': __( 'It arrives turned on two axes at once, like a sheet seen edge-on, and straightens up. The most discreet of the three three-dimensional ones: it tilts, it does not flip.', 'emme-blocks' ),
	};
}

/**
 * Le voci del menu, divise per gruppo come le vuole SelectControl.
 *
 * @return {Array} Le opzioni, con i gruppi.
 */
export function opzioniAnimazione() {
	const nomi = nomiAnimazioni();
	const etichette = nomiGruppiAnimazione();
	const tipi = Object.entries( libreria.tipi || {} );

	const fuori = [ { value: '', label: __( 'No animation', 'emme-blocks' ) } ];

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
 * La nota che spiega cosa fa un'animazione, se ce l'ha.
 *
 * @param {string} tipo Nome dell'animazione.
 * @return {string} La nota, oppure la stringa vuota.
 */
export function notaAnimazione( tipo ) {
	return noteAnimazioni()[ tipo ] || '';
}
