<?php
/**
 * Prove del modulo di contatto.
 *
 * Girano senza WordPress: le poche funzioni del nucleo che servono sono
 * surrogate qui sotto, come gia' si fa in prove-pattern.php. Quello che si
 * prova e' la parte che decide da sola — i tipi di campo, la pulizia di
 * quello che arriva, i controlli, e il pezzo di pagina che ne esce.
 *
 * Due cose guardate con piu' attenzione delle altre, perche' sono quelle che
 * si rompono in silenzio:
 *
 * - **l'elenco dei tipi** sta in due posti, shared/campi.json per il
 *   comportamento e src/lib/campi.js per i nomi: un tipo dichiarato in uno
 *   solo comparirebbe nel menu come riga vuota, oppure non comparirebbe;
 * - **il collegamento fra i blocchi** passa dal «contesto», cioe' da due
 *   righe nei block.json. Toglierne una non da' nessun errore: i campi
 *   semplicemente spariscono dal sito, e il pulsante smette di mandare.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

require_once dirname( __DIR__ ) . '/inc/Moduli/Campi.php';
require_once dirname( __DIR__ ) . '/inc/Moduli/Ricezione.php';

use Emme\Moduli\Campi;

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_mod( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nProve del modulo di contatto\n============================\n";

$plugin = dirname( __DIR__ );

// ---------------------------------------------------------------------------
echo "\nL'elenco dei tipi\n";

$tipi   = Campi::tipi();
$gruppi = Campi::gruppi();

prova_mod( 'si legge', true, count( $tipi ) >= 10 );

$fuori = array();
$usati = array();

foreach ( $tipi as $nome => $voce ) {
	if ( ! isset( $voce['gruppo'] ) || ! isset( $gruppi[ $voce['gruppo'] ] ) ) {
		$fuori[] = $nome;
	} else {
		$usati[ $voce['gruppo'] ] = true;
	}
}

prova_mod( 'ogni tipo sta in un gruppo dichiarato', array(), $fuori );
prova_mod( 'nessun gruppo e rimasto vuoto', array(), array_diff( array_keys( $gruppi ), array_keys( $usati ) ) );

/*
 * Il contratto pubblico. Queste chiavi finiscono scritte nel contenuto delle
 * pagine dei clienti come valore dell'attributo `tipo`: dal primo rilascio
 * non si rinominano piu'. Vedi la sezione 14 del documento di progetto.
 */
$congelati = array(
	'testo',
	'email',
	'telefono',
	'numero',
	'url',
	'data',
	'paragrafo',
	'tendina',
	'scelta',
	'caselle',
	'consenso',
);

prova_mod( 'nessun tipo congelato e sparito', array(), array_diff( $congelati, array_keys( $tipi ) ) );

// ---------------------------------------------------------------------------
echo "\nOgni tipo dichiarato ha il suo nome nell'editor\n";

$js = (string) file_get_contents( $plugin . '/src/lib/campi.js' );

preg_match( '/export function nomiTipi\(\)\s*\{(.*?)\n\}/s', $js, $pezzo );

$senza_nome = array();

foreach ( array_keys( $tipi ) as $nome ) {
	if ( ! preg_match( '/\b' . preg_quote( $nome, '/' ) . ":\s*__\(\s*'/", $pezzo[1] ?? '' ) ) {
		$senza_nome[] = $nome;
	}
}

prova_mod( 'ogni tipo ha una riga in nomiTipi', array(), $senza_nome );

/*
 * E ognuno ha anche la sua NOTA: sei tipi su undici sono una riga di testo e
 * a vederli si somigliano, quindi senza una riga che dica cosa cambia il
 * menu non si capisce. Manuel l'ha chiesto l'11/11/2026, guardando il
 * pannello: «che differenza c'e' fra choice, special e text?».
 */
preg_match( '/export function noteTipi\(\)\s*\{(.*?)\n\}/s', $js, $note );

$senza_nota = array();

foreach ( array_keys( $tipi ) as $nome ) {
	if ( ! preg_match( '/\b' . preg_quote( $nome, '/' ) . ":\s*__\(\s*'/", $note[1] ?? '' ) ) {
		$senza_nota[] = $nome;
	}
}

prova_mod( 'e ognuno ha la sua nota', array(), $senza_nota );

$senza_gruppo = array();

foreach ( array_keys( $gruppi ) as $nome ) {
	if ( ! str_contains( $js, $nome . ": __( '" ) ) {
		$senza_gruppo[] = $nome;
	}
}

prova_mod( 'ogni gruppo ha una riga in nomiGruppi', array(), $senza_gruppo );

$senza_etichetta = array();

foreach ( Campi::autocompletamenti() as $voce ) {
	$cercato = str_contains( $voce, '-' ) ? "'" . $voce . "': __( '" : $voce . ": __( '";

	if ( ! str_contains( $js, $cercato ) ) {
		$senza_etichetta[] = $voce;
	}
}

prova_mod( 'ogni «cosa chiede» ha la sua etichetta', array(), $senza_etichetta );

// ---------------------------------------------------------------------------
echo "\nOgni controllo dichiarato e' davvero scritto\n";

$sorgente  = (string) file_get_contents( $plugin . '/inc/Moduli/Campi.php' );
$mancanti  = array();

foreach ( $tipi as $nome => $voce ) {
	$controllo = (string) ( $voce['controllo'] ?? '' );

	if ( '' === $controllo || ! str_contains( $sorgente, "'" . $controllo . "'" ) ) {
		$mancanti[] = $nome . ' => ' . $controllo;
	}
}

prova_mod( 'nessun controllo dichiarato e senza codice', array(), $mancanti );

// ---------------------------------------------------------------------------
echo "\nIl nome con cui un campo viaggia\n";

prova_mod( 'dalla chiave scritta a mano', 'citta', Campi::nome( array( 'nome' => 'Città' ) ) );
prova_mod( "dall'etichetta, se la chiave manca", 'nome_e_cognome', Campi::nome( array( 'etichetta' => 'Nome e cognome' ) ) );
prova_mod( 'senza ne uno ne l altra', 'campo_3', Campi::nome( array(), 3 ) );
prova_mod( 'niente trattini bassi ai capi', 'via', Campi::chiave( ' Via! ' ) );
prova_mod( 'al massimo quaranta caratteri', 40, strlen( Campi::chiave( str_repeat( 'a', 60 ) ) ) );

// ---------------------------------------------------------------------------
echo "\nSi pulisce quello che arriva\n";

$testo = array( 'tipo' => 'testo', 'etichetta' => 'Nome' );

prova_mod( 'i tag se ne vanno', 'ciao', Campi::pulisci( $testo, '<b>ciao</b>' ) );
prova_mod( 'una riga si taglia a duecento', 200, strlen( (string) Campi::pulisci( $testo, str_repeat( 'x', 300 ) ) ) );
prova_mod( 'un elenco dove non e previsto diventa vuoto', '', Campi::pulisci( $testo, array( 'a', 'b' ) ) );

$tendina = array(
	'tipo'    => 'tendina',
	'opzioni' => "Primo\nSecondo",
);

prova_mod( 'una voce fuori elenco si butta', '', Campi::pulisci( $tendina, 'Terzo' ) );
prova_mod( 'una voce dell elenco passa', 'Secondo', Campi::pulisci( $tendina, 'Secondo' ) );

$caselle = array(
	'tipo'    => 'caselle',
	'opzioni' => "Primo\nSecondo\nTerzo",
);

prova_mod( 'le caselle tengono solo quelle previste', array( 'Primo', 'Terzo' ), Campi::pulisci( $caselle, array( 'Primo', 'Inventato', 'Terzo' ) ) );
prova_mod( 'e non tengono i doppioni', array( 'Primo' ), Campi::pulisci( $caselle, array( 'Primo', 'Primo' ) ) );

$lungo = array( 'tipo' => 'paragrafo' );

prova_mod( 'un messaggio tiene gli a capo', "uno\ndue", Campi::pulisci( $lungo, "uno\ndue" ) );
prova_mod( 'e si taglia a diecimila', 10000, strlen( (string) Campi::pulisci( $lungo, str_repeat( 'x', 12000 ) ) ) );

// ---------------------------------------------------------------------------
echo "\nE si controlla\n";

$obbligatorio = array( 'tipo' => 'testo', 'obbligatorio' => true );
$facoltativo  = array( 'tipo' => 'testo', 'obbligatorio' => false );

prova_mod( 'obbligatorio e vuoto si lamenta', true, '' !== Campi::controlla( $obbligatorio, '' ) );
prova_mod( 'obbligatorio con dentro uno spazio pure', true, '' !== Campi::controlla( $obbligatorio, '   ' ) );
prova_mod( 'facoltativo e vuoto va bene', '', Campi::controlla( $facoltativo, '' ) );

$posta = array( 'tipo' => 'email', 'obbligatorio' => true );

prova_mod( 'un indirizzo storto si lamenta', true, '' !== Campi::controlla( $posta, 'chiocciola' ) );
prova_mod( 'uno buono passa', '', Campi::controlla( $posta, 'qualcuno@example.com' ) );

$telefono = array( 'tipo' => 'telefono' );

prova_mod( 'un telefono con prefisso e spazi passa', '', Campi::controlla( $telefono, '+39 041 123 45 67' ) );
prova_mod( 'ma delle lettere no', true, '' !== Campi::controlla( $telefono, 'chiamami' ) );

$data = array( 'tipo' => 'data' );

prova_mod( 'una data si scrive come la vuole il browser', '', Campi::controlla( $data, '2026-11-11' ) );
prova_mod( 'e quella italiana la rifiuta', true, '' !== Campi::controlla( $data, '11/11/2026' ) );

$consenso = array( 'tipo' => 'consenso', 'obbligatorio' => true );

prova_mod( 'il consenso non spuntato si lamenta', true, '' !== Campi::controlla( $consenso, '' ) );
prova_mod( 'spuntato passa', '', Campi::controlla( $consenso, '1' ) );

// ---------------------------------------------------------------------------
echo "\nIl pezzo di pagina\n";

$html = Campi::html(
	array(
		'tipo'              => 'email',
		'etichetta'         => 'Indirizzo',
		'descrizione'       => 'Ci rispondiamo qui',
		'obbligatorio'      => true,
		'autocompletamento' => 'email',
	),
	'email',
	'',
	'',
	'emme-abc'
);

prova_mod( 'l etichetta punta al campo', true, str_contains( $html, 'for="emme-abc-email"' ) && str_contains( $html, 'id="emme-abc-email"' ) );
prova_mod( 'il nome e quello che il server si aspetta', true, str_contains( $html, 'name="emme[email]"' ) );
prova_mod( 'obbligatorio lo dice anche al browser', true, str_contains( $html, 'required="required"' ) );
prova_mod( 'il tipo giusto fa comparire la tastiera giusta', true, str_contains( $html, 'type="email"' ) );
prova_mod( 'dichiara cosa chiede', true, str_contains( $html, 'autocomplete="email"' ) );
prova_mod( 'la spiegazione e collegata al campo', true, str_contains( $html, 'aria-describedby="emme-abc-email-aiuto"' ) );
prova_mod( 'senza errore non dice di essere sbagliato', false, str_contains( $html, 'aria-invalid' ) );

$html_errore = Campi::html(
	array( 'tipo' => 'email', 'etichetta' => 'Indirizzo', 'obbligatorio' => true ),
	'email',
	'storto',
	'Questo non sembra un indirizzo di posta.',
	'emme-abc'
);

prova_mod( 'con errore lo dichiara', true, str_contains( $html_errore, 'aria-invalid="true"' ) );
prova_mod( 'e lo collega al campo', true, str_contains( $html_errore, 'aria-describedby="emme-abc-email-errore"' ) );
prova_mod( 'e lo fa annunciare', true, str_contains( $html_errore, 'role="alert"' ) );
prova_mod( 'quello che era stato scritto resta', true, str_contains( $html_errore, 'value="storto"' ) );

$html_caselle = Campi::html(
	array( 'tipo' => 'caselle', 'etichetta' => 'Scegli', 'opzioni' => "Primo\nSecondo" ),
	'scegli',
	array( 'Secondo' ),
	'',
	'emme-abc'
);

prova_mod( 'piu scelte viaggiano come elenco', true, str_contains( $html_caselle, 'name="emme[scegli][]"' ) );
prova_mod( 'il gruppo e un fieldset con la sua legend', true, str_contains( $html_caselle, '<fieldset' ) && str_contains( $html_caselle, '<legend' ) );
prova_mod( 'ogni scelta ha un identificativo suo', true, str_contains( $html_caselle, 'id="emme-abc-scegli-1"' ) && str_contains( $html_caselle, 'id="emme-abc-scegli-2"' ) );
prova_mod( 'quella gia scelta resta scelta', true, str_contains( $html_caselle, 'value="Secondo" class="emme-campo__scelta" checked="checked"' ) );

$html_consenso = Campi::html(
	array( 'tipo' => 'consenso', 'etichetta' => 'Ho letto l <a href="/privacy">informativa</a>', 'obbligatorio' => true ),
	'consenso',
	'',
	'',
	'emme-abc'
);

prova_mod( 'il consenso tiene il suo collegamento', true, str_contains( $html_consenso, '<a href="/privacy">informativa</a>' ) );

$html_cattivo = Campi::html(
	array( 'tipo' => 'consenso', 'etichetta' => 'Accetto <script>alert(1)</script>' ),
	'consenso',
	'',
	'',
	'emme-abc'
);

prova_mod( 'ma non uno script', false, str_contains( $html_cattivo, '<script' ) );

// ---------------------------------------------------------------------------
echo "\nIl campo esca\n";

$esca = Emme\Moduli\Ricezione::html_esca();

prova_mod( 'non e nascosto per tipo', false, str_contains( $esca, 'type="hidden"' ) );
prova_mod( 'e fuori dal giro del tabulatore', true, str_contains( $esca, 'tabindex="-1"' ) );
prova_mod( 'e non lo sente chi usa un lettore di schermo', true, str_contains( $esca, 'aria-hidden="true"' ) );
prova_mod( 'e il browser non lo riempie da solo', true, str_contains( $esca, 'autocomplete="off"' ) );

// ---------------------------------------------------------------------------
echo "\nI blocchi si parlano\n";

/*
 * Il contesto e' il modo con cui WordPress passa un'informazione da un blocco
 * ai suoi discendenti. Qui sopra ci stanno due cose: i campi sanno in quale
 * modulo si trovano, e il pulsante sa che deve diventare «invia» invece che
 * un collegamento. Togliendo una di queste due righe non succede nessun
 * errore: i campi spariscono dal sito, e il pulsante smette di mandare.
 */
$modulo = json_decode( (string) file_get_contents( $plugin . '/src/blocks/modulo/block.json' ), true );
$campo  = json_decode( (string) file_get_contents( $plugin . '/src/blocks/campo/block.json' ), true );
$bottone = json_decode( (string) file_get_contents( $plugin . '/src/blocks/button/block.json' ), true );

prova_mod( 'il modulo passa il suo identificativo', 'emmeId', $modulo['providesContext']['emme/modulo'] ?? null );
prova_mod( 'il campo lo ascolta', true, in_array( 'emme/modulo', (array) ( $campo['usesContext'] ?? array() ), true ) );
prova_mod( 'il pulsante lo ascolta', true, in_array( 'emme/modulo', (array) ( $bottone['usesContext'] ?? array() ), true ) );
prova_mod( 'un campo vive solo dentro un modulo', array( 'emme/modulo' ), (array) ( $campo['ancestor'] ?? array() ) );
prova_mod( 'il pulsante dentro un modulo manda', true, str_contains( (string) file_get_contents( $plugin . '/src/blocks/button/render.php' ), 'type="submit"' ) );

prova_mod( 'tutti e due i blocchi sono dinamici', array( 'file:./render.php', 'file:./render.php' ), array( $modulo['render'] ?? '', $campo['render'] ?? '' ) );

$senza_predefinito = array();

foreach ( array( 'modulo' => $modulo, 'campo' => $campo ) as $quale => $dati ) {
	foreach ( (array) ( $dati['attributes'] ?? array() ) as $nome => $voce ) {
		if ( ! array_key_exists( 'default', (array) $voce ) ) {
			$senza_predefinito[] = $quale . '.' . $nome;
		}
	}
}

prova_mod( 'ogni attributo ha un valore predefinito', array(), $senza_predefinito );

// ---------------------------------------------------------------------------
echo "\nChi puo' leggere i messaggi\n";

/*
 * Non `edit_posts`: quel permesso ce l'hanno anche Collaboratore e Autore, che
 * su un sito di un cliente sono spesso persone che scrivono articoli. I
 * messaggi di un modulo sono dati di chi ha scritto, e li vedono Editore e
 * Amministratore. Segnalato dal controllo automatico di sicurezza l'11/11/2026.
 */
$invii = (string) file_get_contents( $plugin . '/inc/Moduli/Invii.php' );

prova_mod( 'il permesso non e quello degli articoli', false, str_contains( $invii, "current_user_can( 'edit_posts' )" ) );
prova_mod( 'e lo dichiara in un posto solo', true, str_contains( $invii, "public const PERMESSO = 'edit_others_posts';" ) );
prova_mod( 'nessuno scrive un invio a mano', true, str_contains( $invii, "'create_posts'       => 'do_not_allow'" ) );
prova_mod( 'ne lo pubblica', true, str_contains( $invii, "'publish_posts'      => 'do_not_allow'" ) );
prova_mod( 'lo scarico in CSV chiede lo stesso permesso', 2, substr_count( $invii, 'current_user_can( self::PERMESSO )' ) );

// ---------------------------------------------------------------------------
echo "\nI messaggi di una persona si trovano per indirizzo esatto\n";

/*
 * Cercare l'indirizzo con un LIKE dentro al blocco di tutti i campi pescava
 * anche i messaggi di ALTRI in cui quell'indirizzo era solo nominato nel
 * testo: esportati a chi non doveva, e su una richiesta di cancellazione
 * cancellati. Stessa segnalazione dell'11/11/2026.
 */
$privacy = (string) file_get_contents( $plugin . '/inc/Moduli/Privacy.php' );

prova_mod( 'niente ricerca a pezzi di testo', false, str_contains( $privacy, "'compare' => 'LIKE'" ) );
prova_mod( 'si guarda la chiave dell indirizzo', true, str_contains( $privacy, 'Invii::META_EMAIL' ) );
prova_mod( 'e si confronta per intero', true, str_contains( $privacy, "'compare' => '='" ) );
prova_mod( 'e lo salva chi riceve', true, str_contains( $invii, 'public const META_EMAIL' ) );

// ---------------------------------------------------------------------------
echo "\nLa pagina da cui arriva un invio non si puo' cambiare\n";

/*
 * Il numero della pagina viaggia in un campo nascosto, quindi arriva da fuori.
 * Senza la pagina dentro la firma, chi manda potrebbe indicarne un'altra - per
 * esempio una bozza con un destinatario diverso - e far partire la posta verso
 * li'. Terza segnalazione dell'11/11/2026.
 */
$uno = Emme\Moduli\Ricezione::html_controlli( 'abc123', 10 );
$due = Emme\Moduli\Ricezione::html_controlli( 'abc123', 11 );

preg_match( '/name="emme_firma" value="([^"]+)"/', $uno, $f1 );
preg_match( '/name="emme_firma" value="([^"]+)"/', $due, $f2 );

prova_mod( 'la firma c e', true, ! empty( $f1[1] ) );
prova_mod( 'e cambia cambiando pagina', true, ( $f1[1] ?? 'a' ) !== ( $f2[1] ?? 'a' ) );

$tre = Emme\Moduli\Ricezione::html_controlli( 'xyz789', 10 );
preg_match( '/name="emme_firma" value="([^"]+)"/', $tre, $f3 );

prova_mod( 'e cambia cambiando modulo', true, ( $f1[1] ?? 'a' ) !== ( $f3[1] ?? 'a' ) );

$struttura = (string) file_get_contents( $plugin . '/inc/Moduli/Struttura.php' );

prova_mod( 'e una bozza non si legge', true, str_contains( $struttura, 'is_post_publicly_viewable' ) );
prova_mod( 'ne una protetta da parola d ordine', true, str_contains( $struttura, 'post_password' ) );

// ---------------------------------------------------------------------------
echo "\nIl pulsante aspetta il consenso\n";

/*
 * Manuel l'ha chiesto l'11/11/2026: senza la spunta della privacy, la pillola
 * non dev'essere accesa. Dentro ci sono due scelte, e tutte e due si rompono
 * in silenzio se qualcuno le «semplifica».
 *
 * 1. Il pulsante parte ACCESO nell'HTML e lo spegne lo script. Al contrario,
 *    su un browser senza JavaScript il modulo non si manderebbe affatto.
 * 2. Lo script NON usa l'attributo `disabled`: quello toglie il pulsante dal
 *    giro del tabulatore e i lettori di schermo lo saltano. Con
 *    `aria-disabled` resta raggiungibile, e premendolo e' il browser a dire
 *    cosa manca, perche' la casella e' `required`.
 */
$modulo_js = (string) file_get_contents( $plugin . '/shared/modulo.js' );
$render    = (string) file_get_contents( $plugin . '/src/blocks/modulo/render.php' );
$uscita    = (string) file_get_contents( $plugin . '/inc/Css/Output.php' );

prova_mod( 'il modulo ha il suo interruttore', true, true === ( $modulo['attributes']['bloccaInvio']['default'] ?? null ) );
prova_mod( 'la pagina lo dichiara al suo script', true, str_contains( $render, 'data-emme-blocca' ) );
prova_mod( 'e lo script si carica solo li', true, str_contains( $render, 'serve_lo_script' ) && str_contains( $uscita, "'shared/modulo.js'" ) );
prova_mod( 'lo script non spegne con disabled', false, str_contains( $modulo_js, "'disabled'" ) );
prova_mod( 'spegne con aria-disabled', true, str_contains( $modulo_js, "'aria-disabled'" ) );
prova_mod( 'e non ferma l invio: lo ferma il browser', false, str_contains( $modulo_js, 'preventDefault' ) );
prova_mod( 'guarda solo le spunte obbligatorie', true, str_contains( $modulo_js, 'input[type="checkbox"][required]' ) );
prova_mod( 'e riguarda anche tornando indietro', true, str_contains( $modulo_js, 'pageshow' ) );

/*
 * La spunta del consenso DEVE portare `required`: e' quella, non lo script, a
 * dire al browser che cosa manca.
 */
$html_obbligo = Campi::html(
	array(
		'tipo'         => 'consenso',
		'etichetta'    => 'Accetto',
		'obbligatorio' => true,
	),
	'consenso',
	'',
	'',
	'emme-abc'
);

prova_mod( 'il consenso obbligatorio lo dice al browser', true, str_contains( $html_obbligo, 'required="required"' ) );

// ---------------------------------------------------------------------------
echo "\nDisegnare un modulo e accettarne un invio sono due permessi\n";

/*
 * Segnalato dal controllo automatico di sicurezza l'11/11/2026, poche ore
 * dopo che avevo allentato il controllo per far vedere il modulo
 * nell'anteprima di una bozza.
 *
 * Dentro a una pagina ci sono il destinatario della posta e il testo della
 * ricevuta. Il numero della pagina viaggia in un campo nascosto, quindi
 * arriva da fuori: chi riesce a far leggere al server una pagina scelta da
 * lui fa partire posta verso l'indirizzo che vuole, con il testo che vuole.
 * Un Collaboratore puo' salvare una bozza con dentro quello che gli pare.
 *
 * Quindi per ACCETTARE un invio serve una pagina aperta a tutti, senza
 * eccezioni per nessun ruolo; per DISEGNARE si accetta anche una bozza, ma
 * solo a chi la puo' modificare, e li' non parte niente.
 *
 * Misurato l'11/11/2026 su una bozza vera: nessuno dei tre - visitatore,
 * Collaboratore che l'aveva scritta, Amministratore - poteva accettarne un
 * invio; a pagina pubblicata, tutti.
 */
$struttura_php = (string) file_get_contents( $plugin . '/inc/Moduli/Struttura.php' );
$stato_php     = (string) file_get_contents( $plugin . '/inc/Moduli/Stato.php' );
$ricezione_php = (string) file_get_contents( $plugin . '/inc/Moduli/Ricezione.php' );

prova_mod(
	'il caso severo e quello predefinito',
	true,
	str_contains( $struttura_php, 'bool $per_invio = true' )
);

prova_mod(
	'chi riceve un invio non allenta niente',
	true,
	str_contains( $ricezione_php, 'Struttura::trova( $modulo_id, $pagina );' )
	&& ! str_contains( $ricezione_php, 'Struttura::trova( $modulo_id, $pagina, false' )
);

prova_mod(
	'chi disegna chiede il permesso piu largo',
	true,
	str_contains( $stato_php, 'Struttura::trova( $modulo_id, self::pagina(), false );' )
);

prova_mod(
	'per un invio una pagina non pubblica si rifiuta',
	true,
	str_contains( $struttura_php, "if ( \$per_invio ) {\n\t\t\treturn false;\n\t\t}" )
);

/*
 * E il permesso per disegnare e' quello di MODIFICARE la pagina, non quello
 * di leggerla: `read_post` su una bozza ce l'ha anche chi quella bozza l'ha
 * scritta pur non potendo pubblicare niente.
 */
prova_mod( 'e si guarda chi puo modificare, non chi puo leggere', true, str_contains( $struttura_php, "current_user_can( 'edit_post', \$post->ID )" ) );
prova_mod( 'read_post non si usa piu', false, str_contains( $struttura_php, "'read_post'" ) );

// ---------------------------------------------------------------------------
echo "\n============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );

// ---------------------------------------------------------------------------
// I surrogati delle funzioni di WordPress. Stanno in fondo perche' PHP legge
// tutto il file prima di eseguirlo: le funzioni ci sono gia' quando servono.
// ---------------------------------------------------------------------------

/**
 * Surrogato: restituisce il testo com'e'.
 *
 * @param string $testo   Il testo.
 * @param string $dominio Il dominio.
 * @return string Il testo.
 */
function __( $testo, $dominio = 'default' ) { // phpcs:ignore Universal.Files.SeparateFunctionsFromOO.Mixed
	return $testo;
}

/**
 * Surrogato di esc_html__.
 *
 * @param string $testo   Il testo.
 * @param string $dominio Il dominio.
 * @return string Il testo.
 */
function esc_html__( $testo, $dominio = 'default' ) {
	return htmlspecialchars( (string) $testo, ENT_QUOTES );
}

/**
 * Surrogato di esc_attr.
 *
 * @param string $testo Il testo.
 * @return string Il testo filtrato.
 */
function esc_attr( $testo ) {
	return htmlspecialchars( (string) $testo, ENT_QUOTES );
}

/**
 * Surrogato di esc_html.
 *
 * @param string $testo Il testo.
 * @return string Il testo filtrato.
 */
function esc_html( $testo ) {
	return htmlspecialchars( (string) $testo, ENT_QUOTES );
}

/**
 * Surrogato di esc_textarea.
 *
 * @param string $testo Il testo.
 * @return string Il testo filtrato.
 */
function esc_textarea( $testo ) {
	return htmlspecialchars( (string) $testo, ENT_QUOTES );
}

/**
 * Surrogato di esc_url_raw: basta che distingua un indirizzo da una frase.
 *
 * @param string $testo Il testo.
 * @return string L'indirizzo, oppure la stringa vuota.
 */
function esc_url_raw( $testo ) {
	return 1 === preg_match( '#^https?://[^\s]+$#', (string) $testo ) ? (string) $testo : '';
}

/**
 * Surrogato di is_email.
 *
 * @param string $testo Il testo.
 * @return string|false L'indirizzo, oppure falso.
 */
function is_email( $testo ) {
	return 1 === preg_match( '/^[^@\s]+@[^@\s.]+\.[^@\s]+$/', (string) $testo ) ? (string) $testo : false;
}

/**
 * Surrogato di sanitize_text_field.
 *
 * @param string $testo Il testo.
 * @return string Il testo ripulito.
 */
function sanitize_text_field( $testo ) {
	$testo = wp_strip_all_tags( (string) $testo );

	return trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', $testo ) );
}

/**
 * Surrogato di sanitize_textarea_field: come sopra, ma tiene gli a capo.
 *
 * @param string $testo Il testo.
 * @return string Il testo ripulito.
 */
function sanitize_textarea_field( $testo ) {
	return trim( wp_strip_all_tags( (string) $testo ) );
}

/**
 * Surrogato di wp_strip_all_tags.
 *
 * @param string $testo Il testo.
 * @return string Il testo senza tag.
 */
function wp_strip_all_tags( $testo ) {
	return (string) strip_tags( (string) $testo );
}

/**
 * Surrogato di remove_accents: basta per l'italiano.
 *
 * @param string $testo Il testo.
 * @return string Il testo senza accenti.
 */
function remove_accents( $testo ) {
	return strtr(
		(string) $testo,
		array(
			'à' => 'a',
			'è' => 'e',
			'é' => 'e',
			'ì' => 'i',
			'ò' => 'o',
			'ù' => 'u',
			'À' => 'A',
			'È' => 'E',
			'É' => 'E',
			'Ì' => 'I',
			'Ò' => 'O',
			'Ù' => 'U',
		)
	);
}

/**
 * Surrogato di selected.
 *
 * @param mixed $uno    Primo valore.
 * @param mixed $due    Secondo valore.
 * @param bool  $stampa Se stampare invece di restituire.
 * @return string L'attributo, oppure la stringa vuota.
 */
function selected( $uno, $due, $stampa = true ) {
	$fuori = (string) $uno === (string) $due ? ' selected="selected"' : '';

	if ( $stampa ) {
		echo $fuori; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- surrogato di prova.
	}

	return $fuori;
}

/**
 * Surrogato di wp_hash: basta che sia stabile e che dipenda da tutto.
 *
 * @param string $testo Il testo da firmare.
 * @return string La firma.
 */
function wp_hash( $testo ) {
	return md5( 'sale-di-prova|' . $testo );
}

/**
 * Surrogato di wp_nonce_field: qui la chiave di sessione non c'entra.
 *
 * @param string $azione   Nome dell'azione.
 * @param string $nome     Nome del campo.
 * @param bool   $referer  Se aggiungere il riferimento.
 * @param bool   $stampa   Se stampare invece di restituire.
 * @return string Il campo nascosto.
 */
function wp_nonce_field( $azione, $nome = '_wpnonce', $referer = true, $stampa = true ) {
	$fuori = '<input type="hidden" name="' . $nome . '" value="finto" />';

	if ( $stampa ) {
		echo $fuori; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- surrogato di prova.
	}

	return $fuori;
}

/**
 * Surrogato di wp_kses: tiene i collegamenti, butta il resto.
 *
 * @param string $testo  Il testo.
 * @param array  $lecito Quello che si puo' tenere.
 * @return string Il testo filtrato.
 */
function wp_kses( $testo, $lecito ) {
	return (string) strip_tags( (string) $testo, '<a><strong><em>' );
}
