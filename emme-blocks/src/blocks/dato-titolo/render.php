<?php
/**
 * Resa sul sito del titolo dell'articolo in corso.
 *
 * NON E' IL NOSTRO BLOCCO TITOLO.
 *
 * Quello disegna un testo che qualcuno ha scritto a mano. Questo disegna il
 * titolo **dell'articolo che si sta disegnando adesso**, e quale sia non lo
 * decide il blocco: glielo dice WordPress con il contesto. Dentro a un
 * elenco cambia a ogni giro; nello stampo dell'articolo singolo e' quello
 * che si sta leggendo; in una pagina qualunque non c'e', e allora il blocco
 * non disegna niente.
 *
 * L'aspetto invece e' lo stesso del titolo normale - le sei forme dichiarate
 * dal tema - perche' una scheda di un elenco deve poter avere lo stesso
 * titolo di una scheda scritta a mano. Stessa classe, stesso foglio.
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

$emme_quale = \Emme\Contenuto::quale( $block ?? null );

// Nessun articolo da disegnare: non si indovina e non si lascia un buco con
// dentro una parola a caso. Vedi inc/Contenuto.php.
if ( ! \Emme\Contenuto::si_puo_mostrare( $block ?? null ) ) {
	return '';
}

$emme_testo = get_the_title( $emme_quale );

/*
 * Un articolo senza titolo esiste: WordPress lo permette, e in elenco
 * diventa una riga vuota alta quanto un titolo. Meglio niente.
 *
 * `wp_strip_all_tags` perche' il titolo puo' contenere del markup: si
 * controlla che ci sia del testo vero, non che la stringa non sia vuota.
 */
if ( '' === trim( wp_strip_all_tags( $emme_testo ) ) ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_aspetto      = \Emme\Titoli::aspetto( (string) ( $attributes['aspetto'] ?? '' ) );
$emme_livello      = \Emme\Titoli::livello( (string) ( $attributes['livello'] ?? '' ) );
$emme_peso         = \Emme\Titoli::peso( (string) ( $attributes['peso'] ?? '' ) );
$emme_allineamento = (string) ( $attributes['allineamento'] ?? '' );

if ( ! in_array( $emme_allineamento, array( 'left', 'center', 'right' ), true ) ) {
	$emme_allineamento = '';
}

// --- le classi: le stesse del titolo scritto a mano. Vedi comune.js ---------
$emme_classi = array( 'emme-titolo', 'emme-titolo--' . $emme_aspetto );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

if ( '' !== $emme_allineamento ) {
	$emme_classi[] = 'emme-titolo--' . $emme_allineamento;
}

if ( '' !== $emme_peso ) {
	$emme_classi[] = 'emme-titolo--peso-' . $emme_peso;
}

// Niente `Ancoraggio::segna()`: questo blocco non offre il pannello dello
// scorrimento, e un marcatore per un comando che non c'e' sarebbe codice
// che non serve a nessuno. Vedi la nota in edit.js.
$emme_wrapper = get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_classi ) ) );

/*
 * IL COLLEGAMENTO ALL'ARTICOLO.
 *
 * Acceso di fabbrica, e non e' un capriccio: in un elenco il titolo e' la
 * cosa che si clicca. Si spegne dove la scheda intera e' gia' un
 * collegamento - il contenitore con il suo indirizzo - perche' li' un
 * collegamento dentro a un collegamento rompe la scheda in silenzio.
 *
 * L'indirizzo non passa da `Collegamento::attributi()`: `get_permalink()`
 * restituisce un indirizzo del sito stesso, gia' costruito da WordPress, e
 * non ha ne' bersaglio ne' `rel` da decidere.
 */
$emme_dentro = esc_html( $emme_testo );

if ( ! empty( $attributes['collegato'] ) ) {
	$emme_indirizzo = get_permalink( $emme_quale );

	if ( is_string( $emme_indirizzo ) && '' !== $emme_indirizzo ) {
		$emme_dentro = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $emme_indirizzo ),
			esc_html( $emme_testo )
		);
	}
}

printf(
	'<%1$s %2$s>%3$s</%1$s>',
	$emme_livello, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia verificato da Titoli::livello().
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$emme_dentro // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- composto qui sopra con esc_html ed esc_url.
);
