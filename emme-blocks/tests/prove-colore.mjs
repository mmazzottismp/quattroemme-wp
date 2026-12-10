/**
 * Che cosa si salva quando si clicca un pallino della tavolozza.
 *
 * Nasce il 12/11/2026 da uno scatto di Manuel: «ho scelto un colore dai
 * predefiniti (Accento), ma ha selezionato anche corallo e lo ha impostato
 * sul titolo».
 *
 * Misurato sul componente vero di WordPress 7.1, due fatti:
 *
 * 1. `ColorPalette` accende i pallini confrontando il **valore**, non il
 *    nome: due colori con nomi diversi e lo stesso valore si accendono tutti
 *    e due. Quello che si vedeva nello scatto.
 * 2. `onChange` riceve **tre** argomenti - valore, indice del gruppo, e il
 *    **nome interno** del colore cliccato. Il terzo toglie l'ambiguita', e
 *    prima non lo guardavamo: risalivamo al nome dal valore, e con un
 *    doppione risalivamo a quello sbagliato.
 *
 * Il caso che conta e' il primo qui sotto: cliccando il pallino del TEMA si
 * deve salvare il nome del TEMA, anche se un colore personalizzato ha lo
 * stesso valore. Se no il blocco smette di seguire la variante di stile e
 * nessuno se ne accorge finche' il tema non cambia.
 *
 * Si lancia da tests/prove.ps1 insieme alle altre.
 */

import { riferimentoColore, voceOmbra, OMBRA_DEDICATA } from '../src/lib/preset.js';

let passate = 0;
let fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param {string} nome     Descrizione della prova.
 * @param {*}      atteso   Valore atteso.
 * @param {*}      ottenuto Valore ottenuto.
 */
function prova( nome, atteso, ottenuto ) {
	if ( atteso === ottenuto ) {
		passate++;
		console.log( `  ok   ${ nome }` );

		return;
	}

	fallite++;
	console.log( `  NO   ${ nome }` );
	console.log( `       atteso:   ${ JSON.stringify( atteso ) }` );
	console.log( `       ottenuto: ${ JSON.stringify( ottenuto ) }` );
}

console.log( '\nChe cosa si salva scegliendo un colore' );
console.log( '======================================\n' );

/*
 * LA TAVOLOZZA DI SARA, semplificata: il ruolo del tema «Secondo accento» e
 * il personalizzato «corallo» hanno nomi diversi e lo STESSO valore. I
 * personalizzati stanno in fondo, perche' in pagina vincono loro.
 */
const sara = [
	{ name: 'Accento', slug: 'accent', color: '#8BB35E' },
	{ name: 'Secondo accento', slug: 'accent-2', color: '#E96477' },
	{ name: 'corallo', slug: 'corallo', color: '#E96477' },
	{ name: 'verde foglia', slug: 'verde-foglia', color: '#8BB35E' },
];

console.log( 'Lo stesso colore due volte, con due nomi' );

prova(
	'cliccando il pallino del TEMA si salva il nome del tema',
	'var:preset|color|accent-2',
	riferimentoColore( '#E96477', 'accent-2', sara )
);

prova(
	'cliccando il personalizzato si salva il suo',
	'var:preset|color|corallo',
	riferimentoColore( '#E96477', 'corallo', sara )
);

prova(
	'e vale anche per l altro doppione',
	'var:preset|color|accent',
	riferimentoColore( '#8BB35E', 'accent', sara )
);

console.log( '\nSenza il nome, si torna a cercare per valore' );

/*
 * Il ripiego: se un domani WordPress smettesse di passare il nome, si cerca
 * per valore come si faceva prima. Sbaglia solo sui doppioni, e sbaglia
 * verso il personalizzato - che e' quello che la pagina userebbe comunque.
 */
prova(
	'senza nome si prende l ultimo con quel colore',
	'var:preset|color|corallo',
	riferimentoColore( '#E96477', null, sara )
);

prova( 'e un nome inventato non si usa', 'var:preset|color|corallo', riferimentoColore( '#E96477', 'inesistente', sara ) );

console.log( '\nDue tavolozze con lo STESSO nome e valori diversi' );

/*
 * L'altro caso, quello vecchio: stesso nome interno, valori diversi. In
 * pagina vince il personalizzato, quindi salvare il nome dopo aver cliccato
 * il pallino del tema darebbe un colore DIVERSO da quello cliccato. Li' si
 * salva il colore com'e'.
 */
const sovrapposte = [
	{ name: 'Testo', slug: 'contrast', color: '#5A4632' },
	{ name: 'Testo', slug: 'contrast', color: '#00492C' },
];

prova(
	'il colore coperto si salva com e, non come nome',
	'#5A4632',
	riferimentoColore( '#5A4632', 'contrast', sovrapposte )
);

prova(
	'quello che vince invece si salva come nome',
	'var:preset|color|contrast',
	riferimentoColore( '#00492C', 'contrast', sovrapposte )
);

console.log( '\nQuello che non viene dalla tavolozza' );

prova( 'un colore scritto a mano resta com e', '#123456', riferimentoColore( '#123456', null, sara ) );
prova( 'le maiuscole non contano', 'var:preset|color|accent-2', riferimentoColore( '#e96477', 'accent-2', sara ) );
prova( 'niente resta niente', '', riferimentoColore( '', 'accent', sara ) );
prova( 'e un elenco che non c e non fa saltare niente', '#E96477', riferimentoColore( '#E96477', 'accent-2', undefined ) );

console.log( '\nQuale voce mostra il comando dell ombra' );

/*
 * Manuel, 12/11/2026: «se scelgo un'ombra solo per questo blocco non
 * funziona, se lo scelgo ritorna a nessuna».
 *
 * La voce si ricavava solo dal valore salvato. Ma un'ombra dedicata appena
 * scelta non ha ancora nessun valore - i suoi pezzi si compongono dopo - e
 * vuoto vuol dire «nessuna»: il menu tornava indietro da solo e ai pezzi non
 * ci si arrivava mai.
 *
 * Il primo caso qui sotto e' quello suo, ed e' quello che prima falliva.
 */
prova( 'scelta da vuoto, la voce dedicata RESTA', OMBRA_DEDICATA, voceOmbra( '', true ) );
prova( 'senza averla scelta, vuoto e nessuna', '', voceOmbra( '', false ) );

// Un'ombra del tema si riconosce dal valore, e la voce aperta non la copre:
// se qualcuno sceglie una del tema, quella deve vincere.
prova( 'un ombra del tema si mostra per quella che e', 'var:preset|shadow|media', voceOmbra( 'var:preset|shadow|media', false ) );
prova( 'e vince anche se la dedicata era aperta', 'var:preset|shadow|media', voceOmbra( 'var:preset|shadow|media', true ) );

// Un'ombra gia' composta a pezzi si riconosce da sola, senza bisogno di
// ricordarsi niente: per questo la voce aperta non si salva nel blocco.
prova( 'un ombra composta si riconosce dal valore', OMBRA_DEDICATA, voceOmbra( '0 6px 20px rgba(0,0,0,0.12)', false ) );
prova( 'anche riaprendo la pagina', OMBRA_DEDICATA, voceOmbra( '0 6px 20px rgba(0,0,0,0.12)', false ) );

prova( 'e un valore che non c e non fa saltare niente', '', voceOmbra( undefined, false ) );

console.log( '\n======================================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }\n` );

process.exit( fallite > 0 ? 1 : 0 );
