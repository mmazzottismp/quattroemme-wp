/**
 * Allinea il `version` di ogni block.json alla versione del plugin.
 *
 * PERCHE' ESISTE QUESTO FILE
 *
 * Il 12/11/2026 Manuel ha segnalato per tre messaggi di fila che i comandi
 * dell'ispettore erano disposti male e che il riquadro di aiuto era stretto.
 * Il CSS sul disco era giusto, compilato e nel posto giusto: non arrivava al
 * browser.
 *
 * La ragione sta in `register_block_style_handle()`
 * (wp-includes/blocks.php), e vale la pena scriverla per esteso perche' non
 * si indovina:
 *
 *     $block_version = isset( $metadata['version'] ) ? $metadata['version'] : false;
 *     $version = SCRIPT_DEBUG ? filemtime( $file ) : $block_version;
 *
 * Cioe': il foglio di stile di un blocco viene servito con, come marcatore,
 * il campo **`version` scritto dentro block.json**. Non un'impronta del
 * contenuto, non la data del file: quel numero li', scritto a mano.
 *
 * Gli **script** invece se la cavano da soli, perche' il loro marcatore lo
 * prendono da `index.asset.php`, che la compilazione riscrive a ogni giro con
 * un'impronta del contenuto. Da qui l'effetto che confonde: il JavaScript
 * nuovo arriva, il CSS nuovo no. I nostri blocchi avevano `version` fermo a
 * 0.1.0 e 0.5.0, quindi **ogni modifica al CSS dei blocchi e' rimasta in
 * cache per settimane**.
 *
 * Tenerli allineati a mano non funziona - nessuno si ricorda di toccare nove
 * file - quindi lo fa la compilazione: `npm run build` lancia questo prima,
 * e una prova in tests/prove-blocchi.php fallisce se qualcuno li disallinea.
 *
 * Si lancia da solo. A mano: `node strumenti/versioni.mjs`.
 */

import { readFileSync, writeFileSync, readdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const QUI = dirname( fileURLToPath( import.meta.url ) );
const PLUGIN = join( QUI, '..' );
const BLOCCHI = join( PLUGIN, 'src', 'blocks' );

/**
 * La versione dichiarata nell'intestazione del plugin.
 *
 * Si legge da li' e non da package.json perche' quella e' la versione che
 * conta: e' quella che WordPress mostra e con cui decide gli aggiornamenti.
 *
 * @return {string} La versione.
 */
function versioneDelPlugin() {
	const sorgente = readFileSync( join( PLUGIN, 'emme-blocks.php' ), 'utf8' );
	const trovata = sorgente.match( /^\s*\*\s*Version:\s*(\S+)\s*$/m );

	if ( ! trovata ) {
		console.error( 'Nella intestazione di emme-blocks.php non c e una riga Version.' );
		process.exit( 1 );
	}

	return trovata[ 1 ];
}

const versione = versioneDelPlugin();
let cambiati = 0;

for ( const cartella of readdirSync( BLOCCHI, { withFileTypes: true } ) ) {
	if ( ! cartella.isDirectory() ) {
		continue;
	}

	const percorso = join( BLOCCHI, cartella.name, 'block.json' );
	const testo = readFileSync( percorso, 'utf8' );

	// Si tocca la riga, non si riscrive il file: cosi' il resto resta
	// esattamente com'era e la differenza si legge.
	const riga = testo.match( /^\t"version": "([^"]*)",$/m );

	if ( ! riga ) {
		console.error( `In ${ cartella.name }/block.json non c e una riga version.` );
		process.exit( 1 );
	}

	if ( riga[ 1 ] === versione ) {
		continue;
	}

	writeFileSync(
		percorso,
		testo.replace( riga[ 0 ], `\t"version": "${ versione }",` ),
		'utf8'
	);

	console.log( `  ${ cartella.name }: ${ riga[ 1 ] } -> ${ versione }` );
	cambiati++;
}

console.log(
	cambiati
		? `Versione dei blocchi allineata a ${ versione }: ${ cambiati } file.`
		: `Versione dei blocchi gia allineata a ${ versione }.`
);
