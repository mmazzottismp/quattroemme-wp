<?php
/**
 * Resa sul sito della scheda a due facce.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * Il contenuto sono due contenitori quattroemme, cioe' le due facce: arrivano
 * gia' resi dentro $content, con tutte le loro regole. Qui si costruisce solo
 * l'impalcatura che le fa girare.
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
// scheda della pagina, e una costante dichiarata qui verrebbe ridichiarata
// dalla seconda scheda in poi, con un avviso di PHP a ogni visita.
$emme_versi    = array( 'destra', 'sinistra', 'alto', 'basso' );
$emme_inneschi = array( 'mouse', 'clic' );
$emme_effetti  = array( 'giro', 'dissolvenza' );

$emme_durata_predefinita = 700;
$emme_durata_minima      = 200;
$emme_durata_massima     = 2000;

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

// Se il blocco e' stato salvato prima che l'editor gli assegnasse il suo
// identificativo, se ne ricava uno dalle impostazioni. Vedi Builder::ensure_id().
$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

// Una scheda senza facce non si disegna: sarebbe un riquadro vuoto che si gira.
if ( '' === trim( $content ) ) {
	return '';
}

// Il blocco dichiara le sue regole: le scrive il generatore, non noi.
if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_verso   = isset( $attributes['verso'] ) && in_array( $attributes['verso'], $emme_versi, true )
	? (string) $attributes['verso']
	: 'destra';
$emme_innesco = isset( $attributes['innesco'] ) && in_array( $attributes['innesco'], $emme_inneschi, true )
	? (string) $attributes['innesco']
	: 'mouse';
$emme_effetto = isset( $attributes['effetto'] ) && in_array( $attributes['effetto'], $emme_effetti, true )
	? (string) $attributes['effetto']
	: 'giro';

// --- le classi. Vedi comune.js ----------------------------------------------
$emme_classi = array( 'emme-flip' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

$emme_classi[] = 'emme-flip--' . $emme_verso;
$emme_classi[] = 'emme-flip--' . $emme_innesco;
$emme_classi[] = 'emme-flip--' . $emme_effetto;

$emme_extra = array( 'class' => implode( ' ', $emme_classi ) );

// --- la durata ---------------------------------------------------------------
// Fuori scala si torna al valore predefinito, come fa il generatore CSS: un
// valore assurdo e' quasi sempre un errore, e qui finirebbe in pagina.
$emme_durata = isset( $attributes['durata'] ) && is_numeric( $attributes['durata'] )
	? (int) $attributes['durata']
	: $emme_durata_predefinita;

if ( $emme_durata < $emme_durata_minima || $emme_durata > $emme_durata_massima ) {
	$emme_durata = $emme_durata_predefinita;
}

if ( $emme_durata_predefinita !== $emme_durata ) {
	$emme_extra['style'] = '--emme-flip-durata:' . $emme_durata . 'ms';
}

// --- chi usa la tastiera e chi usa un lettore di schermo ---------------------
// La scheda si puo' mettere a fuoco: e' cosi' che si gira senza mouse, ed e'
// anche il modo in cui un tocco la gira sui telefoni. Un elemento che prende
// il fuoco deve pero' avere un nome, altrimenti chi ascolta sente solo
// "gruppo" e non sa cosa ha davanti.
$emme_extra['tabindex'] = '0';

$emme_etichetta = isset( $attributes['etichetta'] ) ? trim( wp_strip_all_tags( (string) $attributes['etichetta'] ) ) : '';

if ( '' !== $emme_etichetta ) {
	$emme_extra['role']       = 'group';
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

\Emme\Css\Output::use_schede();

// --- ancoraggio allo scorrimento ---------------------------------------------
$emme_extra   = \Emme\Ancoraggio::segna( $emme_style, $emme_extra );
$emme_wrapper = get_block_wrapper_attributes( $emme_extra );

echo \Emme\Ancoraggio::apri( $emme_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.

printf(
	'<div %1$s><div class="emme-flip-perno">%2$s</div></div>',
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
);

echo \Emme\Ancoraggio::chiudi( $emme_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
