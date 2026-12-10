/**
 * Il contenitore dentro l'editor.
 *
 * L'anteprima e' la stessa cosa del sito, punti di rottura compresi: il blocco
 * si porta dietro il proprio foglio di stile, calcolato dallo stesso codice e
 * dalla stessa tabella che usa il PHP. Cambiando l'anteprima dell'editor a
 * tablet o telefono, la tela si restringe e le regole scattano da sole, come
 * farebbero in un browser vero.
 *
 * Il foglio sta FUORI dal contenitore, non dentro: dentro un contenitore a
 * griglia occuperebbe una cella.
 *
 * Le animazioni di comparsa restano spente nell'editor di proposito: un blocco
 * che si nasconde mentre lo stai componendo e' solo un fastidio.
 */

import { useBlockProps, useInnerBlocksProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, Notice, SelectControl, TextControl, ToggleControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { __, sprintf } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { primoInterattivo } from '../../lib/interattivi';
import { useEmmeId } from '../../lib/useEmmeId';
import { classeBlocco } from '../../lib/classe.js';

const TAG_AMMESSI = [
	{ value: 'div', label: 'div' },
	{ value: 'section', label: 'section' },
	{ value: 'header', label: 'header' },
	{ value: 'footer', label: 'footer' },
	{ value: 'main', label: 'main' },
	{ value: 'article', label: 'article' },
	{ value: 'aside', label: 'aside' },
	{ value: 'nav', label: 'nav' },

	/*
	 * IL COLLEGAMENTO, che non e' un tag come gli altri.
	 *
	 * Gli altri sette cambiano solo il significato della pagina. Questo
	 * cambia anche il comportamento: tutta la scheda si clicca, che e' come
	 * sono fatte le piastrelle di quasi tutti i siti curati - su orange1.eu
	 * il tag piu' esterno delle piastrelle e delle schede di news e' proprio
	 * un `<a>`, misurato il 13/11/2026.
	 *
	 * Sta in fondo apposta: e' l'unico che chiede un indirizzo, e l'unico
	 * che puo' rompere qualcosa (vedi l'avviso piu' sotto).
	 */
	{ value: 'a', label: 'a' },
];

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const { emmeId, emmeStyle, tagName, href, apriNuovaScheda, nofollow, collegaArticolo } = attributes;

	// Se c'e' un articolo di cui parlare, cioe' se siamo dentro a un elenco
	// o nello stampo di un articolo.
	const dentroUnElenco = !! ( context?.postId && context?.postType );

	useEmmeId( emmeId, clientId, setAttributes );

	/*
	 * Cosa c'e' dentro, per l'avviso del collegamento annidato.
	 *
	 * Si guarda solo quando serve davvero: `getBlocks()` ricostruisce l'albero
	 * a ogni modifica, e farlo girare su ogni contenitore di ogni pagina
	 * mentre si scrive sarebbe un costo pagato per niente.
	 */
	const eCollegamento = 'a' === tagName;
	const dentroCliccabile = useSelect(
		( select ) =>
			eCollegamento
				? primoInterattivo( select( 'core/block-editor' ).getBlocks( clientId ) )
				: null,
		[ eCollegamento, clientId ]
	);

	const haVelo = !! emmeStyle?.background?.overlay;
	const haSfondo = !! emmeStyle?.background?.animato?.tipo;

	/*
	 * UN CONTENITORE CHE SI VEDE GIA' DA SOLO NON VUOLE LA TRACCIA.
	 *
	 * Nell'editor un contenitore vuoto prende una traccia - altezza minima,
	 * contorno tratteggiato, mezza trasparenza - se no sarebbe invisibile e
	 * non si potrebbe nemmeno selezionare. Ma un contenitore vuoto **per
	 * mestiere**, come il pallino giallo dietro alle icone del Sottomarino,
	 * invisibile non e': ha un colore, una misura e un bordo suoi.
	 *
	 * Senza questo controllo quel pallino nell'editor diventava **20 x 48**
	 * invece di 20 x 20 (l'altezza minima della traccia, misurata), giallo
	 * sbiadito e con il contorno tratteggiato. Segnalato da Manuel il
	 * 21/11/2026 con una fotografia, e misurato subito dopo.
	 */
	const forma = emmeStyle || {};
	const siVedeDaSolo = !! (
		forma.background?.color ||
		forma.background?.gradient ||
		forma.background?.image?.url ||
		forma.border?.width ||
		forma.border?.shadow ||
		forma.size?.minHeight ||
		forma.size?.height
	);

	const blockProps = useBlockProps( {
		className: [
			'emme-container',
			classeBlocco( emmeId ),
			haVelo ? 'emme-has-overlay' : '',
			haSfondo ? 'emme-has-sfondo' : '',
			siVedeDaSolo ? 'emme-ha-forma' : '',
		]
			.filter( Boolean )
			.join( ' ' ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	// La tela c'e' anche qui, con la stessa struttura del sito, ma SENZA
	// data-emme-sfondo: senza quell'attributo lo script non la tocca, e quello
	// che si vede e' la sfumatura ferma del foglio di stile, con i colori
	// scelti. Il movimento si guarda sul sito.
	const { children, ...restoInner } = useInnerBlocksProps( blockProps );

	const TagName = TAG_AMMESSI.some( ( { value } ) => value === tagName ) ? tagName : 'div';

	return (
		<>
			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
			/>

			<InspectorControls>
				{ /*
				 * IL PANNELLO STA QUI, NON FRA LE IMPOSTAZIONI AVANZATE.
				 *
				 * Il tag si sceglie in fondo, sotto «Avanzate», ed e' giusto:
				 * cambiare `div` in `section` non cambia niente di quello che
				 * si vede. Rendere cliccabile tutta la scheda invece si vede
				 * eccome, e nessuno andrebbe a cercarlo li' sotto.
				 *
				 * Per questo comanda l'indirizzo e il tag lo segue: si scrive
				 * dove deve portare, e il blocco diventa un collegamento. Il
				 * tag cambia davvero - si vede cambiato anche nel suo
				 * selettore - quindi non succede niente di nascosto.
				 */ }
				<PanelBody title={ __( 'Link', 'emme-blocks' ) } initialOpen={ false }>
					{ /*
					 * DENTRO A UN ELENCO L'INDIRIZZO NON SI PUO' SCRIVERE.
					 *
					 * La scheda si disegna una volta e si ripete trenta: un
					 * indirizzo fisso porterebbe tutte e trenta allo stesso
					 * articolo. Questo interruttore sta in cima perche',
					 * quando e' acceso, la casella sotto non serve piu'.
					 */ }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Link to the article being drawn', 'emme-blocks' ) }
						help={ aiuto( __(
							'For a card inside a list: each card then leads to its own article. Without it they would all lead to the same place. Outside a list it has nothing to point at.',
							'emme-blocks'
						) ) }
						checked={ !! collegaArticolo }
						onChange={ ( acceso ) =>
							setAttributes( {
								collegaArticolo: acceso,
								tagName: acceso ? 'a' : ( 'a' === tagName && ! href?.trim() ? 'div' : tagName ),
							} )
						}
					/>

					{ collegaArticolo && ! dentroUnElenco && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'This block is not inside a list, so there is no article for it to lead to: on the site it will be a plain box, not a link.',
								'emme-blocks'
							) }
						</Notice>
					) }

					{ ! collegaArticolo && (
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						type="url"
						label={ __( 'Address', 'emme-blocks' ) }
						help={ aiuto( __(
							'With an address here the whole block becomes clickable, not just the text in it: it is how the tiles of most careful sites work. Leave it empty and nothing changes.',
							'emme-blocks'
						) ) }
						value={ href || '' }
						onChange={ ( scritto ) => {
							const pulito = scritto.trim();

							setAttributes( {
								href: scritto,
								// Il tag segue l'indirizzo, nei due versi. Senza
								// il ritorno a `div`, togliendo l'indirizzo
								// resterebbe un collegamento che non porta da
								// nessuna parte.
								tagName: '' !== pulito ? 'a' : ( 'a' === tagName ? 'div' : tagName ),
							} );
						} }
					/>
					) }

					{ eCollegamento && (
						<>
							<ToggleControl
								__nextHasNoMarginBottom
								label={ __( 'Open in a new tab', 'emme-blocks' ) }
								checked={ !! apriNuovaScheda }
								onChange={ ( acceso ) => setAttributes( { apriNuovaScheda: acceso } ) }
							/>

							<ToggleControl
								__nextHasNoMarginBottom
								label={ __( 'Tell search engines not to follow it', 'emme-blocks' ) }
								help={ aiuto( __(
									'For links you do not vouch for: paid ones, or pages on other sites you have no say over.',
									'emme-blocks'
								) ) }
								checked={ !! nofollow }
								onChange={ ( acceso ) => setAttributes( { nofollow: acceso } ) }
							/>
						</>
					) }

					{ /*
					 * L'AVVISO, che esiste perche' il difetto e' muto.
					 *
					 * L'HTML vieta un collegamento dentro a un collegamento.
					 * Quando capita il browser non protesta: spezza
					 * l'annidamento da solo, e la scheda si disfa. Senza
					 * questo avviso lo si scopre guardando il sito, e non si
					 * capisce da dove venga.
					 */ }
					{ dentroCliccabile && (
						<Notice status="warning" isDismissible={ false }>
							{ sprintf(
								/* translators: %s: name of the block found inside. */
								__(
									'Inside there is something you click on (%s), and a link cannot hold another one: the browser will break the block apart without saying anything. Either take the address off this block, or take the clickable thing out.',
									'emme-blocks'
								),
								dentroCliccabile
							) }
						</Notice>
					) }
				</PanelBody>
			</InspectorControls>

			<InspectorControls group="advanced">
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'HTML element', 'emme-blocks' ) }
					help={ aiuto( __(
						'It only changes the tag name, not the appearance. It gives the page meaning for search engines and for people using a screen reader.',
						'emme-blocks'
					) ) }
					value={ TagName }
					options={ TAG_AMMESSI }
					onChange={ ( scelta ) => setAttributes( { tagName: scelta } ) }
				/>
			</InspectorControls>

			{ foglio && <style>{ foglio }</style> }
			<TagName { ...restoInner }>
				{ haSfondo && <canvas className="emme-sfondo-animato" aria-hidden="true" /> }
				{ children }
			</TagName>
		</>
	);
}
