/**
 * Pannello Visibilita: nasconde il contenitore su certi schermi.
 *
 * Avvertenza importante, ripetuta anche nello schema: il blocco resta nel
 * codice della pagina, semplicemente non si vede. Serve a cambiare layout fra
 * desktop e telefono, NON a nascondere informazioni riservate: chi guarda il
 * sorgente della pagina le trova lo stesso.
 */

import { PanelBody, CheckboxControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { SCHERMI } from '../lib/schermi';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

/**
 * L'etichetta della casella, scritta per intero.
 *
 * Era `__( 'Hide on' ) + ' ' + nome dello schermo`, cioe' due stringhe
 * tradotte separatamente e incollate. Chi traduce vede «Hide on» e «Desktop»
 * da soli, senza sapere che finiranno attaccati, e **l'ordine delle parole
 * non si puo' cambiare** - mentre le lingue lo cambiano. In italiano usciva
 * bene per caso.
 *
 * E' una funzione e non una costante apposta: una costante si calcola al
 * caricamento del file, quando la traduzione puo' non essere ancora
 * arrivata.
 *
 * @param {string} chiave desktop, tablet o mobile.
 * @return {string} L'etichetta pronta.
 */
function nascondiSu( chiave ) {
	const scritte = {
		desktop: __( 'Hide on desktop', 'emme-blocks' ),
		tablet: __( 'Hide on tablet', 'emme-blocks' ),
		mobile: __( 'Hide on phone', 'emme-blocks' ),
	};

	return scritte[ chiave ] || chiave;
}

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @return {Element} Il pannello.
 */
export default function PannelloVisibilita( { style, onChange } ) {
	const nascosti = leggi( style, 'visibility.hideOn' ) || [];

	const cambia = ( chiave, nascondi ) => {
		const nuovi = nascondi
			? [ ...new Set( [ ...nascosti, chiave ] ) ]
			: nascosti.filter( ( schermo ) => schermo !== chiave );

		onChange( scrivi( style, 'visibility.hideOn', null, nuovi ) );
	};

	return (
		<PanelBody title={ segna( __( 'Visibility', 'emme-blocks' ), nascosti.length > 0 ) } initialOpen={ false }>
			{ SCHERMI.map( ( { chiave } ) => (
				<CheckboxControl
					key={ chiave }
					__nextHasNoMarginBottom
					label={ nascondiSu( chiave ) }
					checked={ nascosti.includes( chiave ) }
					onChange={ ( nascondi ) => cambia( chiave, nascondi ) }
				/>
			) ) }

			{ nascosti.length === SCHERMI.length && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'This way the block is not visible on any screen. If you do not need it any more, better delete it.',
						'emme-blocks'
					) }
				</Notice>
			) }
		</PanelBody>
	);
}
