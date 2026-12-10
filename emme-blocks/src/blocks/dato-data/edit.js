/**
 * La data dell'articolo, dentro l'editor.
 *
 * Il formato di fabbrica e' quello del sito, e il menu lo dice invece di
 * mostrare una casella vuota: cosi' chi non vuole decidere non decide, e
 * cambiando il formato nelle impostazioni cambia tutto insieme.
 */

import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { dateI18n, getSettings as impostazioniData } from '@wordpress/date';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import SenzaArticolo from '../../controls/SenzaArticolo';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { useArticolo, cEUnArticolo } from '../../lib/articolo';
import { classeBlocco } from '../../lib/classe.js';

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto: di quale articolo parliamo.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const { emmeId, emmeStyle, formato, quale, collegato } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const articolo = useArticolo( context );
	const delSito = impostazioniData().formats.date;

	const blockProps = useBlockProps( {
		className: [ 'emme-dato-data', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const pannelli = (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Date', 'emme-blocks' ) } initialOpen={ true }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Which date', 'emme-blocks' ) }
						value={ quale || 'pubblicazione' }
						options={ [
							{ value: 'pubblicazione', label: __( 'When it was published', 'emme-blocks' ) },
							{ value: 'modifica', label: __( 'When it was last changed', 'emme-blocks' ) },
						] }
						onChange={ ( s ) => setAttributes( { quale: s } ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Format', 'emme-blocks' ) }
						help={ aiuto( __(
							'Leave it empty to follow the site settings, which is almost always the right thing: change it there and every date on the site changes together.',
							'emme-blocks'
						) ) }
						placeholder={ delSito }
						value={ formato || '' }
						onChange={ ( s ) => setAttributes( { formato: s } ) }
					/>

					{ /*
					 * SPENTO DI FABBRICA: collegare una data porta
					 * all'articolo, che e' dove porta gia' il titolo. Due
					 * collegamenti allo stesso posto nella stessa scheda sono
					 * rumore per chi usa un lettore di schermo.
					 */ }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Links to the article', 'emme-blocks' ) }
						help={ aiuto( __(
							'Usually not needed: the title already links there, and two links to the same place in one card are read out twice.',
							'emme-blocks'
						) ) }
						checked={ !! collegato }
						onChange={ ( a ) => setAttributes( { collegato: a } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				escludi={ [ 'layout', 'sfondo-animato', 'velo', 'scorrimento' ] }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
			/>
		</>
	);

	if ( ! cEUnArticolo( context ) ) {
		return (
			<>
				{ pannelli }
				<div { ...blockProps }>
					<SenzaArticolo nome={ __( 'Post date', 'emme-blocks' ) } icona="calendar-alt" />
				</div>
			</>
		);
	}

	const quando = 'modifica' === quale ? articolo?.modified : articolo?.date;

	return (
		<>
			{ pannelli }
			{ foglio && <style>{ foglio }</style> }
			<div { ...blockProps }>
				{ quando ? (
					dateI18n( formato || delSito, quando )
				) : (
					<em>
						{ __(
							'No date yet: it appears by itself as soon as you save, and from then on it is the real one.',
							'emme-blocks'
						) }
					</em>
				) }
			</div>
		</>
	);
}
