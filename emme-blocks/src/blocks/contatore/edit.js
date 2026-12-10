/**
 * Il contatore dentro l'editor.
 *
 * Qui il numero sta **fermo** sul suo valore finale, che e' anche quello che
 * si vede sul sito prima che il conteggio parta. Farlo salire nell'editor
 * vorrebbe dire vederlo ripartire a ogni modifica di un campo, e non si
 * riuscirebbe piu' a leggere il numero che si sta impostando.
 */

import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RangeControl, TextControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiContatore, scriviNumero } from './comune';

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId } ) {
	const { emmeId, emmeStyle, da, a, durata, decimali, prima, dopo } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const blockProps = useBlockProps( { className: classiContatore( emmeId ) } );
	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'The counter', 'emme-blocks' ) } initialOpen>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="number"
						label={ __( 'It arrives at', 'emme-blocks' ) }
						help={ __( 'The real figure: this is the one written in the page.', 'emme-blocks' ) }
						value={ a }
						onChange={ ( valore ) => setAttributes( { a: Number( valore ) || 0 } ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="number"
						label={ __( 'It starts from', 'emme-blocks' ) }
						help={ aiuto( __(
							'Almost always zero. Starting from a number close to the final one makes the count barely noticeable, which is sometimes exactly what you want.',
							'emme-blocks'
						) ) }
						value={ da }
						onChange={ ( valore ) => setAttributes( { da: Number( valore ) || 0 } ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Written before', 'emme-blocks' ) }
						help={ __( 'For example + or €.', 'emme-blocks' ) }
						value={ prima }
						onChange={ ( testo ) => setAttributes( { prima: testo } ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Written after', 'emme-blocks' ) }
						help={ __( 'For example % or a word: clients, years, projects.', 'emme-blocks' ) }
						value={ dopo }
						onChange={ ( testo ) => setAttributes( { dopo: testo } ) }
					/>

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Digits after the comma', 'emme-blocks' ) }
						value={ decimali }
						min={ 0 }
						max={ 3 }
						step={ 1 }
						onChange={ ( quante ) => setAttributes( { decimali: quante ?? 0 } ) }
					/>

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How long the count takes', 'emme-blocks' ) }
						help={ aiuto( [
							__(
								'In thousandths of a second. Around a second and a half is read as fast; past three it becomes a wait.',
								'emme-blocks'
							),
							__(
								'Zero means no count at all: the number is simply there.',
								'emme-blocks'
							),
						] ) }
						value={ durata }
						min={ 0 }
						max={ 5000 }
						step={ 100 }
						onChange={ ( quanto ) => setAttributes( { durata: quanto ?? 0 } ) }
					/>

					<Notice status="info" isDismissible={ false }>
						{ __(
							'Here the number stands still on its final value. On the site it counts up when it comes into view, once. Whoever asked their computer to reduce animations sees it still there too.',
							'emme-blocks'
						) }
					</Notice>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'layout', 'sfondo-animato', 'velo' ] }
			/>

			{ foglio && <style>{ foglio }</style> }

			<div { ...blockProps }>
				{ !! prima && <span className="emme-cont__prima">{ prima }</span> }
				<span className="emme-cont__numero">{ scriviNumero( a, decimali ) }</span>
				{ !! dopo && <span className="emme-cont__dopo">{ dopo }</span> }
			</div>
		</>
	);
}
