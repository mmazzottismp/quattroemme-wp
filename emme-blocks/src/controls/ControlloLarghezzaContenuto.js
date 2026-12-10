/**
 * «Larghezza del contenuto»: quanto e' largo quello che sta dentro a questo
 * contenitore, e dove sta.
 *
 * PERCHE' ESISTE. Un elemento solo non puo' insieme arrivare ai bordi dello
 * schermo - perche' il suo colore o la sua fotografia devono farlo - e
 * fermare il testo alla colonna di lettura. Per questo ogni fascia voleva DUE
 * contenitori annidati, e Manuel il 20/11/2026 ha chiesto perche':
 * «se dentro a un contenitore ci metti solo un altro contenitore, allora mi
 * sembrerebbe che il contenitore padre perda di senso».
 *
 * IL NOME LO HA SCELTO LUI, il 21/11/2026, bocciando il primo che avevo
 * scritto: «"il contenuto si ferma a"... tutte queste frasi criptiche!
 * Perche' non scrivi "Larghezza del contenitore" e "Larghezza del
 * contenuto"?». Larghezza del contenitore non si tocca - si imposta gia'
 * nella barra sopra al blocco e nel pannello Dimensioni - e questo e' il suo
 * gemello, quello che parla di cosa c'e' dentro.
 *
 * COSA SI SALVA, e perche' una misura sola basta per cinque scelte:
 *
 * | Nel pannello                    | Dentro a emmeStyle              |
 * |---------------------------------|---------------------------------|
 * | Come il contenitore             | niente                          |
 * | Colonna di lettura del tema     | var:style|global|content-size   |
 * | Larghezza larga del tema        | var:style|global|wide-size      |
 * | In dodicesimi del contenitore   | calc(100% * N / 12)             |
 * | Una misura                      | 1240px, 80%, 60rem...           |
 *
 * Le due del tema non sono un numero copiato: sono le variabili che WordPress
 * scrive sulla radice della pagina quando il `theme.json` dichiara
 * `contentSize` e `wideSize` (vedi `get_root_layout_rules()` in
 * `wp-includes/class-wp-theme-json.php`). Scegliendole, una fascia segue il
 * tema invece di portarsi dietro un numero che invecchia.
 */

import { RangeControl, SelectControl } from '@wordpress/components';
import { __, _x } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import ControlloDimensione, { UNITA } from './ControlloDimensione';

const COLONNA_LETTURA = 'var:style|global|content-size';
const COLONNA_LARGA = 'var:style|global|wide-size';

/**
 * I dodicesimi si scrivono con `calc` invece che con una percentuale
 * arrotondata: 8 su 12 fa 66,6667 e un numero arrotondato non si riconosce
 * piu' quando si riapre il pannello. Cosi' invece si rilegge esatto.
 */
const DODICESIMI = /^calc\(\s*100%\s*\*\s*(\d{1,2})\s*\/\s*12\s*\)$/;

/**
 * Da quello che c'e' salvato, qual e' la voce scelta nell'elenco.
 *
 * @param {string} valore La larghezza salvata per questo schermo.
 * @return {string} Il modo: come, lettura, larga, dodicesimi, misura.
 */
export function modoDa( valore ) {
	if ( typeof valore !== 'string' || valore.trim() === '' ) {
		return 'come';
	}

	if ( valore === COLONNA_LETTURA ) {
		return 'lettura';
	}

	if ( valore === COLONNA_LARGA ) {
		return 'larga';
	}

	return DODICESIMI.test( valore ) ? 'dodicesimi' : 'misura';
}

/**
 * Quanti dodicesimi dice un valore salvato, se ne dice.
 *
 * @param {string} valore La larghezza salvata.
 * @return {number} Da 1 a 12, oppure 12 se non si capisce.
 */
export function dodicesimiDa( valore ) {
	const trovato = typeof valore === 'string' ? valore.match( DODICESIMI ) : null;
	const quanti = trovato ? Number( trovato[ 1 ] ) : 0;

	return quanti >= 1 && quanti <= 12 ? quanti : 12;
}

/**
 * Come si scrive una larghezza in dodicesimi.
 *
 * Gli spazi attorno a `*` e `/` non sono estetica: `*` attaccato a `/`
 * formerebbe la chiusura di un commento, che il filtro dei valori butta via.
 *
 * @param {number} quanti Da 1 a 12.
 * @return {string} Il valore da salvare.
 */
export function dodicesimi( quanti ) {
	return `calc(100% * ${ quanti } / 12)`;
}

/**
 * @param {Object}   props             Proprieta.
 * @param {string}   props.larghezza   La larghezza salvata per questo schermo.
 * @param {string}   props.posizione   Dove sta il contenuto, per questo schermo.
 * @param {Function} props.onLarghezza Chiamata con la larghezza nuova.
 * @param {Function} props.onPosizione Chiamata con la posizione nuova.
 * @return {Element} I comandi.
 */
export default function ControlloLarghezzaContenuto( {
	larghezza,
	posizione,
	onLarghezza,
	onPosizione,
} ) {
	const attuale = larghezza || '';
	const modo = modoDa( attuale );

	const cambiaModo = ( scelto ) => {
		if ( scelto === 'come' ) {
			onLarghezza( '' );
			return;
		}

		if ( scelto === 'lettura' ) {
			onLarghezza( COLONNA_LETTURA );
			return;
		}

		if ( scelto === 'larga' ) {
			onLarghezza( COLONNA_LARGA );
			return;
		}

		if ( scelto === 'dodicesimi' ) {
			onLarghezza( dodicesimi( dodicesimiDa( attuale ) ) );
			return;
		}

		// «Una misura»: si parte da vuoto, cosi' il campo si vede vuoto e
		// non da' per buono un numero che nessuno ha scelto. Finche' resta
		// vuoto, il contenuto e' largo come il contenitore.
		onLarghezza( modo === 'misura' ? attuale : '' );
	};

	return (
		<>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ __( 'Content width', 'emme-blocks' ) }
				help={ aiuto( __(
					'How wide is what this container holds. The container itself stays as wide as it is — set that in the bar above the block or in the Dimensions panel — so its colour and its photo reach the edges of the screen, while what it holds stops at this width. That is what lets one band do on its own the job that used to need a container inside a container. The two theme widths are not copied numbers: they follow the theme, so changing the theme changes the bands. An item that has to break out sets its own maximum width, which wins over this one.',
					'emme-blocks'
				) ) }
				value={ modo }
				options={ [
					{ value: 'come', label: __( 'As wide as the container', 'emme-blocks' ) },
					{ value: 'lettura', label: __( 'The reading column of the theme', 'emme-blocks' ) },
					{ value: 'larga', label: __( 'The wide width of the theme', 'emme-blocks' ) },
					{ value: 'dodicesimi', label: __( 'In twelfths of the container', 'emme-blocks' ) },
					{ value: 'misura', label: _x( 'A width of my own', 'content width', 'emme-blocks' ) },
				] }
				onChange={ cambiaModo }
			/>

			{ modo === 'dodicesimi' && (
				<RangeControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'How many twelfths (out of 12)', 'emme-blocks' ) }
					help={ aiuto( __(
						'12 is the whole container, 6 is half of it, 4 a third. It is the same way of counting as the twelve column grid, but here it says how wide the content is inside this container, not how much room this block takes inside the one above.',
						'emme-blocks'
					) ) }
					value={ dodicesimiDa( attuale ) }
					min={ 1 }
					max={ 12 }
					step={ 1 }
					onChange={ ( quanti ) => onLarghezza( dodicesimi( quanti || 12 ) ) }
				/>
			) }

			{ modo === 'misura' && (
				<ControlloDimensione
					label={ _x( 'A width of my own', 'content width', 'emme-blocks' ) }
					help={ aiuto( __(
						'A fixed measure (1240px, 60rem) keeps the line of text the same length on every screen; a percentage (80%) grows and shrinks with the container.',
						'emme-blocks'
					) ) }
					unita={ UNITA.larghezza }
					value={ attuale }
					onChange={ ( misura ) => onLarghezza( misura ) }
				/>
			) }

			{ /*
			 * Dove sta il contenuto si mostra solo quando c'e' qualcosa da
			 * spostare: se e' largo come il contenitore, non si muove.
			 */ }
			{ modo !== 'come' && (
				<SelectControl
					__nextHasNoMarginBottom
					__next40pxDefaultSize
					label={ __( 'Where the content sits', 'emme-blocks' ) }
					value={ posizione || 'center' }
					options={ [
						{ value: 'start', label: __( 'On the left', 'emme-blocks' ) },
						{ value: 'center', label: __( 'In the middle', 'emme-blocks' ) },
						{ value: 'end', label: __( 'On the right', 'emme-blocks' ) },
					] }
					onChange={ ( scelto ) => onPosizione( scelto === 'center' ? '' : scelto ) }
				/>
			) }
		</>
	);
}
