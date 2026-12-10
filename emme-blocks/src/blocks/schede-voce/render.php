<?php
/**
 * Resa sul sito di una scheda quattroemme.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * TRE PEZZI, E IL PRIMO E' QUELLO CHE FA TUTTO:
 *
 * 1. un `<input type="radio">` **nascosto ma non spento**, con lo stesso
 *    `name` di tutte le voci del gruppo. E' lui a far si' che se ne apra una
 *    sola e che le frecce spostino da una linguetta all'altra;
 * 2. una `<label>` legata a quel pulsante: e' la linguetta che si clicca.
 *    Cliccare un'etichetta accende il suo pulsante - lo fa il browser, non
 *    noi;
 * 3. il pannello, che il foglio di stile mostra quando il pulsante della sua
 *    voce e' acceso.
 *
 * Nessuna voce nasce `checked`: finche' nessuno ha cliccato si vede la
 * prima, e lo decide il CSS. Cosi' non c'e' un attributo «questa e' aperta»
 * da tenere allineato fra l'editor e la pagina, e due voci non possono
 * contraddirsi.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Il contenuto del pannello, gia' reso.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$emme_titolo = (string) ( $attributes['titolo'] ?? '' );

// Una scheda senza titolo non e' una scheda: non ci sarebbe niente su cui
// cliccare, e la linguetta sarebbe un rettangolo vuoto.
if ( '' === trim( wp_strip_all_tags( $emme_titolo ) ) ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_classi = array( 'emme-sch__voce' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

$emme_extra = array( 'class' => implode( ' ', $emme_classi ) );

/*
 * Il nome del gruppo arriva dal blocco che le tiene insieme.
 *
 * E' quello che lega fra loro i pulsanti di scelta: senza, ogni linguetta
 * sarebbe un gruppo a se' e si aprirebbero tutte insieme.
 */
$emme_gruppo = (string) ( $block->context['emme/schede'] ?? '' );
$emme_nome   = 'emme-sch-' . ( '' !== $emme_gruppo ? $emme_gruppo : 'x' );

// L'identificativo del pulsante: serve all'etichetta per sapere chi accende.
$emme_quale = 'emme-sch-v-' . ( '' !== $emme_id ? $emme_id : uniqid() );

printf(
	'<div %1$s><input class="emme-sch__scelta" type="radio" name="%2$s" id="%3$s"><label class="emme-sch__linguetta" for="%3$s">%4$s</label><div class="emme-sch__corpo">%5$s</div></div>',
	get_block_wrapper_attributes( $emme_extra ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	esc_attr( $emme_nome ),
	esc_attr( $emme_quale ),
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
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
);
