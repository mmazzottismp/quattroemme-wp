/**
 * Le classi di una riga, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi della riga.
 *
 * @param {string} emmeId Identificativo del blocco.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiVoce( emmeId ) {
	return [ 'emme-fis__voce', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' );
}
