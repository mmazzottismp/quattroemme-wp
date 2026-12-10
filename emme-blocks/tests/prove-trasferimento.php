<?php
/**
 * Prove su quello che porta fuori e porta dentro le definizioni.
 *
 * COSA PROVA QUESTO FILE, e cosa no.
 *
 * La parte che **costruisce** - il JSON delle definizioni e il file PHP che
 * le ridichiara senza il plugin - non chiama WordPress, e qui si prova
 * quella. Il file PHP generato viene anche passato al controllo di sintassi
 * di PHP: un file che non si apre non serve a niente, e sarebbe un difetto
 * che si scopre solo il giorno in cui un cliente ne ha bisogno.
 *
 * Quello che qui non si puo' provare, e che va guardato su un sito vero: che
 * il file messo in `mu-plugins/` faccia ricomparire i contenuti.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_trasferimento( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

if ( ! function_exists( '__' ) ) {
	/**
	 * Sostituta: restituisce il testo com'e'.
	 *
	 * @param string $testo   Il testo.
	 * @param string $dominio Il dominio delle traduzioni.
	 * @return string
	 */
	function __( $testo, $dominio = null ) { // phpcs:ignore WordPress.NamingConventions
		unset( $dominio );

		return (string) $testo;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	/**
	 * Sostituta: non aggancia niente.
	 *
	 * @param mixed ...$tutto Gli argomenti, che qui non servono.
	 * @return bool
	 */
	function add_action( ...$tutto ) { // phpcs:ignore WordPress.NamingConventions
		unset( $tutto );

		return true;
	}
}

require_once dirname( __DIR__ ) . '/inc/Tipi/Definizioni.php';
require_once dirname( __DIR__ ) . '/inc/Tipi/Registro.php';
require_once dirname( __DIR__ ) . '/inc/Campi/Definizioni.php';
require_once dirname( __DIR__ ) . '/inc/Campi/Registro.php';
require_once dirname( __DIR__ ) . '/inc/Trasferimento.php';

use Emme\Trasferimento;

echo "\nPortare fuori le definizioni\n============================\n\n";

echo "Scrivere un array in PHP leggibile\n";

prova_trasferimento( 'una stringa', "'ciao'", Trasferimento::scrivi_array( 'ciao' ) );
prova_trasferimento( 'un numero', '42', Trasferimento::scrivi_array( 42 ) );
prova_trasferimento( 'un vero', 'true', Trasferimento::scrivi_array( true ) );
prova_trasferimento( 'un falso', 'false', Trasferimento::scrivi_array( false ) );
prova_trasferimento( 'il niente', 'null', Trasferimento::scrivi_array( null ) );
prova_trasferimento( 'un array vuoto', 'array()', Trasferimento::scrivi_array( array() ) );

/*
 * L'apostrofo e la barra rovesciata chiudono la stringa a meta' se non
 * vengono protetti, e il file generato non si apre piu'. E' lo stesso
 * infortunio degli script scritti dentro a un heredoc, dall'altra parte.
 */
echo "\nE i caratteri che romperebbero il file\n";

prova_trasferimento(
	"un apostrofo si protegge",
	"'l\\'evento'",
	Trasferimento::scrivi_array( "l'evento" )
);

prova_trasferimento(
	'e la barra rovesciata pure',
	"'a\\\\b'",
	Trasferimento::scrivi_array( 'a\\b' )
);

echo "\nUn elenco e un dizionario si scrivono diversi\n";

prova_trasferimento(
	'un elenco non scrive le chiavi',
	"array(\n\t'uno',\n\t'due',\n)",
	Trasferimento::scrivi_array( array( 'uno', 'due' ) )
);

prova_trasferimento(
	'un dizionario le scrive',
	"array(\n\t'chiave' => 'valore',\n)",
	Trasferimento::scrivi_array( array( 'chiave' => 'valore' ) )
);

echo "\nIl file che ridichiara tutto senza il plugin\n";

$definizioni = array(
	'formato'    => Trasferimento::FORMATO,
	'tipi'       => array(
		array(
			'nome'      => 'prodotto',
			'singolare' => "L'articolo",
			'plurale'   => 'Prodotti',
			'icona'     => 'dashicons-cart',
			'indirizzo' => 'prodotti',
			'supporti'  => array( 'title', 'editor' ),
			'archivio'  => true,
			'adAlbero'  => false,
		),
	),
	'tassonomie' => array(
		array(
			'nome'      => 'famiglia',
			'singolare' => 'Famiglia',
			'plurale'   => 'Famiglie',
			'indirizzo' => 'famiglie',
			'tipi'      => array( 'prodotto' ),
			'adAlbero'  => true,
		),
	),
	'campi'      => array(
		array(
			'chiave'    => 'prezzo',
			'nome'      => 'Prezzo',
			'tipo'      => 'numero',
			'aiuto'     => '',
			'opzioni'   => array(),
			'tipi_post' => array( 'prodotto' ),
		),
	),
);

$generato = Trasferimento::mu_plugin( $definizioni );

prova_trasferimento( 'comincia come un file PHP', true, str_starts_with( $generato, '<?php' ) );
prova_trasferimento( 'si presenta come plugin', true, str_contains( $generato, 'Plugin Name:' ) );
prova_trasferimento( 'dichiara la licenza', true, str_contains( $generato, 'GPL-2.0-or-later' ) );

prova_trasferimento( 'registra il tipo', true, str_contains( $generato, "register_post_type( 'prodotto'" ) );
prova_trasferimento( 'registra la tassonomia', true, str_contains( $generato, "register_taxonomy( 'famiglia'" ) );
prova_trasferimento( 'registra il campo', true, str_contains( $generato, "'prezzo'," ) );

/*
 * Il campo non si vede nemmeno nel riquadro classico di WordPress se il tipo
 * non dichiara il supporto: e' lo stesso difetto che il 09/12/2026 ha fatto
 * sparire il pannello dei Campi senza nessun messaggio.
 */
prova_trasferimento(
	'e accende il supporto che fa comparire i campi',
	true,
	str_contains( $generato, "add_post_type_support( 'prodotto', 'custom-fields' )" )
);

/*
 * Due plugin che registrano lo stesso tipo non danno errore: il secondo
 * SOSTITUISCE il primo in silenzio. Il file generato deve quindi farsi da
 * parte, se no spegnerebbe quello vero mentre e' acceso.
 */
echo "\nE non pesta i piedi al plugin, se e acceso\n";

prova_trasferimento( 'controlla se il tipo esiste gia', true, str_contains( $generato, "if ( ! post_type_exists( 'prodotto' ) )" ) );
prova_trasferimento( 'e anche la tassonomia', true, str_contains( $generato, "if ( ! taxonomy_exists( 'famiglia' ) )" ) );

/*
 * Si dichiara su `init`, come fa il plugin, e prima di lui: un tipo
 * registrato dopo che WordPress ha gia' costruito il menu non compare.
 */
prova_trasferimento( 'si aggancia a init', true, str_contains( $generato, "add_action( 'init'" ) );

echo "\nE non chiama niente di nostro\n";

/*
 * Il senso di questo file e' che funzioni SENZA il plugin. Se dentro ci
 * finisse una nostra classe, il giorno in cui serve davvero non si
 * aprirebbe nemmeno.
 */
prova_trasferimento( 'niente namespace nostro', false, str_contains( $generato, 'Emme\\' ) );
prova_trasferimento( 'niente classi nostre', false, str_contains( $generato, 'Registro::' ) );

echo "\nIl file generato si apre davvero\n";

/*
 * La prova che conta. Un file PHP che non compila e' inservibile, e la cosa
 * si scoprirebbe il giorno in cui un cliente ci conta sopra. Lo si scrive e
 * lo si passa al controllo di sintassi di PHP.
 */
$temporaneo = tempnam( sys_get_temp_dir(), 'emme' ) . '.php';

file_put_contents( $temporaneo, $generato );

$uscita  = array();
$risposta = 0;

exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $temporaneo ), $uscita, $risposta );

unlink( $temporaneo );

prova_trasferimento( 'PHP lo compila senza errori', 0, $risposta );

echo "\nLe apostrofi nei nomi non lo rompono\n";

/*
 * «L'articolo» ha un apostrofo, ed e' il genere di nome che un cliente
 * italiano scrive senza pensarci. Se non viene protetto, la stringa si
 * chiude a meta'.
 */
prova_trasferimento( "l'etichetta con l'apostrofo c'e", true, str_contains( $generato, "l\\'articolo" ) || str_contains( $generato, "L\\'articolo" ) );

echo "\nUn'etichetta ostile non esce dal commento\n";

/*
 * `?>` DENTRO A UN COMMENTO DI RIGA CHIUDE DAVVERO IL BLOCCO PHP.
 *
 * E' una stranezza di PHP che non si indovina: `// nota ?> roba` finisce il
 * commento E il blocco, e quello che segue diventa contenuto del file. Lo
 * stesso fa un a capo.
 *
 * Chi scrive le etichette e' un amministratore, che sul suo sito potrebbe
 * gia' fare di tutto. Ma questo file ESCE dal sito e viene installato su un
 * altro: quello che attraversa un confine si tratta come ostile.
 */
prova_trasferimento( 'il segno che chiude PHP sparisce', 'Prodotti cattivo', Trasferimento::commento( 'Prodotti ?> cattivo' ) );
prova_trasferimento( 'e anche quello che lo apre', 'Prodotti php', Trasferimento::commento( 'Prodotti <?php' ) );
prova_trasferimento( 'un a capo diventa uno spazio', 'uno due', Trasferimento::commento( "uno\ndue" ) );

$ostile = $definizioni;

$ostile['tipi'][0]['plurale']   = "Prodotti ?> <?php system('rm -rf /'); // ";
$ostile['tipi'][0]['singolare'] = "Prodotto\n*/ echo 'fuori';";
$ostile['campi'][0]['nome']     = 'Prezzo ?> rotto';

$con_ostile = Trasferimento::mu_plugin( $ostile );

/*
 * ATTENZIONE A COSA SI CHIEDE.
 *
 * `?>` dentro a una stringa fra apici singoli e' TESTO, non codice: se un
 * amministratore chiama un tipo «Prodotti ?> cattivo», quella e' l'etichetta
 * che voleva, e nel file generato compare dentro agli apici dove non fa
 * niente. Pretendere che sparisca dall'intero file sarebbe pretendere che il
 * generatore cambi i dati del cliente.
 *
 * Il punto dove fa male e' UNO SOLO: i commenti. Quindi si controlla li'.
 */
$righe_di_commento = array_filter(
	explode( "\n", $con_ostile ),
	static function ( $riga ) {
		return str_starts_with( ltrim( $riga ), '//' );
	}
);

$commenti_pericolosi = array_values(
	array_filter(
		$righe_di_commento,
		static function ( $riga ) {
			return str_contains( $riga, '?>' ) || str_contains( $riga, '<?' );
		}
	)
);

prova_trasferimento( 'nessun commento contiene il segno che chiude PHP', array(), $commenti_pericolosi );
prova_trasferimento( 'e ci sono dei commenti da controllare', true, count( $righe_di_commento ) > 0 );

$temporaneo_ostile = tempnam( sys_get_temp_dir(), 'emme' ) . '.php';

file_put_contents( $temporaneo_ostile, $con_ostile );

$uscita_ostile  = array();
$risposta_ostile = 0;

exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $temporaneo_ostile ), $uscita_ostile, $risposta_ostile );

unlink( $temporaneo_ostile );

prova_trasferimento( 'e il file si apre lo stesso', 0, $risposta_ostile );

echo "\nUn nome interno storto fa saltare la voce, non rompe il file\n";

/*
 * I nomi passano gia' dalla validazione quando si salvano. Qui si
 * ricontrollano, perche' fra il salvataggio e l'esportazione ci sono un
 * database e tutto quello che puo' scriverci dentro.
 */
prova_trasferimento( 'un nome normale va bene', true, Trasferimento::nome_buono( 'prodotto' ) );
prova_trasferimento( 'con il trattino anche', true, Trasferimento::nome_buono( 'mio-tipo' ) );
prova_trasferimento( 'un apostrofo no', false, Trasferimento::nome_buono( "pro'dotto" ) );
prova_trasferimento( 'che comincia con un numero no', false, Trasferimento::nome_buono( '1tipo' ) );
prova_trasferimento( 'vuoto no', false, Trasferimento::nome_buono( '' ) );
prova_trasferimento( 'che non e una stringa no', false, Trasferimento::nome_buono( array( 'x' ) ) );

$storto = $definizioni;

$storto['tipi'][0]['nome'] = "prodotto' ); echo 'fuori";

$con_storto = Trasferimento::mu_plugin( $storto );

prova_trasferimento( 'la voce storta non viene scritta', false, str_contains( $con_storto, "echo 'fuori" ) );
prova_trasferimento( 'e il file lo dichiara', true, str_contains( $con_storto, 'ATTENZIONE' ) );

echo "\n=================\nPassate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
