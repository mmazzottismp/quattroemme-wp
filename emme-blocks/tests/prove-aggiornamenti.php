<?php
/**
 * Prove del canale degli aggiornamenti.
 *
 * Il file del canale arriva dalla rete: quello che contiene va trattato come
 * roba che arriva da fuori, non come roba nostra.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

// La classe usa due funzioni di WordPress per i filtri e una per ripulire gli
// indirizzi: qui si caricano solo quelle, per poterla provare da sola.
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( ...$a ) { return true; }
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	/**
	 * Versione minima di esc_url_raw: ammette solo http e https.
	 *
	 * @param string $url Indirizzo.
	 * @return string Indirizzo ripulito, o stringa vuota.
	 */
	function esc_url_raw( string $url ): string {
		return preg_match( '~^https?://~i', $url ) ? $url : '';
	}
}
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ );
}

require_once dirname( __DIR__ ) . '/inc/Updates/Checker.php';

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_agg( string $nome, mixed $atteso, mixed $ottenuto ): void {
	global $passate, $fallite;

	if ( $atteso === $ottenuto ) {
		++$passate;
		echo "  ok   $nome
";

		return;
	}

	++$fallite;
	echo "  NO   $nome
";
	echo '       atteso:   ' . var_export( $atteso, true ) . "
";
	echo '       ottenuto: ' . var_export( $ottenuto, true ) . "
";
}

echo "
Prove del canale degli aggiornamenti
===================================
";

echo "\nIl pacchetto si scarica solo dal nostro scaffale\n";

// Il file del canale arriva da fuori. Se un giorno ci finisse dentro un
// indirizzo sbagliato, quel file manderebbe TUTTI i siti dei clienti a
// scaricare e installare un pacchetto di qualcun altro.
$nostro = 'https://mmazzottismp.github.io/quattroemme-updates/';

$casi = array(
	array( $nostro . 'stabile/emme-blocks-0.4.0.zip', true, 'un pacchetto nostro' ),
	array( 'https://sito-di-altri.example/cattivo.zip', false, 'un indirizzo di altri' ),
	array( 'http://mmazzottismp.github.io/quattroemme-updates/x.zip', false, 'il nostro ma senza cifratura' ),
	array( 'https://mmazzottismp.github.io.altri.example/x.zip', false, 'un indirizzo che ci somiglia' ),
	array( '', false, 'niente' ),
	array( 'javascript:alert(1)', false, 'non un indirizzo' ),
);

foreach ( $casi as $caso ) {
	list( $url, $atteso, $nome ) = $caso;

	$metodo = new ReflectionMethod( 'Emme\Updates\Checker', 'nostro_indirizzo' );
	$metodo->setAccessible( true );

	prova_agg( $nome, $atteso, $metodo->invoke( null, $url ) );
}


/*
 * «CONTROLLA DI NUOVO» DEVE CONTROLLARE DAVVERO.
 *
 * Il 19/11/2026 il tema 0.8.1 era sullo scaffale da un'ora e sul sito non
 * compariva nessuna segnalazione. Lo scaffale rispondeva 0.8.1 e il nostro
 * filtro rispondeva 0.8.0: in mezzo c'era la NOSTRA memoria temporanea, che
 * durava sei ore e che il parametro `$force` - scritto, documentato e mai
 * passato da nessuno - avrebbe dovuto saltare.
 *
 * Due regole, e tutte e due si leggono dal sorgente perche' qui non c'e'
 * WordPress per provarle davvero:
 *
 *   1. chi risponde al filtro deve passare il flag, non chiamare a vuoto;
 *   2. la nostra memoria non deve durare piu' di quella di WordPress, che
 *      sulle pagine dei temi e dei plugin e' di UN'ORA (lo decide il
 *      `switch ( current_filter() )` di `wp_update_themes()`). Se dura di
 *      piu', e' sempre la nostra a decidere e l'aggiornamento non arriva.
 */
echo "\nIl controllo chiesto a mano salta la nostra memoria\n";

$sorgenti = array(
	'tema'   => array(
		'file'     => __DIR__ . '/../../emme-theme/inc/Updates.php',
		'chiamata' => 'emme_theme_update_manifest( emme_theme_controllo_forzato() )',
		'a_vuoto'  => 'emme_theme_update_manifest();',
	),
	'plugin' => array(
		'file'     => __DIR__ . '/../inc/Updates/Checker.php',
		'chiamata' => 'self::manifest( self::controllo_forzato() )',
		'a_vuoto'  => 'self::manifest();',
	),
);

foreach ( $sorgenti as $quale => $dove ) {
	$codice = (string) file_get_contents( $dove['file'] );

	prova_agg(
		"il $quale guarda force-check",
		true,
		str_contains( $codice, "\$_GET['force-check']" )
	);

	prova_agg(
		"il $quale passa il flag al manifesto",
		true,
		str_contains( $codice, $dove['chiamata'] )
	);

	prova_agg(
		"e non lo chiama piu a vuoto",
		false,
		str_contains( $codice, $dove['a_vuoto'] )
	);

	// La durata si legge dalla riga che scrive in memoria: un moltiplicatore
	// davanti a HOUR_IN_SECONDS vuol dire piu' di un'ora.
	preg_match( '/set_site_transient\(\s*\$transient_key,\s*\$body,\s*([^)]+)\)/', $codice, $trovata );

	prova_agg(
		"e la memoria del $quale non dura piu di un'ora",
		'HOUR_IN_SECONDS',
		trim( $trovata[1] ?? 'NON TROVATA' )
	);

	/*
	 * LE MEMORIE SONO TRE, NON DUE.
	 *
	 * La terza sta in mezzo: il server degli aggiornamenti serve i file con
	 * `Cache-Control: max-age=600`, cioe' dice a ogni memoria lungo la
	 * strada di tenerseli per dieci minuti.
	 *
	 * Il 21/11/2026 Manuel ha premuto «Controlla di nuovo» subito dopo un
	 * rilascio e il sito continuava a vedere la versione di prima. La nostra
	 * memoria veniva saltata davvero - le prove qui sopra lo dicevano - ma
	 * la risposta che tornava era ancora vecchia, e finiva dritta nella
	 * nostra memoria per un'ora.
	 *
	 * Saltare la propria memoria e lasciare che risponda quella di mezzo e'
	 * mezzo lavoro: chi forza il controllo deve dirlo a tutte e due.
	 */
	prova_agg(
		"quando e forzato, il $quale lo dice anche alle memorie di mezzo",
		true,
		str_contains( $codice, "\$intestazioni['Cache-Control'] = 'no-cache';" )
	);

	// Solo quando e' forzato: sui controlli di routine quella memoria serve,
	// ed e' quello che tiene leggere le chiamate al server.
	prova_agg(
		"ma solo allora, se no si bussa a ogni visita",
		true,
		(bool) preg_match(
			'/if \(\s*\$force\s*\)\s*\{\s*\$intestazioni\[\s*\'Cache-Control\'\s*\]/',
			$codice
		)
	);
}

/*
 * UN POSTO SOLO.
 *
 * I canali `stabile` e `pilota` sono stati tolti il 19/11/2026: in due mesi
 * ogni versione e' finita su tutti e due lo stesso giorno, compresa una
 * rotta, quindi non proteggevano niente e costavano una domanda a ogni
 * rilascio. Qui si controlla che non tornino di soppiatto.
 *
 * Le due righe che cancellano i NOMI vecchi della memoria restano, e non
 * contano come canale: servono a un sito che si aggiorna da una versione
 * vecchia e se li porta ancora dietro.
 */
echo "
Dei canali non resta niente
";

foreach ( array(
	'tema'   => __DIR__ . '/../../emme-theme/inc/Updates.php',
	'plugin' => __DIR__ . '/../inc/Updates/Checker.php',
) as $quale => $dove ) {
	$codice = (string) file_get_contents( $dove );

	prova_agg( "il $quale non legge piu la costante", false, str_contains( $codice, 'EMME_UPDATE_CHANNEL' ) );
	prova_agg( "il $quale non ha piu un elenco di canali", false, str_contains( $codice, 'CHANNELS' ) );
	prova_agg( "e non costruisce piu nessun indirizzo col canale", false, str_contains( $codice, '$channel' ) );
}

// ---------------------------------------------------------------------------
/*
 * IL MARCHIO, che e' fatto di pezzi che stanno in posti diversi.
 *
 * Il 21/11/2026 Manuel ha scelto il marchio e ha detto dove va: nell'angolo
 * dell'anteprima del tema e come icona del plugin, al posto della spina
 * grigia di WordPress.
 *
 * I pezzi sono quattro e si possono dimenticare uno per volta, ognuno senza
 * nessun errore visibile:
 *
 *   - il file piatto dentro al plugin -> il menu torna a un'icona qualsiasi;
 *   - la cartella assets nel pacchetto -> idem, ma solo sui siti dei clienti;
 *   - le icone sul server degli aggiornamenti -> torna la spina grigia;
 *   - la risposta a «Visualizza dettagli» -> torna «non trovato».
 */
echo "\nIl marchio e al suo posto\n";

$marchio = __DIR__ . '/../assets/marchio/';

/*
 * L'ICONA DEL MENU, che e' l'unico file del marchio che il plugin legge.
 *
 * Fino al 22/11/2026 era un 4M piatto che avevo disegnato a mano per la
 * misura di 20 px, dove il rendering non si legge. Gliel'ho mostrato reso,
 * con accanto le due alternative fedeli, e la risposta e' stata: «a me non
 * interessa questa cosa, voglio il mio logo rimpicciolito in proporzione,
 * pazienza se e' illeggibile, ma voglio il mio».
 *
 * Quindi anche qui dentro c'e' il rendering, e queste righe lo difendono.
 */
$icona_menu = (string) @file_get_contents( $marchio . 'icona-menu.svg' );

prova_agg( 'l icona del menu e dentro al plugin', true, '' !== $icona_menu );

prova_agg(
	'e porta dentro il rendering vero',
	true,
	str_contains( $icona_menu, 'data:image/png;base64,' )
);

prova_agg(
	'e NON e un marchio disegnato a mano',
	false,
	str_contains( $icona_menu, '<path' )
);

/*
 * DEVE RESTARE UN SVG, e non per gusto: `wp-admin/menu-header.php` tratta
 * `data:image/svg+xml;base64,` come caso a se' e lo scrive con `esc_attr()`,
 * mentre tutto il resto passa da `esc_url()`, che butta via i `data:` perche'
 * non sono fra i protocolli ammessi. Un PNG passato direttamente sparirebbe
 * senza nessun errore: resterebbe una voce di menu senza icona.
 */
$marchio_php = (string) @file_get_contents( __DIR__ . '/../inc/Marchio.php' );

prova_agg(
	'e il menu la passa come svg, che e l unica forma che WordPress accetta',
	true,
	str_contains( $marchio_php, "'data:image/svg+xml;base64,' . base64_encode(" )
);

// Il disegno a mano non deve tornare, ne' nel plugin ne' nel progetto.
prova_agg( 'il 4M disegnato a mano non c e piu', false, is_readable( $marchio . '4m-piatto.svg' ) );
prova_agg( 'e non e rimasto nemmeno nel progetto', false, is_readable( __DIR__ . '/../../marchio/4m-piatto.svg' ) );

$icona_animata = (string) @file_get_contents( __DIR__ . '/../../marchio/icona-animata.svg' );

prova_agg( 'l icona animata esiste', true, '' !== $icona_animata );
prova_agg( 'e si muove davvero', true, str_contains( $icona_animata, '@keyframes' ) );
prova_agg( 'e rispetta chi ha chiesto meno animazioni', true, str_contains( $icona_animata, 'prefers-reduced-motion' ) );

// Dentro a un <img> il JavaScript non gira: se un giorno finisse li dentro,
// l'animazione smetterebbe di funzionare proprio dove serve.
prova_agg( 'e non ha JavaScript dentro', false, str_contains( $icona_animata, '<script' ) );

/*
 * IL MARCHIO NON SI RIDISEGNA, ed e' la regola che queste tre righe
 * difendono.
 *
 * Il 20/11/2026 avevo fatto l'icona animata disegnando un 4M a mano in
 * SVG - due tratti colorati su fondo scuro - perche' un disegno vettoriale
 * si anima e una fotografia no. Il 21 Manuel l'ha vista: «non avevo visto
 * questo logo che fa schifo e non e' per niente aderente a quello reale.
 * Ripristina quello reale, se per animarlo lo vai a modificare perche' non
 * sei in grado di sovrapporre l'animazione al logo originale, lascia il
 * logo senza animazione».
 *
 * Il difetto era invisibile da qui: il file c'era, si muoveva, rispettava
 * chi vuole meno animazioni - tutte le prove di sopra passavano. Quello che
 * nessuna prova guardava era CHE COSA si muovesse.
 *
 * Adesso lo si guarda, e si guarda la cosa che distingue i due casi: il
 * rendering vero entra nell'SVG come immagine scritta dentro al file
 * (`data:image/png`), mentre un marchio ridisegnato sarebbe fatto di
 * `<path>`. Se un domani qualcuno ridisegna, queste righe diventano rosse.
 */
prova_agg(
	'l icona porta dentro il rendering vero',
	true,
	str_contains( $icona_animata, 'data:image/png;base64,' )
);

prova_agg(
	'e NON ridisegna il marchio a mano',
	false,
	str_contains( $icona_animata, '<path' )
);

// La sagoma e' il canale di trasparenza del rendering: serve a far passare
// il riflesso solo sopra al disegno. Senza, il riflesso sbianca il fondo.
prova_agg(
	'la sagoma del marchio c e',
	true,
	is_readable( __DIR__ . '/../../marchio/icona-sagoma-256.png' )
);

prova_agg(
	'e l icona si ricompone da sola',
	true,
	is_readable( __DIR__ . '/../../marchio/componi-icone.py' )
);

$pacchetti = (string) @file_get_contents( __DIR__ . '/../../rilascio/crea-pacchetti.ps1' );

prova_agg( 'il pacchetto si porta dietro assets', true, str_contains( $pacchetti, "'assets'" ) );

$pubblica = (string) @file_get_contents( __DIR__ . '/../../rilascio/pubblica.ps1' );

prova_agg( 'la pubblicazione copia le icone', true, str_contains( $pubblica, 'emme-blocks.svg' ) );

$checker = (string) @file_get_contents( __DIR__ . '/../inc/Updates/Checker.php' );

prova_agg( 'la risposta dell aggiornamento porta le icone', true, str_contains( $checker, "'icons'" ) );
prova_agg( 'e c e la scheda Visualizza dettagli', true, str_contains( $checker, "'plugins_api'" ) );
prova_agg( 'che risponde solo per il nostro slug', true, str_contains( $checker, "( \$cosa->slug ?? '' ) !== self::SLUG" ) );

$schermata = (string) @file_get_contents( __DIR__ . '/../inc/Campi/Schermata.php' );

prova_agg( 'il menu della bacheca usa il marchio', true, str_contains( $schermata, 'Marchio::per_il_menu()' ) );

echo "
===================================
";
echo "Passate: $passate   Fallite: $fallite

";

exit( $fallite > 0 ? 1 : 0 );
