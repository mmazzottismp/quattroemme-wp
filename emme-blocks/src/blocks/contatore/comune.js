/**
 * Le classi e la scrittura del numero, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in inc/Contatore.php e in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi del contatore.
 *
 * @param {string} emmeId Identificativo del blocco.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiContatore( emmeId ) {
	return [ 'emme-cont', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' );
}

/**
 * Il numero come lo si vede nell'editor.
 *
 * Nell'editor i separatori sono quelli di chi sta scrivendo, e li sa gia' il
 * browser: `toLocaleString` fa esattamente quel lavoro. Sul SITO invece li
 * decide il PHP, perche' li' contano quelli della lingua del sito e non
 * quelli del computer di chi guarda.
 *
 * @param {number} valore   Il numero.
 * @param {number} decimali Quante cifre dopo la virgola.
 * @return {string} Il numero scritto.
 */
export function scriviNumero( valore, decimali ) {
	const quante = Math.max( 0, Math.min( 3, Number( decimali ) || 0 ) );

	return Number( valore || 0 ).toLocaleString( undefined, {
		minimumFractionDigits: quante,
		maximumFractionDigits: quante,
	} );
}
