/**
 * La fotografia in evidenza, dentro l'editor.
 *
 * L'anteprima e' la fotografia vera dell'articolo in corso: senza, si
 * comporrebbe una scheda guardando un rettangolo grigio, e il ritaglio non
 * si potrebbe giudicare.
 */

import { useBlockProps, InspectorControls, store as blockEditorStore } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl, Spinner } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { __, sprintf } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import SenzaArticolo from '../../controls/SenzaArticolo';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import {
	useArticolo,
	cEUnArticolo,
	useTipoContenuto,
	nomeDelTipo,
	tipoPrevede,
} from '../../lib/articolo';
import { classeBlocco } from '../../lib/classe.js';

/**
 * Cosa scrivere quando la fotografia non c'e'.
 *
 * DICE DOVE SI RIMEDIA, non solo cosa manca. Il messaggio di prima -
 * «questo articolo non ha nessuna fotografia in evidenza» - era vero e
 * lasciava li' chi lo leggeva: Manuel, 26/11/2026, «come faccio a scegliere
 * l'immagine?!».
 *
 * I casi sono due e sono diversi: se il tipo di contenuto la fotografia in
 * evidenza la prevede, manca solo di sceglierla e si dice dove; se non la
 * prevede, quel posto non esiste e mandarci qualcuno sarebbe peggio di
 * tacere - si dice che manca alla radice.
 *
 * @param {Object|null} tipo Il tipo di contenuto in corso.
 * @return {string} La frase da mostrare.
 */
function spiegazioneVuoto( tipo ) {
	const nome = nomeDelTipo( tipo, __( 'Article', 'emme-blocks' ) );

	if ( ! tipoPrevede( tipo, 'thumbnail' ) ) {
		return sprintf(
			/* translators: %s: the singular name of the content type, for example "Product". */
			__(
				'The content type «%s» does not have a featured image at all, so nothing will ever be shown here. It is turned on in quattroemme > Content types.',
				'emme-blocks'
			),
			nome
		);
	}

	return sprintf(
		/* translators: %s: the singular name of the content type, for example "Product". */
		__(
			'No featured image yet: pick one in the «%s» panel on the right, under «Featured image». Until then nothing will be shown here.',
			'emme-blocks'
		),
		nome
	);
}

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto: di quale articolo parliamo.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const { emmeId, emmeStyle, misura, collegato, priorita } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const articolo = useArticolo( context );
	const tipo = useTipoContenuto( context );

	/*
	 * Le misure che il sito conosce davvero, e cambiano da sito a sito
	 * perche' i temi ne aggiungono.
	 *
	 * Si leggono dalle impostazioni dell'editor - `imageSizes`, un elenco di
	 * `{ slug, name }` - che e' la via stabile. La stessa cosa si otterrebbe
	 * da `getEntityRecord( 'root', '__unstableBase' )`, ma quel nome comincia
	 * per `__unstable` e nel prodotto non ci entra: un giorno cambia senza
	 * avvisare e il menu resta vuoto.
	 */
	const misure = useSelect(
		( select ) => select( blockEditorStore ).getSettings()?.imageSizes || [],
		[]
	);

	// La fotografia vera, se l'articolo ne ha una.
	const fotografia = useSelect(
		( select ) => {
			const quale = articolo?.featured_media;

			return quale ? select( coreStore ).getMedia( quale ) : null;
		},
		[ articolo?.featured_media ]
	);

	const blockProps = useBlockProps( {
		className: [ 'emme-dato-immagine', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const pannelli = (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Image', 'emme-blocks' ) } initialOpen={ true }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Which copy to use', 'emme-blocks' ) }
						help={ aiuto( __(
							'WordPress keeps several copies of every picture. Pick the one closest to how big it will be: a card does not need the full one, and the browser picks the right size for the screen by itself anyway.',
							'emme-blocks'
						) ) }
						value={ misura || 'large' }
						options={
							misure.length
								? misure.map( ( { slug, name } ) => ( { value: slug, label: name } ) )
								: [ { value: 'large', label: __( 'Large', 'emme-blocks' ) } ]
						}
						onChange={ ( scelta ) => setAttributes( { misura: scelta } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Links to the article', 'emme-blocks' ) }
						help={ aiuto( __(
							'Turn it off when the whole card is already a link: a link cannot hold another one, and the browser would break the card apart without saying anything.',
							'emme-blocks'
						) ) }
						checked={ !! collegato }
						onChange={ ( acceso ) => setAttributes( { collegato: acceso } ) }
					/>

					{ /*
					 * UNA SOLA PER PAGINA, e il testo di aiuto lo dice perche'
					 * accesa su tutte fa il danno opposto: trenta immagini
					 * urgenti vogliono dire nessuna immagine urgente.
					 */ }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Load it before the others', 'emme-blocks' ) }
						help={ aiuto( __(
							'Only for the one picture people see first when the page opens. Turning it on for every card in a list makes things slower, not faster.',
							'emme-blocks'
						) ) }
						checked={ !! priorita }
						onChange={ ( acceso ) => setAttributes( { priorita: acceso } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				escludi={ [ 'layout', 'tipografia', 'sfondo-animato', 'velo', 'scorrimento' ] }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
			/>
		</>
	);

	if ( ! cEUnArticolo( context ) ) {
		return (
			<>
				{ pannelli }
				<div { ...blockProps }>
					<SenzaArticolo nome={ __( 'Post image', 'emme-blocks' ) } icona="format-image" />
				</div>
			</>
		);
	}

	const indirizzo =
		fotografia?.media_details?.sizes?.[ misura ]?.source_url || fotografia?.source_url || '';

	return (
		<>
			{ pannelli }
			{ foglio && <style>{ foglio }</style> }
			<figure { ...blockProps }>
				{ indirizzo && <img src={ indirizzo } alt={ fotografia?.alt_text || '' } /> }
				{ ! indirizzo && articolo?.featured_media > 0 && <Spinner /> }
				{ ! indirizzo && ! articolo?.featured_media && (
					<p>
						<em>{ spiegazioneVuoto( tipo ) }</em>
					</p>
				) }
			</figure>
		</>
	);
}
