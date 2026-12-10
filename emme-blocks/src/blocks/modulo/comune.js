/**
 * Le classi del modulo, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php.
 */

import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi del riquadro che tiene il modulo.
 *
 * @param {string} emmeId Identificativo del blocco.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiModulo( emmeId ) {
	return [ 'emme-modulo', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' );
}

/**
 * Quanti giorni si possono scegliere per la conservazione.
 *
 * Zero vuol dire «per sempre», ed e' il valore di partenza solo perche'
 * cancellare in automatico senza che nessuno l'abbia chiesto sarebbe peggio.
 * Il pannello consiglia di metterne uno.
 */
export const GIORNI_MASSIMI = 3650;
