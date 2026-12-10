/**
 * Lettura e scrittura dei valori dentro emmeStyle.
 *
 * emmeStyle e' un oggetto annidato: "spacing.padding.mobile.top". Queste due
 * funzioni evitano di scrivere a mano la discesa fra i livelli ogni volta, e
 * soprattutto tengono pulita la struttura: quando un valore viene svuotato, la
 * chiave sparisce invece di restare li' come oggetto vuoto.
 *
 * Perche' importa: emmeStyle finisce nel contenuto della pagina. Meno roba
 * inutile ci resta, piu' e' leggibile e meno pesa su ogni pagina salvata.
 */

/**
 * Legge un valore.
 *
 * @param {Object}      style    Contenuto di emmeStyle.
 * @param {string}      percorso Percorso puntato, es. "spacing.padding".
 * @param {string|null} schermo  Schermo, oppure null per le proprieta non responsive.
 * @return {*} Il valore, oppure undefined.
 */
export function leggi( style, percorso, schermo = null ) {
	let corrente = style;

	for ( const chiave of percorso.split( '.' ) ) {
		if ( ! corrente || typeof corrente !== 'object' ) {
			return undefined;
		}
		corrente = corrente[ chiave ];
	}

	if ( schermo === null ) {
		return corrente;
	}

	if ( ! corrente || typeof corrente !== 'object' ) {
		return undefined;
	}

	return corrente[ schermo ];
}

/**
 * Dice se un valore conta come "vuoto", cioe' va tolto invece che scritto.
 *
 * Attenzione a false e a zero: sono valori veri. Solo undefined, null e la
 * stringa vuota significano "non impostato".
 *
 * @param {*} valore Valore da esaminare.
 * @return {boolean} Vero se va tolto.
 */
function eVuoto( valore ) {
	if ( valore === undefined || valore === null || valore === '' ) {
		return true;
	}

	if ( Array.isArray( valore ) ) {
		return valore.length === 0;
	}

	if ( typeof valore === 'object' ) {
		return Object.keys( valore ).length === 0;
	}

	return false;
}

/**
 * Scrive un valore e restituisce un emmeStyle nuovo, senza modificare quello vecchio.
 *
 * @param {Object}      style    Contenuto di emmeStyle.
 * @param {string}      percorso Percorso puntato.
 * @param {string|null} schermo  Schermo, oppure null.
 * @param {*}           valore   Nuovo valore. Vuoto significa "togli".
 * @return {Object} Il nuovo emmeStyle.
 */
export function scrivi( style, percorso, schermo, valore ) {
	const chiavi = percorso.split( '.' );

	if ( schermo !== null ) {
		chiavi.push( schermo );
	}

	// Se svuotando l'ultimo valore non resta niente, emmeStyle torna un oggetto vuoto.
	return scriviRicorsivo( style || {}, chiavi, valore ) || {};
}

/**
 * Scende di un livello alla volta, ricostruendo gli oggetti attraversati.
 *
 * @param {Object} nodo   Livello corrente.
 * @param {Array}  chiavi Chiavi ancora da attraversare.
 * @param {*}      valore Valore da scrivere in fondo.
 * @return {Object|undefined} Il nodo nuovo, o undefined se e rimasto vuoto.
 */
function scriviRicorsivo( nodo, chiavi, valore ) {
	const [ chiave, ...resto ] = chiavi;
	const copia = { ...nodo };

	if ( resto.length === 0 ) {
		if ( eVuoto( valore ) ) {
			delete copia[ chiave ];
		} else {
			copia[ chiave ] = valore;
		}
	} else {
		const figlio = scriviRicorsivo(
			typeof copia[ chiave ] === 'object' && copia[ chiave ] !== null ? copia[ chiave ] : {},
			resto,
			valore
		);

		if ( figlio === undefined ) {
			delete copia[ chiave ];
		} else {
			copia[ chiave ] = figlio;
		}
	}

	// Un livello rimasto senza niente dentro non si tiene.
	return Object.keys( copia ).length === 0 ? undefined : copia;
}
