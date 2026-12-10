<?php
/**
 * Resa sul sito della fisarmonica quattroemme.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * NIENTE JAVASCRIPT, e non per bravura: le righe sono gli elementi
 * `<details>` del browser, che si aprono e si chiudono da soli, rispondono
 * alla tastiera, si lasciano cercare con Ctrl+F anche da chiuse e dicono a
 * un lettore di schermo se sono aperte. Scrivere tutto questo a mano e'
 * possibile, e chi lo fa ne sbaglia sempre un pezzo.
 *
 * Questo blocco non disegna quasi niente: tiene insieme le righe, decide
 * l'aspetto comune e dice se ne puo' restare aperta una sola. E' la
 * differenza con `core/details`, che e' una riga e basta: con quello, «una
 * alla volta» si ottiene scrivendo a mano lo stesso nome su ogni elemento, e
 * l'aspetto si rifa' riga per riga.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Le righe, gia' rese.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Senza righe dentro non c'e' niente da tenere insieme.
if ( '' === trim( $content ) ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_segno = (string) ( $attributes['segno'] ?? 'piu' );

if ( ! in_array( $emme_segno, array( 'piu', 'freccia', 'nessuno' ), true ) ) {
	$emme_segno = 'piu';
}

$emme_classi = array( 'emme-fis', 'emme-fis--segno-' . $emme_segno );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

if ( ! empty( $attributes['segnoASinistra'] ) ) {
	$emme_classi[] = 'emme-fis--segno-a-sinistra';
}

// --- lo sfondo animato e il velo -----------------------------------------------
//
// Una tela dietro al contenuto, disegnata dalla scheda grafica, e sopra di
// lei il velo colorato che tiene leggibile quello che ci sta sopra.
// L'impalcatura e' in src/styles/, condivisa con gli altri blocchi che la
// sanno disegnare.
$emme_sfondo = $emme_style['background']['animato']['tipo'] ?? '';
$emme_tela   = '';

if ( \Emme\Sfondi::valida( $emme_sfondo ) ) {
	$emme_classi[] = 'emme-has-sfondo';

	$emme_tela = sprintf(
		'<canvas class="emme-sfondo-animato" data-emme-sfondo="%s" aria-hidden="true"></canvas>',
		esc_attr( $emme_sfondo )
	);

	\Emme\Css\Output::use_sfondo();
}

if ( ! empty( $emme_style['background']['overlay'] ) ) {
	$emme_classi[] = 'emme-has-overlay';
}

/*
 * Il tempo di apertura di una riga.
 *
 * Viaggia come variabile CSS perche' il foglio di stile lo usa in due punti:
 * l'altezza della risposta che cresce e il segno che gira. Un numero solo in
 * due posti si scrive una volta sola.
 *
 * Il gemello in JavaScript e' `tempoFisarmonica` in comune.js: stessi limiti,
 * perche' un valore che l'editor accetta e il sito rifiuta e' un difetto che
 * si vede solo sul sito.
 */
$emme_tempo = (int) round( (float) ( $attributes['tempo'] ?? 250 ) );
$emme_tempo = max( 0, min( 1000, $emme_tempo ) );

$emme_extra = array(
	'class' => implode( ' ', $emme_classi ),
	'style' => '--emme-fis-tempo:' . $emme_tempo . 'ms',
);

// --- animazione di comparsa ---------------------------------------------------
$emme_anim = $emme_style['animation']['type'] ?? '';

if ( \Emme\Animazioni::valida( $emme_anim ) ) {
	$emme_extra['data-emme-anim'] = $emme_anim;

	if ( isset( $emme_style['animation']['once'] ) && false === $emme_style['animation']['once'] ) {
		$emme_extra['data-emme-anim-once'] = '0';
	}

	\Emme\Css\Output::use_animations();
}

// --- ancoraggio allo scorrimento ---------------------------------------------
$emme_extra = \Emme\Ancoraggio::segna( $emme_style, $emme_extra );

printf(
	'%4$s<div %1$s>%3$s%2$s</div>%5$s',
	get_block_wrapper_attributes( $emme_extra ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$content, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
	$emme_tela, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- il nome del disegno e gia passato da Sfondi::valida e da esc_attr.
	\Emme\Ancoraggio::apri( $emme_style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	\Emme\Ancoraggio::chiudi( $emme_style ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
);
