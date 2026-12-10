/**
 * Un campo personalizzato, dentro l'editor.
 *
 * IL NOME DEL CAMPO NON SI DIGITA A MEMORIA.
 *
 * E' la cosa che rende scomodi i campi personalizzati di WordPress: scrivere
 * «luogo» una volta e «Luogo» un'altra vuol dire avere due campi diversi e
 * una scheda mezza vuota, senza nessun errore.
 *
 * Quindi qui si chiede al sito **quali campi esistono davvero** su questo
 * tipo di contenuto, e si sceglie da un menu. Resta la possibilita' di
 * scriverne uno a mano - serve quando il campo c'e' ma nessun articolo lo ha
 * ancora riempito - ma non e' la via normale.
 */

import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, TextControl, ToggleControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import SenzaArticolo from '../../controls/SenzaArticolo';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import { useArticolo, cEUnArticolo } from '../../lib/articolo';
import { classeBlocco } from '../../lib/classe.js';

/** Chi comincia con una sottolineatura e' roba di servizio: non si mostra. */
const DI_SERVIZIO = ( chiave ) => chiave.startsWith( '_' );

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto: di quale articolo parliamo.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const { emmeId, emmeStyle, chiave, prima, dopo, inRiga } = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const articolo = useArticolo( context );

	/*
	 * I campi che questo articolo ha davvero.
	 *
	 * `meta` arriva solo per i campi che qualcuno ha **dichiarato** a
	 * WordPress con `register_post_meta`, perche' solo quelli passano dalla
	 * porta dei dati dell'editor. I campi scritti a mano nel pannello crudo
	 * non ci sono, ed e' il motivo per cui la casella libera resta.
	 */
	const disponibili = Object.keys( articolo?.meta || {} ).filter( ( c ) => ! DI_SERVIZIO( c ) );

	const valore = articolo?.meta?.[ chiave ];

	const blockProps = useBlockProps( {
		className: [
			'emme-dato-campo',
			inRiga ? 'emme-dato-campo--in-riga' : '',
			classeBlocco( emmeId ),
		]
			.filter( Boolean )
			.join( ' ' ),
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	const pannelli = (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Custom field', 'emme-blocks' ) } initialOpen={ true }>
					{ disponibili.length > 0 && (
						<SelectControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Which field', 'emme-blocks' ) }
							help={ aiuto( __(
								'These are the fields this kind of content declares. Picking one from here is safer than typing its name: one capital letter out of place and the field stays empty, with nothing to tell you why.',
								'emme-blocks'
							) ) }
							value={ disponibili.includes( chiave ) ? chiave : '' }
							options={ [
								{ value: '', label: __( '— pick one —', 'emme-blocks' ) },
								...disponibili.map( ( c ) => ( { value: c, label: c } ) ),
							] }
							onChange={ ( s ) => setAttributes( { chiave: s } ) }
						/>
					) }

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Or write its name', 'emme-blocks' ) }
						help={ aiuto( __(
							'For a field that exists but no article has filled in yet. It has to match exactly, capital letters included.',
							'emme-blocks'
						) ) }
						value={ chiave || '' }
						onChange={ ( s ) => setAttributes( { chiave: s } ) }
					/>

					{ chiave && DI_SERVIZIO( chiave ) && (
						<Notice status="warning" isDismissible={ false }>
							{ __(
								'A name starting with an underscore is a field WordPress and plugins keep for themselves. It is never shown on the page, and some of them hold things that should not be shown.',
								'emme-blocks'
							) }
						</Notice>
					) }

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Words before', 'emme-blocks' ) }
						help={ aiuto( __(
							'What you write here is printed just before the value, the same on every article: for example «Seats left: », with the field holding only the number. Written here it is changed once for all the articles; written inside each field it would have to be changed article by article.',
							'emme-blocks'
						) ) }
						value={ prima || '' }
						onChange={ ( s ) => setAttributes( { prima: s } ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Words after', 'emme-blocks' ) }
						help={ aiuto( __(
							'Same thing, but after the value: a unit, a currency, a word. For example « euro» or « places left».',
							'emme-blocks'
						) ) }
						value={ dopo || '' }
						onChange={ ( s ) => setAttributes( { dopo: s } ) }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Keep it on the same line', 'emme-blocks' ) }
						help={ aiuto( __(
							'For a value that belongs inside a sentence rather than on a line of its own.',
							'emme-blocks'
						) ) }
						checked={ !! inRiga }
						onChange={ ( a ) => setAttributes( { inRiga: a } ) }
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
					<SenzaArticolo nome={ __( 'Custom field', 'emme-blocks' ) } icona="editor-table" />
				</div>
			</>
		);
	}

	const Tag = inRiga ? 'span' : 'div';

	let anteprima;

	if ( ! chiave ) {
		anteprima = <em>{ __( 'Pick which field to show.', 'emme-blocks' ) }</em>;
	} else if ( valore === undefined || valore === null || valore === '' ) {
		anteprima = (
			<em>
				{ __(
					'This article has nothing in that field, so on the site nothing will be shown here.',
					'emme-blocks'
				) }
			</em>
		);
	} else if ( typeof valore === 'object' ) {
		anteprima = (
			<em>
				{ __(
					'That field holds a list, not a piece of text, and this block only shows text.',
					'emme-blocks'
				) }
			</em>
		);
	} else {
		anteprima = `${ prima || '' }${ valore }${ dopo || '' }`;
	}

	return (
		<>
			{ pannelli }
			{ foglio && <style>{ foglio }</style> }
			<Tag { ...blockProps }>{ anteprima }</Tag>
		</>
	);
}
