<?php
/**
 * Prove della scheda a due facce.
 *
 * Questo blocco vive in quattro file che devono dire la stessa cosa: il
 * render.php che scrive le classi, il comune.js che le scrive nell'editor, il
 * foglio di stile che le usa per girare la scheda, e lo script che ne aggiunge
 * una al clic. Se due di loro si disallineano non succede niente di rumoroso:
 * la scheda semplicemente non gira, oppure gira solo sul sito e non
 * nell'editor. Queste prove li tengono insieme.
 *
 * Nessuna di queste prove ha bisogno di WordPress: si leggono i file.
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
function prova_scheda( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

$render  = (string) file_get_contents( $radice . '/src/blocks/flip/render.php' );
$comune  = (string) file_get_contents( $radice . '/src/blocks/flip/comune.js' );
$foglio  = (string) file_get_contents( $radice . '/src/blocks/flip/style.scss' );
$editore = (string) file_get_contents( $radice . '/src/blocks/flip/editor.scss' );
$script  = (string) file_get_contents( $radice . '/shared/scheda-due-facce.js' );
$json    = json_decode( (string) file_get_contents( $radice . '/src/blocks/flip/block.json' ), true );

echo "\nProve della scheda a due facce\n==============================\n";

echo "\nI quattro file dicono la stessa cosa\n";

/**
 * Estrae i valori fra apici da un elenco scritto in PHP o in JavaScript.
 *
 * @param string $testo    Il file.
 * @param string $apertura Quello che sta prima dell'elenco.
 * @return string[]
 */
function elenco_di( string $testo, string $apertura ): array {
	$posizione = strpos( $testo, $apertura );

	if ( false === $posizione ) {
		return array();
	}

	$pezzo = substr( $testo, $posizione + strlen( $apertura ), 120 );
	$fine  = strpos( $pezzo, ']' );

	if ( false !== $fine ) {
		$pezzo = substr( $pezzo, 0, $fine );
	}

	$fine = strpos( $pezzo, ')' );

	if ( false !== $fine ) {
		$pezzo = substr( $pezzo, 0, $fine );
	}

	preg_match_all( "/'([a-z]+)'/", $pezzo, $trovati );

	return $trovati[1];
}

$versi_php = elenco_di( $render, '$emme_versi    = array(' );
$versi_js  = elenco_di( $comune, 'export const VERSI = [' );

prova_scheda( 'i versi si leggono', true, count( $versi_php ) > 0 && count( $versi_js ) > 0 );
prova_scheda( 'i versi sono gli stessi nel sito e nell editor', $versi_php, $versi_js );

$inneschi_php = elenco_di( $render, '$emme_inneschi = array(' );
$inneschi_js  = elenco_di( $comune, 'export const INNESCHI = [' );

prova_scheda( 'gli inneschi si leggono', true, count( $inneschi_php ) > 0 && count( $inneschi_js ) > 0 );
prova_scheda( 'gli inneschi sono gli stessi nel sito e nell editor', $inneschi_php, $inneschi_js );

$effetti_php = elenco_di( $render, '$emme_effetti  = array(' );
$effetti_js  = elenco_di( $comune, 'export const EFFETTI = [' );

prova_scheda( 'gli effetti si leggono', true, count( $effetti_php ) > 0 && count( $effetti_js ) > 0 );
prova_scheda( 'gli effetti sono gli stessi nel sito e nell editor', $effetti_php, $effetti_js );

/**
 * Legge un numero dichiarato una volta sola in un file.
 *
 * @param string $testo   Il file.
 * @param string $schema  Espressione regolare con un gruppo.
 * @return int|null
 */
function numero_di( string $testo, string $schema ): ?int {
	return preg_match( $schema, $testo, $m ) ? (int) $m[1] : null;
}

$durate = array(
	'predefinita' => array(
		numero_di( $render, '/\$emme_durata_predefinita = (\d+);/' ),
		numero_di( $comune, '/DURATA_PREDEFINITA = (\d+);/' ),
	),
	'minima'      => array(
		numero_di( $render, '/\$emme_durata_minima\s+= (\d+);/' ),
		numero_di( $comune, '/DURATA_MINIMA = (\d+);/' ),
	),
	'massima'     => array(
		numero_di( $render, '/\$emme_durata_massima\s+= (\d+);/' ),
		numero_di( $comune, '/DURATA_MASSIMA = (\d+);/' ),
	),
);

foreach ( $durate as $quale => $coppia ) {
	prova_scheda( "la durata $quale e dichiarata in tutti e due", true, null !== $coppia[0] && null !== $coppia[1] );
	prova_scheda( "la durata $quale e lo stesso numero", $coppia[0], $coppia[1] );
}

// Il valore predefinito di block.json e' quello che l'editor mette su una
// scheda nuova: se non coincidesse, ogni scheda nascerebbe con una durata
// scritta in pagina anche senza che nessuno l'abbia toccata.
prova_scheda(
	'il valore predefinito di block.json e la stessa durata',
	$durate['predefinita'][0],
	(int) ( $json['attributes']['durata']['default'] ?? 0 )
);

echo "\nLe classi scritte sono quelle che il foglio di stile usa\n";

// render.php compone "emme-flip--" + verso e + innesco. Ognuna di quelle
// classi deve essere letta da qualcuno, altrimenti e' una scelta che nel menu
// c'e' e in pagina non fa niente.
//
// "Da qualcuno" e non "dal foglio di stile": emme-flip--clic non ha regole
// CSS di proposito, perche' il clic lo gestisce lo script. Pretendere una
// regola nel foglio sarebbe una prova che chiede la cosa sbagliata.
$inutilizzate = array();

foreach ( array_merge( $versi_php, $inneschi_php, $effetti_php ) as $pezzo ) {
	$classe = 'emme-flip--' . $pezzo;

	if ( ! str_contains( $foglio, '.' . $classe ) && ! str_contains( $script, "'" . $classe . "'" ) ) {
		$inutilizzate[] = $classe;
	}
}

prova_scheda( 'ogni verso, innesco ed effetto e letto dal foglio o dallo script', array(), $inutilizzate );

// La classe che mette lo script al clic deve essere la stessa che il foglio
// aspetta. Scritta diversa nei due file, il clic non farebbe niente.
preg_match( "/var GIRATA = '([a-z-]+)';/", $script, $m );
$girata = $m[1] ?? '';

prova_scheda( 'lo script dichiara la classe che gira la scheda', true, '' !== $girata );
prova_scheda( 'ed e quella che il foglio di stile aspetta', true, str_contains( $foglio, '.' . $girata ) );
prova_scheda( 'ed e anche quella che render.php puo produrre', true, str_contains( $girata, 'emme-flip' ) );

echo "\nIl nome del verso dice quale bordo viene avanti\n";

// Misurato l'08/11/2026 proiettando i quattro angoli a meta' giro: rotateY
// positivo porta avanti il bordo sinistro, negativo il destro; rotateX
// positivo porta avanti il bordo basso, negativo l'alto. Dedurlo dal segno
// invece di misurarlo e' l'errore che quella mattina aveva invertito quattro
// nomi di animazione su quattro. Questa prova impedisce di rifarlo qui.
$attesi = array(
	'destra'   => 'rotateY(-180deg)',
	'sinistra' => 'rotateY(180deg)',
	'alto'     => 'rotateX(-180deg)',
	'basso'    => 'rotateX(180deg)',
);

foreach ( $versi_php as $verso ) {
	preg_match( '/\.emme-flip--' . $verso . ' \{\s*--emme-flip-giro: ([^;]+);/', $foglio, $m );

	prova_scheda( "il verso \"$verso\" porta avanti il bordo giusto", $attesi[ $verso ] ?? '?', $m[1] ?? 'nessuna regola' );
}

// Il mezzo giro della faccia di dietro e quello del perno devono essere lo
// STESSO valore: se si sommassero invece di annullarsi, il retro arriverebbe
// capovolto. Lo si garantisce cosi': l'angolo si scrive SOLO nelle quattro
// dichiarazioni della variabile, e tutti gli altri punti la leggono.
// Via i commenti prima di contare: il commento qui sopra spiega i quattro
// versi e quindi contiene quattro rotate che non sono regole.
$solo_regole = (string) preg_replace( array( '#/\*.*?\*/#s', '#//[^\n]*#' ), '', $foglio );

preg_match_all( '/rotate[XY]\(/', $solo_regole, $angoli );
preg_match_all( '/--emme-flip-giro: /', $solo_regole, $dichiarazioni );

prova_scheda(
	'l angolo si scrive solo dove si dichiara la variabile',
	count( $dichiarazioni[0] ),
	count( $angoli[0] )
);

prova_scheda(
	'e tutto il resto la legge',
	true,
	substr_count( $solo_regole, 'transform: var(--emme-flip-giro)' ) >= 3
);

echo "\nIl fuoco non nasconde quello che si e appena raggiunto\n";

// Girare la scheda su un :focus-within qualunque sarebbe un errore preciso:
// arrivando col tabulatore a un collegamento del FRONTE, la scheda girerebbe
// e nasconderebbe proprio quel collegamento. La regola deve quindi guardare
// solo la seconda faccia.
prova_scheda(
	'la regola del fuoco guarda solo la faccia di dietro',
	true,
	str_contains( $foglio, ':nth-child(2):focus-within' )
);

prova_scheda(
	'e non c e un focus-within che prende tutta la scheda',
	false,
	(bool) preg_match( '/\.emme-flip:focus-within/', $foglio )
);

echo "\nUn comando solo per volta: o il fuoco o lo script\n";

// Il difetto che Manuel ha visto l'08/11/2026: cliccando una scheda, il primo
// clic la girava, il secondo sembrava non fare niente, e serviva un terzo clic
// FUORI dal blocco. Il clic da' anche il fuoco: lo script toglieva la sua
// classe, ma la regola del fuoco teneva la scheda girata lo stesso. Due
// padroni per la stessa cosa.
prova_scheda(
	'lo script marca le schede di cui si occupa',
	true,
	str_contains( $script, "classList.add( 'emme-flip-guidata' )" )
);

// Dal 09/11/2026 le regole del fuoco sono due, una per effetto: tutte e due
// devono portare la stessa protezione, altrimenti uno dei due effetti torna
// ad avere due padroni per la stessa cosa.
$senza_guardia = array();

foreach ( array( 'giro', 'dissolvenza' ) as $effetto ) {
	if ( ! str_contains( $foglio, '.emme-flip--' . $effetto . ':not( .emme-flip-guidata ):focus' ) ) {
		$senza_guardia[] = $effetto;
	}
}

prova_scheda( 'la regola del fuoco si spegne proprio li, per tutti e due gli effetti', array(), $senza_guardia );

prova_scheda(
	'non resta nessuna regola del fuoco senza quella condizione',
	0,
	preg_match( '/(?<!\) )\.emme-flip:focus \.emme-flip-perno/', $foglio )
);

echo "\nIl passaggio del mouse solo dove un mouse esiste\n";

// Su un telefono lo stato "hover" resta appiccicato dopo il tocco: senza la
// media query la scheda resterebbe girata e non tornerebbe piu'.
prova_scheda(
	'la regola del mouse sta dentro @media ( hover: hover )',
	true,
	(bool) preg_match( '/@media \( hover: hover \) \{(?:[^{}]|\{[^{}]*\})*\.emme-flip--mouse:hover/s', $foglio )
);

echo "\nNell editor il giro e spento\n";

// Se nell'editor restasse la prospettiva, la faccia di dietro resterebbe
// specchiata e il testo si leggerebbe al contrario mentre lo si scrive.
prova_scheda( 'l editor annulla la prospettiva', true, str_contains( $editore, 'perspective: none' ) );
prova_scheda( 'l editor annulla il mezzo giro delle facce', true, str_contains( $editore, 'transform: none !important' ) );

echo "\nChi ha chiesto meno movimento\n";

// Si ritaglia il blocco della media query e si guarda dentro. Cercare la
// dichiarazione con una sola espressione regolare non funziona: per arrivarci
// bisogna attraversare le graffe della regola interna, e una graffa si puo'
// solo saltare tutta intera.
preg_match( '/@media \( prefers-reduced-motion: reduce \) \{((?:[^{}]|\{[^{}]*\})*)\}/s', $foglio, $m );

prova_scheda( 'esiste il blocco prefers-reduced-motion', true, isset( $m[1] ) );
prova_scheda( 'e dentro c e la transizione spenta', true, str_contains( $m[1] ?? '', 'transition: none' ) );

/*
 * LA DISSOLVENZA (09/11/2026)
 *
 * L'effetto nuovo non gira niente: il fronte svanisce e il retro compare al
 * suo posto. Quello che puo' rompersi in silenzio sta in queste prove.
 */
echo "\nLa dissolvenza\n";

$blocco_json = (string) file_get_contents( $radice . '/src/blocks/flip/block.json' );
$blocco      = json_decode( $blocco_json, true );

prova_scheda( 'il blocco ha l attributo effetto', true, str_contains( $blocco_json, '"effetto"' ) );
prova_scheda( 'e parte dal giro', 'giro', $blocco['attributes']['effetto']['default'] ?? '' );

/*
 * La faccia nascosta deve sparire DAVVERO. Con la sola opacita' resta nel
 * documento: la raggiunge il tabulatore e la legge un lettore di schermo,
 * cioe' si sente il retro mentre si vede il fronte.
 */
prova_scheda( 'la faccia nascosta usa anche visibility', true, (bool) preg_match( '/emme-flip--dissolvenza[\s\S]{0,1200}?visibility:\s*hidden/', $foglio ) );

/*
 * La visibilita' non sfuma: deve scattare alla fine quando nasconde e subito
 * quando mostra. Un ritardo solo per tutti e due i versi lascerebbe la faccia
 * che se ne va cliccabile per tutta la dissolvenza, oppure la farebbe sparire
 * di colpo a meta' strada.
 */
prova_scheda( 'la visibilita si ritarda quanto la durata', true, str_contains( $foglio, 'visibility 0s linear var(--emme-flip-durata' ) );
prova_scheda( 'e torna a zero quando mostra', true, (bool) preg_match( '/transition-delay:\s*0s,\s*0s/', $foglio ) );

/*
 * Gli stati che girano la scheda devono valere anche per la dissolvenza: se
 * ne manca uno, la scheda cambia faccia col mouse ma non con la tastiera, o
 * viceversa. E' lo stesso difetto che l'08/11/2026 e' costato quattro giri.
 */
$stati = array( 'emme-flip-girata', 'focus-within', 'emme-flip-guidata', 'hover' );
$senza = array();

foreach ( $stati as $stato ) {
	if ( ! preg_match( '/emme-flip--dissolvenza[^{]*' . preg_quote( $stato, '/' ) . '/', $foglio ) ) {
		$senza[] = $stato;
	}
}

prova_scheda( 'tutti gli stati valgono anche per la dissolvenza', array(), $senza );

prova_scheda( 'c e il ripiego per chi vuole meno movimento', true, (bool) preg_match( '/prefers-reduced-motion[\s\S]{0,500}?emme-flip--dissolvenza/', $foglio ) );

/*
 * Nell'editor le facce si scelgono con i pulsanti della barra. Se le regole
 * del sito non venissero annullate, scegliendo "Retro" si vedrebbe un
 * riquadro vuoto: tornerebbe la visibilita' ma non l'opacita'.
 */
prova_scheda( 'l editor annulla anche l opacita', true, (bool) preg_match( '/emme-flip-editor\.emme-flip--dissolvenza[\s\S]{0,800}?opacity:\s*1/', $editore ) );

echo "\n==============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
