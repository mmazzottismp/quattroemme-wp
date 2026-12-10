/**
 * «Ordine del contenuto»: in che ordine si leggono i pezzi dentro a questo
 * contenitore, schermo per schermo.
 *
 * PERCHE' STA SUL CONTENITORE E NON SUI PEZZI. C'era prima un numero sul
 * singolo pezzo, e Manuel l'ha bocciato il 19/11/2026 in due righe: «se ho
 * tre blocchi dentro? e se ne ho 4 o piu'? diventa un casino». Con due pezzi
 * si cavava, con quattro no - e il motivo e' che un pezzo non puo' sapere di
 * essere il terzo. Lo sa solo chi li ha tutti.
 *
 * Il nome lo ha scelto lui.
 *
 * COSA SI SALVA. O la parola `naturale`, o un elenco di numeri: il primo
 * numero dice quale pezzo va per primo, il secondo quale va per secondo, e
 * cosi' via, contando i pezzi come stanno scritti. Il CSS lo scrive il
 * generatore, uno `:nth-child()` per pezzo.
 *
 * PERCHE' «Come li ho messi» SI SALVA DAVVERO invece di cancellare: le
 * regole senza `@media` valgono su tutti gli schermi, quindi un ordine
 * scelto per il monitor arriva anche al telefono. Per tornare indietro
 * serve una regola che lo disfi, non l'assenza di una regola.
 */

import { Button, SelectControl } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as blockEditorStore } from '@wordpress/block-editor';
import { getBlockType } from '@wordpress/blocks';
import { __, _x, sprintf } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';

/**
 * Quante parole del contenuto si mostrano accanto al nome del blocco.
 */
const PAROLE_ANTEPRIMA = 30;

/**
 * Il primo testo che si trova dentro a un blocco, per riconoscerlo.
 *
 * Serve perche' «Contenitore, Contenitore» non dice niente a chi guarda,
 * mentre «Contenitore - Una casa per chi non ce l'ha» si riconosce.
 *
 * @param {Object} blocco Il blocco da guardare.
 * @return {string} Il testo trovato, o stringa vuota.
 */
function primoTesto( blocco ) {
	for ( const chiave of [ 'content', 'testo', 'text', 'title', 'titolo', 'label' ] ) {
		const valore = blocco?.attributes?.[ chiave ];

		if ( typeof valore === 'string' && valore.trim() ) {
			return valore.replace( /<[^>]*>/g, '' ).trim();
		}
	}

	for ( const dentro of blocco?.innerBlocks || [] ) {
		const trovato = primoTesto( dentro );

		if ( trovato ) {
			return trovato;
		}
	}

	return '';
}

/**
 * Come si chiama un pezzo nell'elenco.
 *
 * @param {Object} blocco Il blocco.
 * @return {string} Il nome da mostrare.
 */
function nomePezzo( blocco ) {
	const tipo = getBlockType( blocco?.name );
	const nome = tipo?.title || blocco?.name || __( 'Block', 'emme-blocks' );
	const testo = primoTesto( blocco );

	if ( ! testo ) {
		return nome;
	}

	const corto = testo.length > PAROLE_ANTEPRIMA
		? testo.slice( 0, PAROLE_ANTEPRIMA ).trimEnd() + '…'
		: testo;

	return `${ nome } — ${ corto }`;
}

/**
 * Rimette in riga un elenco salvato quando i pezzi dentro sono cambiati.
 *
 * Aggiungendo un blocco dopo aver scelto l'ordine, l'elenco salvato resta
 * corto: il pezzo nuovo non comparirebbe e finirebbe davanti a tutti,
 * perche' senza regola il suo ordine e' zero. Qui si tengono le scelte
 * ancora valide e si accodano i pezzi nuovi.
 *
 * @param {Array}  elenco  L'elenco salvato.
 * @param {number} quanti  Quanti pezzi ci sono adesso.
 * @return {Array} L'elenco rimesso in riga.
 */
function riallinea( elenco, quanti ) {
	const visti = new Set();
	const fuori = [];

	for ( const voce of Array.isArray( elenco ) ? elenco : [] ) {
		const quale = Number( voce );

		if ( Number.isInteger( quale ) && quale >= 1 && quale <= quanti && ! visti.has( quale ) ) {
			visti.add( quale );
			fuori.push( quale );
		}
	}

	for ( let i = 1; i <= quanti; i++ ) {
		if ( ! visti.has( i ) ) {
			fuori.push( i );
		}
	}

	return fuori;
}

/**
 * Vero se l'elenco e' esattamente l'ordine rovesciato.
 *
 * @param {Array}  elenco L'elenco.
 * @param {number} quanti Quanti pezzi ci sono.
 * @return {boolean} Vero se e' il rovescio.
 */
function eRovesciato( elenco, quanti ) {
	if ( ! Array.isArray( elenco ) || elenco.length !== quanti ) {
		return false;
	}

	return elenco.every( ( voce, i ) => Number( voce ) === quanti - i );
}

/**
 * @param {Object}   props           Proprieta.
 * @param {*}        props.scelta    Quello che c'e' salvato per questo schermo.
 * @param {Function} props.onChange  Chiamata con la scelta nuova.
 * @return {Element|null} Il comando, o niente se non c'e' niente da ordinare.
 */
export default function ControlloOrdineContenuto( { scelta, onChange } ) {
	const pezzi = useSelect( ( select ) => {
		const editor = select( blockEditorStore );
		const quale = editor.getSelectedBlockClientId();

		return quale ? editor.getBlocks( quale ) : [];
	}, [] );

	const quanti = pezzi.length;

	// Con meno di due pezzi non c'e' niente da mettere in ordine, e un
	// comando che non puo' fare niente confonde e basta.
	if ( quanti < 2 ) {
		return null;
	}

	const elenco = Array.isArray( scelta ) ? riallinea( scelta, quanti ) : null;

	let modo = 'naturale';

	if ( elenco ) {
		modo = eRovesciato( elenco, quanti ) ? 'rovesciato' : 'scelto';
	}

	const identita = Array.from( { length: quanti }, ( _, i ) => i + 1 );

	const cambiaModo = ( quale ) => {
		if ( quale === 'naturale' ) {
			onChange( 'naturale' );
			return;
		}

		if ( quale === 'rovesciato' ) {
			onChange( [ ...identita ].reverse() );
			return;
		}

		onChange( elenco || identita );
	};

	const sposta = ( da, a ) => {
		const nuovo = [ ...( elenco || identita ) ];

		[ nuovo[ da ], nuovo[ a ] ] = [ nuovo[ a ], nuovo[ da ] ];

		onChange( nuovo );
	};

	return (
		<>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Order of the content', 'emme-blocks' ) }
				help={ aiuto( __(
					'Normally the pieces inside are read in the order you put them. Here you can read them in another order on this screen only, without moving anything: the picture beside the text where there is room, and above it when the columns stack up.',
					'emme-blocks'
				) ) }
				value={ modo }
				options={ [
					{ value: 'naturale', label: __( 'As I put them', 'emme-blocks' ) },
					{ value: 'rovesciato', label: __( 'The other way round', 'emme-blocks' ) },
					{ value: 'scelto', label: __( 'I choose, one by one', 'emme-blocks' ) },
				] }
				onChange={ cambiaModo }
			/>

			{ elenco && (
				<ul className="emme-ordine-contenuto">
					{ elenco.map( ( quale, posto ) => (
						<li key={ quale } className="emme-ordine-contenuto__voce">
							<span className="emme-ordine-contenuto__numero">{ posto + 1 }.</span>
							<span className="emme-ordine-contenuto__nome">
								{ nomePezzo( pezzi[ quale - 1 ] ) }
							</span>
							<Button
								size="small"
								icon="arrow-up-alt2"
								disabled={ posto === 0 }
								label={ sprintf(
									/* translators: %s: name of the piece being moved. */
									_x( 'Move %s up', 'order of the content', 'emme-blocks' ),
									nomePezzo( pezzi[ quale - 1 ] )
								) }
								onClick={ () => sposta( posto, posto - 1 ) }
							/>
							<Button
								size="small"
								icon="arrow-down-alt2"
								disabled={ posto === elenco.length - 1 }
								label={ sprintf(
									/* translators: %s: name of the piece being moved. */
									_x( 'Move %s down', 'order of the content', 'emme-blocks' ),
									nomePezzo( pezzi[ quale - 1 ] )
								) }
								onClick={ () => sposta( posto, posto + 1 ) }
							/>
						</li>
					) ) }
				</ul>
			) }
		</>
	);
}
