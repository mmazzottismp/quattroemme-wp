<?php
/**
 * Resa sul sito dell'immagine quattroemme.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * La cosa importante che succede qui: il tag dell'immagine lo costruisce
 * wp_get_attachment_image(), non noi. E' quella funzione che aggiunge srcset e
 * sizes, cioe' l'elenco di tutte le copie disponibili con la loro larghezza,
 * da cui il browser pesca quella giusta per lo schermo che ha davanti. Scritto
 * a mano, un tag <img> servirebbe la stessa foto da tre megabyte anche a un
 * telefono.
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

$emme_file       = isset( $attributes['id'] ) ? (int) $attributes['id'] : 0;
$emme_url        = isset( $attributes['url'] ) ? (string) $attributes['url'] : '';
$emme_misura     = isset( $attributes['dimensione'] ) ? (string) $attributes['dimensione'] : 'large';
$emme_decorativa = ! empty( $attributes['decorativa'] );
$emme_alt        = $emme_decorativa ? '' : (string) ( $attributes['alt'] ?? '' );
$emme_posizione  = isset( $attributes['allineamento'] ) ? (string) $attributes['allineamento'] : '';
$emme_href       = isset( $attributes['href'] ) ? (string) $attributes['href'] : '';
$emme_didascalia = isset( $attributes['didascalia'] ) ? (string) $attributes['didascalia'] : '';

// La lightbox e il collegamento sono due destini diversi per lo stesso clic:
// se c'e' un indirizzo, vince quello. L'editor lo dice prima di farlo scegliere.
$emme_lightbox = ! empty( $attributes['lightbox'] ) && '' === $emme_href && $emme_file > 0;

// Senza niente da mostrare non si scrive un riquadro vuoto.
if ( 0 === $emme_file && '' === $emme_url ) {
	return '';
}

// La misura arriva dagli attributi: si accetta solo un nome di misura che
// esiste davvero in questa installazione.
if ( ! in_array( $emme_misura, get_intermediate_image_sizes(), true ) && 'full' !== $emme_misura ) {
	$emme_misura = 'large';
}

// Il blocco dichiara le sue regole: le scrive il generatore, non noi.
if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

// --- le classi dell'immagine. Vedi comune.js --------------------------------
$emme_classi = array( 'emme-image' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

$emme_attr = array(
	'class' => implode( ' ', $emme_classi ),
	'alt'   => $emme_alt,
);

// --- ancoraggio allo scorrimento ---------------------------------------------
//
// Il marcatore va sull'immagine, non sul riquadro esterno: la classe del
// blocco - quella su cui il generatore scrive le regole - sta sull'immagine.
// Qui si entra per tutte e due le strade, l'allegato e l'indirizzo salvato,
// perche' l'elenco degli attributi e' lo stesso.
$emme_anc_modi = \Emme\Ancoraggio::segna( $emme_style, array() );

if ( isset( $emme_anc_modi['data-emme-anc'] ) ) {
	$emme_attr['data-emme-anc'] = $emme_anc_modi['data-emme-anc'];
}

// Caricamento. Il valore predefinito di WordPress va bene per quasi tutte le
// immagini: si differire il caricamento finche' non servono. L'eccezione e'
// quella grande in cima alla pagina, che il browser deve prendere subito:
// e' quella su cui si misura la velocita' percepita del sito.
if ( ! empty( $attributes['priorita'] ) ) {
	$emme_attr['loading']       = 'eager';
	$emme_attr['fetchpriority'] = 'high';
}

// --- animazione di comparsa -------------------------------------------------
$emme_anim = $emme_style['animation']['type'] ?? '';
if ( \Emme\Animazioni::valida( $emme_anim ) ) {
	$emme_attr['data-emme-anim'] = $emme_anim;

	if ( isset( $emme_style['animation']['once'] ) && false === $emme_style['animation']['once'] ) {
		$emme_attr['data-emme-anim-once'] = '0';
	}

	\Emme\Css\Output::use_animations();
}

// --- il tag dell'immagine ---------------------------------------------------
if ( $emme_file > 0 ) {
	$emme_img = wp_get_attachment_image( $emme_file, $emme_misura, false, $emme_attr );
} else {
	$emme_img = '';
}

// Niente allegato, oppure allegato sparito dalla libreria: resta l'indirizzo
// salvato. Senza srcset, ma meglio di un buco nella pagina.
if ( '' === $emme_img && '' !== $emme_url ) {
	$emme_pezzi = array( 'src="' . esc_url( $emme_url ) . '"' );

	foreach ( $emme_attr as $emme_nome => $emme_valore ) {
		$emme_pezzi[] = esc_attr( $emme_nome ) . '="' . esc_attr( (string) $emme_valore ) . '"';
	}

	$emme_img = '<img ' . implode( ' ', $emme_pezzi ) . ' />';
}

if ( '' === $emme_img ) {
	return '';
}

// --- la lightbox, se accesa -------------------------------------------------
// Si usa un <button> e non un <a>: non porta da nessuna parte, apre una
// finestra. Un lettore di schermo deve sentire "pulsante", non "collegamento".
if ( $emme_lightbox ) {
	$emme_grande = wp_get_attachment_image_url( $emme_file, 'full' );

	if ( $emme_grande ) {
		$emme_apre = array(
			'type="button"',
			'class="emme-lightbox"',
			'data-emme-lightbox="' . esc_url( $emme_grande ) . '"',
			'data-emme-lightbox-alt="' . esc_attr( $emme_alt ) . '"',
		);

		if ( '' !== $emme_didascalia ) {
			$emme_apre[] = 'data-emme-lightbox-testo="' . esc_attr( wp_strip_all_tags( $emme_didascalia ) ) . '"';
		}

		$emme_gruppo = isset( $attributes['gruppoLightbox'] ) ? (string) $attributes['gruppoLightbox'] : '';
		$emme_gruppo = (string) preg_replace( '/[^A-Za-z0-9 _-]/', '', $emme_gruppo );

		if ( '' !== $emme_gruppo ) {
			$emme_apre[] = 'data-emme-lightbox-gruppo="' . esc_attr( $emme_gruppo ) . '"';
		}

		// Il nome del pulsante: senza, si sentirebbe solo "pulsante".
		$emme_nome = '' !== $emme_alt ? $emme_alt : __( 'Image', 'emme-blocks' );

		$emme_apre[] = 'aria-label="' . esc_attr(
			/* translators: %s: la descrizione dell'immagine. */
			sprintf( __( 'Enlarge: %s', 'emme-blocks' ), $emme_nome )
		) . '"';

		$emme_img = '<button ' . implode( ' ', $emme_apre ) . '>' . $emme_img . '</button>';

		\Emme\Css\Output::use_lightbox();
	}
}

// --- il collegamento, se c'e' -----------------------------------------------
if ( '' !== $emme_href ) {
	$emme_link = array( 'href="' . esc_url( $emme_href ) . '"', 'class="emme-image-link"' );
	$emme_rel  = array();

	if ( ! empty( $attributes['apriNuovaScheda'] ) ) {
		$emme_link[] = 'target="_blank"';

		// noopener: la pagina che si apre non deve poter toccare quella di partenza.
		$emme_rel[] = 'noopener';
		$emme_rel[] = 'noreferrer';
	}

	if ( ! empty( $attributes['nofollow'] ) ) {
		$emme_rel[] = 'nofollow';
	}

	if ( array() !== $emme_rel ) {
		$emme_link[] = 'rel="' . esc_attr( implode( ' ', $emme_rel ) ) . '"';
	}

	$emme_img = '<a ' . implode( ' ', $emme_link ) . '>' . $emme_img . '</a>';
}

// --- il contenitore, che serve solo a posizionare ---------------------------
$emme_fuori = array( 'emme-image-wrap' );

if ( in_array( $emme_posizione, array( 'left', 'center', 'right' ), true ) ) {
	$emme_fuori[] = 'emme-image-wrap--' . $emme_posizione;
}

// Con una didascalia il contenitore diventa <figure>: e' il tag che in HTML
// lega una figura al suo testo, e i lettori di schermo lo annunciano come tale.
// Senza didascalia un <figure> sarebbe una promessa non mantenuta, quindi resta un div.
$emme_tag_fuori = '' !== trim( wp_strip_all_tags( $emme_didascalia ) ) ? 'figure' : 'div';

if ( 'figure' === $emme_tag_fuori ) {
	$emme_img .= '<figcaption class="emme-image__didascalia">' . wp_kses_post( $emme_didascalia ) . '</figcaption>';
}

$emme_wrapper = get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_fuori ) ) );

printf(
	'%4$s<%1$s %2$s>%3$s</%1$s>%5$s',
	$emme_tag_fuori, // div oppure figure, deciso qui sopra.
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$emme_img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- costruito da wp_get_attachment_image() o con esc_url/esc_attr.
	\Emme\Ancoraggio::apri( $emme_style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	\Emme\Ancoraggio::chiudi( $emme_style ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
);
