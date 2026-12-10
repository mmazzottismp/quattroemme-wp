/**
 * I termini dell'articolo, dentro l'editor.
 *
 * L'elenco delle tassonomie non e' scritto a mano: si chiede al sito quali
 * ha. Un sito con dei tipi di contenuto propri ne ha di sue - «categoria
 * prodotto», «applicazione» - e un elenco fisso le lascerebbe fuori.
 */

import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl, ToggleControl, RangeControl } from '@wordpress/components';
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
} from '../../lib/articolo';
import { classeBlocco } from '../../lib/classe.js';

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto: di quale articolo parliamo.
 * @return {Element} Il blocco nell'editor.
 */
/**
 * Cosa scrivere quando l'articolo non sta in nessun gruppo.
 *
 * DICE DOVE SI RIMEDIA: i gruppi si scelgono nel pannello di destra, nella
 * scheda che porta il nome del tipo di contenuto.
 *
 * @param {Object|null} tipo Il tipo di contenuto in corso.
 * @return {string} La frase da mostrare.
 */
function spiegazioneVuoto( tipo ) {
	return sprintf(
		/* translators: %s: the singular name of the content type, for example "Product". */
		__(
			'This article is in no group of this kind yet: put it in one from the «%s» panel on the right. Until then nothing will be shown here.',
			'emme-blocks'
		),
		nomeDelTipo( tipo, __( 'Article', 'emme-blocks' ) )
	);
}

export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const { emmeId, emmeStyle, tassonomia, separatore, quanti, collegati } = attributes;
	const { postType } = context || {};

	useEmmeId( emmeId, clientId, setAttributes );

	const articolo = useArticolo( context );
	const tipo = useTipoContenuto( context );

	// Le tassonomie che questo tipo di contenuto ha davvero, e che si
	// possono mostrare in pagina.
	const tassonomie = useSelect(
		( select ) => {
			const tutte = select( coreStore ).getTaxonomies( { per_page: -1 } ) || [];

			return tutte.filter(
				( t ) => t.visibility?.publicly_queryable !== false && ( ! postType || t.types?.includes( postType ) )
			);
		},
		[ postType ]
	);

	/*
	 * I termini veri, per l'anteprima. Un articolo li porta come elenco di
	 * numeri sotto il nome della tassonomia - `categories`, `tags`, o il
	 * nome del tipo - e i nomi si chiedono a parte.
	 */
	const scelta = tassonomie.find( ( t ) => t.slug === tassonomia );
	const quali = scelta ? articolo?.[ scelta.rest_base ] || [] : [];

	const nomi = useSelect(
		( select ) => {
			if ( ! scelta || ! quali.length ) {
				return [];
			}

			const trovati = select( coreStore ).getEntityRecords( 'taxonomy', scelta.slug, {
				include: quali,
				per_page: -1,
			} );

			return ( trovati || [] ).map( ( t ) => t.name );
		},
		[ scelta?.slug, quali.join( ',' ) ]
	);

	const blockProps = useBlockProps( {
		className: [
			'emme-dato-termini',
			`emme-dato-termini--${ tassonomia }`,
			classeBlocco( emmeId ),
		]
			.filter( Boolean )
			.join( ' ' ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const pannelli = (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Terms', 'emme-blocks' ) } initialOpen={ true }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Which grouping', 'emme-blocks' ) }
						help={ aiuto( __(
							'Categories and tags come with WordPress; a site can add its own, and then they show up here too.',
							'emme-blocks'
						) ) }
						value={ tassonomia || 'category' }
						options={
							tassonomie.length
								? tassonomie.map( ( t ) => ( { value: t.slug, label: t.name } ) )
								: [ { value: 'category', label: __( 'Categories', 'emme-blocks' ) } ]
						}
						onChange={ ( s ) => setAttributes( { tassonomia: s } ) }
					/>

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How many at most', 'emme-blocks' ) }
						help={ aiuto( __(
							'Zero means all of them. On a card one is usually enough: an article in five categories would push everything else down.',
							'emme-blocks'
						) ) }
						value={ quanti === undefined ? 0 : quanti }
						min={ 0 }
						max={ 6 }
						step={ 1 }
						onChange={ ( q ) => setAttributes( { quanti: q } ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'What goes between them', 'emme-blocks' ) }
						help={ aiuto( __(
							'Spaces count: a comma with a space after it reads better than one without.',
							'emme-blocks'
						) ) }
						value={ separatore === undefined ? ', ' : separatore }
						onChange={ ( s ) => setAttributes( { separatore: s } ) }
					/>

					{ /*
					 * SPENTO DI FABBRICA: un termine collegato porta
					 * all'archivio di quel termine, che su molti siti nessuno
					 * ha mai disegnato. E dentro a una scheda gia' cliccabile
					 * sarebbe un collegamento dentro a un collegamento.
					 */ }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Each one links to its archive', 'emme-blocks' ) }
						help={ aiuto( __(
							'Leave it off unless those archive pages have really been designed, and never inside a card that is already a link.',
							'emme-blocks'
						) ) }
						checked={ !! collegati }
						onChange={ ( a ) => setAttributes( { collegati: a } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				escludi={ [ 'layout', 'sfondo-animato', 'velo', 'scorrimento' ] }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
			/>
		</>
	);

	if ( ! cEUnArticolo( context ) ) {
		return (
			<>
				{ pannelli }
				<div { ...blockProps }>
					<SenzaArticolo nome={ __( 'Post terms', 'emme-blocks' ) } icona="category" />
				</div>
			</>
		);
	}

	const mostrati = quanti > 0 ? nomi.slice( 0, quanti ) : nomi;

	return (
		<>
			{ pannelli }
			{ foglio && <style>{ foglio }</style> }
			<div { ...blockProps }>
				{ mostrati.length ? (
					mostrati.join( separatore === undefined ? ', ' : separatore )
				) : (
					<em>
						{ spiegazioneVuoto( tipo ) }
					</em>
				) }
			</div>
		</>
	);
}
