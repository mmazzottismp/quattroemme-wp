/**
 * Pannello Layout: come il contenitore dispone quello che ha dentro.
 *
 * Tre modi:
 * - impilato: uno sotto l'altro, come fa WordPress di suo;
 * - in fila: gli elementi affiancati, con allineamenti e ritorno a capo;
 * - a griglia: dodici colonne, dove ogni figlio dichiara quante ne occupa.
 *
 * I dodicesimi sono il modello che Manuel usa gia' nei suoi siti: tre colonne
 * uguali sono tre figli da quattro, un 8+4 e un figlio da otto e uno da quattro.
 */

import { PanelBody, SelectControl, ToggleControl, RangeControl } from '@wordpress/components';
import { __, _x } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import ControlloLarghezzaContenuto from './ControlloLarghezzaContenuto';
import ControlloMisura from './ControlloMisura';
import ControlloOrdineContenuto from './ControlloOrdineContenuto';
import SelettorePosizione from './SelettorePosizione';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

/**
 * @param {Object}   props           Proprieta.
 * @param {Object}   props.style     Contenuto di emmeStyle.
 * @param {Function} props.onChange  Chiamata con il nuovo emmeStyle.
 * @param {string}   props.schermo   Schermo su cui si sta lavorando.
 * @return {Element} Il pannello.
 */
export default function PannelloLayout( { style, onChange, schermo } ) {
	const imposta = ( percorso, valore ) => onChange( scrivi( style, percorso, schermo, valore ) );
	const valore = ( percorso ) => leggi( style, percorso, schermo );

	const display = valore( 'layout.display' ) || '';

	return (
		<PanelBody title={ segna( __( 'Layout', 'emme-blocks' ), !! style.layout ) } initialOpen={ true }>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Arrangement', 'emme-blocks' ) }
				value={ display }
				options={ [
					{ value: '', label: _x( 'Not set', 'layout', 'emme-blocks' ) },
					{ value: 'block', label: __( 'Stacked', 'emme-blocks' ) },
					{ value: 'flex', label: __( 'In a row', 'emme-blocks' ) },
					{ value: 'grid', label: __( 'Grid (12 columns)', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) => imposta( 'layout.display', scelta ) }
			/>

			{ display === 'flex' && (
				<>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Direction', 'emme-blocks' ) }
						value={ valore( 'layout.direction' ) || '' }
						options={ [
							{ value: '', label: __( 'Not set', 'emme-blocks' ) },
							{ value: 'row', label: __( 'Horizontal', 'emme-blocks' ) },
							{ value: 'column', label: __( 'Vertical', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => imposta( 'layout.direction', scelta ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Wraps when it does not fit', 'emme-blocks' ) }
						checked={ valore( 'layout.wrap' ) === true }
						onChange={ ( acceso ) => imposta( 'layout.wrap', acceso ? true : '' ) }
					/>
				</>
			) }

			{ ( display === 'flex' || display === 'grid' ) && (
				<SelettorePosizione
					style={ style }
					onChange={ onChange }
					schermo={ schermo }
					direzione={ valore( 'layout.direction' ) || 'row' }
				/>
			) }

			<ControlloMisura
				label={ __( 'Space between the items', 'emme-blocks' ) }
				value={ valore( 'layout.gap' ) }
				onChange={ ( misura ) => imposta( 'layout.gap', misura ) }
			/>

			{ /*
			 * Il contenitore resta largo, si ferma quello che ha dentro.
			 * E' quello che permette a una fascia di fare da sola il lavoro
			 * che prima voleva un contenitore dentro a un contenitore.
			 */ }
			<ControlloLarghezzaContenuto
				larghezza={ valore( 'layout.larghezzaContenuto' ) }
				posizione={ valore( 'layout.posizioneContenuto' ) }
				onLarghezza={ ( misura ) => imposta( 'layout.larghezzaContenuto', misura ) }
				onPosizione={ ( dove ) => imposta( 'layout.posizioneContenuto', dove ) }
			/>

			{ /*
			 * L'ordine lo dichiara il CONTENITORE, non i pezzi: un pezzo non
			 * puo' sapere di essere il terzo. Il comando si mostra da solo
			 * quando dentro c'e' piu' di una cosa da mettere in ordine.
			 */ }
			<ControlloOrdineContenuto
				scelta={ valore( 'layout.ordineContenuto' ) }
				onChange={ ( scelta ) => imposta( 'layout.ordineContenuto', scelta ) }
			/>

			{ display === 'grid' && (
				<RangeControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'How many columns', 'emme-blocks' ) }
					help={ aiuto( __(
						'How many equal columns this grid is divided into. With this set, the items go that many per row on their own, and none of them has to declare how much room it takes. It is the only way to lay out a list of posts, where the slots are written by the block and cannot be touched one by one.',
						'emme-blocks'
					) ) }
					value={ valore( 'layout.colonne' ) || undefined }
					min={ 1 }
					max={ 12 }
					step={ 1 }
					allowReset
					onChange={ ( quante ) => imposta( 'layout.colonne', quante === undefined ? '' : quante ) }
				/>
			) }

			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Columns taken (out of 12)', 'emme-blocks' ) }
				help={ aiuto( __(
					'It only applies if this container sits inside another one set to grid. 12 means the full width, 6 half, 4 a third.',
					'emme-blocks'
				) ) }
				value={ valore( 'layout.span' ) || undefined }
				min={ 1 }
				max={ 12 }
				step={ 1 }
				allowReset
				onChange={ ( quante ) => imposta( 'layout.span', quante === undefined ? '' : quante ) }
			/>

			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'How this block lines up inside its container', 'emme-blocks' ) }
				help={ aiuto( __(
					'It only applies if this block sits inside a container set to a row or a grid. Use it when one item has to sit at the bottom or at the top while the others stay where they are.',
					'emme-blocks'
				) ) }
				value={ valore( 'layout.alignSelf' ) || '' }
				options={ [
					{ value: '', label: _x( 'Like the others', 'alignment', 'emme-blocks' ) },
					{ value: 'start', label: __( 'At the start', 'emme-blocks' ) },
					{ value: 'center', label: __( 'In the middle', 'emme-blocks' ) },
					{ value: 'end', label: __( 'At the end', 'emme-blocks' ) },
					{ value: 'stretch', label: __( 'Stretched', 'emme-blocks' ) },
					{ value: 'baseline', label: __( 'On the text baseline', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) => imposta( 'layout.alignSelf', scelta ) }
			/>

		</PanelBody>
	);
}
