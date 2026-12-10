/**
 * I punti di rottura, come li conosce l'editor.
 *
 * Il valore vero sta in PHP, dove si puo' cambiare con un filtro: il plugin lo
 * consegna all'editor in una variabile. Se per qualche motivo non arrivasse,
 * qui ci sono i valori concordati il 04/11/2026, che restano gli stessi di
 * quelli scritti nel generatore PHP.
 *
 * Non si cambiano da una parte sola: un punto di rottura diverso fra editor e
 * sito significa un'anteprima che mente.
 */

const PREDEFINITI = { tablet: 1024, mobile: 767 };

/**
 * @return {{tablet: number, mobile: number}} Le larghezze massime, in pixel.
 */
export function breakpoints() {
	const daPhp = typeof window !== 'undefined' ? window.emmeBreakpoints : null;

	if ( ! daPhp || typeof daPhp !== 'object' ) {
		return PREDEFINITI;
	}

	return {
		tablet: parseInt( daPhp.tablet, 10 ) || PREDEFINITI.tablet,
		mobile: parseInt( daPhp.mobile, 10 ) || PREDEFINITI.mobile,
	};
}
