<?php
/**
 * Resa sul sito del modulo di contatto.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * E' un modulo HTML vero, che manda alla stessa pagina: **funziona senza
 * JavaScript**. Quello che arriva lo tratta Emme\Moduli\Ricezione, che gira
 * prima che la pagina cominci a scriversi.
 *
 * Tre stati possibili, e si vedono tutti e tre qui sotto:
 *
 * - appena mandato bene: al posto del modulo c'e' il messaggio di conferma;
 * - mandato male: il modulo c'e' ancora, con dentro quello che era stato
 *   scritto e gli errori accanto ai campi;
 * - nessun invio: il modulo vuoto.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Contenuto interno, cioe' i campi gia' resi.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

// Qui l'identificativo non e' solo la chiave dello stile: e' il nome del
// modulo, quello che torna indietro con l'invio. Senza, non si saprebbe quale
// modulo ha mandato.
$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' === $emme_id ) {
	return '';
}

// Il blocco dichiara le sue regole: le scrive il generatore, non noi.
if ( array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_classi = array( 'emme-modulo', 'emme-b-' . $emme_id );

// --- lo sfondo animato --------------------------------------------------------
//
// Una tela dietro al modulo, disegnata dalla scheda grafica. Qui si decide
// solo se metterla; il disegno lo sceglie il nome, e i colori arrivano dalle
// variabili che scrive il generatore.
//
// Il modulo e il contenitore sono gli unici due blocchi che la sanno
// disegnare, ed e' per questo che sono gli unici due il cui pannello la offre:
// vedi la chiave «sfondo-animato» in src/controls/ControlliEmmeStyle.js.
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

// Il velo colorato: un rettangolo di colore fra lo sfondo e il contenuto,
// perche' un testo sopra a una fotografia o sopra a un disegno che si muove
// si legga lo stesso. Colore e trasparenza li scrive il generatore sullo
// ::before; qui si dice solo che il velo c'e'. L'impalcatura sta in
// src/styles/_velo.scss.
if ( ! empty( $emme_style['background']['overlay'] ) ) {
	$emme_classi[] = 'emme-has-overlay';
}

$emme_extra = array(
	'class' => implode( ' ', $emme_classi ),
	'id'    => 'emme-modulo-' . $emme_id,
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
$emme_extra   = \Emme\Ancoraggio::segna( $emme_style, $emme_extra );
$emme_wrapper = get_block_wrapper_attributes( $emme_extra );

// Il segnaposto avvolge tutti e tre gli stati del blocco, compreso il
// ringraziamento: anche quello e' il modulo, e se si ancora deve ancorarsi.
$emme_posto_apre  = \Emme\Ancoraggio::apri( $emme_style );
$emme_posto_chiude = \Emme\Ancoraggio::chiudi( $emme_style );

// --- primo stato: e' appena andata bene --------------------------------------
if ( \Emme\Moduli\Ricezione::appena_inviato( $emme_id ) ) {
	$emme_grazie = trim( (string) ( $attributes['messaggioOk'] ?? '' ) );

	if ( '' === $emme_grazie ) {
		$emme_grazie = __( 'Thank you, your message has been sent. We will get back to you soon.', 'emme-blocks' );
	}

	// role="status" fa leggere il messaggio a chi usa un lettore di schermo
	// appena la pagina si apre, senza che debba andarselo a cercare.
	printf(
		'%4$s<div %1$s>%3$s<p class="emme-modulo__grazie" role="status">%2$s</p></div>%5$s',
		$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
		esc_html( $emme_grazie ),
		$emme_tela, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- il nome del disegno e gia passato da Sfondi::valida e da esc_attr.
		$emme_posto_apre, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
		$emme_posto_chiude // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	);

	return;
}

// --- gli altri due: il modulo -------------------------------------------------
$emme_esito  = \Emme\Moduli\Ricezione::esito( $emme_id );
$emme_pagina = \Emme\Moduli\Stato::pagina();

$emme_avviso = '';

if ( null !== $emme_esito && '' !== (string) ( $emme_esito['generale'] ?? '' ) ) {
	$emme_avviso = '<p class="emme-modulo__avviso" role="alert">'
		. esc_html( (string) $emme_esito['generale'] )
		. '</p>';
}

// L'indirizzo a cui mandare e' la pagina stessa. Si scrive per esteso invece
// di lasciarlo vuoto perche' un action vuoto si porta dietro la stringa di
// query: dopo un invio riuscito resterebbe appiccicato «emme-inviato» e la
// conferma ricomparirebbe a ogni tentativo successivo.
$emme_dove = $emme_pagina > 0 ? (string) get_permalink( $emme_pagina ) : home_url( add_query_arg( array() ) );

/*
 * IL PULSANTE SPENTO FINCHE' IL CONSENSO NON E' SPUNTATO.
 *
 * Qui si scrive solo il segnale; a spegnerlo e' shared/modulo.js, e solo
 * quando parte davvero. Scriverlo spento nell'HTML vorrebbe dire che su un
 * browser senza JavaScript il modulo non si manda affatto.
 */
$emme_blocca = ! isset( $attributes['bloccaInvio'] ) || false !== $attributes['bloccaInvio'];
$emme_segno  = '';

if ( $emme_blocca ) {
	$emme_segno = ' data-emme-blocca="1"';

	\Emme\Moduli\Ricezione::serve_lo_script();
}

printf(
	// Nessun «novalidate»: i controlli che il browser sa fare da solo — campo
	// obbligatorio, indirizzo di posta malfatto — sono HTML, non JavaScript, e
	// avvisano senza far perdere un giro. Il server ricontrolla tutto lo
	// stesso, perche' quei controlli si aggirano in due secondi.
	'%9$s<div %1$s>%8$s<form class="emme-modulo__modulo" method="post" action="%2$s"%7$s>%3$s%4$s%5$s%6$s</form></div>%10$s',
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	esc_url( $emme_dove ),
	$emme_avviso, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia passato da esc_html.
	$content, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
	\Emme\Moduli\Ricezione::html_esca(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup fisso, gia filtrato.
	\Emme\Moduli\Ricezione::html_controlli( $emme_id, $emme_pagina ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup fisso, gia filtrato.
	$emme_segno, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- attributo fisso, deciso qui sopra.
	$emme_tela, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- il nome del disegno e gia passato da Sfondi::valida e da esc_attr.
	$emme_posto_apre, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	$emme_posto_chiude // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
);
