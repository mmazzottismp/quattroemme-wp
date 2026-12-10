/**
 * Avvisa quando il testo non si legge sullo sfondo scelto.
 *
 * La palette del tema e' gia' verificata da una prova automatica, ma il
 * cliente puo' cambiare i colori, e puo' mettere su un singolo blocco una
 * combinazione che nessuna prova ha mai visto: grigio chiaro su crema, bianco
 * su giallo. Senza un avviso se ne accorge solo chi fatica a leggere, e di
 * solito non lo dice.
 *
 * Il controllo sta qui e non dentro il pannello colori di WordPress perche'
 * quella e' interfaccia del nucleo e non ha un punto di aggancio stabile. In
 * cambio, guardando il blocco invece che la palette, si vede la coppia vera
 * di quella sezione.
 *
 * Qui dentro c'e' solo il disegno dell'avviso: la decisione sta in
 * lib/contrasto-blocco.js, dove si puo' provare senza l'editor.
 */

import {
	useSettings,
	useBlockEditContext,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';

import { verdettoContrasto } from '../lib/contrasto-blocco';
import { normalizzaPreset } from '../lib/preset';

/**
 * Lo sfondo del contenitore piu' vicino che ne ha uno.
 *
 * SERVE PERCHE' UN FIGLIO NON SA COSA HA DIETRO. Un titolo dentro a un
 * contenitore non ha nessuno sfondo suo: quello che si vede dietro al testo
 * e' del contenitore, o del contenitore del contenitore. Si risale finche'
 * non se ne trova uno.
 *
 * `useBlockEditContext` da' il blocco in cui si sta lavorando senza doverselo
 * far passare: i pannelli quattroemme stanno dentro a ventiquattro blocchi, e
 * aggiungere una proprieta' a tutti e ventiquattro per un avviso sarebbe
 * ventiquattro occasioni di dimenticarsene una.
 *
 * `getBlockParents` con il secondo argomento a `true` li da' dal piu' vicino
 * al piu' lontano, che e' l'ordine in cui vanno guardati: vince il primo che
 * uno sfondo ce l'ha, come fa il browser.
 *
 * @return {string|null} Il colore, oppure null.
 */
function sfondoDelContenitore() {
	const { clientId } = useBlockEditContext();

	return useSelect(
		( select ) => {
			if ( ! clientId ) {
				return null;
			}

			const { getBlockParents, getBlock } = select( blockEditorStore );

			for ( const genitore of getBlockParents( clientId, true ) || [] ) {
				const colore = getBlock( genitore )?.attributes?.emmeStyle?.background?.color;

				if ( colore ) {
					return colore;
				}
			}

			return null;
		},
		[ clientId ]
	);
}

/**
 * @param {Object} props       Proprieta.
 * @param {Object} props.style Contenuto di emmeStyle.
 * @return {Element|null} L'avviso, se serve.
 */
export default function AvvisoContrasto( { style } ) {
	// normalizzaPreset e' obbligatorio e non decorativo: useSettings puo'
	// restituire i colori gia' in elenco oppure divisi per origine (default,
	// theme, custom). Leggendoli come semplice array, nel secondo caso la
	// palette risulta vuota, nessuno slug si risolve e l'avviso non compare
	// mai — un difetto invisibile, perche' un avviso che manca non si vede.
	// Stessa trappola del menu delle ombre vuoto, 04/11/2026.
	const [ palette ] = useSettings( 'color.palette' );
	const sfondoSopra = sfondoDelContenitore();
	const verdetto = verdettoContrasto( style, normalizzaPreset( palette ), sfondoSopra );

	if ( null === verdetto ) {
		return null;
	}

	return (
		<Notice status="warning" isDismissible={ false }>
			{ sprintf(
				/* translators: %s: the measured contrast ratio, e.g. 2,8. */
				__(
					'Contrast %s to 1: the text on this background is below the readability threshold, which is 4.5 to 1.',
					'emme-blocks'
				),
				verdetto.misura.toFixed( 1 ).replace( '.', ',' )
			) }
			{ ' ' }
			{ verdetto.grande &&
				__( 'It is only good enough for a large heading.', 'emme-blocks' ) + ' ' }

			{ /*
			 * COSA FARE, e dipende da dove sta lo sfondo.
			 *
			 * «Schiarisci lo sfondo» su un titolo dentro a un contenitore e'
			 * un consiglio che non si puo' seguire: su quel blocco uno
			 * sfondo non c'e'. Si dice allora dove andare a cercarlo.
			 */ }
			{ verdetto.sfondoDalGenitore
				? __(
						'The background is not this block’s: it comes from the container around it. Change the text colour here, or the background up there.',
						'emme-blocks'
				  )
				: __( 'Lighten the background or darken the text.', 'emme-blocks' ) }

			{ verdetto.testoDalTema &&
				' ' +
					__(
						'The comparison uses the text colour of the theme, because you have not chosen one on this block.',
						'emme-blocks'
					) }
		</Notice>
	);
}
