/**
 * Il disegno di un'icona dentro l'editor.
 *
 * E' il gemello di Emme\Icons::svg() in PHP: stessi attributi, stesso
 * riquadro, stesso disegno. Quello che si vede nell'editor e' quello che
 * finisce nella pagina.
 *
 * Il disegno viene inserito cosi' com'e'. Si puo' fare perche' non arriva da
 * fuori: e' il nostro file shared/icone.json, che entra nel programma al
 * momento della compilazione. Nessun testo scritto da un utente passa di qui.
 */

import { corpoIcona } from '../lib/icone';

/**
 * Gli spessori previsti, gli stessi di EmmeIcons::SPESSORI. Uno spessore
 * fuori elenco viene ignorato invece di finire dentro l'attributo.
 */
const SPESSORI = [ '1', '1.25', '1.5', '1.75', '2', '2.5', '3' ];

/**
 * @param {Object} props            Proprieta.
 * @param {string} props.slug       Nome breve dell'icona.
 * @param {string} [props.classe]   Classi CSS da mettere sul disegno.
 * @param {string} [props.spessore] Spessore del tratto; vuoto lascia quello di Lucide.
 * @return {Element|null} Il disegno, oppure niente se l'icona non esiste.
 */
export default function Icona( { slug, classe = 'emme-icona', spessore = '' } ) {
	const corpo = corpoIcona( slug );

	if ( ! corpo ) {
		return null;
	}

	return (
		<svg
			xmlns="http://www.w3.org/2000/svg"
			viewBox="0 0 24 24"
			fill="none"
			stroke="currentColor"
			strokeWidth={ SPESSORI.includes( spessore ) ? spessore : '2' }
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
			focusable="false"
			className={ classe }
			dangerouslySetInnerHTML={ { __html: corpo } }
		/>
	);
}
