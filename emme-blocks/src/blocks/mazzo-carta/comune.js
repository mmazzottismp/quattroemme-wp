/**
 * Le classi di una carta, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi della carta.
 *
 * @param {string} emmeId Identificativo del blocco.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiCarta( emmeId ) {
	return [ 'emme-mazzo__carta', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' );
}
