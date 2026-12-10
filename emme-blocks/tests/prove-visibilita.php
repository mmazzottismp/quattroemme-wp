<?php
/**
 * Prove su chi puo' vedere cosa, nei blocchetti che disegnano un articolo.
 *
 * PERCHE' ESISTE QUESTO FILE.
 *
 * Il 16/11/2026, subito dopo il commit, una revisione automatica ha trovato
 * tre buchi nei blocchetti appena scritti. Erano tutti e tre veri, e tutti e
 * tre della stessa famiglia: **una funzione di WordPress che sembra
 * rispondere alla domanda giusta e invece risponde a un'altra**.
 *
 * 1. `is_post_publicly_viewable()` guarda il tipo di contenuto e lo stato, e
 *    **non** la password. Un articolo pubblicato e protetto, per lei, e'
 *    pubblicamente visibile - ed e' giusto, perche' negli elenchi WordPress
 *    lo mostra davvero. Ma `dato-riassunto` non passa da
 *    `get_the_excerpt()`: legge `post_excerpt` e, quando e' vuoto,
 *    `post_content` **grezzi** dall'oggetto dell'articolo. Di un articolo
 *    protetto sarebbero uscite le prime venticinque parole del testo.
 * 2. «comincia per sottolineatura» non e' il controllo dei campi protetti:
 *    `is_protected_meta()` fa quello **e** passa da un filtro, con cui un
 *    plugin dichiara protetti i campi suoi.
 * 3. `taxonomy_exists()` dice di si' anche alle tassonomie interne, quelle
 *    che non si vedono da nessuna parte sul sito. La domanda giusta e'
 *    `is_taxonomy_viewable()`, che guarda `publicly_queryable`.
 *
 * COSA PROVA QUESTO FILE, e cosa no.
 *
 * Le funzioni di WordPress qui non ci sono: al loro posto ci sono delle
 * sostitute che fanno finta. Quindi queste prove dicono che **la decisione
 * nostra** e' giusta - chi chiede cosa, e in che ordine - e **non** dicono
 * niente su come WordPress calcola la password o i permessi. Quello e' suo,
 * ed e' provato da loro.
 *
 * In piu' ci sono dei controlli che leggono il sorgente dei blocchetti: sono
 * la rete perche' la regola non si perda la prossima volta che si scrive un
 * blocchetto nuovo.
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
function prova_vis( string $nome, mixed $atteso, mixed $ottenuto ): void {
	global $passate, $fallite;

	if ( $atteso === $ottenuto ) {
		++$passate;
		echo "  ok   $nome\n";

		return;
	}

	++$fallite;
	echo "  NO   $nome\n";
	echo '       atteso:   ' . var_export( $atteso, true ) . "\n";
	echo '       ottenuto: ' . var_export( $ottenuto, true ) . "\n";
}

/*
 * LE SOSTITUTE. Due interruttori globali che le prove girano, e le funzioni
 * di WordPress che li leggono.
 */
$GLOBALS['emme_con_password']   = false;
$GLOBALS['emme_puo_modificare'] = false;
$GLOBALS['emme_articolo_corrente'] = false;

if ( ! function_exists( 'post_password_required' ) ) {
	/**
	 * Sostituta: risponde quello che dice l'interruttore.
	 *
	 * @param mixed $post Ignorato.
	 * @return bool
	 */
	function post_password_required( $post = null ) { // phpcs:ignore WordPress.NamingConventions
		unset( $post );

		return (bool) $GLOBALS['emme_con_password'];
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	/**
	 * Sostituta: risponde quello che dice l'interruttore.
	 *
	 * @param string $capability Ignorata.
	 * @param mixed  ...$args    Ignorati.
	 * @return bool
	 */
	function current_user_can( $capability, ...$args ) { // phpcs:ignore WordPress.NamingConventions
		unset( $capability, $args );

		return (bool) $GLOBALS['emme_puo_modificare'];
	}
}

if ( ! function_exists( 'get_the_ID' ) ) {
	/**
	 * Sostituta: l'articolo della richiesta, se l'interruttore ne dichiara uno.
	 *
	 * @return int|false
	 */
	function get_the_ID() { // phpcs:ignore WordPress.NamingConventions
		return $GLOBALS['emme_articolo_corrente'];
	}
}

if ( ! function_exists( 'is_post_publicly_viewable' ) ) {
	/**
	 * Sostituta: qui dentro gli articoli sono sempre pubblicabili.
	 *
	 * @param mixed $post Ignorato.
	 * @return bool
	 */
	function is_post_publicly_viewable( $post = null ) { // phpcs:ignore WordPress.NamingConventions
		unset( $post );

		return true;
	}
}

if ( ! function_exists( 'get_post_type' ) ) {
	/**
	 * Sostituta.
	 *
	 * @param mixed $post Ignorato.
	 * @return string
	 */
	function get_post_type( $post = null ) { // phpcs:ignore WordPress.NamingConventions
		unset( $post );

		return 'post';
	}
}

if ( ! class_exists( 'WP_Block' ) ) {
	/**
	 * Sostituta: di tutto `WP_Block` qui serve solo il contesto.
	 */
	class WP_Block { // phpcs:ignore WordPress.NamingConventions

		/**
		 * Le informazioni che scendono dall'alto.
		 *
		 * @var array
		 */
		public array $context = array();
	}
}

require_once dirname( __DIR__ ) . '/inc/Contenuto.php';

use Emme\Contenuto;

/**
 * Un blocco finto che dichiara di parlare di un certo articolo.
 *
 * @param int $quale Identificativo dell'articolo.
 * @return WP_Block
 */
function blocco_su( int $quale ): WP_Block {
	$blocco          = new WP_Block();
	$blocco->context = array(
		'postId'   => $quale,
		'postType' => 'post',
	);

	return $blocco;
}

echo "\nLa password di un articolo\n";
echo "==========================\n";

$GLOBALS['emme_con_password']   = false;
$GLOBALS['emme_puo_modificare'] = false;

prova_vis( 'un articolo senza password non e protetto', false, Contenuto::protetto( blocco_su( 7 ) ) );

$GLOBALS['emme_con_password'] = true;

prova_vis( 'con la password, e protetto', true, Contenuto::protetto( blocco_su( 7 ) ) );

$GLOBALS['emme_puo_modificare'] = true;

prova_vis( 'ma chi lo puo modificare lo legge lo stesso', false, Contenuto::protetto( blocco_su( 7 ) ) );

$GLOBALS['emme_con_password']      = false;
$GLOBALS['emme_puo_modificare']    = false;
$GLOBALS['emme_articolo_corrente'] = false;

/*
 * NESSUN ARTICOLO VUOL DIRE PROTETTO, non «libero». E' la direzione giusta
 * in cui sbagliare: un blocchetto che non sa di quale articolo parla non
 * deve mostrare niente, e `si_puo_mostrare()` lo ferma gia' - ma se un
 * domani qualcuno chiamasse `protetto()` da solo, la risposta prudente e'
 * quella che non fa uscire niente.
 */
prova_vis( 'senza nessun articolo, protetto', true, Contenuto::protetto( null ) );

echo "\nLa regola, scritta nel sorgente\n";
echo "===============================\n";

/*
 * I CONTROLLI CHE LEGGONO IL CODICE. Sono quelli che reggono fra sei mesi,
 * quando si scrivera' il settimo blocchetto: una prova sul comportamento
 * copre i blocchetti che ci sono oggi, questa copre anche quelli che non ci
 * sono ancora.
 */
$blocchetti = glob( dirname( __DIR__ ) . '/src/blocks/dato-*/render.php' );

prova_vis( 'i blocchetti trovati sono sei', 6, count( (array) $blocchetti ) );

foreach ( (array) $blocchetti as $file ) {
	$nome     = basename( dirname( $file ) );
	$sorgente = senza_commenti( (string) file_get_contents( $file ) );

	prova_vis(
		"$nome chiede se si puo mostrare",
		true,
		str_contains( $sorgente, 'Contenuto::si_puo_mostrare(' )
	);

	/*
	 * CHI LEGGE IL CONTENUTO GREZZO DEVE CHIEDERE DELLA PASSWORD.
	 *
	 * `post_content` e `post_excerpt` presi dall'oggetto dell'articolo, e i
	 * campi personalizzati presi dall'articolo in corso, non passano da
	 * nessuna protezione di WordPress. Chi li tocca fa la domanda in piu'.
	 *
	 * La fotografia in evidenza e la data non ci rientrano: li' si mostra
	 * quello che mostrano anche i blocchi del nucleo.
	 */
	$legge_grezzo = str_contains( $sorgente, 'post_content' )
		|| str_contains( $sorgente, 'post_excerpt' )
		|| str_contains( $sorgente, 'get_post_meta( \Emme\Contenuto::quale' );

	if ( $legge_grezzo ) {
		prova_vis(
			"$nome legge roba grezza, quindi chiede della password",
			true,
			str_contains( $sorgente, 'Contenuto::protetto(' )
		);
	}

	/*
	 * LE DUE FUNZIONI CHE SEMBRANO QUELLE GIUSTE E NON LO SONO. Qui si
	 * vietano per nome: e' il modo piu' corto di non ricascarci.
	 */
	prova_vis(
		"$nome non usa taxonomy_exists",
		false,
		str_contains( $sorgente, 'taxonomy_exists(' )
	);

	prova_vis(
		"$nome non si scrive a mano il controllo dei campi protetti",
		false,
		(bool) preg_match( '/str_starts_with\(\s*\$emme_chiave/', $sorgente )
	);
}

echo "\n=================\n";
echo "Passate: $passate   Fallite: $fallite\n";

exit( $fallite > 0 ? 1 : 0 );
