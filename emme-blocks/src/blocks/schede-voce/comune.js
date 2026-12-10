/**
 * Le classi di una voce, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi della voce.
 *
 * @param {string} emmeId Identificativo del blocco.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiVoceSchede( emmeId ) {
	return [ 'emme-sch__voce', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' );
}
