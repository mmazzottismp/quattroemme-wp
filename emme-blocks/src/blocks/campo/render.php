<?php
/**
 * Resa sul sito di un campo del modulo.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * Il campo non sa da solo con che nome viaggia: quel nome dipende anche dai
 * suoi fratelli — due campi che si chiamerebbero uguale diventano `email` ed
 * `email_2` — e lo decide una volta sola `Stato`, la stessa classe che lo
 * decide quando l'invio arriva. E' quel passaggio che tiene insieme il campo
 * disegnato e il campo controllato.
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

// Il modulo in cui sta: arriva dal blocco genitore come «contesto», che e' il
// modo con cui WordPress passa un'informazione da un blocco ai suoi
// discendenti. Senza, questo campo non e' dentro un modulo e non si disegna:
// una casella che non manda niente da nessuna parte e' peggio di niente.
$emme_modulo = isset( $block->context['emme/modulo'] ) ? (string) $block->context['emme/modulo'] : '';

if ( '' === $emme_modulo ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

// Se il blocco e' stato salvato prima che l'editor gli assegnasse il suo
// identificativo, se ne ricava uno dalle impostazioni. Vedi Builder::ensure_id().
$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

$emme_tipo = isset( $attributes['tipo'] ) ? (string) $attributes['tipo'] : 'testo';

if ( ! \Emme\Moduli\Campi::valida( $emme_tipo ) ) {
	$emme_tipo = 'testo';
}

// La descrizione del campo, nella stessa forma che usa il controllo di un
// invio: cosi' le due strade non possono divergere.
$emme_campo = array(
	'tipo'              => $emme_tipo,
	'nome'              => (string) ( $attributes['nome'] ?? '' ),
	'etichetta'         => (string) ( $attributes['etichetta'] ?? '' ),
	'descrizione'       => (string) ( $attributes['descrizione'] ?? '' ),
	'segnaposto'        => (string) ( $attributes['segnaposto'] ?? '' ),
	'obbligatorio'      => ! empty( $attributes['obbligatorio'] ),
	'opzioni'           => (string) ( $attributes['opzioni'] ?? '' ),
	'autocompletamento' => (string) ( $attributes['autocompletamento'] ?? '' ),
	'righe'             => isset( $attributes['righe'] ) ? (int) $attributes['righe'] : 6,
	'emmeId'            => (string) ( $attributes['emmeId'] ?? '' ),
);

$emme_chiave = \Emme\Moduli\Stato::chiave( $emme_modulo, $emme_campo );

// --- quello che c'era scritto, e quello che non andava ----------------------
$emme_esito  = \Emme\Moduli\Ricezione::esito( $emme_modulo );
$emme_valore = '';
$emme_errore = '';

if ( null !== $emme_esito ) {
	$emme_valore = $emme_esito['valori'][ $emme_chiave ] ?? '';
	$emme_errore = (string) ( $emme_esito['errori'][ $emme_chiave ] ?? '' );
}

// Il blocco dichiara le sue regole: le scrive il generatore, non noi.
if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

// --- le classi. Vedi comune.js ----------------------------------------------
$emme_classi = array( 'emme-campo', 'emme-campo--' . $emme_tipo );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

if ( '' !== $emme_errore ) {
	$emme_classi[] = 'emme-campo--sbagliato';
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
$emme_extra   = \Emme\Ancoraggio::segna( $emme_style, $emme_extra );
$emme_wrapper = get_block_wrapper_attributes( $emme_extra );

echo \Emme\Ancoraggio::apri( $emme_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.

printf(
	'<div %1$s>%2$s</div>',
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	\Emme\Moduli\Campi::html( $emme_campo, $emme_chiave, $emme_valore, $emme_errore, 'emme-' . $emme_modulo ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ogni pezzo e gia filtrato dentro Campi::html.
);

echo \Emme\Ancoraggio::chiudi( $emme_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
