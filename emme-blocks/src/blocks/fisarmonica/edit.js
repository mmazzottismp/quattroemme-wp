/**
 * La fisarmonica dentro l'editor.
 *
 * Qui le righe stanno tutte **aperte**: si devono poter comporre tutte, e una
 * riga chiusa nell'editor e' una riga che non si puo' scrivere. Sul sito si
 * aprono e si chiudono.
 */

import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
} from '@wordpress/block-editor';
import { PanelBody, RangeControl, SelectControl, ToggleControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import ControlloMisura from '../../controls/ControlloMisura';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { leggi, scrivi } from '../../lib/valori';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiFisarmonica, stileFisarmonica, TEMPO_MASSIMO } from './comune';

const MODELLO = [
	[ 'emme/fisarmonica-voce', { titolo: __( 'First question', 'emme-blocks' ) } ],
	[ 'emme/fisarmonica-voce', { titolo: __( 'Second question', 'emme-blocks' ) } ],
	[ 'emme/fisarmonica-voce', { titolo: __( 'Third question', 'emme-blocks' ) } ],
];

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId } ) {
	const { emmeId, emmeStyle, uno, segno, segnoASinistra, tempo } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	// Lo sfondo animato: nell'editor si vede la sfumatura FERMA, con gli stessi
	// colori. Il movimento si guarda sul sito.
	const haSfondo = !! emmeStyle?.background?.animato?.tipo;
	const haVelo = !! emmeStyle?.background?.overlay;

	const blockProps = useBlockProps( {
		className: [
			classiFisarmonica( emmeId, segno, segnoASinistra ),
			haSfondo ? 'emme-has-sfondo' : '',
			haVelo ? 'emme-has-overlay' : '',
			'emme-fis-editor',
		]
			.filter( Boolean )
			.join( ' ' ),
		style: stileFisarmonica( tempo ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	/*
	 * I figli si tirano fuori dalle proprieta'.
	 *
	 * `useInnerBlocksProps` restituisce anche `children`, cioe' le righe.
	 * Servono qui dentro **dopo** la tela, quindi si prendono a parte e si
	 * mettono a mano: passandole con lo sparpagliamento e riscrivendole dopo,
	 * chi legge non capisce quali delle due vince.
	 */
	const { children: righe, ...innerProps } = useInnerBlocksProps( blockProps, {
		template: MODELLO,
		allowedBlocks: [ 'emme/fisarmonica-voce' ],
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'The accordion', 'emme-blocks' ) } initialOpen>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Only one open at a time', 'emme-blocks' ) }
						help={ aiuto( __(
							'Opening a row closes the one before. It is the browser that does it, by giving all the rows the same name: no JavaScript is involved. Where a browser does not know this yet, more than one stays open, which is the right fallback — everything is readable.',
							'emme-blocks'
						) ) }
						checked={ uno }
						onChange={ ( acceso ) => setAttributes( { uno: acceso } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Sign at the end of the row', 'emme-blocks' ) }
						value={ segno }
						options={ [
							{ value: 'piu', label: __( 'A plus that becomes a minus', 'emme-blocks' ) },
							{ value: 'freccia', label: __( 'An arrow that turns over', 'emme-blocks' ) },
							{ value: 'nessuno', label: __( 'None', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { segno: scelta } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Put the sign before the question', 'emme-blocks' ) }
						checked={ segnoASinistra }
						onChange={ ( acceso ) => setAttributes( { segnoASinistra: acceso } ) }
					/>

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How long a row takes to open', 'emme-blocks' ) }
						help={ aiuto( [
							__(
								'In thousandths of a second. Zero opens it instantly, as it did before. Around a quarter of a second it feels soft without feeling slow.',
								'emme-blocks'
							),
							__(
								'Where a browser does not know how to animate a disclosure yet, the row opens instantly: nothing breaks, it just does not glide.',
								'emme-blocks'
							),
						] ) }
						value={ tempo }
						min={ 0 }
						max={ TEMPO_MASSIMO }
						step={ 50 }
						onChange={ ( quanto ) => setAttributes( { tempo: quanto ?? 0 } ) }
					/>

					{ /*
					 * IL RIEMPIMENTO DELLA RIGA.
					 *
					 * Il foglio del blocco lo prendeva gia' da una variabile,
					 * `--emme-fis-dentro`, ma nessun comando la scriveva: era
					 * una possibilita' che esisteva e che non si poteva usare.
					 *
					 * Serve quando la fisarmonica non e' un elenco di domande
					 * ma un «leggi tutto» in fondo a una scheda, dove 1,1em
					 * sopra e sotto fanno una riga alta il doppio del
					 * necessario. Misurato il 19/11/2026 su una scheda di
					 * news: 60 px contro i 26 che servivano.
					 */ }
					<ControlloMisura
						label={ __( 'Space inside a row', 'emme-blocks' ) }
						value={ leggi( emmeStyle, 'accordion.padding' ) || '' }
						onChange={ ( misura ) =>
							setAttributes( { emmeStyle: scrivi( emmeStyle, 'accordion.padding', null, misura ) } )
						}
						help={ aiuto( __(
							'Above and below the row title. Empty leaves the usual 1.1em; write «0» for a row that is just a line of text, like a «read more» at the foot of a card.',
							'emme-blocks'
						) ) }
					/>

					<Notice status="info" isDismissible={ false }>
						{ __(
							'Here in the editor every row stays open, so you can write them all. On the site they open and close.',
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
			 * La tela sta DENTRO al riquadro delle righe, non attorno: la
			 * regola condivisa la tiene dietro a tutto quello che le sta
			 * accanto, e le righe sono proprio quelle.
			 */ }
			<div { ...innerProps }>
				{ haSfondo && <canvas className="emme-sfondo-animato" aria-hidden="true" /> }
				{ righe }
			</div>
		</>
	);
}
