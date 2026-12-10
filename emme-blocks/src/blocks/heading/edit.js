/**
 * Il titolo quattroemme dentro l'editor.
 *
 * Si scrive dentro, come in un titolo del nucleo. Quello che cambia sono i
 * due comandi in cima al pannello, e il fatto che siano **due**:
 *
 * - **L'aspetto** e' la forma: quanto e' grande, che peso ha, com'e'
 *   spaziato. Le sei forme le dichiara il tema, quindi sono uguali su tutto
 *   il sito e si cambiano in un punto solo.
 * - **Il livello** e' la struttura: `h1`-`h6` dicono a chi legge con un
 *   lettore di schermo, e a un motore di ricerca, come e' fatta la pagina.
 *
 * Nei costruttori che li mescolano - dove si sceglie «H3» e si ottengono
 * insieme una dimensione e un livello - la struttura di un documento finisce
 * decisa guardando quanto e' grande il testo. Qui no: si puo' mettere un
 * titolo di sezione dentro a un `h2` perche' li' va un `h2`, e farlo grande
 * perche' li' va grande.
 */

import { useBlockProps, InspectorControls, RichText, BlockControls, AlignmentToolbar } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import {
	opzioniAspetto,
	opzioniLivello,
	opzioniPeso,
	notaAspetto,
} from '../../lib/titoli';
import { classiTitolo } from './comune';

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
		testo,
		aspetto,
		livello,
		peso,
		corsivo,
		sottolineato,
		allineamento,
	} = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	// Lo sfondo animato: nell'editor si vede la sfumatura FERMA, con gli stessi
	// colori. Il movimento si guarda sul sito.
	const haSfondo = !! emmeStyle?.background?.animato?.tipo;
	const haVelo = !! emmeStyle?.background?.overlay;

	const blockProps = useBlockProps( {
		className: [
			classiTitolo( emmeId, aspetto, allineamento, corsivo, sottolineato ),
			haSfondo ? 'emme-has-sfondo' : '',
			haVelo ? 'emme-has-overlay' : '',
		]
			.filter( Boolean )
			.join( ' ' ),

		// Il peso scelto viaggia come variabile nello stile in riga, che batte
		// la classe dell'aspetto. Stessa cosa che fa render.php.
		style: peso ? { '--emme-titolo-peso': peso } : undefined,
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	// Il livello e' il nome del tag: «p» e' un livello come gli altri, e vuol
	// dire «questo non e' un titolo».
	const Tag = livello;

	return (
		<>
			<BlockControls>
				<AlignmentToolbar
					value={ allineamento }
					onChange={ ( scelta ) => setAttributes( { allineamento: scelta || '' } ) }
				/>
			</BlockControls>

			<InspectorControls>
				<PanelBody title={ __( 'The heading', 'emme-blocks' ) } initialOpen>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Look', 'emme-blocks' ) }
						help={ aiuto( notaAspetto( aspetto ) ) }
						value={ aspetto }
						options={ opzioniAspetto() }
						onChange={ ( scelta ) => setAttributes( { aspetto: scelta } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Level in the page', 'emme-blocks' ) }
						help={ aiuto( __(
							'This is the structure of the document, not the size: it tells whoever reads with a screen reader, and a search engine, how the page is organised. One H1 per page, and no jumping a level. Choose «none» for a line that only looks like a heading.',
							'emme-blocks'
						) ) }
						value={ livello }
						options={ opzioniLivello() }
						onChange={ ( scelta ) => setAttributes( { livello: scelta } ) }
					/>

					{ 'h1' === livello && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'H1 is the title of the page, and there should be only one. On most pages the theme already writes it.',
								'emme-blocks'
							) }
						</Notice>
					) }

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Weight of the text', 'emme-blocks' ) }
						help={ aiuto( __(
							'Each look comes with its own weight. Choose one here only to go against it: a title that has to be lighter, a subsection that has to be heavier.',
							'emme-blocks'
						) ) }
						value={ peso }
						options={ opzioniPeso() }
						onChange={ ( scelta ) => setAttributes( { peso: scelta } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Italic', 'emme-blocks' ) }
						checked={ corsivo }
						onChange={ ( acceso ) => setAttributes( { corsivo: acceso } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Underlined', 'emme-blocks' ) }
						help={ aiuto( __(
							'A line under the text, drawn as a border and not as an underline: a real underline cuts through the g and the p, and on a large heading that shows.',
							'emme-blocks'
						) ) }
						checked={ sottolineato }
						onChange={ ( acceso ) => setAttributes( { sottolineato: acceso } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'layout' ] }
			/>

			{ foglio && <style>{ foglio }</style> }

			<Tag { ...blockProps }>
				{ haSfondo && <canvas className="emme-sfondo-animato" aria-hidden="true" /> }

				<RichText
					className="emme-titolo__testo"
					tagName="span"
					value={ testo }
					onChange={ ( scritto ) => setAttributes( { testo: scritto } ) }
					placeholder={ __( 'Write the heading…', 'emme-blocks' ) }
					allowedFormats={ [
						'core/bold',
						'core/italic',
						'core/link',
						'core/strikethrough',
						'core/subscript',
						'core/superscript',
						'core/text-color',
					] }
				/>
			</Tag>
		</>
	);
}
