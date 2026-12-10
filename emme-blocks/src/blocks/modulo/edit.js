/**
 * Il modulo di contatto dentro l'editor.
 *
 * Il modulo e' un contenitore e i campi sono blocchi: si aggiungono, si
 * tolgono e si spostano trascinandoli, come qualunque altra cosa. E' la
 * differenza con i moduli che si scrivono in una casella di testo con una
 * sintassi propria — li' si compone alla cieca e poi si va a vedere.
 *
 * Qui dentro il modulo **non si compila**: i campi si disegnano come sul
 * sito, ma spenti. Scrivere in una casella mentre si compone la pagina non
 * salverebbe niente da nessuna parte, e farebbe credere il contrario.
 */

import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
	Notice,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import ControlloColore from '../../controls/ControlloColore';
import ControlloMisura from '../../controls/ControlloMisura';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { classiModulo, GIORNI_MASSIMI } from './comune';

/**
 * Il modulo di partenza: i cinque campi che un modulo di contatto ha quasi
 * sempre, piu' il pulsante.
 *
 * Nasce gia' utile perche' la cosa piu' probabile e' che vada bene cosi': chi
 * ne vuole uno diverso toglie e aggiunge, chi ha fretta lo lascia com'e'.
 */
const MODELLO = [
	[
		'emme/campo',
		{
			tipo: 'testo',
			nome: 'nome',
			etichetta: __( 'Name and surname', 'emme-blocks' ),
			obbligatorio: true,
			autocompletamento: 'name',
		},
	],
	[
		'emme/campo',
		{
			tipo: 'email',
			nome: 'email',
			etichetta: __( 'Email address', 'emme-blocks' ),
			obbligatorio: true,
			autocompletamento: 'email',
		},
	],
	[
		'emme/campo',
		{
			tipo: 'telefono',
			nome: 'telefono',
			etichetta: __( 'Phone number', 'emme-blocks' ),
			descrizione: __( 'Optional.', 'emme-blocks' ),
			autocompletamento: 'tel',
		},
	],
	[
		'emme/campo',
		{
			tipo: 'paragrafo',
			nome: 'messaggio',
			etichetta: __( 'Your message', 'emme-blocks' ),
			obbligatorio: true,
		},
	],
	[
		'emme/campo',
		{
			tipo: 'consenso',
			nome: 'consenso',
			etichetta: __( 'I have read the privacy notice and I agree to being contacted.', 'emme-blocks' ),
			obbligatorio: true,
		},
	],
	[ 'emme/button', { testo: __( 'Send', 'emme-blocks' ) } ],
];

const AMMESSI = [ 'emme/campo', 'emme/container', 'emme/button', 'core/paragraph', 'core/heading', 'core/separator' ];

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId } ) {
	const {
		emmeId,
		emmeStyle,
		destinatario,
		oggetto,
		messaggioOk,
		ricevuta,
		salva,
		conservazione,
		bloccaInvio,
	} = attributes;

	// Il gruppo «fields» di emmeStyle: l'aspetto dei campi, deciso una volta
	// per tutto il modulo. Sta dentro emmeStyle e non fra gli attributi
	// perche' e' stile, e lo scrive il generatore come tutto il resto.
	const campi = emmeStyle?.fields || {};

	/**
	 * Cambia una proprieta' dell'aspetto dei campi.
	 *
	 * @param {string} quale  Nome della proprieta'.
	 * @param {string} valore Il nuovo valore; vuoto la toglie.
	 */
	const cambiaCampi = ( quale, valore ) => {
		const nuovo = { ...campi };

		if ( valore ) {
			nuovo[ quale ] = valore;
		} else {
			delete nuovo[ quale ];
		}

		setAttributes( { emmeStyle: { ...( emmeStyle || {} ), fields: nuovo } } );
	};

	useEmmeId( emmeId, clientId, setAttributes );

	// Lo sfondo animato: nell'editor si vede la sfumatura FERMA, con gli stessi
	// colori. Il movimento si guarda sul sito.
	const haSfondo = !! emmeStyle?.background?.animato?.tipo;
	const haVelo = !! emmeStyle?.background?.overlay;

	const blockProps = useBlockProps( {
		className: [
			classiModulo( emmeId ),
			haSfondo ? 'emme-has-sfondo' : '',
			haVelo ? 'emme-has-overlay' : '',
			'emme-modulo-editor',
		]
			.filter( Boolean )
			.join( ' ' ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const innerProps = useInnerBlocksProps(
		{ className: 'emme-modulo__modulo' },
		{
			template: MODELLO,
			allowedBlocks: AMMESSI,
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Where the messages go', 'emme-blocks' ) } initialOpen>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="email"
						label={ __( 'Send them to', 'emme-blocks' ) }
						help={ __(
							'Leave it empty and they go to the site administrator address. One address only.',
							'emme-blocks'
						) }
						value={ destinatario }
						onChange={ ( testo ) => setAttributes( { destinatario: testo } ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Subject of the email', 'emme-blocks' ) }
						help={ aiuto( __(
							'With several forms on the site, write a different subject for each: it is the only way to tell them apart in the inbox.',
							'emme-blocks'
						) ) }
						value={ oggetto }
						onChange={ ( testo ) => setAttributes( { oggetto: testo } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Keep the send button off until the consent is ticked', 'emme-blocks' ) }
						help={ aiuto( __(
							'Only where there is a required tick, and only where JavaScript runs: without it the button stays on, because a form that cannot be sent at all is worse. Pressing it anyway makes the browser say what is missing.',
							'emme-blocks'
						) ) }
						checked={ bloccaInvio }
						onChange={ ( acceso ) => setAttributes( { bloccaInvio: acceso } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Also keep them in the website', 'emme-blocks' ) }
						help={ aiuto( __(
							'Recommended. Email from a shared host ends up in the spam folder easily: a message that is also saved is never lost. You find them under Form messages.',
							'emme-blocks'
						) ) }
						checked={ salva }
						onChange={ ( acceso ) => setAttributes( { salva: acceso } ) }
					/>
				</PanelBody>

				<PanelBody title={ __( 'What is said after sending', 'emme-blocks' ) } initialOpen={ false }>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Message shown on the page', 'emme-blocks' ) }
						help={ __(
							'It takes the place of the form. Leave it empty for the standard wording.',
							'emme-blocks'
						) }
						value={ messaggioOk }
						onChange={ ( testo ) => setAttributes( { messaggioOk: testo } ) }
					/>

					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Receipt sent to whoever wrote', 'emme-blocks' ) }
						help={ aiuto( __(
							'Leave it empty to send nothing. The text goes out exactly as written here: nothing of what the visitor typed is put back into it, so the form cannot be used to send email with any content from your address.',
							'emme-blocks'
						) ) }
						value={ ricevuta }
						onChange={ ( testo ) => setAttributes( { ricevuta: testo } ) }
					/>
				</PanelBody>

				<PanelBody title={ __( 'How the fields look', 'emme-blocks' ) } initialOpen={ false }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Shape of a field', 'emme-blocks' ) }
						help={ aiuto( __(
							'A single line under the text is the shape of forms that do not want to look like forms. It is the one most sites with a quiet design use.',
							'emme-blocks'
						) ) }
						value={ campi.shape || '' }
						options={ [
							{ value: '', label: __( 'Box, by default', 'emme-blocks' ) },
							{ value: 'box', label: __( 'Box all around', 'emme-blocks' ) },
							{ value: 'line', label: __( 'A line under the text', 'emme-blocks' ) },
							{ value: 'none', label: __( 'Nothing', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => cambiaCampi( 'shape', scelta ) }
					/>

					<ControlloColore
						label={ __( 'Colour of the border', 'emme-blocks' ) }
						value={ campi.borderColor || '' }
						onChange={ ( colore ) => cambiaCampi( 'borderColor', colore ) }
					/>

					<ControlloColore
						label={ __( 'Colour of a field that is wrong', 'emme-blocks' ) }
						value={ campi.errorColor || '' }
						onChange={ ( colore ) => cambiaCampi( 'errorColor', colore ) }
					/>

					<ControlloColore
						label={ __( 'Background inside a field', 'emme-blocks' ) }
						value={ campi.background || '' }
						onChange={ ( colore ) => cambiaCampi( 'background', colore ) }
					/>

					<ControlloMisura
						label={ __( 'Rounded corners of a field', 'emme-blocks' ) }
						value={ campi.radius || '' }
						onChange={ ( misura ) => cambiaCampi( 'radius', misura ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Space inside a field', 'emme-blocks' ) }
						help={ aiuto( __(
							'One measure for all four sides, or two for up-and-down and left-and-right: 0.7em 0.9em. Zero is what a line-shaped field wants.',
							'emme-blocks'
						) ) }
						value={ campi.padding || '' }
						onChange={ ( testo ) => cambiaCampi( 'padding', testo ) }
					/>

					<ControlloMisura
						label={ __( 'Space between the label and the field', 'emme-blocks' ) }
						value={ campi.labelGap || '' }
						onChange={ ( misura ) => cambiaCampi( 'labelGap', misura ) }
					/>

					<ControlloMisura
						label={ __( 'Space between one field and the next', 'emme-blocks' ) }
						value={ campi.gap || '' }
						onChange={ ( misura ) => cambiaCampi( 'gap', misura ) }
					/>

					<ControlloMisura
						tipo="fontSize"
						label={ __( 'Size of the text inside a field', 'emme-blocks' ) }
						value={ campi.fontSize || '' }
						onChange={ ( misura ) => cambiaCampi( 'fontSize', misura ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Weight of the text inside a field', 'emme-blocks' ) }
						value={ campi.fontWeight || '' }
						options={ [
							{ value: '', label: __( 'Like the text around it', 'emme-blocks' ) },
							{ value: '400', label: __( 'Normal', 'emme-blocks' ) },
							{ value: '500', label: __( 'Medium', 'emme-blocks' ) },
							{ value: '600', label: __( 'Semi-bold', 'emme-blocks' ) },
							{ value: '700', label: __( 'Bold', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => cambiaCampi( 'fontWeight', scelta ) }
					/>

					<ControlloMisura
						label={ __( 'Least height of a one-line field', 'emme-blocks' ) }
						value={ campi.height || '' }
						onChange={ ( misura ) => cambiaCampi( 'height', misura ) }
					/>

					<ControlloMisura
						tipo="fontSize"
						label={ __( 'Size of the label', 'emme-blocks' ) }
						value={ campi.labelSize || '' }
						onChange={ ( misura ) => cambiaCampi( 'labelSize', misura ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Weight of the label', 'emme-blocks' ) }
						value={ campi.labelWeight || '' }
						options={ [
							{ value: '', label: __( 'Semi-bold, by default', 'emme-blocks' ) },
							{ value: '400', label: __( 'Normal', 'emme-blocks' ) },
							{ value: '500', label: __( 'Medium', 'emme-blocks' ) },
							{ value: '600', label: __( 'Semi-bold', 'emme-blocks' ) },
							{ value: '700', label: __( 'Bold', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => cambiaCampi( 'labelWeight', scelta ) }
					/>
				</PanelBody>

				<PanelBody title={ __( 'Personal data', 'emme-blocks' ) } initialOpen={ false }>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="number"
						min={ 0 }
						max={ GIORNI_MASSIMI }
						label={ __( 'Delete the messages after (days)', 'emme-blocks' ) }
						help={ aiuto( __(
							'Zero means keep them forever. The number is written on each message as it arrives, so changing it here does not rewrite the past.',
							'emme-blocks'
						) ) }
						value={ String( conservazione ) }
						onChange={ ( quanti ) => setAttributes( { conservazione: Math.max( 0, Math.min( GIORNI_MASSIMI, parseInt( quanti, 10 ) || 0 ) ) } ) }
					/>

					<Notice status="warning" isDismissible={ false }>
						{ __(
							'Do not ask for health data, or anything else particularly private, in a form. A contact form is the wrong place: say to get in touch, and talk about it afterwards.',
							'emme-blocks'
						) }
					</Notice>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'hover' ] }
			/>

			{ foglio && <style>{ foglio }</style> }
			<div { ...blockProps }>
				{ haSfondo && <canvas className="emme-sfondo-animato" aria-hidden="true" /> }
				<div { ...innerProps } />
			</div>
		</>
	);
}
