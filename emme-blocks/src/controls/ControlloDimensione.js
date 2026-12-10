/**
 * Una misura: il numero in una casella, l'unita' nella tendina accanto.
 *
 * PERCHE' COSI'
 *
 * Il 12/11/2026 Manuel ha scritto **500** nell'altezza minima di un
 * contenitore e non e' successo niente: in CSS un numero nudo non e' una
 * lunghezza, il browser scarta tutta la dichiarazione e non lo dice a
 * nessuno. Il primo rimedio attaccava `px` quando si usciva dal campo, ma era
 * un ripiego: lasciava sbagliare e poi correggeva di nascosto. Il suo
 * commento e' la specifica di questo file:
 *
 *   «Io sono un essere umano e, a differenza dei computer, gli esseri umani
 *   sbagliano moltissimo, ecco perche' ci servite voi. Se ho una casella in
 *   cui si deve scrivere un numero e dove ci si aspetta un'unita' di misura,
 *   suggerisco di proporre di default una unita' gia' impostata a fianco,
 *   modificabile da un piccolo menu a tendina con le unita' compatibili in
 *   quel punto.»
 *
 * Quindi: l'unita' si **vede prima** di scrivere, e le unita' offerte sono
 * solo quelle che hanno senso in quel punto. Per un bordo c'e' solo `px`,
 * perche' una percentuale su uno spessore non vuol dire niente.
 *
 * NON si usa `__experimentalUnitControl`, che e' esattamente questo comando
 * ma sperimentale: il progetto non usa API sperimentali (principio 2), e una
 * sperimentale puo' sparire con un aggiornamento portandosi dietro ogni
 * pannello.
 *
 * QUELLO CHE NON SI TOCCA
 *
 * Un valore che non e' «numero + unita'» non si puo' spezzare in due caselle:
 * `calc(100% - 2rem)`, `var(--qualcosa)`, `auto`, `min(50rem, 90vw)`. Per
 * quelli la tendina offre **«un'espressione»** e torna una casella di testo
 * libera, che e' l'unica cosa onesta da fare. Riconoscerli e' importante:
 * provare a spezzarli li romperebbe.
 */

import { BaseControl, SelectControl, TextControl } from '@wordpress/components';
import { __, _x } from '@wordpress/i18n';

import AiutoInfo from './AiutoInfo';
import { ESPRESSIONE, UNITA, spezza, unisci } from '../lib/misure';

/**
 * Che cos'e' ogni unita', detto in una frase intera.
 *
 * **Frasi intere, non pezzi.** Erano nate come pezzi - «volte il testo della
 * pagina» - e finivano incollati in coda alla spiegazione del campo: usciva
 * «Meglio le percentuali dei pixel. volte il testo della pagina», che non
 * vuol dire niente. Manuel, 12/11/2026: «questo testo non si capisce». Ogni
 * voce qui dentro deve reggersi **da sola**, perche' da sola si legge.
 *
 * Sta qui e non in `lib/misure.js` perche' e' una **scritta**, e le scritte
 * stanno dentro `__()` dentro al JavaScript: in un file di dati non le
 * raccoglie nessuno.
 *
 * Si legge chiamando la funzione, non da una costante: una costante si
 * calcola al caricamento del file, quando la traduzione puo' non essere
 * ancora arrivata.
 *
 * @return {Object} simbolo => la frase che lo spiega.
 */
function nomiUnita() {
	return {
		px: __( 'px are dots on the screen: a fixed size, the same everywhere.', 'emme-blocks' ),
		'%': __( '% is a share of the container: it grows and shrinks with it.', 'emme-blocks' ),
		em: __( 'em is a multiple of the text size of this block.', 'emme-blocks' ),
		rem: __( 'rem is a multiple of the text size of the page.', 'emme-blocks' ),
		vw: __( 'vw is a hundredth of the window width.', 'emme-blocks' ),
		vh: __( 'vh is a hundredth of the window height.', 'emme-blocks' ),
		ch: __( 'ch is the width of a zero in the font being used.', 'emme-blocks' ),
	};
}

/**
 * @param {Object}   props           Proprieta.
 * @param {string}   props.label     Etichetta del campo.
 * @param {string}   props.value     Valore attuale.
 * @param {Function} props.onChange  Chiamata al cambio.
 * @param {string[]} [props.unita]   Le unita' ammesse; la prima e' quella
 *                                   proposta. Vedi UNITA per i gruppi pronti.
 * @param {string}   [props.help]    Testo di aiuto.
 * @param {number}   [props.minimo]  Il numero piu' piccolo accettato.
 * @return {Element} Il campo.
 */
export default function ControlloDimensione( {
	label,
	value,
	onChange,
	unita: ammesse = UNITA.spazio,
	help,
	minimo,
} ) {
	const { numero, unita, libero } = spezza( value, ammesse );
	const nomi = nomiUnita();

	const opzioni = [
		...ammesse.map( ( simbolo ) => ( { value: simbolo, label: simbolo } ) ),
		{ value: ESPRESSIONE, label: _x( 'other', 'unit of measure', 'emme-blocks' ) },
	];

	/**
	 * Cambia l'unita' tenendo il numero che c'era.
	 *
	 * Passando a «un'espressione» il valore resta intatto: e' il momento in
	 * cui si vuole scrivere qualcosa di diverso, non perderlo. Tornando
	 * indietro da un'espressione si riparte puliti, perche' spezzare
	 * `calc(...)` in numero e unita' non si puo' fare.
	 *
	 * @param {string} scelta La nuova unita'.
	 */
	const cambiaUnita = ( scelta ) => {
		if ( ESPRESSIONE === scelta ) {
			return;
		}

		onChange( libero ? '' : unisci( numero, scelta ) );
	};

	/*
	 * La spiegazione non sta piu' sotto alla casella: sta dietro alla «i»
	 * accanto all'etichetta. Due ragioni, e la seconda non e' estetica.
	 *
	 * La prima: una didascalia di tre righe sotto a ogni misura, su un
	 * pannello con dieci misure, sono trenta righe di testo in mezzo ai campi.
	 *
	 * La seconda: era la didascalia a fare da **zeppa** sotto alla casella del
	 * numero, e a mandare la tendina dell'unita' piu' in basso di lei. Si
	 * vedeva nello scatto che Manuel ha mandato il 12/11/2026. Tolta di li',
	 * le due basi combaciano.
	 *
	 * Quando non c'e' un aiuto scritto a mano, la «i» dice almeno cosa vuol
	 * dire l'unita' scelta: «per cento del contenitore», «per cento
	 * dell'altezza della finestra».
	 */
	const spiegazione = libero
		? [ __( 'Anything CSS accepts: calc(), var(), auto, min().', 'emme-blocks' ) ]
		: [ help, nomi[ unita ] ].filter( Boolean );

	return (
		<div className="emme-misura">
			<div className="emme-misura__intestazione">
				<BaseControl.VisualLabel>{ label }</BaseControl.VisualLabel>
				<AiutoInfo testo={ spiegazione } />
			</div>

			<div className="emme-misura__riga">
				<div className="emme-misura__numero">
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ label }
						hideLabelFromVision
						type={ libero ? 'text' : 'number' }
						min={ libero ? undefined : minimo }
						value={ numero }
						onChange={ ( scritto ) =>
							onChange( libero ? scritto : unisci( scritto, unita ) )
						}
					/>
				</div>

				<div className="emme-misura__unita">
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ _x( 'Unit', 'unit of measure', 'emme-blocks' ) }
						hideLabelFromVision
						value={ unita }
						options={ opzioni }
						onChange={ cambiaUnita }
					/>
				</div>
			</div>
		</div>
	);
}

// Si riesporta per comodita' di chi usa il comando: i gruppi di unita' si
// prendono da qui, accanto al componente che li consuma.
export { UNITA };
