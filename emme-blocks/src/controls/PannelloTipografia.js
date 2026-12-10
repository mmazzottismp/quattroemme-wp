/**
 * Pannello Tipografia.
 *
 * Quello che si imposta qui vale per tutto il testo dentro il contenitore, a
 * meno che un blocco interno non dica diversamente: e' il modo normale in cui
 * funziona il CSS, e permette di dare un'impronta a una sezione intera senza
 * toccare blocco per blocco.
 *
 * Il colore non e' responsive, per scelta: vedi la nota nello schema.
 */

import { useSettings } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import ControlloMisura from './ControlloMisura';
import ControlloColore from './ControlloColore';
import ControlloOmbra from './ControlloOmbra';
import { leggi, scrivi } from '../lib/valori';
import { normalizzaPreset } from '../lib/preset';
import { segna } from '../lib/titolo';

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @param {string}   props.schermo  Schermo su cui si sta lavorando.
 * @return {Element} Il pannello.
 */
export default function PannelloTipografia( { style, onChange, schermo } ) {
	const [ setCaratteri ] = useSettings( 'typography.fontFamilies' );
	const caratteri = normalizzaPreset( setCaratteri );

	const imposta = ( percorso, valore ) => onChange( scrivi( style, percorso, schermo, valore ) );
	const valore = ( percorso ) => leggi( style, percorso, schermo );

	return (
		<PanelBody title={ segna( __( 'Text', 'emme-blocks' ), !! style.typography ) } initialOpen={ false }>
			<ControlloMisura
				tipo="fontSize"
				label={ __( 'Size', 'emme-blocks' ) }
				value={ valore( 'typography.fontSize' ) }
				onChange={ ( misura ) => imposta( 'typography.fontSize', misura ) }
			/>

			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Weight', 'emme-blocks' ) }
				value={ valore( 'typography.fontWeight' ) || '' }
				options={ [
					{ value: '', label: __( 'Not set', 'emme-blocks' ) },
					{ value: '300', label: __( 'Light', 'emme-blocks' ) },
					{ value: '400', label: __( 'Normal', 'emme-blocks' ) },
					{ value: '500', label: __( 'Medium', 'emme-blocks' ) },
					{ value: '600', label: __( 'Medium bold', 'emme-blocks' ) },
					{ value: '700', label: __( 'Bold', 'emme-blocks' ) },
					{ value: '800', label: __( 'Extra bold', 'emme-blocks' ) },
					{ value: '900', label: __( 'Black', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) => imposta( 'typography.fontWeight', scelta ) }
			/>

			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Line height', 'emme-blocks' ) }
				help={ __( 'A number with no unit: 1.2 tight, 1.6 comfortable.', 'emme-blocks' ) }
				value={ valore( 'typography.lineHeight' ) || '' }
				onChange={ ( misura ) => imposta( 'typography.lineHeight', misura ) }
			/>

			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Alignment', 'emme-blocks' ) }
				value={ valore( 'typography.textAlign' ) || '' }
				options={ [
					{ value: '', label: __( 'Not set', 'emme-blocks' ) },
					{ value: 'left', label: __( 'Left', 'emme-blocks' ) },
					{ value: 'center', label: __( 'Centre', 'emme-blocks' ) },
					{ value: 'right', label: __( 'Right', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) => imposta( 'typography.textAlign', scelta ) }
			/>

			{ /* Il carattere non cambia da uno schermo all altro: si sceglie
			     fra i set dichiarati nel tema, cosi cambiando variante di
			     stile cambia anche qui. */ }
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Font', 'emme-blocks' ) }
				help={ aiuto( __(
					'Taken from the sets of the theme: change the style of the site and this changes too.',
					'emme-blocks'
				) ) }
				value={ leggi( style, 'typography.fontFamily' ) || '' }
				options={ [
					{ value: '', label: __( 'The one from the theme', 'emme-blocks' ) },
					...caratteri.map( ( { slug, name } ) => ( {
						value: `var:preset|font-family|${ slug }`,
						label: name,
					} ) ),
				] }
				onChange={ ( scelta ) =>
					onChange( scrivi( style, 'typography.fontFamily', null, scelta ) )
				}
			/>

			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Letter case', 'emme-blocks' ) }
				value={ leggi( style, 'typography.textTransform' ) || '' }
				options={ [
					{ value: '', label: __( 'As written', 'emme-blocks' ) },
					{ value: 'uppercase', label: __( 'UPPERCASE', 'emme-blocks' ) },
					{ value: 'lowercase', label: __( 'lowercase', 'emme-blocks' ) },
					{ value: 'capitalize', label: __( 'Capitalise Each Word', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) =>
					onChange( scrivi( style, 'typography.textTransform', null, scelta ) )
				}
			/>

			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Letter spacing', 'emme-blocks' ) }
				help={ aiuto( __(
					'For example 0.08em. Capitals without a little space are hard to read; on large headings a negative value like -0.02em tightens them up.',
					'emme-blocks'
				) ) }
				value={ leggi( style, 'typography.letterSpacing' ) || '' }
				onChange={ ( misura ) =>
					onChange( scrivi( style, 'typography.letterSpacing', null, misura ) )
				}
			/>

			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Underline', 'emme-blocks' ) }
				help={ __(
					'Mostly used to remove the underline from the links inside the block.',
					'emme-blocks'
				) }
				value={ leggi( style, 'typography.textDecoration' ) || '' }
				options={ [
					{ value: '', label: __( 'Not set', 'emme-blocks' ) },
					{ value: 'none', label: __( 'None', 'emme-blocks' ) },
					{ value: 'underline', label: __( 'Underlined', 'emme-blocks' ) },
					{ value: 'line-through', label: __( 'Strikethrough', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) =>
					onChange( scrivi( style, 'typography.textDecoration', null, scelta ) )
				}
			/>

			<ControlloColore
				label={ __( 'Text colour', 'emme-blocks' ) }
				help={ __( 'Applies to every screen.', 'emme-blocks' ) }
				value={ leggi( style, 'typography.color' ) }
				onChange={ ( colore ) => onChange( scrivi( style, 'typography.color', null, colore ) ) }
			/>

			<ControlloOmbra
				label={ __( 'Glow behind the text', 'emme-blocks' ) }
				spiegazione={ [
					__(
						'For text sitting on a photograph: a glow the colour of the page lifts it off the background without covering it.',
						'emme-blocks'
					),
					__(
						'It applies to every screen, and the text of the blocks inside inherits it.',
						'emme-blocks'
					),
				] }
				value={ leggi( style, 'typography.textShadow' ) || '' }
				onChange={ ( ombra ) => onChange( scrivi( style, 'typography.textShadow', null, ombra ) ) }
			/>
		</PanelBody>
	);
}
