/**
 * Una carta del mazzo dentro l'editor.
 *
 * Non ha comandi propri oltre a quelli di aspetto: dove va a finire lo
 * decide il gruppo, che e' l'unico a sapere quante carte ci sono e in che
 * ordine stanno.
 */

import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
} from '@wordpress/block-editor';
import { PanelBody, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiCarta } from './comune';

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto ereditato dal gruppo.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const { emmeId, emmeStyle } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const dentroUnMazzo = Boolean( context?.[ 'emme/mazzo' ] );

	const blockProps = useBlockProps( { className: classiCarta( emmeId ) } );

	const innerProps = useInnerBlocksProps( blockProps, {
		template: [
			[ 'core/heading', { level: 3, placeholder: __( 'What this card is…', 'emme-blocks' ) } ],
			[ 'core/paragraph', { placeholder: __( 'A line about it…', 'emme-blocks' ) } ],
		],
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'This card', 'emme-blocks' ) } initialOpen>
					{ ! dentroUnMazzo && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'This block only works inside quattroemme Deck: on its own it has no deck to be a card of.',
								'emme-blocks'
							) }
						</Notice>
					) }

					{ dentroUnMazzo && (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'Where this card lands is decided by the deck, which is the only one that knows how many cards there are. The first card is the centre one.',
								'emme-blocks'
							) }
						</Notice>
					) }
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'posizione', 'scorrimento', 'sfondo-animato', 'velo', 'margine' ] }
			/>

			{ foglio && <style>{ foglio }</style> }

			<div { ...innerProps } />
		</>
	);
}
