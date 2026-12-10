/**
 * Il mazzo di carte dentro l'editor.
 *
 * Qui le carte stanno **gia' aperte e ferme**, nel posto esatto in cui
 * finiranno sul sito: cosi' si possono scrivere tutte, e scegliendo la
 * disposizione si vede subito dove vanno. E' la stessa posizione che vede
 * chi ha chiesto meno movimento.
 *
 * Le posizioni le calcola `src/lib/mazzo.js`, che e' la meta' gemella di
 * `inc/Mazzo.php`: le due funzioni producono lo stesso CSS, carattere per
 * carattere, e una prova lo controlla. E' quello che fa si' che questa
 * anteprima non possa mentire.
 */

import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
} from '@wordpress/block-editor';
import { PanelBody, SelectControl, RangeControl, ToggleControl, Notice } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import {
	posti,
	ingombro,
	quotaStorto,
	foglioMazzo,
	dentro,
	numero,
	CURVE,
	DISTANZA_MINIMA,
	DISTANZA_MASSIMA,
	DISTANZA_PREDEFINITA,
	ANGOLO_MASSIMO,
	TEMPO_MASSIMO,
} from '../../lib/mazzo';
import { classiMazzo } from './comune';

const MODELLO = [
	[ 'emme/mazzo-carta', {} ],
	[ 'emme/mazzo-carta', {} ],
	[ 'emme/mazzo-carta', {} ],
	[ 'emme/mazzo-carta', {} ],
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
		apertura,
		disposizione,
		distanza,
		girate,
		angolo,
		angoloPerno,
		tempo,
		curva,
	} = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	/*
	 * «Mettile in fila mentre le scrivo».
	 *
	 * Manuel, 12/11/2026: «la scritta "Cos'e' questa carta" non si modifica».
	 * Misurato con l'editor vero: il titolo **si scrive**, ma con le carte
	 * piene di contenuto - un titolo su due righe, un paragrafo, una
	 * fotografia - le carte diventano alte, si sovrappongono davvero, e
	 * prendere il pezzo giusto diventa una questione di mira.
	 *
	 * Questo comando le mette una sotto l'altra, dritte e senza
	 * sovrapposizioni, finche' si scrive. Non tocca la pagina: e' **stato
	 * dell'interfaccia, non del blocco**, quindi non si salva - come lo
	 * schermo selezionato nei pannelli. Riaprendo la pagina si torna a
	 * vedere la disposizione vera.
	 */
	const [ inFila, setInFila ] = useState( false );

	/*
	 * Quante carte ci sono.
	 *
	 * Il blocco non lo sa da solo: le carte sono blocchi figli, e il loro
	 * numero cambia mentre si compone. Si chiede all'archivio dell'editor, e
	 * quando cambia questo componente si ridisegna da solo con le posizioni
	 * nuove.
	 */
	const quante = useSelect(
		( select ) => select( 'core/block-editor' ).getBlockCount( clientId ),
		[ clientId ]
	);

	const elenco = posti( quante, { disposizione, distanza, girate, angolo, angoloPerno } );
	const spazio = ingombro( elenco );

	const blockProps = useBlockProps( {
		className: [
			classiMazzo( emmeId, apertura, disposizione, girate ),
			'emme-mazzo--aperto',
			'emme-mazzo-editor',
			inFila ? 'emme-mazzo--in-fila' : '',
		]
			.filter( Boolean )
			.join( ' ' ),
		style: {
			'--emme-mazzo-sopra': `${ spazio.sopra }px`,
			'--emme-mazzo-sotto': `${ spazio.sotto }px`,
			'--emme-mazzo-sinistra': `${ spazio.sinistra }px`,
			'--emme-mazzo-destra': `${ spazio.destra }px`,
			'--emme-mazzo-storto': `${ quotaStorto( elenco ) }`,
		},
	} );

	const innerProps = useInnerBlocksProps(
		{ className: 'emme-mazzo__carte' },
		{ template: MODELLO, allowedBlocks: [ 'emme/mazzo-carta' ] }
	);

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';
	const posizioni = foglioMazzo( emmeId, elenco );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'While you write', 'emme-blocks' ) } initialOpen>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Lay the cards out in a row', 'emme-blocks' ) }
						help={ aiuto( __(
							'A deck is a pile, and a pile is hard to write in: full cards overlap and picking the right one becomes a matter of aim. This lays them out one under the other while you write. It changes nothing on the site, and it is not saved: reopen the page and the real arrangement is back.',
							'emme-blocks'
						) ) }
						checked={ inFila }
						onChange={ setInFila }
					/>
				</PanelBody>

				<PanelBody title={ __( 'The deck', 'emme-blocks' ) } initialOpen>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'What opens the deck', 'emme-blocks' ) }
						help={ aiuto( __(
							'A click always works, whichever you pick: on a phone there is no mouse to move over the card.',
							'emme-blocks'
						) ) }
						value={ dentro( apertura, [ 'passaggio', 'clic' ] ) }
						options={ [
							{ value: 'passaggio', label: __( 'Moving the mouse over it', 'emme-blocks' ) },
							{ value: 'clic', label: __( 'A click, nothing else', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { apertura: scelta } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How the cards arrange themselves', 'emme-blocks' ) }
						value={ dentro( disposizione, [ 'cerchio', 'ventaglio', 'sparse' ] ) }
						options={ [
							{ value: 'cerchio', label: __( 'All around, evenly', 'emme-blocks' ) },
							{ value: 'ventaglio', label: __( 'Fanned out upwards', 'emme-blocks' ) },
							{ value: 'sparse', label: __( 'Scattered, like a throw', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { disposizione: scelta } ) }
					/>

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How far they travel (pixels)', 'emme-blocks' ) }
						help={ aiuto( __(
							'This room is kept free even when the deck is closed: if it appeared only on opening, everything below would jump. Keep it above the width of a card, or the ones at the sides end up under the centre one and their titles cannot be read.',
							'emme-blocks'
						) ) }
						value={ numero( distanza, DISTANZA_MINIMA, DISTANZA_MASSIMA, DISTANZA_PREDEFINITA ) }
						min={ DISTANZA_MINIMA }
						max={ DISTANZA_MASSIMA }
						step={ 10 }
						onChange={ ( valore ) => setAttributes( { distanza: valore } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How they sit once open', 'emme-blocks' ) }
						value={ dentro( girate, [ 'storte', 'dritte' ] ) }
						options={ [
							{ value: 'storte', label: __( 'Each one tilted its own way', 'emme-blocks' ) },
							{ value: 'dritte', label: __( 'All straight', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { girate: scelta } ) }
					/>

					{ 'dritte' !== girate && (
						<RangeControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'How much they are tilted (degrees)', 'emme-blocks' ) }
							help={ aiuto( __(
								'The tilt is not drawn at random: it comes from the card number, so card three is always tilted the same way and the deck does not shuffle itself on every reload.',
								'emme-blocks'
							) ) }
							value={ numero( angolo, 0, ANGOLO_MASSIMO, 12 ) }
							min={ 0 }
							max={ ANGOLO_MASSIMO }
							onChange={ ( valore ) => setAttributes( { angolo: valore } ) }
						/>
					) }

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'The centre card, tilted on its own (degrees)', 'emme-blocks' ) }
						help={ aiuto( __(
							'The first card is the centre one: it never moves, and this is the only thing it does by itself, standing still.',
							'emme-blocks'
						) ) }
						value={ numero( angoloPerno, -ANGOLO_MASSIMO, ANGOLO_MASSIMO, 0 ) }
						min={ -ANGOLO_MASSIMO }
						max={ ANGOLO_MASSIMO }
						onChange={ ( valore ) => setAttributes( { angoloPerno: valore } ) }
					/>

					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How long the flight lasts (milliseconds)', 'emme-blocks' ) }
						value={ numero( tempo, 0, TEMPO_MASSIMO, 600 ) }
						min={ 0 }
						max={ TEMPO_MASSIMO }
						step={ 50 }
						onChange={ ( valore ) => setAttributes( { tempo: valore } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How the movement is spread over the time', 'emme-blocks' ) }
						value={ dentro( curva, CURVE ) }
						options={ [
							{ value: CURVE[ 0 ], label: __( 'Overshoots and settles back', 'emme-blocks' ) },
							{ value: CURVE[ 1 ], label: __( 'Even, slow at both ends', 'emme-blocks' ) },
							{ value: CURVE[ 2 ], label: __( 'Always the same speed', 'emme-blocks' ) },
							{ value: CURVE[ 3 ], label: __( 'Quick, then slowing down', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => setAttributes( { curva: scelta } ) }
					/>

					<Notice status="info" isDismissible={ false }>
						{ __(
							'Here in the editor the cards stay open and still, where they will land. On the site they start piled up under the first one. The centre card is what opens the deck, so anything inside it cannot be clicked.',
							'emme-blocks'
						) }
					</Notice>

					<Notice status="info" isDismissible={ false }>
						{ __(
							'To write on a card, click inside it: it comes to the front and straightens up while you write, then goes back tilted. If one is hidden behind another, the list view opens any of them.',
							'emme-blocks'
						) }
					</Notice>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'layout', 'hover', 'sfondo-animato', 'velo' ] }
			/>

			{ ( foglio || posizioni ) && <style>{ foglio + posizioni }</style> }

			<div { ...blockProps }>
				<div className="emme-mazzo__tavolo">
					<div { ...innerProps } />
				</div>
			</div>
		</>
	);
}
