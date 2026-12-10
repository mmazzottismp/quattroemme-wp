/**
 * Il verdetto sul contrasto di un singolo blocco.
 *
 * Separato dal componente che lo mostra, per due motivi. Il primo e' che cosi'
 * si puo' provare senza avere l'editor acceso, e l'editor dei blocchi e'
 * proprio la parte che non si riesce a collaudare da riga di comando. Il
 * secondo e' che la decisione ("questo avviso serve o no") e il disegno
 * dell'avviso sono due lavori diversi, e vanno cambiati per motivi diversi.
 */

import { rapporto } from './contrasto.js';
import { risolviColore, PREFISSO_COLORE } from './preset.js';
import coppie from '../../shared/coppie-colore.json' with { type: 'json' };

/**
 * Serve un avviso su questo blocco?
 *
 * @param {Object}      style      Contenuto di emmeStyle.
 * @param {Array}       palette    I colori del tema, gia' normalizzati.
 * @param {string|null} sfondoSopra Lo sfondo del contenitore piu' vicino che
 *                                  ne ha uno, se questo blocco non ce l'ha.
 * @return {{misura: number, grande: boolean, testoDalTema: boolean,
 *          sfondoDalGenitore: boolean}|null}
 *         Il verdetto, oppure null quando non c'e' niente da dire.
 */
export function verdettoContrasto( style, palette, sfondoSopra = null ) {
	const sfondoScelto = style?.background?.color;
	const testoScelto = style?.typography?.color;

	/*
	 * QUANDO LO SFONDO NON E' DI QUESTO BLOCCO.
	 *
	 * Fino al 22/11/2026 qui si taceva e basta, e il buco era questo: un
	 * titolo bianco dentro a un contenitore bianco non lo segnalava nessuno.
	 * Il contenitore controlla la SUA coppia - il suo sfondo contro il testo
	 * del tema - e quella e' giusta; il bianco scelto sul figlio non l'ha
	 * mai visto.
	 *
	 * Si guarda allora il contenitore piu' vicino che uno sfondo ce l'ha, ma
	 * **solo se questo blocco ha scelto il colore del testo**. Se non ha
	 * scelto ne' l'uno ne' l'altro, la coppia e' esattamente quella che il
	 * contenitore controlla gia': ripetere l'avviso su ogni figlio vorrebbe
	 * dire dire sei volte la stessa cosa, e un avviso che grida al lupo si
	 * smette di leggere.
	 */
	if ( ! sfondoScelto && ( ! testoScelto || ! sfondoSopra ) ) {
		return null;
	}

	const sfondo = risolviColore( sfondoScelto || sfondoSopra, palette );

	// Quando il testo non e' stato scelto si usa quello predefinito del tema.
	// E' il caso piu' frequente — si cambia lo sfondo di una fascia e il testo
	// resta quello di sempre — ed e' proprio li' che nascono le fasce
	// illeggibili.
	const testoDalTema = ! testoScelto;
	const testo = testoDalTema
		? risolviColore( PREFISSO_COLORE + coppie.testo_predefinito, palette )
		: risolviColore( testoScelto, palette );

	const misura = rapporto( testo, sfondo );

	// Un gradiente, un colore con la trasparenza, uno slug che non esiste:
	// non si calcola e non si avvisa.
	if ( null === misura || misura >= coppie.soglie.aa ) {
		return null;
	}

	return {
		misura,
		// Sopra la soglia del testo grande l'avviso cambia tono: non e'
		// sbagliato in assoluto, e' sbagliato per il testo normale.
		grande: misura >= coppie.soglie.aa_grande,
		testoDalTema,
		// Chi legge l'avviso deve sapere dove andare a cambiare: su questo
		// blocco non c'e' nessuno sfondo da schiarire.
		sfondoDalGenitore: ! sfondoScelto,
	};
}
