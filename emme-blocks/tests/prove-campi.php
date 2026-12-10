<?php
/**
 * Prove sui campi personalizzati: come si definiscono e come si ripuliscono.
 *
 * COSA PROVA QUESTO FILE, e cosa no.
 *
 * La parte che **decide** - quali definizioni sono buone, e che forma prende
 * un valore prima di essere scritto - e' scritta apposta senza chiamare
 * WordPress, e qui si prova quella. Le poche funzioni del nucleo che
 * servono (`sanitize_text_field` e le sue sorelle) sono sostituite da
 * finte: queste prove dicono che **chiamiamo la funzione giusta al momento
 * giusto**, non come WordPress la esegue.
 *
 * `ABSPATH` si dichiara qui perche' i file di `inc/Campi/` si rifiutano di
 * girare fuori da WordPress, ed e' giusto che lo facciano: chi li carica di
 * proposito, come questo banco, lo dichiara.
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
function prova_campi( string $nome, mixed $atteso, mixed $ottenuto ): void {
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
 * LE SOSTITUTE. Fanno il minimo che serve a far girare il resto; non sono
 * la pulizia di WordPress.
 */
if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * Sostituta: toglie i tag e gli spazi ai bordi.
	 *
	 * @param string $valore Il testo.
	 * @return string
	 */
	function sanitize_text_field( $valore ) { // phpcs:ignore WordPress.NamingConventions
		return trim( strip_tags( (string) $valore ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}

if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	/**
	 * Sostituta: come sopra, ma tiene gli a capo.
	 *
	 * @param string $valore Il testo.
	 * @return string
	 */
	function sanitize_textarea_field( $valore ) { // phpcs:ignore WordPress.NamingConventions
		return trim( strip_tags( (string) $valore ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}

if ( ! function_exists( 'sanitize_url' ) ) {
	/**
	 * Sostituta: NON filtra i protocolli. Quello lo fa WordPress.
	 *
	 * @param string $valore L'indirizzo.
	 * @return string
	 */
	function sanitize_url( $valore ) { // phpcs:ignore WordPress.NamingConventions
		return (string) $valore;
	}
}

$GLOBALS['emme_opzione_campi'] = array();

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * Sostituta: risponde con quello che la prova ha messo nell'interruttore.
	 *
	 * @param string $nome       Il nome dell'opzione.
	 * @param mixed  $predefinito Il valore di ripiego.
	 * @return mixed
	 */
	function get_option( $nome, $predefinito = false ) { // phpcs:ignore WordPress.NamingConventions
		unset( $nome );

		return $GLOBALS['emme_opzione_campi'] ?: $predefinito;
	}
}

/*
 * LE DUE SOSTITUTE CHE SERVONO A PROVARE LA REGISTRAZIONE.
 *
 * Non fanno il lavoro di WordPress: segnano su un foglio chi e' stato
 * chiamato e con cosa. E' quello che serve sapere - che chiamiamo la
 * funzione giusta con gli argomenti giusti - e non come WordPress la esegue.
 */
$GLOBALS['emme_supporti_accesi'] = array();
$GLOBALS['emme_meta_registrate'] = array();

if ( ! function_exists( 'add_post_type_support' ) ) {
	/**
	 * Sostituta: segna quale supporto e' stato acceso su quale tipo.
	 *
	 * @param string $tipo     Il tipo di contenuto.
	 * @param string $supporto Il supporto.
	 */
	function add_post_type_support( $tipo, $supporto ) { // phpcs:ignore WordPress.NamingConventions
		$GLOBALS['emme_supporti_accesi'][] = $tipo . ':' . $supporto;
	}
}

if ( ! function_exists( 'register_post_meta' ) ) {
	/**
	 * Sostituta: segna quale campo e' stato dichiarato su quale tipo.
	 *
	 * @param string $tipo      Il tipo di contenuto.
	 * @param string $chiave    Il nome del campo.
	 * @param array  $argomenti Gli argomenti.
	 * @return bool
	 */
	function register_post_meta( $tipo, $chiave, $argomenti ) { // phpcs:ignore WordPress.NamingConventions
		$GLOBALS['emme_meta_registrate'][ $tipo . ':' . $chiave ] = $argomenti;

		return true;
	}
}

require_once dirname( __DIR__ ) . '/inc/Campi/Definizioni.php';
require_once dirname( __DIR__ ) . '/inc/Campi/Registro.php';
require_once dirname( __DIR__ ) . '/inc/Campi/Schermata.php';

use Emme\Campi\Definizioni;
use Emme\Campi\Registro;
use Emme\Campi\Schermata;

echo "\nQuali definizioni si tengono\n";
echo "============================\n";

prova_campi(
	'un campo scritto bene passa',
	array(
		array(
			'chiave'   => 'date_corso',
			'nome'     => 'Date del corso',
			'tipo'     => 'testo',
			'aiuto'    => '',
			'opzioni'  => array(),
			'tipiPost' => array( 'post' ),
		),
	),
	Definizioni::valida(
		array(
			array(
				'chiave' => 'date_corso',
				'nome'   => 'Date del corso',
				'tipo'   => 'testo',
			),
		)
	)
);

prova_campi(
	'un nome con uno spazio viene scartato',
	0,
	count( Definizioni::valida( array( array( 'chiave' => 'date corso' ) ) ) )
);

prova_campi(
	'un nome con un accento viene scartato',
	0,
	count( Definizioni::valida( array( array( 'chiave' => 'citta' . chr( 224 ) ) ) ) )
);

/*
 * LA SOTTOLINEATURA DAVANTI e' la cosa piu' importante di tutto il file.
 *
 * Un campo che comincia cosi' e' «protetto» per WordPress: non si mostra,
 * non esce dalle API, e il nostro `dato-campo` lo rifiuta apposta (vedi
 * prove-visibilita.php). Definirne uno vorrebbe dire riempire una casella
 * che poi in pagina non si vede mai, senza nessun errore.
 */
prova_campi(
	'un nome che comincia con una sottolineatura viene scartato',
	0,
	count( Definizioni::valida( array( array( 'chiave' => '_segreto' ) ) ) )
);

prova_campi(
	'un nome che comincia con una cifra viene scartato',
	0,
	count( Definizioni::valida( array( array( 'chiave' => '1luogo' ) ) ) )
);

prova_campi(
	'le maiuscole diventano minuscole',
	'luogo',
	Definizioni::valida( array( array( 'chiave' => 'Luogo' ) ) )[0]['chiave']
);

prova_campi(
	'lo stesso nome due volte conta una volta sola',
	1,
	count( Definizioni::valida( array( array( 'chiave' => 'luogo' ), array( 'chiave' => 'luogo' ) ) ) )
);

prova_campi(
	'un campo senza etichetta prende il proprio nome',
	'luogo',
	Definizioni::valida( array( array( 'chiave' => 'luogo' ) ) )[0]['nome']
);

prova_campi(
	'un tipo che non esiste diventa testo',
	'testo',
	Definizioni::valida( array( array( 'chiave' => 'luogo', 'tipo' => 'colore' ) ) )[0]['tipo']
);

prova_campi(
	'un campo a scelta senza scelte non e un campo',
	0,
	count( Definizioni::valida( array( array( 'chiave' => 'livello', 'tipo' => 'scelta' ) ) ) )
);

prova_campi(
	'le scelte si possono scrivere a righe',
	array( 'Base', 'Avanzato' ),
	Definizioni::valida(
		array( array( 'chiave' => 'livello', 'tipo' => 'scelta', 'opzioni' => "Base\nAvanzato\n" ) )
	)[0]['opzioni']
);

prova_campi(
	'una scelta ripetuta conta una volta',
	array( 'Base' ),
	Definizioni::valida(
		array( array( 'chiave' => 'livello', 'tipo' => 'scelta', 'opzioni' => array( 'Base', ' Base ', '' ) ) )
	)[0]['opzioni']
);

prova_campi(
	'le scelte di un campo che non e a scelta si buttano',
	array(),
	Definizioni::valida(
		array( array( 'chiave' => 'luogo', 'tipo' => 'testo', 'opzioni' => array( 'Base' ) ) )
	)[0]['opzioni']
);

prova_campi(
	'senza dire dove, un campo va sugli articoli',
	array( 'post' ),
	Definizioni::valida( array( array( 'chiave' => 'luogo' ) ) )[0]['tipiPost']
);

prova_campi(
	'i tipi di contenuto scritti male si buttano, e resta il ripiego',
	array( 'post' ),
	Definizioni::valida(
		array( array( 'chiave' => 'luogo', 'tipiPost' => array( 'NON VALIDO!' ) ) )
	)[0]['tipiPost']
);

prova_campi(
	'due tipi di contenuto restano due',
	array( 'post', 'page' ),
	Definizioni::valida(
		array( array( 'chiave' => 'luogo', 'tipiPost' => array( 'post', 'page', 'post' ) ) )
	)[0]['tipiPost']
);

$troppi = array();

for ( $i = 0; $i < Definizioni::MASSIMO + 10; $i++ ) {
	$troppi[] = array( 'chiave' => 'campo_' . $i );
}

prova_campi(
	'oltre il massimo si taglia',
	Definizioni::MASSIMO,
	count( Definizioni::valida( $troppi ) )
);

prova_campi(
	'quello che non e nemmeno un elenco si salta',
	0,
	count( Definizioni::valida( array( 'ciao', 42, null ) ) )
);

echo "\nI campi che valgono per un tipo di contenuto\n";
echo "============================================\n";

$GLOBALS['emme_opzione_campi'] = array(
	array( 'chiave' => 'luogo', 'tipiPost' => array( 'post' ) ),
	array( 'chiave' => 'prezzo', 'tipiPost' => array( 'page' ) ),
	array( 'chiave' => 'ovunque', 'tipiPost' => array( 'post', 'page' ) ),
);

prova_campi(
	'gli articoli ne vedono due',
	array( 'luogo', 'ovunque' ),
	array_column( Definizioni::per_tipo_post( 'post' ), 'chiave' )
);

prova_campi(
	'le pagine ne vedono due diversi',
	array( 'prezzo', 'ovunque' ),
	array_column( Definizioni::per_tipo_post( 'page' ), 'chiave' )
);

prova_campi(
	'un tipo di contenuto che non li usa non ne vede nessuno',
	array(),
	array_column( Definizioni::per_tipo_post( 'corso' ), 'chiave' )
);

$GLOBALS['emme_opzione_campi'] = array();

echo "\nCome si ripulisce un valore prima di scriverlo\n";
echo "==============================================\n";

/**
 * Scorciatoia: una definizione minima di un certo tipo.
 *
 * @param string   $tipo    Il tipo di campo.
 * @param string[] $opzioni Le scelte, se e' un campo a scelta.
 * @return array<string, mixed>
 */
function campo_di( string $tipo, array $opzioni = array() ): array {
	return array(
		'chiave'  => 'prova',
		'tipo'    => $tipo,
		'opzioni' => $opzioni,
	);
}

prova_campi( 'un testo perde gli spazi ai bordi', 'Arsie', Registro::pulisci( campo_di( 'testo' ), '  Arsie  ' ) );
prova_campi( 'un testo perde i tag', 'ciao', Registro::pulisci( campo_di( 'testo' ), '<b>ciao</b>' ) );

prova_campi( 'un numero scritto come testo diventa numero', 12.5, Registro::pulisci( campo_di( 'numero' ), '12.5' ) );
prova_campi( 'quello che non e un numero diventa zero', 0.0, Registro::pulisci( campo_di( 'numero' ), 'dodici' ) );

prova_campi( 'un si e vero', true, Registro::pulisci( campo_di( 'sino' ), '1' ) );
prova_campi( 'un vuoto e falso', false, Registro::pulisci( campo_di( 'sino' ), '' ) );

prova_campi( 'una data nella forma giusta passa', '2026-09-19', Registro::pulisci( campo_di( 'data' ), '2026-09-19' ) );

/*
 * «19/09/2026» NON SI INTERPRETA.
 *
 * Non e' pigrizia: «03/04» e' il 3 aprile per un italiano e il 4 marzo per
 * un americano, e indovinare vuol dire sbagliare in silenzio. La casella del
 * pannello e' un selettore di data, quindi nella forma giusta ci arriva da
 * sola.
 */
prova_campi( 'una data scritta all italiana viene scartata', '', Registro::pulisci( campo_di( 'data' ), '19/09/2026' ) );
prova_campi( 'una data inventata viene scartata', '', Registro::pulisci( campo_di( 'data' ), 'il mese prossimo' ) );

prova_campi(
	'una scelta prevista passa',
	'Base',
	Registro::pulisci( campo_di( 'scelta', array( 'Base', 'Avanzato' ) ), 'Base' )
);

prova_campi(
	'una scelta non prevista non passa',
	'',
	Registro::pulisci( campo_di( 'scelta', array( 'Base', 'Avanzato' ) ), 'Fuori elenco' )
);

prova_campi( 'un elenco al posto di un testo diventa vuoto', '', Registro::pulisci( campo_di( 'testo' ), array( 'a', 'b' ) ) );

echo "\nI tipi, detti come li dice WordPress\n";
echo "====================================\n";

prova_campi( 'un numero e un number', 'number', Registro::tipo_rest( 'numero' ) );
prova_campi( 'un si o no e un boolean', 'boolean', Registro::tipo_rest( 'sino' ) );
prova_campi( 'tutto il resto e una stringa', 'string', Registro::tipo_rest( 'data' ) );

prova_campi( 'il vuoto di un numero e zero', 0.0, Registro::vuoto( 'numero' ) );
prova_campi( 'il vuoto di un si o no e falso', false, Registro::vuoto( 'sino' ) );
prova_campi( 'il vuoto di un testo e il testo vuoto', '', Registro::vuoto( 'testo' ) );

echo "\nLe due meta che devono combaciare\n";
echo "=================================\n";

/*
 * UN TIPO AGGIUNTO IN UN POSTO SOLO non da' nessun errore: da' un tipo che
 * nessuno puo' scegliere nella schermata, oppure una voce di menu che salva
 * un tipo che poi diventa «testo». Si controlla leggendo il sorgente, che e'
 * l'unico modo di farlo senza WordPress acceso.
 */
$schermata = (string) file_get_contents( dirname( __DIR__ ) . '/inc/Campi/Schermata.php' );

preg_match( "/nomi_dei_tipi\(\): array \{\s*return array\((.*?)\);/s", $schermata, $pezzo );

$nel_menu = array();

if ( isset( $pezzo[1] ) ) {
	preg_match_all( "/'([a-z]+)'\s*=>/", $pezzo[1], $trovati );
	$nel_menu = $trovati[1];
}

prova_campi( 'nel menu ci sono tutti i tipi, e nello stesso ordine', Definizioni::TIPI, $nel_menu );

/*
 * IL NOME DEL FILE COMPILATO sta in due posti: nella configurazione della
 * compilazione e nel PHP che lo accoda. Se divergono, il pannello non si
 * carica e l'editor non dice niente.
 */
$webpack = (string) file_get_contents( dirname( __DIR__ ) . '/webpack.config.js' );

prova_campi(
	'la compilazione e il PHP chiamano il pannello allo stesso modo',
	true,
	str_contains( $webpack, "'" . Registro::FILE . "'" )
);

prova_campi(
	'e il file compilato c e davvero',
	true,
	file_exists( dirname( __DIR__ ) . '/build/' . Registro::FILE . '.js' )
);

echo "\nUna riga toccata solo nelle spunte\n";
echo "==================================\n";

/*
 * IL DIFETTO DEL 26/11/2026, trovato da Manuel usando la schermata.
 *
 * Aveva spuntato «Prodotto» nella colonna «Dove compare» su una riga dove
 * non aveva scritto il nome - il `date_corso` che si legge li' e' il testo
 * grigio di esempio, non un campo gia' creato - e aveva salvato. La spunta
 * era tornata indietro, e la schermata aveva detto «Salvato»: quella riga
 * non si contava nemmeno come tentativo, perche' si guardavano solo le due
 * caselle di testo.
 */
$riga_nuova = array(
	'chiave'   => '',
	'nome'     => '',
	'tipo'     => 'testo',
	'aiuto'    => '',
	'opzioni'  => '',
	'tipiPost' => array( 'post' ),
);

prova_campi( 'la riga vuota in fondo non e un tentativo', true, Schermata::pare_intonsa( $riga_nuova ) );

prova_campi(
	'ma spuntare un altro tipo di contenuto la rende toccata',
	false,
	Schermata::pare_intonsa( array_merge( $riga_nuova, array( 'tipiPost' => array( 'post', 'prodotto' ) ) ) )
);

prova_campi(
	'e anche cambiare il tipo di campo',
	false,
	Schermata::pare_intonsa( array_merge( $riga_nuova, array( 'tipo' => 'data' ) ) )
);

prova_campi(
	'e anche scrivere solo il testo di aiuto',
	false,
	Schermata::pare_intonsa( array_merge( $riga_nuova, array( 'aiuto' => 'Scrivi le date' ) ) )
);

prova_campi(
	'e anche scrivere solo l etichetta',
	false,
	Schermata::pare_intonsa( array_merge( $riga_nuova, array( 'nome' => 'Date del corso' ) ) )
);

prova_campi(
	'una riga arrivata senza niente dentro resta intonsa',
	true,
	Schermata::pare_intonsa( array() )
);

/*
 * TOGLIERE TUTTE LE SPUNTE non si distingue dal non averle toccate, e va
 * bene cosi': la validazione in quel caso rimette «Articolo», quindi il
 * risultato e' lo stesso della riga nuova e non c'e' niente da segnalare.
 */
prova_campi(
	'togliere tutte le spunte torna come la riga nuova',
	true,
	Schermata::pare_intonsa( array_merge( $riga_nuova, array( 'tipiPost' => array() ) ) )
);

echo "\nIl supporto che fa comparire il pannello\n";
echo "========================================\n";

/*
 * IL DIFETTO DEL 26/11/2026.
 *
 * Manuel aveva definito un campo per «Prodotti», la definizione era giusta,
 * e nell'editor il riquadro «Campi quattroemme» non c'era. Il motivo sta nel
 * nucleo, `class-wp-rest-posts-controller.php`:
 *
 *     case 'custom-fields':
 *         $schema['properties']['meta'] = $this->meta->get_field_schema();
 *
 * Le API REST espongono i campi personalizzati **solo se il tipo di
 * contenuto dichiara `custom-fields`**. Senza, la risposta non ha nessun
 * `meta`, il pannello non trova dove scrivere e si nasconde: nessun errore,
 * nessun avviso, e la definizione del campo intanto e' a posto.
 *
 * Un tipo creato dalla nostra schermata quel supporto ce l'ha solo se
 * qualcuno ha spuntato «Campi personalizzati», che sembra un di piu'.
 */
$GLOBALS['emme_opzione_campi'] = array(
	array(
		'chiave'   => 'lunghezza',
		'nome'     => 'Lunghezza',
		'tipo'     => 'numero',
		'tipiPost' => array( 'post', 'prodotto' ),
	),
);

$GLOBALS['emme_supporti_accesi'] = array();
$GLOBALS['emme_meta_registrate'] = array();

Registro::registra();

prova_campi(
	'il tipo di contenuto si prende da solo il supporto dei campi',
	true,
	in_array( 'prodotto:custom-fields', $GLOBALS['emme_supporti_accesi'], true )
);

prova_campi(
	'e lo stesso vale per gli articoli',
	true,
	in_array( 'post:custom-fields', $GLOBALS['emme_supporti_accesi'], true )
);

prova_campi(
	'il campo e dichiarato su tutti e due i tipi',
	true,
	isset( $GLOBALS['emme_meta_registrate']['prodotto:lunghezza'] )
		&& isset( $GLOBALS['emme_meta_registrate']['post:lunghezza'] )
);

prova_campi(
	'ed e esposto alle API REST, se no l editor non lo vede',
	true,
	! empty( $GLOBALS['emme_meta_registrate']['prodotto:lunghezza']['show_in_rest'] )
);

/*
 * Nessun campo definito, nessun supporto acceso: non si tocca niente di un
 * sito dove questa roba non si usa.
 */
$GLOBALS['emme_opzione_campi'] = array();
$GLOBALS['emme_supporti_accesi'] = array();

Registro::registra();

prova_campi(
	'senza campi definiti non si accende niente a nessuno',
	array(),
	$GLOBALS['emme_supporti_accesi']
);

echo "\n=================\n";
echo "Passate: $passate   Fallite: $fallite\n";

exit( $fallite > 0 ? 1 : 0 );
