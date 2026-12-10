<?php
/**
 * Prove della barra che resta in cima e si riduce.
 *
 * E' l'unico pezzo del plugin che descrive un COMPORTAMENTO: tutto il resto
 * scrive regole che valgono sempre, qui invece c'e' del JavaScript che guarda
 * lo scorrimento. Per questo le prove girano su tre piani diversi:
 *
 * - il generatore scrive le variabili giuste e niente di piu';
 * - il markup porta il segnaposto, senza il quale il contenuto salterebbe;
 * - lo script e il foglio di stile rispettano i tre vincoli che fanno la
 *   differenza fra un effetto che non si nota e uno che da' fastidio.
 *
 * I numeri di riferimento sono misurati su un sito con la testata che si accorcia il
 * 10/11/2026: 120 diventa 80 dopo 40 px di scorrimento, 40 dopo 80, poi si
 * ferma a 36, e il logo passa da 100 a 30.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once __DIR__ . '/aiuti.php';
require_once dirname( __DIR__ ) . '/inc/Css/Builder.php';

use Emme\Css\Builder;

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_ancora( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "Prove della barra ancorata\n";
echo "==========================\n";

/* ------------------------------------------------ Quello che scrive il CSS */

echo "\nLe variabili che il generatore scrive\n";

Builder::reset();
Builder::add( 'an0001', array(
	'scroll' => array(
		'pin'        => array( 'desktop' => true, 'mobile' => false ),
		'mode'       => 'shrink',
		'minHeight'  => '60px',
		'contentMin' => 0.35,
		'zIndex'     => 100,
		'background' => 'var:preset|color|base',
		'shadow'     => 'var:preset|shadow|media',
	),
) );

$css = Builder::stylesheet();

prova_ancora(
	'le misure diventano variabili sul blocco',
	true,
	str_contains( $css, '.emme-b-an0001.emme-b-an0001{--emme-anc-on:1;--emme-anc-hmin:60px;--emme-anc-pmin:0.35;--emme-anc-z:100;}' )
);

prova_ancora(
	'sfondo e ombra da ancorata stanno su un selettore a parte',
	true,
	str_contains( $css, '.emme-b-an0001.emme-b-an0001.is-ancorata{background-color:var(--wp--preset--color--base);box-shadow:var(--wp--preset--shadow--media);}' )
);

prova_ancora(
	"l'interruttore si spegne sul telefono, dove una testata fissa mangia schermo",
	true,
	str_contains( $css, '@media (max-width:767px){.emme-b-an0001.emme-b-an0001{--emme-anc-on:0;}}' )
);

Builder::reset();
Builder::add( 'an0002', array( 'scroll' => array( 'pin' => array( 'desktop' => true ), 'contentMin' => 9, 'zIndex' => 5000 ) ) );

prova_ancora(
	'i valori fuori scala vengono riportati dentro',
	true,
	str_contains( Builder::stylesheet(), '--emme-anc-pmin:1;--emme-anc-z:999;' )
);

Builder::reset();
Builder::add( 'an0003', array( 'scroll' => array( 'mode' => 'shrink', 'minHeight' => '60px' ) ) );

prova_ancora(
	'senza "resta in cima" non si scrive niente di responsive',
	false,
	str_contains( Builder::stylesheet(), '--emme-anc-on' )
);

/* ------------------------------------------------------- Il markup */

echo "\nIl markup\n";

/*
 * Il markup non sta piu' dentro al render del contenitore.
 *
 * Fino al 12/11/2026 queste tre cose - il marcatore, il segnaposto, lo
 * script - erano scritte a mano li' dentro, ed e' esattamente il motivo per
 * cui nessun altro blocco le aveva, pur offrendo lo stesso pannello: una
 * regola copiata non si copia. Adesso stanno in `inc/Ancoraggio.php` e ogni
 * render la chiama. Che la chiamino tutti lo controlla
 * `prove-controlli.php`; che faccia la cosa giusta si controlla qui.
 */
$render = (string) file_get_contents( dirname( __DIR__ ) . '/inc/Ancoraggio.php' );

prova_ancora(
	'il blocco si marca con un attributo che lo script sa leggere',
	true,
	str_contains( $render, "\$extra['data-emme-anc'] = \$modi;" )
);

prova_ancora(
	'e viene avvolto in un segnaposto, se no il contenuto sotto salta',
	true,
	str_contains( $render, "'<div class=\"emme-anc-posto\">'" )
);

prova_ancora(
	'il segnaposto compare solo quando serve',
	true,
	substr_count( $render, 'emme-anc-posto' ) === 1 && str_contains( $render, 'self::attivo( $style ) ?' )
);

prova_ancora(
	'lo script viene chiesto solo da chi lo usa',
	true,
	str_contains( $render, 'Output::use_ancoraggio()' )
);

/* ------------------------------------------- Le tre cose che non si cambiano */

echo "\nLe tre cose che fanno la differenza\n";

$script = (string) file_get_contents( dirname( __DIR__ ) . '/shared/testata-ancorata.js' );

/*
 * Il foglio non e' piu' quello del contenitore.
 *
 * Era li', attaccato alla sua classe, ed e' per questo che nessun altro
 * blocco riusciva ad ancorarsi pur offrendo lo stesso pannello: il marcatore
 * si poteva anche mettere, ma non c'era una riga di CSS che lo guardasse.
 * Dal 12/11/2026 le regole stanno in `shared/ancoraggio.css`, con il solo
 * `[data-emme-anc]`, e si caricano da `Output::use_ancoraggio()` insieme allo
 * script: solo nelle pagine in cui qualcosa si ancora davvero.
 *
 * Non si duplicano in ogni blocco come lo sfondo animato e il velo, perche'
 * quelli si devono vedere anche nell'editor e questo no: nell'editor non si
 * scorre una pagina vera.
 */
// Senza i commenti: qui sopra, dentro al foglio, il vecchio selettore e'
// nominato nella spiegazione, e una prova che cerca una parola nel codice si
// fa ingannare da un commento che la contiene.
$foglio = senza_commenti( (string) file_get_contents( dirname( __DIR__ ) . '/shared/ancoraggio.css' ) );

prova_ancora( 'il foglio vale per qualunque blocco, non per il solo contenitore', false, str_contains( $foglio, '.emme-container[data-emme-anc]' ) );
prova_ancora( 'e si aggancia al solo marcatore', true, str_contains( $foglio, '[data-emme-anc].is-ancorata {' ) );

/*
 * ANCORANDOSI, UN BLOCCO TIENE LA SUA LARGHEZZA.
 *
 * `left: 0; right: 0` e' giusto per una testata - una barra occupa tutta la
 * pagina per definizione - e sbagliato per qualunque altro blocco. Manuel,
 * 12/11/2026, con una fisarmonica dentro una colonna: «quando sale in cima
 * alla pagina si allarga tutta e sta veramente male».
 *
 * I due numeri li misura lo script sul segnaposto, che e' rimasto nel flusso
 * e quindi sa dov'era il blocco. Misurato in Chrome, finestra da 1063 px: il
 * blocco stava a 174 ed era largo 700 prima, durante e dopo l'ancoraggio.
 */
prova_ancora( 'da ancorato non si allarga da un bordo all altro', false, str_contains( $foglio, 'right: 0;' ) );
prova_ancora( 'tiene il posto che aveva', true, str_contains( $foglio, 'left: var(--emme-anc-left' ) );
prova_ancora( 'e la larghezza che aveva', true, str_contains( $foglio, 'width: var(--emme-anc-w' ) );
prova_ancora( 'contando il riquadro allo stesso modo in cui e stato misurato', true, str_contains( $foglio, 'box-sizing: border-box;' ) );

/*
 * 1. L'altezza non si anima a tempo. Se qualcuno mettesse una transizione
 *    sull'altezza, l'effetto smetterebbe di seguire il dito e comincerebbe a
 *    sembrare un'animazione: e' esattamente cio' che lo rende fastidioso.
 */
$blocco_ancorata = substr( $foglio, (int) strpos( $foglio, '[data-emme-anc] {' ) );
$blocco_ancorata = substr( $blocco_ancorata, 0, (int) strpos( $blocco_ancorata, '}' ) );

prova_ancora(
	"l'altezza non ha nessuna transizione: segue il dito",
	false,
	str_contains( $blocco_ancorata, 'height 0' ) || str_contains( $blocco_ancorata, 'all 0' )
);

// 2. Il lavoro per fotogramma e' una scrittura sola: la variabile del fattore.
prova_ancora(
	'lo script scrive una variabile sola mentre si scorre',
	1,
	substr_count( $script, "setProperty( '--emme-anc-s'," ) - substr_count( $script, "setProperty( '--emme-anc-s', '1' )" ) - substr_count( $script, "setProperty( '--emme-anc-s', '0' )" )
);

prova_ancora(
	"l'ascolto dello scorrimento e passivo, se no la pagina scatta",
	true,
	str_contains( $script, "addEventListener( 'scroll', chiedi, { passive: true } )" )
);

prova_ancora(
	'e passa dal ritmo di disegno del browser',
	true,
	str_contains( $script, 'window.requestAnimationFrame( giro )' )
);

// 3. Chi ha chiesto meno movimento non se lo vede muovere sotto gli occhi.
prova_ancora(
	'chi ha chiesto meno movimento riceve la barra gia ridotta',
	true,
	str_contains( $script, "'(prefers-reduced-motion: reduce)'" ) && str_contains( $script, "setProperty( '--emme-anc-s', '0' )" )
);

prova_ancora(
	'e il foglio toglie anche le transizioni',
	true,
	str_contains( $foglio, '@media (prefers-reduced-motion: reduce)' )
);

/*
 * Il posto del logo non si restringe insieme al logo.
 *
 * Mentre il logo si rimpicciolisce lo spazio che occupava si libera, e in una
 * riga con gli elementi distribuiti il menu ci scivola dentro: misurati 112 px
 * di spostamento sulla testata di un sito vero il 10/11/2026, dove il sito
 * originale tiene le voci ferme a 663.
 */
prova_ancora(
	'il posto del logo resta largo com era',
	true,
	str_contains( $script, "posto.style.minWidth = posto.getBoundingClientRect().width + 'px';" )
);

// I due numeri che tengono il blocco dov'era: si misurano sul SEGNAPOSTO,
// che e' l'unico rimasto nel flusso, e non sul blocco, che potrebbe essere
// gia' staccato.
prova_ancora(
	'lo script misura dove stava e quanto era largo',
	true,
	str_contains( $script, 'function misuraRiquadro( barra )' )
		&& str_contains( $script, "'--emme-anc-left'" )
		&& str_contains( $script, "'--emme-anc-w'" )
);

/*
 * E QUEI DUE NUMERI NON DEVONO INVECCHIARE.
 *
 * Sono una fotografia, e fra il caricamento della pagina e il momento in cui
 * ci si ancora puo' essere cambiato tutto: un carattere arrivato dopo,
 * un'immagine che si prende il suo posto, qualcosa li' sopra che si apre.
 * Nessuna di queste cose fa scattare `resize`, che era l'unica occasione in
 * cui si rimisurava.
 *
 * Manuel, 12/11/2026: nello `style` di una riga ancorata c'era scritto
 * `--emme-anc-left: 103.6px` mentre il blocco stava a trecento e passa. Il
 * numero non era sbagliato: era vecchio.
 *
 * Due rimedi, e servono tutti e due: si rimisura **un attimo prima di
 * staccarsi**, e si **guarda il segnaposto** con un ResizeObserver.
 * Misurato in Chrome: colonna da 400 al caricamento, allargata a 680 senza
 * toccare la finestra, e la riga si e' ancorata a 184/680, cioe' esattamente
 * dove stava.
 */
prova_ancora(
	'si rimisura un attimo prima di staccarsi',
	true,
	(bool) preg_match( '/function attacca\( barra \) \{.*?misuraRiquadro\( barra \);/s', senza_commenti( $script ) )
);

prova_ancora(
	'e il segnaposto si guarda, non si misura una volta sola',
	true,
	str_contains( $script, 'guardia.observe( barra.posto )' )
);

// Si osserva il segnaposto per rileggere SOLO il riquadro orizzontale:
// l'altezza la scrive questo stesso script sul segnaposto, e rileggerla da
// li' girerebbe in tondo.
prova_ancora(
	'e dall osservatore non si rimisura l altezza',
	false,
	(bool) preg_match( '/emmeBarra \) \{\s*misura\( /s', senza_commenti( $script ) )
);

/*
 * I pulsanti si assottigliano ma il testo resta della sua misura: un testo
 * scalato si legge peggio e si vede che e' stato stirato.
 */
prova_ancora(
	'i pulsanti si assottigliano nello spazio, non nel testo',
	true,
	str_contains( $foglio, '[data-emme-anc].is-ancorata :where(.wp-element-button, .emme-button)' )
		&& str_contains( $foglio, '--emme-anc-bpt' )
);

prova_ancora(
	'senza segnaposto lo script non ancora niente',
	true,
	str_contains( $script, "if ( ! posto ) {" )
);

/*
 * I due modi, misurati su due siti diversi: `shrink` si accorcia strada
 * facendo (un sito con la testata che si accorcia), `slide` compare gia' ridotta dopo
 * una soglia (un sito con la testata che scivola, che arriva a 300 px gia' alta 70).
 */
echo "
I due modi
";

Builder::reset();
Builder::add( 'an0004', array( 'scroll' => array( 'pin' => array( 'desktop' => true ), 'mode' => 'slide', 'threshold' => '300px' ) ) );

prova_ancora( 'la soglia di «scivola» diventa una variabile', true, str_contains( Builder::stylesheet(), '--emme-anc-soglia:300px' ) );

prova_ancora(
	'il modo viaggia nell attributo, cosi lo script lo legge',
	true,
	str_contains( $render, "in_array( \$scroll['mode'] ?? '', self::MODI, true )" )
		&& str_contains( $render, "MODI = array( 'shrink', 'slide' )" )
);

prova_ancora(
	'«scivola» arriva gia ridotta, senza accorciarsi strada facendo',
	true,
	str_contains( $script, 'if ( barra.scivola ) {' ) && str_contains( $script, 'barra.soglia >= 0 ? barra.soglia : barra.altezza' )
);

prova_ancora(
	'e la sua unica animazione e l ingresso',
	true,
	str_contains( $foglio, '@keyframes emme-anc-scivola' )
);

/*
 * Il reset dei margini non deve battere quello che si imposta dal pannello.
 * I figli si scrivono PRIMA del genitore - WordPress rende il contenuto
 * interno per primo - quindi a parita' di forza vincerebbe il reset: con
 * `:where()` la sua forza e' zero e perde contro qualunque regola.
 */
prova_ancora(
	'il reset dei margini ha forza zero',
	true,
	str_contains( (string) file_get_contents( dirname( __DIR__ ) . '/inc/Css/Builder.php' ), "':where(' . \$classe . ') > *'" )
);

/* --------------------------------------------- Il pannello e lo schema */

echo "\nIl pannello e lo schema\n";

$schema = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/shared/emme-style.schema.json' ), true );
$campi  = array_keys( $schema['$defs']['scroll']['properties'] ?? array() );

prova_ancora(
	'lo schema ha tutti i campi che Manuel ha chiesto',
	array( 'pin', 'mode', 'threshold', 'minHeight', 'contentMin', 'top', 'zIndex', 'background', 'shadow', 'hideDown' ),
	$campi
);

prova_ancora(
	'solo "resta in cima" cambia da uno schermo all altro',
	array( 'desktop', 'tablet', 'mobile' ),
	array_keys( $schema['$defs']['scroll']['properties']['pin']['properties'] ?? array() )
);

$pannello = (string) file_get_contents( dirname( __DIR__ ) . '/src/controls/PannelloScorrimento.js' );

prova_ancora(
	'il pannello e registrato fra gli altri',
	true,
	str_contains(
		(string) file_get_contents( dirname( __DIR__ ) . '/src/controls/ControlliEmmeStyle.js' ),
		"{ chiave: 'scorrimento', componente: PannelloScorrimento, perSchermo: true }"
	)
);

prova_ancora(
	'e avvisa che senza sfondo il contenuto si legge attraverso',
	true,
	str_contains( $pannello, 'shows through the menu' )
);

// ---------------------------------------------------------------------------
echo "\nQuello che non ci sta piu dentro non esce\n";

/*
 * Manuel, 12/11/2026: «la fisarmonica quando viene compattata in alto posta
 * la scritta del secondo elemento a destra». Seconda segnalazione dello
 * stesso difetto, e stavolta misurata in Chrome: una fisarmonica con tre
 * righe alte 54 ridotta a 64 pixel ha dentro 162 pixel di contenuto. Le
 * righe che non ci stanno escono dal riquadro e finiscono **sopra alla
 * pagina** che scorre; dove vanno a finire dipende dal blocco, per questo da
 * lui si vedevano spostate di lato.
 *
 * Su una testata non si notava: una barra ha una riga sola, e quello che si
 * stringe sono gli spazi. Con piu' righe nessuna altezza minima fa tornare
 * il conto.
 */
prova_ancora(
	'un blocco che si rimpicciolisce ritaglia quello che avanza',
	true,
	(bool) preg_match( "/\[data-emme-anc~='shrink'\]\.is-ancorata\s*\{[^}]*overflow:\s*hidden/s", $foglio )
);

/*
 * E solo dove si e' chiesto che si rimpicciolisca: un blocco che resta in
 * cima intero non ha niente da ritagliare, e tagliarlo gli porterebbe via un
 * menu a tendina o un'ombra.
 */
prova_ancora(
	'ma non chi si limita a restare in cima',
	false,
	(bool) preg_match( "/\[data-emme-anc\]\.is-ancorata\s*\{[^}]*overflow:\s*hidden/s", $foglio )
);

// ---------------------------------------------------------------------------
echo "\nI colori della tavolozza arrivano dentro alla tela\n";

/*
 * Manuel, 12/11/2026: «il colore non e' applicato all'icona, anche l'ombra
 * non cambia colore».
 *
 * Un colore della tavolozza si salva come riferimento e diventa una
 * variabile CSS, che un foglio del nucleo definisce. Se quel foglio non
 * entra nella tela dell'editor - che dalla 6.3 e' un iframe - ogni nostro
 * colore preso dalla tavolozza resta senza effetto nell'editor, mentre sul
 * sito funziona. Nella console di Manuel c'era l'avviso del nucleo che
 * diceva proprio questo.
 *
 * La regola che ne esce: non si dipende da un foglio che non e' nostro.
 */
$output_php = senza_commenti( (string) @file_get_contents( dirname( __DIR__ ) . '/inc/Css/Output.php' ) );

prova_ancora( 'le variabili dei colori si dichiarano anche da noi', true, str_contains( $output_php, 'function variabili_tavolozza' ) );

/*
 * `enqueue_block_assets` e non `enqueue_block_editor_assets`: e' il solo
 * gancio che WordPress porta dentro all'iframe, e lo dice il nucleo stesso
 * nell'avviso che compare in console.
 */
prova_ancora( 'col gancio che entra nella tela', true, str_contains( $output_php, "add_action( 'enqueue_block_assets', array( self::class, 'variabili_tavolozza' ) )" ) );

// Si leggono dall'API pubblica, che tiene gia' conto del tema, delle
// varianti e di quello che il sito ha aggiunto dagli Stili.
prova_ancora( 'leggendoli dall API pubblica', true, str_contains( $output_php, 'wp_get_global_settings( $dove )' ) );

/*
 * NON SOLO I COLORI, e il 19/11/2026 si e' visto perche'.
 *
 * Manuel aveva messo un'ombra presa dal tema e nell'editor non si vedeva,
 * mentre sul sito c'era. Stessa causa dei colori del 12/11: dentro alla tela
 * `var(--wp--preset--shadow--foto)` non esisteva, quindi la regola c'era e
 * non diceva niente.
 *
 * Qui si pretende che arrivi OGNI famiglia di preset che lo SCHEMA sa
 * nominare. Se un domani se ne aggiunge una quinta e nessuno la porta nella
 * tela, questa prova diventa rossa, invece di lasciare un blocco senza
 * vestito solo nell'editor.
 */
$schema_testo = (string) @file_get_contents( dirname( __DIR__ ) . '/shared/emme-style.schema.json' );

preg_match_all( '/preset\|([a-z-]+)\|/', $schema_testo, $famiglie_trovate );

$famiglie = array_values( array_unique( $famiglie_trovate[1] ) );

prova_ancora( 'lo schema nomina quattro famiglie di preset', 4, count( $famiglie ) );

$fuori_dalla_tela = array();

foreach ( $famiglie as $famiglia ) {
	if ( ! str_contains( $output_php, "'" . $famiglia . "' )," ) ) {
		$fuori_dalla_tela[] = $famiglia;
	}
}

prova_ancora( 'e arrivano tutte dentro alla tela', array(), $fuori_dalla_tela );

// Nell'ordine di WordPress: l'ultimo che porta un nome vince.
prova_ancora( 'e nell ordine giusto delle provenienze', true, str_contains( $output_php, "array( 'default', 'theme', 'custom' )" ) );

// Solo nell'editor: sul sito le variabili ci sono gia'.
prova_ancora( 'solo nell editor', true, str_contains( $output_php, '! is_admin()' ) );

// Quello che finisce in pagina passa dal filtro del generatore.
prova_ancora( 'i valori passano dal filtro', true, str_contains( $output_php, 'Builder::clean_value( $grezzo )' ) );

/*
 * I CARATTERI ARRIVANO CON LE VIRGOLETTE e il filtro li rifiuterebbe. Si
 * tolgono prima di chiedere, perche' in CSS un nome con lo spazio e' valido
 * anche senza: allentare il filtro per farceli stare vorrebbe dire aprirlo
 * per tutti.
 */
prova_ancora( 'e ai caratteri si tolgono le virgolette, senza allentare il filtro', true, str_contains( $output_php, "'font-family' === \$nome" ) );

echo "\n==========================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
