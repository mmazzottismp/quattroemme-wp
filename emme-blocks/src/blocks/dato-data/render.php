<?php
/**
 * Resa sul sito della data dell'articolo in corso.
 *
 * IL TAG E' `<time>`, e non e' pedanteria.
 *
 * «03/11/2026» per una persona e' una data; per un programma e' una stringa.
 * Il `datetime` del tag `<time>` porta la data in forma leggibile da una
 * macchina - anno, mese, giorno - e da li' la prendono i motori di ricerca
 * per dire quando e' uscita una notizia, e i lettori di schermo per leggerla
 * per esteso invece che a cifre.
 *
 * Costa un attributo e lo mette WordPress: `get_the_date( 'c' )` restituisce
 * la forma ISO 8601 completa di fuso orario.
 *
 * IL FORMATO VUOTO VUOL DIRE «QUELLO DEL SITO», ed e' il valore di fabbrica.
 * Cosi' cambiando il formato nelle impostazioni del sito cambia dappertutto
 * insieme, invece che in quaranta blocchi.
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

if ( ! \Emme\Contenuto::si_puo_mostrare( $block ?? null ) ) {
	return '';
}

$emme_quale = \Emme\Contenuto::quale( $block ?? null );

$emme_modificata = 'modifica' === (string) ( $attributes['quale'] ?? 'pubblicazione' );

/*
 * Il formato arriva da chi compone e finisce dentro a una funzione che
 * interpreta le lettere: si ripulisce da tag e da spazi, ma non si
 * restringe a un elenco chiuso - le lettere di formato di PHP sono decine e
 * un elenco le dimenticherebbe.
 */
$emme_formato = trim( wp_strip_all_tags( (string) ( $attributes['formato'] ?? '' ) ) );

if ( '' === $emme_formato ) {
	$emme_formato = (string) get_option( 'date_format' );
}

$emme_testo = $emme_modificata
	? get_the_modified_date( $emme_formato, $emme_quale )
	: get_the_date( $emme_formato, $emme_quale );

$emme_macchina = $emme_modificata
	? get_the_modified_date( 'c', $emme_quale )
	: get_the_date( 'c', $emme_quale );

if ( ! is_string( $emme_testo ) || '' === trim( $emme_testo ) ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_dentro = esc_html( $emme_testo );

// Il collegamento e' spento di fabbrica: porta all'archivio del giorno, che
// e' una pagina che su quasi nessun sito qualcuno ha mai disegnato.
if ( ! empty( $attributes['collegato'] ) ) {
	$emme_indirizzo = get_permalink( $emme_quale );

	if ( is_string( $emme_indirizzo ) && '' !== $emme_indirizzo ) {
		$emme_dentro = '<a href="' . esc_url( $emme_indirizzo ) . '">' . $emme_dentro . '</a>';
	}
}

$emme_classi = array( 'emme-dato-data' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

printf(
	'<time %1$s datetime="%2$s">%3$s</time>',
	get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_classi ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	esc_attr( is_string( $emme_macchina ) ? $emme_macchina : '' ),
	$emme_dentro // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- composto qui sopra con esc_html ed esc_url.
);
