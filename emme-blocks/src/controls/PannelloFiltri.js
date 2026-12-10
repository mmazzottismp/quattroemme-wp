/**
 * Pannello Filtri grafici.
 *
 * Bianco e nero, luminosita', contrasto, intensita' dei colori, sfocatura.
 * E gli stessi quattro al passaggio del mouse, che e' la parte che conta: la
 * foto in bianco e nero che torna a colori quando ci passi sopra e' il
 * classico delle pagine "chi siamo", e con i blocchi di WordPress non si fa.
 *
 * Due avvertenze reali, scritte nell'aiuto dei controlli:
 *
 * - scurire una foto per scriverci sopra funziona, ma il contrasto del testo
 *   va comunque verificato: un filtro non e' una garanzia di leggibilita';
 * - la sfocatura costa al browser piu' degli altri, e su una pagina piena di
 *   immagini sfocate si sente.
 */

import { PanelBody, RangeControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

/**
 * I cinque filtri: chiave, etichetta, estremi, valore che non fa niente.
 */
const FILTRI = [
	{
		chiave: 'grayscale',
		etichetta: __( 'Black and white', 'emme-blocks' ),
		min: 0,
		max: 100,
		passo: 5,
		neutro: 0,
	},
	{
		chiave: 'brightness',
		etichetta: __( 'Brightness', 'emme-blocks' ),
		min: 20,
		max: 180,
		passo: 5,
		neutro: 100,
	},
	{
		chiave: 'contrast',
		etichetta: __( 'Contrast', 'emme-blocks' ),
		min: 20,
		max: 180,
		passo: 5,
		neutro: 100,
	},
	{
		chiave: 'saturate',
		etichetta: __( 'Colour intensity', 'emme-blocks' ),
		min: 0,
		max: 200,
		passo: 5,
		neutro: 100,
	},
	{
		chiave: 'blur',
		etichetta: __( 'Blur', 'emme-blocks' ),
		min: 0,
		max: 20,
		passo: 1,
		neutro: 0,
	},
];

/**
 * Una fila di cursori che scrivono dentro un gruppo di filtri.
 *
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @param {string}   props.percorso "filters" oppure "hover.filters".
 * @return {Element} I cursori.
 */
function Cursori( { style, onChange, percorso } ) {
	return (
		<>
			{ FILTRI.map( ( { chiave, etichetta, min, max, passo, neutro } ) => {
				const attuale = leggi( style, `${ percorso }.${ chiave }` );

				return (
					<RangeControl
						key={ chiave }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ etichetta }
						value={ attuale === undefined ? neutro : attuale }
						min={ min }
						max={ max }
						step={ passo }
						// Rimettendolo sul valore che non fa niente, la voce
						// sparisce invece di restare scritta: meno roba nella
						// pagina salvata e meno CSS in quella pubblicata.
						onChange={ ( quanto ) =>
							onChange(
								scrivi(
									style,
									`${ percorso }.${ chiave }`,
									null,
									quanto === neutro ? '' : quanto
								)
							)
						}
					/>
				);
			} ) }
		</>
	);
}

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @return {Element} Il pannello.
 */
export default function PannelloFiltri( { style, onChange } ) {
	const haFiltri = !! style.filters || !! style.hover?.filters;
	const alMouse = !! style.hover?.filters;

	return (
		<PanelBody title={ segna( __( 'Graphic filters', 'emme-blocks' ), haFiltri ) } initialOpen={ false }>
			<Cursori style={ style } onChange={ onChange } percorso="filters" />

			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'They change on mouse over', 'emme-blocks' ) }
				help={ aiuto( __(
					'For the black and white photo that comes back to colour: set Black and white to 100 above, and to 0 below. On a phone nothing happens, because there is no mouse.',
					'emme-blocks'
				) ) }
				checked={ alMouse }
				onChange={ ( acceso ) =>
					onChange(
						scrivi(
							style,
							'hover.filters',
							null,
							// Accendendo si parte dai valori neutri, cosi' si
							// vede subito cosa si sta cambiando.
							acceso ? { grayscale: 0 } : ''
						)
					)
				}
			/>

			{ alMouse && <Cursori style={ style } onChange={ onChange } percorso="hover.filters" /> }
		</PanelBody>
	);
}
