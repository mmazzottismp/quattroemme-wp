/**
 * Pannello Animazione: come il contenitore compare quando entra nello schermo.
 *
 * Cinque famiglie: dissolvenza, scorrimento, zoom, rotazione e tridimensionali.
 * La differenza fra "dissolvenza verso l'alto" e "scorrimento dall'alto" e' che
 * la prima parte trasparente, la seconda no.
 *
 * Le rotazioni e le tridimensionali sono arrivate l'08/11/2026: all'inizio
 * erano escluse perche' a Manuel non piacevano, poi ha chiesto di poterle
 * vedere prima di giudicarle. Il menu le mostra per ultime e ognuna porta la
 * sua spiegazione, perche' il nome da solo non dice che effetto fa.
 *
 * Nell'editor l'animazione NON parte: un blocco che si nasconde mentre lo stai
 * componendo sarebbe solo un fastidio. Si vede sul sito.
 */

import { PanelBody, SelectControl, RangeControl, ToggleControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import ControlloMisura from './ControlloMisura';
import SelettoreRaggruppato from './SelettoreRaggruppato';
import { opzioniAnimazione, notaAnimazione } from '../lib/animazioni';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

const DURATA_PREDEFINITA = 800;

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @return {Element} Il pannello.
 */
export default function PannelloAnimazione( { style, onChange } ) {
	const imposta = ( percorso, valore ) => onChange( scrivi( style, percorso, null, valore ) );
	const tipo = leggi( style, 'animation.type' ) || '';
	const attiva = tipo !== '' && tipo !== 'none';

	return (
		<PanelBody title={ segna( __( 'Animation', 'emme-blocks' ), attiva ) } initialOpen={ false }>
			<SelettoreRaggruppato
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'How it appears', 'emme-blocks' ) }
				value={ tipo }
				options={ opzioniAnimazione() }
				onChange={ ( scelta ) => {
					// Togliendo l'animazione si tolgono anche le sue impostazioni:
					// restare con un ritardo senza animazione non ha senso.
					imposta( scelta === '' ? 'animation' : 'animation.type', scelta );
				} }
			/>

			{ !! notaAnimazione( tipo ) && (
				<p className="emme-nota-animazione">{ notaAnimazione( tipo ) }</p>
			) }


			{ attiva && (
				<>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Duration (milliseconds)', 'emme-blocks' ) }
						value={ leggi( style, 'animation.duration' ) || DURATA_PREDEFINITA }
						min={ 100 }
						max={ 2000 }
						step={ 50 }
						onChange={ ( quanto ) => imposta( 'animation.duration', quanto ) }
					/>

					<ControlloMisura
						label={ __( 'How far it comes from', 'emme-blocks' ) }
						value={ leggi( style, 'animation.distance' ) || '' }
						onChange={ ( misura ) => imposta( 'animation.distance', misura ) }
						help={ aiuto( __(
							'Empty means 2rem. A percentage is counted on the block’s own height, so 15% brings a tall card from further away than a short one, in proportion.',
							'emme-blocks'
						) ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How the movement is spread over the time', 'emme-blocks' ) }
						help={ aiuto( __(
							'The first one is quick at the start and slows down at the end, which reads as faster. An even curve reads calmer at the same duration.',
							'emme-blocks'
						) ) }
						value={ leggi( style, 'animation.easing' ) || '' }
						options={ [
							{ value: '', label: __( 'Quick, then slowing down', 'emme-blocks' ) },
							{ value: 'cubic-bezier(0.42, 0, 0.58, 1)', label: __( 'Even, slow at both ends', 'emme-blocks' ) },
							{ value: 'linear', label: __( 'Always the same speed', 'emme-blocks' ) },
							{ value: 'cubic-bezier(0.34, 1.3, 0.64, 1)', label: __( 'Overshoots and settles back', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => imposta( 'animation.easing', scelta ) }
					/>

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Delay (milliseconds)', 'emme-blocks' ) }
						help={ aiuto( __(
							'On several blocks side by side, growing delays make them appear one after another.',
							'emme-blocks'
						) ) }
						value={ leggi( style, 'animation.delay' ) || 0 }
						min={ 0 }
						max={ 2000 }
						step={ 50 }
						onChange={ ( quanto ) => imposta( 'animation.delay', quanto === 0 ? '' : quanto ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Once only', 'emme-blocks' ) }
						help={ __(
							'Switched off, the animation repeats every time the block comes back on screen.',
							'emme-blocks'
						) }
						checked={ leggi( style, 'animation.once' ) !== false }
						onChange={ ( acceso ) => imposta( 'animation.once', acceso ? '' : false ) }
					/>

					<Notice status="info" isDismissible={ false }>
						{ __(
							'It is not visible in the editor: try it on the site. People who asked their computer to reduce animations will see none of it.',
							'emme-blocks'
						) }
					</Notice>
				</>
			) }
		</PanelBody>
	);
}
