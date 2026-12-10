/**
 * Pannello Bordo e ombra.
 *
 * Non e' responsive: un bordo che cambia spessore fra desktop e telefono non
 * e' mai servito, e l'ombra nemmeno. Se un giorno servira', lo schema e il
 * generatore sono gia' pronti a gestirlo, basta cambiare la dichiarazione.
 */

import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import { __, _x } from '@wordpress/i18n';

import ControlloColore from './ControlloColore';
import ControlloDimensione, { UNITA } from './ControlloDimensione';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';
import ControlloOmbraScelta from './ControlloOmbraScelta';

/*
 * I quattro lati, con l'etichetta scritta per intero.
 *
 * Scritta per INTERO e non composta da due pezzi. Prima era
 * `__( 'Weight' ) + ' ' + lato`, e ne uscivano due difetti insieme: in inglese
 * «weight» e' il peso di un carattere, non lo spessore di un bordo, quindi
 * «Weight right» non vuol dire niente; e una frase cucita da due pezzi
 * tradotti separatamente non si puo' riordinare, mentre le lingue l'ordine lo
 * cambiano. Trovato da Manuel il 12/11/2026.
 */
const LATI = [
	{ chiave: 'top', etichetta: __( 'Thickness at the top', 'emme-blocks' ) },
	{ chiave: 'right', etichetta: __( 'Thickness on the right', 'emme-blocks' ) },
	{ chiave: 'bottom', etichetta: __( 'Thickness at the bottom', 'emme-blocks' ) },
	{ chiave: 'left', etichetta: __( 'Thickness on the left', 'emme-blocks' ) },
];

const ANGOLI = [
	{ chiave: 'topLeft', etichetta: __( 'Top left corner', 'emme-blocks' ) },
	{ chiave: 'topRight', etichetta: __( 'Top right corner', 'emme-blocks' ) },
	{ chiave: 'bottomRight', etichetta: __( 'Bottom right corner', 'emme-blocks' ) },
	{ chiave: 'bottomLeft', etichetta: __( 'Bottom left corner', 'emme-blocks' ) },
];

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @return {Element} Il pannello.
 */
export default function PannelloBordo( { style, onChange } ) {
	const imposta = ( percorso, valore ) => onChange( scrivi( style, percorso, null, valore ) );
	const spessori = leggi( style, 'border.width' ) || {};


	// Il raggio puo' essere un valore unico (stringa) o quattro angoli (oggetto).
	const raggio = leggi( style, 'border.radius' );
	const angoliSeparati = !! raggio && typeof raggio === 'object';

	return (
		<PanelBody title={ segna( __( 'Border and shadow', 'emme-blocks' ), !! style.border ) } initialOpen={ false }>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Border style', 'emme-blocks' ) }
				value={ leggi( style, 'border.style' ) || '' }
				options={ [
					{ value: '', label: __( 'Not set', 'emme-blocks' ) },
					{ value: 'solid', label: __( 'Solid', 'emme-blocks' ) },
					{ value: 'dashed', label: __( 'Dashed', 'emme-blocks' ) },
					{ value: 'dotted', label: __( 'Dotted', 'emme-blocks' ) },
					{ value: 'none', label: _x( 'None', 'border style', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) => imposta( 'border.style', scelta ) }
			/>

			{ LATI.map( ( { chiave, etichetta } ) => (
				<ControlloDimensione
					key={ chiave }
					label={ etichetta }
					unita={ UNITA.spessore }
					minimo={ 0 }
					help={ __( 'Leave it empty for no border on this side.', 'emme-blocks' ) }
					value={ spessori[ chiave ] || '' }
					onChange={ ( misura ) => {
						const nuovo = { ...spessori, [ chiave ]: misura };

						for ( const lato of Object.keys( nuovo ) ) {
							if ( ! nuovo[ lato ] ) {
								delete nuovo[ lato ];
							}
						}

						imposta( 'border.width', nuovo );
					} }
				/>
			) ) }

			<ControlloColore
				label={ __( 'Border colour', 'emme-blocks' ) }
				value={ leggi( style, 'border.color' ) }
				onChange={ ( colore ) => imposta( 'border.color', colore ) }
			/>

			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Different corners', 'emme-blocks' ) }
				help={ __(
					'Use it for shapes with two rounded corners and two square ones.',
					'emme-blocks'
				) }
				checked={ angoliSeparati }
				onChange={ ( separati ) => {
					if ( separati ) {
						// Si parte dal valore unico, cosi' non si perde quello che c'era.
						const uguale = typeof raggio === 'string' ? raggio : '';
						imposta(
							'border.radius',
							uguale
								? { topLeft: uguale, topRight: uguale, bottomRight: uguale, bottomLeft: uguale }
								: ''
						);
						return;
					}

					// Tornando al valore unico si tiene quello dell'angolo in alto a sinistra.
					imposta( 'border.radius', typeof raggio === 'object' ? raggio.topLeft || '' : '' );
				} }
			/>

			{ ! angoliSeparati && (
				<ControlloDimensione
					label={ __( 'Rounded corners', 'emme-blocks' ) }
					unita={ UNITA.raggio }
					minimo={ 0 }
					help={ __( 'One value for all four. Per cent makes a circle: 50%.', 'emme-blocks' ) }
					value={ typeof raggio === 'string' ? raggio : '' }
					onChange={ ( misura ) => imposta( 'border.radius', misura ) }
				/>
			) }

			{ angoliSeparati &&
				ANGOLI.map( ( { chiave, etichetta } ) => (
					<ControlloDimensione
						key={ chiave }
						label={ etichetta }
						unita={ UNITA.raggio }
						minimo={ 0 }
						value={ ( typeof raggio === 'object' ? raggio[ chiave ] : '' ) || '' }
						onChange={ ( misura ) => {
							const nuovo = { ...( typeof raggio === 'object' ? raggio : {} ), [ chiave ]: misura };

							for ( const angolo of Object.keys( nuovo ) ) {
								if ( ! nuovo[ angolo ] ) {
									delete nuovo[ angolo ];
								}
							}

							imposta( 'border.radius', nuovo );
						} }
					/>
				) ) }

			<ControlloOmbraScelta
				label={ __( 'Shadow', 'emme-blocks' ) }
				spiegazione={ [
					__(
						'The shadows of the theme keep the whole site looking like one thing, and follow the style variation: changing it changes the pages already made.',
						'emme-blocks'
					),
					__(
						'"My shadow" is one more of the theme, there to be changed in one place and seen change everywhere.',
						'emme-blocks'
					),
					__(
						'A shadow just for this block is the exception: it lives here and nowhere else.',
						'emme-blocks'
					),
				] }
				value={ leggi( style, 'border.shadow' ) || '' }
				onChange={ ( ombra ) => imposta( 'border.shadow', ombra ) }
			/>
		</PanelBody>
	);
}
