<?php
/**
 * Resa sul sito del contatore quattroemme.
 *
 * IL NUMERO FINALE E' GIA' QUI.
 *
 * Non si scrive il numero di partenza lasciando allo script il compito di
 * arrivare a quello vero: se lo script non arriva - non si carica, il
 * browser e' vecchio, qualcuno ha spento il JavaScript - resterebbe in
 * pagina uno zero che mente. Si scrive il **dato giusto**, e lo script fa
 * salire il numero fino a lui.
 *
 * I separatori delle migliaia e dei decimali viaggiano negli attributi: sono
 * quelli della lingua del sito, e lo script deve scrivere i numeri in mezzo
 * esattamente come il PHP ha scritto quello finale. Vedi inc/Contatore.php.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Non usato: il blocco non ha blocchi dentro.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

// I numeri, riportati dentro a limiti che hanno senso.
$emme_da       = (float) ( $attributes['da'] ?? 0 );
$emme_a        = (float) ( $attributes['a'] ?? 0 );
$emme_durata   = (int) round( (float) ( $attributes['durata'] ?? 1200 ) );
$emme_durata   = max( 0, min( 10000, $emme_durata ) );
$emme_decimali = (int) round( (float) ( $attributes['decimali'] ?? 0 ) );
$emme_decimali = max( 0, min( \Emme\Contatore::DECIMALI_MASSIMI, $emme_decimali ) );

[ $emme_migliaia, $emme_virgola ] = \Emme\Contatore::separatori();

$emme_classi = array( 'emme-cont' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

$emme_extra = array(
	'class'                   => implode( ' ', $emme_classi ),
	'data-emme-cont'          => '1',
	'data-emme-cont-da'       => (string) $emme_da,
	'data-emme-cont-a'        => (string) $emme_a,
	'data-emme-cont-durata'   => (string) $emme_durata,
	'data-emme-cont-dec'      => (string) $emme_decimali,
	'data-emme-cont-mille'    => $emme_migliaia,
	'data-emme-cont-virgola'  => $emme_virgola,
);

\Emme\Css\Output::use_contatore();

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

$emme_prima = (string) ( $attributes['prima'] ?? '' );
$emme_dopo  = (string) ( $attributes['dopo'] ?? '' );

printf(
	'%5$s<div %1$s>%2$s<span class="emme-cont__numero">%3$s</span>%4$s</div>%6$s',
	get_block_wrapper_attributes( $emme_extra ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	'' !== $emme_prima ? '<span class="emme-cont__prima">' . esc_html( $emme_prima ) . '</span>' : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia passato da esc_html.
	esc_html( \Emme\Contatore::scrivi( $emme_a, $emme_decimali, $emme_migliaia, $emme_virgola ) ),
	'' !== $emme_dopo ? '<span class="emme-cont__dopo">' . esc_html( $emme_dopo ) . '</span>' : '', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia passato da esc_html.
	\Emme\Ancoraggio::apri( $emme_style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	\Emme\Ancoraggio::chiudi( $emme_style ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
);
