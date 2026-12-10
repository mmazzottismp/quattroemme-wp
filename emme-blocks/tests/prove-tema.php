<?php
/**
 * Prove sul tema: coerenza fra i file che descrivono l'aspetto.
 *
 * Non servono WordPress ne' un sito: si leggono i file e si confrontano.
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
function prova_tema( string $nome, mixed $atteso, mixed $ottenuto ): void {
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
 * Legge un file JSON del tema.
 *
 * @param string $relativo Percorso dentro emme-theme.
 * @return array<string, mixed>|null
 */
function leggi_tema( string $relativo ): ?array {
	$file = dirname( __DIR__, 2 ) . '/emme-theme/' . $relativo;

	if ( ! is_readable( $file ) ) {
		return null;
	}

	$dati = json_decode( (string) file_get_contents( $file ), true );

	return is_array( $dati ) ? $dati : null;
}

echo "\nProve sul tema\n==============\n\n";

$theme_json = leggi_tema( 'theme.json' );

echo "I file si leggono\n";
prova_tema( 'theme.json', true, null !== $theme_json );

/*
 * WordPress mostra sempre il tema stesso come prima scelta, chiamandola
 * "Predefinito". Una variante che ripetesse la palette del tema comparirebbe
 * quindi due volte, identica, e l'utente vedrebbe doppioni: e' successo il
 * 04/11/2026 ed e' stato Manuel ad accorgersene.
 *
 * Questa prova impedisce che il difetto torni: nessuna variante di colore puo'
 * avere la stessa identica palette di theme.json.
 */
echo "\nNessuna variante ripete la palette del tema\n";

$palette_tema = array();

foreach ( $theme_json['settings']['color']['palette'] ?? array() as $c ) {
	$palette_tema[ $c['slug'] ] = strtolower( $c['color'] );
}

ksort( $palette_tema );

foreach ( glob( dirname( __DIR__, 2 ) . '/emme-theme/styles/colors/*.json' ) as $file ) {
	$dati    = json_decode( (string) file_get_contents( $file ), true );
	$palette = array();

	foreach ( $dati['settings']['color']['palette'] ?? array() as $c ) {
		$palette[ $c['slug'] ] = strtolower( $c['color'] );
	}

	ksort( $palette );

	prova_tema( basename( $file ) . ' ha colori suoi', false, $palette === $palette_tema );
}

echo "\nOgni variante dichiara un titolo\n";

foreach ( glob( dirname( __DIR__, 2 ) . '/emme-theme/styles/{,*/}*.json', GLOB_BRACE ) as $file ) {
	$dati = json_decode( (string) file_get_contents( $file ), true );
	$nome = str_replace( dirname( __DIR__, 2 ) . '/emme-theme/styles/', '', $file );

	prova_tema( $nome, true, is_array( $dati ) && ! empty( $dati['title'] ) );
}

echo "\nIl contenuto della pagina puo andare a tutto schermo\n";

// Se post-content non e dichiarato a tutto schermo, resta dentro la larghezza
// del contenuto e NESSUN blocco, nostro o del core, puo arrivare ai bordi dello
// schermo: la fascia colorata a tutta pagina diventa impossibile. E un difetto
// invisibile, perche tutto il resto continua a funzionare.
//
// Il delimitatore e la tilde e non la barra: la barra compare dentro il
// modello stesso e chiuderebbe l'espressione a meta'.
foreach ( glob( dirname( __DIR__, 2 ) . '/emme-theme/templates/*.html' ) as $file ) {
	$testo = (string) file_get_contents( $file );

	if ( ! str_contains( $testo, 'wp:post-content' ) ) {
		continue;
	}

	prova_tema(
		basename( $file ) . ': post-content e a tutto schermo',
		true,
		1 === preg_match( '~wp:post-content \{[^}]*"align":"full"~', $testo )
	);
}

/*
 * I MODELLI FUORI GERARCHIA VANNO DICHIARATI.
 *
 * Un file in `templates/` con un nome che WordPress non conosce non compare
 * da nessuna parte se non sta anche in `customTemplates`: nessun errore, solo
 * un modello che non si puo' scegliere.
 *
 * E il nome non deve cominciare per `page-`: quel prefisso nella gerarchia
 * vuol dire «il modello della pagina con quello slug», quindi `page-intera`
 * verrebbe preso al volo da una pagina che si chiama «intera». Sbagliato
 * cosi' la prima volta, il 09/11/2026, e corretto in `pagina-intera`.
 */
echo "\nI modelli di pagina\n";

$gerarchia = array(
	'index', 'home', 'front-page', 'singular', 'single', 'page', 'archive',
	'author', 'category', 'taxonomy', 'date', 'tag', 'attachment', 'search',
	'privacy-policy', '404',
);

$tema_json  = leggi_tema( 'theme.json' ) ?? array();
$dichiarati = array();

foreach ( $tema_json['customTemplates'] ?? array() as $voce ) {
	if ( isset( $voce['name'] ) ) {
		$dichiarati[] = $voce['name'];
	}
}

$non_dichiarati = array();
$col_prefisso   = array();

foreach ( glob( dirname( __DIR__, 2 ) . '/emme-theme/templates/*.html' ) as $file ) {
	$nome = basename( $file, '.html' );

	if ( in_array( $nome, $gerarchia, true ) ) {
		continue;
	}

	if ( ! in_array( $nome, $dichiarati, true ) ) {
		$non_dichiarati[] = $nome;
	}

	if ( str_starts_with( $nome, 'page-' ) ) {
		$col_prefisso[] = $nome;
	}
}

prova_tema( 'ogni modello fuori gerarchia e dichiarato in customTemplates', array(), $non_dichiarati );
prova_tema( 'nessun modello personale comincia per page-', array(), $col_prefisso );

$senza_file = array();

foreach ( $dichiarati as $nome ) {
	if ( ! file_exists( dirname( __DIR__, 2 ) . '/emme-theme/templates/' . $nome . '.html' ) ) {
		$senza_file[] = $nome;
	}
}

prova_tema( 'ogni modello dichiarato ha il suo file', array(), $senza_file );

/*
 * Un modello da pagina intera non deve stampare il titolo: su una pagina che
 * si apre a tutto schermo il titolo finisce sopra l'apertura. E' la ragione
 * per cui esiste.
 */
foreach ( $dichiarati as $nome ) {
	if ( ! str_contains( $nome, 'intera' ) ) {
		continue;
	}

	$testo = (string) file_get_contents( dirname( __DIR__, 2 ) . '/emme-theme/templates/' . $nome . '.html' );

	prova_tema( "$nome: non stampa il titolo della pagina", false, str_contains( $testo, 'wp:post-title' ) );
	prova_tema( "$nome: tiene la testata e il pie'", 2, substr_count( $testo, 'wp:template-part' ) );
}

/*
 * QUELLO CHE WORDPRESS AGGIUNGE E NOI NON VOGLIAMO
 *
 * Misurato sulla vetrina il 09/11/2026: la pagina pesava 254 kB e faceva 9
 * richieste. Due di quelle richieste e 67 kB non servivano a niente di
 * nostro, ed erano il contributo automatico di WordPress.
 */
echo "\nIl peso che WordPress aggiunge da solo\n";

$funzioni = (string) file_get_contents( dirname( __DIR__, 2 ) . '/emme-theme/functions.php' );

/*
 * Lo script delle emoji: 22,2 kB per convertire le emoji in immagini sui
 * browser che non le disegnano, e quei browser non esistono piu'. WordPress
 * lo aggancia in cinque posti diversi: toglierne solo uno lo lascia attaccato
 * altrove, ed e' l'errore classico di chi copia una riga sola da un forum.
 */
$agganci = array(
	"remove_action( 'wp_head', 'print_emoji_detection_script', 7 )",
	"remove_action( 'admin_print_scripts', 'print_emoji_detection_script' )",
	"remove_action( 'wp_print_styles', 'print_emoji_styles' )",
	"remove_filter( 'the_content_feed', 'wp_staticize_emoji' )",
	"remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' )",
);

$mancanti = array();

foreach ( $agganci as $aggancio ) {
	if ( ! str_contains( $funzioni, $aggancio ) ) {
		$mancanti[] = $aggancio;
	}
}

prova_tema( 'lo script delle emoji si toglie da tutti i suoi agganci', array(), $mancanti );
prova_tema( 'compreso il plugin di TinyMCE', true, str_contains( $funzioni, "'wpemoji'" ) );

/*
 * IL FOGLIO DEL TEMA ARRIVA ANCHE NELL'EDITOR.
 *
 * Fino al 21/11/2026 no: nell'editor c'erano solo le regole che WordPress
 * porta da theme.json, e quelle scritte a mano nello `style.css` - come
 * vanno a capo i titoli e i paragrafi, come si disegnano le tabelle -
 * restavano fuori. Era una delle ragioni per cui l'editor non somigliava al
 * sito.
 *
 * Questa prova non guarda solo che la riga ci sia: la riga e' agganciata al
 * controllo automatico dell'editor, che inietta quel foglio **solo se il
 * tema lo manda**. Togliendola, il banco smette di iniettarlo e smette anche
 * di accorgersi se il foglio del tema comanda sui nostri blocchi - in
 * silenzio. Questa prova e' quello che rompe il silenzio.
 */
echo "\nIl foglio del tema arriva anche nell editor\n";

prova_tema(
	'il tema manda il suo style.css nell editor',
	true,
	(bool) preg_match( "/add_editor_style\s*\(\s*'style\.css'\s*\)/", $funzioni )
);

// Su `after_setup_theme`: piu' tardi WordPress ha gia' raccolto i fogli
// dell'editor, e la chiamata non servirebbe a niente senza dirlo a nessuno.
prova_tema(
	'e lo fa su after_setup_theme',
	true,
	str_contains( $funzioni, "add_action( 'after_setup_theme', 'emme_theme_editor_styles' )" )
);

/*
 * E il banco deve guardare lo STESSO file. Se il tema mandasse `style.css` e
 * il banco ne iniettasse un altro, il controllo misurerebbe una cosa che nel
 * sito non succede: il difetto peggiore che un controllo possa avere.
 */
$banco_mjs = (string) @file_get_contents( __DIR__ . '/../banco/banco.mjs' );

prova_tema(
	'e il controllo dell editor inietta quello stesso foglio',
	true,
	str_contains( $banco_mjs, "add_editor_style" ) && str_contains( $banco_mjs, "'style.css'" )
);

/*
 * Il menu a panino di `core/navigation` si porta dietro il runtime
 * dell'Interactivity API: 41,8 kB piu' 3 kB di modulo, per aprire un menu su
 * telefono. Con `overlayMenu: never` spariscono tutti e due - verificato nel
 * browser, da 9 richieste a 7 - e le voci vanno a capo invece di chiudersi in
 * un panino. Per un menu corto e' un affare; chi vuole il panino lo rimette
 * dal blocco e si prende i 45 kB, sapendolo.
 */
$testata = (string) file_get_contents( dirname( __DIR__, 2 ) . '/emme-theme/parts/header.html' );

prova_tema( 'la testata non chiede il menu a panino', true, str_contains( $testata, '"overlayMenu":"never"' ) );
prova_tema( 'e le voci vanno a capo, se no su telefono escono dallo schermo', true, str_contains( $testata, '"flexWrap":"wrap"' ) );

/*
 * LA TAVOLOZZA DI UN CLIENTE NON STA NEL TEMA.
 *
 * C'era la tavolozza di un cliente in `styles/`, e qui c'erano due prove
 * sul suo corallo.
 * Manuel, 12/11/2026: «la tavolozza di un cliente non deve essere una
 * variante del tema, e'
 * semplicemente una tavolozza che abbiamo personalizzato per il suo sito, non
 * deve essere un set di colori che altri possono vedere».
 *
 * La tavolozza adesso vive **nel sito**, dentro agli stili salvati: e' li'
 * che WordPress scrive quello che si sceglie in Stili, ed e' il posto giusto
 * per una scelta che riguarda un sito solo.
 *
 * Quello che si sapeva sul corallo resta scritto nel documento di progetto,
 * perche' e' una decisione e non una regola: su carta chiara da' 3,12 contro
 * il 4,5 che le WCAG chiedono per il testo piccolo, Manuel l'ha guardato e ha
 * deciso che ci va lo stesso.
 */
/*
 * SI GUARDA ANCHE DENTRO ALLE SOTTOCARTELLE.
 *
 * Fino al 10/12/2026 questa prova leggeva `styles/*.json` e si fermava li':
 * `styles/colors/` e `styles/typography/` non le apriva nessuno, e la stessa
 * maglia larga c'era nello script che fa il pacchetto. Una tavolozza di un
 * cliente messa in una sottocartella sarebbe passata da tutte e due.
 */
$stili               = dirname( __DIR__, 2 ) . '/emme-theme/styles';
$varianti_di_clienti = glob( $stili . '/{,*/}*.json', GLOB_BRACE ) ?: array();
$fuori_posto         = array();

$nostre = array(
	'essenziale',
	'consulenza',
	'vivace',
	'4mstudio',
	'colors/02-essenziale',
	'colors/03-consulenza',
	'colors/04-vivace',
	'typography/02-solo-grottesco',
);

foreach ( $varianti_di_clienti as $variante ) {
	$dentro = substr( str_replace( '\\', '/', $variante ), strlen( $stili ) + 1, -5 );

	if ( ! in_array( $dentro, $nostre, true ) ) {
		$fuori_posto[] = $dentro;
	}
}

prova_tema( 'nel tema ci sono solo le varianti nostre', array(), $fuori_posto );

/*
 * I CARATTERI DICHIARATI DEVONO ESSERE QUELLI CHE VIAGGIANO.
 *
 * Lo script che fa il pacchetto toglie i caratteri che nessuna variante usa.
 * Se un domani il tema ne dichiarasse uno che quello script butta via, il
 * sito resterebbe senza quel carattere e nessuno lo direbbe: il browser
 * ripiega su un altro e sembra una scelta di gusto.
 */
$crea      = file_get_contents( dirname( __DIR__, 2 ) . '/rilascio/crea-pacchetti.ps1' );
$tolti     = array();
$dichiarati = array();

if ( 1 === preg_match( '/\$caratteriSenzaPadrone = @\(([^)]*)\)/', (string) $crea, $pezzo ) ) {
	preg_match_all( "/'([^']+)'/", $pezzo[1], $nomi );
	$tolti = $nomi[1];
}

$tema_json = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/emme-theme/theme.json' ), true );

foreach ( $tema_json['settings']['typography']['fontFamilies'] ?? array() as $famiglia ) {
	foreach ( $famiglia['fontFace'] ?? array() as $faccia ) {
		foreach ( (array) ( $faccia['src'] ?? array() ) as $file ) {
			$dichiarati[] = basename( (string) $file );
		}
	}
}

$buttati_per_sbaglio = array();

foreach ( $dichiarati as $file ) {
	foreach ( $tolti as $schema ) {
		if ( fnmatch( $schema, $file ) ) {
			$buttati_per_sbaglio[] = $file;
		}
	}
}

prova_tema( 'nessun carattere dichiarato dal tema viene tolto dal pacchetto', array(), $buttati_per_sbaglio );
prova_tema( 'e lo script ne toglie davvero qualcuno', true, count( $tolti ) > 0 );

/*
 * I DIECI SLOT, E LE VARIANTI LI DEVONO DICHIARARE TUTTI.
 *
 * Manuel, 12/11/2026, guardando la tavolozza del sito di Sara: «vedo i
 * pallini personalizzati, non vedo quelli con il nome Testo, Accento... come
 * dire che o gli uni o gli altri non servono».
 *
 * Aveva ragione, ed era un difetto nostro. Il tema offriva **sette** slot e
 * la tavolozza di un cliente ne usava **dieci**: i tre in piu' erano
 * potuti nascere solo come colori «personalizzati» del sito, e siccome gli
 * altri sette portavano gli stessi nomi interni dei nostri, li coprivano.
 * Due tavolozze sovrapposte, e quella del tema inerte.
 *
 * Adesso gli slot sono dieci e bastano: ogni sito personalizza i valori dai
 * suoi Stili, senza aggiungere colori propri.
 *
 * Una VARIANTE che dichiari la tavolozza la **sostituisce**: se ne elenca
 * sette, su quella variante i tre nuovi spariscono e le pagine che li usano
 * perdono il colore. Da qui questa prova.
 */
$slot = array( 'base', 'base-2', 'base-3', 'contrast', 'contrast-2', 'primary', 'secondary', 'accent', 'accent-2', 'accent-3' );

prova_tema(
	'il tema dichiara i dieci slot',
	$slot,
	array_column( (array) ( $theme_json['settings']['color']['palette'] ?? array() ), 'slug' )
);

$varianti_corte = array();

foreach ( glob( dirname( __DIR__, 2 ) . '/emme-theme/styles/*.json' ) ?: array() as $file_variante ) {
	$dati_variante = json_decode( (string) file_get_contents( $file_variante ), true );
	$tavolozza     = $dati_variante['settings']['color']['palette'] ?? null;

	// Una variante che non tocca i colori va benissimo: eredita i dieci.
	if ( ! is_array( $tavolozza ) ) {
		continue;
	}

	$mancanti = array_values( array_diff( $slot, array_column( $tavolozza, 'slug' ) ) );

	if ( array() !== $mancanti ) {
		$varianti_corte[] = basename( $file_variante, '.json' ) . ': ' . implode( ', ', $mancanti );
	}
}

prova_tema( 'e ogni variante li dichiara tutti e dieci', array(), $varianti_corte );

/*
 * Il contenitore misura la larghezza comprendendo bordo e padding.
 *
 * Senza, una scheda larga 1250 px con 40 di padding per lato ne occupava 1330
 * e usciva di 40 da ogni parte: misurato sulla Home di un sito vero il
 * 09/11/2026, la scheda del richiamo partiva da 83 invece che da 123.
 */
$stile_contenitore = (string) file_get_contents( dirname( __DIR__ ) . '/src/blocks/container/style.scss' );

prova_tema( 'il contenitore conta padding e bordo dentro la larghezza', true, str_contains( $stile_contenitore, 'box-sizing: border-box' ) );

/*
 * Il modello «Pagina intera» non mette spazio fra una fascia e l'altra.
 *
 * E' il modello delle pagine costruite a fasce, dove lo sfondo di una deve
 * toccare quello della successiva: il respiro lo da' il padding dentro ogni
 * fascia, non un margine fra l'una e l'altra. Senza questo, il `blockGap` del
 * tema - 1,5rem, cioe' 24 px - infilava una striscia di carta fra due fasce
 * colorate, e nella Home di un sito vero il ritratto dell'apertura restava
 * staccato dalla fascia verde di sotto. Misurato il 10/11/2026.
 */
$modello = (string) file_get_contents( dirname( __DIR__, 2 ) . '/emme-theme/templates/pagina-intera.html' );

prova_tema( 'il modello a fasce non lascia spazio fra una fascia e l altra', true, str_contains( $modello, '"blockGap":"0"' ) );

/*
 * `align-self`: come un blocco si allinea dentro il contenitore che lo
 * contiene, al contrario di `align` che vale per tutti i figli insieme.
 * Senza, in una riga non si puo' appoggiare in fondo una sola colonna.
 */
$tabella = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/shared/style-map.json' ), true );
$schema  = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/shared/emme-style.schema.json' ), true );

prova_tema( 'la tabella conosce align-self', 'align-self', $tabella['layout.alignSelf']['css'] ?? '(manca)' );
prova_tema(
	'e lo schema lo ammette su tutti e tre gli schermi',
	array( 'desktop', 'tablet', 'mobile' ),
	array_keys( $schema['$defs']['layout']['properties']['alignSelf']['properties'] ?? array() )
);

/*
 * Il tema dichiara le sue due parti del modello.
 *
 * Senza la dichiarazione WordPress le carica lo stesso - il file in `parts/`
 * basta - ma nell'editor finiscono sotto «Generale» invece che sotto
 * Intestazione e Pie' di pagina, e si chiamano «header» e «footer» invece di
 * avere un nome. Sta nel core: `_add_block_template_part_area_info()` in
 * `wp-includes/block-template-utils.php` assegna UNCATEGORIZED a chi non e'
 * dichiarato. Controllato il 10/11/2026.
 *
 * Modificabili lo erano gia': una parte del modello si modifica dall'editor e
 * la modifica si salva nel database del sito, non nel tema.
 */
$tema_json = json_decode( (string) file_get_contents( dirname( __DIR__, 2 ) . '/emme-theme/theme.json' ), true );
$parti     = array_column( $tema_json['templateParts'] ?? array(), 'area', 'name' );

prova_tema( "l'intestazione e' dichiarata come tale", 'header', $parti['header'] ?? '(non dichiarata)' );
prova_tema( "il pie' di pagina anche", 'footer', $parti['footer'] ?? '(non dichiarato)' );

/*
 * I titoli delle parti vanno in inglese, come quelli delle variazioni: la
 * sorgente del progetto e' in inglese e l'italiano e' una traduzione.
 */
$titoli = array_column( $tema_json['templateParts'] ?? array(), 'title' );

prova_tema( 'e i loro titoli sono in inglese', array( 'Header', 'Footer' ), $titoli );

/*
 * Il collegamento attorno a un'immagine non deve aggiungere spazio.
 *
 * Da `inline-block` il collegamento resta una «lettera» dentro il suo
 * contenitore, che gli riserva lo spazio sotto la riga di base anche con
 * line-height a zero: misurati 8,1 px sul logo di un sito vero il
 * 10/11/2026. Quegli 8 px spostavano tutta la pagina su coordinate a meta'
 * pixel, e alla giunzione fra l'apertura e la fascia verde compariva una riga
 * chiara larga un pixel.
 */
$stile_immagine = (string) file_get_contents( dirname( __DIR__ ) . '/src/blocks/image/style.scss' );

$blocco_link = substr( $stile_immagine, strpos( $stile_immagine, '.emme-image-link {' ) );
$blocco_link = substr( $blocco_link, 0, strpos( $blocco_link, '}' ) );

prova_tema( 'il collegamento attorno a un immagine e un blocco', true, str_contains( $blocco_link, 'display: block;' ) );
prova_tema( 'e largo quanto l immagine, non quanto la riga', true, str_contains( $blocco_link, 'width: fit-content;' ) );

/*
 * QUI C'ERANO DUE PROVE CHE NON PROVAVANO IL TEMA.
 *
 * Leggevano uno script scritto per allestire il sito di un cliente e
 * controllavano che usasse l'API giusta di WordPress per assegnare l'area di
 * una parte di modello. La lezione e' vera e serve - una parte salvata nel
 * database prende l'area da un TERMINE di tassonomia, con
 * `wp_set_object_terms( $id, 'header', 'wp_template_part_area' )`, e con
 * `update_post_meta` non succede niente - ma non riguarda il prodotto: sta
 * nella skill `clonasito`, che e' il posto delle cose che si fanno quando si
 * allestisce un sito.
 *
 * Tolte il 10/12/2026, quando si e' preparato il repository pubblico del
 * codice: li' dentro la cartella del cliente non c'e', e una prova che legge
 * un file che non esiste e' rossa per forza.
 */

/*
 * La posizione ancorata si puo' usare.
 *
 * Serve a tenere la testata in cima mentre si scorre. Due cose da sapere, e
 * tutte e due verificate nel browser il 10/11/2026:
 *
 * - l'ancoraggio NON si mette sulla parte del modello ma sul MODELLO, in un
 *   `core/group` che la avvolge: `position: sticky` tiene l'elemento dentro i
 *   confini del suo genitore, e il genitore di una testata e' l'elemento
 *   `<header>`, che e' alto quanto lei e se ne va con la pagina. Messo sul
 *   nostro contenitore dentro l'header, non succedeva niente;
 * - `core/template-part` non ha il supporto `position`, `core/group` si'
 *   (`supports.position.sticky` nel suo block.json), e non e' sperimentale.
 *
 * Senza questa impostazione il pannello Posizione non compare nell'editor.
 */
prova_tema( 'il tema permette di ancorare un blocco in cima', true, $tema_json['settings']['position']['sticky'] ?? false );

/*
 * -----------------------------------------------------------------------
 * Le traduzioni del tema (12/11/2026).
 * -----------------------------------------------------------------------
 *
 * Fino all'11/11/2026 i nomi dei colori, delle spaziature, delle dimensioni
 * del testo, dei caratteri e delle ombre erano scritti in italiano dentro
 * `theme.json`, e il tema non caricava nessuna traduzione: su un sito
 * inglese l'editor mostrava un pannello inglese con dentro «Sfondo
 * alternativo». Ora i nomi sono inglesi e l'italiano e' una traduzione, come
 * nel plugin dal 09/11.
 *
 * Qui si controlla la catena intera, perche' e' una catena che si rompe in
 * silenzio: WordPress cerca quei nomi con un CONTESTO davanti, dichiarato in
 * `wp-includes/theme-i18n.json`. Sbagliare contesto, o dimenticare una voce
 * nel catalogo, non produce nessun errore: resta l'inglese e basta.
 *
 * Gli SLUG non si controllano qui: ci pensa prove-contratto.php. Sono il
 * contratto pubblico e non si toccano - si cambiano solo i nomi.
 */
/*
 * LE OMBRE, E «LA MIA OMBRA».
 *
 * Manuel, 12/11/2026: «"la mia ombra" mi sta bene, ma deve esserci la
 * possibilita' di definire e modificare un'ombra anche sul singolo blocco».
 *
 * Le tre del tema sono la scala normale - leggera, media, marcata - e la
 * quarta e' quella che Manuel si tiene per se': sta qui, nel tema, perche'
 * il suo scopo e' cambiarla in un posto solo e vederla cambiare su tutte le
 * pagine. L'ombra del singolo blocco e' un'altra cosa e vive nel blocco.
 *
 * `defaultPresets: false` tiene fuori le ombre che WordPress porta di suo:
 * un elenco di sette voci, di cui tre nostre, non e' una scala.
 */
echo "\nLe ombre del tema\n";

$ombre_tema = array();

foreach ( (array) ( $theme_json['settings']['shadow']['presets'] ?? array() ) as $voce ) {
	if ( ! empty( $voce['slug'] ) ) {
		$ombre_tema[] = (string) $voce['slug'];
	}
}

prova_tema( 'le quattro ombre, in scala piu la sua', array( 'leggera', 'media', 'marcata', 'mia' ), $ombre_tema );
prova_tema( 'quelle di WordPress restano fuori', false, $theme_json['settings']['shadow']['defaultPresets'] ?? true );

// Ognuna deve essere un'ombra vera: una voce senza valore comparirebbe nel
// menu e non farebbe niente.
$ombre_vuote = array();

foreach ( (array) ( $theme_json['settings']['shadow']['presets'] ?? array() ) as $voce ) {
	if ( empty( $voce['shadow'] ) || ! str_contains( (string) $voce['shadow'], 'px' ) ) {
		$ombre_vuote[] = (string) ( $voce['slug'] ?? '?' );
	}
}

prova_tema( 'e ognuna disegna qualcosa', array(), $ombre_vuote );

/*
 * OGNI PRESET DEVE AVERE UN NOME CHE DICE COSA FA.
 *
 * Il 19/11/2026 le quattro ombre del tema si chiamavano davvero «Preset
 * 1», «Preset 2», «Preset 3», «Preset 4» - un riempitivo mai sostituito.
 * Tutte le altre famiglie avevano il nome vero, e la cosa si vedeva solo
 * aprendo quel pannello: nessuna prova la guardava. Chi ne aveva
 * personalizzata una non sapeva piu' quale avesse toccato.
 *
 * Lo SLUG e' il contratto - sta scritto nelle pagine dei clienti e non si
 * tocca mai. Il NOME e' l'etichetta, si corregge sempre, e deve essere
 * una parola: non vuoto, non uguale allo slug, non «Preset N».
 */
echo "\nI nomi dei preset\n";

$famiglie_di_preset = array(
	'color.palette'             => $theme_json['settings']['color']['palette'] ?? array(),
	'shadow.presets'            => $theme_json['settings']['shadow']['presets'] ?? array(),
	'spacing.spacingSizes'      => $theme_json['settings']['spacing']['spacingSizes'] ?? array(),
	'typography.fontFamilies'   => $theme_json['settings']['typography']['fontFamilies'] ?? array(),
	'typography.fontSizes'      => $theme_json['settings']['typography']['fontSizes'] ?? array(),
);

$nomi_riempitivi = array();

foreach ( $famiglie_di_preset as $famiglia => $voci ) {
	foreach ( (array) $voci as $voce ) {
		$slug = (string) ( $voce['slug'] ?? '?' );
		$nome = trim( (string) ( $voce['name'] ?? '' ) );

		$riempitivo = '' === $nome
			|| $nome === $slug
			|| 1 === preg_match( '/^preset\s*\d*$/i', $nome );

		if ( $riempitivo ) {
			$nomi_riempitivi[] = "{$famiglia}/{$slug} = «{$nome}»";
		}
	}
}

prova_tema( 'nessun nome e un riempitivo', array(), $nomi_riempitivi );

// E il nome deve essere traducibile: se non e' nel catalogo, nell'editor
// italiano resta l'inglese e nessuno lo segnala.
$contesti = array(
	'color.palette'           => 'Color name',
	'shadow.presets'          => 'Shadow name',
	'spacing.spacingSizes'    => 'Space size name',
	'typography.fontFamilies' => 'Font family name',
	'typography.fontSizes'    => 'Font size name',
);

$catalogo_tema = json_decode(
	(string) file_get_contents( __DIR__ . '/../../emme-theme/languages/it_IT.json' ),
	true
);

$messaggi_tema = (array) ( $catalogo_tema['messaggi'] ?? array() );
$senza_traduzione = array();

foreach ( $famiglie_di_preset as $famiglia => $voci ) {
	foreach ( (array) $voci as $voce ) {
		$nome = trim( (string) ( $voce['name'] ?? '' ) );

		if ( '' === $nome ) {
			continue;
		}

		$chiave = $contesti[ $famiglia ] . "\u{0004}" . $nome;

		if ( ! isset( $messaggi_tema[ $chiave ] ) ) {
			$senza_traduzione[] = "{$famiglia}: «{$nome}»";
		}
	}
}

prova_tema( 'e ognuno sta nel catalogo italiano', array(), $senza_traduzione );

/*
 * IL COLORE DELLE OMBRE VIENE DALLA TAVOLOZZA.
 *
 * Manuel, 12/11/2026: «devo poter scegliere anche i colori della tavolozza
 * del tema in uso in quel momento». Il suo era un discorso sul comando dei
 * colori, ma la domanda vera stava un gradino piu' su: **di che colore sono
 * le ombre del tema?**
 *
 * Erano inchiodate a un grigio-blu scritto a mano, uguale per sempre.
 * Adesso sono il colore del testo della tavolozza, diluito: cambiando
 * variante di stile cambiano anche loro, che e' tutto il punto di avere una
 * tavolozza.
 *
 * `color-mix` e' noto a tutti i browser da meta' 2023. Dove non lo fosse, il
 * browser butta via la dichiarazione e il blocco resta senza ombra: si perde
 * un rilievo, non si rompe una pagina.
 */
$ombre_fuori_tavolozza = array();

foreach ( (array) ( $theme_json['settings']['shadow']['presets'] ?? array() ) as $voce ) {
	if ( ! str_contains( (string) ( $voce['shadow'] ?? '' ), '--wp--custom--ombra--colore' ) ) {
		$ombre_fuori_tavolozza[] = (string) ( $voce['slug'] ?? '?' );
	}
}

prova_tema( 'ogni ombra prende il colore da un posto solo', array(), $ombre_fuori_tavolozza );

/*
 * E quel posto e' uno, ed e' un colore della tavolozza.
 *
 * Nell'editor delle ombre di WordPress la tavolozza non c'e': lo chiamano
 * senza l'elenco dei colori, e non e' una cosa che si possa cambiare da
 * fuori senza API private, che qui non si usano (principio 2). Quindi la
 * scelta del colore si fa qui, e si fa **una volta per tutte e quattro**.
 */
prova_tema(
	'e quel posto e un colore della tavolozza',
	true,
	str_contains( (string) ( $theme_json['settings']['custom']['ombra']['colore'] ?? '' ), 'var(--wp--preset--color--' )
);

/*
 * IL NOME DEL FILE DI TRADUZIONE, che e' quello che ha tenuto il tema in
 * inglese per giorni.
 *
 * Un tema che si porta le traduzioni nella **propria** cartella le nomina con
 * il solo nome della lingua: `languages/it_IT.l10n.php`. Il nome del dominio
 * davanti - `emme-theme-it_IT` - lo vuole solo chi le mette in
 * `wp-content/languages`, ed e' la forma che usano i plugin.
 *
 * Sta scritto nel core, in `_load_textdomain_just_in_time()`:
 *
 *     // Themes with their language directory outside of WP_LANG_DIR
 *     // have a different file name.
 *     if ( str_starts_with( $path, $template_directory ) || ... ) {
 *         $mofile = "{$path}{$locale}.mo";
 *     } else {
 *         $mofile = "{$path}{$domain}-{$locale}.mo";
 *     }
 *
 * e `load_textdomain()` prova per primo lo stesso nome con `.l10n.php`.
 *
 * Col nome sbagliato non succede NIENTE: nessun errore, nessun avviso, e ogni
 * nome del tema mostrato in inglese. Manuel l'ha segnalato due volte, prima
 * su «1 - smallest» e poi su «Light, Medium, Strong». Da qui la prova.
 */
echo "\nIl catalogo del tema ha il nome che WordPress cerca\n";

$cartella_lingue = dirname( __DIR__, 2 ) . '/emme-theme/languages';

prova_tema( 'il file si chiama come la lingua', true, file_exists( $cartella_lingue . '/it_IT.l10n.php' ) );
prova_tema( 'e non come un plugin', false, file_exists( $cartella_lingue . '/emme-theme-it_IT.l10n.php' ) );

// E il generatore non deve tornare a scriverlo com'era.
$generatore = senza_commenti( (string) @file_get_contents( dirname( __DIR__, 2 ) . '/emme-theme/strumenti/traduzioni.mjs' ) );

prova_tema( 'il generatore lo scrive con la sola lingua', true, str_contains( $generatore, '`${ LINGUA }.l10n.php`' ) );
prova_tema( 'e non ci rimette il dominio davanti', false, str_contains( $generatore, '`${ DOMINIO }-${ LINGUA }.l10n.php`' ) );

echo "\nI nomi del tema sono inglesi e l italiano e una traduzione\n";

$tema_dir  = dirname( __DIR__, 2 ) . '/emme-theme';
$separa    = chr( 4 );
$catalogo  = json_decode( (string) @file_get_contents( $tema_dir . '/languages/it_IT.json' ), true );
$messaggi  = is_array( $catalogo ) ? ( $catalogo['messaggi'] ?? array() ) : array();

prova_tema( 'il catalogo del tema si legge', true, count( $messaggi ) > 20 );

// Il contesto di ogni campo: lo dichiara WordPress, non noi.
$contesti = array(
	'color.palette'                 => 'Color name',
	'color.gradients'               => 'Gradient name',
	'color.duotone'                 => 'Duotone name',
	'spacing.spacingSizes'          => 'Space size name',
	'typography.fontSizes'          => 'Font size name',
	'typography.fontFamilies'       => 'Font family name',
	'shadow.presets'                => 'Shadow name',
);

/**
 * Tutti i nomi traducibili di un file del tema, con il loro contesto.
 *
 * @param array<string, mixed>  $dati     Il file gia letto.
 * @param array<string, string> $contesti Percorso dentro settings => contesto.
 * @return array<int, array{0: string, 1: string}> Coppie contesto/nome.
 */
function nomi_traducibili( array $dati, array $contesti ): array {
	$fuori = array();

	foreach ( $contesti as $percorso => $contesto ) {
		[ $sezione, $chiave ] = explode( '.', $percorso );

		foreach ( (array) ( $dati['settings'][ $sezione ][ $chiave ] ?? array() ) as $voce ) {
			if ( ! empty( $voce['name'] ) ) {
				$fuori[] = array( $contesto, (string) $voce['name'] );
			}
		}
	}

	foreach ( array( 'customTemplates' => 'Custom template name', 'templateParts' => 'Template part name' ) as $dove => $contesto ) {
		foreach ( (array) ( $dati[ $dove ] ?? array() ) as $voce ) {
			if ( ! empty( $voce['title'] ) ) {
				$fuori[] = array( $contesto, (string) $voce['title'] );
			}
		}
	}

	return $fuori;
}

$file_tema = array_merge(
	array( $tema_dir . '/theme.json' ),
	(array) glob( $tema_dir . '/styles/*.json' ),
	(array) glob( $tema_dir . '/styles/*/*.json' )
);

$senza_traduzione = array();
$quanti_nomi      = 0;

foreach ( $file_tema as $percorso ) {
	$dati = json_decode( (string) file_get_contents( (string) $percorso ), true );

	if ( ! is_array( $dati ) ) {
		continue;
	}

	foreach ( nomi_traducibili( $dati, $contesti ) as [ $contesto, $nome ] ) {
		++$quanti_nomi;

		// «Header» e «Footer» si scrivono uguali nelle due lingue: una voce di
		// catalogo che traduce una parola in se stessa non serve a nessuno.
		if ( isset( $messaggi[ $contesto . $separa . $nome ] ) ) {
			continue;
		}

		if ( in_array( $nome, array( 'Header', 'Footer' ), true ) ) {
			continue;
		}

		$senza_traduzione[] = basename( (string) $percorso ) . ': ' . $contesto . ' | ' . $nome;
	}
}

prova_tema( 'i nomi si leggono', true, $quanti_nomi > 50 );
prova_tema( 'ognuno ha la sua traduzione, col contesto giusto', array(), $senza_traduzione );

// Un nome rimasto in italiano si riconosce dalle parole che in inglese non
// esistono. Non e' un controllo di lingua: e' una rete per i casi gia' visti.
$italiano = array();

foreach ( $file_tema as $percorso ) {
	$dati = json_decode( (string) file_get_contents( (string) $percorso ), true );

	if ( ! is_array( $dati ) ) {
		continue;
	}

	foreach ( nomi_traducibili( $dati, $contesti ) as [ , $nome ] ) {
		if ( preg_match( '/\b(Sfondo|Testo|Titol|Primario|Secondario|Accento|Piccol|Grande|Normale|Media|Minima|Massima|Ampia|Sezione|Apertura|Verde|Salvia|Corallo|Oliva|Carta|Leggera|Marcata|Pagina)/iu', $nome ) ) {
			$italiano[] = basename( (string) $percorso ) . ': ' . $nome;
		}
	}
}

prova_tema( 'nessun nome e rimasto in italiano', array(), $italiano );

// E il tema deve davvero caricarle: senza questa chiamata il catalogo c'e' e
// non lo legge nessuno, che e' il modo piu' silenzioso di non funzionare.
$funzioni = (string) @file_get_contents( $tema_dir . '/functions.php' );

prova_tema( 'il tema carica le sue traduzioni', true, str_contains( $funzioni, 'load_theme_textdomain' ) );

// Il file prodotto deve dire la stessa cosa della fonte. Non e' versionato -
// si rigenera - quindi su una copia appena clonata non c'e' ancora: in quel
// caso si salta, come fa prove-traduzioni.php per il plugin.
$prodotto = $tema_dir . '/languages/emme-theme-it_IT.l10n.php';

if ( ! is_readable( $prodotto ) ) {
	echo "  --   non c e ancora: si produce con \"node strumenti/traduzioni.mjs\" dentro emme-theme\n";
} else {
	$letto = include $prodotto;

	prova_tema( 'il file prodotto e un array', true, is_array( $letto ) && isset( $letto['messages'] ) );
	prova_tema( 'e dice la stessa cosa della fonte', $messaggi, $letto['messages'] ?? array() );
	prova_tema( 'col dominio giusto', 'emme-theme', $letto['domain'] ?? '' );
}

// ---------------------------------------------------------------------------
/*
 * L'ANTEPRIMA DEL TEMA, E IL PEZZO CHE NON SI VEDE.
 *
 * `screenshot.png` e' 1200 x 900 - 4:3, la misura che WordPress chiede - ma
 * i due posti dove lo mostra usano due riquadri DIVERSI, e si legge in
 * `wp-admin/css/themes.css`:
 *
 *   - la griglia dei temi: `padding-top: 66.66666%`, cioe' 3:2 con
 *     `overflow: hidden`. Di 900 px se ne vedono 800;
 *   - la scheda «Dettagli tema»: `padding-top: 75%`, cioe' 4:3. Tutto.
 *
 * Il 22/11/2026 Manuel ha visto sparire il marchio dall'angolo quando il
 * tema e' attivo. Non lo copriva niente: stava a 26 px dal fondo, dentro ai
 * 100 px che la griglia taglia. Nella scheda grande c'era, e dal file da
 * solo non si vedeva: sembrava tutto a posto.
 *
 * Queste righe guardano la cosa che distingue i due casi: il numero deve
 * essere CALCOLATO dal riquadro 3:2, non scritto a mano. Rimettendo
 * `'bottom: 26px'` diventano rosse.
 */
echo "\nIl marchio dell anteprima sta dove si vede\n";

$anteprima = __DIR__ . '/../strumenti/anteprima.mjs';
$codice    = (string) @file_get_contents( $anteprima );

prova_tema( 'lo strumento dell anteprima c e', true, '' !== $codice );

prova_tema(
	'sa che la griglia mostra 3:2 e non 4:3',
	true,
	str_contains( $codice, 'const RIQUADRO_GRIGLIA = 3 / 2;' )
);

prova_tema(
	'e calcola quanti px taglia invece di indovinarli',
	true,
	str_contains( $codice, 'const TAGLIATI = ALTEZZA - ALTEZZA_VISIBILE;' )
);

prova_tema(
	'il marchio si appoggia sopra al taglio',
	true,
	str_contains( $codice, 'TAGLIATI + ARIA' )
);

prova_tema(
	'e non e piu inchiodato al fondo del file',
	false,
	str_contains( $codice, "'bottom: 26px'" )
);

/*
 * E SPOSTARLO E BASTA NON BASTAVA.
 *
 * Tirato su di 100 px, il marchio finiva SOPRA ALLA TERZA SCHEDA: visibile
 * si', ma a coprire del testo. Un difetto diverso e altrettanto brutto, e
 * l'ho visto solo rendendo la scheda del tema.
 *
 * La posizione quindi non si sceglie: si misura. Lo strumento cerca le fasce
 * orizzontali vuote nella meta' destra e ci appoggia il marchio. Se un
 * domani qualcuno rimette un numero fisso, queste righe diventano rosse.
 */
prova_tema(
	'cerca le fasce vuote invece di scegliere il posto',
	true,
	str_contains( $codice, 'const fasceVuote = await pagina.evaluate(' )
);

prova_tema(
	'e lo mette nella piu bassa in cui ci sta',
	true,
	str_contains( $codice, 'fascia.a - fascia.da >= fondoDelMarchio.alto' )
);

// E il verdetto non e' solo stampato: se il marchio finisce nel pezzo
// tagliato, lo strumento deve uscire male, se no nessuno se ne accorge.
prova_tema(
	'e se finisse nel pezzo tagliato lo strumento fallisce',
	true,
	str_contains( $codice, 'process.exit( dentro ? 0 : 1 );' )
);

// Le misure del file: se cambiano, tutto il ragionamento qui sopra salta.
$immagine = __DIR__ . '/../../emme-theme/screenshot.png';
$misure   = is_readable( $immagine ) ? @getimagesize( $immagine ) : false;

if ( false === $misure ) {
	echo "  --   screenshot.png non c e ancora: si rifa con \"node strumenti/anteprima.mjs\"\n";
} else {
	prova_tema( 'l anteprima e larga 1200', 1200, $misure[0] );
	prova_tema( 'e alta 900', 900, $misure[1] );
}

echo "\n==============\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
