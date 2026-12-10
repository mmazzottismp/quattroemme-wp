/**
 * Le classi della scheda a due facce, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

export const VERSI = [ 'destra', 'sinistra', 'alto', 'basso' ];
export const INNESCHI = [ 'mouse', 'clic' ];

/**
 * Come passa dal fronte al retro.
 *
 * `giro` e' il mezzo giro nello spazio. `dissolvenza` non muove niente: il
 * fronte svanisce e il retro compare al suo posto. Serve dove il movimento
 * sarebbe di troppo — e dove le due facce hanno lo stesso sfondo, leggendosi
 * allora come un testo che cambia invece che come una scheda che si gira.
 */
export const EFFETTI = [ 'giro', 'dissolvenza' ];

export const DURATA_PREDEFINITA = 700;
export const DURATA_MINIMA = 200;
export const DURATA_MASSIMA = 2000;

/**
 * Le classi della scheda.
 *
 * @param {string} emmeId  Identificativo del blocco.
 * @param {string} verso   destra, sinistra, alto o basso.
 * @param {string} innesco mouse o clic.
 * @param {string} effetto giro o dissolvenza.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiScheda( emmeId, verso, innesco, effetto ) {
	return [
		'emme-flip',
		classeBlocco( emmeId ),
		`emme-flip--${ VERSI.includes( verso ) ? verso : 'destra' }`,
		`emme-flip--${ INNESCHI.includes( innesco ) ? innesco : 'mouse' }`,
		`emme-flip--${ EFFETTI.includes( effetto ) ? effetto : 'giro' }`,
	]
		.filter( Boolean )
		.join( ' ' );
}

/**
 * La durata riportata dentro i limiti.
 *
 * Fuori scala si torna al valore predefinito invece di tagliare al minimo o
 * al massimo, come fa il generatore CSS: un valore assurdo e' quasi sempre un
 * errore, e non si vuole indovinare cosa intendesse.
 *
 * @param {*} valore Quello che arriva dagli attributi.
 * @return {number} La durata in millesimi di secondo.
 */
export function durataValida( valore ) {
	const numero = Number( valore );

	if ( ! Number.isFinite( numero ) || numero < DURATA_MINIMA || numero > DURATA_MASSIMA ) {
		return DURATA_PREDEFINITA;
	}

	return Math.round( numero );
}
