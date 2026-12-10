/**
 * L'elenco di contenuti, dentro l'editor.
 *
 * SI COMPONE UNA SCHEDA SOLA, e si vede quella.
 *
 * Il nucleo, nel suo ciclo, mostra tutte le schede e ne lascia modificabile
 * una. E' bello da vedere e costa molto codice. Qui si parte dalla cosa che
 * serve davvero mentre si compone: **una scheda, con dentro i dati veri del
 * primo articolo**, modificabile. Sotto, una riga dice quante ne usciranno.
 *
 * I dati veri sono il punto: con un segnaposto non si giudica niente - un
 * titolo lungo manda a capo, una fotografia verticale cambia tutta
 * l'altezza, e quelle cose si vedono solo con il contenuto che c'e'.
 */

import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
	BlockContextProvider,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	RangeControl,
	ToggleControl,
	TextControl,
	FormTokenField,
	Notice,
	Spinner,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { __, sprintf } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { classeBlocco } from '../../lib/classe.js';

/** Quello che un elenco appena inserito propone: una scheda da riempire. */
const SCHEDA_DI_PARTENZA = [
	[
		'emme/container',
		{},
		[
			[ 'emme/dato-immagine', {} ],
			[ 'emme/dato-termini', {} ],
			[ 'emme/dato-titolo', {} ],
		],
	],
];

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
		eredita,
		tipo,
		quanti,
		salta,
		ordine,
		tassonomia,
		termini,
		escludiCorrente,
		paginazione,
		scalare,
		niente,
	} = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	// I tipi di contenuto che si mostrano in pagina: gli articoli, le
	// pagine, e quelli che un sito aggiunge di suo.
	const tipi = useSelect(
		( select ) =>
			( select( coreStore ).getPostTypes( { per_page: -1 } ) || [] ).filter(
				( t ) => t.viewable && ! [ 'attachment', 'wp_block' ].includes( t.slug )
			),
		[]
	);

	const tassonomie = useSelect(
		( select ) =>
			( select( coreStore ).getTaxonomies( { per_page: -1 } ) || [] ).filter( ( t ) =>
				t.types?.includes( tipo )
			),
		[ tipo ]
	);

	const vociTermine = useSelect(
		( select ) =>
			tassonomia
				? select( coreStore ).getEntityRecords( 'taxonomy', tassonomia, { per_page: -1 } ) || []
				: [],
		[ tassonomia ]
	);

	/*
	 * Il primo articolo, per riempire l'anteprima. Si chiede uno solo: qui
	 * non si sta disegnando l'elenco, si sta disegnando **la scheda**.
	 */
	const primo = useSelect(
		( select ) => {
			const trovati = select( coreStore ).getEntityRecords( 'postType', tipo, {
				per_page: 1,
				status: 'publish',
				...( tassonomia && termini?.length ? { [ tassonomia ]: termini } : {} ),
			} );

			return trovati?.[ 0 ] || null;
		},
		[ tipo, tassonomia, termini?.join( ',' ) ]
	);

	const blockProps = useBlockProps( {
		className: [ 'emme-elenco', 'emme-elenco--editor', classeBlocco( emmeId ) ]
			.filter( Boolean )
			.join( ' ' ),
	} );

	const innerProps = useInnerBlocksProps(
		{ className: 'emme-elenco__voce' },
		{ template: SCHEDA_DI_PARTENZA, templateLock: false }
	);

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	/*
	 * Come si impaginera' davvero, non come e' scritto nell'attributo: con
	 * l'ordine mescolato le pagine si ignorano. La stessa decisione che
	 * prende `Elenco::paginazione()` sul server, perche' la riga qui sotto
	 * non dica una cosa diversa da quella che si vedra'.
	 */
	const paginaInEditor =
		paginazione && paginazione !== 'niente' && ( eredita || ordine !== 'casuale' )
			? paginazione
			: '';

	const scelto = tipi.find( ( t ) => t.slug === tipo );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Which articles', 'emme-blocks' ) } initialOpen={ true }>
					{ /*
					 * EREDITARE E' LA PRIMA DOMANDA, perche' se la risposta
					 * e' si' tutte le altre non servono: le decide
					 * l'indirizzo aperto.
					 */ }
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Take it from the address being opened', 'emme-blocks' ) }
						help={ aiuto( __(
							'For an archive template: the list then shows whatever that address asked for - the News category, page two, the results of a search. Inside a normal page leave it off and choose below.',
							'emme-blocks'
						) ) }
						checked={ !! eredita }
						onChange={ ( a ) => setAttributes( { eredita: a } ) }
					/>

					{ ! eredita && (
						<>
							<SelectControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Kind of content', 'emme-blocks' ) }
								value={ tipo || 'post' }
								options={
									tipi.length
										? tipi.map( ( t ) => ( { value: t.slug, label: t.name } ) )
										: [ { value: 'post', label: __( 'Posts', 'emme-blocks' ) } ]
								}
								onChange={ ( s ) => setAttributes( { tipo: s, tassonomia: '', termini: [] } ) }
							/>

							<RangeControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'How many', 'emme-blocks' ) }
								help={ aiuto( __(
									'Fifty at most on purpose: a list with no limit, on a site with thousands of articles, loads them all and the page stops opening, with nothing to explain why.',
									'emme-blocks'
								) ) }
								value={ quanti === undefined ? 6 : quanti }
								min={ 1 }
								max={ 50 }
								step={ 1 }
								onChange={ ( q ) => setAttributes( { quanti: q } ) }
							/>

							<SelectControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'In which order', 'emme-blocks' ) }
								value={ ordine || 'recenti' }
								options={ [
									{ value: 'recenti', label: __( 'Newest first', 'emme-blocks' ) },
									{ value: 'vecchi', label: __( 'Oldest first', 'emme-blocks' ) },
									{ value: 'titolo', label: __( 'By title', 'emme-blocks' ) },
									{ value: 'mano', label: __( 'The order set by hand', 'emme-blocks' ) },
									{ value: 'casuale', label: __( 'Shuffled', 'emme-blocks' ) },
								] }
								onChange={ ( s ) => setAttributes( { ordine: s } ) }
							/>

							{ tassonomie.length > 0 && (
								<SelectControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __( 'Narrow it down by', 'emme-blocks' ) }
									value={ tassonomia || '' }
									options={ [
										{ value: '', label: __( 'Nothing: all of them', 'emme-blocks' ) },
										...tassonomie.map( ( t ) => ( { value: t.slug, label: t.name } ) ),
									] }
									onChange={ ( s ) => setAttributes( { tassonomia: s, termini: [] } ) }
								/>
							) }

							{ tassonomia && (
								<FormTokenField
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __( 'Only these ones', 'emme-blocks' ) }
									value={ ( termini || [] )
										.map( ( id ) => vociTermine.find( ( v ) => v.id === id )?.name )
										.filter( Boolean ) }
									suggestions={ vociTermine.map( ( v ) => v.name ) }
									onChange={ ( nomi ) =>
										setAttributes( {
											termini: nomi
												.map( ( n ) => vociTermine.find( ( v ) => v.name === n )?.id )
												.filter( Boolean ),
										} )
									}
								/>
							) }

							<RangeControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Skip the first ones', 'emme-blocks' ) }
								help={ aiuto( __(
									'For a page that shows the latest one big at the top and the others below: there you skip one.',
									'emme-blocks'
								) ) }
								value={ salta === undefined ? 0 : salta }
								min={ 0 }
								max={ 10 }
								step={ 1 }
								onChange={ ( q ) => setAttributes( { salta: q } ) }
							/>

							<ToggleControl
								__nextHasNoMarginBottom
								label={ __( 'Leave out the article being read', 'emme-blocks' ) }
								help={ aiuto( __(
									'For an «other articles» band at the foot of an article: without this, the one you are reading turns up in it.',
									'emme-blocks'
								) ) }
								checked={ !! escludiCorrente }
								onChange={ ( a ) => setAttributes( { escludiCorrente: a } ) }
							/>
						</>
					) }

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'What to say when there is nothing', 'emme-blocks' ) }
						help={ aiuto( __(
							'Leave it empty and an empty list simply disappears, which is what a «latest news» band on a site with no news should do. Write something for an archive page, where a blank page would look broken.',
							'emme-blocks'
						) ) }
						value={ niente || '' }
						onChange={ ( s ) => setAttributes( { niente: s } ) }
					/>

					{ /*
					 * LA PAGINAZIONE STA QUI SOTTO, dopo «quanti», perche'
					 * cambia il significato di quel numero: senza pagine
					 * «quanti» e' quanti se ne vedono in tutto, con le
					 * pagine e' quanti per pagina.
					 */ }
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'More pages underneath', 'emme-blocks' ) }
						help={ aiuto( __(
							'Without this a list stops at «how many» and does not say so: an archive of two hundred articles shows the first six and the rest are unreachable. Switch it on and «how many» becomes how many per page.',
							'emme-blocks'
						) ) }
						value={ paginazione || 'niente' }
						options={ [
							{ value: 'niente', label: __( 'Nothing: the list ends there', 'emme-blocks' ) },
							{ value: 'numeri', label: __( 'The page numbers', 'emme-blocks' ) },
							{ value: 'frecce', label: __( 'Only «previous» and «next»', 'emme-blocks' ) },
						] }
						onChange={ ( s ) => setAttributes( { paginazione: s } ) }
					/>

					{ /*
					 * MESCOLATO E PAGINE INSIEME NON HANNO SENSO, e il
					 * difetto che ne viene e' muto: ogni pagina rimescola,
					 * quindi lo stesso articolo compare due volte e un altro
					 * mai. Il server ignora le pagine in quel caso; qui si
					 * dice perche', se no sembra che non funzioni.
					 */ }
					{ paginazione !== 'niente' && ! eredita && ordine === 'casuale' && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'Shuffled and pages together do not work: every page would shuffle again, so the same article would turn up twice and another one never. The pages stay off until you pick another order.',
								'emme-blocks'
							) }
						</Notice>
					) }
				</PanelBody>

				{ /*
				 * UN PANNELLO A PARTE, perche' non e' una domanda su QUALI
				 * articoli: e' una domanda su come si vedono arrivare.
				 * Chiuso di fabbrica, che e' il posto giusto per un comando
				 * che la maggior parte degli elenchi non usa.
				 */ }
				<PanelBody title={ __( 'How they appear', 'emme-blocks' ) } initialOpen={ false }>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'One after another', 'emme-blocks' ) }
						help={ aiuto( __(
							'How long between one card appearing and the next. It only does something if the card inside has an appearance of its own, in Animation: the card is drawn once and repeated, so without this they all appear together. Zero switches it off. The most is 400: with fifty cards even half a second means the last one arrives twenty-five seconds after the first, and whoever is scrolling thinks the site is broken.',
							'emme-blocks'
						) ) }
						value={ scalare === undefined ? 0 : scalare }
						min={ 0 }
						max={ 400 }
						step={ 25 }
						onChange={ ( q ) => setAttributes( { scalare: q } ) }
					/>
				</PanelBody>
			</InspectorControls>

			{ /*
			 * SFONDO ANIMATO E VELO NON CI SONO, e per una volta non e' una
			 * scelta di gusto: e' l'HTML che non lo permette.
			 *
			 * L'elenco e' un `<ul>`, e dentro a un `<ul>` ci possono stare
			 * solo `<li>`. La tela dello sfondo animato e' un `<canvas>`:
			 * messa li' sarebbe markup non valido, e il browser la
			 * sposterebbe fuori dalla lista per conto suo, in silenzio.
			 *
			 * Chi vuole uno sfondo dietro a un elenco mette l'elenco dentro
			 * a un contenitore e lo da' a quello.
			 *
			 * La tipografia si esclude per un'altra ragione: il testo non e'
			 * qui, e' nelle schede. Impostarlo sull'elenco funzionerebbe per
			 * eredita', ma farebbe cercare il comando nel posto sbagliato.
			 */ }
			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				escludi={ [ 'tipografia', 'scorrimento', 'sfondo-animato', 'velo' ] }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
			/>

			{ foglio && <style>{ foglio }</style> }

			<div { ...blockProps }>
				{ eredita && (
					<Notice status="info" isDismissible={ false }>
						{ __(
							'This list takes what to show from the address being opened. Here it shows one card filled with the newest article, so you have something real to compose with.',
							'emme-blocks'
						) }
					</Notice>
				) }

				{ ! primo && (
					<Notice status="warning" isDismissible={ false }>
						{ sprintf(
							/* translators: %s: the name of the kind of content, for example «Posts». */
							__(
								'There is nothing published under %s yet, so the card below is empty. Write one article and it will fill up.',
								'emme-blocks'
							),
							scelto?.name || tipo
						) }
					</Notice>
				) }

				{ primo === undefined && <Spinner /> }

				<BlockContextProvider
					value={ primo ? { postId: primo.id, postType: tipo } : {} }
				>
					<div { ...innerProps } />
				</BlockContextProvider>

				<p className="emme-elenco__nota">
					{ eredita
						? __( 'On the site: one card for each article that address asks for.', 'emme-blocks' )
						: sprintf(
								/* translators: %d: the most cards there can be. */
								__(
									'On the site: this card, repeated for every article, at most %d of them.',
									'emme-blocks'
								),
								quanti === undefined ? 6 : quanti
						  ) }
				</p>

				{ /*
				 * I NUMERI DELLE PAGINE NON SI DISEGNANO QUI, e si dice.
				 *
				 * Quanti sono si sa solo contando gli articoli al momento
				 * di aprire la pagina, e un finto «1 2 3» nell'editor
				 * mentirebbe. Ma un comando acceso che non si vede e'
				 * indistinguibile da un comando rotto: una riga lo dice.
				 */ }
				{ paginaInEditor && (
					<p className="emme-elenco__nota emme-elenco__nota--pagine">
						{ paginaInEditor === 'numeri'
							? __( 'And underneath, the page numbers.', 'emme-blocks' )
							: __( 'And underneath, «previous» and «next».', 'emme-blocks' ) }
					</p>
				) }

				{ /*
				 * Anche questa si dice invece di mostrarla: nell'editor la
				 * scheda e' una, e una scheda sola non puo' arrivare dopo
				 * nessuno.
				 */ }
				{ scalare > 0 && (
					<p className="emme-elenco__nota emme-elenco__nota--pagine">
						{ sprintf(
							/* translators: %d: the gap in thousandths of a second. */
							__(
								'And one card after another, %d thousandths apart - if the card has an appearance of its own.',
								'emme-blocks'
							),
							scalare
						) }
					</p>
				) }
			</div>
		</>
	);
}
