<?php
/**
 * Prove del carosello in profondita'.
 *
 * I limiti di questo blocco stanno in TRE posti: il render.php che li applica
 * sul sito, il comune.js che li da' ai cursori dell'editor, e il carosello.js
 * che li ricontrolla prima di usarli. Tre e' un numero pericoloso: se uno dei
 * tre si disallinea non succede niente di rumoroso, succede che nell'editor
 * si puo' spingere un cursore oltre un limite e in pagina quel valore viene
 * buttato via in silenzio, tornando al predefinito.
 *
 * Queste prove tengono insieme i tre elenchi, e controllano le poche cose che
 * su un carosello si sbagliano sempre: che senza JavaScript resti leggibile,
 * che non parta da solo, e che quello che non si vede non sia raggiungibile
 * con il tabulatore.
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
function prova_car( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

$radice = dirname( __DIR__ );

$render  = (string) file_get_contents( $radice . '/src/blocks/carosello/render.php' );
$comune  = (string) file_get_contents( $radice . '/src/blocks/carosello/comune.js' );
$foglio  = (string) file_get_contents( $radice . '/src/blocks/carosello/style.scss' );
$motore  = (string) file_get_contents( $radice . '/shared/carosello.js' );
$json    = json_decode( (string) file_get_contents( $radice . '/src/blocks/carosello/block.json' ), true );

echo "\nProve del carosello in profondita\n=================================\n";

echo "\nI limiti dicono la stessa cosa in tutti e tre i posti\n";

// render.php: "'passo' => array( 62, 0, 200 )," — predefinito, minimo, massimo.
preg_match_all( "/'([a-z]+)'\s*=> array\( (-?[\d.]+), (-?[\d.]+), (-?[\d.]+) \)/", $render, $php, PREG_SET_ORDER );

$dal_php = array();

foreach ( $php as $riga ) {
	$dal_php[ $riga[1] ] = array( (float) $riga[2], (float) $riga[3], (float) $riga[4] );
}

// comune.js: "passo: { predefinito: 62, minimo: 0, massimo: 200 },"
preg_match_all(
	'/([a-z]+): \{ predefinito: (-?[\d.]+), minimo: (-?[\d.]+), massimo: (-?[\d.]+) \}/',
	$comune,
	$js,
	PREG_SET_ORDER
);

$dal_js = array();

foreach ( $js as $riga ) {
	$dal_js[ $riga[1] ] = array( (float) $riga[2], (float) $riga[3], (float) $riga[4] );
}

prova_car( 'i limiti del sito si leggono', true, count( $dal_php ) >= 7 );
prova_car( 'i limiti dell editor si leggono', true, count( $dal_js ) >= 7 );
prova_car( 'sono gli stessi nomi', array_keys( $dal_php ), array_keys( $dal_js ) );

foreach ( $dal_php as $quale => $scala ) {
	prova_car( "il limite \"$quale\" e lo stesso nel sito e nell editor", $scala, $dal_js[ $quale ] ?? null );
}

// Il motore li ricontrolla: "numero( this.radice, 'passo', 62, 0, 200 )".
preg_match_all( "/numero\( this\.radice, '([a-z]+)', (-?[\d.]+), (-?[\d.]+), (-?[\d.]+) \)/", $motore, $mot, PREG_SET_ORDER );

$dal_motore = array();

foreach ( $mot as $riga ) {
	$dal_motore[ $riga[1] ] = array( (float) $riga[2], (float) $riga[3], (float) $riga[4] );
}

$diversi = array();

foreach ( $dal_motore as $quale => $scala ) {
	if ( isset( $dal_php[ $quale ] ) && $dal_php[ $quale ] !== $scala ) {
		$diversi[] = $quale;
	}
}

prova_car( 'il motore ricontrolla con gli stessi limiti', array(), $diversi );

echo "\nIl valore predefinito di block.json e quello vero\n";

// E' quello che l'editor mette su un carosello nuovo: se non coincidesse,
// ogni carosello nascerebbe con un valore diverso da quello che il sito
// userebbe in mancanza di indicazioni.
$sbagliati = array();

foreach ( $dal_php as $quale => $scala ) {
	$dichiarato = $json['attributes'][ $quale ]['default'] ?? null;

	if ( null === $dichiarato || (float) $dichiarato !== $scala[0] ) {
		$sbagliati[] = $quale;
	}
}

prova_car( 'ogni predefinito di block.json combacia', array(), $sbagliati );

echo "\nSenza JavaScript la pagina resta leggibile\n";

// E' il difetto piu' comune dei caroselli: senza lo script restano dei
// riquadri sovrapposti e illeggibili. Qui tutto il 3D vive dentro una classe
// che mette lo script, quindi fuori di li' le diapositive sono una pila.
$solo_regole = (string) preg_replace( array( '#/\*.*?\*/#s', '#//[^\n]*#' ), '', $foglio );

preg_match( '/\.emme-car-pronto \{(.*)/s', $solo_regole, $dentro );
$sotto_pronto = $dentro[1] ?? '';

prova_car( 'esiste il blocco .emme-car-pronto', true, '' !== $sotto_pronto );

foreach ( array( 'perspective', 'translateZ', 'rotateY', 'grid-area' ) as $pezzo ) {
	prova_car(
		"\"$pezzo\" sta solo dentro .emme-car-pronto",
		false,
		str_contains( str_replace( $sotto_pronto, '', $solo_regole ), $pezzo )
	);
}

prova_car(
	'ed e lo script a mettere quella classe',
	true,
	str_contains( $motore, "var PRONTO = 'emme-car-pronto'" ) && str_contains( $motore, 'classList.add( PRONTO )' )
);

echo "\nIl carosello non sborda dalla pagina\n";

// Al primo collaudo le diapositive di lato uscivano dalla finestra e tutto
// il sito si ritrovava una barra di scorrimento orizzontale.
prova_car( 'la pista taglia di lato', true, str_contains( $sotto_pronto, 'overflow-x: clip' ) );
prova_car( 'ma non in verticale', true, str_contains( $sotto_pronto, 'overflow-y: visible' ) );

echo "\nQuello che un carosello sbaglia sempre\n";

// Non parte da solo. Il valore predefinito e' spento, e con "riduci
// animazioni" non parte comunque.
prova_car( 'l avvio automatico e spento di sua natura', false, $json['attributes']['automatico']['default'] ?? true );
prova_car(
	'e non parte per chi ha chiesto meno movimento',
	true,
	(bool) preg_match( "/automatico\s*=\s*\n?\s*this\.radice\.getAttribute\( 'data-emme-car-automatico' \) === '1' && ! menoMovimento/", $motore )
);

// Si ferma dove un essere umano sta guardando.
foreach ( array( 'mouseenter', 'focusin', 'visibilitychange_o_hidden' ) as $quando ) {
	$cercato = 'visibilitychange_o_hidden' === $quando ? 'document.hidden' : $quando;

	prova_car( "si ferma su \"$cercato\"", true, str_contains( $motore, $cercato ) );
}

// Quello che non si vede non si raggiunge con il tabulatore.
prova_car( 'le diapositive fuori campo diventano inert', true, str_contains( $motore, "setAttribute( 'inert', '' )" ) );
prova_car( 'e tornano raggiungibili quando rientrano', true, str_contains( $motore, "removeAttribute( 'inert' )" ) );

// Si usa con la tastiera.
prova_car( 'le frecce della tastiera funzionano', true, str_contains( $motore, "'ArrowLeft'" ) && str_contains( $motore, "'ArrowRight'" ) );

// I comandi li costruisce lo script: senza JavaScript sarebbero pulsanti che
// non fanno niente, che e' peggio di nessun pulsante.
prova_car( 'render.php non scrive nessun pulsante', false, str_contains( $render, '<button' ) );
prova_car( 'li costruisce lo script', true, str_contains( $motore, "document.createElement( 'button' )" ) );

// Ma le scritte partono dal PHP, dove si possono tradurre.
foreach ( array( 'prima', 'dopo', 'vaialla', 'diapositiva', 'posizione' ) as $scritta ) {
	prova_car(
		"la scritta \"$scritta\" arriva dal PHP, quindi e traducibile",
		true,
		str_contains( $render, "data-emme-car-" . $scritta . "'" ) && str_contains( $motore, "'" . $scritta . "'" )
	);
}

echo "\nI comandi non devono coprire quello che si puo cliccare\n";

// Di una diapositiva laterale si vede una striscia soltanto: il resto sta
// dietro a quella centrale. Le frecce appoggiate ai lati stavano proprio
// sopra quella striscia. Misurato l'08/11/2026: 385 punti di larghezza, 80
// cliccabili, di cui 68 coperti dalla freccia. Manuel cliccava dove vedeva
// la diapositiva e non succedeva niente.
preg_match( '/\.emme-car-freccia \{(.*?)\n\}/s', $solo_regole, $fr );
$regola_freccia = $fr[1] ?? '';

prova_car( 'la regola della freccia si trova', true, '' !== $regola_freccia );
prova_car( 'la freccia non e appoggiata sopra le diapositive', false, str_contains( $regola_freccia, 'position: absolute' ) );
prova_car( 'i comandi stanno in una fila loro', true, str_contains( $solo_regole, '.emme-car-comandi' ) );
prova_car( 'ed e li che lo script li mette', true, str_contains( $motore, "className = 'emme-car-comandi'" ) );

// Il puntatore e' l'unico segnale che dice dove sta la striscia buona.
prova_car( 'sulle laterali il puntatore dice "si clicca"', true, str_contains( $sotto_pronto, 'cursor: pointer' ) );
prova_car( 'sulla centrale dice "si trascina"', true, str_contains( $sotto_pronto, '.emme-car-al-centro' ) );
prova_car( 'ed e lo script a dire chi e al centro', true, str_contains( $motore, "'emme-car-al-centro'" ) );

echo "\nLa cattura del puntatore non deve mangiarsi i clic\n";

// Il difetto che Manuel ha visto l'08/11/2026. setPointerCapture serve a non
// perdere il trascinamento quando il dito esce dal riquadro, ma finche' e'
// attiva il browser DIROTTA ANCHE IL CLICK sull'elemento che cattura.
// Chiedendola su pointerdown, il clic non arrivava piu' ne' alla diapositiva
// (che quindi non veniva al centro) ne' ai collegamenti dentro di essa: i
// pulsanti non funzionavano nemmeno sulla diapositiva centrale.
//
// La cattura va chiesta solo quando un trascinamento e' cominciato davvero.
$giu   = '';
$muovi = '';

$da_giu = strpos( $motore, "addEventListener( 'pointerdown'" );
$da_mov = strpos( $motore, "addEventListener( 'pointermove'" );
$da_su  = strpos( $motore, 'function mollato' );

if ( false !== $da_giu && false !== $da_mov && false !== $da_su ) {
	$giu   = substr( $motore, $da_giu, $da_mov - $da_giu );
	$muovi = substr( $motore, $da_mov, $da_su - $da_mov );
}

prova_car( 'i due gestori si trovano', true, '' !== $giu && '' !== $muovi );
prova_car( 'pointerdown NON cattura il puntatore', false, str_contains( $giu, 'setPointerCapture' ) );
prova_car( 'lo cattura pointermove, a trascinamento cominciato', true, str_contains( $muovi, 'setPointerCapture' ) );
prova_car( 'e solo dopo aver superato la soglia', true, (bool) preg_match( '/haTrascinato = true;.*setPointerCapture/s', $muovi ) );

// E se non si e' trascinato, al rilascio non si deve muovere niente:
// quel gesto era un clic, e deve poter arrivare dove e' diretto.
prova_car(
	'senza trascinamento il rilascio non sposta niente',
	true,
	(bool) preg_match( '/if \( ! c\.haTrascinato \) \{\s*return;/s', $motore )
);

echo "\nNessun gesto deve restare senza effetto\n";

// Il difetto segnalato da Manuel tre volte. La soglia era in FRAZIONI di
// diapositiva (0,04), e finito il trascinamento si andava alla diapositiva
// piu' vicina con un arrotondamento. Spostandosi di meno di mezza
// diapositiva si tornava quindi da dove si era partiti: misurato nel
// browser, fra i 21 e i 264 punti non succedeva NIENTE — ed e' proprio
// l'ampiezza con cui una mano vera clicca muovendosi un po'.
prova_car(
	'la soglia fra clic e trascinamento e in punti, non in frazioni di diapositiva',
	true,
	(bool) preg_match( '/var SOGLIA_PUNTI = (\d+);/', $motore )
);

prova_car(
	'e si confronta con uno scostamento in punti',
	true,
	(bool) preg_match( '/Math\.abs\( scostamento \) < SOGLIA_PUNTI/', $motore )
);

prova_car(
	'un trascinamento sposta sempre di almeno un posto',
	true,
	(bool) preg_match( '/Math\.max\( 1, Math\.round\( Math\.abs\( spostamento \) \) \)/', $motore )
);

prova_car(
	'e non si torna piu alla diapositiva piu vicina con un arrotondamento',
	false,
	str_contains( $motore, 'c.vaiA( Math.round( c.posizione )' )
);

echo "\nNessun nome di attributo con la maiuscola\n";

// Un attributo HTML con la maiuscola e' una trappola: il browser lo tratta
// come minuscolo, e prima o poi qualcuno lo cerca com'e' scritto nel PHP.
preg_match_all( "/data-emme-car-([a-zA-Z]+)/", $render . $motore, $nomi );
$con_maiuscola = array_values( array_unique( array_filter( $nomi[1], static fn( $n ) => $n !== strtolower( $n ) ) ) );

prova_car( 'tutti i nomi sono in minuscolo', array(), $con_maiuscola );

/*
 * LA LARGHEZZA NON DIPENDE DA UN ATTRIBUTO
 *
 * Il carosello e' un componente da fascia: dentro una colonna centrata, senza
 * una larghezza sua si restringe fino alla diapositiva piu' larga e il taglio
 * laterale arriva molto prima. Finche' quella larghezza arrivava da
 * `emmeStyle.size.width` bastava che il valore perdesse l'unita' - un `100`
 * invece di `100%` - perche' il browser lo buttasse via in silenzio. Successo
 * il 09/11/2026 sulla vetrina.
 *
 * Il peso del selettore conta: con `:where()` la regola vale zero, quindi
 * resta una base e non un vincolo, e una larghezza scelta nel pannello
 * Dimensioni la sovrascrive comunque, in qualunque ordine arrivino i fogli.
 */
echo "\nLa larghezza di base\n";

prova_car(
	'il carosello e largo quanto il suo posto',
	true,
	(bool) preg_match( '/:where\(\s*\.emme-car\s*\)\s*\{[^}]*width:\s*100%/', $foglio )
);

prova_car(
	'e lo fa con peso zero, cosi una larghezza scelta vince',
	false,
	(bool) preg_match( '/(?<![-\w:(])\.emme-car\s*\{[^}]*width:\s*100%/', $solo_regole )
);

/*
 * IL PASSO DEI CURSORI
 *
 * Larghezza e distanza si moltiplicano fra loro, e il punto in cui le
 * diapositive cominciano a essere tagliate e' stretto: a scatti di 5 i valori
 * giusti cadevano in mezzo e non si potevano scegliere. Lo ha scoperto Manuel
 * il 09/11/2026 provando a mettere 38 e trovandosi 40.
 */
$editore = (string) file_get_contents( $radice . '/src/blocks/carosello/edit.js' );

foreach ( array( 'larghezza', 'passo' ) as $quale ) {
	$trovato = preg_match(
		'/cursore\(\s*\n?\s*\'' . $quale . '\',[\s\S]{0,600}?\n\s*(\d+)\s*\n\s*\)/',
		$editore,
		$m
	);

	prova_car( "il cursore \"$quale\" si muove di uno alla volta", '1', $trovato ? $m[1] : 'non trovato' );
}

/*
 * LO SCAVALCO
 *
 * z-index non si interpola: il browser lo porta a destinazione al primo
 * fotogramma - misurato il 09/11/2026 campionando una diapositiva vera.
 * Quindi se il piano cambia insieme alla posizione, la scheda che arriva
 * sbuca davanti a quella che se ne va prima ancora di muoversi, e il
 * movimento si legge come uno scatto.
 *
 * Il cambio va spostato al punto in cui le due si incrociano, cioe' dove
 * l'avanzamento vale 0,5. Quel punto dipende dalla CURVA: con
 * cubic-bezier(0.4, 0, 0.2, 1) cade al 35% del tempo. Cambiare la curva nel
 * foglio e lasciare 0.35 nello script vuol dire scavalcare nel punto
 * sbagliato senza che niente lo dica, quindi qui si controllano tutte e due
 * insieme.
 */
echo "\nLo scavalco\n";

$motore = (string) file_get_contents( dirname( $radice ) . '/emme-blocks/shared/carosello.js' );

/*
 * Il piano si scrive in un posto solo, e non e' dentro posiziona(): li'
 * tornerebbe a cambiare insieme alla posizione, cioe' subito.
 */
$corpo_posiziona = (string) substr(
	$motore,
	(int) strpos( $motore, 'Carosello.prototype.posiziona' ),
	(int) strpos( $motore, 'Carosello.prototype.applicaPiani' ) - (int) strpos( $motore, 'Carosello.prototype.posiziona' )
);

prova_car(
	'il piano non si scrive dentro posiziona()',
	0,
	substr_count( $corpo_posiziona, "setProperty( '--emme-car-piano'" )
);

prova_car(
	'e si scrive in un posto solo in tutto il motore',
	1,
	substr_count( $motore, "setProperty( '--emme-car-piano'" )
);

prova_car( 'c e un momento dichiarato per lo scavalco', true, str_contains( $motore, 'QUANDO_SCAVALCA' ) );

preg_match( '/var QUANDO_SCAVALCA = ([\d.]+);/', $motore, $m );
prova_car( 'e vale 0.35, come la curva del foglio', '0.35', $m[1] ?? 'non trovato' );

prova_car(
	'la curva nel foglio e quella per cui 0.35 e il punto giusto',
	true,
	str_contains( $foglio, 'cubic-bezier(0.4, 0, 0.2, 1)' )
);

/*
 * Chi trascina muove la posizione con il dito, quindi l'ordine deve seguirlo
 * subito: aspettare meta' movimento li' vorrebbe dire trascinare una scheda
 * che resta dietro all'altra. Stessa cosa con «riduci animazioni», dove di
 * movimento non ce n'e', e al primo posizionamento, dove non c'e' un «prima».
 */
foreach ( array( 'inMano', 'menoMovimento', 'this.partito' ) as $caso ) {
	prova_car(
		"lo scavalco si salta quando serve: $caso",
		true,
		(bool) preg_match( '/if \(\s*inMano \|\| menoMovimento \|\| ! this\.partito\s*\)/', $motore )
	);
}

prova_car(
	'un attesa in corso viene annullata prima di farne un altra',
	true,
	(bool) preg_match( '/clearTimeout\(\s*this\.attesaPiani\s*\)/', $motore )
);

/*
 * E L'OPACITA' LO AMMORBIDISCE
 *
 * Spostare il momento non bastava: il problema non e' quando `z-index`
 * scatta ma che scatta. Siccome l'opacita' SI interpola, la scheda che
 * arriva non e' del tutto opaca mentre arriva, quindi all'incrocio lascia
 * trasparire quella dietro e il cambio si legge come una dissolvenza.
 *
 * `preserve-3d` toglierebbe l'interruttore del tutto, ed e' stato provato il
 * 09/11/2026: all'incrocio le due schede sono alla stessa profondita', i
 * loro piani si intersecano e il browser li taglia lungo la linea di
 * incontro - in mezzo compare una cucitura con dentro pezzi di testo
 * dell'altra. Scartato. Se un giorno qualcuno lo rimette, questa prova
 * fallisce e il commento nel foglio dice perche'.
 */
prova_car(
	'l opacita scende con la lontananza, non e un interruttore',
	true,
	(bool) preg_match( '/--emme-car-o[\s\S]{0,200}?1 - lontananza \* 0\.18/', $motore )
);

prova_car(
	'ha un pavimento, cosi una diapositiva lontana non sparisce del tutto',
	true,
	(bool) preg_match( '/Math\.max\(\s*0\.55,/', $motore )
);

prova_car(
	'la pista resta piatta: preserve-3d e stato provato e scartato',
	false,
	str_contains( $solo_regole, 'preserve-3d' )
);

prova_car(
	'e il foglio spiega perche, cosi nessuno lo rimette per sbaglio',
	true,
	str_contains( $foglio, 'preserve-3d' ) && str_contains( $foglio, 'cucitura' )
);

/*
 * -----------------------------------------------------------------------
 * «ADATTA ALLA LARGHEZZA» (12/11/2026)
 * -----------------------------------------------------------------------
 *
 * Manuel: «le schede laterali sono tagliate; se devo ogni volta fare mille
 * prove per fare in modo che questo non accada, diventa un casino». Aveva
 * ragione, e la prova era nel documento stesso: una **tabella** di
 * combinazioni di larghezza e distanza che non tagliano. Se serve una
 * tabella, il conto lo sta facendo la persona sbagliata.
 *
 * Il taglio nasce da tre cose che si moltiplicano - il riempimento della
 * scheda che si somma fuori dalla percentuale, la distanza che e' una
 * percentuale della scheda e non del blocco, la prospettiva che avvicina le
 * lontane - e per questo non si calcola con una formula: si misura il
 * riquadro vero e si stringe finche' sta dentro.
 *
 * Qui si controlla il **montaggio**, cioe' che le quattro parti si parlino.
 * Che la misura sia giusta lo dice il browser, non il PHP.
 */
echo "\nAdatta alla larghezza\n";

prova_car( 'l attributo esiste', true, isset( $json['attributes']['adatta'] ) );

// Spento di sua natura, e non per timidezza: un predefinito che cambia
// riscrive tutte le pagine gia' consegnate che non l'avevano toccato. Vedi
// «La regola di aggiornamento» nella sezione 14.
prova_car( 'ed e spento di sua natura', false, $json['attributes']['adatta']['default'] ?? true );

prova_car( 'la pagina lo dichiara', true, str_contains( $render, "data-emme-car-adatta" ) );
prova_car( 'lo script lo legge', true, str_contains( $motore, "'data-emme-car-adatta'" ) );

// MISURA, non calcola: se un giorno qualcuno la sostituisse con una formula,
// tornerebbero i tre fattori che si moltiplicano.
prova_car( 'misura il riquadro vero', true, str_contains( $motore, 'getBoundingClientRect' ) );

/*
 * SI CERCA PER BISEZIONE, e questa prova esiste per un motivo preciso.
 *
 * Il primo tentativo stringeva il passo in proporzione a quanto sbordava e
 * rimisurava, sei giri. Con i numeri del pattern delle testimonianze -
 * larghezza 70, passo 74 - dopo sei giri restavano **5,1 px** di sbordo e il
 * ciclo si arrendeva **in silenzio**, che e' la parte peggiore: sembrava
 * fatto. Manuel lo ha segnalato due volte, misurato il 12/11/2026 su un
 * banco in un browser vero.
 *
 * La bisezione non puo' arrendersi a meta': tiene un valore che si sa buono e
 * uno che si sa cattivo, e alla fine prende SEMPRE quello buono.
 */
prova_car( 'cerca per bisezione', true, str_contains( $motore, 'var buono = 0' ) && str_contains( $motore, 'var cattivo' ) );
prova_car( 'e alla fine prende il valore buono', true, str_contains( $motore, 'this.passo = buono;' ) );
prova_car( 'con abbastanza giri per arrivarci', true, str_contains( $motore, 'giro < 12' ) );

// Senza questo, un valore buono su un portatile taglia su un tablet: la
// scheda si stringe con la finestra, il suo riempimento no.
prova_car( 'rifa il conto quando la larghezza cambia', true, str_contains( $motore, 'ResizeObserver' ) );

// Il cursore della distanza non deve restare li' a non fare niente: e' la
// stessa promessa non mantenuta dello sfondo animato dell 11/11.
$editor = (string) file_get_contents( dirname( __DIR__ ) . '/src/blocks/carosello/edit.js' );

prova_car( 'acceso, il cursore della distanza sparisce', true, str_contains( $editor, "! attributes.adatta &&" ) );

echo "\n=================================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
