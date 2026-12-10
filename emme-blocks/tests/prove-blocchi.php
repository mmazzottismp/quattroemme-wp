<?php
/**
 * Le regole che ogni blocco deve rispettare, controllate su tutti insieme.
 *
 * Nasce l'11/11/2026 da un difetto che e' arrivato a Manuel: `emme/modulo`
 * salvava `null` come fanno i blocchi che non hanno niente dentro — il
 * pulsante, l'icona — ma il modulo i campi ce li ha. Risultato: i campi
 * restavano nell'editor, si vedevano nella vista a elenco, e nella pagina
 * non veniva scritto **niente**. Il modulo usciva vuoto, e per giunta
 * cambiare un campo non «sporcava» piu' la pagina, quindi l'editor diceva
 * che era gia' salvata e il pulsante Salva restava spento.
 *
 * Nessuna prova poteva vederlo, perche' erano tutte sul singolo blocco. Le
 * regole di qui invece guardano **tutti i blocchi allo stesso modo**: e' il
 * genere di controllo che trova le cose copiate dal posto sbagliato.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once __DIR__ . '/aiuti.php';

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_blocco( string $nome, mixed $atteso, mixed $ottenuto ): void {
	global $passate, $fallite;

	if ( $atteso === $ottenuto ) {
		++$passate;
		echo "  ok   $nome\n";

		return;
	}

	++$fallite;
	echo "  NO   $nome\n";
	echo '       atteso:   ' . str_replace( "\n", ' ', var_export( $atteso, true ) ) . "\n";
	echo '       ottenuto: ' . str_replace( "\n", ' ', var_export( $ottenuto, true ) ) . "\n";
}

echo "\nProve su tutti i blocchi\n========================\n";

$plugin  = dirname( __DIR__ );
$cartelle = (array) glob( $plugin . '/src/blocks/*', GLOB_ONLYDIR );

$blocchi = array();

foreach ( $cartelle as $cartella ) {
	$nome = basename( (string) $cartella );
	$json = $cartella . '/block.json';

	if ( ! is_readable( $json ) ) {
		continue;
	}

	$blocchi[ $nome ] = array(
		'cartella' => (string) $cartella,
		'json'     => (array) json_decode( (string) file_get_contents( $json ), true ),
		'edit'     => is_readable( $cartella . '/edit.js' ) ? senza_commenti( (string) file_get_contents( $cartella . '/edit.js' ) ) : '',
		'index'    => is_readable( $cartella . '/index.js' ) ? senza_commenti( (string) file_get_contents( $cartella . '/index.js' ) ) : '',
		'render'   => is_readable( $cartella . '/render.php' ) ? (string) file_get_contents( $cartella . '/render.php' ) : '',
	);
}

prova_blocco( 'i blocchi si leggono tutti', true, count( $blocchi ) >= 8 );

// ---------------------------------------------------------------------------
echo "\nChi ha del contenuto dentro lo salva\n";

/*
 * LA REGOLA CHE MANCAVA.
 *
 * Un blocco dinamico scrive il suo HTML in `render.php`, quindi `save()`
 * restituisce `null`: non c'e' niente da salvare nella pagina. Ma se il
 * blocco ha dei **blocchi dentro**, quelli vanno salvati lo stesso, se no
 * spariscono dal contenuto — e non lo dice nessuno.
 */
$senza_contenuto = array();
$con_contenuto   = array();

foreach ( $blocchi as $nome => $b ) {
	$annida = str_contains( $b['edit'], 'useInnerBlocksProps' ) || str_contains( $b['edit'], '<InnerBlocks' );

	if ( ! $annida ) {
		continue;
	}

	$con_contenuto[] = $nome;

	if ( ! str_contains( $b['index'], 'InnerBlocks.Content' ) ) {
		$senza_contenuto[] = $nome;
	}
}

prova_blocco( 'ci sono blocchi che annidano', true, count( $con_contenuto ) >= 4 );
prova_blocco( 'e ognuno salva il suo contenuto', array(), $senza_contenuto );

// Il contrario: chi non annida non deve salvare un contenuto che non ha.
$inutile = array();

foreach ( $blocchi as $nome => $b ) {
	$annida = str_contains( $b['edit'], 'useInnerBlocksProps' ) || str_contains( $b['edit'], '<InnerBlocks' );

	if ( ! $annida && str_contains( $b['index'], 'InnerBlocks.Content' ) ) {
		$inutile[] = $nome;
	}
}

prova_blocco( 'e chi non annida non lo salva', array(), $inutile );

// ---------------------------------------------------------------------------
echo "\nOgni blocco e' dinamico e ha i suoi pezzi\n";

$senza_render  = array();
$senza_file    = array();
$senza_edit    = array();
$api_vecchia   = array();

foreach ( $blocchi as $nome => $b ) {
	if ( 'file:./render.php' !== ( $b['json']['render'] ?? '' ) ) {
		$senza_render[] = $nome;
	}

	if ( '' === $b['render'] ) {
		$senza_file[] = $nome;
	}

	// `edit.js` a parte, oppure l'edit scritto dentro index.js: va bene
	// tutti e due, basta che da qualche parte ci sia.
	if ( '' === $b['index'] || ( '' === $b['edit'] && ! str_contains( $b['index'], 'edit' ) ) ) {
		$senza_edit[] = $nome;
	}

	if ( 3 !== ( $b['json']['apiVersion'] ?? 0 ) ) {
		$api_vecchia[] = $nome;
	}
}

prova_blocco( 'ognuno dichiara il suo render.php', array(), $senza_render );
prova_blocco( 'e il file esiste', array(), $senza_file );
prova_blocco( 'ognuno ha la sua registrazione e il suo edit', array(), $senza_edit );
prova_blocco( 'tutti alla terza versione delle API', array(), $api_vecchia );

// ---------------------------------------------------------------------------
echo "\nOgni attributo ha un valore predefinito\n";

/*
 * Senza predefinito, le pagine gia' scritte arrivano a render.php con un
 * valore vuoto invece che con il comportamento di prima. E' la regola di
 * aggiornamento della sezione 14 del documento.
 */
$senza_predefinito = array();

foreach ( $blocchi as $nome => $b ) {
	foreach ( (array) ( $b['json']['attributes'] ?? array() ) as $attributo => $voce ) {
		if ( ! array_key_exists( 'default', (array) $voce ) ) {
			$senza_predefinito[] = $nome . '.' . $attributo;
		}
	}
}

prova_blocco( 'nessun attributo senza predefinito', array(), $senza_predefinito );

// ---------------------------------------------------------------------------
echo "\nChi ha uno stile non lo perde\n";

/*
 * Due controlli vecchi, rifatti qui su tutti insieme:
 *
 * - nell'editor, `useEmmeId` assegna l'identificativo al primo disegno;
 * - in pagina, `Builder::ensure_id` ne ricava uno dalle impostazioni quando
 *   manca, se no un blocco salvato senza identificativo perde tutto lo stile
 *   in silenzio. Capita a chi scrive il markup a mano, cioe' al generatore
 *   di siti della Fase 4.
 */
$senza_hook   = array();
$senza_ensure = array();

foreach ( $blocchi as $nome => $b ) {
	if ( ! isset( $b['json']['attributes']['emmeId'] ) ) {
		continue;
	}

	if ( ! str_contains( $b['edit'], 'useEmmeId' ) ) {
		$senza_hook[] = $nome;
	}

	if ( ! str_contains( $b['render'], 'ensure_id' ) ) {
		$senza_ensure[] = $nome;
	}
}

prova_blocco( 'l editor assegna l identificativo', array(), $senza_hook );
prova_blocco( 'e la pagina se lo ricava quando manca', array(), $senza_ensure );

/*
 * -----------------------------------------------------------------------
 * IL `version` DI OGNI BLOCCO E' QUELLO DEL PLUGIN (12/11/2026)
 * -----------------------------------------------------------------------
 *
 * Non e' una formalita': e' il marcatore con cui il browser decide se il
 * foglio di stile del blocco gli serve di nuovo.
 *
 * In `register_block_style_handle()` (wp-includes/blocks.php):
 *
 *     $block_version = isset( $metadata['version'] ) ? $metadata['version'] : false;
 *     $version = SCRIPT_DEBUG ? filemtime( $file ) : $block_version;
 *
 * Cioe' il CSS di un blocco viene servito con, come marcatore, il `version`
 * scritto a mano dentro block.json. Gli **script** no: quelli lo prendono da
 * `index.asset.php`, che la compilazione riscrive con un'impronta del
 * contenuto. Da qui l'effetto che inganna - il JavaScript nuovo arriva, il
 * CSS nuovo no - e che il 12/11/2026 ha fatto segnalare a Manuel per tre
 * messaggi di fila dei comandi disposti male che sul disco erano giusti: i
 * nostri blocchi avevano `version` fermo a 0.1.0 e 0.5.0.
 *
 * Ad allinearli ci pensa `strumenti/versioni.mjs`, che gira da solo prima di
 * ogni compilazione. Questa prova serve a saperlo se smettesse di girare.
 */
echo "\nIl version di ogni blocco e quello del plugin\n";

$intestazione = (string) file_get_contents( $plugin . '/emme-blocks.php' );

preg_match( '/^\s*\*\s*Version:\s*(\S+)\s*$/m', $intestazione, $quale );

$versione_plugin = $quale[1] ?? '';
$disallineati    = array();

foreach ( $blocchi as $nome => $b ) {
	$sua = (string) ( $b['json']['version'] ?? '' );

	if ( $sua !== $versione_plugin ) {
		$disallineati[] = $nome . ': ' . ( '' === $sua ? 'nessuna' : $sua );
	}
}

prova_blocco( 'la versione del plugin si legge', true, '' !== $versione_plugin );
prova_blocco( 'e ogni blocco dichiara quella', array(), $disallineati );

// ---------------------------------------------------------------------------
echo "\n========================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
