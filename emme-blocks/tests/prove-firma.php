<?php
/**
 * Prove sulla firma dei pacchetti.
 *
 * COSA SI PROVA QUI, e perche' conta piu' delle altre.
 *
 * Una verifica di firma sbagliata non si vede: se dicesse sempre «va bene»,
 * tutto continuerebbe a funzionare e nessuno se ne accorgerebbe mai - fino
 * al giorno in cui serve davvero, che e' il giorno in cui qualcuno ha preso
 * il controllo dello scaffale. Per questo qui si prova soprattutto che
 * **dica di no quando deve**: firma di un altro file, firma di un'altra
 * chiave, firma storpiata di un byte, roba che non e' nemmeno base64.
 *
 * Le chiavi di queste prove si fanno al volo e si buttano: la chiave vera
 * non entra nel repository e non serve qui.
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
function prova_firma( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

if ( ! function_exists( 'sodium_crypto_sign_keypair' ) ) {
	echo "\nLa firma dei pacchetti\n";
	echo "======================\n";
	echo "  (saltate: questo PHP non ha sodium)\n";
	echo "\n=================\n";
	echo "Passate: 0   Fallite: 0\n";

	exit( 0 );
}

require_once dirname( __DIR__ ) . '/inc/Updates/Firma.php';

use Emme\Updates\Firma;

echo "\nLa firma dei pacchetti\n";
echo "======================\n";

$coppia   = sodium_crypto_sign_keypair();
$segreta  = sodium_crypto_sign_secretkey( $coppia );
$pubblica = base64_encode( sodium_crypto_sign_publickey( $coppia ) );

$pacchetto = 'questo fa finta di essere uno ZIP del plugin';
$firma     = base64_encode( sodium_crypto_sign_detached( $pacchetto, $segreta ) );

prova_firma( 'la firma giusta sul file giusto passa', true, Firma::verifica( $pacchetto, $firma, $pubblica ) );

/*
 * DA QUI IN GIU' SI PROVA CHE DICA DI NO. Sono le prove che contano: una
 * verifica che dice sempre si' passerebbe la riga qui sopra e non servirebbe
 * a niente.
 */
prova_firma(
	'un file cambiato anche di un carattere non passa',
	false,
	Firma::verifica( $pacchetto . ' ', $firma, $pubblica )
);

prova_firma(
	'un file completamente diverso non passa',
	false,
	Firma::verifica( 'tutto un altro pacchetto', $firma, $pubblica )
);

prova_firma(
	'il file vuoto non passa',
	false,
	Firma::verifica( '', $firma, $pubblica )
);

// Un'altra coppia: e' il caso di chi firma con una chiave sua.
$altra        = sodium_crypto_sign_keypair();
$firma_altrui = base64_encode(
	sodium_crypto_sign_detached( $pacchetto, sodium_crypto_sign_secretkey( $altra ) )
);

prova_firma(
	'lo stesso file firmato con un altra chiave non passa',
	false,
	Firma::verifica( $pacchetto, $firma_altrui, $pubblica )
);

prova_firma(
	'e nemmeno guardandolo con la chiave pubblica dell altro',
	true,
	Firma::verifica( $pacchetto, $firma_altrui, base64_encode( sodium_crypto_sign_publickey( $altra ) ) )
);

// Un byte storpiato in mezzo alla firma.
$grezza        = sodium_crypto_sign_detached( $pacchetto, $segreta );
$grezza[10]    = chr( ( ord( $grezza[10] ) + 1 ) % 256 );
$firma_storpia = base64_encode( $grezza );

prova_firma(
	'una firma storpiata di un byte non passa',
	false,
	Firma::verifica( $pacchetto, $firma_storpia, $pubblica )
);

echo "\nQuello che non e nemmeno una firma\n";
echo "==================================\n";

/*
 * SODIUM SI FERMA CON UN'ECCEZIONE se la firma o la chiave non hanno la
 * lunghezza esatta. Non gestirlo vorrebbe dire un errore fatale in mezzo a
 * un aggiornamento, cioe' un sito a meta'.
 */
prova_firma( 'una firma vuota non passa', false, Firma::verifica( $pacchetto, '', $pubblica ) );
prova_firma( 'una chiave vuota non passa', false, Firma::verifica( $pacchetto, $firma, '' ) );

prova_firma(
	'roba che non e base64 non passa',
	false,
	Firma::verifica( $pacchetto, '!!! non sono base64 !!!', $pubblica )
);

prova_firma(
	'base64 giusto ma troppo corto non passa',
	false,
	Firma::verifica( $pacchetto, base64_encode( 'corta' ), $pubblica )
);

prova_firma(
	'una chiave della lunghezza sbagliata non passa',
	false,
	Firma::verifica( $pacchetto, $firma, base64_encode( 'non sono una chiave' ) )
);

prova_firma(
	'e la firma giusta con una chiave presa a caso non passa',
	false,
	Firma::verifica( $pacchetto, $firma, base64_encode( random_bytes( SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES ) ) )
);

echo "\nQuando la verifica e spenta\n";
echo "===========================\n";

/*
 * Finche' nel codice non c'e' una chiave pubblica, la verifica non si
 * aggancia e gli aggiornamenti vanno come prima: serve a non bloccare i
 * siti gia' installati il giorno in cui la firma entra in funzione.
 */
prova_firma(
	'senza chiave pubblica nel codice la verifica non si attiva',
	'' !== Firma::CHIAVE_PUBBLICA,
	Firma::attiva()
);

echo "\nCome e scritto il modulo\n";
echo "========================\n";

$sorgente = (string) file_get_contents( dirname( __DIR__ ) . '/inc/Updates/Firma.php' );

/*
 * La chiave PRIVATA non deve entrare qui dentro in nessun modo: ne' scritta,
 * ne' letta da un file, ne' nominata. Questo modulo verifica e basta.
 */
prova_firma(
	'il modulo non sa fare firme, sa solo controllarle',
	false,
	str_contains( $sorgente, 'sodium_crypto_sign_detached' )
		|| str_contains( $sorgente, 'sodium_crypto_sign_secretkey' )
		|| str_contains( $sorgente, 'sodium_crypto_sign_keypair' )
);

prova_firma(
	'e si aggancia prima che il pacchetto venga scompattato',
	true,
	str_contains( $sorgente, 'upgrader_pre_download' )
);

/*
 * Lo strumento che firma invece **non** deve finire nel plugin: sta in
 * rilascio/, che nel pacchetto non ci entra.
 */
prova_firma(
	'lo strumento che firma sta fuori dal plugin',
	false,
	file_exists( dirname( __DIR__ ) . '/firma.php' )
		|| file_exists( dirname( __DIR__ ) . '/inc/firma.php' )
);

$pacchetti = (string) file_get_contents( dirname( __DIR__, 2 ) . '/rilascio/crea-pacchetti.ps1' );

/*
 * IL PLUGIN SI COPIA A PEZZI SCELTI, non tutto quanto: cosi' le prove, gli
 * strumenti e i sorgenti non finiscono sul sito di nessuno. La prima
 * versione di questa prova cercava la parola «strumenti» nello script e
 * suonava l'allarme trovandola - dentro al comando che la **toglie** dal
 * tema. Si guarda cosa fa, non quali parole contiene.
 */
prova_firma(
	'del plugin si copiano pezzi scelti, non la cartella intera',
	false,
	1 === preg_match( '/Copy-Item\s+-Recurse\s+-Path\s+\$pluginOrigine\s+-Destination/', $pacchetti )
);

prova_firma(
	'e del tema, che si copia intero, si tolgono gli strumenti',
	true,
	str_contains( $pacchetti, "Remove-Item -Recurse -Force -ErrorAction SilentlyContinue (Join-Path \$temaLavoro 'strumenti')" )
);

/*
 * Lo strumento che firma sta in `rilascio/`, che nel pacchetto non entra in
 * nessun modo: ne' copiato, ne' nominato in una copia.
 */
prova_firma(
	'e lo strumento che firma non viene copiato da nessuna parte',
	false,
	str_contains( $pacchetti, 'firma.php' )
);

echo "\n=================\n";
echo "Passate: $passate   Fallite: $fallite\n";

exit( $fallite > 0 ? 1 : 0 );
