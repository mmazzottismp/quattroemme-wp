/**
 * Le schede dentro l'editor.
 *
 * Qui i pannelli stanno tutti **a vista**, uno sotto l'altro, con la loro
 * linguetta sopra: si devono poter scrivere tutti, e un pannello nascosto e'
 * un pannello che non si puo' comporre. Sul sito se ne vede uno alla volta.
 *
 * E' la stessa scelta della fisarmonica, per la stessa ragione.
 */

import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiSchede } from './comune';

const MODELLO = [
	[ 'emme/schede-voce', { titolo: __( 'First tab', 'emme-blocks' ) } ],
	[ 'emme/schede-voce', { titolo: __( 'Second tab', 'emme-blocks' ) } ],
	[ 'emme/schede-voce', { titolo: __( 'Third tab', 'emme-blocks' ) } ],
];

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId } ) {
	const { emmeId, emmeStyle, aspetto, allineamento } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	// Lo sfondo animato: nell'editor si vede la sfumatura FERMA, con gli stessi
	// colori. Il movimento si guarda sul sito.
	const haSfondo = !! emmeStyle?.background?.animato?.tipo;
	const haVelo = !! emmeStyle?.background?.overlay;

	const blockProps = useBlockProps( {
		className: [
			classiSchede( emmeId, aspetto, allineamento ),
			haSfondo ? 'emme-has-sfondo' : '',
			haVelo ? 'emme-has-overlay' : '',
			'emme-sch-editor',
		]
			.filter( Boolean )
			.join( ' ' ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	/*
	 * I figli si tirano fuori dalle proprieta': servono qui dentro **dopo**
	 * la tela dello sfondo animato, e passarli con lo sparpagliamento per poi
	 * riscriverli renderebbe impossibile capire quale delle due vinca.
	 */
	const { children: voci, ...innerProps } = useInnerBlocksProps( blockProps, {
		template: MODELLO,
		allowedBlocks: [ 'emme/schede-voce' ],
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'The tabs', 'emme-blocks' ) } initialOpen>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How the tabs look', 'emme-blocks' ) }
						value={ aspetto }
						options={ [
							{ value: 'linguette', label: __( 'Tabs of a folder', 'emme-blocks' ) },
							{ value: 'pillole', label: __( 'Pills', 'emme-blocks' ) },
							{ value: 'sottolineate', label: __( 'Underlined, nothing else', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { aspetto: scelta } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Where the row of tabs sits', 'emme-blocks' ) }
						help={ aiuto( __(
							'Spread out gives every tab the same width and fills the line: it works when the titles are short and about the same length.',
							'emme-blocks'
						) ) }
						value={ allineamento }
						options={ [
							{ value: 'sinistra', label: __( 'Left', 'emme-blocks' ) },
							{ value: 'centro', label: __( 'Centre', 'emme-blocks' ) },
							{ value: 'destra', label: __( 'Right', 'emme-blocks' ) },
							{ value: 'distese', label: __( 'Spread out over the whole width', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { allineamento: scelta } ) }
					/>

					<Notice status="info" isDismissible={ false }>
						{ __(
							'Here in the editor every panel stays open, so you can write them all. On the site one shows at a time, and the arrow keys move between tabs.',
							'emme-blocks'
						) }
					</Notice>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'layout', 'hover' ] }
			/>

			{ foglio && <style>{ foglio }</style> }

			{ /*
			 * La tela sta DENTRO al riquadro, non attorno: la regola condivisa
			 * la tiene dietro a tutto quello che le sta accanto.
			 */ }
			<div { ...innerProps }>
				{ haSfondo && <canvas className="emme-sfondo-animato" aria-hidden="true" /> }
				{ voci }
			</div>
		</>
	);
}
