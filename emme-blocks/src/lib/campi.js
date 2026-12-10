/**
 * I tipi di campo di un modulo, dal lato dell'editor.
 *
 * Il comportamento di ogni tipo sta in shared/campi.json, che legge anche il
 * PHP: una fonte sola, quindi il menu non puo' offrire un tipo che il sito
 * poi rifiuta. Qui ci sono solo i **nomi** che si leggono nel pannello, e
 * stanno qui e non nel JSON per una ragione precisa: una stringa da tradurre
 * dev'essere scritta per esteso dentro `__()`, altrimenti chi costruisce il
 * catalogo delle traduzioni non la trova e quella voce resta in inglese in
 * mezzo all'italiano, senza che nessuno segnali niente.
 *
 * Una prova in tests/prove-moduli.php fallisce se i due elenchi non
 * combaciano: un tipo nuovo nel JSON e senza nome qui comparirebbe nel menu
 * come una riga vuota.
 */

import { __ } from '@wordpress/i18n';

import libreria from '../../shared/campi.json' with { type: 'json' };

/**
 * Il nome di ogni tipo, nell'ordine in cui si mostrano.
 *
 * @return {Object} chiave del tipo => nome leggibile.
 */
export function nomiTipi() {
	return {
		testo: __( 'Single line', 'emme-blocks' ),
		email: __( 'Email address', 'emme-blocks' ),
		telefono: __( 'Phone number', 'emme-blocks' ),
		numero: __( 'Number', 'emme-blocks' ),
		url: __( 'Web address', 'emme-blocks' ),
		data: __( 'Date', 'emme-blocks' ),
		paragrafo: __( 'Long message', 'emme-blocks' ),
		tendina: __( 'Drop-down list', 'emme-blocks' ),
		scelta: __( 'One choice', 'emme-blocks' ),
		caselle: __( 'Several choices', 'emme-blocks' ),
		consenso: __( 'Consent tick', 'emme-blocks' ),
	};
}

/**
 * Il nome di ogni gruppo.
 *
 * @return {Object} chiave del gruppo => nome leggibile.
 */
export function nomiGruppi() {
	return {
		testo: __( 'Written answers', 'emme-blocks' ),
		scelta: __( 'Pick from a list', 'emme-blocks' ),
		speciali: __( 'Special', 'emme-blocks' ),
	};
}

/**
 * Che cosa cambia scegliendo un tipo invece di un altro.
 *
 * Serve perche' **sei tipi su undici sono una riga di testo** e a vederli si
 * somigliano: quello che cambia e' la tastiera che compare su un telefono,
 * il controllo che fa il browser prima di mandare, e quello che il sito
 * accetta. Senza questa riga nel pannello la differenza non si vede, e un
 * comportamento voluto che nessuno dichiara sembra un difetto.
 *
 * @return {Object} chiave del tipo => una riga che dice cosa fa.
 */
export function noteTipi() {
	return {
		testo: __( 'One line of writing, with no checks. For a name, a town, a subject.', 'emme-blocks' ),
		email: __( 'One line, but the browser checks it looks like an email address before sending, and a phone shows the keyboard with the @ on it.', 'emme-blocks' ),
		telefono: __( 'One line, and a phone shows the number keypad. The check is wide on purpose: numbers get written in ten different ways.', 'emme-blocks' ),
		numero: __( 'Figures only, with the little arrows to go up and down.', 'emme-blocks' ),
		url: __( 'One line, and the browser checks it looks like a web address.', 'emme-blocks' ),
		data: __( 'Opens the browser calendar, and what arrives is always a real date.', 'emme-blocks' ),
		paragrafo: __( 'A box several lines tall, which whoever writes can drag longer.', 'emme-blocks' ),
		tendina: __( 'A list that opens, one voice picked. Good from five choices up: it takes little room.', 'emme-blocks' ),
		scelta: __( 'All the choices on show, one picked. Good up to four or five: what can be chosen is read at a glance.', 'emme-blocks' ),
		caselle: __( 'All the choices on show, and more than one can be ticked.', 'emme-blocks' ),
		consenso: __( 'A single tick with the text beside it, where the link to the privacy notice goes. Only here a link is allowed in the label.', 'emme-blocks' ),
	};
}

/**
 * La nota di un tipo, se c'e'.
 *
 * @param {string} tipo Nome del tipo.
 * @return {string} La nota, oppure la stringa vuota.
 */
export function notaTipo( tipo ) {
	return noteTipi()[ tipo ] || '';
}

/**
 * Le voci del menu dei tipi, divise per gruppo.
 *
 * @return {Array} Le opzioni, con i gruppi.
 */
export function opzioniTipo() {
	const nomi = nomiTipi();
	const gruppi = nomiGruppi();
	const tipi = Object.entries( libreria.tipi || {} );

	const fuori = [];

	for ( const [ chiave, etichetta ] of Object.entries( gruppi ) ) {
		const dentro = tipi.filter( ( [ , voce ] ) => voce.gruppo === chiave );

		if ( ! dentro.length ) {
			continue;
		}

		fuori.push( {
			label: etichetta,
			options: dentro.map( ( [ nome ] ) => ( { value: nome, label: nomi[ nome ] || nome } ) ),
		} );
	}

	return fuori;
}

/**
 * Come si comporta un tipo: elemento, tipo HTML, se porta opzioni.
 *
 * @param {string} tipo Nome del tipo.
 * @return {Object} La descrizione, oppure quella del testo semplice.
 */
export function formaTipo( tipo ) {
	return libreria.tipi?.[ tipo ] || libreria.tipi?.testo || {};
}

/**
 * Dice se un tipo porta un elenco di opzioni.
 *
 * @param {string} tipo Nome del tipo.
 * @return {boolean} Vero per tendina, scelta singola e caselle.
 */
export function haOpzioni( tipo ) {
	return Boolean( formaTipo( tipo ).opzioni );
}

/**
 * Dice se un tipo accetta un testo grigio dentro al campo.
 *
 * @param {string} tipo Nome del tipo.
 * @return {boolean} Vero dove il segnaposto ha senso.
 */
export function haSegnaposto( tipo ) {
	return Boolean( formaTipo( tipo ).segnaposto );
}

/**
 * Le voci del menu «cosa chiede questo campo».
 *
 * Dichiararlo fa si' che il browser offra da solo quello che ha gia'
 * memorizzato: su un modulo con nome, cognome, indirizzo e citta' si passa da
 * sei caselle da riempire a una conferma sola.
 *
 * @return {Array} Le opzioni.
 */
export function opzioniAutocompletamento() {
	const nomi = {
		name: __( 'Full name', 'emme-blocks' ),
		'given-name': __( 'First name', 'emme-blocks' ),
		'family-name': __( 'Surname', 'emme-blocks' ),
		email: __( 'Email address', 'emme-blocks' ),
		tel: __( 'Phone number', 'emme-blocks' ),
		organization: __( 'Company', 'emme-blocks' ),
		'street-address': __( 'Street address', 'emme-blocks' ),
		'address-level2': __( 'Town or city', 'emme-blocks' ),
		'address-level1': __( 'Province or region', 'emme-blocks' ),
		'postal-code': __( 'Postcode', 'emme-blocks' ),
		'country-name': __( 'Country', 'emme-blocks' ),
		bday: __( 'Date of birth', 'emme-blocks' ),
		url: __( 'Website', 'emme-blocks' ),
	};

	const elenco = [ { value: '', label: __( 'Nothing in particular', 'emme-blocks' ) } ];

	for ( const chiave of libreria.autocompletamento || [] ) {
		elenco.push( { value: chiave, label: nomi[ chiave ] || chiave } );
	}

	return elenco;
}

/**
 * Riduce un testo a una chiave, come fa il PHP.
 *
 * I due devono dare lo stesso risultato: la chiave e' il nome con cui il
 * campo finisce nel database e nella posta.
 *
 * @param {string} testo Testo di partenza, di solito l'etichetta.
 * @return {string} La chiave.
 */
export function chiaveDa( testo ) {
	return String( testo || '' )
		.normalize( 'NFD' )
		.replace( /[\u0300-\u036f]/g, '' )
		.toLowerCase()
		.replace( /[^a-z0-9]+/g, '_' )
		.replace( /^_+|_+$/g, '' )
		.slice( 0, 40 );
}
