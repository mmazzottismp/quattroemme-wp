<?php
/**
 * Prove del contenitore che diventa un collegamento.
 *
 * Nasce il 13/11/2026 misurando orange1.eu: le piastrelle degli otto
 * collegamenti e le schede di news hanno come tag piu' esterno un `<a>`, cioe'
 * si cliccano **tutte**, non solo la scritta dentro. Con i nostri blocchi
 * quella piastrella da 454x340 sarebbe diventata un bersaglio da 90x20.
 *
 * COSA NON SI PROVA QUI, e va detto invece di lasciarlo credere.
 *
 * `sanitize_url()` e' di WordPress e qui non c'e'. Dove manca viene sostituita
 * da una che restituisce quello che riceve: serve a far girare il resto, NON
 * e' il filtro dei protocolli. Quindi queste prove dicono che target, rel e
 * il caso vuoto sono giusti; **non** dicono niente su cosa succede a un
 * indirizzo che comincia per `javascript:`. Quello lo filtra WordPress, ed e'
 * provato da loro.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once __DIR__ . '/aiuti.php';

if ( ! function_exists( 'sanitize_url' ) ) {
	/**
	 * Sostituta minima: NON filtra i protocolli. Vedi la nota qui sopra.
	 *
	 * @param string $url Indirizzo.
	 * @return string Lo stesso indirizzo.
	 */
	function sanitize_url( $url ) { // phpcs:ignore WordPress.NamingConventions
		return (string) $url;
	}
}

require_once dirname( __DIR__ ) . '/inc/Collegamento.php';

use Emme\Collegamento;

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_coll( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nIl contenitore che e' un collegamento\n";
echo "=====================================\n";

echo "\nGli attributi che si calcolano\n";

prova_coll(
	'senza indirizzo non esce niente',
	array(),
	Collegamento::attributi( '' )
);
prova_coll(
	'e nemmeno con dei soli spazi',
	array(),
	Collegamento::attributi( '   ' )
);
prova_coll(
	'un indirizzo da solo e un indirizzo da solo',
	array( 'href' => 'https://esempio.it/pagina/' ),
	Collegamento::attributi( 'https://esempio.it/pagina/' )
);
prova_coll(
	'gli spazi attorno si tolgono',
	array( 'href' => 'https://esempio.it/' ),
	Collegamento::attributi( '  https://esempio.it/  ' )
);

/*
 * LE DUE PAROLE DEL REL SERVONO A COSE DIVERSE e vanno tutte e due.
 *
 * `noopener` impedisce alla pagina che si apre di toccare quella di partenza;
 * `noreferrer` non le dice da dove si arriva. Dimenticarne una non si vede.
 */
prova_coll(
	'aprire in una scheda nuova si porta dietro tutte e due le protezioni',
	array(
		'href'   => 'https://esempio.it/',
		'target' => '_blank',
		'rel'    => 'noopener noreferrer',
	),
	Collegamento::attributi( 'https://esempio.it/', true )
);
prova_coll(
	'il nofollow da solo non apre nessuna scheda',
	array(
		'href' => 'https://esempio.it/',
		'rel'  => 'nofollow',
	),
	Collegamento::attributi( 'https://esempio.it/', false, true )
);
prova_coll(
	'e messi insieme stanno tutti nello stesso rel',
	array(
		'href'   => 'https://esempio.it/',
		'target' => '_blank',
		'rel'    => 'noopener noreferrer nofollow',
	),
	Collegamento::attributi( 'https://esempio.it/', true, true )
);

/*
 * LA PROTEZIONE SI METTE UNA VOLTA SOLA.
 *
 * `get_block_wrapper_attributes()` passa ogni valore da `esc_attr()` - letto
 * in wp-includes/class-wp-block-supports.php. Se qui si usasse `esc_url()`,
 * che codifica gia' per l'HTML, la `&` diventerebbe `&#038;` e poi
 * `&amp;#038;`: un indirizzo con un parametro in query si rompe, e si rompe
 * in silenzio.
 *
 * Questa prova guarda che l'indirizzo esca **non codificato**.
 */
prova_coll(
	'l indirizzo esce senza codifica HTML, che la mette chi stampa',
	'https://esempio.it/?a=1&b=2',
	Collegamento::attributi( 'https://esempio.it/?a=1&b=2' )['href']
);
prova_coll(
	'quindi dentro non c e nessuna entita',
	false,
	str_contains( Collegamento::attributi( 'https://esempio.it/?a=1&b=2' )['href'], '&#' )
);

echo "\nIl tag del contenitore\n";

$render = senza_commenti( (string) file_get_contents( dirname( __DIR__ ) . '/src/blocks/container/render.php' ) );
$edit   = senza_commenti( (string) file_get_contents( dirname( __DIR__ ) . '/src/blocks/container/edit.js' ) );

prova_coll( 'il collegamento e fra i tag ammessi sul sito', true, str_contains( $render, "'nav', 'a'" ) );
prova_coll( 'e anche nell editor', true, str_contains( $edit, "value: 'a'" ) );
prova_coll( 'e il render chiama la classe condivisa', true, str_contains( $render, 'Collegamento::attributi' ) );

/*
 * UN `<a>` SENZA INDIRIZZO NON E' UN COLLEGAMENTO.
 *
 * Non si raggiunge col tabulatore e un lettore di schermo non lo annuncia:
 * e' un `div` travestito, e tanto vale che sia un `div`. Succede a chi
 * sceglie il tag a mano e poi non scrive l'indirizzo.
 */
prova_coll( 'un collegamento senza indirizzo torna un div', true, str_contains( $render, "\$emme_tag = 'div';" ) );

$json = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/src/blocks/container/block.json' ), true );

prova_coll( 'l indirizzo e un attributo del blocco', true, isset( $json['attributes']['href'] ) );
prova_coll( 'la scheda nuova pure', true, isset( $json['attributes']['apriNuovaScheda'] ) );
prova_coll( 'e il nofollow pure', true, isset( $json['attributes']['nofollow'] ) );

/*
 * I NOMI SONO QUELLI DEL BLOCCO IMMAGINE, non quelli del pulsante.
 *
 * L'immagine usa gia' href/apriNuovaScheda/nofollow per la stessa cosa; il
 * pulsante usa `url`, ma nell'immagine `url` vuol dire il file. Fra i due si
 * sceglie quello che non e' ambiguo.
 */
$img = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/src/blocks/image/block.json' ), true );

prova_coll(
	'e sono gli stessi nomi che usa gia l immagine',
	array( 'href', 'apriNuovaScheda', 'nofollow' ),
	array_values( array_intersect( array( 'href', 'apriNuovaScheda', 'nofollow' ), array_keys( $img['attributes'] ) ) )
);

echo "\n=================\n";
echo "Passate: $passate   Fallite: $fallite\n";

exit( $fallite > 0 ? 1 : 0 );
