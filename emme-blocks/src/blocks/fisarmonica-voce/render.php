<?php
/**
 * Resa sul sito di una riga della fisarmonica.
 *
 * E' un `<details>` con dentro un `<summary>`: l'elemento che il browser ha
 * per questa cosa esatta. Si apre al clic e con Invio, si chiude con Esc, si
 * fa trovare da Ctrl+F anche da chiusa, e dice da sola a un lettore di
 * schermo se e' aperta o no. Niente di tutto questo e' codice nostro.
 *
 * **Una alla volta** si ottiene con l'attributo `name`: i `<details>` che
 * hanno lo stesso nome si comportano come i pulsanti di una scelta singola -
 * aprendone uno si chiude quello di prima. Lo fa il browser. Dove non e'
 * ancora supportato restano semplicemente aperti piu' di uno, che e' il
 * ripiego giusto: si legge tutto.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Il contenuto della riga, gia' reso.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// La fisarmonica in cui sta: arriva dal blocco genitore come «contesto».
// Fuori da una fisarmonica una riga non si disegna: sarebbe un pezzo di
// interfaccia senza il suo gruppo.
$emme_gruppo = isset( $block->context['emme/fisarmonica'] ) ? (string) $block->context['emme/fisarmonica'] : '';

if ( '' === $emme_gruppo ) {
	return '';
}

$emme_titolo = (string) ( $attributes['titolo'] ?? '' );

// Una riga senza domanda non si apre nemmeno: il `<summary>` sarebbe vuoto e
// non ci sarebbe niente da cliccare.
if ( '' === trim( wp_strip_all_tags( $emme_titolo ) ) ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_classi = array( 'emme-fis__voce' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

$emme_extra = array( 'class' => implode( ' ', $emme_classi ) );

// «Una alla volta»: lo decide il gruppo, e si realizza con il nome.
if ( ! empty( $block->context['emme/fisarmonicaUno'] ) ) {
	$emme_extra['name'] = 'emme-fis-' . $emme_gruppo;
}

if ( ! empty( $attributes['aperta'] ) ) {
	$emme_extra['open'] = 'open';
}

// --- ancoraggio allo scorrimento ---------------------------------------------
$emme_extra = \Emme\Ancoraggio::segna( $emme_style, $emme_extra );

printf(
	'%4$s<details %1$s><summary class="emme-fis__testa">%2$s<span class="emme-fis__segno" aria-hidden="true"></span></summary><div class="emme-fis__corpo">%3$s</div></details>%5$s',
	get_block_wrapper_attributes( $emme_extra ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	wp_kses(
		$emme_titolo,
		array(
			'strong' => array(),
			'em'     => array(),
			'b'      => array(),
			'i'      => array(),
			'br'     => array(),
		)
	),
	$content, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
	\Emme\Ancoraggio::apri( $emme_style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	\Emme\Ancoraggio::chiudi( $emme_style ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
);
