/**
 * Le classi di un campo, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi del riquadro che tiene un campo.
 *
 * Il tipo finisce in una classe sua perche' un campo di testo e un gruppo di
 * caselle vogliono aspetti diversi, e perche' chi tiene il sito possa dare
 * una regola a tutte le caselle senza toccare il blocco.
 *
 * @param {string}  emmeId       Identificativo del blocco.
 * @param {string}  tipo         Tipo di campo.
 * @param {boolean} haErrore     Se il campo e' stato segnalato come sbagliato.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiCampo( emmeId, tipo, haErrore = false ) {
	return [
		'emme-campo',
		`emme-campo--${ tipo }`,
		classeBlocco( emmeId ),
		haErrore ? 'emme-campo--sbagliato' : '',
	]
		.filter( Boolean )
		.join( ' ' );
}
