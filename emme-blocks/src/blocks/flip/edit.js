/**
 * La scheda a due facce dentro l'editor.
 *
 * Le due facce sono due contenitori quattroemme veri, non due riquadri finti:
 * ereditano tutti i pannelli — sfondo, spaziatura, bordo, perfino lo sfondo
 * animato — senza che qui si scriva una riga per ciascuno. E' la ragione per
 * cui questo blocco e' piccolo.
 *
 * Nell'editor la scheda NON si gira da sola al passaggio del mouse: mentre si
 * compone il retro, una scheda che si rigira addosso sarebbe inutilizzabile.
 * Si sceglie quale faccia guardare con i due pulsanti nella barra degli
 * strumenti, e si lavora su quella.
 */

import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
	BlockControls,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	RangeControl,
	TextControl,
	ToolbarGroup,
	ToolbarButton,
	Notice,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiScheda, DURATA_PREDEFINITA, DURATA_MINIMA, DURATA_MASSIMA } from './comune';

/**
 * Le due facce di partenza.
 *
 * Nascono gia' con un colore e uno spazio interno, perche' una scheda che
 * comincia trasparente e senza margini non si vede e non si capisce. I colori
 * vengono dalla tavolozza del tema, quindi seguono la variante di stile.
 */
const FACCIA = ( colore ) => [
	'emme/container',
	{
		emmeStyle: {
			background: { color: `var:preset|color|${ colore }` },
			spacing: { padding: { desktop: { top: '40px', right: '32px', bottom: '40px', left: '32px' } } },
			border: { radius: '12px' },
			layout: {
				display: { desktop: 'flex' },
				direction: { desktop: 'column' },
				justify: { desktop: 'center' },
				align: { desktop: 'center' },
				gap: { desktop: '12px' },
			},
			size: { minHeight: { desktop: '260px' } },
		},
	},
];

const MODELLO = [ FACCIA( 'primary' ), FACCIA( 'secondary' ) ];

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId } ) {
	const { emmeId, emmeStyle, verso, innesco, effetto, durata, etichetta } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	// Quale faccia si sta guardando. E' stato dell'interfaccia, non del blocco:
	// non si salva nella pagina, come lo schermo scelto nei pannelli.
	const [ facciaVisibile, setFacciaVisibile ] = useState( 'fronte' );

	const blockProps = useBlockProps( {
		className: [
			classiScheda( emmeId, verso, innesco, effetto ),
			'emme-flip-editor',
			facciaVisibile === 'retro' ? 'emme-flip-editor--retro' : '',
		]
			.filter( Boolean )
			.join( ' ' ),
		style: durata !== DURATA_PREDEFINITA ? { '--emme-flip-durata': `${ durata }ms` } : undefined,
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const innerProps = useInnerBlocksProps(
		{ className: 'emme-flip-perno' },
		{
			template: MODELLO,
			templateLock: 'all',
			allowedBlocks: [ 'emme/container' ],
		}
	);

	return (
		<>
			<BlockControls>
				<ToolbarGroup>
					<ToolbarButton
						isPressed={ facciaVisibile === 'fronte' }
						onClick={ () => setFacciaVisibile( 'fronte' ) }
					>
						{ __( 'Front', 'emme-blocks' ) }
					</ToolbarButton>
					<ToolbarButton
						isPressed={ facciaVisibile === 'retro' }
						onClick={ () => setFacciaVisibile( 'retro' ) }
					>
						{ __( 'Back', 'emme-blocks' ) }
					</ToolbarButton>
				</ToolbarGroup>
			</BlockControls>

			<InspectorControls>
				<PanelBody title={ __( 'Two sided card', 'emme-blocks' ) } initialOpen>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How it changes face', 'emme-blocks' ) }
						help={
							effetto === 'dissolvenza'
								? __(
										'Nothing moves: the front fades out and the back fades in at the same place. Give the two faces the SAME background and it reads as text that changes, not as a card that turns.',
										'emme-blocks'
								  )
								: __(
										'Half a turn through space. The direction below says which edge comes forward.',
										'emme-blocks'
								  )
						}
						value={ effetto }
						options={ [
							{ value: 'giro', label: __( 'It turns over', 'emme-blocks' ) },
							{ value: 'dissolvenza', label: __( 'It fades from one to the other', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { effetto: scelta } ) }
					/>

					{ effetto === 'giro' && (
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Which way it opens', 'emme-blocks' ) }
						help={ aiuto( __(
							'The name says which edge comes forward, towards the viewer. On two cards side by side, opposite directions look good.',
							'emme-blocks'
						) ) }
						value={ verso }
						options={ [
							{ value: 'destra', label: __( 'From the right (like a door)', 'emme-blocks' ) },
							{ value: 'sinistra', label: __( 'From the left', 'emme-blocks' ) },
							{ value: 'basso', label: __( 'From the bottom (like a page)', 'emme-blocks' ) },
							{ value: 'alto', label: __( 'From the top', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { verso: scelta } ) }
					/>
					) }

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'When it turns', 'emme-blocks' ) }
						help={ __(
							'On phones there is no mouse over: there it turns on touch in both cases.',
							'emme-blocks'
						) }
						value={ innesco }
						options={ [
							{ value: 'mouse', label: __( 'On mouse over', 'emme-blocks' ) },
							{ value: 'clic', label: __( 'On click, and it stays turned', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { innesco: scelta } ) }
					/>

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={
							effetto === 'dissolvenza'
								? __( 'Duration of the fade (milliseconds)', 'emme-blocks' )
								: __( 'Duration of the turn (milliseconds)', 'emme-blocks' )
						}
						help={ aiuto( __(
							'Two seconds is the slowest. Past one second the change stops being a transition and becomes something you wait for.',
							'emme-blocks'
						) ) }
						value={ durata }
						min={ DURATA_MINIMA }
						max={ DURATA_MASSIMA }
						step={ 50 }
						onChange={ ( quanto ) => setAttributes( { durata: quanto } ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'What the card is called', 'emme-blocks' ) }
						help={ aiuto( __(
							'Read out to people using a screen reader when they reach it with the tab key. For example: Consulting service, turn for details.',
							'emme-blocks'
						) ) }
						value={ etichetta }
						onChange={ ( testo ) => setAttributes( { etichetta: testo } ) }
					/>

					<Notice status="info" isDismissible={ false }>
						{ __(
							'Here the card does not turn by itself: pick Front or Back in the bar above. The turn is seen on the site.',
							'emme-blocks'
						) }
					</Notice>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'layout', 'hover', 'sfondo-animato', 'velo' ] }
			/>

			{ foglio && <style>{ foglio }</style> }
			<div { ...blockProps }>
				<div { ...innerProps } />
			</div>
		</>
	);
}
