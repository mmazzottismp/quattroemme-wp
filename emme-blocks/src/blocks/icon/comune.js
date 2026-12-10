/**
 * Le classi dell'icona, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi del riquadro che tiene l'icona.
 *
 * Il riquadro esiste proprio per questo: e' li' che vanno a finire sfondo,
 * spazio interno e raggio, cioe' il cerchio colorato dietro l'icona. Senza
 * riquadro quei tre pannelli non avrebbero su cosa agire, e il cerchio
 * colorato — che su un sito elegante si usa di continuo — andrebbe aggiunto
 * come comando a parte invece di venire gratis da quelli che ci sono gia'.
 *
 * @param {string} emmeId Identificativo del blocco.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiIcona( emmeId ) {
	return [ 'emme-icon', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' );
}

/**
 * Le classi del contenitore, che serve solo a posizionare nella riga.
 *
 * @param {string} posizione left, center, right oppure stringa vuota.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiContenitore( posizione ) {
	const ammesse = [ 'left', 'center', 'right' ];

	return [ 'emme-icon-wrap', ammesse.includes( posizione ) ? `emme-icon-wrap--${ posizione }` : '' ]
		.filter( Boolean )
		.join( ' ' );
}
