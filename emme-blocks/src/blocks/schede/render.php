<?php
/**
 * Resa sul sito delle schede quattroemme.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * NIENTE JAVASCRIPT. «Una sola fra tante» il browser lo sa gia' fare, e si
 * chiama gruppo di pulsanti di scelta: ogni linguetta e' un
 * `<input type="radio">` nascosto piu' la sua etichetta, tutti con lo stesso
 * `name`. Da li' arrivano gratis una sola scheda aperta alla volta, le frecce
 * che spostano da una linguetta all'altra - che e' proprio quello che le
 * linee guida chiedono alle schede - e lo stato annunciato a chi usa un
 * lettore di schermo.
 *
 * Questo blocco non disegna quasi niente: tiene insieme le voci e decide
 * l'aspetto comune. Le linguette e i pannelli li scrive ogni voce.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Le voci, gia' rese.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Senza voci dentro non c'e' niente da tenere insieme.
if ( '' === trim( $content ) ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_aspetto = (string) ( $attributes['aspetto'] ?? 'linguette' );

if ( ! in_array( $emme_aspetto, array( 'linguette', 'pillole', 'sottolineate' ), true ) ) {
	$emme_aspetto = 'linguette';
}

$emme_allinea = (string) ( $attributes['allineamento'] ?? 'sinistra' );

if ( ! in_array( $emme_allinea, array( 'sinistra', 'centro', 'destra', 'distese' ), true ) ) {
	$emme_allinea = 'sinistra';
}

$emme_classi = array( 'emme-sch', 'emme-sch--' . $emme_aspetto, 'emme-sch--' . $emme_allinea );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

// --- lo sfondo animato e il velo -----------------------------------------------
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

$emme_extra = array( 'class' => implode( ' ', $emme_classi ) );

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

/*
 * Il gruppo si annuncia per quello che e'.
 *
 * Chi usa un lettore di schermo sente «gruppo di pulsanti di scelta»: dirgli
 * di che gruppo si tratta e' la differenza fra sapere dove si e' e non
 * saperlo. Non si usa il ruolo «tablist» delle linee guida ARIA perche'
 * quello vuole del JavaScript per funzionare davvero, e qui di JavaScript non
 * ce n'e'.
 */
$emme_extra['role']       = 'group';
$emme_extra['aria-label'] = __( 'Tabs', 'emme-blocks' );

printf(
	'%4$s<div %1$s>%3$s%2$s</div>%5$s',
	get_block_wrapper_attributes( $emme_extra ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$content, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
	$emme_tela, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- il nome del disegno e gia passato da Sfondi::valida e da esc_attr.
	\Emme\Ancoraggio::apri( $emme_style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	\Emme\Ancoraggio::chiudi( $emme_style ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
);
