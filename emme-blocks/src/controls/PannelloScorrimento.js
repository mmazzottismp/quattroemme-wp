/**
 * Pannello Scorrimento: come il blocco si comporta mentre la pagina scorre.
 *
 * E' l'unico pannello che descrive un COMPORTAMENTO e non uno stato. Tutti
 * gli altri scrivono regole che valgono sempre; qui qualcosa deve guardare lo
 * scorrimento mentre succede, e lo fa un file JavaScript di una ventina di
 * righe utili che il sito carica solo dove serve davvero.
 *
 * Nasce per le testate. Il comportamento e' stato osservato nel browser su
 * una pagina pubblica il 10/11/2026 e riscritto da zero: sta in una riga,
 *
 *     altezza = massimo fra il minimo e ( altezza a riposo - quanto hai scorso )
 *
 * Non c'e' nessuna animazione a tempo: l'altezza e' legata al dito, ed e' il
 * motivo per cui l'effetto non disturba chi sta leggendo.
 */

import { PanelBody, RangeControl, SelectControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import ControlloColore from './ControlloColore';
import ControlloMisura from './ControlloMisura';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @param {string}   props.schermo  Schermo su cui si sta lavorando.
 * @return {Element} Il pannello.
 */
export default function PannelloScorrimento( { style, onChange, schermo } ) {
	// `pin` e' l'unica proprieta responsive del gruppo: una testata ancorata
	// su telefono mangia meta dello spazio utile, e spesso si spegne.
	const ancora = leggi( style, 'scroll.pin', schermo ) === true;
	const valore = ( chiave ) => leggi( style, `scroll.${ chiave }` );
	const imposta = ( chiave, nuovo ) => onChange( scrivi( style, `scroll.${ chiave }`, null, nuovo ) );

	return (
		<PanelBody
			title={ segna( __( 'On scroll', 'emme-blocks' ), !! style.scroll ) }
			initialOpen={ false }
		>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Stays at the top while the page scrolls', 'emme-blocks' ) }
				help={ __(
					'The space it leaves stays occupied, so the content below never jumps.',
					'emme-blocks'
				) }
				checked={ ancora }
				onChange={ ( acceso ) => onChange( scrivi( style, 'scroll.pin', schermo, acceso ? true : '' ) ) }
			/>

			{ ancora && (
				<>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How it gets smaller', 'emme-blocks' ) }
						value={ valore( 'mode' ) || '' }
						options={ [
							{ value: '', label: __( 'It stays its own size', 'emme-blocks' ) },
							{ value: 'shrink', label: __( 'It shrinks as you scroll', 'emme-blocks' ) },
							{ value: 'slide', label: __( 'It slides in already small', 'emme-blocks' ) },
						] }
						help={
							valore( 'mode' ) === 'slide'
								? __(
										'It stays whole until the threshold, then it appears already small, sliding down from the top.',
										'emme-blocks'
								  )
								: __(
										'One pixel of height for every pixel scrolled, down to the minimum. It follows the finger, so it is not noticeable while reading.',
										'emme-blocks'
								  )
						}
						onChange={ ( scelta ) => imposta( 'mode', scelta ) }
					/>

					{ valore( 'mode' ) === 'slide' && (
						<ControlloMisura
							label={ __( 'After how much scrolling it appears', 'emme-blocks' ) }
							help={ aiuto( __(
								'Leave it empty and it appears once the page has scrolled as much as the bar is tall.',
								'emme-blocks'
							) ) }
							value={ valore( 'threshold' ) }
							onChange={ ( misura ) => imposta( 'threshold', misura ) }
						/>
					) }

					{ !! valore( 'mode' ) && (
						<>
							<ControlloMisura
								label={ __( 'Height when fully shrunk', 'emme-blocks' ) }
								value={ valore( 'minHeight' ) }
								onChange={ ( misura ) => imposta( 'minHeight', misura ) }
							/>

							<RangeControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'How much is left of the images inside (%)', 'emme-blocks' ) }
								help={ aiuto( [
									__(
										'At 30, an image 100 pixels tall ends up 30. Every image inside the block shrinks by the same proportion, together with the block.',
										'emme-blocks'
									),
									__(
										'In a header the image inside is the logo, which is what this was made for. In any other block it is whatever images are in there.',
										'emme-blocks'
									),
								] ) }
								value={
									valore( 'contentMin' ) === undefined
										? undefined
										: Math.round( valore( 'contentMin' ) * 100 )
								}
								min={ 10 }
								max={ 100 }
								step={ 5 }
								allowReset
								onChange={ ( quanto ) =>
									imposta( 'contentMin', quanto === undefined ? '' : quanto / 100 )
								}
							/>
						</>
					) }

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'It hides going down and comes back going up', 'emme-blocks' ) }
						help={ aiuto( __(
							'Gives the whole screen to the reading, and brings the menu back as soon as they look for it.',
							'emme-blocks'
						) ) }
						checked={ valore( 'hideDown' ) === true }
						onChange={ ( acceso ) => imposta( 'hideDown', acceso ? true : '' ) }
					/>

					<ControlloMisura
						label={ __( 'Distance from the top', 'emme-blocks' ) }
						help={ __(
							'Leave room for an admin bar or a notice that sits above.',
							'emme-blocks'
						) }
						value={ valore( 'top' ) }
						onChange={ ( misura ) => imposta( 'top', misura ) }
					/>

					<ControlloColore
						label={ __( 'Background once pinned', 'emme-blocks' ) }
						help={ aiuto( __(
							'Needed: with no background the content scrolls underneath and shows through the menu.',
							'emme-blocks'
						) ) }
						value={ valore( 'background' ) }
						onChange={ ( colore ) => imposta( 'background', colore ) }
					/>

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How far above the rest', 'emme-blocks' ) }
						help={ __(
							'If something still goes over it, raise this.',
							'emme-blocks'
						) }
						value={ valore( 'zIndex' ) }
						min={ 0 }
						max={ 999 }
						step={ 10 }
						allowReset
						onChange={ ( quanto ) => imposta( 'zIndex', quanto === undefined ? '' : quanto ) }
					/>
				</>
			) }
		</PanelBody>
	);
}
