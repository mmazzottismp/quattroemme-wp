/**
 * Pannello Spaziatura: lo spazio interno e quello esterno, lato per lato.
 *
 * Spazio interno (padding): fra il bordo del contenitore e quello che ha dentro.
 * Spazio esterno (margin): fra il contenitore e quello che gli sta intorno.
 *
 * Il margine e' chiuso di suo: nelle sezioni di pagina si usa quasi sempre lo
 * spazio interno, e tenere aperti otto controlli insieme confonde.
 */

import { PanelBody } from '@wordpress/components';
import { __, _x } from '@wordpress/i18n';

import ControlloMisura from './ControlloMisura';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

const LATI = [
	{ chiave: 'top', etichetta: __( 'Above', 'emme-blocks' ) },
	{ chiave: 'right', etichetta: _x( 'Right', 'side', 'emme-blocks' ) },
	{ chiave: 'bottom', etichetta: __( 'Below', 'emme-blocks' ) },
	{ chiave: 'left', etichetta: _x( 'Left', 'side', 'emme-blocks' ) },
];

/**
 * I quattro lati di una proprieta.
 *
 * @param {Object}   props           Proprieta.
 * @param {Object}   props.style     Contenuto di emmeStyle.
 * @param {Function} props.onChange  Chiamata con il nuovo emmeStyle.
 * @param {string}   props.schermo   Schermo su cui si sta lavorando.
 * @param {string}   props.percorso  Percorso della proprieta, es. "spacing.padding".
 * @return {Element} I quattro controlli.
 */
function QuattroLati( { style, onChange, schermo, percorso } ) {
	const riquadro = leggi( style, percorso, schermo ) || {};

	return (
		<>
			{ LATI.map( ( { chiave, etichetta } ) => (
				<ControlloMisura
					key={ chiave }
					label={ etichetta }
					value={ riquadro[ chiave ] }
					onChange={ ( misura ) => {
						// I lati svuotati si tolgono, non si salvano come stringa
						// vuota: emmeStyle finisce nel contenuto della pagina e
						// deve restare pulito.
						const nuovo = { ...riquadro, [ chiave ]: misura };

						for ( const lato of Object.keys( nuovo ) ) {
							if ( ! nuovo[ lato ] ) {
								delete nuovo[ lato ];
							}
						}

						onChange( scrivi( style, `${ percorso }.${ schermo }`, null, nuovo ) );
					} }
				/>
			) ) }
		</>
	);
}

/**
 * @param {Object}   props                  Proprieta.
 * @param {Object}   props.style            Contenuto di emmeStyle.
 * @param {Function} props.onChange         Chiamata con il nuovo emmeStyle.
 * @param {string}   props.schermo          Schermo su cui si sta lavorando.
 * @param {boolean}  [props.mostraMargine]  Se mostrare lo spazio esterno.
 * @return {Element} I pannelli.
 */
export default function PannelloSpaziatura( { style, onChange, schermo, mostraMargine = true } ) {
	return (
		<>
			<PanelBody title={ segna( __( 'Inner space', 'emme-blocks' ), !! leggi( style, 'spacing.padding' ) ) } initialOpen={ false }>
				<QuattroLati
					style={ style }
					onChange={ onChange }
					schermo={ schermo }
					percorso="spacing.padding"
				/>
			</PanelBody>

			{ /*
			 * Lo spazio ESTERNO si puo' togliere, lo spazio interno no.
			 *
			 * Serve alle carte del mazzo: li' il margine non e' libero, e'
			 * lo spazio che il mazzo tiene da parte per quando le carte si
			 * apriranno. Offrirlo vorrebbe dire offrire un comando che
			 * disfa il blocco, ed e' la stessa ragione per cui lo sfondo
			 * animato e il velo si possono togliere da qui.
			 */ }
			{ mostraMargine && (
				<PanelBody title={ segna( __( 'Outer space', 'emme-blocks' ), !! leggi( style, 'spacing.margin' ) ) } initialOpen={ false }>
					<QuattroLati
						style={ style }
						onChange={ onChange }
						schermo={ schermo }
						percorso="spacing.margin"
					/>
				</PanelBody>
			) }
		</>
	);
}
