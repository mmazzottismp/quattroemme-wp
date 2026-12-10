/**
 * Le classi del titolo, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi dell'elemento del titolo.
 *
 * @param {string}  emmeId       Identificativo del blocco.
 * @param {string}  aspetto      Chiave dell'aspetto.
 * @param {string}  allineamento Vuoto, left, center o right.
 * @param {boolean} corsivo      Se va in corsivo.
 * @param {boolean} sottolineato Se va sottolineato.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiTitolo( emmeId, aspetto, allineamento, corsivo, sottolineato ) {
	return [
		'emme-titolo',
		`emme-titolo--${ aspetto }`,
		classeBlocco( emmeId ),
		allineamento ? `emme-titolo--${ allineamento }` : '',
		corsivo ? 'emme-titolo--corsivo' : '',
		sottolineato ? 'emme-titolo--sottolineato' : '',
	]
		.filter( Boolean )
		.join( ' ' );
}
