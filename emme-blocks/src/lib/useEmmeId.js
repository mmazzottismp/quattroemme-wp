/**
 * Assegna a ogni blocco un identificativo unico e stabile.
 *
 * Serve perche' le regole CSS di un blocco si agganciano alla classe
 * emme-b-<identificativo>: se due blocchi avessero lo stesso identificativo,
 * si ruberebbero gli stili a vicenda.
 *
 * Il caso che rompe tutto e' la duplicazione: quando si copia un blocco,
 * WordPress copia anche i suoi attributi, quindi anche l'identificativo. Qui lo
 * si intercetta: ogni identificativo viene "rivendicato" dal blocco che lo usa,
 * e chi lo trova gia' rivendicato da un altro se ne genera uno nuovo.
 *
 * La memoria dura quanto la sessione dell'editor, ed e' sufficiente: alla
 * riapertura gli identificativi salvati sono gia' tutti diversi fra loro.
 */

import { useEffect } from '@wordpress/element';

/**
 * Chi ha rivendicato quale identificativo, in questa sessione dell'editor.
 *
 * @type {Map<string, string>} identificativo -> clientId del blocco
 */
const rivendicati = new Map();

/**
 * Genera un identificativo nuovo: sei caratteri fra lettere minuscole e cifre.
 *
 * @return {string} L'identificativo.
 */
function generaId() {
	let id = '';

	while ( id.length < 6 ) {
		id += Math.random().toString( 36 ).slice( 2 );
	}

	return id.slice( 0, 6 );
}

/**
 * Garantisce che il blocco abbia un identificativo suo.
 *
 * @param {string}   emmeId        Identificativo attuale, eventualmente vuoto.
 * @param {string}   clientId      Identificativo interno del blocco nell'editor.
 * @param {Function} setAttributes Funzione per salvare gli attributi.
 */
export function useEmmeId( emmeId, clientId, setAttributes ) {
	useEffect( () => {
		// Gia' a posto: o non lo rivendica nessuno, o lo rivendica questo blocco.
		if ( emmeId && ( ! rivendicati.has( emmeId ) || rivendicati.get( emmeId ) === clientId ) ) {
			rivendicati.set( emmeId, clientId );
			return;
		}

		// Manca, oppure appartiene a un altro blocco: se ne genera uno nuovo.
		let nuovo = generaId();

		while ( rivendicati.has( nuovo ) ) {
			nuovo = generaId();
		}

		rivendicati.set( nuovo, clientId );
		setAttributes( { emmeId: nuovo } );
	}, [ emmeId, clientId, setAttributes ] );
}
