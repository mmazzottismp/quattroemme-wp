/**
 * Le prove dell'ombra spezzata in pezzi.
 *
 * Sono in JavaScript perche' questo pezzo vive solo nell'editor: e' il punto
 * in cui una riga di CSS diventa quattro caselle e torna a essere una riga.
 * Se torna indietro diversa da com'era, il danno si vede **al salvataggio**,
 * cioe' quando chi compone sta guardando il risultato e non il valore.
 *
 * Le prove che contano di piu' sono quelle che NON si devono spezzare: due
 * ombre separate da virgola, un colore con dentro gli spazi, una distanza
 * scritta con `calc()`.
 *
 * Si lancia da tests/prove.ps1 insieme alle altre.
 */

import { spezzaOmbra, unisciOmbra } from '../src/lib/ombre.js';
import { coloreDaCss, coloreInCss } from '../src/lib/preset.js';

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
	const a = JSON.stringify( atteso );
	const b = JSON.stringify( ottenuto );

	if ( a === b ) {
		passate++;
		console.log( `  ok   ${ nome }` );
		return;
	}

	fallite++;
	console.log( `  NO   ${ nome }` );
	console.log( `       atteso:   ${ a }` );
	console.log( `       ottenuto: ${ b }` );
}

/**
 * Scorciatoia: i soli pezzi che interessano, senza il contorno.
 *
 * @param {string} valore   L'ombra.
 * @param {Object} opzioni  Opzioni di spezzaOmbra.
 * @return {Object} I pezzi in forma corta.
 */
function pezzi( valore, opzioni ) {
	const o = spezzaOmbra( valore, opzioni );

	return {
		x: o.orizzontale,
		y: o.verticale,
		sfumatura: o.sfumatura,
		estensione: o.estensione,
		colore: o.colore,
		libero: o.libero,
	};
}

console.log( '\nProve delle ombre\n=================' );

// ---------------------------------------------------------------------------
console.log( '\nSpezzare un ombra' );

prova(
	'l alone che usiamo sulle fotografie',
	{ x: '0', y: '0', sfumatura: '12px', estensione: '', colore: '#ffffff', libero: false },
	pezzi( '0 0 12px #ffffff' )
);

prova(
	'un ombra spostata',
	{ x: '2px', y: '2px', sfumatura: '12px', estensione: '', colore: '#ffffff', libero: false },
	pezzi( '2px 2px 12px #ffffff' )
);

prova(
	'senza sfumatura',
	{ x: '2px', y: '2px', sfumatura: '', estensione: '', colore: '#000', libero: false },
	pezzi( '2px 2px #000' )
);

prova(
	'senza colore',
	{ x: '0', y: '4px', sfumatura: '8px', estensione: '', colore: '', libero: false },
	pezzi( '0 4px 8px' )
);

prova(
	'con gli spazi di troppo',
	{ x: '0', y: '0', sfumatura: '12px', estensione: '', colore: '#fff', libero: false },
	pezzi( '   0   0   12px   #fff  ' )
);

// Il CSS accetta il colore anche davanti. Rimesso insieme finisce in fondo,
// che e' la forma piu' diffusa: cambia la scrittura, non il risultato.
prova(
	'il colore scritto davanti',
	{ x: '0', y: '0', sfumatura: '12px', estensione: '', colore: '#ffffff', libero: false },
	pezzi( '#ffffff 0 0 12px' )
);

prova(
	'le distanze negative',
	{ x: '-2px', y: '-4px', sfumatura: '6px', estensione: '', colore: '', libero: false },
	pezzi( '-2px -4px 6px' )
);

prova(
	'i decimali senza lo zero davanti',
	{ x: '.5px', y: '.5px', sfumatura: '', estensione: '', colore: '', libero: false },
	pezzi( '.5px .5px' )
);

// ---------------------------------------------------------------------------
console.log( '\nUn colore con dentro gli spazi non e tre pezzi' );

prova(
	'rgba con le virgole dentro',
	{ x: '0', y: '2px', sfumatura: '6px', estensione: '', colore: 'rgba(0, 0, 0, .3)', libero: false },
	pezzi( '0 2px 6px rgba(0, 0, 0, .3)' )
);

prova(
	'una variabile del tema',
	{
		x: '0',
		y: '0',
		sfumatura: '12px',
		estensione: '',
		colore: 'var(--wp--preset--color--base)',
		libero: false,
	},
	pezzi( '0 0 12px var(--wp--preset--color--base)' )
);

prova(
	'una distanza con calc resta una distanza',
	{ x: 'calc(1rem + 2px)', y: '0', sfumatura: '', estensione: '', colore: '', libero: false },
	pezzi( 'calc(1rem + 2px) 0' )
);

// ---------------------------------------------------------------------------
console.log( '\nQuello che non si spezza' );

prova( 'due ombre separate da virgola', true, spezzaOmbra( '0 0 2px #fff, 0 0 8px #000' ).libero );
prova( 'una sola distanza', true, spezzaOmbra( '12px #fff' ).libero );
prova( 'il solo colore', true, spezzaOmbra( '#ffffff' ).libero );
prova( 'cinque distanze', true, spezzaOmbra( '1px 2px 3px 4px 5px' ).libero );
prova( 'quattro distanze dove l estensione non c e', true, spezzaOmbra( '1px 2px 3px 4px' ).libero );
prova( 'due colori', true, spezzaOmbra( '0 0 4px #fff #000' ).libero );
prova( 'la parola inset', true, spezzaOmbra( 'inset 0 0 4px #000' ).libero );
prova( 'le parentesi scompagnate', true, spezzaOmbra( '0 0 4px rgba(0, 0, 0' ).libero );

// Quello che non si spezza si ritrova intero, non sparisce.
prova( 'e si ritrova intero', '0 0 2px #fff, 0 0 8px #000', spezzaOmbra( '0 0 2px #fff, 0 0 8px #000' ).valore );

// ---------------------------------------------------------------------------
console.log( '\nL estensione, che l ombra di un testo non ha' );

prova(
	'quattro distanze quando l estensione c e',
	{ x: '0', y: '4px', sfumatura: '8px', estensione: '2px', colore: '', libero: false },
	pezzi( '0 4px 8px 2px', { estensione: true } )
);

prova(
	'ma se non si chiede non si legge',
	'',
	spezzaOmbra( '0 4px 8px 2px', { estensione: true } ).estensione === '2px'
		? spezzaOmbra( '0 4px 8px 2px' ).estensione
		: 'letta quando non si doveva'
);

// ---------------------------------------------------------------------------
console.log( '\nRimettere insieme' );

prova( 'niente di niente resta niente', '', unisciOmbra( {} ) );
prova( 'tutti i pezzi vuoti restano niente', '', unisciOmbra( { orizzontale: '', colore: '' } ) );

// Il caso che conta: il colore scelto per primo. Senza le due distanze il
// browser butterebbe via tutta la dichiarazione senza dirlo a nessuno.
prova( 'il solo colore prende due zeri', '0 0 #ffffff', unisciOmbra( { colore: '#ffffff' } ) );
prova(
	'la sola sfumatura prende due zeri',
	'0 0 12px',
	unisciOmbra( { sfumatura: '12px' } )
);
prova(
	'il colore con la sfumatura',
	'0 0 12px #ffffff',
	unisciOmbra( { sfumatura: '12px', colore: '#ffffff' } )
);
prova(
	'l estensione senza sfumatura prende uno zero',
	'0 0 0 4px #000',
	unisciOmbra( { estensione: '4px', colore: '#000' }, { estensione: true } )
);
prova(
	'l estensione non si scrive dove non si chiede',
	'0 0 #000',
	unisciOmbra( { estensione: '4px', colore: '#000' } )
);
prova( 'gli spazi attorno si tolgono', '0 0 12px #fff', unisciOmbra( { sfumatura: ' 12px ', colore: ' #fff ' } ) );

// ---------------------------------------------------------------------------
console.log( '\nAndata e ritorno' );

const giro = [
	'',
	'0 0 12px #ffffff',
	'2px 2px 12px #ffffff',
	'0 4px 8px rgba(0, 0, 0, .3)',
	'0 0 12px var(--wp--preset--color--base)',
	'0 0 2px #fff, 0 0 8px #000',
	'inset 0 0 4px #000',
	'-2px -4px 6px',
];

const rotti = [];

for ( const partenza of giro ) {
	const o = spezzaOmbra( partenza );
	const tornato = o.libero ? o.valore : unisciOmbra( o );

	if ( tornato !== partenza ) {
		rotti.push( `${ partenza } -> ${ tornato }` );
	}
}

prova( 'un ombra spezzata e rimessa insieme non cambia', [], rotti );

// ---------------------------------------------------------------------------
console.log( '\nIl colore del tema dentro a un valore composto' );

// La scorciatoia di WordPress non la traduce nessuno quando sta in mezzo a
// un'altra cosa: dentro a un'ombra ci va la variabile CSS vera.
prova(
	'il riferimento diventa variabile',
	'var(--wp--preset--color--primary)',
	coloreInCss( 'var:preset|color|primary' )
);
prova( 'un colore scritto a mano resta com e', '#ffffff', coloreInCss( '#ffffff' ) );
prova( 'il vuoto resta vuoto', '', coloreInCss( '' ) );
prova(
	'e si torna indietro',
	'var:preset|color|primary',
	coloreDaCss( 'var(--wp--preset--color--primary)' )
);
prova( 'una variabile di altro genere non si tocca', 'var(--emme-x)', coloreDaCss( 'var(--emme-x)' ) );

const giroColori = [ '', '#ffffff', 'var:preset|color|primary', 'rgba(0, 0, 0, .3)' ];
const coloriRotti = giroColori.filter( ( colore ) => coloreDaCss( coloreInCss( colore ) ) !== colore );

prova( 'andata e ritorno sul colore', [], coloriRotti );

// ---------------------------------------------------------------------------
console.log( '\n=================' );
console.log( `Passate: ${ passate }   Fallite: ${ fallite }\n` );

process.exit( fallite > 0 ? 1 : 0 );
