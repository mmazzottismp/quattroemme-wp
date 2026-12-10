/**
 * Spezzare e rimettere insieme una misura: numero da una parte, unita'
 * dall'altra.
 *
 * Sta qui e non dentro al comando per la stessa ragione per cui la decisione
 * sul contrasto sta in `lib/contrasto-blocco.js`: **questo pezzo si puo'
 * provare senza l'editor**. E va provato, perche' e' il punto in cui una
 * misura scritta da una persona diventa il valore che finisce nella pagina:
 * se si spezza male, il danno si vede al salvataggio e non mentre si guarda.
 *
 * Il disegno - la casella, la tendina, l'etichetta - sta in
 * `controls/ControlloDimensione.js`.
 */

/**
 * La voce che apre la casella libera.
 *
 * Non e' un'unita' CSS, e il valore e' scelto apposta perche' non possa mai
 * essere confuso con una.
 */
export const ESPRESSIONE = '__espressione';

/**
 * I gruppi di unita' gia' pronti, per non ripeterli in ogni pannello.
 *
 * La **prima di ogni elenco e' quella proposta** quando si comincia a
 * scrivere in una casella vuota, quindi l'ordine non e' decorativo.
 */
export const UNITA = {
	// Uno spessore di bordo: pixel e basta. Una percentuale su uno spessore
	// in CSS non esiste proprio, e offrirla sarebbe una bugia.
	spessore: [ 'px' ],

	// Un raggio: pixel, ma anche la percentuale, perche' «50%» e' il modo con
	// cui si fa un cerchio.
	raggio: [ 'px', '%', 'rem' ],

	// Una larghezza: la percentuale per prima, perche' su una larghezza e'
	// quasi sempre quella giusta.
	larghezza: [ '%', 'px', 'rem', 'vw' ],

	// Un'altezza: i pixel per primi, ma l'altezza della finestra e' il modo
	// con cui si fanno le aperture a tutto schermo.
	altezza: [ 'px', 'vh', '%', 'rem' ],

	// Una distanza o uno spazio.
	spazio: [ 'px', 'rem', 'em', '%' ],

	// La dimensione di un testo: mai i pixel per primi, perche' un testo in
	// pixel non segue le preferenze di chi legge.
	testo: [ 'rem', 'px', 'em', 'ch' ],
};

/**
 * Spezza una misura in numero e unita'.
 *
 * Quello che **non** si spezza conta quanto quello che si spezza:
 * `calc(100% - 2rem)`, `var(--x)`, `auto`, `min(50rem, 90vw)` tornano interi,
 * marcati come liberi. Provare a dividerli romperebbe il valore.
 *
 * @param {string}   valore  La misura scritta.
 * @param {string[]} ammesse Le unita' che questo campo accetta.
 * @return {{numero: string, unita: string, libero: boolean}} I pezzi.
 */
export function spezza( valore, ammesse ) {
	const elenco = Array.isArray( ammesse ) && ammesse.length ? ammesse : UNITA.spazio;
	const testo = String( valore ?? '' ).trim();

	if ( '' === testo ) {
		return { numero: '', unita: elenco[ 0 ], libero: false };
	}

	const pezzi = testo.match( /^(-?\d+(?:\.\d+)?)\s*([a-z%]*)$/i );

	if ( ! pezzi ) {
		return { numero: testo, unita: ESPRESSIONE, libero: true };
	}

	const [ , numero, unita ] = pezzi;

	// Un'unita' vera ma non ammessa in questo campo non si butta via in
	// silenzio: si mostra com'e', cosi' chi l'aveva scritta la ritrova.
	if ( '' !== unita && ! elenco.includes( unita ) ) {
		return { numero: testo, unita: ESPRESSIONE, libero: true };
	}

	return {
		numero,
		unita: '' === unita ? elenco[ 0 ] : unita,
		libero: false,
	};
}

/**
 * Rimette insieme numero e unita'.
 *
 * @param {string} numero Il numero.
 * @param {string} unita  L'unita'.
 * @return {string} La misura, oppure la stringa vuota.
 */
export function unisci( numero, unita ) {
	const pulito = String( numero ?? '' ).trim();

	if ( '' === pulito ) {
		return '';
	}

	// Lo zero non vuole unita': «0» e' valido ovunque e «0px» e' rumore.
	if ( '0' === pulito ) {
		return '0';
	}

	return pulito + unita;
}
