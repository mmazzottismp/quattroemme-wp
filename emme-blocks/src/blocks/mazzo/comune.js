/**
 * Le classi del mazzo, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php. Il conto di dove finisce ogni carta
 * sta invece in `src/lib/mazzo.js`, insieme alla sua meta' in PHP.
 */

import { dentro, DISPOSIZIONI, GIRATE, APERTURE } from '../../lib/mazzo';
import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi del riquadro che tiene le carte.
 *
 * @param {string} emmeId       Identificativo del blocco.
 * @param {string} apertura     passaggio oppure clic.
 * @param {string} disposizione cerchio, ventaglio o sparse.
 * @param {string} girate       storte oppure dritte.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiMazzo( emmeId, apertura, disposizione, girate ) {
	return [
		'emme-mazzo',
		`emme-mazzo--${ dentro( disposizione, DISPOSIZIONI ) }`,
		`emme-mazzo--${ dentro( girate, GIRATE ) }`,
		`emme-mazzo--${ dentro( apertura, APERTURE ) }`,
		classeBlocco( emmeId ),
	]
		.filter( Boolean )
		.join( ' ' );
}
