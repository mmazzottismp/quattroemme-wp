<?php
/**
 * Resa sul sito del carosello in profondita'.
 *
 * Il gemello dei limiti sta in comune.js, accanto a questo file.
 *
 * Qui non si costruisce nessun comando: frecce e pallini li fa lo script,
 * perche' senza JavaScript sarebbero comandi che non fanno niente. Le loro
 * scritte pero' partono da qui, cosi' restano traducibili.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Contenuto interno, gia' reso da WordPress.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Variabili e non costanti: questo file viene incluso una volta per ogni
// carosello della pagina, e una costante verrebbe ridichiarata dal secondo in
// poi, con un avviso di PHP a ogni visita.
$emme_limiti = array(
	'larghezza'  => array( 60, 25, 100 ),
	'passo'      => array( 62, 0, 200 ),
	'profondita' => array( 180, 0, 600 ),
	'giro'       => array( 25, 0, 60 ),
	'visibili'   => array( 2, 1, 4 ),
	'durata'     => array( 500, 150, 1500 ),
	'intervallo' => array( 5000, 2000, 12000 ),
);

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

// Se il blocco e' stato salvato prima che l'editor gli assegnasse il suo
// identificativo, se ne ricava uno dalle impostazioni. Vedi Builder::ensure_id().
$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

// Un carosello senza diapositive non si disegna.
if ( '' === trim( $content ) ) {
	return '';
}

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_classi = array( 'emme-car' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

$emme_extra = array( 'class' => implode( ' ', $emme_classi ) );

// --- le misure ---------------------------------------------------------------
// Fuori scala si torna al predefinito, come fa il generatore CSS: un valore
// assurdo e' quasi sempre un errore, e qui finirebbe in pagina.
foreach ( $emme_limiti as $emme_quale => $emme_scala ) {
	list( $emme_predefinito, $emme_minimo, $emme_massimo ) = $emme_scala;

	$emme_valore = isset( $attributes[ $emme_quale ] ) && is_numeric( $attributes[ $emme_quale ] )
		? (float) $attributes[ $emme_quale ]
		: $emme_predefinito;

	if ( $emme_valore < $emme_minimo || $emme_valore > $emme_massimo ) {
		$emme_valore = $emme_predefinito;
	}

	$emme_extra[ 'data-emme-car-' . $emme_quale ] = (string) ( 0 === fmod( $emme_valore, 1.0 ) ? (int) $emme_valore : $emme_valore );
}

$emme_extra['data-emme-car-adatta']     = empty( $attributes['adatta'] ) ? '0' : '1';
$emme_extra['data-emme-car-anello']     = empty( $attributes['anello'] ) ? '0' : '1';
$emme_extra['data-emme-car-automatico'] = empty( $attributes['automatico'] ) ? '0' : '1';

// La larghezza della diapositiva e' una variabile CSS, non un attributo: la
// legge il foglio di stile, non lo script.
$emme_extra['style'] = '--emme-car-larghezza:' . (float) $emme_extra['data-emme-car-larghezza'] . '%';

// --- le scritte dei comandi ---------------------------------------------------
// Partono da qui e non dallo script perche' qui si possono tradurre.
$emme_extra['data-emme-car-prima']       = __( 'Previous slide', 'emme-blocks' );
$emme_extra['data-emme-car-dopo']        = __( 'Next slide', 'emme-blocks' );
$emme_extra['data-emme-car-vaialla']     = __( 'Go to slide %1', 'emme-blocks' );
$emme_extra['data-emme-car-diapositiva'] = __( 'slide', 'emme-blocks' );
$emme_extra['data-emme-car-posizione']   = __( '%1 of %2', 'emme-blocks' );

// --- chi usa un lettore di schermo --------------------------------------------
$emme_extra['role']                 = 'group';
$emme_extra['aria-roledescription'] = __( 'carousel', 'emme-blocks' );

$emme_etichetta = isset( $attributes['etichetta'] ) ? trim( wp_strip_all_tags( (string) $attributes['etichetta'] ) ) : '';

if ( '' !== $emme_etichetta ) {
	$emme_extra['aria-label'] = $emme_etichetta;
}

// --- animazione di comparsa ---------------------------------------------------
$emme_anim = $emme_style['animation']['type'] ?? '';

if ( \Emme\Animazioni::valida( $emme_anim ) ) {
	$emme_extra['data-emme-anim'] = $emme_anim;

	if ( isset( $emme_style['animation']['once'] ) && false === $emme_style['animation']['once'] ) {
		$emme_extra['data-emme-anim-once'] = '0';
	}

	\Emme\Css\Output::use_animations();
}

\Emme\Css\Output::use_carosello();

// --- ancoraggio allo scorrimento ---------------------------------------------
$emme_extra   = \Emme\Ancoraggio::segna( $emme_style, $emme_extra );
$emme_wrapper = get_block_wrapper_attributes( $emme_extra );

echo \Emme\Ancoraggio::apri( $emme_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.

printf(
	'<div %1$s><div class="emme-car-pista">%2$s</div></div>',
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
);

echo \Emme\Ancoraggio::chiudi( $emme_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
