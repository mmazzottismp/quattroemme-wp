/**
 * Riconosce i blocchi che dentro hanno qualcosa su cui si clicca.
 *
 * A COSA SERVE
 *
 * Un contenitore puo' diventare lui stesso un collegamento: tutta la scheda
 * si clicca, com'e' su quasi tutti i siti curati. L'HTML pero' vieta un
 * collegamento dentro a un collegamento, e quando succede il browser **non
 * da' nessun errore**: spezza l'annidamento da solo, e la scheda si disfa
 * visibilmente. Difetto muto, dei peggiori.
 *
 * Qui si riconosce la situazione mentre si compone, cosi' l'avviso arriva
 * prima e non dopo.
 *
 * PERCHE' DUE CONTROLLI E NON UNO
 *
 * Un elenco di nomi di blocchi invecchia: il blocco numero diciotto non ci
 * sara', e nessuno se ne accorgera'. E soprattutto un elenco di nomi non
 * vede il caso piu' comune di tutti - **un collegamento scritto dentro a un
 * paragrafo**, che non e' un blocco e non ha un nome.
 *
 * Quindi si guarda anche il contenuto: qualunque attributo di testo che
 * contenga un `<a` e' un collegamento, da qualunque blocco venga, anche da
 * uno che non conosciamo.
 */

/**
 * I blocchi che producono sempre qualcosa di cliccabile.
 *
 * Il valore e' una funzione che riceve gli attributi: per qualcuno la
 * risposta dipende da come e' stato impostato - un'immagine e' cliccabile
 * solo se le hanno dato un indirizzo o acceso la lightbox, e sono la cosa
 * piu' comune dentro a una scheda, quindi avvisare sempre sarebbe solo
 * rumore.
 */
const INTERATTIVI = {
	// I nostri.
	'emme/button': () => true,
	'emme/campo': () => true,
	'emme/modulo': () => true,
	'emme/carosello': () => true,
	'emme/fisarmonica': () => true,
	'emme/fisarmonica-voce': () => true,
	'emme/schede': () => true,
	'emme/schede-voce': () => true,
	'emme/mazzo': () => true,
	// Si gira con un clic o col tabulatore: dentro a un collegamento il clic
	// porterebbe via invece di girarla.
	'emme/flip': () => true,
	'emme/image': ( attributi ) => !! attributi?.href || !! attributi?.lightbox,
	'emme/container': ( attributi ) => !! attributi?.href,

	// Quelli del nucleo che si incontrano davvero dentro a una scheda.
	'core/button': () => true,
	'core/buttons': () => true,
	'core/navigation': () => true,
	'core/search': () => true,
	'core/file': () => true,
	'core/details': () => true,
	'core/video': () => true,
	'core/audio': () => true,
	'core/image': ( attributi ) => !! attributi?.href || !! attributi?.linkDestination,
};

/**
 * Se fra gli attributi di un blocco c'e' del testo con dentro un collegamento.
 *
 * @param {Object} attributi Attributi del blocco.
 * @return {boolean} Vero se ne trova almeno uno.
 */
function haUnCollegamentoNelTesto( attributi ) {
	if ( ! attributi || typeof attributi !== 'object' ) {
		return false;
	}

	return Object.values( attributi ).some(
		( valore ) => typeof valore === 'string' && /<a[\s>]/i.test( valore )
	);
}

/**
 * Cerca, scendendo, il primo blocco cliccabile.
 *
 * @param {Array} blocchi Blocchi da esaminare, con i loro innerBlocks.
 * @return {string|null} Il nome del blocco trovato, o null.
 */
export function primoInterattivo( blocchi ) {
	if ( ! Array.isArray( blocchi ) ) {
		return null;
	}

	for ( const blocco of blocchi ) {
		const quando = INTERATTIVI[ blocco?.name ];

		if ( quando && quando( blocco.attributes ) ) {
			return blocco.name;
		}

		if ( haUnCollegamentoNelTesto( blocco?.attributes ) ) {
			return blocco.name;
		}

		const dentro = primoInterattivo( blocco?.innerBlocks );

		if ( dentro ) {
			return dentro;
		}
	}

	return null;
}
