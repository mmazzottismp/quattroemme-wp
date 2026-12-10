<?php
/**
 * Prove del pacchetto di rilascio.
 *
 * Il plugin, una volta installato da ZIP, non ha i sorgenti: ha solo quello
 * che lo script di rilascio ha copiato. Se una cartella che serve a plugin
 * acceso non viene copiata, non si vede nessun errore: semplicemente qualcosa
 * smette di funzionare sul sito del cliente e non sul nostro, che lavora sui
 * sorgenti collegati.
 *
 * E' gia' successo: shared/ non era nell'elenco, quindi le animazioni e le
 * icone sarebbero sparite nel primo pacchetto che le conteneva.
 *
 * Queste prove guardano due cose: che i file letti a plugin acceso esistano
 * davvero, e che la loro cartella sia fra quelle copiate.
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

echo "\nProve del pacchetto di rilascio\n===============================\n\n";

$plugin   = dirname( __DIR__ );
$progetto = dirname( $plugin );
$script   = $progetto . '/rilascio/crea-pacchetti.ps1';

// I file che il plugin legge o serve mentre e' acceso, e il perche'.
$serventi = array(
	'shared/animazioni.css' => 'il foglio delle animazioni, letto da inc/Css/Output.php',
	'shared/animazioni.js'  => 'lo script delle animazioni, servito al browser',
	'shared/icone.json'     => 'la libreria di icone, letta da inc/Icons.php',
	'shared/lightbox.css'   => 'il foglio della lightbox, letto da inc/Css/Output.php',
	'shared/lightbox.js'    => 'lo script della lightbox, servito al browser',
	'inc/Css/Builder.php'   => 'il generatore CSS',
	'inc/Icons.php'         => 'la libreria di icone',
	'inc/Updates/Checker.php' => 'il controllo degli aggiornamenti',
	'inc/BlockStyles.php'   => 'gli aspetti aggiuntivi sui blocchi di WordPress',
	'inc/Animazioni.php'    => 'l elenco delle animazioni di comparsa',
	'shared/animazioni.json' => 'l elenco delle animazioni, letto da inc/Animazioni.php',
	'inc/Sfondi.php'        => 'l elenco degli sfondi animati',
	'shared/sfondi.json'    => 'l elenco degli sfondi animati, letto da inc/Sfondi.php',
	'shared/sfondo-animato.js' => 'lo script che disegna gli sfondi animati, servito al browser',
	'shared/scheda-due-facce.js' => 'il tocco e il clic sulla scheda a due facce, servito al browser',
	'shared/carosello.js'   => 'il motore del carosello in profondita, servito al browser',
	'shared/testata-ancorata.js' => 'la barra che si riduce scorrendo, servita al browser',
	'shared/ancoraggio.css' => 'le regole del blocco ancorato, lette da inc/Css/Output.php',
	'inc/Ancoraggio.php'    => 'il marcatore e il segnaposto di un blocco ancorato',
	'shared/campi.json'     => 'i tipi di campo di un modulo, letti da inc/Moduli/Campi.php',
	'shared/modulo.js'      => 'il pulsante che aspetta il consenso, servito al browser',
	'inc/Moduli/Campi.php'  => 'i tipi di campo e i loro controlli',
	'inc/Moduli/Struttura.php' => 'il modulo ritrovato nel contenuto, quando arriva un invio',
	'inc/Moduli/Ricezione.php' => 'la ricezione di un invio',
	'inc/Moduli/Invii.php'  => 'dove finiscono i messaggi',
	'inc/Moduli/Privacy.php' => 'la conservazione e i diritti delle persone',
	'inc/Moduli/Stato.php'  => 'il nome con cui un campo viaggia',
	'shared/stili/separatore-sfumato.css' => 'il separatore sfumato',
	'shared/stili/elenco-spunta.css' => 'l elenco con i segni di spunta',
	'shared/stili/elenco-freccia.css' => 'l elenco con le frecce',
	'inc/Patterns.php'      => 'la registrazione della libreria di pattern',
	'patterns/01-apertura-con-immagine.php' => 'un pattern, per controllare che la cartella venga copiata',
	'inc/Traduzioni.php'    => 'il caricamento delle traduzioni',
	'languages/it_IT.json'  => 'la fonte della traduzione italiana',
	'inc/Contrasto.php'     => 'il calcolo del contrasto',
	'shared/coppie-colore.json' => 'le coppie testo/sfondo, lette da inc/Contrasto.php',
	'inc/TemaRichiesto.php' => 'l avviso quando manca il tema',
	'emme-blocks.php'       => 'il file principale del plugin',
);

echo "I file che servono a plugin acceso\n";

foreach ( $serventi as $relativo => $perche ) {
	prova( "$relativo c'e' ($perche)", true, is_readable( $plugin . '/' . $relativo ) );
}

echo "\nLo script di rilascio li copia\n";

if ( ! is_readable( $script ) ) {
	prova( 'lo script di rilascio si legge', true, false );
} else {
	$testo = (string) file_get_contents( $script );

	// Le cartelle di primo livello da cui arrivano quei file.
	$cartelle = array();

	foreach ( array_keys( $serventi ) as $relativo ) {
		$pezzi = explode( '/', $relativo );

		if ( count( $pezzi ) > 1 ) {
			$cartelle[ $pezzi[0] ] = true;
		}
	}

	foreach ( array_keys( $cartelle ) as $cartella ) {
		prova(
			"copia la cartella $cartella",
			true,
			str_contains( $testo, "'" . $cartella . "'" )
		);
	}

	prova( 'copia il file principale', true, str_contains( $testo, "'emme-blocks.php'" ) );
	prova( 'copia i blocchi compilati', true, str_contains( $testo, "'build'" ) );
}

/*
 * LE TAVOLOZZE DI UN CLIENTE NON ESCONO NEL PACCHETTO.
 *
 * Manuel, 12/11/2026: «la tavolozza di un cliente non deve essere una
 * variante del tema, e'
 * semplicemente una tavolozza che abbiamo personalizzato per il suo sito, non
 * deve essere un set di colori che altri possono vedere».
 *
 * Le varianti che il tema offre a tutti sono le quattro 4M*. Quella di un
 * cliente resta nella copia di lavoro - le pagine di quel sito usano nomi di
 * colore che esistono solo li' - ma dallo ZIP se ne va.
 */
echo "\nLe tavolozze di un cliente non escono nel pacchetto\n";

if ( '' !== $testo ) {
	prova( 'le varianti nostre sono elencate', true, str_contains( $testo, '$nostre = @(' ) );
	prova( 'e tutto il resto viene tolto', true, str_contains( $testo, '$nostre -notcontains' ) );
	prova(
		'e si guarda anche dentro alle sottocartelle',
		true,
		1 === preg_match( '/Get-ChildItem -Path \$cartellaStili[^\n]*-Recurse/', $testo )
	);
}

/*
 * I COMMENTI DEI FILE SERVITI AL BROWSER NON ESCONO NEL PACCHETTO.
 *
 * `shared/` non si compila: il browser di ogni visitatore scarica quei file
 * come sono. I commenti che hanno dentro spiegano la logica del server e il
 * modello dei dati, e non si regalano a chiunque apra gli strumenti del
 * browser.
 *
 * Nel repository pero' restano, perche' la GPL chiede che chi riceve il
 * programma riceva anche la forma preferita per farci delle modifiche. Quindi
 * si tolgono qui, dalla copia di lavoro, e questa prova controlla che lo
 * script lo faccia davvero.
 */
echo "\nI commenti dei file serviti al browser non escono nel pacchetto\n";

if ( '' !== $testo ) {
	prova( 'lo script chiama lo spogliatore', true, str_contains( $testo, 'spoglia-commenti.mjs' ) );
	prova( 'e lo fa sulla COPIA di lavoro', true, str_contains( $testo, "Join-Path \$pluginLavoro 'shared'" ) );
	prova(
		'e si ferma se non ci riesce',
		true,
		str_contains( $testo, 'non pubblico un pacchetto che li contiene' )
	);
}

$spogliatore = dirname( __DIR__ ) . '/strumenti/spoglia-commenti.mjs';

prova( 'lo spogliatore esiste', true, is_readable( $spogliatore ) );

/*
 * E I COMMENTI NEL REPOSITORY CI DEVONO ESSERE.
 *
 * E' l'altra meta' della stessa regola, e senza questa prova il rimedio
 * sbagliato - spogliare il repository - tornerebbe senza che nessuno se ne
 * accorga.
 */
$servito = dirname( __DIR__ ) . '/shared/testata-ancorata.js';
$sorgente = is_readable( $servito ) ? (string) file_get_contents( $servito ) : '';

prova( 'il sorgente nel repository ha ancora i suoi commenti', true, substr_count( $sorgente, ' * ' ) > 20 );

// Le quattro che restano, invece, devono esserci davvero.
foreach ( array( 'essenziale', 'consulenza', 'vivace', '4mstudio' ) as $variante ) {
	prova(
		"la variante $variante e nel tema",
		true,
		file_exists( $progetto . '/emme-theme/styles/' . $variante . '.json' )
	);
}

echo "\nLa versione e dichiarata in un punto solo\n";

$principale = (string) file_get_contents( $plugin . '/emme-blocks.php' );

preg_match( '/^\s*\*\s*Version:\s*(.+)$/m', $principale, $intestazione );
preg_match( "/const EMME_BLOCKS_VERSION = '([^']+)'/", $principale, $costante );

$in_intestazione = isset( $intestazione[1] ) ? trim( $intestazione[1] ) : '';
$in_costante     = $costante[1] ?? '';

prova( 'intestazione e costante dicono la stessa cosa', $in_intestazione, $in_costante );
prova( 'e non e vuota', true, '' !== $in_intestazione );

echo "\n===============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
