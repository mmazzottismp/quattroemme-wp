<?php
/**
 * Resa sul sito di un titolo quattroemme.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file.
 *
 * Due attributi che sembrano uno: **l'aspetto** dice che forma ha, **il
 * livello** dice che cos'e' nella struttura della pagina. Sono separati
 * perche' sono due domande diverse, e mescolarle fa decidere la struttura di
 * un documento guardando quanto e' grande il testo.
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

$emme_testo = (string) ( $attributes['testo'] ?? '' );

// Un titolo vuoto non si disegna: in pagina lascerebbe uno spazio alto quanto
// un titolo, e chi guarda non capirebbe da dove viene.
if ( '' === trim( wp_strip_all_tags( $emme_testo ) ) ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

// Se il blocco e' stato salvato prima che l'editor gli assegnasse il suo
// identificativo, se ne ricava uno dalle impostazioni. Vedi Builder::ensure_id().
$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

// Il blocco dichiara le sue regole: le scrive il generatore, non noi.
if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_aspetto      = \Emme\Titoli::aspetto( (string) ( $attributes['aspetto'] ?? '' ) );
$emme_livello      = \Emme\Titoli::livello( (string) ( $attributes['livello'] ?? '' ) );
$emme_peso         = \Emme\Titoli::peso( (string) ( $attributes['peso'] ?? '' ) );
$emme_allineamento = (string) ( $attributes['allineamento'] ?? '' );

if ( ! in_array( $emme_allineamento, array( 'left', 'center', 'right' ), true ) ) {
	$emme_allineamento = '';
}

// --- le classi. Vedi comune.js ------------------------------------------------
$emme_classi = array( 'emme-titolo', 'emme-titolo--' . $emme_aspetto );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

if ( '' !== $emme_allineamento ) {
	$emme_classi[] = 'emme-titolo--' . $emme_allineamento;
}

if ( ! empty( $attributes['corsivo'] ) ) {
	$emme_classi[] = 'emme-titolo--corsivo';
}

if ( ! empty( $attributes['sottolineato'] ) ) {
	$emme_classi[] = 'emme-titolo--sottolineato';
}

// --- lo sfondo animato e il velo -----------------------------------------------
//
// Una tela dietro al contenuto, disegnata dalla scheda grafica, e sopra di
// lei il velo colorato che tiene leggibile quello che ci sta sopra.
// L'impalcatura e' in src/styles/, condivisa con gli altri blocchi che la
// sanno disegnare.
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

if ( ! empty( $emme_style['background']['overlay'] ) ) {
	$emme_classi[] = 'emme-has-overlay';
}

$emme_extra = array( 'class' => implode( ' ', $emme_classi ) );

/*
 * Il peso scelto viaggia come variabile nello stile in riga.
 *
 * Lo stile in riga batte sempre una classe, quindi questa riga sovrascrive da
 * sola il peso che l'aspetto aveva messo, senza bisogno di una regola CSS che
 * litighi con l'altra.
 */
if ( '' !== $emme_peso ) {
	$emme_extra['style'] = '--emme-titolo-peso:' . $emme_peso;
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

// --- ancoraggio allo scorrimento ---------------------------------------------
$emme_extra   = \Emme\Ancoraggio::segna( $emme_style, $emme_extra );
$emme_wrapper = get_block_wrapper_attributes( $emme_extra );

echo \Emme\Ancoraggio::apri( $emme_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.

/*
 * DUE COSE, in questo pezzo.
 *
 * **Quello che si puo' scrivere dentro a un titolo**: grassetto, corsivo,
 * barrato, apice, pedice e un collegamento, cioe' quello che offre la barra
 * del testo, e niente altro. Un titolo non e' un posto dove mettere del
 * markup qualunque, e `wp_kses` lo impedisce anche a chi riuscisse a
 * scriverlo nel contenuto della pagina.
 *
 * **Il testo sta dentro a un elemento suo**, e non e' un vezzo. Con una tela
 * dietro, il testo nudo finirebbe sotto: in CSS un elemento posizionato con
 * z-index 0 - la tela - si disegna sopra al contenuto che non e' posizionato,
 * e del testo nudo fa parte. La regola condivisa che manda davanti il
 * contenuto parla di **figli**, e un testo senza tag figlio non lo e'. Lo span
 * serve anche alla riga del sottolineato, che cosi' sta larga quanto il testo
 * invece che quanto il blocco.
 */
printf(
	'<%1$s %2$s>%4$s<span class="emme-titolo__testo">%3$s</span></%1$s>',
	esc_attr( $emme_livello ),
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	wp_kses(
		$emme_testo,
		array(
			'strong' => array(),
			'em'     => array(),
			'b'      => array(),
			'i'      => array(),
			's'      => array(),
			'sub'    => array(),
			'sup'    => array(),
			'br'     => array(),
			'mark'   => array( 'style' => array(), 'class' => array() ),
			'a'      => array( 'href' => array(), 'target' => array(), 'rel' => array() ),
			'span'   => array( 'style' => array(), 'class' => array() ),
		)
	),
	$emme_tela // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- il nome del disegno e gia passato da Sfondi::valida e da esc_attr.
);

echo \Emme\Ancoraggio::chiudi( $emme_style ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
