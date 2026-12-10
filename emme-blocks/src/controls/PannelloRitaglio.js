/**
 * Pannello Rapporto e ritaglio.
 *
 * Imporre un rapporto a un'immagine (quadrata, 16:9, 3:4) e' il modo per avere
 * griglie allineate anche quando le foto arrivano da telefoni diversi. Le tre
 * proprieta' vanno sempre insieme:
 *
 * - il rapporto decide la forma del riquadro;
 * - l'adattamento decide se l'immagine riempie il riquadro tagliando il
 *   superfluo (riempi) o se ci sta tutta dentro lasciando spazio (contieni);
 * - la posizione decide, quando si taglia, quale parte resta visibile.
 *
 * Il rapporto cambia da uno schermo all'altro: 16:9 sul desktop e quadrato sul
 * telefono e' la combinazione che si usa piu' spesso.
 *
 * Scrive dentro emmeStyle come tutti gli altri pannelli, quindi il CSS lo fa
 * il generatore. Sta fra i controlli condivisi e non dentro il blocco immagine
 * perche' servira' uguale al video.
 */

import {
	FocalPointPicker,
	PanelBody,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { __, _x } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

const PERSONALIZZATO = '__personalizzato';

const RAPPORTI = [
	{ value: '', label: __( 'As the original', 'emme-blocks' ) },
	{ value: '1/1', label: __( 'Square (1:1)', 'emme-blocks' ) },
	{ value: '4/3', label: __( 'Classic landscape (4:3)', 'emme-blocks' ) },
	{ value: '3/2', label: __( 'Photographic (3:2)', 'emme-blocks' ) },
	{ value: '16/9', label: __( 'Panoramic (16:9)', 'emme-blocks' ) },
	{ value: '21/9', label: __( 'Wide band (21:9)', 'emme-blocks' ) },
	{ value: '3/4', label: __( 'Classic portrait (3:4)', 'emme-blocks' ) },
	{ value: '2/3', label: __( 'Photographic portrait (2:3)', 'emme-blocks' ) },
	{ value: '9/16', label: __( 'Phone portrait (9:16)', 'emme-blocks' ) },
	{ value: PERSONALIZZATO, label: __( 'Typed by hand…', 'emme-blocks' ) },
];

const POSIZIONI = [
	{ value: '', label: _x( 'Centre', 'crop', 'emme-blocks' ) },
	{ value: 'top', label: __( 'Top', 'emme-blocks' ) },
	{ value: 'bottom', label: __( 'Bottom', 'emme-blocks' ) },
	{ value: 'left', label: __( 'Left', 'emme-blocks' ) },
	{ value: 'right', label: __( 'Right', 'emme-blocks' ) },
	{ value: 'top left', label: __( 'Top left', 'emme-blocks' ) },
	{ value: 'top right', label: __( 'Top right', 'emme-blocks' ) },
	{ value: 'bottom left', label: __( 'Bottom left', 'emme-blocks' ) },
	{ value: 'bottom right', label: __( 'Bottom right', 'emme-blocks' ) },
];

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @param {string}   props.schermo  Schermo su cui si sta lavorando.
 * @param {string}   [props.anteprima] Indirizzo dell immagine, per il punto focale.
 * @return {Element} Il pannello.
 */
/**
 * Da "50% 20%" al punto che il selettore di WordPress sa trascinare.
 *
 * @param {string} posizione Il valore salvato.
 * @return {{x: number, y: number}} Il punto, con i due valori fra 0 e 1.
 */
function aPunto( posizione ) {
	const pezzi = String( posizione || '' ).trim().split( /s+/ );
	const numero = ( testo, ripiego ) => {
		const n = parseFloat( testo );

		return Number.isNaN( n ) ? ripiego : n / 100;
	};

	return { x: numero( pezzi[ 0 ], 0.5 ), y: numero( pezzi[ 1 ], 0.5 ) };
}

/**
 * Dal punto trascinato al valore da salvare.
 *
 * Il centro esatto non si scrive: e' gia' il comportamento predefinito del
 * browser, e una dichiarazione che non cambia niente e' solo peso in piu'.
 *
 * @param {{x: number, y: number}} punto Il punto.
 * @return {string} Il valore, oppure la stringa vuota se e' il centro.
 */
function daPunto( punto ) {
	const x = Math.round( ( punto?.x ?? 0.5 ) * 100 );
	const y = Math.round( ( punto?.y ?? 0.5 ) * 100 );

	return 50 === x && 50 === y ? '' : `${ x }% ${ y }%`;
}

export default function PannelloRitaglio( { style, onChange, schermo, anteprima } ) {
	const rapporto = leggi( style, 'size.aspectRatio', schermo ) || '';
	const noto = RAPPORTI.some( ( { value } ) => value !== '' && value !== PERSONALIZZATO && value === rapporto );
	const aMano = '' !== rapporto && ! noto;

	const impostaSchermo = ( percorso, valore ) => onChange( scrivi( style, percorso, schermo, valore ) );
	const imposta = ( percorso, valore ) => onChange( scrivi( style, percorso, null, valore ) );

	return (
		<PanelBody
			title={ segna( __( 'Ratio and crop', 'emme-blocks' ), !! style.size?.aspectRatio ) }
			initialOpen={ false }
		>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Ratio', 'emme-blocks' ) }
				help={ aiuto( __(
					'Forcing a ratio makes every photo come out the same shape, even when they arrive uneven.',
					'emme-blocks'
				) ) }
				value={ aMano ? PERSONALIZZATO : rapporto }
				options={ RAPPORTI }
				onChange={ ( scelta ) =>
					impostaSchermo( 'size.aspectRatio', scelta === PERSONALIZZATO ? '16/9' : scelta )
				}
			/>

			{ aMano && (
				<TextControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Ratio typed by hand', 'emme-blocks' ) }
					help={ __( 'Two numbers separated by a slash, for example 5/4.', 'emme-blocks' ) }
					value={ rapporto }
					onChange={ ( testo ) => impostaSchermo( 'size.aspectRatio', testo ) }
				/>
			) }

			{ /* Adattamento e posizione non cambiano da uno schermo all altro:
			     se il rapporto cambia, il modo di riempirlo resta lo stesso. */ }
			{ !! style.size?.aspectRatio && (
				<>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How it fills the frame', 'emme-blocks' ) }
						value={ leggi( style, 'size.objectFit' ) || '' }
						options={ [
							{ value: '', label: __( 'Not set', 'emme-blocks' ) },
							{ value: 'cover', label: __( 'Fill, cropping what is left over', 'emme-blocks' ) },
							{ value: 'contain', label: __( 'Fit inside, leaving space around', 'emme-blocks' ) },
							{ value: 'fill', label: __( 'Stretch to fill', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => imposta( 'size.objectFit', scelta ) }
					/>

					{ anteprima ? (
						<FocalPointPicker
							__nextHasNoMarginBottom
							label={ __( 'Focal point', 'emme-blocks' ) }
							help={ aiuto( __(
								'Drag the dot onto the part that must stay visible when the image is cropped. In portraits, the face.',
								'emme-blocks'
							) ) }
							url={ anteprima }
							value={ aPunto( leggi( style, 'size.objectPosition' ) ) }
							onChange={ ( punto ) => imposta( 'size.objectPosition', daPunto( punto ) ) }
						/>
					) : (
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'When it crops, what it keeps', 'emme-blocks' ) }
							help={ aiuto( __(
								'For portraits "Top" works better: that way the crop does not take off the heads.',
								'emme-blocks'
							) ) }
							value={ leggi( style, 'size.objectPosition' ) || '' }
							options={ POSIZIONI }
							onChange={ ( scelta ) => imposta( 'size.objectPosition', scelta ) }
						/>
					) }
				</>
			) }
		</PanelBody>
	);
}
