/**
 * Il contrasto fra due colori, nell'editor.
 *
 * Gemello di inc/Contrasto.php: stessa formula, stessi numeri. Serve a
 * mostrare l'avviso mentre si sceglie un colore, invece di scoprire che una
 * sezione e' illeggibile quando il sito e' online.
 *
 * La formula e' quella delle WCAG 2.1 — luminanza relativa dei due colori e
 * loro rapporto:
 *
 *   https://www.w3.org/TR/WCAG21/#dfn-relative-luminance
 *   https://www.w3.org/TR/WCAG21/#dfn-contrast-ratio
 *
 * Il risultato va da 1 (due colori identici) a 21 (nero su bianco). La soglia
 * per il testo normale e' 4,5.
 */

/**
 * Da un colore esadecimale ai suoi tre canali.
 *
 * Restituisce null su tutto quello che non e' `#rgb` o `#rrggbb` — un
 * gradiente, un `rgba()`, una variabile CSS: su quelli il contrasto non si
 * calcola, e si tace invece di inventare.
 *
 * @param {string} colore Il colore.
 * @return {number[]|null} I tre canali da 0 a 255, oppure null.
 */
export function canali( colore ) {
	if ( typeof colore !== 'string' ) {
		return null;
	}

	let pulito = colore.trim().toLowerCase().replace( /^#/, '' );

	if ( /^[0-9a-f]{3}$/.test( pulito ) ) {
		pulito = pulito[ 0 ] + pulito[ 0 ] + pulito[ 1 ] + pulito[ 1 ] + pulito[ 2 ] + pulito[ 2 ];
	}

	if ( ! /^[0-9a-f]{6}$/.test( pulito ) ) {
		return null;
	}

	return [ 0, 2, 4 ].map( ( inizio ) => parseInt( pulito.substr( inizio, 2 ), 16 ) );
}

/**
 * La luminanza relativa: quanta luce manda davvero quel colore.
 *
 * @param {string} colore Il colore in esadecimale.
 * @return {number|null} Da 0 a 1, oppure null.
 */
export function luminanza( colore ) {
	const tre = canali( colore );

	if ( null === tre ) {
		return null;
	}

	// Lo schermo non e' lineare: questa curva annulla la correzione che gli
	// schermi applicano e riporta il valore alla luce vera.
	const lineari = tre.map( ( canale ) => {
		const frazione = canale / 255;

		return frazione <= 0.03928
			? frazione / 12.92
			: Math.pow( ( frazione + 0.055 ) / 1.055, 2.4 );
	} );

	// Il verde pesa sette volte il blu: l'occhio e' fatto cosi'.
	return 0.2126 * lineari[ 0 ] + 0.7152 * lineari[ 1 ] + 0.0722 * lineari[ 2 ];
}

/**
 * Il rapporto di contrasto fra due colori.
 *
 * @param {string} uno   Primo colore.
 * @param {string} altro Secondo colore.
 * @return {number|null} Da 1 a 21, oppure null se uno dei due non si capisce.
 */
export function rapporto( uno, altro ) {
	const a = luminanza( uno );
	const b = luminanza( altro );

	if ( null === a || null === b ) {
		return null;
	}

	return ( Math.max( a, b ) + 0.05 ) / ( Math.min( a, b ) + 0.05 );
}
