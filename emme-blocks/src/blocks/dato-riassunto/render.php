<?php
/**
 * Resa sul sito del riassunto dell'articolo in corso.
 *
 * DUE SORGENTI, E LA PRIMA VINCE.
 *
 * Se qualcuno ha scritto un riassunto a mano - il campo «Riassunto» nella
 * colonna di destra dell'editor - si usa quello, intero, senza tagliarlo:
 * l'ha scritto apposta di quella lunghezza. Se non c'e', si prende l'inizio
 * del testo e si taglia.
 *
 * `wp_trim_words()` taglia **a parola intera** e aggiunge i puntini. Tagliare
 * a carattere spezza le parole a meta', e si vede.
 *
 * IL TESTO SI RIPULISCE SEMPRE.
 *
 * L'inizio di un articolo e' pieno di markup - grassetti, collegamenti, il
 * markup dei blocchi - e in una scheda non ci va. `wp_strip_all_tags()` lo
 * toglie, e `strip_shortcodes()` toglie le scorciatoie che altrimenti
 * resterebbero scritte come parentesi quadre in mezzo alla frase.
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

/*
 * UN ARTICOLO CHIUSO DA PASSWORD NON LASCIA USCIRE IL SUO TESTO.
 *
 * Questo blocco non passa da `get_the_excerpt()`, che la password la guarda
 * da sola, ma legge `post_excerpt` e - quando e' vuoto - `post_content`
 * **grezzi** dall'oggetto dell'articolo. Li' dentro non c'e' nessuna
 * protezione: senza questa riga, di un articolo protetto uscirebbero le
 * prime venticinque parole del testo.
 */
if ( \Emme\Contenuto::protetto( $block ?? null ) ) {
	return '';
}

$emme_quale    = \Emme\Contenuto::quale( $block ?? null );
$emme_articolo = get_post( $emme_quale );

if ( ! $emme_articolo instanceof WP_Post ) {
	return '';
}

$emme_parole = (int) ( $attributes['parole'] ?? 25 );

if ( $emme_parole < 1 ) {
	$emme_parole = 25;
}

$emme_scritto = trim( (string) $emme_articolo->post_excerpt );

if ( '' !== $emme_scritto ) {
	// Scritto a mano: si usa com'e'. Chi l'ha scritto sapeva quanto lungo.
	$emme_testo = wp_strip_all_tags( $emme_scritto );
} else {
	/*
	 * Preso dal testo. L'ordine conta: prima si tolgono le scorciatoie -
	 * che possono contenere del markup - poi i tag, e solo alla fine si
	 * taglia. Tagliando per primo si potrebbe spezzare un tag a meta'.
	 */
	$emme_testo = strip_shortcodes( (string) $emme_articolo->post_content );
	$emme_testo = excerpt_remove_blocks( $emme_testo );
	$emme_testo = wp_strip_all_tags( $emme_testo );
	$emme_testo = wp_trim_words( $emme_testo, $emme_parole, '…' );
}

$emme_testo = trim( $emme_testo );

if ( '' === $emme_testo ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_classi = array( 'emme-dato-riassunto' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

/*
 * IL «CONTINUA A LEGGERE», spento finche' non si scrive cosa deve dire.
 *
 * Non ha un testo di fabbrica apposta: un collegamento che dice sempre la
 * stessa cosa, ripetuto trenta volte in un elenco, e' quello che chi usa un
 * lettore di schermo si ritrova letto trenta volte uguale. Chi lo accende
 * sceglie le parole, e cosi' ci pensa.
 */
$emme_oltre = trim( (string) ( $attributes['oltre'] ?? '' ) );
$emme_coda  = '';

if ( '' !== $emme_oltre ) {
	$emme_dove = get_permalink( $emme_quale );

	if ( is_string( $emme_dove ) && '' !== $emme_dove ) {
		$emme_coda = sprintf(
			'<a class="emme-dato-riassunto__oltre" href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( $emme_dove ),
			/* translators: %1$s: what the link says, %2$s: the title of the article. */
			esc_attr( sprintf( __( '%1$s: %2$s', 'emme-blocks' ), $emme_oltre, get_the_title( $emme_quale ) ) ),
			esc_html( $emme_oltre )
		);
	}
}

printf(
	'<div %1$s><p>%2$s</p>%3$s</div>',
	get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_classi ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	esc_html( $emme_testo ),
	$emme_coda // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- composto qui sopra con esc_url, esc_attr ed esc_html.
);
