/**
 * Le classi delle schede, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Gli aspetti che le linguette possono avere.
 *
 * Il primo e' quello di partenza: chi scrive un aspetto sconosciuto si
 * ritrova questo, non una pagina rotta.
 */
export const ASPETTI = [ 'linguette', 'pillole', 'sottolineate' ];

/**
 * Dove sta la fila delle linguette.
 */
export const ALLINEAMENTI = [ 'sinistra', 'centro', 'destra', 'distese' ];

/**
 * Riporta un valore dentro al suo elenco.
 *
 * @param {string}   valore  Quello che c'e' nel blocco.
 * @param {string[]} elenco  I valori ammessi.
 * @return {string} Il valore, oppure il primo dell'elenco.
 */
function dentro( valore, elenco ) {
	return elenco.includes( valore ) ? valore : elenco[ 0 ];
}

/**
 * Le classi del riquadro che tiene le schede.
 *
 * @param {string} emmeId       Identificativo del blocco.
 * @param {string} aspetto      Come sono fatte le linguette.
 * @param {string} allineamento Dove sta la fila delle linguette.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiSchede( emmeId, aspetto, allineamento ) {
	return [
		'emme-sch',
		`emme-sch--${ dentro( aspetto, ASPETTI ) }`,
		`emme-sch--${ dentro( allineamento, ALLINEAMENTI ) }`,
		classeBlocco( emmeId ),
	]
		.filter( Boolean )
		.join( ' ' );
}
