<?php
/**
 * Resa sul sito dell'icona quattroemme.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * Il disegno non e' salvato nella pagina: qui si legge il nome dell'icona e
 * si va a prendere il disegno dalla libreria. Cosi' correggendo un'icona si
 * correggono tutte le pagine che la usano, senza riaprirne nemmeno una.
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
// identificativo, se ne ricava uno dalle impostazioni. Vedi Builder::ensure_id().
$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

$emme_icona       = isset( $attributes['icona'] ) ? (string) $attributes['icona'] : '';
$emme_spessore    = isset( $attributes['spessore'] ) ? (string) $attributes['spessore'] : '';
$emme_descrizione = isset( $attributes['descrizione'] ) ? trim( wp_strip_all_tags( (string) $attributes['descrizione'] ) ) : '';
$emme_posizione   = isset( $attributes['allineamento'] ) ? (string) $attributes['allineamento'] : '';

// Nessuna icona scelta: non si scrive un riquadro vuoto.
if ( '' === $emme_icona ) {
	return '';
}

// Il disegno. Se il nome non esiste nella libreria torna vuoto, e allora non
// si scrive niente: un nome sbagliato non deve diventare un buco nella pagina.
$emme_disegno = \Emme\Icons::svg( $emme_icona, 'emme-icona', $emme_spessore );

if ( '' === $emme_disegno ) {
	return '';
}

// Il blocco dichiara le sue regole: le scrive il generatore, non noi.
if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

// --- il riquadro che tiene l'icona. Vedi comune.js --------------------------
// E' qui che vanno a finire sfondo, spazio interno e raggio, cioe' il cerchio
// colorato dietro l'icona: non serve nessun comando apposta, bastano i tre
// pannelli che ci sono gia'.
$emme_classi = array( 'emme-icon' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

$emme_attr = array( 'class="' . esc_attr( implode( ' ', $emme_classi ) ) . '"' );

// --- la misura ---------------------------------------------------------------
$emme_misura = \Emme\Css\Builder::clean_value( $attributes['dimensione'] ?? '' );

if ( null !== $emme_misura ) {
	$emme_attr[] = 'style="' . esc_attr( '--emme-icona-dim:' . $emme_misura ) . '"';
}

// --- chi usa un lettore di schermo -------------------------------------------
// Senza descrizione l'icona viene saltata, ed e' quasi sempre giusto: sta
// accanto a un testo che dice gia' la stessa cosa, e sentirsela annunciare
// sarebbe solo rumore. Con la descrizione diventa invece un'immagine con un
// nome. Il disegno resta comunque nascosto: a parlare e' il riquadro.
if ( '' !== $emme_descrizione ) {
	$emme_attr[] = 'role="img"';
	$emme_attr[] = 'aria-label="' . esc_attr( $emme_descrizione ) . '"';
}

// --- animazione di comparsa ---------------------------------------------------
$emme_anim = $emme_style['animation']['type'] ?? '';
if ( \Emme\Animazioni::valida( $emme_anim ) ) {
	$emme_attr[] = 'data-emme-anim="' . esc_attr( $emme_anim ) . '"';

	if ( isset( $emme_style['animation']['once'] ) && false === $emme_style['animation']['once'] ) {
		$emme_attr[] = 'data-emme-anim-once="0"';
	}

	\Emme\Css\Output::use_animations();
}

// --- il contenitore, che serve solo a posizionare -----------------------------
$emme_fuori = array( 'emme-icon-wrap' );

if ( in_array( $emme_posizione, array( 'left', 'center', 'right' ), true ) ) {
	$emme_fuori[] = 'emme-icon-wrap--' . $emme_posizione;
}

$emme_wrapper = get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_fuori ) ) );

// --- ancoraggio allo scorrimento ---------------------------------------------
//
// Il marcatore va sullo `<span>` di dentro, non sul riquadro esterno: la
// classe del blocco - quella su cui il generatore scrive le regole - sta li'.
$emme_anc = \Emme\Ancoraggio::attributo( $emme_style );

printf(
	'%4$s<div %1$s><span %2$s%5$s>%3$s</span></div>%6$s',
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	implode( ' ', $emme_attr ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ogni pezzo e gia passato da esc_attr.
	$emme_disegno, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- disegno preso dalla nostra libreria, con il nome verificato.
	\Emme\Ancoraggio::apri( $emme_style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	$emme_anc, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia passato da esc_attr dentro Ancoraggio.
	\Emme\Ancoraggio::chiudi( $emme_style ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
);
