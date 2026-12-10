/**
 * Pannello "Al passaggio del mouse".
 *
 * Le proprieta' sono quelle misurate sui siti esistenti di Manuel: su 691
 * regole di hover contate fra Girasole ed Esperienze al Cubo, quelle che
 * cambiano davvero sono il colore di sfondo (68 volte), l'ombra (61), il
 * colore del testo (30) e la trasparenza (6). Il sollevamento e
 * l'ingrandimento sono l'equivalente pulito dello zoom dell'immagine che li'
 * veniva fatto allargando lo sfondo.
 *
 * Sul telefono il passaggio del mouse non esiste: queste impostazioni
 * semplicemente non si attivano, e non c'e' niente da fare al riguardo.
 */

import { PanelBody, RangeControl, SelectControl, TextControl, ToggleControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import ControlloColore from './ControlloColore';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';
import ControlloOmbraScelta from './ControlloOmbraScelta';

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @return {Element} Il pannello.
 */
export default function PannelloHover( { style, onChange } ) {
	const imposta = ( percorso, valore ) => onChange( scrivi( style, percorso, null, valore ) );


	const hover = leggi( style, 'hover' ) || {};

	/*
	 * «Qualcosa impostato» vuol dire un effetto VISIBILE.
	 *
	 * `trigger` e `group` non cambiano come si vede il blocco: il primo dice
	 * chi deve stare sotto il mouse, il secondo serve ai figli. Contandoli
	 * qui si accenderebbero la durata e la curva di una transizione che non
	 * ha niente da far transitare.
	 */
	const qualcosaImpostato = Object.keys( hover ).some(
		( chiave ) => ! [ 'trigger', 'group' ].includes( chiave )
	);
	const qualcosaScritto = Object.keys( hover ).length > 0;

	return (
		<PanelBody title={ segna( __( 'On mouse over', 'emme-blocks' ), qualcosaScritto ) } initialOpen={ false }>
			{ /*
			 * CHI STA SOTTO IL MOUSE NON E' SEMPRE CHI CAMBIA, e per questo
			 * la scelta sta in cima: comanda tutto quello che viene dopo.
			 *
			 * Misurato su orange1.eu: quattro dei sei effetti del sito sono
			 * «il mouse e' sul genitore, cambia il figlio» - la piastrella
			 * sotto il mouse ingrandisce la sua fotografia, scurisce il suo
			 * velo, riempie d'arancio il suo cerchio.
			 */ }
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'It happens when the pointer is over', 'emme-blocks' ) }
				help={ aiuto( __(
					'The last one is how you dim every card but the one being pointed at: the change applies to the whole group and stops on the block under the pointer.',
					'emme-blocks'
				) ) }
				value={ hover.trigger || '' }
				options={ [
					{ value: '', label: __( 'This block', 'emme-blocks' ) },
					{ value: 'gruppo', label: __( 'The group that holds it', 'emme-blocks' ) },
					{ value: 'altri', label: __( 'The group, but not this block', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) => imposta( 'hover.trigger', scelta ) }
			/>

			{ '' !== ( hover.trigger || '' ) && (
				<Notice status="info" isDismissible={ false }>
					{ __(
						'For this to work, a block holding this one must be turned into a group, with the switch at the bottom of its own mouse over panel.',
						'emme-blocks'
					) }
				</Notice>
			) }

			<ControlloColore
				label={ __( 'Background colour', 'emme-blocks' ) }
				value={ hover.background }
				onChange={ ( colore ) => imposta( 'hover.background', colore ) }
			/>

			<ControlloColore
				label={ __( 'Text colour', 'emme-blocks' ) }
				value={ hover.color }
				onChange={ ( colore ) => imposta( 'hover.color', colore ) }
			/>

			<ControlloColore
				label={ __( 'Border colour', 'emme-blocks' ) }
				value={ hover.borderColor }
				onChange={ ( colore ) => imposta( 'hover.borderColor', colore ) }
			/>

			<ControlloOmbraScelta
				label={ __( 'Shadow', 'emme-blocks' ) }
				vuoto={ __( 'Unchanged', 'emme-blocks' ) }
				spiegazione={ [
					__(
						'The shadow the block takes while the pointer is over it. Together with a small lift it is what makes a card feel like it comes off the page.',
						'emme-blocks'
					),
					__(
						'A shadow just for this block lives here and nowhere else; the ones from the theme follow the style variation of the site.',
						'emme-blocks'
					),
				] }
				value={ hover.shadow || '' }
				onChange={ ( ombra ) => imposta( 'hover.shadow', ombra ) }
			/>

			<TextControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Lifts by', 'emme-blocks' ) }
				help={ __( 'For example 4px. It is the effect of the card lifting off the page.', 'emme-blocks' ) }
				value={ hover.lift || '' }
				onChange={ ( misura ) => imposta( 'hover.lift', misura ) }
			/>

			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Grows by', 'emme-blocks' ) }
				help={ __( 'Very little works better than a lot: 1.03 is barely noticed, and that is right.', 'emme-blocks' ) }
				value={ hover.scale === undefined ? 1 : hover.scale }
				min={ 0.9 }
				max={ 1.2 }
				step={ 0.01 }
				onChange={ ( quanto ) => imposta( 'hover.scale', quanto === 1 ? '' : quanto ) }
			/>

			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Turns by', 'emme-blocks' ) }
				help={ aiuto( __(
					'Degrees of rotation. Two or three are barely noticed, which is what you want; past five it becomes an effect, not a detail.',
					'emme-blocks'
				) ) }
				value={ hover.rotate === undefined ? 0 : hover.rotate }
				min={ -15 }
				max={ 15 }
				step={ 0.5 }
				onChange={ ( quanto ) => imposta( 'hover.rotate', quanto === 0 ? '' : quanto ) }
			/>

			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Tilts in space by', 'emme-blocks' ) }
				help={ aiuto( __(
					'Degrees of tilt in depth: the card lifts towards you like a card raised off the table. It brings perspective with it.',
					'emme-blocks'
				) ) }
				value={ hover.tilt === undefined ? 0 : hover.tilt }
				min={ -20 }
				max={ 20 }
				step={ 1 }
				onChange={ ( quanto ) => imposta( 'hover.tilt', quanto === 0 ? '' : quanto ) }
			/>

			<RangeControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Transparency', 'emme-blocks' ) }
				value={ hover.opacity === undefined ? 1 : hover.opacity }
				min={ 0 }
				max={ 1 }
				step={ 0.05 }
				onChange={ ( quanto ) => imposta( 'hover.opacity', quanto === 1 ? '' : quanto ) }
			/>

			{ qualcosaImpostato && (
				<>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Duration of the transition (milliseconds)', 'emme-blocks' ) }
						value={ hover.duration === undefined ? 300 : hover.duration }
						min={ 0 }
						max={ 1000 }
						step={ 50 }
						onChange={ ( quanto ) => imposta( 'hover.duration', quanto === 300 ? '' : quanto ) }
					/>

					{ /*
					 * LA CURVA DEL TEMPO, che fino al 12/11/2026 era
					 * inchiodata a «morbida».
					 *
					 * Le quattro voci sono **le stesse** della comparsa, con
					 * le stesse parole: due vocabolari per la stessa cosa si
					 * imparano due volte e si confondono una volta sola.
					 */ }
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How the change is spread over the time', 'emme-blocks' ) }
						help={ aiuto( __(
							'The first one is quick at the start and slows down at the end, which reads as faster. An even curve reads calmer at the same duration.',
							'emme-blocks'
						) ) }
						value={ hover.easing || '' }
						options={ [
							{ value: '', label: __( 'Quick, then slowing down', 'emme-blocks' ) },
							{ value: 'cubic-bezier(0.42, 0, 0.58, 1)', label: __( 'Even, slow at both ends', 'emme-blocks' ) },
							{ value: 'linear', label: __( 'Always the same speed', 'emme-blocks' ) },
							{ value: 'cubic-bezier(0.34, 1.3, 0.64, 1)', label: __( 'Overshoots and settles back', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => imposta( 'hover.easing', scelta ) }
					/>

					<Notice status="info" isDismissible={ false }>
						{ __(
							'It is not visible in the editor: try it on the site. On a phone nothing happens, because there is no mouse.',
							'emme-blocks'
						) }
					</Notice>
				</>
			) }

			{ /*
			 * L'ALTRA META' DEL GRUPPO, e sta in fondo perche' non cambia
			 * niente di come si vede QUESTO blocco: serve ai blocchi dentro.
			 *
			 * Due impostazioni per un effetto solo sembra scomodo, e lo e'
			 * un po'. L'alternativa sarebbe indovinare, e indovinare vuol
			 * dire che il mouse su una fascia qualsiasi farebbe scattare
			 * tutto quello che contiene: un antenato lo e' anche il corpo
			 * della pagina. Chi fa da gruppo si dichiara.
			 */ }
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __( 'Act as a group for the blocks inside', 'emme-blocks' ) }
				help={ aiuto( __(
					'The blocks inside can then react to the pointer being anywhere over this one, by choosing the group in their own mouse over panel. On its own this changes nothing about how this block looks.',
					'emme-blocks'
				) ) }
				checked={ !! hover.group }
				onChange={ ( acceso ) => imposta( 'hover.group', acceso ? true : '' ) }
			/>
		</PanelBody>
	);
}
