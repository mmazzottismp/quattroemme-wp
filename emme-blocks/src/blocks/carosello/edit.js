/**
 * Il carosello dentro l'editor.
 *
 * Qui NON gira: le diapositive stanno impilate una sotto l'altra, come
 * sarebbero senza JavaScript. E' di proposito. Un carosello che nell'editor
 * si muove rende impossibile comporre la terza diapositiva, e per raggiungere
 * un blocco bisognerebbe inseguirlo. Il movimento si guarda sul sito.
 *
 * Le diapositive sono contenitori quattroemme veri, quindi hanno tutti i loro
 * pannelli: sfondo, spaziatura, bordo, perfino lo sfondo animato.
 */

import { useBlockProps, useInnerBlocksProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RangeControl, ToggleControl, TextControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiCarosello, LIMITI } from './comune';

/**
 * Le diapositive di partenza: tre, perche' con due non si capisce che e' un
 * carosello e con una non lo e'.
 */
const DIAPOSITIVA = ( colore ) => [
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
			size: { minHeight: { desktop: '280px' } },
		},
	},
];

const MODELLO = [ DIAPOSITIVA( 'primary' ), DIAPOSITIVA( 'secondary' ), DIAPOSITIVA( 'accent' ) ];

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId } ) {
	const { emmeId, emmeStyle } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const blockProps = useBlockProps( {
		className: `${ classiCarosello( emmeId ) } emme-car-editor`,
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const innerProps = useInnerBlocksProps(
		{ className: 'emme-car-pista' },
		{
			template: MODELLO,
			allowedBlocks: [ 'emme/container' ],
			orientation: 'vertical',
		}
	);

	/**
	 * Un cursore che legge i suoi limiti dalla stessa tabella che usa il sito.
	 *
	 * @param {string} quale  Nome del limite.
	 * @param {string} titolo Etichetta.
	 * @param {string} nota   Spiegazione, che diventa la «i» accanto.
	 * @param {number} scatto Passo del cursore.
	 * @return {Element} Il comando.
	 */
	const cursore = ( quale, titolo, nota, scatto ) => (
		<RangeControl
			__nextHasNoMarginBottom
			__next40pxDefaultSize
			label={ titolo }
			help={ aiuto( nota ) }
			value={ attributes[ quale ] }
			min={ LIMITI[ quale ].minimo }
			max={ LIMITI[ quale ].massimo }
			step={ scatto }
			onChange={ ( quanto ) => setAttributes( { [ quale ]: quanto } ) }
		/>
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Carousel', 'emme-blocks' ) } initialOpen>
					{ /*
					 * UNO ALLA VOLTA, TUTTI E DUE.
					 *
					 * Questi due numeri si moltiplicano fra loro, e il punto
					 * in cui le diapositive di lato cominciano a essere
					 * tagliate dal bordo e' stretto: fra 40 e 45 di larghezza
					 * c'e' tutta la differenza. A scatti di 5 i valori giusti
					 * stavano in mezzo e non si potevano scegliere - lo ha
					 * scoperto Manuel il 09/11/2026 provando a mettere 38.
					 */ }
					{ cursore(
						'larghezza',
						__( 'Width of one slide (%)', 'emme-blocks' ),
						__( 'As a percentage of the block. Below 70% the ones at the side are visible too.', 'emme-blocks' ),
						1
					) }

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Fit them to the width', 'emme-blocks' ) }
						help={ aiuto( __(
							'Recommended. The block measures the slides and works out the largest distance that cuts none of them, and does it again when the width changes. Without this the distance has to be found by trial, and a value that works on a laptop cuts on a tablet.',
							'emme-blocks'
						) ) }
						checked={ attributes.adatta }
						onChange={ ( acceso ) => setAttributes( { adatta: acceso } ) }
					/>

					{ /*
					 * Acceso «adatta alla larghezza», la distanza non la
					 * decide piu' chi compone: il cursore sparisce invece di
					 * restare li' a non fare niente.
					 */ }
					{ ! attributes.adatta &&
						cursore(
							'passo',
							__( 'Distance between one and the next (%)', 'emme-blocks' ),
							__( 'As a percentage of the slide. Below 50 they overlap.', 'emme-blocks' ),
							1
						) }

					{ cursore(
						'profondita',
						__( 'How far back they go (pixels)', 'emme-blocks' ),
						__( 'Zero puts them all on the same plane, that is a flat carousel.', 'emme-blocks' ),
						10
					) }

					{ cursore(
						'giro',
						__( 'How much they turn (degrees)', 'emme-blocks' ),
						__( 'The slides at the side turn towards the centre. Zero leaves them straight.', 'emme-blocks' ),
						1
					) }

					{ cursore(
						'visibili',
						__( 'How many are visible on each side', 'emme-blocks' ),
						__( 'The others disappear, and cannot even be reached with the tab key.', 'emme-blocks' ),
						1
					) }

					{ cursore(
						'durata',
						__( 'Duration of the movement (milliseconds)', 'emme-blocks' ),
						'',
						50
					) }

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Turn forever', 'emme-blocks' ) }
						help={ aiuto( __(
							'Switched off, the carousel stops at the first and the last, and the arrows go dim.',
							'emme-blocks'
						) ) }
						checked={ attributes.anello }
						onChange={ ( acceso ) => setAttributes( { anello: acceso } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Advances on its own', 'emme-blocks' ) }
						help={ aiuto( __(
							'It stops on mouse over, with the focus inside, off screen and when the tab is hidden. People who asked for fewer animations will not see it start at all.',
							'emme-blocks'
						) ) }
						checked={ attributes.automatico }
						onChange={ ( acceso ) => setAttributes( { automatico: acceso } ) }
					/>

					{ attributes.automatico &&
						cursore(
							'intervallo',
							__( 'How often it changes (milliseconds)', 'emme-blocks' ),
							'',
							500
						) }

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'What the carousel is called', 'emme-blocks' ) }
						help={ __(
							'Read out to people using a screen reader. For example: What our clients say.',
							'emme-blocks'
						) }
						value={ attributes.etichetta }
						onChange={ ( testo ) => setAttributes( { etichetta: testo } ) }
					/>

					{ /*
					 * Questa spiegazione nasce da un malinteso vero, e per
					 * questo e' scritta qui dentro e non solo in un documento.
					 * Manuel ha provato il carosello cliccando la diapositiva
					 * AL CENTRO e non succedeva niente — che e' il
					 * comportamento voluto, perche' il centro e' il posto dei
					 * contenuti. Ci sono voluti quattro giri per capire che il
					 * difetto non era nel codice ma nel non aver detto cosa
					 * aspettarsi. Chi usera' il blocco deve saperlo dal
					 * pannello, non scoprirlo provando.
					 */ }
					<Notice status="info" isDismissible={ false }>
						{ __(
							'What every gesture does, on the site: the slide IN THE CENTRE does not react to clicks, and that is on purpose — the buttons and links live in there, and they have to work. You turn it by clicking a slide AT THE SIDE, by dragging, with the arrows and dots below, or with the keyboard arrows. The pointer turns into a hand exactly where a click brings a slide to the centre.',
							'emme-blocks'
						) }
					</Notice>

					<Notice status="info" isDismissible={ false }>
						{ __(
							'Here in the editor the slides stay stacked, so you can compose them all. The carousel is seen on the site.',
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
