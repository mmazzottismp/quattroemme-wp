/**
 * I limiti del carosello, uguali nell'editor e sul sito.
 *
 * Il gemello in PHP sta in render.php: una prova confronta i due elenchi,
 * perche' un limite diverso fra editor e sito vuol dire un comando che
 * nell'editor si puo' spingere e in pagina viene buttato via in silenzio.
 */

import { classeBlocco } from '../../lib/classe.js';

export const LIMITI = {
	larghezza: { predefinito: 60, minimo: 25, massimo: 100 },
	passo: { predefinito: 62, minimo: 0, massimo: 200 },
	profondita: { predefinito: 180, minimo: 0, massimo: 600 },
	giro: { predefinito: 25, minimo: 0, massimo: 60 },
	visibili: { predefinito: 2, minimo: 1, massimo: 4 },
	durata: { predefinito: 500, minimo: 150, massimo: 1500 },
	intervallo: { predefinito: 5000, minimo: 2000, massimo: 12000 },
};

/**
 * Le classi del carosello.
 *
 * @param {string} emmeId Identificativo del blocco.
 * @return {string} Le classi, separate da uno spazio.
 */
export function classiCarosello( emmeId ) {
	return [ 'emme-car', classeBlocco( emmeId ) ].filter( Boolean ).join( ' ' );
}

/**
 * Un numero riportato dentro i limiti.
 *
 * Fuori scala si torna al valore predefinito invece di tagliare, come fa il
 * generatore CSS: un valore assurdo e' quasi sempre un errore, e indovinare
 * cosa intendesse e' peggio che ignorarlo.
 *
 * @param {string} quale  Nome del limite.
 * @param {*}      valore Valore grezzo.
 * @return {number} Il numero da usare.
 */
export function neiLimiti( quale, valore ) {
	const limite = LIMITI[ quale ];

	if ( ! limite ) {
		return 0;
	}

	const numero = Number( valore );

	if ( ! Number.isFinite( numero ) || numero < limite.minimo || numero > limite.massimo ) {
		return limite.predefinito;
	}

	return numero;
}
