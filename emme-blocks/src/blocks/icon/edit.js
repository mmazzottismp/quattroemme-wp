/**
 * L'icona dentro l'editor.
 *
 * Il blocco salva il nome dell'icona, non il disegno: il disegno lo scrive
 * render.php leggendo la libreria. Cosi' se un giorno correggiamo un'icona,
 * le pagine gia' scritte prendono quella nuova da sole.
 *
 * Non ha un pannello per il cerchio colorato dietro, e non e' una
 * dimenticanza: quel cerchio sono tre impostazioni che esistono gia' —
 * Sfondo, Spazio interno e il raggio in Bordo — applicate al riquadro che
 * tiene l'icona. Un comando in piu' che fa quello che tre comandi fanno gia'
 * e' un comando che prima o poi dice una cosa diversa dagli altri tre.
 */

import {
	InspectorControls,
	useBlockProps,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import ControlloColore from '../../controls/ControlloColore';
import ControlloMisura from '../../controls/ControlloMisura';
import Icona from '../../controls/Icona';
import SelettoreIcona from '../../controls/SelettoreIcona';
import { breakpoints } from '../../lib/breakpoints';
import { foglioBlocco, valorePulito } from '../../lib/css';
import { leggi, scrivi } from '../../lib/valori';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiContenitore, classiIcona } from './comune';

const POSIZIONI = [
	{ value: '', label: __( 'As the container decides', 'emme-blocks' ) },
	{ value: 'left', label: __( 'Left', 'emme-blocks' ) },
	{ value: 'center', label: __( 'Centre', 'emme-blocks' ) },
	{ value: 'right', label: __( 'Right', 'emme-blocks' ) },
];

const SPESSORI = [
	{ value: '', label: __( 'Normal', 'emme-blocks' ) },
	{ value: '1', label: __( 'Hairline', 'emme-blocks' ) },
	{ value: '1.25', label: __( 'Extra light', 'emme-blocks' ) },
	{ value: '1.5', label: __( 'Thin', 'emme-blocks' ) },
	{ value: '1.75', label: __( 'Slightly light', 'emme-blocks' ) },
	{ value: '2.5', label: __( 'Semibold', 'emme-blocks' ) },
	{ value: '3', label: __( 'Heavy', 'emme-blocks' ) },
];

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId } ) {
	const { emmeId, emmeStyle, icona, dimensione, spessore, descrizione, allineamento } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const blockProps = useBlockProps( { className: classiContenitore( allineamento ) } );
	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const misura = valorePulito( dimensione );
	const stile = misura ? { '--emme-icona-dim': misura } : undefined;

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Icon', 'emme-blocks' ) } initialOpen={ true }>
					<SelettoreIcona
						valore={ icona }
						onChange={ ( scelta ) => setAttributes( { icona: scelta } ) }
					/>

					<ControlloMisura
						label={ __( 'Size', 'emme-blocks' ) }
						tipo="fontSize"
						value={ dimensione }
						onChange={ ( scelta ) => setAttributes( { dimensione: scelta } ) }
						help={ aiuto( __(
							'Left empty, the icon is twice the size of the surrounding text and grows with it.',
							'emme-blocks'
						) ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Stroke width', 'emme-blocks' ) }
						help={ aiuto( __(
							'The icons are drawn as outlines: thinning the stroke makes them lighter, and that is what makes them sit well next to elegant text.',
							'emme-blocks'
						) ) }
						value={ spessore }
						options={ SPESSORI }
						onChange={ ( scelta ) => setAttributes( { spessore: scelta } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Position in the row', 'emme-blocks' ) }
						value={ allineamento }
						options={ POSIZIONI }
						onChange={ ( scelta ) => setAttributes( { allineamento: scelta } ) }
					/>

					{ /*
					 * IL COLORE STA QUI, E NON NEL PANNELLO TIPOGRAFIA.
					 *
					 * Manuel, 12/11/2026: «non si sceglie il colore?». Si
					 * sceglieva, ma non c'era modo di farlo: l'icona e'
					 * disegnata con il tratto a `currentColor`, quindi
					 * prende il colore del testo, e il colore del testo sta
					 * nel pannello Tipografia - che questo blocco esclude,
					 * perche' un'icona non ha ne' corpo ne' interlinea ne'
					 * maiuscoletto. Il colore pero' si': e' l'unica cosa di
					 * quel pannello che le serve, ed e' giusto che stia qui,
					 * insieme alla dimensione e allo spessore del tratto.
					 */ }
					<ControlloColore
						label={ __( 'Colour', 'emme-blocks' ) }
						help={ __( 'Applies to every screen.', 'emme-blocks' ) }
						value={ leggi( emmeStyle, 'typography.color' ) }
						onChange={ ( colore ) =>
							setAttributes( {
								emmeStyle: scrivi( emmeStyle || {}, 'typography.color', null, colore ),
							} )
						}
					/>
				</PanelBody>

				<PanelBody title={ __( 'Screen readers', 'emme-blocks' ) } initialOpen={ false }>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'What this icon means', 'emme-blocks' ) }
						help={ aiuto( __(
							'Left empty, the icon is skipped: right when it sits next to text that already says the same thing. Fill it in only if the icon carries a meaning that would otherwise be lost.',
							'emme-blocks'
						) ) }
						value={ descrizione }
						onChange={ ( testo ) => setAttributes( { descrizione: testo } ) }
					/>
				</PanelBody>
			</InspectorControls>

			{ /* Disposizione, Testo e Posizione non servono a un'icona. Il
			     cerchio colorato dietro si fa con Sfondo + Spazio interno +
			     Bordo, che restano. */ }
			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'layout', 'tipografia', 'posizione', 'sfondo-animato', 'velo' ] }
			/>

			{ foglio && <style>{ foglio }</style> }

			<div { ...blockProps }>
				{ icona ? (
					<span className={ classiIcona( emmeId ) } style={ stile }>
						<Icona slug={ icona } classe="emme-icona" spessore={ spessore } />
					</span>
				) : (
					<span className="emme-icon-vuota">
						{ __( 'Choose an icon in the panel on the right', 'emme-blocks' ) }
					</span>
				) }
			</div>
		</>
	);
}
