<?php
/**
 * Le prove del titolo quattroemme.
 *
 * La cosa che questo blocco deve garantire, e che nessun altro garantisce, e'
 * che **l'aspetto e il livello restino due cose separate**. E' la ragione per
 * cui esiste: nei costruttori che li mescolano - dove si sceglie «H3» e si
 * ottengono insieme una dimensione e un livello - la struttura di un
 * documento finisce decisa guardando quanto e' grande il testo, e quella
 * struttura e' la cosa che usa chi legge con un lettore di schermo per
 * muoversi nella pagina.
 *
 * Se un giorno qualcuno «semplificasse» unendo i due comandi, queste prove
 * devono diventare rosse.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_titolo( string $nome, mixed $atteso, mixed $ottenuto ): void {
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
 * da tradurre cerca la chiamata a `__()` con il testo scritto per esteso
 * dentro, e dentro a un file di dati non la trova.
 *
 * @param string $file     Percorso del file JavaScript.
 * @param string $funzione Nome della funzione che restituisce la mappa.
 * @return array<string, string> chiave => testo inglese.
 */
function mappa_titoli( string $file, string $funzione ): array {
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

echo "\nProve del titolo quattroemme\n============================\n";

$plugin  = dirname( __DIR__ );
$tema    = dirname( __DIR__, 2 ) . '/emme-theme';
$blocco  = $plugin . '/src/blocks/heading';

$libreria = json_decode( (string) @file_get_contents( $plugin . '/shared/titoli.json' ), true );
$aspetti  = is_array( $libreria ) ? array_keys( $libreria['aspetti'] ?? array() ) : array();
$livelli  = is_array( $libreria ) ? ( $libreria['livelli'] ?? array() ) : array();

prova_titolo( 'la libreria si legge', 6, count( $aspetti ) );

// ---------------------------------------------------------------------------
echo "\nOgni aspetto ha nome e spiegazione\n";

$lib_js  = $plugin . '/src/lib/titoli.js';
$nomi    = mappa_titoli( $lib_js, 'nomiAspetti' );
$note    = mappa_titoli( $lib_js, 'noteAspetti' );

prova_titolo( 'i nomi si leggono dal JavaScript', true, count( $nomi ) === count( $aspetti ) );
prova_titolo( 'ogni aspetto ha un nome', array(), array_values( array_diff( $aspetti, array_keys( $nomi ) ) ) );
prova_titolo( 'e nessun nome avanza', array(), array_values( array_diff( array_keys( $nomi ), $aspetti ) ) );
prova_titolo( 'ogni aspetto ha una spiegazione', array(), array_values( array_diff( $aspetti, array_keys( $note ) ) ) );

// ---------------------------------------------------------------------------
echo "\nL aspetto e il livello sono due comandi separati\n";

$edit = (string) @file_get_contents( $blocco . '/edit.js' );
$json = json_decode( (string) @file_get_contents( $blocco . '/block.json' ), true );

prova_titolo( 'l aspetto e un attributo suo', true, isset( $json['attributes']['aspetto'] ) );
prova_titolo( 'il livello e un attributo suo', true, isset( $json['attributes']['livello'] ) );

// Due menu distinti nel pannello: se qualcuno li unisse, uno dei due
// sparirebbe e questa prova lo direbbe.
prova_titolo( 'nel pannello ci sono due menu', 2, substr_count( $edit, 'opzioniAspetto()' ) + substr_count( $edit, 'opzioniLivello()' ) );

/*
 * «p» fra i livelli non e' un di piu': e' il modo di scrivere una riga che
 * sembra un titolo senza che sia un titolo. Senza quella voce, chi vuole una
 * frase grande e' costretto a usare un h2, ed e' cosi' che si sporca la
 * struttura di una pagina.
 */
prova_titolo( 'si puo scegliere di NON essere un titolo', true, in_array( 'p', $livelli, true ) );
prova_titolo( 'e ci sono tutti e sei i livelli veri', 6, count( array_intersect( $livelli, array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) ) ) );

// Un h1 in piu' in una pagina e' il difetto di struttura piu' comune: il
// pannello lo deve dire, non lasciarlo scoprire a un controllo esterno.
prova_titolo( 'l h1 porta il suo avviso', true, str_contains( $edit, "'h1' === livello" ) );

// ---------------------------------------------------------------------------
echo "\nLe sei forme le dichiara il TEMA\n";

$theme_json = json_decode( (string) @file_get_contents( $tema . '/theme.json' ), true );
$forme      = $theme_json['settings']['custom']['titolo'] ?? array();

prova_titolo( 'il tema le dichiara tutte', array(), array_values( array_diff( $aspetti, array_keys( (array) $forme ) ) ) );

$senza_misure = array();

foreach ( (array) $forme as $nome => $forma ) {
	foreach ( array( 'dimensione', 'peso', 'interlinea', 'spaziatura', 'maiuscolo', 'carattere', 'colore' ) as $quale ) {
		if ( ! isset( $forma[ $quale ] ) ) {
			$senza_misure[] = $nome . '.' . $quale;
		}
	}
}

prova_titolo( 'e ognuna dichiara le sue sette misure', array(), $senza_misure );

/*
 * Le dimensioni non sono numeri scritti a mano: sono i preset del tema. Se
 * domani la scala tipografica cambia, i titoli la seguono. Un numero fisso
 * qui dentro vorrebbe dire un titolo che resta indietro.
 */
$a_mano = array();

foreach ( (array) $forme as $nome => $forma ) {
	if ( ! str_contains( (string) ( $forma['dimensione'] ?? '' ), 'var(--wp--preset--font-size--' ) ) {
		$a_mano[] = $nome;
	}
}

prova_titolo( 'le dimensioni vengono dalla scala del tema', array(), $a_mano );

// Il foglio del blocco deve leggere quelle variabili, se no il tema le
// dichiara e non le usa nessuno.
$foglio = (string) @file_get_contents( $blocco . '/style.scss' );

prova_titolo( 'il foglio del blocco le legge', true, str_contains( $foglio, '--wp--custom--titolo--' ) );

// ---------------------------------------------------------------------------
echo "\nQuello che arriva dalla pagina si controlla\n";

$render = (string) @file_get_contents( $blocco . '/render.php' );

prova_titolo( 'l aspetto passa dal controllo', true, str_contains( $render, 'Titoli::aspetto(' ) );
prova_titolo( 'il livello anche', true, str_contains( $render, 'Titoli::livello(' ) );
prova_titolo( 'e il peso anche', true, str_contains( $render, 'Titoli::peso(' ) );

/*
 * Il livello finisce dentro al nome di un tag: e' il posto dove una stringa
 * non controllata fa piu' danno di qualunque altro. Passa da un elenco
 * chiuso, non da una ripulitura.
 */
prova_titolo( 'il testo passa da wp_kses', true, str_contains( $render, 'wp_kses(' ) );

// Un titolo vuoto non si disegna: lascerebbe un buco alto quanto un titolo
// senza che si capisca da dove viene.
prova_titolo( 'un titolo vuoto non esce in pagina', true, str_contains( $render, 'wp_strip_all_tags( $emme_testo )' ) );

// ---------------------------------------------------------------------------
/*
 * I DUE TITOLI NON SI DEVONO CONFONDERE.
 *
 * Nel progetto ci sono due blocchi che disegnano un titolo: `emme/heading`,
 * dove il testo si scrive, e `emme/dato-titolo`, dove il testo arriva
 * dall'articolo e **non si scrive**. Il 20/11/2026 Manuel ne ha duplicato
 * uno credendo fosse l'altro e si e' bloccato: nell'elenco dei blocchi
 * avevano la stessa icona e due nomi che cominciavano tutti e due per
 * «Titolo».
 *
 * Tre cose li tengono distinti, e sono tutte e tre facili da annullare
 * senza accorgersene rinominando un blocco:
 *
 * - due icone diverse, che e' il primo segnale nell'elenco;
 * - due nomi che si staccano presto, non alla quindicesima lettera;
 * - un cartellino nell'editor che dice da dove arriva il testo.
 */
echo "\nI due titoli non si confondono\n";

$lettura = static function ( string $percorso ): array {
	$dati = json_decode( (string) @file_get_contents( $percorso ), true );

	return is_array( $dati ) ? $dati : array();
};

$blocchi    = dirname( __DIR__ ) . '/src/blocks';
$scritto    = $lettura( $blocchi . '/heading/block.json' );
$automatico = $lettura( $blocchi . '/dato-titolo/block.json' );

prova_titolo( 'i due block.json si leggono', true, '' !== ( $scritto['title'] ?? '' ) && '' !== ( $automatico['title'] ?? '' ) );
prova_titolo( 'le icone sono diverse', true, ( $scritto['icon'] ?? 'a' ) !== ( $automatico['icon'] ?? 'a' ) );

// I nomi, in italiano, che e' la lingua in cui si legge l'elenco dei blocchi.
$catalogo = json_decode( (string) @file_get_contents( dirname( __DIR__ ) . '/languages/it_IT.json' ), true );
$messaggi = is_array( $catalogo ) ? ( $catalogo['messaggi'] ?? array() ) : array();
$contesto = "block title\x04";

$titolo_scritto    = (string) ( $messaggi[ $contesto . ( $scritto['title'] ?? '' ) ] ?? '' );
$titolo_automatico = (string) ( $messaggi[ $contesto . ( $automatico['title'] ?? '' ) ] ?? '' );

prova_titolo( 'tutti e due sono tradotti', true, '' !== $titolo_scritto && '' !== $titolo_automatico );
prova_titolo( 'e sono due nomi diversi', true, $titolo_scritto !== $titolo_automatico );

// Il nome del blocco automatico deve nominare l'articolo: e' l'unica cosa
// che spiega, nell'elenco, perche' li' non si scrive.
prova_titolo( 'il nome dice da dove arriva il testo', true, str_contains( strtolower( $titolo_automatico ), 'articolo' ) );

/*
 * LA DESCRIZIONE DEVE DIRLO IN FACCIA.
 *
 * Quella di prima diceva «non uno scritto a mano», che e' vero e non aiuta:
 * dice cos'e' il testo, non che li' dentro non si scrive. Chi apre
 * l'inseritore sta leggendo per decidere se e' il blocco che gli serve.
 */
$descrizione    = (string) ( $automatico['description'] ?? '' );
$descrizione_it = (string) ( $messaggi[ "block description\x04" . $descrizione ] ?? '' );

prova_titolo( 'la descrizione dice che non si scrive', true, str_contains( strtolower( $descrizione ), 'cannot type' ) );
prova_titolo( 'e lo dice anche in italiano', true, str_contains( $descrizione_it, 'non si scrive' ) );

// Il cartellino nell'editor: compare da scelto e dice dove si cambia.
$editor = (string) @file_get_contents( $blocchi . '/dato-titolo/edit.js' );
$stile  = (string) @file_get_contents( $blocchi . '/dato-titolo/editor.scss' );

prova_titolo( 'il cartellino c e', true, str_contains( $editor, 'emme-cartellino-dato' ) );
prova_titolo( 'e si vede solo quando il blocco e scelto', true, str_contains( $editor, 'isSelected &&' ) );
prova_titolo( 'e ha un suo aspetto', true, str_contains( $stile, '.emme-cartellino-dato' ) );

// ---------------------------------------------------------------------------
echo "\n============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
