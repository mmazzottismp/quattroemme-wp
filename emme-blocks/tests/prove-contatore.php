<?php
/**
 * Le prove del contatore quattroemme.
 *
 * Due cose si guardano qui, e sono le due che si romperebbero in silenzio.
 *
 * LA PRIMA: il numero finale e' gia' scritto in pagina. Se lo script non
 * arriva si vede il dato giusto, fermo. Scrivere il numero di PARTENZA e
 * lasciare allo script il compito di arrivare a quello vero vorrebbe dire
 * lasciare uno zero che mente su ogni sito dove il JavaScript non parte.
 *
 * LA SECONDA: il numero lo scrivono in DUE - il PHP quello finale, lo script
 * quelli in mezzo - e se non lo scrivono allo stesso modo l'ultimo passo del
 * conteggio si vede come uno scatto. La tabella dei casi qui sotto e' la
 * stessa che controlla `prove-contatore.mjs` sull'altra meta'.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once __DIR__ . '/aiuti.php';
require_once dirname( __DIR__ ) . '/inc/Contatore.php';

use Emme\Contatore;

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_contatore( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nProve del contatore quattroemme\n===============================\n";

$plugin = dirname( __DIR__ );
$render = senza_commenti( (string) @file_get_contents( $plugin . '/src/blocks/contatore/render.php' ) );
$script = senza_commenti( (string) @file_get_contents( $plugin . '/shared/contatore.js' ) );
$edit   = senza_commenti( (string) @file_get_contents( $plugin . '/src/blocks/contatore/edit.js' ) );
$foglio = senza_commenti( (string) @file_get_contents( $plugin . '/src/blocks/contatore/style.scss' ) );

echo "\nI numeri scritti dalle due meta\n";

/*
 * La tabella: numero, decimali, e come si scrive con i separatori italiani.
 * La stessa sta in prove-contatore.mjs. Se una delle due meta' cambia idea,
 * una delle due prove diventa rossa.
 */
$casi = array(
	array( 0.0, 0, '0' ),
	array( 7.0, 0, '7' ),
	array( 999.0, 0, '999' ),
	array( 1000.0, 0, '1.000' ),
	array( 1234567.0, 0, '1.234.567' ),
	array( 1234.5, 1, '1.234,5' ),
	array( 0.125, 3, '0,125' ),
	array( -2500.0, 0, '-2.500' ),
	array( -0.5, 1, '-0,5' ),
	array( 12.0, 2, '12,00' ),
);

$diversi = array();

foreach ( $casi as [ $valore, $decimali, $atteso ] ) {
	$scritto = Contatore::scrivi( $valore, $decimali, '.', ',' );

	if ( $scritto !== $atteso ) {
		$diversi[] = $valore . ' con ' . $decimali . ' decimali: ' . $scritto . ' invece di ' . $atteso;
	}
}

prova_contatore( 'il PHP scrive i numeri come ci si aspetta', array(), $diversi );

// Oltre le tre cifre dopo la virgola non si va: un numero cosi' non si legge
// piu' a colpo d'occhio, ed e' tutto quello che un contatore deve fare.
prova_contatore( 'i decimali hanno un tetto', '0,125', Contatore::scrivi( 0.125, 9, '.', ',' ) );

echo "\nIl numero finale e gia in pagina\n";

prova_contatore( 'si scrive il valore di arrivo', true, str_contains( $render, 'Contatore::scrivi( $emme_a,' ) );
prova_contatore( 'e non quello di partenza', false, str_contains( $render, 'Contatore::scrivi( $emme_da,' ) );

// I separatori viaggiano fino allo script: deve scrivere i numeri in mezzo
// esattamente come il PHP ha scritto quello finale.
prova_contatore( 'i separatori arrivano allo script', true, str_contains( $render, 'data-emme-cont-mille' ) && str_contains( $render, 'data-emme-cont-virgola' ) );
prova_contatore( 'e sono quelli della lingua del sito', true, str_contains( senza_commenti( (string) file_get_contents( $plugin . '/inc/Contatore.php' ) ), 'number_format' ) );

echo "\nLo script si comporta\n";

prova_contatore( 'conta quando il blocco si vede', true, str_contains( $script, 'IntersectionObserver' ) );
prova_contatore( 'e una volta sola', true, str_contains( $script, 'osservatore.unobserve( voce.target )' ) );
prova_contatore( 'chi vuole meno movimento tiene il numero fermo', true, str_contains( $script, "'(prefers-reduced-motion: reduce)'" ) );

// Senza l'osservatore si conta subito: meglio un conteggio che parte fuori
// dallo schermo che un numero che non sale mai.
prova_contatore( 'senza osservatore si conta lo stesso', true, str_contains( $script, "typeof window.IntersectionObserver !== 'function'" ) );

// La curva: parte svelta e rallenta, come una comparsa.
prova_contatore( 'la curva rallenta in fondo', true, str_contains( $script, 'Math.pow( 1 - quota, 3 )' ) );

echo "\nLe cifre non ballano\n";

/*
 * Mentre il numero sale cambiano tutte le cifre, e in quasi tutti i
 * caratteri hanno larghezze diverse: senza le cifre a larghezza fissa il
 * contatore si allarga e si stringe a ogni fotogramma, e quello che gli sta
 * intorno balla.
 */
prova_contatore( 'le cifre sono a larghezza fissa', true, str_contains( $foglio, 'font-variant-numeric: tabular-nums' ) );
/*
 * L'INTENTO E' LO STESSO, IL MODO E' CAMBIATO.
 *
 * Fino al 19/11/2026 la base si otteneva con `align-items: baseline` su un
 * contenitore flex. Quel flex pero' rendeva muto il `text-align` del
 * pannello Tipografia - su un flex comanda `justify-content` - e il numero
 * restava a sinistra anche quando il pannello diceva «centrato».
 *
 * Adesso il numero e quello che lo accompagna sono elementi in linea, che
 * sulla base ci stanno per natura. Quindi la prova non cerca piu' la riga
 * che chiedeva la base: cerca che NON ci sia il flex, che e' la cosa che
 * rompeva l'allineamento.
 */
prova_contatore( 'il numero non sta in un contenitore flex', false, str_contains( $foglio, 'display: flex' ) );
prova_contatore( 'e nessuno decide piu l allineamento al posto di text-align', false, str_contains( $foglio, 'justify-content' ) );

echo "\nNell editor il numero sta fermo\n";

prova_contatore( 'nell editor non si conta', false, str_contains( $edit, 'requestAnimationFrame' ) );
prova_contatore( 'e il pannello lo dice', true, str_contains( $edit, 'stands still on its final value' ) );

echo "\nQuello che arriva dalla pagina si controlla\n";

prova_contatore( 'la durata ha un tetto', true, str_contains( $render, 'min( 10000, $emme_durata )' ) );
prova_contatore( 'i decimali pure', true, str_contains( $render, 'Contatore::DECIMALI_MASSIMI' ) );
prova_contatore( 'quello che sta prima passa da esc_html', true, str_contains( $render, 'esc_html( $emme_prima )' ) );
prova_contatore( 'e quello che sta dopo anche', true, str_contains( $render, 'esc_html( $emme_dopo )' ) );

echo "\n===============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
