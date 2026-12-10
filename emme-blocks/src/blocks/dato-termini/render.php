<?php
/**
 * Resa sul sito dei termini dell'articolo in corso.
 *
 * «Termini» e' la parola di WordPress per le categorie, le etichette e
 * qualunque altro modo di raggruppare i contenuti. Su una scheda sono la
 * pillola: «Eventi», «Conferenze», «News».
 *
 * L'ASPETTO NON STA QUI.
 *
 * La pillola - sfondo colorato, angoli tondi, spazio interno - si fa con i
 * pannelli Sfondo, Spazio interno e Bordo, che questo blocco offre come
 * tutti gli altri. Se la disegnasse il blocco ci sarebbero due modi di fare
 * la stessa cosa, e il secondo si impara solo sbattendoci contro.
 *
 * I COLLEGAMENTI SONO SPENTI DI FABBRICA, ed e' una scelta.
 *
 * Un termine collegato porta all'archivio di quel termine - una pagina che
 * su molti siti non e' mai stata disegnata. E in una scheda che e' gia'
 * tutta un collegamento, un termine collegato e' un collegamento dentro a un
 * collegamento: rompe la scheda in silenzio. Chi vuole quegli archivi li
 * accende sapendo cosa sta accendendo.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Contenuto interno (questo blocco non ne ha).
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! \Emme\Contenuto::si_puo_mostrare( $block ?? null ) ) {
	return '';
}

$emme_quale      = \Emme\Contenuto::quale( $block ?? null );
$emme_tassonomia = (string) ( $attributes['tassonomia'] ?? 'category' );

/*
 * Una tassonomia che non esiste non si inventa. Capita per davvero: un
 * blocco impostato su «categoria prodotto» finisce, copiando una scheda, in
 * un elenco di articoli normali dove quella tassonomia non c'e'.
 *
 * E non basta che esista: deve essere **pubblica**. `taxonomy_exists()` dice
 * di si' anche per le tassonomie interne, quelle che i plugin registrano per
 * conto loro e che non si vedono da nessuna parte sul sito - WooCommerce ne
 * ha una per la visibilita' dei prodotti. `is_taxonomy_viewable()` guarda
 * `publicly_queryable`, che e' la domanda giusta.
 */
if ( ! is_taxonomy_viewable( $emme_tassonomia ) ) {
	return '';
}

$emme_termini = get_the_terms( $emme_quale, $emme_tassonomia );

// `get_the_terms()` restituisce un errore quando la tassonomia non e'
// collegata a questo tipo di contenuto, e `false` quando non ce ne sono.
if ( is_wp_error( $emme_termini ) || ! is_array( $emme_termini ) || array() === $emme_termini ) {
	return '';
}

// Quanti mostrarne: zero vuol dire tutti.
$emme_quanti = (int) ( $attributes['quanti'] ?? 0 );

if ( $emme_quanti > 0 ) {
	$emme_termini = array_slice( $emme_termini, 0, $emme_quanti );
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_collegati = ! empty( $attributes['collegati'] );
$emme_pezzi     = array();

foreach ( $emme_termini as $emme_termine ) {
	$emme_nome = esc_html( $emme_termine->name );

	if ( ! $emme_collegati ) {
		$emme_pezzi[] = $emme_nome;
		continue;
	}

	$emme_dove = get_term_link( $emme_termine );

	$emme_pezzi[] = is_wp_error( $emme_dove )
		? $emme_nome
		: '<a href="' . esc_url( $emme_dove ) . '">' . $emme_nome . '</a>';
}

/*
 * IL SEPARATORE, che va protetto ma non svuotato.
 *
 * Ci si scrive dentro di tutto - una virgola, un trattino, un punto medio -
 * e qualcuno ci mette uno spazio ai lati che deve restare. `esc_html()`
 * protegge senza toccare gli spazi.
 */
$emme_separatore = esc_html( (string) ( $attributes['separatore'] ?? ', ' ) );

$emme_classi = array( 'emme-dato-termini', 'emme-dato-termini--' . sanitize_html_class( $emme_tassonomia ) );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_classi ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	implode( $emme_separatore, $emme_pezzi ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ogni pezzo e gia passato da esc_html o esc_url.
);
