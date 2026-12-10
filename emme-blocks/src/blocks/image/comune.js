/**
 * Le classi dell'immagine, costruite allo stesso modo nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php, sotto il suo commento.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi che vanno sull'immagine vera e propria.
 *
 * @param {string} emmeId Identificativo del blocco.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiImmagine( emmeId ) {
	return [ 'emme-image', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' );
}

/**
 * Le classi del contenitore, che serve solo a posizionare l'immagine nella riga.
 *
 * @param {string} posizione sinistra, centro, destra oppure stringa vuota.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiContenitore( posizione ) {
	const ammesse = [ 'left', 'center', 'right' ];

	return [ 'emme-image-wrap', ammesse.includes( posizione ) ? `emme-image-wrap--${ posizione }` : '' ]
		.filter( Boolean )
		.join( ' ' );
}
