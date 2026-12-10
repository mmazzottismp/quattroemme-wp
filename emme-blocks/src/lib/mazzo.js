/**
 * Dove finisce ogni carta del mazzo: la meta' in JavaScript.
 *
 * La gemella e' `inc/Mazzo.php`, e li' c'e' il perche' di tutto questo: il
 * conto si fa due volte - una per la pagina, una per l'anteprima - e se i due
 * conti non coincidono l'anteprima mente.
 *
 * Una tabella di casi in `tests/casi-mazzo.json` controlla tutte e due contro
 * gli stessi numeri attesi.
 */

import { classeBlocco } from './classe.js';

/**
 * Come si dispongono le carte attorno a quella centrale.
 *
 * La prima e' quella di partenza: chi scrive una disposizione sconosciuta si
 * ritrova questa, non una pagina rotta.
 */
export const DISPOSIZIONI = [ 'cerchio', 'ventaglio', 'sparse' ];

/**
 * Come stanno girate le carte quando sono aperte.
 */
export const GIRATE = [ 'storte', 'dritte' ];

/**
 * Cosa apre il mazzo.
 */
export const APERTURE = [ 'passaggio', 'clic' ];

/**
 * Le curve del tempo ammesse per il volo.
 *
 * Sono le stesse quattro delle animazioni di comparsa - la prima e' quella
 * di partenza.
 */
export const CURVE = [
	'cubic-bezier(0.34, 1.3, 0.64, 1)',
	'cubic-bezier(0.42, 0, 0.58, 1)',
	'linear',
	'ease-out',
];

/** Quanto si possono allontanare le carte, in pixel. */
export const DISTANZA_MINIMA = 40;
export const DISTANZA_MASSIMA = 600;

/**
 * Di quanto si allontanano, se nessuno lo dice.
 *
 * E' piu' della larghezza di una carta, e non per caso: a una distanza
 * minore, la carta a destra finisce sotto a quella centrale e il suo titolo
 * non si legge piu'. Vedi `inc/Mazzo.php`.
 */
export const DISTANZA_PREDEFINITA = 240;

/** Di quanto possono essere storte, in gradi. */
export const ANGOLO_MASSIMO = 45;

/** Quanto puo' durare il volo, in millesimi di secondo. */
export const TEMPO_MASSIMO = 2000;

/** Quanto sporgono le carte da sotto a quella centrale, da ferme. */
export const QUOTA_RIPOSO = 0.08;

/** L'arco su cui si apre il ventaglio, in gradi. */
export const ARCO_VENTAGLIO = 150;

/**
 * Riporta un valore dentro al suo elenco.
 *
 * @param {*}        valore Quello che c'e' scritto nel blocco.
 * @param {string[]} elenco I valori ammessi.
 * @return {string} Il valore, oppure il primo dell'elenco.
 */
export function dentro( valore, elenco ) {
	return elenco.includes( valore ) ? valore : elenco[ 0 ];
}

/**
 * Arrotonda allo stesso modo in PHP e in JavaScript.
 *
 * Non si usa `Math.round`: arrotonda i mezzi verso l'alto (-2.5 diventa -2)
 * mentre `round()` del PHP li allontana dallo zero (-2.5 diventa -3). Una
 * carta su un confine finirebbe in due posti diversi.
 *
 * @param {number} valore Il numero da arrotondare.
 * @return {number} Il numero intero.
 */
export function arrotonda( valore ) {
	return Math.floor( valore + 0.5 );
}

/**
 * Un numero riportato fra due estremi.
 *
 * @param {*}      valore      Quello che c'e' scritto nel blocco.
 * @param {number} minimo      Il piu' piccolo accettato.
 * @param {number} massimo     Il piu' grande accettato.
 * @param {number} quandoManca Il valore da usare se non c'e' niente.
 * @return {number} Un numero intero dentro ai limiti.
 */
export function numero( valore, minimo, massimo, quandoManca ) {
	// Gli stessi rifiuti di `is_numeric()` del PHP: niente, vuoto, un si'/no.
	// Senza l'ultimo, `true` qui varrebbe 1 e in PHP niente.
	if ( null === valore || undefined === valore || '' === valore || 'boolean' === typeof valore ) {
		return quandoManca;
	}

	const n = Number( valore );

	if ( ! Number.isFinite( n ) ) {
		return quandoManca;
	}

	return Math.max( minimo, Math.min( massimo, arrotonda( n ) ) );
}

/**
 * Un numero fra zero e uno, sempre lo stesso per lo stesso indice.
 *
 * Tutto a numeri interi su 32 bit, con `Math.imul`: e' quello che fa dare lo
 * stesso risultato al PHP, cifra per cifra. Vedi `inc/Mazzo.php`.
 *
 * @param {number} indice Il numero della carta.
 * @param {number} seme   A cosa serve il numero: distanza, angolo, rotazione.
 * @return {number} Un numero da 0 compreso a 1 escluso.
 */
export function caso( indice, seme ) {
	let h = ( Math.imul( indice + 1, 2654435761 ) + Math.imul( seme, 2246822519 ) ) >>> 0;

	h = ( h ^ ( h >>> 15 ) ) >>> 0;
	h = Math.imul( h, 2246822519 ) >>> 0;
	h = ( h ^ ( h >>> 13 ) ) >>> 0;
	h = Math.imul( h, 3266489917 ) >>> 0;
	h = ( h ^ ( h >>> 16 ) ) >>> 0;

	return h / 4294967296;
}

/**
 * In che direzione vola una carta, in gradi.
 *
 * Zero gradi e' a destra e i gradi crescono verso il basso, come vuole il
 * sistema di coordinate dello schermo: per questo il «sopra» e' -90.
 *
 * @param {number} s            Il numero del satellite, da zero.
 * @param {number} satelliti    Quanti satelliti ci sono.
 * @param {string} disposizione cerchio, ventaglio o sparse.
 * @return {number} I gradi.
 */
function angoloCarta( s, satelliti, disposizione ) {
	if ( 'ventaglio' === disposizione ) {
		if ( satelliti < 2 ) {
			return -90;
		}

		return -90 - ARCO_VENTAGLIO / 2 + ( ARCO_VENTAGLIO * s ) / ( satelliti - 1 );
	}

	const passo = 360 / satelliti;
	let gradi = -90 + passo * s;

	if ( 'sparse' === disposizione ) {
		gradi += ( caso( s, 3 ) * 2 - 1 ) * passo * 0.3;
	}

	return gradi;
}

/**
 * Dove va ogni carta, aperta e da ferma.
 *
 * La carta numero zero e' quella centrale: non si sposta mai, e l'unica cosa
 * che puo' fare e' stare storta anche da ferma.
 *
 * @param {number} quante   Quante carte ci sono in tutto, quella centrale compresa.
 * @param {Object} opzioni  disposizione, distanza, girate, angolo, angoloPerno.
 * @return {Array<Object>} Un elemento per carta, con x, y, rot, rx, ry, rrot, z.
 */
export function posti( quante, opzioni = {} ) {
	if ( quante < 1 ) {
		return [];
	}

	const disposizione = dentro( opzioni.disposizione, DISPOSIZIONI );
	const girate = dentro( opzioni.girate, GIRATE );
	const distanza = numero( opzioni.distanza, DISTANZA_MINIMA, DISTANZA_MASSIMA, DISTANZA_PREDEFINITA );
	const angolo = numero( opzioni.angolo, 0, ANGOLO_MASSIMO, 12 );
	const angoloPerno = numero( opzioni.angoloPerno, -ANGOLO_MASSIMO, ANGOLO_MASSIMO, 0 );

	const elenco = [
		{
			x: 0,
			y: 0,
			rot: angoloPerno,
			rx: 0,
			ry: 0,
			rrot: angoloPerno,
			z: quante,
		},
	];

	const satelliti = quante - 1;

	for ( let s = 0; s < satelliti; s++ ) {
		const gradi = angoloCarta( s, satelliti, disposizione );
		let lungo = distanza;

		if ( 'sparse' === disposizione ) {
			lungo *= 0.75 + caso( s, 7 ) * 0.5;
		}

		const radianti = ( gradi * Math.PI ) / 180;
		const x = arrotonda( lungo * Math.cos( radianti ) );
		const y = arrotonda( lungo * Math.sin( radianti ) );

		const rot = 'dritte' === girate ? 0 : arrotonda( ( caso( s, 13 ) * 2 - 1 ) * angolo );

		elenco.push( {
			x,
			y,
			rot,
			rx: arrotonda( x * QUOTA_RIPOSO ),
			ry: arrotonda( y * QUOTA_RIPOSO ),
			rrot: arrotonda( rot * QUOTA_RIPOSO ),
			z: satelliti - s,
		} );
	}

	return elenco;
}

/**
 * Quanto spazio serve attorno alla carta centrale perche' ci stiano tutte.
 *
 * Lo spazio si riserva anche da chiuso: se comparisse all'apertura, aprendo
 * il mazzo tutta la pagina sotto farebbe un salto. I quattro lati si contano
 * separatamente perche' il ventaglio si apre solo verso l'alto.
 *
 * Sono quanto viaggia il **centro** della carta, non il suo bordo: la meta'
 * di carta che avanza la aggiunge il foglio di stile. Vedi `inc/Mazzo.php`.
 *
 * @param {Array<Object>} elenco Quelli restituiti da posti().
 * @return {{sopra: number, sotto: number, sinistra: number, destra: number}} I pixel per lato.
 */
export function ingombro( elenco ) {
	const misure = { sopra: 0, sotto: 0, sinistra: 0, destra: 0 };

	for ( const posto of elenco ) {
		misure.sopra = Math.max( misure.sopra, -posto.y );
		misure.sotto = Math.max( misure.sotto, posto.y );
		misure.sinistra = Math.max( misure.sinistra, -posto.x );
		misure.destra = Math.max( misure.destra, posto.x );
	}

	return misure;
}

/**
 * Di quanto sporge una carta storta, in frazione della sua larghezza.
 *
 * Una carta girata ha un riquadro piu' grande della carta. Il perche' del
 * conto, e perche' il seno si calcola qui invece che nel foglio di stile,
 * sta in `inc/Mazzo.php`.
 *
 * @param {Array<Object>} elenco Quelli restituiti da posti().
 * @return {number} La frazione, con quattro decimali.
 */
export function quotaStorto( elenco ) {
	let storto = 0;

	for ( const posto of elenco ) {
		storto = Math.max( storto, Math.abs( posto.rot ) );
	}

	// Lo stesso arrotondamento a quattro decimali del PHP: il numero finisce
	// in pagina come testo, e due testi diversi sono due pagine diverse.
	return Math.round( Math.sin( ( storto * Math.PI ) / 180 ) * 10000 ) / 10000;
}

/**
 * Le regole CSS che mettono ogni carta al suo posto.
 *
 * Le posizioni non possono stare nell'attributo `style` della carta, perche'
 * la carta la scrive il blocco figlio e il blocco figlio non sa di essere la
 * terza: in WordPress un blocco non conosce il proprio posto fra i fratelli.
 * Lo sa il gruppo, che li ha tutti, e lo dice con `:nth-child()`.
 *
 * La gemella in PHP produce la stessa identica stringa.
 *
 * @param {string}        emmeId L'identificativo del gruppo.
 * @param {Array<Object>} elenco Quelli restituiti da posti().
 * @return {string} Il CSS, oppure la stringa vuota se non c'e' niente da dire.
 */
export function foglioMazzo( emmeId, elenco ) {
	// L'identificativo si ripulisce come fa il gemello PHP, che lo riceve
	// gia' passato da `Builder::ensure_id()`: se no, con un trattino dentro,
	// il selettore dell'editor non sarebbe quello del sito.
	const classe = classeBlocco( emmeId );

	if ( ! classe || ! elenco.length ) {
		return '';
	}

	return elenco
		.map(
			( posto, i ) =>
				`.${ classe } .emme-mazzo__carte>.emme-mazzo__carta:nth-child(${ i + 1 }){` +
				`--emme-mazzo-x:${ posto.x }px;--emme-mazzo-y:${ posto.y }px;--emme-mazzo-rot:${ posto.rot }deg;` +
				`--emme-mazzo-rx:${ posto.rx }px;--emme-mazzo-ry:${ posto.ry }px;--emme-mazzo-rrot:${ posto.rrot }deg;` +
				`--emme-mazzo-z:${ posto.z }}`
		)
		.join( '' );
}
