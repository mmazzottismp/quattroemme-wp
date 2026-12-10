<?php
/**
 * Prove dello strumento che le altre prove usano per leggere il sorgente.
 *
 * PERCHE' SI PROVA UNO STRUMENTO DI PROVA
 *
 * Perche' quando si rompe lui, le prove che lo usano **passano**. Non
 * falliscono: diventano cieche, e una prova cieca ha esattamente l'aspetto di
 * una prova verde.
 *
 * E' successo davvero. `senza_commenti()` era due espressioni regolari, e in
 * `src/blocks/image/edit.js` c'e' scritto `accept="image/*"`: quella
 * barra-asterisco dentro a una stringa apriva un commento che si chiudeva 34
 * righe dopo. Per 34 righe di quel blocco, ogni controllo che legge il
 * sorgente come testo non vedeva niente - e nessuno se ne era accorto per
 * settimane.
 *
 * Trovato il 13/11/2026 di rimbalzo, mentre una prova si lamentava di una
 * stringa che non esisteva piu'.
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
function prova_aiuti( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nLeggere il sorgente senza il discorso\n";
echo "=====================================\n";

echo "\nQuello che deve sparire\n";

prova_aiuti(
	'un commento su piu righe',
	'prima  dopo',
	senza_commenti( 'prima /* roba */ dopo' )
);
// Lo spazio prima delle due barre resta: si toglie il commento, non quello
// che gli stava accanto.
prova_aiuti(
	'un commento fino a fine riga',
	"codice \naltro",
	senza_commenti( "codice // una nota\naltro" )
);
prova_aiuti(
	'anche in fondo a una riga di codice',
	"const a = 1; \n",
	senza_commenti( "const a = 1; // perche si\n" )
);

echo "\nQuello che NON deve sparire\n";

/*
 * IL CASO CHE HA ROTTO TUTTO.
 *
 * `image/*` dentro a una stringa non e' l'inizio di un commento. Con la
 * versione vecchia spariva da qui fino al primo `*` seguito da barra, che in
 * quel file stava 34 righe piu' giu'.
 */
prova_aiuti(
	'una barra-asterisco dentro a una stringa a virgolette doppie',
	'accept="image/*" allowedTypes',
	senza_commenti( 'accept="image/*" allowedTypes' )
);
prova_aiuti(
	'e a virgolette singole',
	"glob( '/src/blocks/*' ); poi",
	senza_commenti( "glob( '/src/blocks/*' ); poi" )
);
prova_aiuti(
	'e dentro a un testo fra apici inversi',
	'`percorso/*`; resta',
	senza_commenti( '`percorso/*`; resta' )
);
prova_aiuti(
	'due barre dentro a una stringa non sono un commento',
	"const u = 'https://esempio.it/'; dopo",
	senza_commenti( "const u = 'https://esempio.it/'; dopo" )
);
prova_aiuti(
	'una virgoletta scappata non chiude la stringa',
	"'un\\'altra/*cosa*/'; dopo",
	senza_commenti( "'un\\'altra/*cosa*/'; dopo" )
);

echo "\nIl caso vero, sul file vero\n";

/*
 * Non basta una stringa inventata: si guarda il file che aveva il difetto, e
 * si controlla che le tre scritte che sparivano adesso ci siano.
 */
$immagine = senza_commenti(
	(string) file_get_contents( dirname( __DIR__ ) . '/src/blocks/image/edit.js' )
);

prova_aiuti( 'il titolo del segnaposto si vede', true, str_contains( $immagine, 'quattroemme Image' ) );
prova_aiuti( 'le istruzioni si vedono', true, str_contains( $immagine, 'Drag a file here' ) );
prova_aiuti( 'il pulsante Sostituisci si vede', true, str_contains( $immagine, "'Replace'" ) );

/*
 * E il contrario: un commento vero in quello stesso file deve essere sparito.
 * Senza questa meta', una funzione che non toglie niente passerebbe.
 */
prova_aiuti(
	'ma i commenti veri sono spariti lo stesso',
	false,
	str_contains( $immagine, 'Resa nell editor del blocco immagine' )
		|| str_contains( $immagine, '@package EmmeBlocks' )
);

echo "\nQuello che ancora non sa fare, dichiarato\n";

/*
 * Gli heredoc del PHP non sono riconosciuti come stringhe. Finche' non ce
 * n'e' nessuno con dentro una barra-asterisco, non e' un problema: questa
 * prova controlla che non ce ne siano, cosi' se un giorno qualcuno ne scrive
 * uno lo scopre subito invece che fra sei mesi.
 */
$sospetti = array();

foreach ( array( '/inc', '/src', '/patterns' ) as $cartella ) {
	$dentro = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( dirname( __DIR__ ) . $cartella, FilesystemIterator::SKIP_DOTS )
	);

	foreach ( $dentro as $file ) {
		if ( ! preg_match( '/\.(php|js)$/', (string) $file ) ) {
			continue;
		}

		$testo = (string) file_get_contents( (string) $file );

		if ( preg_match( '/<<<[\'"]?\w+[\s\S]*?\/\*/', $testo ) ) {
			$sospetti[] = str_replace( dirname( __DIR__ ), '', (string) $file );
		}
	}
}

prova_aiuti( 'nessun heredoc con dentro una barra-asterisco', array(), $sospetti );

echo "\n=================\n";
echo "Passate: $passate   Fallite: $fallite\n";

exit( $fallite > 0 ? 1 : 0 );
