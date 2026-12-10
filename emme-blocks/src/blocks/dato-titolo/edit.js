/**
 * Il titolo dell'articolo, dentro l'editor.
 *
 * QUI NON SI SCRIVE NIENTE, e ci vuole un attimo per abituarsi.
 *
 * Il blocco titolo normale ha un testo che si modifica. Questo no: il testo
 * e' il titolo dell'articolo, e si cambia andando a modificare l'articolo.
 * Quello che si imposta qui e' solo **come si vede**.
 *
 * L'ANTEPRIMA, che e' la parte delicata.
 *
 * Dentro a un elenco, l'editor ci passa `postId` e `postType`: si va a
 * chiedere il titolo vero e si mostra quello, cosi' quello che si compone
 * somiglia a quello che uscira'. Fuori da un elenco - in mezzo a una pagina
 * qualsiasi - non c'e' nessun articolo, e allora si mostra un segnaposto che
 * **dice perche'**: un blocco che non disegna niente e non spiega e' un
 * blocco che sembra rotto.
 */

import { useBlockProps, InspectorControls, BlockControls, AlignmentToolbar } from '@wordpress/block-editor';
import { PanelBody, SelectControl, ToggleControl, Placeholder } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { opzioniAspetto, opzioniLivello, opzioniPeso, notaAspetto } from '../../lib/titoli';
import { classiTitolo } from '../heading/comune';

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto: di quale articolo parliamo.
 * @param {boolean}  props.isSelected    Vero quando il blocco e' quello scelto.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId, context, isSelected } ) {
	const { emmeId, emmeStyle, aspetto, livello, peso, allineamento, collegato } = attributes;
	const { postId, postType } = context || {};

	useEmmeId( emmeId, clientId, setAttributes );

	/*
	 * Il titolo vero, se c'e' un articolo di cui parlare.
	 *
	 * `getEditedEntityRecord` e non `getEntityRecord`: dentro allo stampo di
	 * un articolo, se qualcuno sta cambiando il titolo in quel momento, si
	 * vede la versione in modifica invece di quella salvata.
	 */
	const titoloVero = useSelect(
		( select ) => {
			if ( ! postId || ! postType ) {
				return null;
			}

			const articolo = select( coreStore ).getEditedEntityRecord( 'postType', postType, postId );

			return articolo?.title ?? null;
		},
		[ postId, postType ]
	);

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';
	const Tag = livello || 'h3';

	const blockProps = useBlockProps( {
		className: classiTitolo( emmeId, aspetto || 'sezione', allineamento, false, false ),
	} );

	const pannelli = (
		<>
			<BlockControls>
				<AlignmentToolbar
					value={ allineamento }
					onChange={ ( scelta ) => setAttributes( { allineamento: scelta || '' } ) }
				/>
			</BlockControls>

			<InspectorControls>
				<PanelBody title={ __( 'Title', 'emme-blocks' ) } initialOpen={ true }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Look', 'emme-blocks' ) }
						help={ aiuto( notaAspetto() ) }
						value={ aspetto || 'sezione' }
						options={ opzioniAspetto() }
						onChange={ ( scelta ) => setAttributes( { aspetto: scelta } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Level', 'emme-blocks' ) }
						help={ aiuto( __(
							'In a list of cards the titles are usually h3: the page already has its own title above them, and the list has its heading.',
							'emme-blocks'
						) ) }
						value={ livello || 'h3' }
						options={ opzioniLivello() }
						onChange={ ( scelta ) => setAttributes( { livello: scelta } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Weight', 'emme-blocks' ) }
						value={ peso || '' }
						options={ opzioniPeso() }
						onChange={ ( scelta ) => setAttributes( { peso: scelta } ) }
					/>

					{ /*
					 * ACCESO DI FABBRICA: in un elenco il titolo e' la cosa
					 * che si clicca. Si spegne dove la scheda intera e' gia'
					 * un collegamento, perche' li' un collegamento dentro a
					 * un collegamento rompe la scheda senza dire niente.
					 */ }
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
				</PanelBody>
			</InspectorControls>

			{ /*
			 * I QUATTRO PANNELLI CHE NON HA, e perche'.
			 *
			 * - `layout`: non dispone niente al proprio interno, dentro c'e'
			 *   una riga di testo.
			 * - `sfondo-animato` e `velo`: vogliono un'impalcatura attorno -
			 *   una tela e un rettangolo di colore - che ha senso su una
			 *   fascia, non su un titolo dentro a una scheda. Chi li vuole
			 *   li mette sul contenitore della scheda.
			 * - `scorrimento`: un titolo che resta in cima mentre la pagina
			 *   scorre e' una barra; dentro a una scheda di un elenco non
			 *   vuol dire niente.
			 *
			 * La regola e' sempre quella: un comando si mostra solo dove
			 * qualcuno lo onora.
			 */ }
			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				escludi={ [ 'layout', 'sfondo-animato', 'velo', 'scorrimento' ] }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
			/>
		</>
	);

	// Nessun articolo: si dice perche', invece di lasciare un buco.
	if ( ! postId || ! postType ) {
		return (
			<>
				{ pannelli }
				<div { ...blockProps }>
					<Placeholder
						icon="heading"
						label={ __( 'Title taken from the post', 'emme-blocks' ) }
						instructions={ __(
							'This block draws the title of an article, so it needs to know which one. Put it inside a list of posts, or in the single post template. Here it has nothing to show.',
							'emme-blocks'
						) }
					/>
				</div>
			</>
		);
	}

	return (
		<>
			{ pannelli }
			{ foglio && <style>{ foglio }</style> }
			<Tag { ...blockProps }>
				{ titoloVero || (
					<em>
						{ __(
							'No title yet: write it at the top of this page, where it says «Add title».',
							'emme-blocks'
						) }
					</em>
				) }

				{ /*
				 * IL CARTELLINO, e perche' si vede solo da scelto.
				 *
				 * Qui il titolo si legge esattamente come sul sito, e chi ci
				 * clicca sopra si aspetta di poterci scrivere: e' successo
				 * davvero, duplicando il blocco. Il cartellino compare nel
				 * momento in cui si prova — cioe' quando il blocco diventa
				 * quello scelto — e dice dove si cambia davvero il testo.
				 *
				 * Non compare sempre perche' altrimenti l'editor non
				 * somiglierebbe piu' alla pagina, che e' il motivo per cui
				 * qui mostriamo il titolo vero.
				 */ }
				{ isSelected && (
					<span className="emme-cartellino-dato" contentEditable={ false }>
						{ __( 'The text comes from the article: to change it, edit the article', 'emme-blocks' ) }
					</span>
				) }
			</Tag>
		</>
	);
}
