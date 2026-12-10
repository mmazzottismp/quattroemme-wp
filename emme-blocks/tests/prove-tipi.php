<?php
/**
 * Prove sui tipi di contenuto e sulle tassonomie dichiarati dalla bacheca.
 *
 * COSA PROVA QUESTO FILE, e cosa no.
 *
 * La parte che **decide** - quali definizioni sono buone e con che
 * argomenti si dichiarano a WordPress - e' scritta apposta senza chiamare
 * WordPress, e qui si prova quella. Le poche funzioni del nucleo che
 * servono sono sostituite da finte: queste prove dicono che **costruiamo le
 * cose giuste**, non come WordPress poi le esegue.
 *
 * Quello che qui non si puo' provare, e che va guardato su un sito vero:
 * che un tipo nuovo compaia nel menu, che le sue pagine rispondano, e che
 * l'editor a blocchi si apra su di lui.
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
function prova_tipi( string $nome, mixed $atteso, mixed $ottenuto ): void {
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
 * LE SOSTITUTE. Fanno il minimo che serve a far girare il resto.
 */
$GLOBALS['emme_opzioni_tipi'] = array();

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * Sostituta: risponde con quello che la prova ha messo nell'interruttore.
	 *
	 * @param string $nome        Il nome dell'opzione.
	 * @param mixed  $predefinito Il valore di ripiego.
	 * @return mixed
	 */
	function get_option( $nome, $predefinito = false ) { // phpcs:ignore WordPress.NamingConventions
		return $GLOBALS['emme_opzioni_tipi'][ $nome ] ?? $predefinito;
	}
}

if ( ! function_exists( 'update_option' ) ) {
	/**
	 * Sostituta: scrive nell'interruttore.
	 *
	 * @param string $nome   Il nome dell'opzione.
	 * @param mixed  $valore Il valore.
	 * @param mixed  $carica Se caricarla sempre: qui non serve.
	 * @return bool
	 */
	function update_option( $nome, $valore, $carica = null ) { // phpcs:ignore WordPress.NamingConventions
		unset( $carica );

		$GLOBALS['emme_opzioni_tipi'][ $nome ] = $valore;

		return true;
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * Sostituta: toglie i tag e gli spazi ai bordi.
	 *
	 * NON E' la pulizia di WordPress, che fa parecchio di piu' (ottetti non
	 * validi, caratteri di controllo, segnaposto delle scorciatoie). Queste
	 * prove dicono che **chiamiamo la pulizia al momento giusto**, non come
	 * WordPress poi la esegue.
	 *
	 * Le due righe pero' sono **copiate dal nucleo** - `wp_strip_all_tags()`
	 * in `wp-includes/formatting.php` - e la prima e' quella che conta: toglie
	 * `<script>` **con dentro quello che contiene**, mentre `strip_tags()` da
	 * solo lascerebbe li' il codice senza i suoi tag. Al primo giro la
	 * sostituta aveva solo la seconda riga, e due prove sono diventate rosse
	 * dicendo il vero: la finta era piu' povera dell'originale, e una finta
	 * piu' povera fa passare prove che sul sito vero non passerebbero.
	 *
	 * @param string $valore Il testo.
	 * @return string
	 */
	function sanitize_text_field( $valore ) { // phpcs:ignore WordPress.NamingConventions
		$testo = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $valore );

		return trim( strip_tags( (string) $testo ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
}

if ( ! function_exists( '__' ) ) {
	/**
	 * Sostituta: restituisce il testo com'e'.
	 *
	 * @param string $testo    Il testo.
	 * @param string $dominio  Il dominio delle traduzioni.
	 * @return string
	 */
	function __( $testo, $dominio = null ) { // phpcs:ignore WordPress.NamingConventions
		unset( $dominio );

		return (string) $testo;
	}
}

require_once dirname( __DIR__ ) . '/inc/Tipi/Definizioni.php';
require_once dirname( __DIR__ ) . '/inc/Tipi/Registro.php';
require_once dirname( __DIR__ ) . '/inc/Tipi/Schermata.php';

use Emme\Tipi\Definizioni;
use Emme\Tipi\Registro;
use Emme\Tipi\Schermata;

echo "\nIl nome interno di un tipo di contenuto\n";
echo "=======================================\n";

prova_tipi( 'un nome scritto bene passa', 'prodotto', Definizioni::pulisci_nome_tipo( 'prodotto' ) );
prova_tipi( 'il trattino e la sottolineatura vanno bene', 'forma-costruttiva', Definizioni::pulisci_nome_tipo( 'forma-costruttiva' ) );
prova_tipi( 'le maiuscole diventano minuscole', 'prodotto', Definizioni::pulisci_nome_tipo( 'Prodotto' ) );
prova_tipi( 'gli spazi ai bordi si tolgono', 'prodotto', Definizioni::pulisci_nome_tipo( '  prodotto  ' ) );
prova_tipi( 'uno spazio in mezzo lo scarta', '', Definizioni::pulisci_nome_tipo( 'forma costruttiva' ) );
prova_tipi( 'un accento lo scarta', '', Definizioni::pulisci_nome_tipo( 'citt' . chr( 224 ) ) );
prova_tipi( 'una cifra davanti lo scarta', '', Definizioni::pulisci_nome_tipo( '1prodotto' ) );
prova_tipi( 'una sola lettera e troppo poco', '', Definizioni::pulisci_nome_tipo( 'p' ) );
prova_tipi( 'due lettere bastano', 'pr', Definizioni::pulisci_nome_tipo( 'pr' ) );

/*
 * IL LIMITE DEI VENTI CARATTERI E' DI WORDPRESS, non nostro:
 * `register_post_type()` rifiuta quello che e' piu' lungo. Scritto qui
 * perche' un nome troppo lungo passerebbe la schermata e poi non si
 * registrerebbe, cioe' sparirebbe senza che nessuno lo dica.
 */
prova_tipi(
	'venti caratteri passano',
	'abcdefghijklmnopqrst',
	Definizioni::pulisci_nome_tipo( 'abcdefghijklmnopqrst' )
);

prova_tipi(
	'ventuno caratteri no, e il limite e di WordPress',
	'',
	Definizioni::pulisci_nome_tipo( 'abcdefghijklmnopqrstu' )
);

prova_tipi( 'il limite dichiarato e venti', 20, Definizioni::MASSIMO_NOME_TIPO );

echo "\nI nomi che WordPress usa gia per se\n";
echo "===================================\n";

foreach ( array( 'post', 'page', 'attachment', 'revision', 'wp_block', 'wp_template' ) as $riservato ) {
	/*
	 * IL NOME SI CONCATENA, NON SI INTERPOLA.
	 *
	 * Scritto come "«$riservato»", PHP si mangia il » dentro al nome della
	 * variabile - i caratteri UTF-8 alti sono ammessi nei nomi - e cerca
	 * $riservato», che non esiste. Risultato: dieci prove chiamate tutte
	 * uguali e dieci avvisi. Visto il 25/11/2026.
	 */
	prova_tipi( '«' . $riservato . '» e riservato e si scarta', '', Definizioni::pulisci_nome_tipo( $riservato ) );
}

prova_tipi( 'un nome che comincia con wp_ si scarta', '', Definizioni::pulisci_nome_tipo( 'wp_prodotto' ) );
prova_tipi( 'ma wpqualcosa va bene: il prefisso e wp_', 'wpprodotto', Definizioni::pulisci_nome_tipo( 'wpprodotto' ) );

foreach ( array( 'category', 'post_tag', 'nav_menu', 'post_format' ) as $riservata ) {
	prova_tipi( 'la tassonomia «' . $riservata . '» e riservata', '', Definizioni::pulisci_nome_tassonomia( $riservata ) );
}

/*
 * `post` e `page` sono riservati come nomi DA CREARE, ma sono i primi due su
 * cui si vuole mettere una tassonomia. Le due regole sono diverse apposta, e
 * confonderle vorrebbe dire non poter piu' mettere una tassonomia sugli
 * articoli.
 */
prova_tipi(
	'ma «post» resta buono come posto dove mettere una tassonomia',
	array( 'post', 'page' ),
	Definizioni::pulisci_tipi( array( 'post', 'page' ) )
);

echo "\nIl nome interno di una tassonomia\n";
echo "=================================\n";

prova_tipi( 'il limite dichiarato e trentadue', 32, Definizioni::MASSIMO_NOME_TASSONOMIA );

prova_tipi(
	'trentadue caratteri passano',
	'abcdefghijklmnopqrstuvwxyzabcdef',
	Definizioni::pulisci_nome_tassonomia( 'abcdefghijklmnopqrstuvwxyzabcdef' )
);

prova_tipi(
	'trentatre no',
	'',
	Definizioni::pulisci_nome_tassonomia( 'abcdefghijklmnopqrstuvwxyzabcdefg' )
);

/*
 * UNA TASSONOMIA PUO' AVERE UN NOME PIU' LUNGO DI UN TIPO, e non e' un
 * dettaglio: `forma_costruttiva` sta nei 32 di una tassonomia e non nei 20
 * di un tipo. Usare lo stesso limite per tutti e due vorrebbe dire vietare
 * nomi che WordPress accetta.
 */
prova_tipi(
	'un nome di 21 caratteri va bene per una tassonomia',
	'forma_costruttiva_abc',
	Definizioni::pulisci_nome_tassonomia( 'forma_costruttiva_abc' )
);

echo "\nQuali definizioni di tipo si tengono\n";
echo "====================================\n";

prova_tipi(
	'un tipo scritto bene passa tutto intero',
	array(
		array(
			'nome'      => 'prodotto',
			'plurale'   => 'Prodotti',
			'singolare' => 'Prodotto',
			'icona'     => 'dashicons-cart',
			'adAlbero'  => false,
			'archivio'  => true,
			'supporti'  => array( 'title', 'editor', 'thumbnail' ),
			'indirizzo' => 'prodotti',
		),
	),
	Definizioni::valida_tipi(
		array(
			array(
				'nome'      => 'prodotto',
				'plurale'   => 'Prodotti',
				'singolare' => 'Prodotto',
				'icona'     => 'dashicons-cart',
				'archivio'  => '1',
				'supporti'  => array( 'title', 'editor', 'thumbnail' ),
				'indirizzo' => 'prodotti',
			),
		)
	)
);

prova_tipi(
	'senza nome al plurale si scarta',
	0,
	count( Definizioni::valida_tipi( array( array( 'nome' => 'prodotto' ) ) ) )
);

prova_tipi(
	'senza nome al singolare si usa il plurale',
	'Prodotti',
	Definizioni::valida_tipi( array( array( 'nome' => 'prodotto', 'plurale' => 'Prodotti' ) ) )[0]['singolare']
);

prova_tipi(
	'lo stesso nome due volte conta una volta sola',
	1,
	count(
		Definizioni::valida_tipi(
			array(
				array( 'nome' => 'prodotto', 'plurale' => 'Prodotti' ),
				array( 'nome' => 'prodotto', 'plurale' => 'Altri' ),
			)
		)
	)
);

prova_tipi(
	'senza indirizzo si usa il nome interno',
	'prodotto',
	Definizioni::valida_tipi( array( array( 'nome' => 'prodotto', 'plurale' => 'Prodotti' ) ) )[0]['indirizzo']
);

prova_tipi(
	'un indirizzo a livelli resta a livelli',
	'catalogo/prodotti',
	Definizioni::pulisci_indirizzo( 'catalogo/prodotti', 'prodotto' )
);

prova_tipi(
	'un indirizzo con la barra davanti non fa un pezzo vuoto',
	'prodotti',
	Definizioni::pulisci_indirizzo( '/prodotti/', 'prodotto' )
);

prova_tipi(
	'un indirizzo scritto con caratteri che non vanno torna al nome',
	'prodotto',
	Definizioni::pulisci_indirizzo( '!!!', 'prodotto' )
);

/*
 * IL GRIGIO DELLA CASELLA VUOTA DEVE DIRE QUELLO CHE SUCCEDE.
 *
 * Al primo giro sulla riga nuova c'era scritto «prodotti», ma lasciando la
 * casella vuota l'indirizzo diventa il nome interno - «prodotto», al
 * singolare. Il grigio prometteva una cosa e il codice ne faceva un'altra.
 * Visto da Manuel il 25/11/2026 guardando la schermata.
 */
prova_tipi(
	'su una riga che esiste il grigio e il nome interno',
	'prodotto',
	Schermata::placeholder_indirizzo( 'prodotto' )
);

$grigio = Schermata::placeholder_indirizzo( '' );

prova_tipi(
	'su una riga nuova il grigio non finge di essere un indirizzo',
	'',
	Definizioni::pulisci_indirizzo( $grigio, '' ) === $grigio ? $grigio : ''
);

prova_tipi( 'un icona di WordPress passa', 'dashicons-cart', Definizioni::pulisci_icona( 'dashicons-cart' ) );
prova_tipi( 'un icona di un altro sito non passa', '', Definizioni::pulisci_icona( 'https://altrove/icona.png' ) );
prova_tipi( 'un nome di icona senza il prefisso non passa', '', Definizioni::pulisci_icona( 'cart' ) );

prova_tipi(
	'oltre il massimo si taglia',
	Definizioni::MASSIMO_TIPI,
	count(
		Definizioni::valida_tipi(
			array_map(
				static fn( int $uno ): array => array( 'nome' => 'tipo' . $uno, 'plurale' => 'Tipo ' . $uno ),
				range( 1, Definizioni::MASSIMO_TIPI + 5 )
			)
		)
	)
);

echo "\nLe etichette non si fidano di chi le scrive\n";
echo "===========================================\n";

/*
 * PERCHE' QUESTE PROVE CI SONO.
 *
 * Il plurale e il singolare non restano a casa nostra: diventano le
 * etichette che si passano a `register_post_type()`, e da li' WordPress e
 * ogni altro plugin le stampano in decine di posti. Le nostre schermate
 * scrivono tutto protetto, ma di quello che fanno gli altri non si risponde.
 *
 * Segnalato il 25/11/2026 da un controllo di sicurezza automatico.
 */
prova_tipi(
	'un tag dentro al nome al plurale viene tolto',
	'Prodotti',
	Definizioni::valida_tipi(
		array( array( 'nome' => 'prodotto', 'plurale' => '<script>brutto()</script>Prodotti' ) )
	)[0]['plurale']
);

prova_tipi(
	'e anche dentro al singolare',
	'Prodotto',
	Definizioni::valida_tipi(
		array(
			array(
				'nome'      => 'prodotto',
				'plurale'   => 'Prodotti',
				'singolare' => 'Prodotto<img src=x onerror=brutto()>',
			),
		)
	)[0]['singolare']
);

prova_tipi(
	'lo stesso vale per le tassonomie',
	'Famiglie',
	Definizioni::valida_tassonomie(
		array( array( 'nome' => 'famiglia', 'plurale' => '<b>Famiglie</b>' ) )
	)[0]['plurale']
);

/*
 * E VALE ANCHE PER QUELLO CHE E' GIA' SCRITTO NEL DATABASE: `tipi()` rifa'
 * la validazione a ogni lettura, quindi una definizione sporca salvata da
 * una versione vecchia esce pulita senza bisogno di andarla a correggere.
 */
$GLOBALS['emme_opzioni_tipi'] = array(
	Definizioni::OPZIONE_TIPI => array(
		array( 'nome' => 'vecchio', 'plurale' => '<script>brutto()</script>Vecchi' ),
	),
);

prova_tipi(
	'una definizione gia sporca esce pulita quando si legge',
	'Vecchi',
	Definizioni::tipi()[0]['plurale']
);

$GLOBALS['emme_opzioni_tipi'] = array();

prova_tipi(
	'un nome fatto solo di tag non e un nome, e la riga si scarta',
	0,
	count( Definizioni::valida_tipi( array( array( 'nome' => 'prodotto', 'plurale' => '<script></script>' ) ) ) )
);

echo "\nCosa ha la schermata di scrittura\n";
echo "=================================\n";

prova_tipi(
	'quello che non conosciamo si butta',
	array( 'title', 'editor' ),
	Definizioni::pulisci_supporti( array( 'title', 'editor', 'telepatia' ) )
);

prova_tipi(
	'un elenco che resta vuoto diventa quello predefinito',
	Definizioni::SUPPORTI_PREDEFINITI,
	Definizioni::pulisci_supporti( array( 'telepatia' ) )
);

prova_tipi(
	'niente elenco diventa quello predefinito',
	Definizioni::SUPPORTI_PREDEFINITI,
	Definizioni::pulisci_supporti( null )
);

prova_tipi(
	'lo stesso supporto due volte conta una volta sola',
	array( 'title' ),
	Definizioni::pulisci_supporti( array( 'title', 'title' ) )
);

/*
 * I DUE ELENCHI DEVONO COMBACIARE: uno dice cosa si puo' salvare, l'altro
 * cosa si puo' scegliere. Un supporto aggiunto di la' e dimenticato di qua
 * sarebbe un supporto che nessuno puo' accendere, e non lo direbbe nessuno.
 */
prova_tipi(
	'nella schermata ci sono tutti i supporti, e nello stesso ordine',
	Definizioni::SUPPORTI,
	array_keys( Schermata::nomi_dei_supporti() )
);

prova_tipi(
	'e quelli predefiniti sono fra quelli ammessi',
	array(),
	array_diff( Definizioni::SUPPORTI_PREDEFINITI, Definizioni::SUPPORTI )
);

/*
 * Le icone offerte nella tendina devono passare la nostra stessa pulizia:
 * una scritta male si salverebbe come «nessuna icona», e la tendina
 * tornerebbe su «Nessuna» da sola senza dire niente.
 */
$icone_buone = true;

foreach ( Schermata::ICONE as $icona ) {
	if ( $icona !== Definizioni::pulisci_icona( $icona ) ) {
		$icone_buone = false;
	}
}

prova_tipi( 'tutte le icone offerte sono scrivibili davvero', true, $icone_buone );

echo "\nQuali definizioni di tassonomia si tengono\n";
echo "==========================================\n";

prova_tipi(
	'una tassonomia scritta bene passa tutta intera',
	array(
		array(
			'nome'      => 'famiglia',
			'plurale'   => 'Famiglie',
			'singolare' => 'Famiglia',
			'adAlbero'  => true,
			'tipi'      => array( 'prodotto' ),
			'indirizzo' => 'famiglia',
		),
	),
	Definizioni::valida_tassonomie(
		array(
			array(
				'nome'      => 'famiglia',
				'plurale'   => 'Famiglie',
				'singolare' => 'Famiglia',
				'adAlbero'  => '1',
				'tipi'      => array( 'prodotto' ),
			),
		)
	)
);

prova_tipi(
	'senza tipi vale sugli articoli',
	array( 'post' ),
	Definizioni::valida_tassonomie( array( array( 'nome' => 'famiglia', 'plurale' => 'Famiglie' ) ) )[0]['tipi']
);

prova_tipi(
	'ad albero spento resta spento',
	false,
	Definizioni::valida_tassonomie( array( array( 'nome' => 'famiglia', 'plurale' => 'Famiglie' ) ) )[0]['adAlbero']
);

prova_tipi(
	'un tipo scritto male fra quelli scelti si butta, gli altri restano',
	array( 'prodotto' ),
	Definizioni::pulisci_tipi( array( 'prodotto', 'non va bene' ) )
);

prova_tipi(
	'lo stesso tipo due volte conta una volta sola',
	array( 'prodotto' ),
	Definizioni::pulisci_tipi( array( 'prodotto', 'prodotto' ) )
);

echo "\nCon che argomenti si dichiarano a WordPress\n";
echo "===========================================\n";

$prodotto = Definizioni::valida_tipi(
	array(
		array(
			'nome'      => 'prodotto',
			'plurale'   => 'Prodotti',
			'singolare' => 'Prodotto',
			'archivio'  => '1',
			'icona'     => 'dashicons-cart',
		),
	)
)[0];

$argomenti = Registro::argomenti_tipo( $prodotto );

/*
 * SENZA QUESTO L'EDITOR A BLOCCHI NON SI APRE, e con lui non c'e' nessuno
 * dei nostri blocchi. E' la stessa lezione dei campi personalizzati.
 */
prova_tipi( 'il tipo e esposto alle API REST', true, $argomenti['show_in_rest'] );

prova_tipi( 'e pubblico', true, $argomenti['public'] );
prova_tipi( 'ha l archivio se gliel hanno chiesto', true, $argomenti['has_archive'] );
prova_tipi( 'l icona arriva fino agli argomenti', 'dashicons-cart', $argomenti['menu_icon'] );
prova_tipi( 'l indirizzo non si porta dietro il prefisso degli articoli', false, $argomenti['rewrite']['with_front'] );
prova_tipi( 'l indirizzo e quello della definizione', 'prodotto', $argomenti['rewrite']['slug'] );

$senza_icona = Registro::argomenti_tipo(
	Definizioni::valida_tipi( array( array( 'nome' => 'evento', 'plurale' => 'Eventi' ) ) )[0]
);

prova_tipi(
	'senza icona non si dichiara nessuna icona',
	false,
	isset( $senza_icona['menu_icon'] )
);

/*
 * UN TIPO AD ALBERO SENZA GLI ATTRIBUTI non puo' costruire l'albero: manca
 * il campo «genitore», e tutte le voci restano in cima. Si accende da solo.
 */
$ad_albero = Registro::argomenti_tipo(
	Definizioni::valida_tipi(
		array(
			array(
				'nome'     => 'reparto',
				'plurale'  => 'Reparti',
				'adAlbero' => '1',
				'supporti' => array( 'title' ),
			),
		)
	)[0]
);

prova_tipi( 'un tipo ad albero e dichiarato ad albero', true, $ad_albero['hierarchical'] );

prova_tipi(
	'e si prende da solo il campo del genitore',
	true,
	in_array( 'page-attributes', $ad_albero['supports'], true )
);

$piatto = Registro::argomenti_tipo(
	Definizioni::valida_tipi(
		array( array( 'nome' => 'nota', 'plurale' => 'Note', 'supporti' => array( 'title' ) ) )
	)[0]
);

prova_tipi(
	'un tipo piatto non se lo prende',
	false,
	in_array( 'page-attributes', $piatto['supports'], true )
);

$famiglia = Registro::argomenti_tassonomia(
	Definizioni::valida_tassonomie(
		array( array( 'nome' => 'famiglia', 'plurale' => 'Famiglie', 'adAlbero' => '1' ) )
	)[0]
);

prova_tipi( 'la tassonomia e esposta alle API REST', true, $famiglia['show_in_rest'] );
prova_tipi( 'e si vede nella colonna degli elenchi', true, $famiglia['show_admin_column'] );
prova_tipi( 'ad albero vale anche per il suo indirizzo', true, $famiglia['rewrite']['hierarchical'] );

echo "\nLe etichette\n";
echo "============\n";

/*
 * PERCHE' QUESTE PROVE CI SONO.
 *
 * `WP_Post_Type::get_default_labels()` non deriva niente dal nome che gli si
 * da': ha due elenchi fissi, uno per gli articoli e uno per le pagine. Senza
 * scriverle tutte, dentro a «Prodotti» si leggerebbe «Aggiungi articolo».
 * Qui si controlla che ogni etichetta parli del tipo giusto.
 */
$etichette = Registro::etichette_tipo( 'Prodotti', 'Prodotto' );

prova_tipi( 'il nome al plurale e quello scritto', 'Prodotti', $etichette['name'] );
prova_tipi( 'il nome al singolare e quello scritto', 'Prodotto', $etichette['singular_name'] );
prova_tipi( 'nel menu si legge il plurale', 'Prodotti', $etichette['menu_name'] );
prova_tipi( '«aggiungi» nomina il singolare', 'Add Prodotto', $etichette['add_new_item'] );
prova_tipi( '«modifica» nomina il singolare', 'Edit Prodotto', $etichette['edit_item'] );
prova_tipi( '«cerca» nomina il plurale', 'Search Prodotti', $etichette['search_items'] );
prova_tipi( '«non trovato» nomina il plurale', 'No Prodotti found.', $etichette['not_found'] );

$mancanti = array();

foreach ( $etichette as $chiave => $testo ) {
	if ( ! str_contains( $testo, 'Prodotto' ) && ! str_contains( $testo, 'Prodotti' ) ) {
		$mancanti[] = $chiave;
	}
}

prova_tipi( 'nessuna etichetta del tipo parla di qualcos altro', array(), $mancanti );

$etichette_tax = Registro::etichette_tassonomia( 'Famiglie', 'Famiglia' );

$mancanti_tax = array();

foreach ( $etichette_tax as $chiave => $testo ) {
	if ( ! str_contains( $testo, 'Famiglia' ) && ! str_contains( $testo, 'Famiglie' ) ) {
		$mancanti_tax[] = $chiave;
	}
}

prova_tipi( 'nessuna etichetta della tassonomia parla di qualcos altro', array(), $mancanti_tax );

prova_tipi(
	'la tassonomia ad albero ha il nome del genitore',
	'Parent Famiglia',
	$etichette_tax['parent_item']
);

echo "\nLeggere e scrivere le definizioni\n";
echo "=================================\n";

$GLOBALS['emme_opzioni_tipi'] = array();

prova_tipi( 'senza niente scritto non c e nessun tipo', array(), Definizioni::tipi() );
prova_tipi( 'ne nessuna tassonomia', array(), Definizioni::tassonomie() );

Definizioni::salva_tipi( array( array( 'nome' => 'prodotto', 'plurale' => 'Prodotti' ) ) );

prova_tipi( 'quello che si salva si rilegge', 'prodotto', Definizioni::tipi()[0]['nome'] );

/*
 * L'INTERRUTTORE DEGLI INDIRIZZI e' la cosa che manca piu' facilmente: senza,
 * le pagine di un tipo appena creato rispondono «non trovato» mentre nella
 * bacheca sembra tutto a posto.
 */
prova_tipi(
	'salvando un tipo si chiede di rifare gli indirizzi',
	'1',
	(string) get_option( Definizioni::OPZIONE_INDIRIZZI, '' )
);

$GLOBALS['emme_opzioni_tipi'] = array();

Definizioni::salva_tassonomie( array( array( 'nome' => 'famiglia', 'plurale' => 'Famiglie' ) ) );

prova_tipi(
	'e anche salvando una tassonomia',
	'1',
	(string) get_option( Definizioni::OPZIONE_INDIRIZZI, '' )
);

prova_tipi(
	'un opzione con dentro spazzatura non rompe niente',
	array(),
	Definizioni::valida_tipi( array( 'non', 'un', 'elenco', 'di', 'definizioni' ) )
);

/*
 * LE DUE OPZIONI SONO DUE, e non si devono sovrascrivere: i tipi stanno in
 * una, le tassonomie nell'altra. Scritto perche' il modo piu' veloce di
 * rompere tutto sarebbe copiare il nome dell'opzione fra i due metodi.
 */
prova_tipi(
	'tipi e tassonomie stanno in due posti diversi',
	true,
	Definizioni::OPZIONE_TIPI !== Definizioni::OPZIONE_TASSONOMIE
);

$GLOBALS['emme_opzioni_tipi'] = array();

Definizioni::salva_tipi( array( array( 'nome' => 'prodotto', 'plurale' => 'Prodotti' ) ) );
Definizioni::salva_tassonomie( array( array( 'nome' => 'famiglia', 'plurale' => 'Famiglie' ) ) );

prova_tipi( 'salvare le tassonomie non cancella i tipi', 1, count( Definizioni::tipi() ) );
prova_tipi( 'e viceversa', 1, count( Definizioni::tassonomie() ) );

echo "\nIl giro di ritorno dopo il salvataggio\n";
echo "======================================\n";

/*
 * PERCHE' C'E' UN GIRO DI RITORNO.
 *
 * Il menu della bacheca si costruisce su `admin_menu`, prima che la pagina
 * si disegni: salvando mentre si disegna, un tipo appena creato esisteva ma
 * nel menu non c'era, e bisognava ricaricare a mano. Manuel, 25/11/2026:
 * «Prodotti e' comparso, ma ho dovuto refreshare la pagina».
 *
 * Adesso si salva prima, e la pagina torna su se stessa portandosi dietro
 * **pochi valori**, non una frase: la frase la ricompone chi disegna.
 */
prova_tipi(
	'un salvataggio riuscito si porta dietro quanti ce ne sono',
	array(
		'emme-esito'  => 'salvato',
		'emme-quanti' => '2',
	),
	Schermata::argomenti_esito(
		array(
			'esito'    => 'salvato',
			'quanti'   => 2,
			'scartate' => 0,
			'nome'     => '',
			'togliere' => '',
		)
	)
);

prova_tipi(
	'e se qualcosa e stato buttato lo dice',
	'1',
	Schermata::argomenti_esito(
		array(
			'esito'    => 'salvato',
			'quanti'   => 2,
			'scartate' => 1,
			'nome'     => '',
			'togliere' => '',
		)
	)['emme-scartate']
);

prova_tipi(
	'togliere qualcosa si porta dietro il suo nome',
	array(
		'emme-esito'  => 'tolto',
		'emme-quanti' => '1',
		'emme-nome'   => 'Prodotti',
	),
	Schermata::argomenti_esito(
		array(
			'esito'    => 'tolto',
			'quanti'   => 1,
			'scartate' => 0,
			'nome'     => 'Prodotti',
			'togliere' => '',
		)
	)
);

prova_tipi(
	'quando non e successo niente non si porta dietro niente',
	array(),
	Schermata::argomenti_esito(
		array(
			'esito'    => '',
			'quanti'   => 0,
			'scartate' => 0,
			'nome'     => '',
			'togliere' => '',
		)
	)
);

prova_tipi(
	'la frase di un salvataggio nomina il numero',
	true,
	str_contains(
		Schermata::messaggio_da_argomenti(
			'tipi',
			array(
				'emme-esito'  => 'salvato',
				'emme-quanti' => '2',
			)
		)['messaggio'],
		'2'
	)
);

prova_tipi(
	'la frase di una cosa tolta nomina il nome',
	true,
	str_contains(
		Schermata::messaggio_da_argomenti(
			'tipi',
			array(
				'emme-esito' => 'tolto',
				'emme-nome'  => 'Prodotti',
			)
		)['messaggio'],
		'Prodotti'
	)
);

prova_tipi(
	'le tassonomie hanno una frase loro',
	true,
	str_contains(
		Schermata::messaggio_da_argomenti(
			'tassonomie',
			array(
				'emme-esito' => 'tolto',
				'emme-nome'  => 'Famiglie',
			)
		)['messaggio'],
		'Taxonomy removed'
	)
);

prova_tipi(
	'con righe buttate la frase dice anche quanto puo essere lungo un nome',
	true,
	str_contains(
		Schermata::messaggio_da_argomenti(
			'tipi',
			array(
				'emme-esito'    => 'salvato',
				'emme-quanti'   => '1',
				'emme-scartate' => '1',
			)
		)['messaggio'],
		(string) Definizioni::MASSIMO_NOME_TIPO
	)
);

/*
 * QUELLO CHE ARRIVA DALL'INDIRIZZO NON E' FIDATO: chiunque puo' scrivere
 * quello che vuole dopo il punto interrogativo. Il nome da togliere passa
 * dalla stessa pulizia di sempre, e un esito inventato non dice niente.
 */
prova_tipi(
	'un nome da togliere scritto male viene buttato',
	'',
	Schermata::messaggio_da_argomenti( 'tipi', array( 'emme-togliere' => 'non va bene' ) )['da_togliere']
);

prova_tipi(
	'un nome da togliere scritto bene passa',
	'prodotto',
	Schermata::messaggio_da_argomenti( 'tipi', array( 'emme-togliere' => 'prodotto' ) )['da_togliere']
);

prova_tipi(
	'un esito inventato non dice niente',
	'',
	Schermata::messaggio_da_argomenti( 'tipi', array( 'emme-esito' => 'qualcosa' ) )['messaggio']
);

prova_tipi(
	'e un indirizzo senza niente non dice niente',
	'',
	Schermata::messaggio_da_argomenti( 'tipi', array() )['messaggio']
);

/*
 * IL GIRO INTERO: quello che esce dal salvataggio deve tornare indietro
 * uguale dall'altra parte. Se i due pezzi smettono di parlarsi - una chiave
 * rinominata di qua e non di la' - il messaggio sparisce in silenzio.
 */
$andata  = Schermata::argomenti_esito(
	array(
		'esito'    => 'salvato',
		'quanti'   => 3,
		'scartate' => 2,
		'nome'     => '',
		'togliere' => 'prodotto',
	)
);
$ritorno = Schermata::messaggio_da_argomenti( 'tipi', $andata );

prova_tipi( 'il giro intero porta il numero di quelli definiti', true, str_contains( $ritorno['messaggio'], '3' ) );
prova_tipi( 'e quello delle righe buttate', true, $ritorno['scartate'] );
prova_tipi( 'e la richiesta di conferma', 'prodotto', $ritorno['da_togliere'] );

echo "\nUna riga toccata solo nelle spunte\n";
echo "==================================\n";

/*
 * IL DIFETTO DEL 26/11/2026, trovato da Manuel sulla schermata gemella dei
 * campi: aveva spuntato un tipo di contenuto su una riga **senza scriverci
 * il nome**, aveva salvato, e la spunta era tornata indietro. La schermata
 * diceva «Salvato», che era vero e non spiegava niente, perche' quella riga
 * non si contava nemmeno come tentativo: si guardavano solo le due caselle
 * di testo.
 */
$riga_nuova = array(
	'nome'      => '',
	'plurale'   => '',
	'singolare' => '',
	'icona'     => '',
	'adAlbero'  => '0',
	'indirizzo' => '',
	'supporti'  => Definizioni::SUPPORTI_PREDEFINITI,
);

prova_tipi(
	'la riga vuota in fondo non e un tentativo',
	true,
	Schermata::pare_intonsa( 'tipi', $riga_nuova )
);

prova_tipi(
	'ma se si spunta un supporto lo diventa',
	false,
	Schermata::pare_intonsa(
		'tipi',
		array_merge( $riga_nuova, array( 'supporti' => array( 'title', 'editor', 'thumbnail', 'comments' ) ) )
	)
);

prova_tipi(
	'e anche se si cambia la struttura',
	false,
	Schermata::pare_intonsa( 'tipi', array_merge( $riga_nuova, array( 'adAlbero' => '1' ) ) )
);

prova_tipi(
	'e anche se si sceglie un icona',
	false,
	Schermata::pare_intonsa( 'tipi', array_merge( $riga_nuova, array( 'icona' => 'dashicons-cart' ) ) )
);

prova_tipi(
	'e anche se si spunta l archivio',
	false,
	Schermata::pare_intonsa( 'tipi', array_merge( $riga_nuova, array( 'archivio' => '1' ) ) )
);

/*
 * Una riga arrivata senza l'elenco dei supporti - puo' succedere se nessuna
 * casella e' spuntata - non deve sembrare toccata: i predefiniti sono
 * esattamente quello che la validazione ci mette quando non arriva niente.
 */
prova_tipi(
	'una riga senza supporti dichiarati resta intonsa',
	true,
	Schermata::pare_intonsa( 'tipi', array( 'nome' => '', 'plurale' => '' ) )
);

prova_tipi(
	'per le tassonomie la riga vuota ha «Articolo» spuntato',
	true,
	Schermata::pare_intonsa(
		'tassonomie',
		array( 'nome' => '', 'plurale' => '', 'tipi' => array( 'post' ) )
	)
);

prova_tipi(
	'e spuntarne un altro la rende toccata',
	false,
	Schermata::pare_intonsa(
		'tassonomie',
		array( 'nome' => '', 'plurale' => '', 'tipi' => array( 'post', 'prodotto' ) )
	)
);

prova_tipi(
	'una riga toccata solo nelle spunte viene contata come tentativo',
	'nome',
	Schermata::argomenti_esito(
		array(
			'esito'    => 'salvato',
			'quanti'   => 0,
			'scartate' => 1,
			'nome'     => '',
			'togliere' => '',
			'manca'    => 'nome',
		)
	)['emme-manca']
);

prova_tipi(
	'e la frase dice che manca il nome, non «non si puo usare»',
	true,
	str_contains(
		Schermata::messaggio_da_argomenti(
			'tipi',
			array(
				'emme-esito'    => 'salvato',
				'emme-quanti'   => '0',
				'emme-scartate' => '1',
				'emme-manca'    => 'nome',
			)
		)['messaggio'],
		'name is missing'
	)
);

prova_tipi(
	'senza quel segno resta la frase di prima, quella lunga',
	true,
	str_contains(
		Schermata::messaggio_da_argomenti(
			'tipi',
			array(
				'emme-esito'    => 'salvato',
				'emme-quanti'   => '0',
				'emme-scartate' => '1',
			)
		)['messaggio'],
		'cannot use them as written'
	)
);

prova_tipi(
	'quando non manca niente il segno non viaggia',
	false,
	isset(
		Schermata::argomenti_esito(
			array(
				'esito'    => 'salvato',
				'quanti'   => 1,
				'scartate' => 0,
				'nome'     => '',
				'togliere' => '',
				'manca'    => '',
			)
		)['emme-manca']
	)
);

echo "\n=================\n";
echo "Passate: $passate   Fallite: $fallite\n";

exit( $fallite > 0 ? 1 : 0 );
