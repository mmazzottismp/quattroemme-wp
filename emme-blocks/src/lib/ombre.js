/**
 * Spezzare e rimettere insieme un'ombra.
 *
 * PERCHE' ESISTE QUESTO FILE
 *
 * Un'ombra, in CSS, e' una riga sola in cui stanno attaccate quattro cose
 * diverse: di quanto si sposta di lato, di quanto si sposta in basso, quanto
 * sfuma, e di che colore e'. Scritta tutta insieme e' comoda per il browser e
 * illeggibile per chi compone una pagina: il 12/11/2026 Manuel ha aperto il
 * campo «Alone dietro al testo» e ha chiesto «non ha una dimensione, un
 * colore, cosa devo impostare qui?». Era una casella di testo libera, e per
 * riempirla bisognava sapere a memoria la sintassi del CSS.
 *
 * Qui sta la parte che si puo' provare senza l'editor: **dalla riga ai
 * pezzi** e **dai pezzi alla riga**. Il disegno - le caselle, la tavolozza -
 * sta in `controls/ControlloOmbra.js`.
 *
 * Stessa divisione, e stessa ragione, di `lib/misure.js`.
 *
 * QUELLO CHE NON SI SPEZZA
 *
 * Il CSS permette **piu' ombre separate da virgola**, e permette di scrivere
 * i pezzi con dentro `calc()`, `var()`, `rgba()`. Quello che non si riesce a
 * dividere in modo sicuro non si tocca: torna intero, marcato come libero, e
 * il comando mostra la casella di testo. Provare a spezzarlo lo romperebbe, e
 * lo romperebbe al salvataggio, cioe' quando chi compone guarda il risultato
 * e non il valore.
 */

/**
 * Un'ombra vuota: tutti i pezzi a vuoto.
 *
 * Si ricopia invece di esportarla, cosi' nessuno puo' modificarla per sbaglio
 * da fuori.
 *
 * @return {Object} I cinque pezzi, tutti vuoti.
 */
function vuota() {
	return {
		orizzontale: '',
		verticale: '',
		sfumatura: '',
		estensione: '',
		colore: '',
	};
}

/**
 * Le funzioni CSS che danno una lunghezza.
 *
 * Servono a decidere se un pezzo come `calc(1rem + 2px)` e' una distanza o un
 * colore: a guardarlo non si capisce, e indovinare vorrebbe dire mettere una
 * distanza nella casella del colore.
 */
const FUNZIONI_LUNGHEZZA = [ 'calc(', 'min(', 'max(', 'clamp(' ];

/**
 * Un numero con l'unita' attaccata: `12px`, `-2rem`, `0`, `.5em`.
 */
const LUNGHEZZA = /^-?(?:\d+\.?\d*|\.\d+)[a-z%]*$/i;

/**
 * Taglia una riga in pezzi, rispettando le parentesi.
 *
 * Gli spazi dentro a `rgba(0, 0, 0, .3)` non sono separatori: dentro alle
 * parentesi il valore e' uno solo. Per questo non basta uno `split`.
 *
 * @param {string} testo La riga.
 * @return {string[]|null} I pezzi, oppure null se c'e' una virgola fuori
 *                         dalle parentesi, cioe' se le ombre sono piu' di una.
 */
function taglia( testo ) {
	const pezzi = [];
	let corrente = '';
	let profondita = 0;

	for ( const carattere of testo ) {
		if ( '(' === carattere ) {
			profondita++;
		} else if ( ')' === carattere ) {
			profondita--;

			if ( profondita < 0 ) {
				return null;
			}
		} else if ( ',' === carattere && 0 === profondita ) {
			// Piu' ombre separate da virgola: non si spezzano.
			return null;
		}

		if ( /\s/.test( carattere ) && 0 === profondita ) {
			if ( '' !== corrente ) {
				pezzi.push( corrente );
				corrente = '';
			}

			continue;
		}

		corrente += carattere;
	}

	if ( '' !== corrente ) {
		pezzi.push( corrente );
	}

	return 0 === profondita ? pezzi : null;
}

/**
 * Dice se un pezzo e' una distanza.
 *
 * @param {string} pezzo Il pezzo.
 * @return {boolean} Vero se e' una distanza.
 */
function eUnaLunghezza( pezzo ) {
	const basso = pezzo.toLowerCase();

	return LUNGHEZZA.test( pezzo ) || FUNZIONI_LUNGHEZZA.some( ( f ) => basso.startsWith( f ) );
}

/**
 * Spezza un'ombra nei suoi pezzi.
 *
 * L'ordine in cui sono scritti non conta: il CSS accetta il colore prima o
 * dopo le distanze, e qui si accettano tutti e due. Rimettendola insieme il
 * colore finisce sempre in fondo, che e' la forma piu' diffusa.
 *
 * @param {string}  valore              L'ombra scritta.
 * @param {Object}  [opzioni]           Opzioni.
 * @param {boolean} [opzioni.estensione] Se questo campo accetta anche
 *                                       l'estensione, cioe' di quanto l'ombra
 *                                       cresce oltre al blocco. L'ombra di un
 *                                       testo non ce l'ha; quella di un
 *                                       riquadro si'.
 * @return {{orizzontale: string, verticale: string, sfumatura: string, estensione: string, colore: string, libero: boolean, valore: string}}
 *         I pezzi. Con `libero` vero sono tutti vuoti e il valore intero sta
 *         in `valore`.
 */
export function spezzaOmbra( valore, { estensione = false } = {} ) {
	const testo = String( valore ?? '' ).trim();

	if ( '' === testo ) {
		return { ...vuota(), libero: false, valore: '' };
	}

	const libera = { ...vuota(), libero: true, valore: testo };
	const pezzi = taglia( testo );

	if ( ! pezzi ) {
		return libera;
	}

	const lunghezze = [];
	let colore = '';

	for ( const pezzo of pezzi ) {
		if ( eUnaLunghezza( pezzo ) ) {
			lunghezze.push( pezzo );
			continue;
		}

		// `inset` esiste nelle ombre dei riquadri e qui non si offre: invece
		// di buttarlo via, si lascia la riga com'e'.
		if ( 'inset' === pezzo.toLowerCase() || '' !== colore ) {
			return libera;
		}

		colore = pezzo;
	}

	const quante = estensione ? 4 : 3;

	// Meno di due distanze non e' un'ombra valida, piu' di quante ne accetta
	// questo campo nemmeno: in tutti e due i casi la riga resta intera.
	if ( lunghezze.length < 2 || lunghezze.length > quante ) {
		return libera;
	}

	return {
		orizzontale: lunghezze[ 0 ],
		verticale: lunghezze[ 1 ],
		sfumatura: lunghezze[ 2 ] || '',
		estensione: estensione ? lunghezze[ 3 ] || '' : '',
		colore,
		libero: false,
		valore: testo,
	};
}

/**
 * Rimette insieme i pezzi.
 *
 * Le due distanze mancanti diventano zero invece di sparire: un'ombra senza
 * le prime due distanze non e' valida, e il browser la butterebbe via tutta
 * senza dirlo a nessuno. E' lo stesso difetto silenzioso del numero senza
 * unita' di misura.
 *
 * @param {Object}  pezzi               I pezzi.
 * @param {Object}  [opzioni]           Opzioni.
 * @param {boolean} [opzioni.estensione] Se tenere conto dell'estensione.
 * @return {string} L'ombra, oppure la stringa vuota.
 */
export function unisciOmbra( pezzi, { estensione = false } = {} ) {
	const pulisci = ( pezzo ) => String( pezzo ?? '' ).trim();

	const x = pulisci( pezzi?.orizzontale );
	const y = pulisci( pezzi?.verticale );
	const sfumatura = pulisci( pezzi?.sfumatura );
	const cresce = estensione ? pulisci( pezzi?.estensione ) : '';
	const colore = pulisci( pezzi?.colore );

	if ( '' === x && '' === y && '' === sfumatura && '' === cresce && '' === colore ) {
		return '';
	}

	const righe = [ '' === x ? '0' : x, '' === y ? '0' : y ];

	// L'estensione sta dopo la sfumatura e non si puo' scrivere senza di lei.
	if ( '' !== sfumatura || '' !== cresce ) {
		righe.push( '' === sfumatura ? '0' : sfumatura );
	}

	if ( '' !== cresce ) {
		righe.push( cresce );
	}

	if ( '' !== colore ) {
		righe.push( colore );
	}

	return righe.join( ' ' );
}
