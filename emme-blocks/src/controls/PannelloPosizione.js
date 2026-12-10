/**
 * Pannello Posizione nella pagina.
 *
 * Quattro comportamenti, e due si usano in coppia.
 *
 * - **Fisso** (fixed): sta sempre nello stesso punto dello SCHERMO, e la
 *   pagina gli scorre sotto. E' come sono fatte quasi tutte le testate che
 *   restano in vista: diverso dall'appiccicato, perche' esce dal flusso e la
 *   pagina non gli tiene piu' il posto - quindi la prima fascia sotto deve
 *   avere un riempimento alto quanto la barra, se no ci finisce sotto.
 * - **Appiccicato** (sticky): scorre con la pagina finche' non arriva alla
 *   distanza indicata dal bordo di sopra, e li' si ferma. E' come si fanno le
 *   barre di navigazione che restano in vista e le colonne che seguono la
 *   lettura.
 * - **Sovrapposto** (absolute): esce dal flusso e si mette alle distanze
 *   indicate dai bordi del contenitore che lo contiene, passando sopra a
 *   quello che trova. E' come si fa sconfinare una figura su una fotografia.
 * - **Riferimento** (relative): non si muove, ma diventa il contenitore
 *   rispetto a cui si contano le distanze di chi sta sovrapposto. Senza, le
 *   distanze si contano dalla pagina intera, e il pezzo finisce lontano.
 *
 * Due avvertenze vere, scritte nell'aiuto perche' sono il motivo per cui
 * "non funziona" nove volte su dieci:
 *
 * - l'appiccicato smette di funzionare se un contenitore piu' esterno taglia
 *   quello che esce dai suoi bordi, e si ferma dentro il contenitore che lo
 *   contiene, non dentro la pagina;
 * - il sovrapposto, se nessun contenitore sopra di lui e' Riferimento, si
 *   conta le distanze dalla finestra.
 */

import { PanelBody, RangeControl, SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import ControlloMisura from './ControlloMisura';
import EtichettaAiuto from './EtichettaAiuto';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @param {string}   props.schermo  Schermo su cui si sta lavorando.
 * @return {Element} Il pannello.
 */
export default function PannelloPosizione( { style, onChange, schermo } ) {
	const tipo = leggi( style, 'position.type' ) || '';
	const appiccicato = 'sticky' === tipo;
	const fisso = 'fixed' === tipo;

	/*
	 * Fisso e sovrapposto vogliono gli stessi quattro comandi, perche' le
	 * distanze si contano allo stesso modo: la differenza e' DA COSA. Il
	 * sovrapposto le conta dal contenitore marcato Riferimento, il fisso
	 * dalla finestra, e per questo non si muove quando si scorre.
	 */
	const sovrapposto = 'absolute' === tipo || fisso;

	/**
	 * Cambia il modo di stare nella pagina.
	 *
	 * SCEGLIENDO «appiccicato» SI SCRIVE ANCHE LA DISTANZA, se non c'e'.
	 *
	 * Manuel, 12/11/2026: «ho messo il selettore attivo su "Resta in cima
	 * mentre la pagina scorre" ma non mi pare che abbia sortito alcun
	 * effetto». Aveva ragione, e non era un difetto del generatore: in CSS un
	 * elemento appiccicato con **tutte le distanze a `auto`** non ha nessun
	 * bordo a cui fermarsi, e scorre via come se la proprieta' non ci fosse
	 * (CSS Positioned Layout Level 3, 3.3: l'elemento si sposta solo rispetto
	 * ai lati in cui c'e' un vincolo, e `auto` non e' un vincolo).
	 *
	 * Quindi scegliere il comportamento e non dire dove fermarsi e' un
	 * comando che non fa niente, e lo si capisce solo guardando la pagina.
	 * E' la stessa famiglia del numero senza unita' di misura: si propone
	 * zero, cioe' «attaccato al bordo», che e' anche il caso piu' comune.
	 *
	 * @param {string} scelta Il nuovo modo.
	 */
	const scegliTipo = ( scelta ) => {
		const prossimo = scrivi( style, 'position.type', null, scelta );

		if ( 'sticky' !== scelta || leggi( style, 'position.top', schermo ) ) {
			onChange( prossimo );
			return;
		}

		onChange( scrivi( prossimo, 'position.top', schermo, '0' ) );
	};

	/**
	 * Una delle quattro distanze dai bordi.
	 *
	 * @param {string} lato      Nome del lato: top, right, bottom, left.
	 * @param {string} etichetta Etichetta gia tradotta.
	 * @return {Element} Il controllo.
	 */
	const distanza = ( lato, etichetta ) => (
		<ControlloMisura
			label={ etichetta }
			value={ leggi( style, `position.${ lato }`, schermo ) || '' }
			onChange={ ( misura ) =>
				onChange( scrivi( style, `position.${ lato }`, schermo, misura ) )
			}
		/>
	);

	return (
		<PanelBody
			title={ segna( __( 'Position on the page', 'emme-blocks' ), !! style.position )  }
			initialOpen={ false }
		>
			<EtichettaAiuto
				label={ __( 'How it sits on the page', 'emme-blocks' ) }
				testo={ [
					__(
						'In line with the others: the block takes up its own room and pushes down whatever comes after it. This is how everything sits unless you say otherwise.',
						'emme-blocks'
					),
					__(
						'The anchor does not move anything: the block stays where it is, but an overlapping block inside it counts its distances from its edges instead of from the window. It goes on the container, not on the piece that overlaps.',
						'emme-blocks'
					),
					__(
						'On top of the others: the block leaves the line, stops taking up room of its own and passes over whatever it finds. It is how a shape is made to spill over a photo.',
						'emme-blocks'
					),
					__(
						'Stuck to the top: the block scrolls along with the page until it reaches the distance you set from the top edge, and stops there. It is how a bar or a column stays in view while you read.',
						'emme-blocks'
					),
				] }
			/>

			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'How it sits on the page', 'emme-blocks' ) }
				hideLabelFromVision
				value={ tipo }
				options={ [
					{ value: '', label: __( 'In line with the others', 'emme-blocks' ) },
					{ value: 'relative', label: __( 'In line, and the anchor for what overlaps it', 'emme-blocks' ) },
					{ value: 'absolute', label: __( 'On top of the others, out of the line', 'emme-blocks' ) },
					{ value: 'fixed', label: __( 'Always in the same spot on the screen', 'emme-blocks' ) },
					{ value: 'sticky', label: __( 'Stuck to the top while the page scrolls', 'emme-blocks' ) },
				] }
				onChange={ ( scelta ) => scegliTipo( scelta ) }
			/>

			{ /*
			 * L'ancora e' l'unica delle quattro voci che non fa vedere
			 * niente: si sceglie, e la pagina resta identica. Senza una riga
			 * che lo dica sembra un comando rotto, ed e' invece il comando
			 * che fa funzionare quello del blocco sovrapposto qui dentro.
			 */ }
			{ 'relative' === tipo && (
				<p>
					{ __(
						'Nothing changes to look at, and that is right: this block has become the edge from which anything overlapping inside it counts its distances.',
						'emme-blocks'
					) }
				</p>
			) }

			{ appiccicato && (
				<>
					<ControlloMisura
						label={ __( 'How far from the edge it stops', 'emme-blocks' ) }
						value={ leggi( style, 'position.top', schermo ) || '' }
						onChange={ ( misura ) =>
							onChange( scrivi( style, 'position.top', schermo, misura ) )
						}
						help={ aiuto( __(
							'Zero sticks it to the edge. If the site has a fixed bar at the top, its height goes here.',
							'emme-blocks'
						) ) }
					/>
				</>
			) }

			{ sovrapposto && (
				<>
					{ distanza( 'top', __( 'Distance from the top', 'emme-blocks' ) ) }
					{ distanza( 'right', __( 'Distance from the right', 'emme-blocks' ) ) }
					{ distanza( 'bottom', __( 'Distance from the bottom', 'emme-blocks' ) ) }
					{ distanza( 'left', __( 'Distance from the left', 'emme-blocks' ) ) }

					<p>
						{ __(
							'Fill in only the sides you need, and leave the others empty. A negative distance (-80px) pushes it outside the container, which is how a shape is made to spill over a photo.',
							'emme-blocks'
						) }
					</p>

					{ /*
					 * Due avvertenze che valgono SOLO per il fisso, e che
					 * sono il motivo per cui una barra fissa "viene male"
					 * la prima volta.
					 */ }
					{ fisso && (
						<p>
							{ __(
								'A fixed block leaves the flow: the page no longer keeps room for it, and what follows runs underneath. Give the first section below it a top padding as tall as this block, and a solid background to this one, or the content shows through.',
								'emme-blocks'
							) }
						</p>
					) }
				</>
			) }

			{ ( appiccicato || sovrapposto ) && (
				<RangeControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Above or below the rest', 'emme-blocks' ) }
					help={ aiuto( __(
						'Who comes first when two things overlap. Raise it only if you see something passing over it.',
						'emme-blocks'
					) ) }
					value={ leggi( style, 'position.zIndex' ) === undefined ? 10 : leggi( style, 'position.zIndex' ) }
					min={ 0 }
					max={ 100 }
					step={ 5 }
					onChange={ ( quanto ) =>
						onChange( scrivi( style, 'position.zIndex', null, quanto === 10 ? '' : quanto ) )
					}
				/>
			) }

			{ appiccicato && (
				<p>
					{ __(
						'If it does not move: almost always because an outer container clips whatever leaves its edges, or because the container holding it is exactly as tall as it is, so there is no room to scroll.',
						'emme-blocks'
					) }
				</p>
			) }

			{ sovrapposto && (
				<p>
					{ __(
						'If it lands far from where you expect: the container holding it must be set to "Normal, and the anchor for anything overlapping". Without that, the distances are counted from the window.',
						'emme-blocks'
					) }
				</p>
			) }
		</PanelBody>
	);
}
