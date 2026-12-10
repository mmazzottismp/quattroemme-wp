<?php
/**
 * Prove dell'elenco delle animazioni.
 *
 * L'elenco e i fotogrammi sono due file diversi: uno dice quali animazioni
 * esistono, l'altro come si muovono. Finche' erano scollegati, dichiararne
 * una senza disegnarla non dava nessun errore — il menu la offriva e in
 * pagina non succedeva niente. Queste prove li tengono insieme.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once dirname( __DIR__ ) . '/inc/Animazioni.php';

use Emme\Animazioni;

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_anim( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nProve delle animazioni\n======================\n";

echo "\nL'elenco\n";
$tipi = Animazioni::tipi();

prova_anim( 'si legge', true, count( $tipi ) > 10 );

$lib_js = dirname( __DIR__ ) . '/src/lib/animazioni.js';
$nomi   = mappa_dal_js( $lib_js, 'nomiAnimazioni' );
$etichette = mappa_dal_js( $lib_js, 'nomiGruppiAnimazione' );

prova_anim( 'i nomi si leggono dal JavaScript', true, count( $nomi ) > 10 );
prova_anim( 'ogni tipo ha un nome', array(), array_values( array_diff( array_keys( $tipi ), array_keys( $nomi ) ) ) );
prova_anim( 'e nessun nome avanza', array(), array_values( array_diff( array_keys( $nomi ), array_keys( $tipi ) ) ) );

$gruppi      = Animazioni::gruppi();
$fuori       = array();
$usati       = array();

foreach ( $tipi as $nome => $voce ) {
	if ( ! isset( $voce['gruppo'] ) || ! in_array( $voce['gruppo'], $gruppi, true ) ) {
		$fuori[] = $nome;
	} else {
		$usati[ $voce['gruppo'] ] = true;
	}
}

prova_anim( 'ogni tipo sta in un gruppo dichiarato', array(), $fuori );
prova_anim( 'nessun gruppo e rimasto vuoto', array(), array_values( array_diff( $gruppi, array_keys( $usati ) ) ) );
prova_anim( 'ogni gruppo ha il suo nome nel JavaScript', array(), array_values( array_diff( $gruppi, array_keys( $etichette ) ) ) );

echo "\nOgni tipo dichiarato ha i suoi fotogrammi\n";

$css = (string) file_get_contents( dirname( __DIR__ ) . '/shared/animazioni.css' );

$senza_fotogrammi = array();
$senza_selettore  = array();

foreach ( array_keys( $tipi ) as $nome ) {
	if ( ! str_contains( $css, '@keyframes emme-a-' . $nome . ' ' ) ) {
		$senza_fotogrammi[] = $nome;
	}

	if ( ! str_contains( $css, '[data-emme-anim="' . $nome . '"]' ) ) {
		$senza_selettore[] = $nome;
	}
}

prova_anim( 'nessun tipo senza fotogrammi', array(), $senza_fotogrammi );
prova_anim( 'nessun tipo senza selettore', array(), $senza_selettore );

// E il contrario: fotogrammi disegnati per un tipo che nessuno puo' scegliere.
preg_match_all( '/@keyframes emme-a-([a-z-]+)/', $css, $trovati );
$orfani = array_diff( $trovati[1], array_keys( $tipi ) );

prova_anim( 'nessun fotogramma senza il suo tipo', array(), array_values( $orfani ) );

echo "\nLo schema dice le stesse cose\n";

$schema = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/shared/emme-style.schema.json' ), true );
$enum   = $schema['$defs']['animation']['properties']['type']['enum'] ?? array();

// "none" sta solo nello schema: e' il modo di dire "nessuna".
prova_anim( 'lo schema elenca gli stessi tipi', array(), array_diff( $enum, array_merge( array( 'none' ), array_keys( $tipi ) ) ) );
prova_anim( 'e non ne dimentica nessuno', array(), array_diff( array_keys( $tipi ), $enum ) );

echo "\nLe tridimensionali si distinguono davvero da uno zoom\n";

// Un'inclinazione nello spazio deforma il riquadro: il lato alto e quello
// basso vengono diversi. Uno zoom no, li scala tutti e due uguale. Sotto una
// certa soglia l'occhio legge uno zoom, ed e' quello che e' successo l'08/11
// con "Arriva inclinata": sette per cento di differenza, troppo poco. Questa
// prova impedisce che ci si ritorni senza accorgersene.
preg_match( '/@keyframes emme-a-tilt-in \{[^}]*transform: ([^;]+);/', $css, $t );
$inclinata = $t[1] ?? '';

prova_anim( 'ruota su due assi e non su uno solo', true, str_contains( $inclinata, 'rotateX' ) && str_contains( $inclinata, 'rotateY' ) );
prova_anim( 'non si allontana: il translateZ era quello che la faceva sembrare uno zoom', false, str_contains( $inclinata, 'translateZ' ) );

// E le altre due restano a un asse solo, altrimenti si somiglierebbero tutte.
preg_match( '/@keyframes emme-a-flip-up \{[^}]*transform: ([^;]+);/', $css, $u );
preg_match( '/@keyframes emme-a-flip-left \{[^}]*transform: ([^;]+);/', $css, $l );

prova_anim( 'il ribaltamento in avanti resta su un asse solo', false, str_contains( $u[1] ?? '', 'rotateY' ) );
prova_anim( 'il ribaltamento di lato resta su un asse solo', false, str_contains( $l[1] ?? '', 'rotateX' ) );

echo "\nIl perno non resta attaccato a animazione finita\n";

// La classe .emme-anim-visibile resta sul blocco per sempre. Un transform-origin
// messo li' dentro se lo prendeva anche il passaggio del mouse, che ingrandiva
// il blocco tirandolo verso un bordo: Manuel l'ha chiamato "effetto asimmetrico
// strano". Il perno deve stare dentro i fotogrammi, dove vale solo mentre gira.
// Prima via i commenti, che parlano del perno e non sono regole, poi via i
// fotogrammi: quello che resta sono le regole normali, e li' il perno non va.
$solo_regole      = (string) preg_replace( '#/\*.*?\*/#s', '', $css );
$fuori_fotogrammi = preg_replace( '/@keyframes[^{]*\{(?:[^{}]|\{[^{}]*\})*\}/', '', $solo_regole );

prova_anim( 'nessun perno fuori dai fotogrammi', false, str_contains( (string) $fuori_fotogrammi, 'transform-origin' ) );

// E dentro i fotogrammi va dichiarato in tutti e due, altrimenti e' il perno
// stesso ad animarsi, scivolando verso il centro mentre il blocco gira.
preg_match_all( '/@keyframes emme-a-([a-z-]+) \{((?:[^{}]|\{[^{}]*\})*)\}/', $css, $blocchi, PREG_SET_ORDER );

$perno_monco = array();

foreach ( $blocchi as $blocco ) {
	if ( ! str_contains( $blocco[2], 'transform-origin' ) ) {
		continue;
	}

	$in_partenza = 1 === preg_match( '/from \{[^}]*transform-origin/', $blocco[2] );
	$in_arrivo   = 1 === preg_match( '/to \{[^}]*transform-origin/', $blocco[2] );

	if ( ! $in_partenza || ! $in_arrivo ) {
		$perno_monco[] = $blocco[1];
	}
}

prova_anim( 'chi sposta il perno lo dichiara in partenza e in arrivo', array(), $perno_monco );

echo "\nQuello che non si sa interpolare va dichiarato anche in arrivo\n";

/*
 * UNA PROPRIETA' SI SFUMA SOLO FRA DUE VALORI DELLA STESSA FORMA.
 *
 * Gli altri fotogrammi dichiarano solo la partenza, e l'arrivo e' lo stato
 * normale del blocco: funziona per `opacity` e `transform`, dove lo stato
 * normale e' un numero o la matrice identita'. Non funziona per `clip-path`,
 * dove lo stato normale e' `none`: `inset(...)` verso `none` il browser non
 * lo sa sfumare, e allora tiene il primo valore fino a meta' tempo e poi
 * salta al secondo.
 *
 * Successo il 10/11/2026 agli scoprimenti: la fotografia restava nascosta
 * 400 ms e poi compariva tutta insieme, invece di srotolarsi. Misurato
 * mettendo in pausa l'animazione e leggendo `clip-path` a 0, 100, 200, 400,
 * 600 e 799 ms.
 */
$ritaglio_monco = array();

foreach ( $blocchi as $blocco ) {
	if ( ! str_contains( $blocco[2], 'clip-path' ) ) {
		continue;
	}

	if ( 1 !== preg_match( '/to \{[^}]*clip-path/', $blocco[2] ) ) {
		$ritaglio_monco[] = $blocco[1];
	}
}

prova_anim( 'chi ritaglia dichiara anche il ritaglio di arrivo', array(), $ritaglio_monco );

echo "\nIl nome dice davvero da che parte gira\n";

// I fotogrammi dichiarano la PARTENZA, quindi il movimento va dall'angolo
// scritto fino a zero: partire da -6deg vuol dire raddrizzarsi in senso ORARIO.
// L'08/11/2026 i due nomi erano scambiati rispetto al verso, e Manuel se n'e'
// accorto guardandoli. Questa prova impedisce di riscambiarli.
foreach ( array( 'rotate-in', 'rotate-in-left' ) as $quale ) {
	// "rotate(" con la parentesi attaccata: cosi' non si prende rotateX o rotateY.
	preg_match( '/@keyframes emme-a-' . $quale . ' \{[^}]*rotate\((-?[\d.]+)deg\)/', $css, $r );

	$angolo     = isset( $r[1] ) ? (float) $r[1] : 0.0;
	$atteso     = $angolo < 0.0 ? 'clockwise' : 'anticlockwise';
	$dichiarato = (string) ( $nomi[ $quale ] ?? '' );

	prova_anim( "$quale parte da {$angolo}deg, quindi il nome deve finire con \"$atteso\"", true, str_ends_with( $dichiarato, $atteso ) );
}

echo "\nQuello che arriva da fuori\n";
prova_anim( 'un tipo previsto passa', true, Animazioni::valida( 'flip-up' ) );
prova_anim( 'uno inventato no', false, Animazioni::valida( 'esplodi' ) );
prova_anim( 'la stringa vuota no', false, Animazioni::valida( '' ) );
prova_anim( 'un numero no', false, Animazioni::valida( 7 ) );

echo "\n======================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
