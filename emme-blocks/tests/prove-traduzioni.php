<?php
/**
 * Prove delle traduzioni.
 *
 * Dal 09/11/2026 le stringhe sorgente sono in inglese e l'italiano e' una
 * traduzione: e' la convenzione di gettext, ed e' l'unica strada per dare il
 * plugin a qualcuno che non parla italiano.
 *
 * Il guasto tipico di questa scelta e' silenzioso: una stringa nuova scritta
 * in inglese e non messa nel catalogo non da' nessun errore — esce in inglese
 * in mezzo all'italiano, e chi la vede pensa che sia voluta. Queste prove
 * esistono per quello.
 *
 * Controllano quattro cose:
 *
 * 1. Ogni stringa marcata nel sorgente ha la sua riga nel catalogo.
 * 2. Ogni riga del catalogo serve a qualcosa: una traduzione per una stringa
 *    che non esiste piu' e' peso morto che nessuno andra' mai a togliere.
 * 3. Titoli, descrizioni e parole chiave dei blocchi sono nel catalogo: sono
 *    la prima cosa che si legge nell'inseritore, e passano da un'altra strada
 *    (block.json, non le funzioni di traduzione).
 * 4. I file prodotti, quando ci sono, dicono la stessa cosa della fonte.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

/*
 * Serve `senza_commenti()`: una prova che legge il sorgente come TESTO non
 * sa distinguere il codice da quello che ne parla.
 *
 * Il 13/11/2026 questa prova si e' lamentata di `Hide on`, una stringa che
 * non esiste piu' da nessuna parte: era rimasta dentro a un commento che
 * spiegava com'era scritta PRIMA, e quindi perche' era sbagliata. E' la
 * stessa trappola gia' presa due volte il giorno prima, sul titolo e sulla
 * fisarmonica: li' la lezione era stata imparata e questa prova era rimasta
 * fuori.
 */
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
function prova_trad( string $nome, mixed $atteso, mixed $ottenuto ): void {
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
 * Tutti i file di codice del plugin.
 *
 * @param string $radice Da dove partire.
 * @return string[] I percorsi.
 */
function file_di_codice( string $radice ): array {
	$trovati = array();
	$coda    = array( $radice );

	while ( $coda ) {
		$cartella = array_pop( $coda );

		foreach ( (array) scandir( $cartella ) as $voce ) {
			if ( '.' === $voce || '..' === $voce ) {
				continue;
			}

			$percorso = $cartella . '/' . $voce;

			if ( is_dir( $percorso ) ) {
				$coda[] = $percorso;
			} elseif ( preg_match( '/\.(js|php)$/', $voce ) ) {
				$trovati[] = $percorso;
			}
		}
	}

	return $trovati;
}

/**
 * Da letterale nel sorgente a stringa vera.
 *
 * Dentro gli apici singoli, sia il PHP sia il JavaScript riconoscono solo
 * l'apice scappato e la barra rovesciata doppia.
 *
 * @param string $letterale Il testo come sta nel sorgente.
 * @return string Il testo vero.
 */
function senza_scappamenti( string $letterale ): string {
	return str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $letterale );
}

echo "\nProve delle traduzioni\n======================\n";

$plugin   = dirname( __DIR__ );
$catalogo = json_decode( (string) file_get_contents( $plugin . '/languages/it_IT.json' ), true );

echo "\nLa fonte si legge\n";
prova_trad( 'languages/it_IT.json', true, is_array( $catalogo ) );
prova_trad( 'ha dei messaggi', true, ! empty( $catalogo['messaggi'] ) );

if ( empty( $catalogo['messaggi'] ) ) {
	echo "\n======================\n";
	echo "Passate: $passate   Fallite: $fallite\n\n";

	exit( 1 );
}

/** @var array<string, string> $messaggi */
$messaggi = $catalogo['messaggi'];

// Il carattere che gettext mette fra il contesto e il testo. Scritto come
// codice e non alla lettera: alla lettera, dentro un sorgente, e' invisibile.
$separatore = chr( 4 );

/*
 * Si raccoglie quello che il sorgente chiede di tradurre. Le due forme sono
 * `__( 'testo', 'emme-blocks' )` e `_x( 'testo', 'contesto', 'emme-blocks' )`:
 * nella seconda la chiave del catalogo porta il contesto davanti.
 */
$chieste = array();
$file    = array_merge(
	array( $plugin . '/emme-blocks.php' ),
	file_di_codice( $plugin . '/src' ),
	file_di_codice( $plugin . '/inc' ),
	// Anche i pattern: il loro testo passa da esc_html__ come tutto il resto,
	// ed e' la parte che si legge per prima quando si compone una pagina.
	file_di_codice( $plugin . '/patterns' )
);

$plurali = array();

foreach ( $file as $percorso ) {
	$sorgente = senza_commenti( (string) file_get_contents( $percorso ) );
	$nome     = str_replace( $plugin . '/', '', str_replace( '\\', '/', $percorso ) );

	// Con contesto. Si cercano per prime: la forma senza contesto
	// combacerebbe anche con queste.
	if ( preg_match_all( "/\b_x\(\s*\n?\s*'((?:[^'\\\\]|\\\\.)*)',\s*\n?\s*'((?:[^'\\\\]|\\\\.)*)'/", $sorgente, $trovate, PREG_SET_ORDER ) ) {
		foreach ( $trovate as $una ) {
			$chiave             = senza_scappamenti( $una[2] ) . $separatore . senza_scappamenti( $una[1] );
			$chieste[ $chiave ] = $nome;
		}
	}

	// Senza contesto.
	if ( preg_match_all( "/\b(?:__|esc_html__|esc_attr__)\(\s*\n?\s*'((?:[^'\\\\]|\\\\.)*)'/", $sorgente, $trovate, PREG_SET_ORDER ) ) {
		foreach ( $trovate as $una ) {
			$chiave             = senza_scappamenti( $una[1] );
			$chieste[ $chiave ] = $nome;
		}
	}

	/*
	 * I PLURALI, che il nostro catalogo non sa fare.
	 *
	 * `_n()` e `_nx()` vogliono **due** forme per ogni voce - una per il
	 * singolare e una per il plurale - e il nostro catalogo e' una tabella
	 * piatta: una chiave, una traduzione. Una stringa dentro a `_n()`
	 * resterebbe in inglese senza che niente lo dica, perche' questa prova
	 * non la raccoglie nemmeno.
	 *
	 * Fino al 15/11/2026 era un buco: avevo scritto un `_n()` nell'elenco e
	 * a lamentarsi e' stata un'altra prova, quella delle righe inutili, per
	 * un motivo che non c'entrava. Adesso lo si dice chiaro.
	 */
	if ( preg_match( "/\b_nx?\(/", $sorgente ) ) {
		$plurali[] = $nome;
	}
}

echo "\nOgni stringa del sorgente ha la sua traduzione\n";

prova_trad( 'il sorgente ha stringhe da tradurre', true, count( $chieste ) > 250 );
prova_trad( 'nessun plurale: il catalogo non li sa fare', array(), $plurali );

$senza = array();

foreach ( $chieste as $chiave => $dove ) {
	if ( ! array_key_exists( $chiave, $messaggi ) ) {
		$senza[] = $dove . ': ' . str_replace( $separatore, ' [contesto] ', substr( $chiave, 0, 70 ) );
	}
}

prova_trad( 'nessuna stringa senza traduzione', array(), $senza );

/*
 * Titoli, descrizioni e parole chiave non passano dalle funzioni di
 * traduzione: WordPress le traduce leggendo block.json e il textdomain
 * dichiarato dentro. Vanno quindi controllati a parte, ed e' facile
 * dimenticarsene — sono anche la prima cosa che si legge nell'inseritore.
 *
 * E vanno controllati CON IL CONTESTO. Questa prova e' nata sbagliata: il
 * 09/11/2026 cercava le stringhe cosi' com'erano, le trovava nel catalogo
 * (perche' le stesse parole comparivano anche altrove) e diceva ok, mentre
 * nell'editor i titoli dei blocchi restavano in inglese. WordPress li cerca
 * con un contesto davanti — `block title`, `block description`,
 * `block keyword`, elencati in wp-includes/block-i18n.json — e una chiave
 * senza contesto non la guarda nemmeno.
 *
 * E' la terza volta che una prova di questo progetto passa su un difetto
 * vero: le altre due stanno nel diario.
 */
$contesti_blocco = array(
	'title'       => 'block title',
	'description' => 'block description',
	'keywords'    => 'block keyword',
);

echo "\nI blocchi sono tradotti anche nell inseritore\n";

$fuori_catalogo = array();
$blocchi        = 0;

foreach ( (array) glob( $plugin . '/src/blocks/*/block.json' ) as $percorso ) {
	$dati = json_decode( (string) file_get_contents( (string) $percorso ), true );

	if ( ! is_array( $dati ) ) {
		continue;
	}

	++$blocchi;
	$nome = $dati['name'] ?? basename( dirname( (string) $percorso ) );

	// La chiave dice da quale campo arriva, perche' il contesto da cercare
	// nel catalogo dipende dal campo.
	$da_tradurre = array();

	foreach ( array( 'title', 'description' ) as $campo ) {
		if ( ! empty( $dati[ $campo ] ) ) {
			$da_tradurre[] = array( $campo, $dati[ $campo ] );
		}
	}

	foreach ( (array) ( $dati['keywords'] ?? array() ) as $parola ) {
		$da_tradurre[] = array( 'keywords', $parola );
	}

	foreach ( $da_tradurre as $una ) {
		list( $campo, $testo ) = $una;

		if ( '' === $testo ) {
			continue;
		}

		// Le parole uguali nelle due lingue (3d, svg, media) non stanno nel
		// catalogo di proposito: tradurle in se stesse sarebbe solo peso.
		if ( preg_match( '/^[a-z0-9]+$/', $testo ) ) {
			continue;
		}

		if ( array_key_exists( $contesti_blocco[ $campo ] . $separatore . $testo, $messaggi ) ) {
			continue;
		}

		$fuori_catalogo[] = $nome . " [{$contesti_blocco[ $campo ]}]: " . substr( $testo, 0, 45 );
	}
}

prova_trad( 'i block.json si leggono', true, $blocchi >= 6 );
prova_trad( 'niente fuori dal catalogo', array(), $fuori_catalogo );

/*
 * Una traduzione per una stringa che non esiste piu' non rompe niente, e
 * proprio per questo resta li' per anni. Le parole chiave dei blocchi
 * contano come stringhe usate.
 */
echo "\nNessuna traduzione avanzata\n";

$usate = $chieste;

// I titoli dei blocchi contano come usati, ma con il loro contesto: senza
// questo le chiavi con contesto risulterebbero tutte inutili, e la prova
// chiederebbe di togliere proprio quelle che fanno funzionare l'inseritore.
foreach ( (array) glob( $plugin . '/src/blocks/*/block.json' ) as $percorso ) {
	$dati = json_decode( (string) file_get_contents( (string) $percorso ), true );

	foreach ( array( 'title', 'description' ) as $campo ) {
		if ( ! empty( $dati[ $campo ] ) ) {
			$usate[ $contesti_blocco[ $campo ] . $separatore . $dati[ $campo ] ] = 'block.json';
		}
	}

	foreach ( (array) ( $dati['keywords'] ?? array() ) as $parola ) {
		$usate[ 'block keyword' . $separatore . $parola ] = 'block.json';
	}
}

// E i titoli dei pattern, che arrivano dall'intestazione del file e li
// traduce inc/Patterns.php con i contesti del core.
foreach ( (array) glob( $plugin . '/patterns/*.php' ) as $percorso ) {
	$sorgente = (string) file_get_contents( (string) $percorso );

	foreach ( array( 'Title' => 'Pattern title', 'Description' => 'Pattern description' ) as $campo => $contesto ) {
		if ( preg_match( '/^\s*\*\s*' . $campo . ':\s*(.+)$/mi', $sorgente, $trovato ) ) {
			$usate[ $contesto . $separatore . trim( $trovato[1] ) ] = basename( (string) $percorso );
		}
	}
}

$avanzate = array_values( array_diff( array_keys( $messaggi ), array_keys( $usate ) ) );
$avanzate = array_map( static fn( $s ) => str_replace( $separatore, ' [contesto] ', substr( $s, 0, 70 ) ), $avanzate );

prova_trad( 'nessuna riga inutile nel catalogo', array(), $avanzate );

/*
 * I file che WordPress legge davvero sono prodotti, quindi non versionati: su
 * una copia appena clonata non ci sono ancora. Se ci sono, pero', devono dire
 * la stessa cosa della fonte — un catalogo aggiornato e un file prodotto
 * vecchio e' il modo piu' veloce per inseguire un difetto che non c'e'.
 */
echo "\nI file prodotti dicono la stessa cosa della fonte\n";

$prodotto = $plugin . '/languages/emme-blocks-it_IT.l10n.php';

if ( ! is_readable( $prodotto ) ) {
	echo "  --   non ci sono ancora: si producono con \"npm run traduzioni\"\n";
} else {
	$dati = include $prodotto;

	prova_trad( 'il file prodotto e un array', true, is_array( $dati ) );
	prova_trad( 'dichiara il dominio', 'emme-blocks', $dati['domain'] ?? null );
	prova_trad( 'dichiara la lingua', 'it_IT', $dati['language'] ?? null );
	prova_trad( 'ha le stesse stringhe della fonte', array(), array_values( array_diff( array_keys( $messaggi ), array_keys( $dati['messages'] ?? array() ) ) ) );
	prova_trad( 'e non ne ha di sue', array(), array_values( array_diff( array_keys( $dati['messages'] ?? array() ), array_keys( $messaggi ) ) ) );

	// Gli stessi nomi li cerca WordPress calcolando l'md5 del percorso dello
	// script dentro al plugin: uno in meno e quel blocco esce in inglese.
	$json = (array) glob( $plugin . '/languages/emme-blocks-it_IT-*.json' );

	/*
	 * NON SOLO I BLOCCHI. Il pannello dei campi personalizzati sta in
	 * build/ al primo livello, perche' non e' un blocco: contare solo
	 * build/blocks/ lo lasciava fuori, e con lui la sua traduzione.
	 */
	$js = array_merge(
		(array) glob( $plugin . '/build/blocks/*/*.js' ),
		(array) glob( $plugin . '/build/*.js' )
	);

	if ( $js ) {
		prova_trad( 'un file per ogni script compilato', count( $js ), count( $json ) );
	}
}

/*
 * L'ultima: il plugin deve dire a WordPress dove sono. Senza queste due
 * chiamate i file ci sono e non li legge nessuno, che e' il difetto piu'
 * frustrante di tutti — tutto a posto e niente funziona.
 */
echo "\nIl plugin dice a WordPress dove cercarle\n";

$principale = (string) file_get_contents( $plugin . '/emme-blocks.php' );
$traduzioni = (string) file_get_contents( $plugin . '/inc/Traduzioni.php' );

prova_trad( 'il file principale aggancia Traduzioni', true, str_contains( $principale, 'Traduzioni::init()' ) );
prova_trad( 'dichiara Domain Path', true, str_contains( $principale, 'Domain Path:       /languages' ) );
prova_trad( 'carica il dominio del PHP', true, str_contains( $traduzioni, 'load_plugin_textdomain' ) );
prova_trad( 'e ripunta quello del JavaScript', true, str_contains( $traduzioni, 'wp_set_script_translations' ) );

echo "\n======================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
