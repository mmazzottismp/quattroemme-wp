/**
 * Le due cose che il pulsante deve costruire allo stesso modo nell'editor e
 * sul sito: l'elenco delle classi e la misura dell'icona.
 *
 * Il gemello in PHP sta in render.php, poche righe sotto il suo commento. Sono
 * quattro classi e una variabile: se si tocca una delle due parti, si tocca
 * anche l'altra, altrimenti l'anteprima smette di dire la verita'.
 */

import { valorePulito } from '../../lib/css';
import { classeBlocco } from '../../lib/classe.js';

/**
 * Le classi del pulsante.
 *
 * - emme-button: l'impalcatura nostra (icona e testo affiancati).
 * - wp-element-button: la classe dei pulsanti di WordPress. E' quella che fa
 *   arrivare forma, colori e spaziature dal tema, e che li fa cambiare
 *   insieme allo stile scelto per il sito.
 * - emme-b-<id>: l'aggancio delle regole scritte dai pannelli quattroemme.
 *
 * @param {Object} props                Proprieta.
 * @param {string} props.emmeId         Identificativo del blocco.
 * @param {string} props.icona          Nome breve dell'icona, se c'e'.
 * @param {string} props.posizioneIcona prima, dopo oppure sola.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiPulsante( { emmeId, icona, posizioneIcona } ) {
	return [
		'emme-button',
		'wp-element-button',
		classeBlocco( emmeId ),
		icona && 'sola' === posizioneIcona ? 'emme-button--sola-icona' : '',
	]
		.filter( Boolean )
		.join( ' ' );
}

/**
 * La misura dell'icona, come variabile CSS sul pulsante.
 *
 * Vuota significa "come il testo": in quel caso non si scrive niente e vale
 * il valore di ripiego che sta nel foglio di stile.
 *
 * @param {string} dimensione Valore scelto, anche un preset del tema.
 * @return {Object|undefined} Lo stile da mettere sul pulsante.
 */
export function stileIcona( dimensione ) {
	const misura = valorePulito( dimensione );

	return misura ? { '--emme-icona-dim': misura } : undefined;
}
