<?php
/**
 * Prove della libreria di icone.
 *
 * Si lancia dalla cartella del progetto:
 *   <php> emme-blocks/tests/prove-icone.php
 *
 * Controlla tre cose: che la libreria si legga, che ogni icona sia fatta bene,
 * e che il disegno che esce sia quello giusto e niente di piu'.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once dirname( __DIR__ ) . '/inc/Icons.php';

use Emme\Icons;

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova( string $nome, mixed $atteso, mixed $ottenuto ): void {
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


/**
 * Legge una mappa `chiave: __( 'testo' )` da un file JavaScript.
 *
 * I nomi delle librerie stanno li' e non nei JSON: chi raccoglie le stringhe
 * da tradurre cerca la chiamata a `__()` con il testo scritto per esteso dentro, e dentro a
 * un file di dati non la trova. Finche' sono stati nei JSON, su un sito in
 * inglese le animazioni e le icone comparivano in italiano.
 *
 * @param string $file     Percorso del file JavaScript.
 * @param string $funzione Nome della funzione che restituisce la mappa.
 * @return array<string, string> chiave => testo inglese.
 */
function mappa_dal_js( string $file, string $funzione ): array {
	$sorgente = is_readable( $file ) ? (string) file_get_contents( $file ) : '';

	if ( ! preg_match( '/export function ' . $funzione . '\(\)\s*\{(.*?)\n\}/s', $sorgente, $dentro ) ) {
		return array();
	}

	preg_match_all( "/^\t\t'?([\w-]+)'?:\s*__\(\s*'((?:[^'\\\\]|\\\\.)*)'/m", $dentro[1], $righe, PREG_SET_ORDER );

	$fuori = array();

	foreach ( $righe as $riga ) {
		$fuori[ $riga[1] ] = str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $riga[2] );
	}

	return $fuori;
}

echo "\nProve della libreria di icone\n=============================\n\n";

// ---------------------------------------------------------------- la libreria

echo "La libreria\n";
$icone  = Icons::all();
$gruppi = Icons::groups();

$lib_js    = dirname( __DIR__ ) . '/src/lib/icone.js';
$nomi      = mappa_dal_js( $lib_js, 'nomiIcone' );
$etichette = mappa_dal_js( $lib_js, 'nomiGruppiIcona' );

prova( 'i nomi si leggono dal JavaScript', true, count( $nomi ) > 50 );

prova( 'si legge', true, count( $icone ) > 50 );
prova( 'ha i gruppi', true, count( $gruppi ) > 5 );
prova( 'le note non diventano icone', false, isset( $icone['_descrizione'] ) );

// ---------------------------------------------------------------- ogni voce

echo "\nOgni icona\n";
$senza_nome   = array();
$senza_corpo  = array();
$fuori_gruppo = array();
$con_svg      = array();
$gruppi_usati = array();

foreach ( $icone as $slug => $voce ) {
	if ( ! isset( $nomi[ $slug ] ) ) {
		$senza_nome[] = $slug;
	}

	if ( empty( $voce['corpo'] ) ) {
		$senza_corpo[] = $slug;
	}

	if ( ! isset( $voce['gruppo'] ) || ! in_array( $voce['gruppo'], $gruppi, true ) ) {
		$fuori_gruppo[] = $slug;
	} else {
		$gruppi_usati[ $voce['gruppo'] ] = true;
	}

	// Il corpo e' quello che sta DENTRO il tag svg: se contiene un altro svg,
	// qualcuno ha copiato il file intero invece del solo disegno.
	if ( isset( $voce['corpo'] ) && false !== stripos( (string) $voce['corpo'], '<svg' ) ) {
		$con_svg[] = $slug;
	}
}

prova( 'hanno tutte un nome', array(), $senza_nome );
prova( 'hanno tutte un disegno', array(), $senza_corpo );
prova( 'appartengono a un gruppo dichiarato', array(), $fuori_gruppo );
prova( 'il disegno non contiene un altro svg', array(), $con_svg );
prova( 'nessun gruppo e rimasto vuoto', array(), array_values( array_diff( $gruppi, array_keys( $gruppi_usati ) ) ) );
prova( 'ogni gruppo ha il suo nome nel JavaScript', array(), array_values( array_diff( $gruppi, array_keys( $etichette ) ) ) );
prova( 'e nessun nome di icona avanza', array(), array_values( array_diff( array_keys( $nomi ), array_keys( $icone ) ) ) );

// ---------------------------------------------------------------- esistenza

echo "\nTrovare un'icona\n";
prova( 'una che c e', true, Icons::exists( 'phone' ) );
prova( 'una che non c e', false, Icons::exists( 'nessuna-icona-cosi' ) );
prova( 'il nome vuoto', false, Icons::exists( '' ) );

// ---------------------------------------------------------------- il disegno

echo "\nIl disegno che esce\n";
$svg = Icons::svg( 'phone' );

prova( 'comincia con il tag svg', true, str_starts_with( $svg, '<svg ' ) );
prova( 'finisce con la chiusura', true, str_ends_with( $svg, '</svg>' ) );
prova( 'il riquadro e 24 per 24', true, str_contains( $svg, 'viewBox="0 0 24 24"' ) );
prova( 'il tratto prende il colore del testo', true, str_contains( $svg, 'stroke="currentColor"' ) );
prova( 'e nascosto ai lettori di schermo', true, str_contains( $svg, 'aria-hidden="true"' ) );
prova( 'non dichiara una larghezza fissa', false, str_contains( $svg, 'width="24"' ) );
prova( 'senza classe non scrive class', false, str_contains( $svg, 'class=' ) );

$con_classe = Icons::svg( 'phone', 'emme-icona emme-button__icona' );
prova( 'con la classe la scrive', true, str_contains( $con_classe, 'class="emme-icona emme-button__icona"' ) );

// Una classe con caratteri strani non deve poter uscire dall attributo.
$sporca = Icons::svg( 'phone', 'brutta" onload="x' );
prova( 'una classe con virgolette viene buttata', false, str_contains( $sporca, 'onload' ) );
prova( 'ma il disegno esce lo stesso', true, str_starts_with( $sporca, '<svg ' ) );

prova( 'un icona che non esiste non scrive niente', '', Icons::svg( 'nessuna-icona-cosi' ) );
prova( 'il nome vuoto non scrive niente', '', Icons::svg( '' ) );


echo "
Lo spessore del tratto
";

$sottile = Icons::svg( 'phone', 'emme-icona', '1.5' );
prova( 'uno spessore previsto viene scritto', true, str_contains( $sottile, 'stroke-width="1.5"' ) );
prova( 'e sostituisce quello normale', false, str_contains( $sottile, 'stroke-width="2"' ) );

$normale = Icons::svg( 'phone' );
prova( 'senza spessore resta quello di Lucide', true, str_contains( $normale, 'stroke-width="2"' ) );

$inventato = Icons::svg( 'phone', 'emme-icona', '9' );
prova( 'uno spessore fuori elenco viene ignorato', true, str_contains( $inventato, 'stroke-width="2"' ) );

$cattivo = Icons::svg( 'phone', 'emme-icona', '2" onload="x' );
prova( 'uno spessore con virgolette non esce', false, str_contains( $cattivo, 'onload' ) );
prova( 'ma il disegno esce lo stesso', true, str_starts_with( $cattivo, '<svg ' ) );

// ---------------------------------------------------------------- riepilogo

echo "\n=============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
