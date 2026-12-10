<?php
/**
 * Prove degli sfondi animati.
 *
 * Stessa impalcatura delle prove sulle animazioni di comparsa, e per la stessa
 * ragione: l'elenco dei tipi sta in un file, i disegni in un altro, e finche'
 * i due non sono legati da una prova si puo' dichiarare uno sfondo senza
 * disegnarlo. Il menu lo offrirebbe e in pagina non succederebbe niente,
 * senza nessun errore.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once __DIR__ . '/aiuti.php';
require_once dirname( __DIR__ ) . '/inc/Sfondi.php';

use Emme\Sfondi;

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_sfondo( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nProve degli sfondi animati\n==========================\n";

echo "\nL'elenco\n";
$tipi = Sfondi::tipi();

prova_sfondo( 'si legge', true, count( $tipi ) > 0 );
$lib_js    = dirname( __DIR__ ) . '/src/lib/sfondi.js';
$nomi      = mappa_dal_js( $lib_js, 'nomiSfondi' );
$etichette = mappa_dal_js( $lib_js, 'nomiGruppiSfondo' );

prova_sfondo( 'i nomi si leggono dal JavaScript', true, count( $nomi ) >= 3 );
prova_sfondo( 'ogni tipo ha un nome', array(), array_values( array_diff( array_keys( $tipi ), array_keys( $nomi ) ) ) );
prova_sfondo( 'e nessun nome avanza', array(), array_values( array_diff( array_keys( $nomi ), array_keys( $tipi ) ) ) );
$note = mappa_dal_js( $lib_js, 'noteSfondi' );

prova_sfondo( 'ogni tipo ha la sua spiegazione', array(), array_values( array_diff( array_keys( $tipi ), array_keys( $note ) ) ) );

$gruppi = Sfondi::gruppi();
$fuori  = array();
$usati  = array();

foreach ( $tipi as $nome => $voce ) {
	if ( ! isset( $voce['gruppo'] ) || ! in_array( $voce['gruppo'], $gruppi, true ) ) {
		$fuori[] = $nome;
	} else {
		$usati[ $voce['gruppo'] ] = true;
	}
}

prova_sfondo( 'ogni tipo sta in un gruppo dichiarato', array(), $fuori );
prova_sfondo( 'nessun gruppo e rimasto vuoto', array(), array_values( array_diff( $gruppi, array_keys( $usati ) ) ) );
prova_sfondo( 'ogni gruppo ha il suo nome nel JavaScript', array(), array_values( array_diff( $gruppi, array_keys( $etichette ) ) ) );

echo "\nOgni tipo dichiarato ha il suo disegno\n";

$js = (string) file_get_contents( dirname( __DIR__ ) . '/shared/sfondo-animato.js' );

// I disegni stanno dentro l'oggetto DISEGNI, uno per chiave.
preg_match( '/var DISEGNI = \{(.*?)\n\t\};/s', $js, $blocco );
$dentro = $blocco[1] ?? '';

prova_sfondo( 'l elenco dei disegni si trova nello script', true, '' !== $dentro );

preg_match_all( '/^\t\t([a-z][a-z0-9-]*): \[/m', $dentro, $trovati );
$disegnati = $trovati[1];

prova_sfondo( 'nessun tipo senza disegno', array(), array_values( array_diff( array_keys( $tipi ), $disegnati ) ) );
prova_sfondo( 'nessun disegno senza il suo tipo', array(), array_values( array_diff( $disegnati, array_keys( $tipi ) ) ) );

echo "\nI disegni usano quello che il preludio dichiara\n";

// Un disegno che usa un uniform non dichiarato non compila, e sul sito non si
// vedrebbe niente: nessun errore, solo lo sfondo fermo di riserva.
preg_match_all( '/uniform \w+ (\w+);/', $js, $dichiarati );
$noti = array_merge( $dichiarati[1], array( 'main', 'macchia', 'campo', 'gl_FragCoord', 'gl_FragColor' ) );

$sconosciuti = array();

foreach ( $disegnati as $nome ) {
	preg_match( '/^\t\t' . $nome . ': \[(.*?)\n\t\t\]\.join/ms', $dentro, $corpo );

	// Si guardano solo le parole che sembrano variabili chiamate da sole, cioe'
	// non seguite da una parentesi e non parte di un numero.
	preg_match_all( '/\b([a-z][a-zA-Z0-9_]*)\b(?! *\()/', (string) ( $corpo[1] ?? '' ), $parole );

	/*
	 * I nomi LOCALI si ricavano dal disegno stesso, invece di tenerne un
	 * elenco a mano.
	 *
	 * L'elenco a mano era una trappola: aggiungendo una variabile locale la
	 * prova diventava rossa pur essendo tutto a posto, e la tentazione era
	 * allungare l'elenco senza guardare. Cosi' invece restano rosse solo le
	 * parole che nessuno ha ne' dichiarato ne' passato, che e' il difetto
	 * vero - un uniform scritto male non compila, e sul sito non si vede
	 * niente senza un errore.
	 *
	 * Si prendono le dichiarazioni (`float a =`, `vec2 u =`) e gli argomenti
	 * delle funzioni interne (`float macchia( vec2 u, vec2 centro, ... )`).
	 */
	preg_match_all( '/\b(?:float|vec2|vec3|vec4|int|bool)\s+([a-z][a-zA-Z0-9_]*)/', (string) ( $corpo[1] ?? '' ), $locali );

	$ammessi = array_merge(
		array( 'void', 'float', 'vec2', 'vec3', 'vec4', 'int', 'bool', 'return', 'x', 'y', 'xy', 'z', 'w', 'rgb' ),
		$locali[1]
	);

	foreach ( array_unique( $parole[1] ) as $parola ) {
		// Parole chiave del linguaggio e nomi locali: non sono uniform.
		if ( in_array( $parola, $ammessi, true ) ) {
			continue;
		}

		if ( ! in_array( $parola, $noti, true ) ) {
			$sconosciuti[] = $nome . ': ' . $parola;
		}
	}
}

prova_sfondo( 'nessun disegno usa un valore che nessuno gli passa', array(), $sconosciuti );

echo "\nLo schema dice le stesse cose\n";

$schema = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/shared/emme-style.schema.json' ), true );
$enum   = $schema['$defs']['background']['properties']['animato']['properties']['tipo']['enum'] ?? array();

// "none" sta solo nello schema: e' il modo di dire "nessuno".
prova_sfondo( 'lo schema elenca gli stessi tipi', array(), array_values( array_diff( $enum, array_merge( array( 'none' ), array_keys( $tipi ) ) ) ) );
prova_sfondo( 'e non ne dimentica nessuno', array(), array_values( array_diff( array_keys( $tipi ), $enum ) ) );

echo "\nQuello che arriva da fuori\n";
prova_sfondo( 'un tipo previsto passa', true, Sfondi::valida( 'onde' ) );
prova_sfondo( 'uno inventato no', false, Sfondi::valida( 'esplodi' ) );
prova_sfondo( 'la stringa vuota no', false, Sfondi::valida( '' ) );
prova_sfondo( 'none non e un tipo', false, Sfondi::valida( 'none' ) );
prova_sfondo( 'un numero no', false, Sfondi::valida( 7 ) );

/*
 * RIMISURARE LA TELA LA CANCELLA, QUINDI SI RIDISEGNA SUBITO.
 *
 * Dare una larghezza o un'altezza nuova a un `<canvas>` ne azzera il
 * contenuto: e' il modo in cui funziona, non un difetto. Finche' qualcuno
 * non ridisegna resta trasparente.
 *
 * Il guaio e' QUANDO si ridisegna. La funzione del ridimensionamento gira
 * dopo l'impaginazione e prima che il fotogramma venga dipinto: chiedere il
 * disegno per il fotogramma DOPO vuol dire lasciar dipingere questo vuoto.
 *
 * Non si era mai notato, perche' le misure cambiano di rado. Poi la
 * fisarmonica ha cominciato ad aprirsi in 250 ms cambiando altezza a ogni
 * fotogramma. Manuel, 12/11/2026: «se apro un elemento, lo sfondo fa uno
 * sfarfallio fastidioso».
 *
 * Misurato in Chrome aprendo una riga, con una spia sul ridimensionamento
 * della tela e una sul disegno: 14 ridimensionamenti per ogni apertura, e il
 * disegno arrivava **15,3 ms dopo in media** - un fotogramma intero, sempre.
 * Ridisegnando subito sono 1-8 ms, cioe' sempre dentro allo stesso
 * fotogramma, che e' l'unica cosa che conta.
 */
/*
 * DA COSA IL DISEGNO PRENDE LA PROPRIA MISURA.
 *
 * Manuel, 12/11/2026: «se apro una riga della fisarmonica e ho lo sfondo 3D,
 * esso zooma. E' un effetto che forse mi piace, ma credo sia un bug».
 *
 * Non era un bug: i disegni prendevano la propria unita' di misura dal
 * riquadro, quindi crescendo il blocco il disegno si stirava. E' diventato
 * una scelta - «riquadro» (come e' sempre stato, ed e' il valore di partenza)
 * oppure «larghezza» - e il valore viaggia come variabile CSS, come velocita'
 * e intensita'.
 *
 * Misurato in Chrome con lo script vero, riquadro da 420: a 140 di altezza i
 * due modi sono identici (e' la proporzione di taratura), a 380 il primo ha
 * una macchia sola che riempie tutto e il secondo le tiene della loro misura.
 */
echo "\nDa cosa il disegno prende la propria misura\n";

$elenco_disegni = json_decode(
	(string) file_get_contents( dirname( __DIR__ ) . '/shared/sfondi.json' ),
	true
);

$tipi_disegni = $elenco_disegni['tipi'] ?? array();

// Le onde non rispondono alla scelta: nel fondo hanno una sfumatura
// dall'alto al basso, e quella deve coprire il blocco per definizione.
prova_sfondo( 'le onde non offrono la scelta', false, isset( $tipi_disegni['onde']['misura'] ) );
prova_sfondo( 'l aurora si', true, true === ( $tipi_disegni['aurora']['misura'] ?? false ) );
prova_sfondo( 'la nebbia si', true, true === ( $tipi_disegni['nebbia']['misura'] ?? false ) );

$disegnatore_misura = senza_commenti( (string) file_get_contents( dirname( __DIR__ ) . '/shared/sfondo-animato.js' ) );

prova_sfondo( 'il disegno ha una sua unita di misura', true, str_contains( $disegnatore_misura, 'uniform vec2 unita;' ) );
prova_sfondo( 'e sa quanto e fitto in quell unita', true, str_contains( $disegnatore_misura, 'uniform float grana;' ) );

// I due casi, scritti uno accanto all'altro.
prova_sfondo( 'con larghezza i due assi hanno la stessa misura', true, str_contains( $disegnatore_misura, 'this.uUnita, larghezza, larghezza' ) );
prova_sfondo( 'con riquadro restano i due lati', true, str_contains( $disegnatore_misura, 'this.uUnita, larghezza, altezza' ) );

// Senza la variabile si resta come si e' sempre stati: un sito gia' fatto
// non cambia aspetto perche' e' uscita questa scelta.
prova_sfondo( 'il valore di partenza e il riquadro', true, str_contains( $disegnatore_misura, "'larghezza' === stile.getPropertyValue( '--emme-sfondo-misura' ).trim()" ) );

// Le onde continuano a usare il riquadro, qualunque cosa si scelga.
prova_sfondo( 'le onde usano il riquadro comunque', true, str_contains( $disegnatore_misura, "'  vec2 u = gl_FragCoord.xy / dim;'," ) );

// E il pannello offre la scelta solo dove ha effetto.
$pannello_sfondo = senza_commenti( (string) file_get_contents( dirname( __DIR__ ) . '/src/controls/PannelloSfondo.js' ) );

prova_sfondo( 'il pannello la offre solo dove ha effetto', true, str_contains( $pannello_sfondo, 'sfondoHaMisura( tipoAnimato ) && (' ) );

echo "\nLa tela si ridisegna nello stesso fotogramma in cui si rimisura\n";

$disegnatore = senza_commenti( (string) file_get_contents( dirname( __DIR__ ) . '/shared/sfondo-animato.js' ) );

prova_sfondo(
	'dopo aver rimisurato si disegna subito',
	true,
	(bool) preg_match( '/scena\.misura\(\)\s*\)\s*\{\s*scena\.disegna\(/s', $disegnatore )
);

prova_sfondo(
	'e non si aspetta il fotogramma dopo',
	false,
	(bool) preg_match( '/emmeScena\.misura\(\);\s*\}\s*\);\s*sveglia/s', $disegnatore )
);

echo "\n==========================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
