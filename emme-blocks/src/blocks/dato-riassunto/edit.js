/**
 * Il riassunto dell'articolo, dentro l'editor.
 *
 * L'anteprima distingue i due casi, e lo dice: un riassunto scritto a mano
 * si mostra intero e il numero di parole non lo tocca. Senza quella riga, si
 * sposta il cursore delle parole e non cambia niente, e sembra rotto.
 */

import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, RangeControl, TextControl, Notice } from '@wordpress/components';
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
 * Taglia a parola intera, come fa `wp_trim_words()` sul sito.
 *
 * Non e' il gemello esatto - quella funzione tiene conto anche delle lingue
 * senza spazi fra le parole - ma per un'anteprima basta, e il numero di
 * parole che si vede e' quello giusto.
 *
 * @param {string} testo  Il testo da tagliare.
 * @param {number} quante Quante parole tenere.
 * @return {string} Il testo tagliato.
 */
function taglia( testo, quante ) {
	const parole = testo.trim().split( /\s+/ ).filter( Boolean );

	return parole.length <= quante ? parole.join( ' ' ) : `${ parole.slice( 0, quante ).join( ' ' ) }…`;
}

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto: di quale articolo parliamo.
 * @return {Element} Il blocco nell'editor.
 */
/**
 * Cosa scrivere quando non c'e' niente da riassumere.
 *
 * DICE DOVE SI RIMEDIA, e i modi sono due: scrivere il contenuto, da cui
 * il riassunto si ricava da solo, oppure scriverne uno a mano nel pannello
 * di destra. Il secondo pero' esiste solo se il tipo di contenuto prevede
 * il riassunto: se non lo prevede, mandare qualcuno a cercare quella voce
 * e' peggio che tacere.
 *
 * @param {Object|null} tipo Il tipo di contenuto in corso.
 * @return {string} La frase da mostrare.
 */
function spiegazioneVuoto( tipo ) {
	if ( ! tipoPrevede( tipo, 'excerpt' ) ) {
		return __(
			'Nothing to summarise yet: write the content of the article, and the summary is taken from it.',
			'emme-blocks'
		);
	}

	return sprintf(
		/* translators: %s: the singular name of the content type, for example "Product". */
		__(
			'Nothing to summarise yet: write the content of the article, or a summary of your own in the «%s» panel on the right, under «Excerpt».',
			'emme-blocks'
		),
		nomeDelTipo( tipo, __( 'Article', 'emme-blocks' ) )
	);
}

export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const { emmeId, emmeStyle, parole, oltre } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const articolo = useArticolo( context );
	const tipo = useTipoContenuto( context );

	const scritto = ( articolo?.excerpt?.raw ?? articolo?.excerpt ?? '' ).toString().trim();
	const testo = ( articolo?.content?.raw ?? '' ).toString();

	const blockProps = useBlockProps( {
		className: [ 'emme-dato-riassunto', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const pannelli = (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Excerpt', 'emme-blocks' ) } initialOpen={ true }>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How many words', 'emme-blocks' ) }
						help={ aiuto( __(
							'It only applies when the summary is taken from the text. A summary written by hand is shown whole: whoever wrote it chose how long it should be.',
							'emme-blocks'
						) ) }
						value={ parole === undefined ? 25 : parole }
						min={ 5 }
						max={ 80 }
						step={ 1 }
						onChange={ ( q ) => setAttributes( { parole: q } ) }
					/>

					{ /*
					 * SENZA TESTO DI FABBRICA, apposta: un collegamento che
					 * dice sempre la stessa cosa, ripetuto trenta volte in un
					 * elenco, e' quello che chi usa un lettore di schermo si
					 * sente leggere trenta volte uguale. Scrivendolo, uno ci
					 * pensa.
					 */ }
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Link after it', 'emme-blocks' ) }
						help={ aiuto( __(
							'Leave it empty for no link. If you add one, the article title goes with it under the hood, so a screen reader says where each one leads instead of reading the same words thirty times.',
							'emme-blocks'
						) ) }
						placeholder={ __( 'Read on', 'emme-blocks' ) }
						value={ oltre || '' }
						onChange={ ( s ) => setAttributes( { oltre: s } ) }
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
					<SenzaArticolo nome={ __( 'Post excerpt', 'emme-blocks' ) } icona="excerpt-view" />
				</div>
			</>
		);
	}

	const daMostrare = scritto
		? scritto
		: taglia( testo.replace( /<!--[\s\S]*?-->/g, '' ).replace( /<[^>]+>/g, ' ' ), parole === undefined ? 25 : parole );

	return (
		<>
			{ pannelli }
			{ foglio && <style>{ foglio }</style> }
			<div { ...blockProps }>
				{ scritto && (
					<Notice status="info" isDismissible={ false }>
						{ __(
							'This article has a summary written by hand, so it is shown whole and the word count does not apply.',
							'emme-blocks'
						) }
					</Notice>
				) }
				<p>
					{ daMostrare || (
						<em>
							{ spiegazioneVuoto( tipo ) }
						</em>
					) }
				</p>
				{ oltre && <span className="emme-dato-riassunto__oltre">{ oltre }</span> }
			</div>
		</>
	);
}
