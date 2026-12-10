/**
 * La libreria di icone, dal lato dell'editor.
 *
 * Il DISEGNO sta in shared/icone.json, che legge anche il PHP: una libreria
 * sola, quindi l'elenco nell'editor e quello che finisce nella pagina non
 * possono diventare due cose diverse. I NOMI stanno qui dentro `__()`: nel
 * file di dati non li trova chi raccoglie le stringhe da tradurre, e su un
 * sito in inglese resterebbero in italiano.
 *
 * **I nomi si leggono chiamando una funzione, non da una costante.** Una
 * costante si calcolerebbe appena il file viene caricato, e in quel momento
 * la traduzione puo' non essere ancora arrivata: resterebbe l'inglese per
 * tutta la sessione.
 *
 * Qui dentro ci sono solo i dati e le ricerche. Il disegno vero e proprio lo
 * costruisce il componente in controls/Icona.js.
 */

import { __ } from '@wordpress/i18n';

import libreria from '../../shared/icone.json' with { type: 'json' };

/**
 * Il nome di ogni icona.
 *
 * @return {Object} nome breve => nome leggibile.
 */
export function nomiIcone() {
	return {
		'arrow-left': __( 'Arrow left', 'emme-blocks' ),
		'arrow-right': __( 'Arrow right', 'emme-blocks' ),
		'audio-lines': __( 'Audio', 'emme-blocks' ),
		award: __( 'Award', 'emme-blocks' ),
		baby: __( 'Baby', 'emme-blocks' ),
		'book-open': __( 'Book', 'emme-blocks' ),
		'briefcase-business': __( 'Briefcase', 'emme-blocks' ),
		building: __( 'Building', 'emme-blocks' ),
		calendar: __( 'Calendar', 'emme-blocks' ),
		camera: __( 'Camera', 'emme-blocks' ),
		car: __( 'Car', 'emme-blocks' ),
		check: __( 'Tick', 'emme-blocks' ),
		'chevron-down': __( 'Chevron down', 'emme-blocks' ),
		'chevron-right': __( 'Chevron right', 'emme-blocks' ),
		'circle-check': __( 'Tick in a circle', 'emme-blocks' ),
		'clipboard-check': __( 'Checklist', 'emme-blocks' ),
		clock: __( 'Time', 'emme-blocks' ),
		'credit-card': __( 'Payment', 'emme-blocks' ),
		'door-open': __( 'Open door', 'emme-blocks' ),
		download: __( 'Download', 'emme-blocks' ),
		euro: __( 'Euro', 'emme-blocks' ),
		'external-link': __( 'External link', 'emme-blocks' ),
		'file-text': __( 'Document', 'emme-blocks' ),
		flower: __( 'Flower', 'emme-blocks' ),
		folder: __( 'Folder', 'emme-blocks' ),
		globe: __( 'World', 'emme-blocks' ),
		'graduation-cap': __( 'Training', 'emme-blocks' ),
		hammer: __( 'Hammer', 'emme-blocks' ),
		'hard-hat': __( 'Building site', 'emme-blocks' ),
		heart: __( 'Heart', 'emme-blocks' ),
		house: __( 'Home', 'emme-blocks' ),
		image: __( 'Image', 'emme-blocks' ),
		info: __( 'Information', 'emme-blocks' ),
		key: __( 'Key', 'emme-blocks' ),
		leaf: __( 'Leaf', 'emme-blocks' ),
		lightbulb: __( 'Idea', 'emme-blocks' ),
		lock: __( 'Padlock', 'emme-blocks' ),
		mail: __( 'Email', 'emme-blocks' ),
		'map-pin': __( 'Address', 'emme-blocks' ),
		menu: __( 'Menu', 'emme-blocks' ),
		'message-circle': __( 'Message', 'emme-blocks' ),
		minus: __( 'Minus', 'emme-blocks' ),
		music: __( 'Music', 'emme-blocks' ),
		phone: __( 'Phone', 'emme-blocks' ),
		play: __( 'Play', 'emme-blocks' ),
		plus: __( 'Plus', 'emme-blocks' ),
		quote: __( 'Quote', 'emme-blocks' ),
		recycle: __( 'Recycling', 'emme-blocks' ),
		ruler: __( 'Measure', 'emme-blocks' ),
		search: __( 'Search', 'emme-blocks' ),
		send: __( 'Send', 'emme-blocks' ),
		settings: __( 'Settings', 'emme-blocks' ),
		'shield-check': __( 'Guarantee', 'emme-blocks' ),
		'shopping-bag': __( 'Shopping', 'emme-blocks' ),
		star: __( 'Star', 'emme-blocks' ),
		sun: __( 'Sun', 'emme-blocks' ),
		target: __( 'Goal', 'emme-blocks' ),
		'thumbs-up': __( 'Thumbs up', 'emme-blocks' ),
		'tree-pine': __( 'Tree', 'emme-blocks' ),
		truck: __( 'Delivery', 'emme-blocks' ),
		user: __( 'Person', 'emme-blocks' ),
		users: __( 'Group', 'emme-blocks' ),
		video: __( 'Video', 'emme-blocks' ),
		x: __( 'Close', 'emme-blocks' ),
	};
}

/**
 * Il nome di ogni gruppo.
 *
 * @return {Object} chiave => nome leggibile.
 */
export function nomiGruppiIcona() {
	return {
		contatti: __( 'Contact', 'emme-blocks' ),
		azioni: __( 'Actions and arrows', 'emme-blocks' ),
		fiducia: __( 'Trust and quality', 'emme-blocks' ),
		persone: __( 'People', 'emme-blocks' ),
		luoghi: __( 'Places and building', 'emme-blocks' ),
		natura: __( 'Nature', 'emme-blocks' ),
		documenti: __( 'Documents', 'emme-blocks' ),
		media: __( 'Media', 'emme-blocks' ),
		commercio: __( 'Commerce', 'emme-blocks' ),
		varie: __( 'Various', 'emme-blocks' ),
	};
}

/**
 * Le icone, nella forma che serve all'elenco: un array invece di un oggetto.
 *
 * Senza il nome: quello si chiede a `nomeIcona()` al momento di mostrarlo.
 *
 * @type {Array<{slug: string, gruppo: string, corpo: string}>}
 */
export const ICONE = Object.entries( libreria.icone || {} ).map( ( [ slug, voce ] ) => ( {
	slug,
	gruppo: voce.gruppo || 'varie',
	corpo: voce.corpo || '',
} ) );

/**
 * Le chiavi dei gruppi, nell'ordine in cui vanno mostrati.
 *
 * @type {string[]}
 */
export const GRUPPI = Array.isArray( libreria._gruppi ) ? libreria._gruppi : [];

/**
 * Il disegno di un'icona, cioe' quello che sta dentro il tag svg.
 *
 * @param {string} slug Nome breve dell'icona.
 * @return {string} Il disegno, oppure la stringa vuota se non esiste.
 */
export function corpoIcona( slug ) {
	return libreria.icone?.[ slug ]?.corpo || '';
}

/**
 * Il nome leggibile di un'icona.
 *
 * @param {string} slug Nome breve dell'icona.
 * @return {string} Il nome, oppure la stringa vuota.
 */
export function nomeIcona( slug ) {
	return nomiIcone()[ slug ] || '';
}

/**
 * Il nome leggibile di un gruppo.
 *
 * @param {string} chiave Chiave del gruppo.
 * @return {string} Il nome, oppure la chiave stessa.
 */
export function nomeGruppoIcona( chiave ) {
	return nomiGruppiIcona()[ chiave ] || chiave;
}

/**
 * I segni che NFD stacca dalle lettere accentate: e la combinazione
 * che trasforma "a" con accento in "a" piu il segno, e qui si butta il segno.
 *
 * Si costruisce da una stringa invece che scriverla come espressione regolare
 * perche cosi nel sorgente restano caratteri normali, leggibili ovunque.
 */
const SEGNI_DIACRITICI = new RegExp( '[\u0300-\u036f]', 'g' );

/**
 * Toglie gli accenti e la differenza fra maiuscole e minuscole.
 *
 * Serve perche' chi cerca "qualita" deve trovare "Garanzie e qualita" anche
 * scrivendolo senza accento, e viceversa.
 *
 * @param {string} testo Testo da appiattire.
 * @return {string} Testo confrontabile.
 */
function appiattisci( testo ) {
	return String( testo )
		.normalize( 'NFD' )
		.replace( SEGNI_DIACRITICI, '' )
		.toLowerCase()
		.trim();
}

/**
 * Cerca fra le icone per nome, per gruppo o per nome breve.
 *
 * Il nome su cui si cerca e' quello **tradotto**, cioe' quello che si vede:
 * chi cerca «freccia» su un sito italiano deve trovarla, e chi cerca «arrow»
 * su un sito inglese pure. Il nome breve resta cercabile in tutti e due i
 * casi, perche' quello non cambia mai.
 *
 * @param {string} testo Quello che e' stato scritto nella casella di ricerca.
 * @return {Array} Le icone che corrispondono. Tutte, se la ricerca e' vuota.
 */
export function cercaIcone( testo ) {
	const cercato = appiattisci( testo );

	if ( '' === cercato ) {
		return ICONE;
	}

	const nomi = nomiIcone();
	const etichette = nomiGruppiIcona();

	return ICONE.filter( ( icona ) => {
		const dove = [ nomi[ icona.slug ] || '', icona.slug, etichette[ icona.gruppo ] || icona.gruppo ];

		return dove.some( ( campo ) => appiattisci( campo ).includes( cercato ) );
	} );
}

/**
 * Raggruppa un elenco di icone, saltando i gruppi rimasti senza niente.
 *
 * @param {Array} elenco Icone da raggruppare.
 * @return {Array<{chiave: string, etichetta: string, icone: Array}>} I gruppi pieni.
 */
export function perGruppo( elenco ) {
	return GRUPPI.map( ( chiave ) => ( {
		chiave,
		etichetta: nomeGruppoIcona( chiave ),
		icone: elenco.filter( ( icona ) => icona.gruppo === chiave ),
	} ) ).filter( ( gruppo ) => gruppo.icone.length > 0 );
}
