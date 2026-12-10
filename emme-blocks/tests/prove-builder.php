<?php
/**
 * Prove del generatore CSS.
 *
 * Si lancia dalla cartella del progetto:
 *   <php> emme-blocks/tests/prove-builder.php
 *
 * dove <php> e' il PHP fornito da Local, per esempio:
 *   %APPDATA%\Local\lightning-services\php-8.2.27+1\bin\win64\php.exe
 *
 * Stampa una riga per prova e un riepilogo. Esce con codice 1 se qualcosa non
 * passa, cosi' lo si puo' agganciare a un controllo automatico piu' avanti.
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
function prova( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nProve del generatore CSS\n========================\n\n";

// ---------------------------------------------------------------- la tabella

echo "La tabella delle corrispondenze\n";
$map = Builder::map();
prova( 'la tabella si carica', true, count( $map ) > 10 );
prova( 'le note non diventano regole', false, isset( $map['_descrizione'] ) );
prova( 'conosce il padding', true, isset( $map['spacing.padding'] ) );

// ---------------------------------------------------------------- preset

echo "\nI riferimenti ai preset del tema\n";
prova( 'colore', 'var(--wp--preset--color--primary)', Builder::resolve_preset( 'var:preset|color|primary' ) );
prova( 'spaziatura', 'var(--wp--preset--spacing--40)', Builder::resolve_preset( 'var:preset|spacing|40' ) );
prova( 'un valore normale resta intatto', '2rem', Builder::resolve_preset( '2rem' ) );

// ---------------------------------------------------------------- valori rifiutati

echo "\nValori che devono essere rifiutati\n";
prova( 'punto e virgola', null, Builder::clean_value( 'red;position:fixed' ) );
prova( 'parentesi graffa', null, Builder::clean_value( 'red}body{display:none' ) );
prova( 'javascript', null, Builder::clean_value( 'javascript:alert(1)' ) );
prova( 'url() a mano', null, Builder::clean_value( 'url(http://esterno/x.png)' ) );
prova( 'stringa vuota', null, Builder::clean_value( '   ' ) );
prova( 'apertura di commento CSS', null, Builder::clean_value( 'red/*' ) );
prova( 'chiusura di commento CSS', null, Builder::clean_value( '*/red' ) );
prova( 'parentesi lasciata aperta', null, Builder::clean_value( 'calc(100% - 2rem' ) );
prova( 'parentesi chiusa di troppo', null, Builder::clean_value( 'red)' ) );
prova( 'valore buono', 'clamp(2rem, 4vw, 2.5rem)', Builder::clean_value( 'clamp(2rem, 4vw, 2.5rem)' ) );
prova( 'calcolo con divisione', 'calc(100% / 3)', Builder::clean_value( 'calc(100% / 3)' ) );
prova( 'calcolo con moltiplicazione', 'calc(2rem * 2)', Builder::clean_value( 'calc(2rem * 2)' ) );
prova( 'parentesi annidate in pari', 'calc(100% - min(2rem, 3vw))', Builder::clean_value( 'calc(100% - min(2rem, 3vw))' ) );

// ---------------------------------------------------------------- layout

echo "\nLayout\n";
prova(
	'la griglia porta con se le dodici colonne',
	array(
		'display'               => 'grid',
		'grid-template-columns' => 'repeat(12, 1fr)',
	),
	Builder::declarations( array( 'layout' => array( 'display' => array( 'desktop' => 'grid' ) ) ), 'desktop' )
);
prova(
	'flex non porta le colonne',
	array( 'display' => 'flex' ),
	Builder::declarations( array( 'layout' => array( 'display' => array( 'desktop' => 'flex' ) ) ), 'desktop' )
);
prova(
	'quante colonne occupa',
	array( 'grid-column' => 'span 4' ),
	Builder::declarations( array( 'layout' => array( 'span' => array( 'desktop' => 4 ) ) ), 'desktop' )
);
prova(
	'start diventa flex-start',
	array( 'justify-content' => 'flex-start' ),
	Builder::declarations( array( 'layout' => array( 'justify' => array( 'desktop' => 'start' ) ) ), 'desktop' )
);
prova(
	'center resta center',
	array( 'justify-content' => 'center' ),
	Builder::declarations( array( 'layout' => array( 'justify' => array( 'desktop' => 'center' ) ) ), 'desktop' )
);
prova(
	'a capo si',
	array( 'flex-wrap' => 'wrap' ),
	Builder::declarations( array( 'layout' => array( 'wrap' => array( 'desktop' => true ) ) ), 'desktop' )
);
prova(
	'a capo no',
	array( 'flex-wrap' => 'nowrap' ),
	Builder::declarations( array( 'layout' => array( 'wrap' => array( 'desktop' => false ) ) ), 'desktop' )
);

// ---------------------------------------------------------------- responsive

echo "\nComportamento per schermo\n";
$responsive = array(
	'spacing' => array(
		'padding' => array(
			'desktop' => array(
				'top'    => 'var:preset|spacing|70',
				'bottom' => 'var:preset|spacing|70',
			),
			'mobile'  => array( 'top' => 'var:preset|spacing|50' ),
		),
	),
);
prova(
	'il desktop e la base',
	array(
		'padding-top'    => 'var(--wp--preset--spacing--70)',
		'padding-bottom' => 'var(--wp--preset--spacing--70)',
	),
	Builder::declarations( $responsive, 'desktop' )
);
prova(
	'il tablet non eredita: non era stato indicato',
	array(),
	Builder::declarations( $responsive, 'tablet' )
);
prova(
	'il telefono sovrascrive solo quello che dice',
	array( 'padding-top' => 'var(--wp--preset--spacing--50)' ),
	Builder::declarations( $responsive, 'mobile' )
);

$non_responsive = array( 'border' => array( 'radius' => '12px' ) );
prova(
	'una proprieta non responsive sta sul desktop',
	array( 'border-radius' => '12px' ),
	Builder::declarations( $non_responsive, 'desktop' )
);
prova(
	'e non si ripete sugli altri schermi',
	array(),
	Builder::declarations( $non_responsive, 'mobile' )
);

// ---------------------------------------------------------------- visibilita

echo "\nVisibilita\n";
$nascosto = array(
	'layout'     => array( 'display' => array( 'desktop' => 'grid', 'mobile' => 'block' ) ),
	'visibility' => array( 'hideOn' => array( 'mobile' ) ),
);
prova(
	'sul desktop si vede',
	array(
		'display'               => 'grid',
		'grid-template-columns' => 'repeat(12, 1fr)',
	),
	Builder::declarations( $nascosto, 'desktop' )
);
$mobile = Builder::declarations( $nascosto, 'mobile' );
prova( 'sul telefono sparisce', 'none', $mobile['display'] ?? null );
prova( 'e la regola che nasconde e scritta per ultima', 'display', array_key_last( $mobile ) );

// ---------------------------------------------------------------- sfondo

echo "\nSfondo\n";
prova(
	'immagine con le sue proprieta',
	array(
		'background-image'  => 'url(/wp-content/uploads/2026/11/foto.jpg)',
		'background-size'   => 'cover',
		'background-repeat' => 'no-repeat',
	),
	Builder::declarations(
		array(
			'background' => array(
				'image' => array(
					'url'    => '/wp-content/uploads/2026/11/foto.jpg',
					'size'   => 'cover',
					'repeat' => 'no-repeat',
				),
			),
		),
		'desktop'
	)
);
prova(
	'un indirizzo che non e un indirizzo non produce niente',
	array(),
	Builder::declarations(
		array( 'background' => array( 'image' => array( 'url' => 'javascript:alert(1)' ) ) ),
		'desktop'
	)
);

$con_velo = Builder::rules_for(
	'k3f9a2',
	array(
		'background' => array(
			'color'   => 'var:preset|color|base',
			'overlay' => array(
				'color'   => '#000000',
				'opacity' => 0.4,
			),
		),
	)
);
prova(
	'il velo vive su uno pseudo-elemento',
	array(
		'background-color' => '#000000',
		'opacity'          => '0.4',
	),
	$con_velo['desktop']['.emme-b-k3f9a2.emme-b-k3f9a2::before'] ?? null
);
prova(
	'lo sfondo resta sul blocco',
	array( 'background-color' => 'var(--wp--preset--color--base)' ),
	$con_velo['desktop']['.emme-b-k3f9a2.emme-b-k3f9a2'] ?? null
);

// ---------------------------------------------------------------- animazione

/*
 * LA FORZA DEL SELETTORE DEL BLOCCO.
 *
 * Dentro un contenitore «vincolato» WordPress azzera il margine di sopra del
 * primo figlio e quello di sotto dell'ultimo, con una regola di forza 0,2,0:
 *
 *   :root :where(.is-layout-constrained) > :last-child { margin-block-end: 0 }
 *
 * Una regola nostra con una classe sola ha forza 0,1,0 e perde, quindi lo
 * Spazio esterno impostato dal pannello non farebbe niente sul primo e
 * sull'ultimo blocco di un contenitore - e senza dirlo a nessuno. Successo il
 * 10/11/2026 all'ultima fascia della pagina M.L.E.E.: Manuel ha impostato 50
 * px a mano e non e' cambiato niente.
 *
 * Ripetendo la classe la forza diventa 0,2,0: pareggia, e a parita' vince chi
 * viene dopo nella pagina - il nostro foglio e' stampato dopo quelli di
 * WordPress.
 */
echo "\nLa forza del selettore\n";
$forza = Builder::rules_for(
	'fz0001',
	array( 'spacing' => array( 'margin' => array( 'desktop' => array( 'bottom' => '50px' ) ) ) )
);
prova(
	'il selettore del blocco porta la classe due volte',
	array( '.emme-b-fz0001.emme-b-fz0001' => array( 'margin-bottom' => '50px' ) ),
	$forza['desktop'] ?? null
);

Builder::reset();
Builder::add(
	'fz0002',
	array(
		'layout'  => array( 'display' => array( 'desktop' => 'flex' ) ),
		'spacing' => array( 'margin' => array( 'desktop' => array( 'bottom' => '50px' ) ) ),
	)
);
prova(
	'ma il reset sui figli resta a forza zero, con una classe sola',
	true,
	str_contains( Builder::stylesheet(), ':where(.emme-b-fz0002) > *{margin-block:0;}' )
);
Builder::reset();

echo "\nAnimazione\n";

/*
 * LA DISTANZA, aggiunta il 10/11/2026.
 *
 * Serve perche' 2rem stanno bene a un titolo e sono niente per una scheda
 * alta ottocento pixel. Su un sito vero le schede dei Percorsi
 * arrivano da 112,3 / 115,3 / 124,2 px, cioe' il **15% della loro altezza**:
 * era una percentuale, non un numero, e una percentuale la sa fare solo una
 * variabile dentro i fotogrammi.
 */
prova(
	'da quanto lontano arriva diventa una variabile',
	array(
		'--emme-anim-durata'   => '800ms',
		'--emme-anim-distanza' => '15%',
		'--emme-anim-ritardo'  => '0ms',
	),
	Builder::declarations(
		array( 'animation' => array( 'type' => 'fade-up', 'duration' => 800, 'distance' => '15%' ) ),
		'desktop'
	)
);
prova(
	'senza distanza non si scrive niente, e vale il valore del foglio',
	array( '--emme-anim-durata' => '800ms', '--emme-anim-ritardo' => '0ms' ),
	Builder::declarations( array( 'animation' => array( 'type' => 'fade-up', 'duration' => 800 ) ), 'desktop' )
);

// L'alone dietro al testo: serve quando il testo sta sopra una fotografia.
prova(
	'l alone dietro al testo diventa text-shadow',
	array( 'text-shadow' => '2px 2px 12px #ffffff' ),
	Builder::declarations( array( 'typography' => array( 'textShadow' => '2px 2px 12px #ffffff' ) ), 'desktop' )
);

prova(
	'durata e ritardo diventano variabili sul blocco',
	array(
		'--emme-anim-durata'  => '800ms',
		'--emme-anim-ritardo' => '200ms',
	),
	Builder::declarations(
		array(
			'animation' => array(
				'type'     => 'fade-up',
				'duration' => 800,
				'delay'    => 200,
			),
		),
		'desktop'
	)
);
prova(
	'il tipo non e una regola CSS: lo scrive render.php come attributo',
	false,
	str_contains(
		implode( ' ', array_keys( Builder::declarations( array( 'animation' => array( 'type' => 'fade-up' ) ), 'desktop' ) ) ),
		'anim-tipo'
	)
);
prova(
	'e non si ripete sugli altri schermi',
	array(),
	Builder::declarations( array( 'animation' => array( 'duration' => 800 ) ), 'mobile' )
);

// ---------------------------------------------------------------- angoli

echo "\nAngoli arrotondati\n";
prova(
	'un valore solo vale per tutti e quattro',
	array( 'border-radius' => '12px' ),
	Builder::declarations( array( 'border' => array( 'radius' => '12px' ) ), 'desktop' )
);
prova(
	'quattro angoli diversi, come sul sito Girasole',
	array(
		'border-top-left-radius'     => '50px',
		'border-bottom-right-radius' => '50px',
	),
	Builder::declarations(
		array( 'border' => array( 'radius' => array( 'topLeft' => '50px', 'bottomRight' => '50px' ) ) ),
		'desktop'
	)
);

// ---------------------------------------------------------------- passaggio del mouse

echo "\nPassaggio del mouse\n";
$con_hover = array(
	'hover' => array(
		'background' => 'var:preset|color|primary',
		'shadow'     => 'var:preset|shadow|marcata',
		'lift'       => '4px',
		'scale'      => 1.03,
		'duration'   => 200,
	),
);
$regole_hover = Builder::rules_for( 'hov001', $con_hover );

prova(
	'le regole del mouse stanno su un selettore loro',
	array(
		'background-color' => 'var(--wp--preset--color--primary)',
		'box-shadow'       => 'var(--wp--preset--shadow--marcata)',
		'transform'        => 'translateY(-4px) scale(1.03)',
	),
	$regole_hover['desktop']['.emme-b-hov001.emme-b-hov001:hover'] ?? null
);
prova(
	'la transizione elenca solo cio che cambia davvero',
	'background-color,box-shadow,transform',
	$regole_hover['desktop']['.emme-b-hov001.emme-b-hov001']['transition-property'] ?? null
);

/*
 * CHI STA SOTTO IL MOUSE NON E' SEMPRE CHI CAMBIA.
 *
 * I tre selettori e le loro forze stanno spiegati in
 * Builder::hover_selector(). Qui si controlla che escano esattamente quelli,
 * carattere per carattere: una parentesi di troppo nel `:where()` non da'
 * nessun errore, e il browser butta via la regola in silenzio.
 */
$sul_gruppo = Builder::rules_for(
	'grp001',
	array( 'hover' => array( 'scale' => 1.05, 'trigger' => 'gruppo' ) )
);

prova(
	'l effetto che scatta sul gruppo guarda un antenato marcato',
	array( 'transform' => 'scale(1.05)' ),
	$sul_gruppo['desktop'][':where([data-emme-hov]:hover) .emme-b-grp001.emme-b-grp001'] ?? null
);
prova(
	'e non scrive anche il selettore del blocco da solo',
	false,
	isset( $sul_gruppo['desktop']['.emme-b-grp001.emme-b-grp001:hover'] )
);

$tranne_qui = Builder::rules_for(
	'grp002',
	array( 'hover' => array( 'opacity' => 0.7, 'trigger' => 'altri' ) )
);

prova(
	'spegnere i fratelli si ferma su chi sta sotto il mouse',
	array( 'opacity' => '0.7' ),
	$tranne_qui['desktop'][':where([data-emme-hov]:hover) .emme-b-grp002.emme-b-grp002:not(:hover)'] ?? null
);

/*
 * L'ORDINE IN CUI SONO SCRITTE, che non e' un dettaglio.
 *
 * Il selettore del gruppo ha la stessa forza di quello normale - 0,2,0 - e
 * vince solo perche' viene dopo. Se un giorno qualcuno spostasse la riga del
 * mouse piu' su dentro rules_for(), l'effetto si spegnerebbe senza che
 * nessuna prova diventi rossa. Questa diventa rossa.
 */
$ordine = array_keys( $sul_gruppo['desktop'] );

prova(
	'e la regola del gruppo e scritta dopo quella normale',
	true,
	array_search( ':where([data-emme-hov]:hover) .emme-b-grp001.emme-b-grp001', $ordine, true )
		> array_search( '.emme-b-grp001.emme-b-grp001', $ordine, true )
);

/*
 * Dichiararsi gruppo non cambia niente di come si vede il blocco: serve ai
 * figli, e il marcatore lo mette un filtro (vedi inc/Hover.php). Qui si
 * controlla che non si porti dietro una transizione per niente.
 */
$solo_gruppo = Builder::rules_for( 'grp003', array( 'hover' => array( 'group' => true ) ) );

prova(
	'dichiararsi gruppo non scrive nessuna regola',
	array(),
	$solo_gruppo
);

/*
 * LE DUE META' DEVONO DIRE LA STESSA PAROLA.
 *
 * Il generatore scrive il selettore che CERCA il marcatore; `Emme\Hover`
 * scrive il marcatore. Sono due file diversi, e se un giorno uno dei due
 * cambia la parola non succede niente di visibile: le regole restano nel
 * foglio, non si applicano a niente, e l'effetto sparisce in silenzio. E'
 * esattamente il genere di difetto che si scopre tre settimane dopo.
 *
 * Il file si puo' caricare senza WordPress: le funzioni del nucleo le usa
 * solo dentro ai metodi, e qui non si chiamano.
 */
require_once dirname( __DIR__ ) . '/inc/Hover.php';

prova(
	'il selettore cerca lo stesso marcatore che la classe scrive',
	true,
	isset( $sul_gruppo['desktop'][ ':where([' . \Emme\Hover::MARCATORE . ']:hover) .emme-b-grp001.emme-b-grp001' ] )
);

prova( 'un blocco senza gruppo non e un gruppo', false, \Emme\Hover::e_gruppo( array() ) );
prova( 'ne lo e chi ha solo un effetto suo', false, \Emme\Hover::e_gruppo( $con_hover ) );
prova( 'chi lo accende lo e', true, \Emme\Hover::e_gruppo( array( 'hover' => array( 'group' => true ) ) ) );
prova(
	'la durata del passaggio e una variabile sul blocco',
	'200ms',
	$regole_hover['desktop']['.emme-b-hov001.emme-b-hov001']['--emme-hover-durata'] ?? null
);
prova(
	'senza impostazioni di mouse non nasce nessuna transizione',
	false,
	isset( Builder::rules_for( 'x1', array( 'border' => array( 'radius' => '4px' ) ) )['desktop']['.emme-b-x1.emme-b-x1']['transition-property'] )
);

echo "\nAnimazione e mouse sullo stesso blocco\n";
$misto = Builder::rules_for(
	'mix001',
	array(
		'animation' => array( 'type' => 'fade-up', 'duration' => 800 ),
		'hover'     => array( 'background' => '#123456', 'lift' => '4px' ),
	)
);
prova(
	'la transizione del mouse non si impiccia della comparsa',
	'background-color,transform',
	$misto['desktop']['.emme-b-mix001.emme-b-mix001']['transition-property'] ?? null
);
prova(
	'e la comparsa resta con i suoi tempi',
	'800ms',
	$misto['desktop']['.emme-b-mix001.emme-b-mix001']['--emme-anim-durata'] ?? null
);
prova(
	'il mouse ha il suo selettore, separato',
	true,
	isset( $misto['desktop']['.emme-b-mix001.emme-b-mix001:hover']['transform'] )
);

// ---------------------------------------------------------------- eredita delle variabili

echo "\nVariabili che non devono ereditarsi\n";
prova(
	'un blocco animato senza durata propria scrive comunque la predefinita',
	array(
		'--emme-anim-durata'  => '800ms',
		'--emme-anim-ritardo' => '0ms',
	),
	Builder::declarations( array( 'animation' => array( 'type' => 'zoom-in' ) ), 'desktop' )
);

// ---------------------------------------------------------------- foglio completo

echo "\nIl foglio di stile finito\n";
Builder::reset();
Builder::add(
	'k3f9a2',
	array(
		'layout'  => array( 'display' => array( 'desktop' => 'grid' ) ),
		'spacing' => array(
			'padding' => array(
				'desktop' => array( 'top' => '4rem' ),
				'mobile'  => array( 'top' => '2rem' ),
			),
		),
	)
);
prova(
	'desktop prima, poi i punti di rottura dal piu largo',
	'.emme-b-k3f9a2.emme-b-k3f9a2{display:grid;grid-template-columns:repeat(12, 1fr);padding-top:4rem;}'
		// In un contenitore a griglia lo spazio fra i figli lo decide `gap`:
		// i margini che il browser mette agli heading si sommerebbero.
		. ':where(.emme-b-k3f9a2) > *{margin-block:0;}'
		. '@media (max-width:767px){.emme-b-k3f9a2.emme-b-k3f9a2{padding-top:2rem;}}',
	Builder::stylesheet()
);

Builder::add( 'k3f9a2', array( 'size' => array( 'width' => array( 'desktop' => '50%' ) ) ) );
prova(
	'lo stesso blocco non si scrive due volte',
	false,
	str_contains( Builder::stylesheet(), 'width:50%' )
);

Builder::reset();
Builder::add( 'bg0009', array( 'background' => array( 'image' => array( 'url' => '/r.svg', 'size' => '768px auto', 'position' => '7% 53%' ) ) ) );
prova(
	'la misura di uno sfondo puo essere una misura, non solo cover o contain',
	true,
	str_contains( Builder::stylesheet(), 'background-size:768px auto;' )
);

Builder::reset();
Builder::add( 'as0001', array( 'layout' => array( 'alignSelf' => array( 'desktop' => 'end' ) ) ) );
prova(
	'un blocco puo allinearsi da solo dentro il suo contenitore',
	'.emme-b-as0001.emme-b-as0001{align-self:flex-end;}',
	Builder::stylesheet()
);

Builder::reset();
Builder::add( 'as0002', array( 'layout' => array( 'alignSelf' => array( 'desktop' => 'inventato' ) ) ) );
prova( 'e un valore che non esiste non si scrive', '', Builder::stylesheet() );

Builder::reset();
Builder::add( 'fx0001', array( 'layout' => array( 'display' => array( 'desktop' => 'flex' ) ) ) );
prova(
	'un contenitore flex azzera i margini verticali dei figli',
	true,
	str_contains( Builder::stylesheet(), ':where(.emme-b-fx0001) > *{margin-block:0;}' )
);

Builder::reset();
Builder::add( 'bl0001', array( 'layout' => array( 'display' => array( 'desktop' => 'block' ) ) ) );
prova(
	'un contenitore a blocco no, se no i paragrafi si attaccano',
	false,
	str_contains( Builder::stylesheet(), 'margin-block' )
);

Builder::reset();

Builder::reset();
prova( 'dopo lo svuotamento non resta niente', '', Builder::stylesheet() );
prova( 'e il generatore si dichiara vuoto', true, Builder::is_empty() );

Builder::add( 'abc123', array() );
prova( 'un blocco senza impostazioni non scrive niente', true, Builder::is_empty() );

// ---------------------------------------------------------------- punti di rottura

echo "\nPunti di rottura\n";
prova( 'tablet', 1024, Builder::breakpoints()['tablet'] );
prova( 'telefono', 767, Builder::breakpoints()['mobile'] );

Builder::set_breakpoints( array( 'tablet' => 900 ) );
prova( 'si possono cambiare', 900, Builder::breakpoints()['tablet'] );
Builder::set_breakpoints( array( 'tablet' => -5 ) );
prova( 'ma non con valori assurdi', 900, Builder::breakpoints()['tablet'] );
Builder::set_breakpoints( array( 'tablet' => 1024 ) );

// ------------------------------------------------- schema e tabella d'accordo

echo "\nLo schema e la tabella dicono la stessa cosa\n";

// Le due parti vanno toccate insieme: una proprieta' dichiarata solo nello
// schema non produce nessun CSS, una scritta solo nella tabella non e'
// documentata e nessuno sa che esiste. Nessuno dei due errori da' un messaggio.
$schema = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/shared/emme-style.schema.json' ), true );

// Le proprieta' che il generatore costruisce a mano, perche' una sola riga
// di tabella non basterebbe: ognuna diventa piu' di una regola CSS, o non ne
// diventa nessuna.
/*
 * La lista sta in tests/aiuti.php, non qui: serviva a due prove e per un po'
 * ne sono esistite due copie. Il 16/11/2026 questa era rimasta indietro di
 * tutto il gruppo `hover`, e il primo pattern che ha usato `hover.scale` e'
 * stato segnalato come sbagliato senza esserlo.
 */
$a_mano = percorsi_a_mano();

$nello_schema = array();

$nella_mappa = array_keys( Builder::map() );

/**
 * Segue un riferimento dello schema, se c'e'.
 *
 * Il nome del gruppo e il nome della sua definizione non coincidono sempre:
 * "filters" punta a "filtri". Quindi si segue il riferimento invece di dare
 * per scontato che si chiamino allo stesso modo.
 *
 * @param array<string, mixed> $schema Lo schema intero.
 * @param array<string, mixed> $nodo   Il pezzo da risolvere.
 * @return array<string, mixed>
 */
function risolvi_schema( array $schema, array $nodo ): array {
	if ( ! isset( $nodo['$ref'] ) ) {
		return $nodo;
	}

	$nome = str_replace( '#/$defs/', '', (string) $nodo['$ref'] );

	return $schema['$defs'][ $nome ] ?? array();
}

/**
 * Elenca le proprieta' dello schema che devono avere una riga di tabella.
 *
 * Si scende nei gruppi annidati — "background.animato.colore1" sta due
 * livelli sotto — ma ci si ferma appena il generatore dichiara di occuparsi
 * del ramo: o perche' c'e' una riga di tabella (e allora dentro ci sono i
 * valori per schermo o i quattro lati, che la tabella gestisce da sola), o
 * perche' il ramo e' fra quelli costruiti a mano.
 *
 * @param array<string, mixed> $schema   Lo schema intero.
 * @param array<string, mixed> $nodo     Il pezzo da percorrere.
 * @param string               $prefisso Il percorso fin qui.
 * @param string[]             $gestiti  Percorsi oltre i quali non si scende.
 * @return string[]
 */
function percorsi_schema( array $schema, array $nodo, string $prefisso, array $gestiti ): array {
	$fuori = array();

	foreach ( $nodo['properties'] ?? array() as $proprieta => $figlio ) {
		$percorso = '' === $prefisso ? (string) $proprieta : $prefisso . '.' . $proprieta;
		$figlio   = is_array( $figlio ) ? risolvi_schema( $schema, $figlio ) : array();

		if ( empty( $figlio['properties'] ) || in_array( $percorso, $gestiti, true ) ) {
			$fuori[] = $percorso;
			continue;
		}

		$fuori = array_merge( $fuori, percorsi_schema( $schema, $figlio, $percorso, $gestiti ) );
	}

	return $fuori;
}

// Il primo livello sono i gruppi (layout, background...): quelli non si
// confrontano, si confrontano le proprieta' che contengono.
$gestiti = array_merge( $nella_mappa, $a_mano );

foreach ( $schema['properties'] ?? array() as $gruppo => $punta ) {
	$nello_schema = array_merge(
		$nello_schema,
		percorsi_schema( $schema, risolvi_schema( $schema, (array) $punta ), (string) $gruppo, $gestiti )
	);
}

prova( 'lo schema si legge', true, count( $nello_schema ) > 30 );
prova( 'ogni riga della tabella e dichiarata nello schema', array(), array_values( array_diff( $nella_mappa, $nello_schema ) ) );
prova( 'ogni proprieta dello schema o e in tabella o e fra quelle a mano', array(), array_values( array_diff( $nello_schema, $nella_mappa, $a_mano ) ) );

/*
 * UNA FASCIA SOLA FA IL LAVORO DI DUE CONTENITORI.
 *
 * Fino al 21/11/2026 ogni fascia voleva due contenitori annidati: quello di
 * fuori per il colore da bordo a bordo, quello di dentro con `max-width` e
 * `margin: auto` per fermare il testo. Misurate sui due cloni, 13 coppie su
 * 24 erano esattamente questo, e in 5 casi i contenitori erano addirittura
 * tre, perche' dentro al secondo c'era una griglia.
 *
 * La regola si scrive sui FIGLI, non sul contenitore: cosi' il contenitore
 * resta largo e quello che ha dentro si ferma. E' lo stesso meccanismo del
 * «vincolato» di WordPress.
 */
echo "\nUna fascia sola ferma il contenuto\n";

$fascia = Builder::rules_for(
	'prova01',
	array( 'layout' => array( 'larghezzaContenuto' => array( 'desktop' => '1240px' ) ) )
);

$suiFigli = $fascia['desktop'][':where(.emme-b-prova01) > *'] ?? array();

prova( 'ferma i figli alla misura chiesta', '1240px', $suiFigli['max-width'] ?? '-' );
prova( 'e li mette in mezzo', 'auto', $suiFigli['margin-inline'] ?? '-' );

// Il punto di tutto: il contenitore NON si stringe, se no il colore
// smetterebbe di arrivare ai bordi dello schermo e si sarebbe solo spostato
// il problema di un livello.
$sul_contenitore = $fascia['desktop']['.emme-b-prova01.emme-b-prova01'] ?? array();

prova( 'il contenitore resta largo', false, isset( $sul_contenitore['max-width'] ) );

// Forza zero, se no un pezzo non potrebbe piu' uscire dalla colonna: i figli
// si scrivono PRIMA del genitore e a parita' vincerebbe il genitore.
prova(
	'la regola sui figli sta a forza zero',
	true,
	isset( $fascia['desktop'][':where(.emme-b-prova01) > *'] )
);

// In una griglia il figlio e' la griglia stessa: si ferma e si centra intera.
// Qui il reset dei margini scrive sullo STESSO selettore, e nessuna delle due
// deve cancellare l'altra.
$griglia = Builder::rules_for(
	'prova01',
	array(
		'layout' => array(
			'display'            => array( 'desktop' => 'grid' ),
			'larghezzaContenuto' => array( 'desktop' => '1140px' ),
		),
	)
);

$insieme = $griglia['desktop'][':where(.emme-b-prova01) > *'] ?? array();

prova( 'con la griglia restano tutte e tre le dichiarazioni', 3, count( $insieme ) );
prova( 'il reset dei margini non e sparito', '0', $insieme['margin-block'] ?? '-' );
prova( 'e nemmeno la larghezza', '1140px', $insieme['max-width'] ?? '-' );

// Fermare il contenuto e rimescolare i pezzi sono due cose diverse e devono
// convivere: la prima scrive `> *`, la seconda `> *:nth-child(2)`.
$insieme_ordine = Builder::rules_for(
	'prova01',
	array(
		'layout' => array(
			'larghezzaContenuto' => array( 'desktop' => '900px' ),
			'ordineContenuto'    => array( 'desktop' => array( 2, 1 ) ),
		),
	)
);

prova(
	'la larghezza convive con l ordine',
	true,
	isset( $insieme_ordine['desktop'][':where(.emme-b-prova01) > *']['max-width'] )
		&& isset( $insieme_ordine['desktop'][':where(.emme-b-prova01) > *:nth-child(2)']['order'] )
);

// Una misura che non e' una misura si butta, come ovunque: il browser
// butterebbe la riga senza dire niente.
$sporca = Builder::rules_for(
	'prova01',
	array( 'layout' => array( 'larghezzaContenuto' => array( 'desktop' => 'url(javascript:alert(1))' ) ) )
);

prova( 'una misura sporca non scrive niente', array(), $sporca );

// Un preset del tema diventa la sua variabile, come ogni altro valore.
$preset = Builder::rules_for(
	'prova01',
	array( 'layout' => array( 'larghezzaContenuto' => array( 'desktop' => 'var:preset|spacing|80' ) ) )
);

prova(
	'un preset diventa la sua variabile',
	'var(--wp--preset--spacing--80)',
	$preset['desktop'][':where(.emme-b-prova01) > *']['max-width'] ?? '-'
);

/*
 * LE DUE COLONNE DEL TEMA, SCELTE PER NOME.
 *
 * Manuel, 21/11/2026, bocciando il primo nome che avevo dato al comando:
 * «"il contenuto si ferma a"... tutte queste frasi criptiche! Perche' non
 * scrivi "Larghezza del contenitore" e "Larghezza del contenuto"?». Da li'
 * l'elenco di scelte invece del campo libero, e le due colonne del tema in
 * cima.
 *
 * Non sono un numero copiato: sono le due variabili che WordPress scrive
 * sulla radice della pagina quando il theme.json dichiara contentSize e
 * wideSize - get_root_layout_rules() in wp-includes/class-wp-theme-json.php.
 * Scegliendole, una fascia segue il tema invece di portarsi dietro un numero
 * che invecchia.
 */
echo "\nLe due colonne del tema, e dove sta il contenuto\n";

foreach (
	array(
		'var:style|global|content-size' => 'var(--wp--style--global--content-size)',
		'var:style|global|wide-size'    => 'var(--wp--style--global--wide-size)',
	) as $scritto => $atteso
) {
	$dal_tema = Builder::rules_for(
		'prova01',
		array( 'layout' => array( 'larghezzaContenuto' => array( 'desktop' => $scritto ) ) )
	);

	prova(
		"$scritto diventa la variabile del tema",
		$atteso,
		$dal_tema['desktop'][':where(.emme-b-prova01) > *']['max-width'] ?? '-'
	);
}

// I dodicesimi si scrivono con calc, non con una percentuale arrotondata:
// 8 su 12 fa 66,6667 e un numero arrotondato non si riconosce piu' quando si
// riapre il pannello. Gli spazi attorno agli operatori non sono estetica: `*`
// attaccato a `/` formerebbe la chiusura di un commento, che il filtro butta.
$dodicesimi = Builder::rules_for(
	'prova01',
	array( 'layout' => array( 'larghezzaContenuto' => array( 'desktop' => 'calc(100% * 8 / 12)' ) ) )
);

prova(
	'i dodicesimi passano il filtro dei valori',
	'calc(100% * 8 / 12)',
	$dodicesimi['desktop'][':where(.emme-b-prova01) > *']['max-width'] ?? '-'
);

// Dove sta il contenuto: due margini automatici lo mettono in mezzo, uno solo
// lo spinge dalla parte opposta.
$dove = array(
	'start'  => '0 auto',
	'center' => 'auto',
	'end'    => 'auto 0',
);

foreach ( $dove as $scelta => $atteso ) {
	$spostato = Builder::rules_for(
		'prova01',
		array(
			'layout' => array(
				'larghezzaContenuto' => array( 'desktop' => '800px' ),
				'posizioneContenuto' => array( 'desktop' => $scelta ),
			),
		)
	);

	prova(
		"il contenuto $scelta",
		$atteso,
		$spostato['desktop'][':where(.emme-b-prova01) > *']['margin-inline'] ?? '-'
	);
}

// Senza indicazione sta in mezzo: e' quello che faceva il contenitore dentro
// al contenitore, con `margin: auto`.
prova(
	'senza indicazione il contenuto sta in mezzo',
	'auto',
	$fascia['desktop'][':where(.emme-b-prova01) > *']['margin-inline'] ?? '-'
);

/*
 * LA POSIZIONE SI SCRIVE ANCHE DA SOLA.
 *
 * La larghezza scelta per il monitor arriva anche al telefono, perche' le
 * regole senza @media valgono dappertutto. Sul telefono si deve poter
 * cambiare SOLO dove sta il contenuto, senza riscrivere quanto e' largo: se
 * no bisognerebbe ripetere la misura su ogni schermo, e ripeterla vuol dire
 * dimenticarsi di cambiarla in uno.
 */
$solo_posizione = Builder::rules_for(
	'prova01',
	array(
		'layout' => array(
			'larghezzaContenuto' => array( 'desktop' => '800px' ),
			'posizioneContenuto' => array( 'desktop' => 'start', 'mobile' => 'center' ),
		),
	)
);

$sul_telefono = $solo_posizione['mobile'][':where(.emme-b-prova01) > *'] ?? array();

prova( 'sul telefono si scrive solo dove sta', array( 'margin-inline' => 'auto' ), $sul_telefono );
prova( 'e non si ripete la larghezza', false, isset( $sul_telefono['max-width'] ) );

/*
 * CHI DISFA UN ORDINE DEVE PESARE QUANTO CHI L'HA MESSO.
 *
 * L'ordine del contenuto scrive `:where(.x) > *:nth-child(2){order:1}`, che
 * per via di `:nth-child` pesa 0,1,0. Il «come li ho messi» che lo disfa sul
 * telefono scriveva `:where(.x) > *{order:0}`, che pesa 0,0,0: perdeva, e un
 * `@media` non aggiunge forza. Risultato, misurato il 20/11/2026 sul clone:
 * le due fasce invertite restavano invertite anche in colonna singola, e il
 * CSS sembrava giusto a leggerlo.
 *
 * `:nth-child(n)` prende tutti i figli e pesa uguale. A parita' vince chi
 * viene dopo, e il blocco del telefono e' scritto dopo.
 */
echo "\nChi disfa un ordine pesa quanto chi l ha messo\n";

$naturale = Builder::rules_for(
	'prova01',
	array( 'layout' => array( 'ordineContenuto' => array( 'mobile' => 'naturale' ) ) )
);

$selettori_naturale = array_keys( $naturale['mobile'] ?? array() );

prova( 'il come-li-ho-messo scrive un selettore solo', 1, count( $selettori_naturale ) );

prova(
	'e porta :nth-child, se no pesa meno di quello che deve disfare',
	true,
	isset( $selettori_naturale[0] ) && str_contains( $selettori_naturale[0], ':nth-child(' )
);

// Un elenco scrive un selettore per pezzo, e sono tutti della stessa forza.
$elenco = Builder::rules_for(
	'prova01',
	array( 'layout' => array( 'ordineContenuto' => array( 'desktop' => array( 2, 1 ) ) ) )
);

$selettori_elenco = array_keys( $elenco['desktop'] ?? array() );

prova( 'un elenco di due scrive due selettori', 2, count( $selettori_elenco ) );

$stessa_forma = array_filter(
	$selettori_elenco,
	static fn( $uno ) => ! str_contains( $uno, ':nth-child(' )
);

prova( 'e ognuno dice di quale pezzo parla', array(), array_values( $stessa_forma ) );
prova( 'nessuna proprieta a mano e sparita dallo schema', array(), array_values( array_diff( $a_mano, $nello_schema ) ) );


echo "
Un blocco senza identificativo non perde lo stile
";

// Succede a chi inserisce e salva nello stesso istante, cioe' al generatore di
// siti della Fase 4. Senza questa rete, il blocco resterebbe senza nessuna
// regola e nessun errore.
$con_stile = array( 'background' => array( 'color' => '#ffffff' ) );

prova( 'un identificativo valido resta quello', 'abc123', Builder::ensure_id( 'abc123', $con_stile ) );
prova( 'uno sporco viene ripulito', 'abc123', Builder::ensure_id( 'ABC-123!', $con_stile ) );
prova( 'mancando, se ne ricava uno', true, '' !== Builder::ensure_id( '', $con_stile ) );
prova( 'ed e sempre lo stesso per le stesse impostazioni', Builder::ensure_id( '', $con_stile ), Builder::ensure_id( '', $con_stile ) );
prova( 'impostazioni diverse danno identificativi diversi', false, Builder::ensure_id( '', $con_stile ) === Builder::ensure_id( '', array( 'background' => array( 'color' => '#000000' ) ) ) );
prova( 'senza impostazioni non se ne inventa', '', Builder::ensure_id( '', array() ) );
prova( 'quello ricavato e fatto di soli caratteri ammessi', 1, preg_match( '/^[a-z0-9]+$/', Builder::ensure_id( '', $con_stile ) ) );


// ------------------------------------------- valori fuori elenco rifiutati

echo "\nI valori fuori elenco non arrivano in pagina\n";

// Lo schema dichiara chiuse sedici proprieta', ma lo schema non viene letto
// mentre si costruisce la pagina: l'elenco che conta e' quello nella tabella.
// Senza, chi puo' salvare una pagina potrebbe scriverci dentro un valore
// fuori elenco.
//
// L'esempio era `fixed`, che il 19/11/2026 e' diventato un valore ammesso -
// serviva per la testata di un sito vero, che sul suo sito e' fissa e
// non appiccicata. Adesso l'esempio e' `static`, che e' CSS valido e che noi
// NON vogliamo: e' il valore di fabbrica, e scriverlo vorrebbe dire
// aggiungere una riga che non cambia niente.
prova(
	'una posizione fuori elenco viene buttata',
	array(),
	Builder::declarations( array( 'position' => array( 'type' => 'static' ) ), 'desktop' )
);
prova(
	'una posizione prevista passa',
	array( 'position' => 'sticky' ),
	Builder::declarations( array( 'position' => array( 'type' => 'sticky' ) ), 'desktop' )
);

/*
 * LA POSIZIONE SOVRAPPOSTA, aggiunta il 10/11/2026.
 *
 * Serve a far sconfinare una figura su una fotografia: sul sito della
 * Su un sito vero il pittogramma e' un figlio in posizione assoluta con
 * `left: -206px`. Prima non c'era, e l'avevo rifatto con un margine negativo
 * che lasciava il disegno in fila sotto la foto invece che a cavallo.
 */
prova(
	'sovrapposto: posizione, quattro distanze e piano',
	array(
		'position' => 'absolute',
		'top'      => '498px',
		'right'    => '0',
		'bottom'   => 'auto',
		'left'     => '-206px',
		'z-index'  => '10',
	),
	Builder::declarations(
		array(
			'position' => array(
				'type'   => 'absolute',
				'top'    => array( 'desktop' => '498px' ),
				'right'  => array( 'desktop' => '0' ),
				'bottom' => array( 'desktop' => 'auto' ),
				'left'   => array( 'desktop' => '-206px' ),
				'zIndex' => 10,
			),
		),
		'desktop'
	)
);
prova(
	'una distanza negativa non viene buttata: e il modo di uscire dal contenitore',
	array( 'left' => '-206px' ),
	Builder::declarations( array( 'position' => array( 'left' => array( 'desktop' => '-206px' ) ) ), 'desktop' )
);
prova(
	'le distanze cambiano da uno schermo all altro',
	array( 'left' => '0' ),
	Builder::declarations( array( 'position' => array( 'left' => array( 'desktop' => '-206px', 'mobile' => '0' ) ) ), 'mobile' )
);
prova(
	'uno z-index spropositato viene buttato',
	array(),
	Builder::declarations( array( 'position' => array( 'zIndex' => 2147483647 ) ), 'desktop' )
);
prova(
	'uno z-index nei limiti passa',
	array( 'z-index' => '30' ),
	Builder::declarations( array( 'position' => array( 'zIndex' => 30 ) ), 'desktop' )
);
prova(
	'una disposizione inventata viene buttata',
	array(),
	Builder::declarations( array( 'layout' => array( 'display' => array( 'desktop' => 'contents' ) ) ), 'desktop' )
);
prova(
	'un bordo inventato viene buttato',
	array(),
	Builder::declarations( array( 'border' => array( 'style' => 'groove' ) ), 'desktop' )
);
prova(
	'un allineamento inventato viene buttato',
	array(),
	Builder::declarations( array( 'typography' => array( 'textAlign' => array( 'desktop' => 'justify' ) ) ), 'desktop' )
);

echo "\nL'elenco nella tabella e quello nello schema coincidono\n";

// Le due parti si possono toccare separatamente: se divergono, lo schema
// documenta una cosa e la pagina ne fa un'altra. Questa prova lo impedisce.
$discordanti = array();

foreach ( $schema['properties'] ?? array() as $gruppo => $punta ) {
	$nome = str_replace( '#/$defs/', '', (string) ( $punta['$ref'] ?? '' ) );

	foreach ( $schema['$defs'][ $nome ]['properties'] ?? array() as $proprieta => $nodo ) {
		$chiave = $gruppo . '.' . $proprieta;
		$regola = Builder::map()[ $chiave ] ?? null;

		if ( null === $regola ) {
			continue;
		}

		// L'enum puo' stare sulla proprieta' o dentro la forma per schermo.
		$lista = $nodo['enum'] ?? ( $nodo['properties']['desktop']['enum'] ?? null );

		if ( null !== $lista && ( $regola['valori'] ?? null ) !== $lista ) {
			$discordanti[] = $chiave;
		}
	}
}

prova( 'nessun elenco e diverso fra schema e tabella', array(), $discordanti );


// ---------------------------------------------------------------- riepilogo

echo "\n========================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
