<?php
/**
 * Resa sul sito del pulsante quattroemme.
 *
 * Il gemello di queste poche righe sta in comune.js, accanto a questo file:
 * l'elenco delle classi e la variabile della dimensione dell'icona devono
 * venire uguali, altrimenti l'anteprima nell'editor mente.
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

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

// Se il blocco e' stato salvato prima che l'editor gli assegnasse il suo
// identificativo, se ne ricava uno dalle impostazioni: senza, il blocco
// perderebbe tutto lo stile senza dare nessun errore. Vedi Builder::ensure_id().
$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

$emme_testo     = isset( $attributes['testo'] ) ? (string) $attributes['testo'] : '';
$emme_url       = isset( $attributes['url'] ) ? (string) $attributes['url'] : '';
$emme_icona     = isset( $attributes['icona'] ) ? (string) $attributes['icona'] : '';
$emme_posizione = isset( $attributes['posizioneIcona'] ) ? (string) $attributes['posizioneIcona'] : 'prima';
$emme_allinea   = isset( $attributes['allineamento'] ) ? (string) $attributes['allineamento'] : '';

// Un pulsante senza niente dentro non si scrive: sarebbe un buco nella pagina.
if ( '' === trim( wp_strip_all_tags( $emme_testo ) ) && '' === $emme_icona ) {
	return '';
}

if ( ! in_array( $emme_posizione, array( 'prima', 'dopo', 'sola' ), true ) ) {
	$emme_posizione = 'prima';
}

// Il blocco dichiara le sue regole: le scrive il generatore, non noi.
if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

// --- le classi del pulsante. Vedi comune.js ---------------------------------
$emme_sola_icona = '' !== $emme_icona && 'sola' === $emme_posizione;

$emme_classi = array( 'emme-button', 'wp-element-button' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

if ( $emme_sola_icona ) {
	$emme_classi[] = 'emme-button--sola-icona';
}

$emme_attributi = array( 'class="' . esc_attr( implode( ' ', $emme_classi ) ) . '"' );

// --- la misura dell'icona, come variabile CSS. Vedi comune.js ---------------
$emme_misura = \Emme\Css\Builder::clean_value( $attributes['dimensioneIcona'] ?? '' );

if ( null !== $emme_misura ) {
	$emme_attributi[] = 'style="' . esc_attr( '--emme-icona-dim:' . $emme_misura ) . '"';
}

// --- che cosa diventa il pulsante -------------------------------------------
// Con un indirizzo e' un collegamento. Senza indirizzo, ma dentro un modulo
// quattroemme, e' il pulsante che manda il modulo: il contesto arriva dal
// blocco genitore, che e' il modo con cui WordPress passa un'informazione ai
// suoi discendenti. Senza nessuno dei due e' uno span, perche' un
// collegamento che non porta da nessuna parte confonde chi naviga con la
// tastiera o con un lettore di schermo.
$emme_dentro_modulo = isset( $block->context['emme/modulo'] ) && '' !== (string) $block->context['emme/modulo'];

if ( '' !== $emme_url ) {
	$emme_tag = 'a';
} elseif ( $emme_dentro_modulo ) {
	$emme_tag = 'button';
} else {
	$emme_tag = 'span';
}

if ( 'button' === $emme_tag ) {
	$emme_attributi[] = 'type="submit"';
}

if ( 'a' === $emme_tag ) {
	$emme_attributi[] = 'href="' . esc_url( $emme_url ) . '"';

	$emme_rel = array();

	if ( ! empty( $attributes['apriNuovaScheda'] ) ) {
		$emme_attributi[] = 'target="_blank"';

		// noopener: la pagina che si apre non deve poter toccare quella di partenza.
		$emme_rel[] = 'noopener';
		$emme_rel[] = 'noreferrer';
	}

	if ( ! empty( $attributes['nofollow'] ) ) {
		$emme_rel[] = 'nofollow';
	}

	if ( array() !== $emme_rel ) {
		$emme_attributi[] = 'rel="' . esc_attr( implode( ' ', $emme_rel ) ) . '"';
	}
}

// Con la sola icona il testo non si vede: diventa il nome del pulsante per
// chi usa un lettore di schermo.
if ( $emme_sola_icona ) {
	$emme_nome = trim( wp_strip_all_tags( $emme_testo ) );

	if ( '' !== $emme_nome ) {
		$emme_attributi[] = 'aria-label="' . esc_attr( $emme_nome ) . '"';
	}
}

// --- animazione di comparsa -------------------------------------------------
$emme_anim = $emme_style['animation']['type'] ?? '';
if ( \Emme\Animazioni::valida( $emme_anim ) ) {
	$emme_attributi[] = 'data-emme-anim="' . esc_attr( $emme_anim ) . '"';

	if ( isset( $emme_style['animation']['once'] ) && false === $emme_style['animation']['once'] ) {
		$emme_attributi[] = 'data-emme-anim-once="0"';
	}

	\Emme\Css\Output::use_animations();
}

// --- quello che sta dentro --------------------------------------------------
$emme_disegno = '' !== $emme_icona ? \Emme\Icons::svg( $emme_icona, 'emme-icona emme-button__icona' ) : '';

$emme_dentro = '';

if ( 'dopo' !== $emme_posizione ) {
	$emme_dentro .= $emme_disegno;
}

if ( ! $emme_sola_icona ) {
	$emme_dentro .= '<span class="emme-button__testo">' . wp_kses_post( $emme_testo ) . '</span>';
}

if ( 'dopo' === $emme_posizione ) {
	$emme_dentro .= $emme_disegno;
}

// --- il contenitore, che serve solo ad allineare ----------------------------
$emme_classi_fuori = array( 'emme-button-wrap' );

if ( in_array( $emme_allinea, array( 'left', 'center', 'right' ), true ) ) {
	$emme_classi_fuori[] = 'emme-button-wrap--' . $emme_allinea;
}

$emme_wrapper = get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_classi_fuori ) ) );

// --- ancoraggio allo scorrimento ---------------------------------------------
//
// Il marcatore va sul pulsante vero, non sul riquadro esterno che serve solo
// ad allineare: la classe del blocco - quella su cui il generatore scrive le
// regole - sta sul pulsante.
$emme_anc = \Emme\Ancoraggio::attributo( $emme_style );

printf(
	'%5$s<div %1$s><%2$s %3$s%6$s>%4$s</%2$s></div>%7$s',
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$emme_tag, // a oppure span, deciso qui sopra.
	implode( ' ', $emme_attributi ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ogni pezzo e gia passato da esc_attr o esc_url.
	$emme_dentro, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- testo passato da wp_kses_post, disegno preso dalla nostra libreria.
	\Emme\Ancoraggio::apri( $emme_style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	$emme_anc, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia passato da esc_attr dentro Ancoraggio.
	\Emme\Ancoraggio::chiudi( $emme_style ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
);
