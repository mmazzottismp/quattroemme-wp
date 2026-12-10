/**
 * Le classi della fisarmonica, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Quanto puo' durare l'apertura di una riga, in millesimi di secondo.
 *
 * Il massimo non e' prudenza: oltre al secondo l'apertura non sembra piu'
 * morbida, sembra lenta, e chi legge pensa che il sito si sia fermato.
 */
export const TEMPO_MASSIMO = 1000;

/**
 * Il tempo di apertura, riportato dentro ai limiti.
 *
 * @param {number} tempo Quello che c'e' scritto nel blocco.
 * @return {number} Un numero fra zero e il massimo.
 */
export function tempoFisarmonica( tempo ) {
	const numero = Number( tempo );

	if ( ! Number.isFinite( numero ) || numero < 0 ) {
		return 0;
	}

	return Math.min( Math.round( numero ), TEMPO_MASSIMO );
}

/**
 * Lo stile del riquadro: il solo tempo di apertura.
 *
 * Viaggia come variabile CSS e non come regola perche' il foglio di stile la
 * usa in due punti - l'altezza che cresce e il segno che gira - e un numero
 * solo in due posti si scrive una volta sola.
 *
 * @param {number} tempo Il tempo di apertura.
 * @return {Object} Lo stile da passare al riquadro.
 */
export function stileFisarmonica( tempo ) {
	return { '--emme-fis-tempo': `${ tempoFisarmonica( tempo ) }ms` };
}

/**
 * Le classi del riquadro che tiene le righe.
 *
 * @param {string}  emmeId         Identificativo del blocco.
 * @param {string}  segno          piu, freccia oppure nessuno.
 * @param {boolean} segnoASinistra Se il segno va prima della domanda.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiFisarmonica( emmeId, segno, segnoASinistra ) {
	return [
		'emme-fis',
		`emme-fis--segno-${ segno || 'piu' }`,
		classeBlocco( emmeId ),
		segnoASinistra ? 'emme-fis--segno-a-sinistra' : '',
	]
		.filter( Boolean )
		.join( ' ' );
}
