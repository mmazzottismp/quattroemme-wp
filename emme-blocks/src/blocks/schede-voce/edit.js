/**
 * Una scheda dentro l'editor.
 *
 * Qui NON c'e' nessun pulsante di scelta: il titolo e il pannello stanno
 * tutti e due a vista, sempre. Un pannello nascosto nell'editor sarebbe un
 * pannello che non si puo' scrivere, e per aprirlo bisognerebbe cliccare su
 * qualcosa che sul sito fa un'altra cosa.
 *
 * Sul sito invece e' un gruppo di pulsanti di scelta vero: vedi render.php.
 */

import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import { PanelBody, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiVoceSchede } from './comune';

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto ereditato dal gruppo.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const { emmeId, emmeStyle, titolo } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const dentroUnGruppo = Boolean( context?.[ 'emme/schede' ] );

	const blockProps = useBlockProps( { className: classiVoceSchede( emmeId ) } );
	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const innerProps = useInnerBlocksProps(
		{ className: 'emme-sch__corpo' },
		{ template: [ [ 'core/paragraph', { placeholder: __( 'What this tab says…', 'emme-blocks' ) } ] ] }
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'This tab', 'emme-blocks' ) } initialOpen>
					{ ! dentroUnGruppo && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'This block only works inside quattroemme Tabs: on its own it has nothing to be a tab of.',
								'emme-blocks'
							) }
						</Notice>
					) }

					{ dentroUnGruppo && (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'The tab title is written here in the block, where it is seen. On the site the first tab is the one that opens.',
								'emme-blocks'
							) }
						</Notice>
					) }
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'layout', 'hover', 'sfondo-animato', 'velo', 'scorrimento' ] }
			/>

			{ foglio && <style>{ foglio }</style> }

			<div { ...blockProps }>
				<RichText
					tagName="span"
					className="emme-sch__linguetta"
					value={ titolo }
					allowedFormats={ [ 'core/bold', 'core/italic' ] }
					placeholder={ __( 'Tab title…', 'emme-blocks' ) }
					onChange={ ( testo ) => setAttributes( { titolo: testo } ) }
				/>

				<div { ...innerProps } />
			</div>
		</>
	);
}
