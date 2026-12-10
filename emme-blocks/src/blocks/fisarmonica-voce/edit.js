/**
 * Una riga della fisarmonica dentro l'editor.
 *
 * Qui NON c'e' nessun `<details>`: la domanda e la risposta stanno tutte e
 * due a vista, sempre. Una riga chiusa nell'editor sarebbe una riga che non
 * si puo' scrivere, e per aprirla bisognerebbe cliccare su qualcosa che sul
 * sito fa un'altra cosa.
 *
 * Sul sito invece e' un `<details>` vero: vedi render.php.
 */

import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import { PanelBody, ToggleControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiVoce } from './comune';

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto ereditato dalla fisarmonica.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const { emmeId, emmeStyle, titolo, aperta } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const dentroUnGruppo = Boolean( context?.[ 'emme/fisarmonica' ] );
	const unaAllaVolta = Boolean( context?.[ 'emme/fisarmonicaUno' ] );

	const blockProps = useBlockProps( { className: classiVoce( emmeId ) } );
	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const innerProps = useInnerBlocksProps(
		{ className: 'emme-fis__corpo' },
		{ template: [ [ 'core/paragraph', { placeholder: __( 'The answer…', 'emme-blocks' ) } ] ] }
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'This row', 'emme-blocks' ) } initialOpen>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Already open when the page arrives', 'emme-blocks' ) }
						help={ aiuto(
							unaAllaVolta
								? __(
										'With «only one open at a time» on, leave this ticked on one row only: the browser keeps the first one and closes the others.',
										'emme-blocks'
								  )
								: __(
										'Useful on the first row, so whoever arrives sees straight away that there is something to read inside.',
										'emme-blocks'
								  )
						) }
						checked={ aperta }
						onChange={ ( acceso ) => setAttributes( { aperta: acceso } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				/*
				 * Niente «Scorrimento» su una riga.
				 *
				 * Una riga di fisarmonica ha gia' qualcuno che le decide
				 * l'altezza: l'apertura. L'ancoraggio che si rimpicciolisce
				 * ne vuole decidere un'altra, nello stesso momento, e due
				 * calcoli sulla stessa altezza litigano. Manuel l'ha provato
				 * il 12/11/2026 e la riga saltava di lato: «per l'ancoraggio
				 * della fisarmonica togli l'intero pannello».
				 *
				 * Il GRUPPO lo tiene: una fisarmonica intera che resta in
				 * vista mentre si legge e' una cosa sensata.
				 */
				escludi={ [ 'layout', 'hover', 'sfondo-animato', 'velo', 'scorrimento' ] }
			/>

			{ foglio && <style>{ foglio }</style> }

			<div { ...blockProps }>
				{ ! dentroUnGruppo && (
					<Notice status="warning" isDismissible={ false }>
						{ __(
							'This row is outside an accordion, so it will not appear on the site.',
							'emme-blocks'
						) }
					</Notice>
				) }

				<div className="emme-fis__testa-editor">
					<RichText
						className="emme-fis__titolo-editor"
						tagName="span"
						value={ titolo }
						onChange={ ( scritto ) => setAttributes( { titolo: scritto } ) }
						placeholder={ __( 'The question…', 'emme-blocks' ) }
						allowedFormats={ [ 'core/bold', 'core/italic' ] }
					/>

					<span className="emme-fis__segno-editor" aria-hidden="true">
						+
					</span>
				</div>

				<div { ...innerProps } />
			</div>
		</>
	);
}
