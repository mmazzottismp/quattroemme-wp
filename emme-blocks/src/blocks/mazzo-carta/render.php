<?php
/**
 * Resa sul sito di una carta del mazzo quattroemme.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * LA CARTA SI SCRIVE SEMPRE, ANCHE SE E' VUOTA.
 *
 * Dove va a finire ogni carta lo dice il gruppo con una regola
 * `:nth-child()`, cioe' contando i riquadri. Una carta vuota che non
 * scrivesse niente farebbe scalare di un posto tutte quelle dopo di lei: la
 * seconda prenderebbe la posizione della prima, la terza quella della
 * seconda, e il difetto si vedrebbe solo sul sito e solo su quel mazzo.
 *
 * Una carta non sa di essere la prima, e nemmeno le serve: il posto glielo
 * assegna il gruppo. Vedi inc/Mazzo.php.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Il contenuto della carta, gia' reso.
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

$emme_classi = array( 'emme-mazzo__carta' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_classi ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
);
