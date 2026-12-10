<?php
/**
 * Resa sul sito della fotografia in evidenza dell'articolo in corso.
 *
 * L'ELENCO DELLE COPIE LO SCRIVE WORDPRESS, non noi.
 *
 * Il disegno del tag lo fa `wp_get_attachment_image()`, che aggiunge da sola
 * `srcset` e `sizes` - cioe' l'elenco di tutte le copie disponibili con la
 * loro larghezza, da cui il browser sceglie. Costruire il tag a mano
 * vorrebbe dire far scaricare a un telefono la copia del desktop.
 *
 * E' la stessa funzione che usa il nostro blocco immagine: la fotografia di
 * una scheda di elenco e quella messa a mano devono pesare uguale.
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
$emme_file  = (int) get_post_thumbnail_id( $emme_quale );

/*
 * Un articolo senza fotografia in evidenza e' normalissimo, e qui non si
 * mette un segnaposto grigio: in un elenco diventerebbe una fila di
 * rettangoli vuoti. Meglio una scheda piu' corta.
 */
if ( 0 === $emme_file ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

// La misura, se e' una di quelle che il sito conosce davvero.
$emme_misura = (string) ( $attributes['misura'] ?? 'large' );

if ( ! in_array( $emme_misura, get_intermediate_image_sizes(), true ) && 'full' !== $emme_misura ) {
	$emme_misura = 'large';
}

$emme_attr = array();

/*
 * LA PRIORITA', da accendere su una sola fotografia per pagina.
 *
 * `loading="eager"` piu' `fetchpriority="high"` dicono al browser di non
 * rimandare questa immagine: si usa su quella che si vede per prima aprendo
 * la pagina. Accesa su tutte le schede di un elenco farebbe l'opposto -
 * trenta immagini urgenti vogliono dire nessuna immagine urgente.
 */
if ( ! empty( $attributes['priorita'] ) ) {
	$emme_attr['loading']       = 'eager';
	$emme_attr['fetchpriority'] = 'high';
}

$emme_img = wp_get_attachment_image( $emme_file, $emme_misura, false, $emme_attr );

if ( ! is_string( $emme_img ) || '' === $emme_img ) {
	return '';
}

/*
 * IL COLLEGAMENTO ALL'ARTICOLO, e il nome che si porta dietro.
 *
 * Acceso di fabbrica come sul titolo, e per la stessa ragione: in una scheda
 * la fotografia e' il bersaglio piu' grande che c'e'. Si spegne dove la
 * scheda intera e' gia' un collegamento.
 *
 * Il nucleo, in `wp-includes/blocks/post-featured-image.php`, scrive un `<a>`
 * nudo: il nome del collegamento lo porta il testo alternativo della
 * fotografia. Funziona finche' quel testo c'e' - e **spessissimo non c'e'**,
 * perche' una fotografia di copertina e' decorativa e chi carica le immagini
 * lascia il campo vuoto. Il risultato e' un collegamento che un lettore di
 * schermo annuncia senza saper dire dove porta.
 *
 * Quindi: se il testo alternativo manca, il nome glielo diamo noi, ed e' il
 * titolo dell'articolo. Se c'e', non si tocca niente - ripetere sarebbe
 * peggio.
 */
if ( ! empty( $attributes['collegato'] ) ) {
	$emme_indirizzo = get_permalink( $emme_quale );

	if ( is_string( $emme_indirizzo ) && '' !== $emme_indirizzo ) {
		$emme_alt  = (string) get_post_meta( $emme_file, '_wp_attachment_image_alt', true );
		$emme_nome = '' === trim( $emme_alt )
			? ' aria-label="' . esc_attr( get_the_title( $emme_quale ) ) . '"'
			: '';

		$emme_img = sprintf(
			'<a href="%1$s"%2$s>%3$s</a>',
			esc_url( $emme_indirizzo ),
			$emme_nome, // gia passato da esc_attr qui sopra.
			$emme_img
		);
	}
}

$emme_classi = array( 'emme-dato-immagine' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

printf(
	'<figure %1$s>%2$s</figure>',
	get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_classi ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$emme_img // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito da wp_get_attachment_image() e da esc_url.
);
