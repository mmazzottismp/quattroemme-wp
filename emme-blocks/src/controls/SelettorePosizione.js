/**
 * Il selettore di posizione a nove caselle.
 *
 * Si clicca dove si vuole che stia il contenuto — in alto a sinistra, al
 * centro, in basso a destra — invece di scegliere due voci da due menu.
 *
 * Non e' solo questione di comodita'. I due menu che c'erano prima dicevano
 * "Allineamento orizzontale" e "Allineamento verticale", e **mentivano**
 * quando il contenitore era in colonna: in CSS la direzione principale di un
 * contenitore in colonna e' quella verticale, quindi le due etichette si
 * scambiavano di posto senza dirlo. Con la griglia il problema sparisce: il
 * riquadro e' sempre un riquadro, in alto e' sempre in alto, ed e' questo
 * componente a sapere quale delle due proprieta' CSS toccare.
 *
 *   in riga    →  orizzontale = justify-content, verticale = align-items
 *   in colonna →  orizzontale = align-items,     verticale = justify-content
 *
 * Distribuire lo spazio (ai lati, attorno, uniforme) non entra in una griglia
 * a nove caselle, perche' non e' una posizione: e' un modo di spartire lo
 * spazio che avanza. Sta in un menu suo, sotto, e quando e' acceso prende il
 * posto della casella sulla direzione principale.
 */

import { BaseControl, Button, SelectControl } from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import { __ } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import { leggi, scrivi } from '../lib/valori';
import './selettore-posizione.scss';

const TERZI = [ 'start', 'center', 'end' ];

/**
 * Le nove caselle, con il nome che legge chi usa un lettore di schermo.
 */
const CASELLE = [
	[ __( 'Top left', 'emme-blocks' ), __( 'Top', 'emme-blocks' ), __( 'Top right', 'emme-blocks' ) ],
	[ __( 'Centre left', 'emme-blocks' ), __( 'Centre', 'emme-blocks' ), __( 'Centre right', 'emme-blocks' ) ],
	[ __( 'Bottom left', 'emme-blocks' ), __( 'Bottom', 'emme-blocks' ), __( 'Bottom right', 'emme-blocks' ) ],
];

const DISTRIBUZIONI = [ 'space-between', 'space-around', 'space-evenly' ];

/**
 * Quale proprieta' CSS corrisponde all'asse che si vede.
 *
 * @param {string} direzione row oppure column.
 * @return {{orizzontale: string, verticale: string}} I due percorsi in emmeStyle.
 */
function assi( direzione ) {
	return 'column' === direzione
		? { orizzontale: 'layout.align', verticale: 'layout.justify' }
		: { orizzontale: 'layout.justify', verticale: 'layout.align' };
}

/**
 * @param {Object}   props           Proprieta.
 * @param {Object}   props.style     Contenuto di emmeStyle.
 * @param {Function} props.onChange  Chiamata con il nuovo emmeStyle.
 * @param {string}   props.schermo   Schermo su cui si sta lavorando.
 * @param {string}   props.direzione row oppure column.
 * @return {Element} Il selettore.
 */
export default function SelettorePosizione( { style, onChange, schermo, direzione } ) {
	const id = useInstanceId( SelettorePosizione, 'emme-selettore-posizione' );
	const { orizzontale, verticale } = assi( direzione );

	const principale = leggi( style, 'layout.justify', schermo ) || '';
	const distribuito = DISTRIBUZIONI.includes( principale );

	const attualeOrizzontale = leggi( style, orizzontale, schermo ) || '';
	const attualeVerticale = leggi( style, verticale, schermo ) || '';

	/**
	 * Un clic su una casella imposta tutti e due gli assi in un colpo solo.
	 *
	 * @param {string} x start, center o end.
	 * @param {string} y start, center o end.
	 */
	const scegli = ( x, y ) => {
		// Ricliccando la casella gia' scelta si torna a "non impostato": e' il
		// modo per togliere, senza aggiungere un pulsante apposta.
		const spegni = attualeOrizzontale === x && attualeVerticale === y;

		let nuovo = scrivi( style, orizzontale, schermo, spegni ? '' : x );
		nuovo = scrivi( nuovo, verticale, schermo, spegni ? '' : y );

		onChange( nuovo );
	};

	return (
		<BaseControl
			__nextHasNoMarginBottom
			id={ id }
			label={ __( 'Where the content sits', 'emme-blocks' ) }
			help={ __(
				'Click where you want it. Clicking the same cell again goes back to not set.',
				'emme-blocks'
			) }
		>
			<div className="emme-posizione" role="group" aria-labelledby={ `${ id }__label` }>
				{ CASELLE.map( ( riga, y ) => (
					<div className="emme-posizione__riga" key={ TERZI[ y ] }>
						{ riga.map( ( nome, x ) => {
							// Sulla direzione principale, una distribuzione
							// attiva prende il posto della casella.
							const xAttiva = distribuito && 'row' === direzione
								? false
								: attualeOrizzontale === TERZI[ x ];
							const yAttiva = distribuito && 'column' === direzione
								? false
								: attualeVerticale === TERZI[ y ];

							return (
								<Button
									key={ nome }
									className={ `emme-posizione__casella${
										xAttiva && yAttiva ? ' is-scelta' : ''
									}` }
									label={ nome }
									showTooltip
									aria-pressed={ xAttiva && yAttiva }
									onClick={ () => scegli( TERZI[ x ], TERZI[ y ] ) }
								>
									<span className="emme-posizione__punto" aria-hidden="true" />
								</Button>
							);
						} ) }
					</div>
				) ) }
			</div>

			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Spread the space that is left', 'emme-blocks' ) }
				help={ aiuto( __(
					'Instead of piling the content on one side, it spreads the space between the items. It takes the place of the position along the direction they run in.',
					'emme-blocks'
				) ) }
				value={ distribuito ? principale : '' }
				options={ [
					{ value: '', label: __( 'No, use the position above', 'emme-blocks' ) },
					{ value: 'space-between', label: __( 'At both ends', 'emme-blocks' ) },
					{ value: 'space-around', label: __( 'Equal space around each', 'emme-blocks' ) },
					{ value: 'space-evenly', label: __( 'Equal spaces', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) => onChange( scrivi( style, 'layout.justify', schermo, scelta ) ) }
			/>

			{ /* "Allungati" sta sempre su align-items, in riga come in colonna:
			     e' l'asse trasversale a decidere se gli elementi si allungano
			     per riempire. Cambia solo il nome di cosa si allunga. */ }
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={
					'column' === direzione
						? __( 'Width of the items', 'emme-blocks' )
						: __( 'Height of the items', 'emme-blocks' )
				}
				value={ 'stretch' === ( leggi( style, 'layout.align', schermo ) || '' ) ? 'stretch' : '' }
				options={ [
					{ value: '', label: __( 'Each its own', 'emme-blocks' ) },
					{
						value: 'stretch',
						label:
							'column' === direzione
								? __( 'All the same width', 'emme-blocks' )
								: __( 'All the same height', 'emme-blocks' ),
					},
				] }
				onChange={ ( scelta ) =>
					onChange( scrivi( style, 'layout.align', schermo, scelta === 'stretch' ? 'stretch' : '' ) )
				}
			/>
		</BaseControl>
	);
}
