/**
 * Il pulsante dentro l'editor.
 *
 * Il testo si scrive dentro il pulsante stesso, come nei pulsanti di
 * WordPress. L'indirizzo, l'icona e la sua posizione stanno nel pannello di
 * destra, insieme ai soliti pannelli quattroemme.
 *
 * Nell'editor non si disegna un collegamento vero ma un semplice contenitore
 * con le stesse classi: cosi' l'aspetto e' identico a quello del sito, ma un
 * clic distratto non porta via dalla pagina che si sta componendo.
 */

import {
	AlignmentControl,
	BlockControls,
	InspectorControls,
	RichText,
	URLInput,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import ControlloMisura from '../../controls/ControlloMisura';
import Icona from '../../controls/Icona';
import SelettoreIcona from '../../controls/SelettoreIcona';
import { breakpoints } from '../../lib/breakpoints';
import { foglioBlocco } from '../../lib/css';
import { segna } from '../../lib/titolo';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiPulsante, stileIcona } from './comune';

const POSIZIONI = [
	{ value: 'prima', label: __( 'Before the text', 'emme-blocks' ) },
	{ value: 'dopo', label: __( 'After the text', 'emme-blocks' ) },
	{ value: 'sola', label: __( 'Icon only, no text', 'emme-blocks' ) },
];

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId } ) {
	const {
		emmeId,
		emmeStyle,
		testo,
		url,
		apriNuovaScheda,
		nofollow,
		icona,
		posizioneIcona,
		dimensioneIcona,
		allineamento,
	} = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const classi = classiPulsante( { emmeId, icona, posizioneIcona } );
	const soloIcona = !! icona && 'sola' === posizioneIcona;

	const blockProps = useBlockProps( {
		className: [ 'emme-button-wrap', allineamento ? `emme-button-wrap--${ allineamento }` : '' ]
			.filter( Boolean )
			.join( ' ' ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const disegno = icona ? <Icona slug={ icona } classe="emme-icona emme-button__icona" /> : null;

	return (
		<>
			<BlockControls group="block">
				<AlignmentControl
					value={ allineamento }
					onChange={ ( scelta ) => setAttributes( { allineamento: scelta || '' } ) }
				/>
			</BlockControls>

			<InspectorControls>
				<PanelBody title={ __( 'Link', 'emme-blocks' ) } initialOpen={ true }>
					<URLInput
						__nextHasNoMarginBottom
						label={ __( 'Address', 'emme-blocks' ) }
						value={ url }
						onChange={ ( nuovo ) => setAttributes( { url: nuovo } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Open in a new tab', 'emme-blocks' ) }
						checked={ !! apriNuovaScheda }
						onChange={ ( scelta ) => setAttributes( { apriNuovaScheda: scelta } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Ask search engines not to follow it', 'emme-blocks' ) }
						help={ __(
							'Use it for paid or unvouched links. For ordinary links leave it off.',
							'emme-blocks'
						) }
						checked={ !! nofollow }
						onChange={ ( scelta ) => setAttributes( { nofollow: scelta } ) }
					/>
				</PanelBody>

				<PanelBody title={ segna( __( 'Icon', 'emme-blocks' ), !! icona ) } initialOpen={ true }>
					<SelettoreIcona
						valore={ icona }
						onChange={ ( scelta ) => setAttributes( { icona: scelta } ) }
						aiuto={ __(
							'The icons are drawn inside the page: they cost no waiting and take the colour of the text by themselves.',
							'emme-blocks'
						) }
					/>

					{ icona && (
						<>
							<SelectControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Position', 'emme-blocks' ) }
								value={ posizioneIcona }
								options={ POSIZIONI }
								onChange={ ( scelta ) => setAttributes( { posizioneIcona: scelta } ) }
							/>

							<ControlloMisura
								label={ __( 'Size', 'emme-blocks' ) }
								tipo="fontSize"
								value={ dimensioneIcona }
								onChange={ ( misura ) => setAttributes( { dimensioneIcona: misura } ) }
								help={ __(
									'Left empty, the icon grows and shrinks with the text of the button.',
									'emme-blocks'
								) }
							/>
						</>
					) }

					{ soloIcona && (
						<p>
							{ __(
								'With the icon alone, the text written below is not shown but stays: it tells people using a screen reader what the button does. Do not leave it empty.',
								'emme-blocks'
							) }
						</p>
					) }
				</PanelBody>
			</InspectorControls>

			{ /* Disposizione: un pulsante non dispone niente al proprio interno. */ }
			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'layout', 'posizione', 'sfondo-animato', 'velo' ] }
			/>

			{ foglio && <style>{ foglio }</style> }

			<div { ...blockProps }>
				<span className={ classi } style={ stileIcona( dimensioneIcona ) }>
					{ 'dopo' !== posizioneIcona && disegno }

					{ ! soloIcona && (
						<RichText
							tagName="span"
							className="emme-button__testo"
							identifier="testo"
							value={ testo }
							onChange={ ( nuovo ) => setAttributes( { testo: nuovo } ) }
							placeholder={ __( 'Write here…', 'emme-blocks' ) }
							withoutInteractiveFormatting
							allowedFormats={ [ 'core/bold', 'core/italic' ] }
						/>
					) }

					{ 'dopo' === posizioneIcona && disegno }
				</span>
			</div>
		</>
	);
}
