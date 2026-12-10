<?php
/**
 * Resa sul sito del mazzo di carte quattroemme.
 *
 * Il gemello delle classi sta in comune.js, accanto a questo file. Il conto
 * di dove finisce ogni carta sta in inc/Mazzo.php, con la sua meta' in
 * src/lib/mazzo.js.
 *
 * NIENTE JAVASCRIPT, e come per la fisarmonica e le schede non e' bravura:
 * e' che tutto quello che serve il browser lo sa gia' fare.
 *
 * - **Aprire e chiudere** e' una casella di spunta nascosta ma non spenta,
 *   con una etichetta che copre la carta centrale: cliccare l'etichetta
 *   accende la casella, e lo fa il browser. Da li' arrivano gratis il tasto
 *   spazio, il fuoco visibile e lo stato annunciato.
 * - **Il volo** e' una transizione CSS da una posizione all'altra: le due
 *   posizioni sono gia' scritte nella pagina, e il browser interpola.
 *
 * NON SI E' USATO `<details>`, che pure sarebbe stato il parente piu' vicino
 * della fisarmonica: `<details>` **nasconde** quello che tiene dentro, e qui
 * le carte da chiuse non vanno nascoste, vanno **spostate**. Si devono
 * vedere sporgere da sotto a quella centrale: e' quello che fa leggere il
 * mucchio come un mazzo di carte.
 *
 * PERCHE' LE POSIZIONI SONO IN UN FOGLIO DI STILE E NON SULLE CARTE
 *
 * Perche' la singola carta non sa di essere la terza. In WordPress un blocco
 * figlio non conosce il proprio posto fra i fratelli, e il contesto che il
 * gruppo gli passa e' lo stesso per tutti. Chi li ha tutti e' il gruppo:
 * qui si contano le carte, si calcola dove va ognuna, e si scrive una regola
 * `:nth-child()` per ciascuna.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Le carte, gia' rese.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Senza carte dentro non c'e' nessun mazzo.
if ( '' === trim( $content ) ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_apertura     = \Emme\Mazzo::dentro( $attributes['apertura'] ?? null, \Emme\Mazzo::APERTURE );
$emme_disposizione = \Emme\Mazzo::dentro( $attributes['disposizione'] ?? null, \Emme\Mazzo::DISPOSIZIONI );
$emme_girate       = \Emme\Mazzo::dentro( $attributes['girate'] ?? null, \Emme\Mazzo::GIRATE );
$emme_curva        = \Emme\Mazzo::dentro( $attributes['curva'] ?? null, \Emme\Mazzo::CURVE );
$emme_tempo        = \Emme\Mazzo::numero( $attributes['tempo'] ?? null, 0, \Emme\Mazzo::TEMPO_MASSIMO, 600 );

/*
 * Quante carte ci sono.
 *
 * Si contano i blocchi figli, non i pezzi di HTML: dentro al gruppo ci puo'
 * stare solo `emme/mazzo-carta`, e ogni carta scrive sempre il suo riquadro
 * anche quando e' vuota. Se una carta vuota non scrivesse niente, tutte le
 * carte dopo di lei prenderebbero la posizione di quella prima.
 */
$emme_quante = count( $block->parsed_block['innerBlocks'] ?? array() );

$emme_posti = \Emme\Mazzo::posti(
	$emme_quante,
	array(
		'disposizione' => $emme_disposizione,
		'distanza'     => $attributes['distanza'] ?? null,
		'girate'       => $emme_girate,
		'angolo'       => $attributes['angolo'] ?? null,
		'angoloPerno'  => $attributes['angoloPerno'] ?? null,
	)
);

if ( array() === $emme_posti ) {
	return '';
}

$emme_ingombro = \Emme\Mazzo::ingombro( $emme_posti );

// Le posizioni finiscono nel foglio di stile in testa alla pagina, insieme a
// quelle degli altri blocchi.
\Emme\Css\Output::add_rules( \Emme\Mazzo::foglio( $emme_id, $emme_posti ) );

/*
 * Lo script che CHIUDE il mazzo.
 *
 * Ad aprirlo basta il browser. A chiuderlo dove uno se lo aspetta - un clic
 * da un'altra parte, il tasto di uscita, il mouse che se ne va - no: una
 * casella di spunta accesa resta accesa finche' qualcuno non la riclicca.
 * Senza lo script il mazzo si chiude lo stesso, ricliccando la carta
 * centrale.
 */
\Emme\Css\Output::use_mazzo();

$emme_classi = array(
	'emme-mazzo',
	'emme-mazzo--' . $emme_disposizione,
	'emme-mazzo--' . $emme_girate,
	'emme-mazzo--' . $emme_apertura,
);

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

$emme_extra = array(
	'class' => implode( ' ', $emme_classi ),
	'style' => sprintf(
		'--emme-mazzo-tempo:%dms;--emme-mazzo-curva:%s;'
			. '--emme-mazzo-sopra:%dpx;--emme-mazzo-sotto:%dpx;'
			. '--emme-mazzo-sinistra:%dpx;--emme-mazzo-destra:%dpx;'
			. '--emme-mazzo-storto:%s',
		$emme_tempo,
		$emme_curva,
		$emme_ingombro['sopra'],
		$emme_ingombro['sotto'],
		$emme_ingombro['sinistra'],
		$emme_ingombro['destra'],
		\Emme\Mazzo::quota_storto( $emme_posti )
	),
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
$emme_extra = \Emme\Ancoraggio::segna( $emme_style, $emme_extra );

/*
 * L'identificativo della casella di spunta.
 *
 * Serve all'etichetta per sapere quale casella accendere. Due mazzi nella
 * stessa pagina devono avere due identificativi diversi, se no l'etichetta
 * del secondo aprirebbe il primo.
 */
$emme_quale = 'emme-mazzo-s-' . ( '' !== $emme_id ? $emme_id : uniqid() );

printf(
	'%5$s<div %1$s><div class="emme-mazzo__tavolo">'
		. '<input class="emme-mazzo__scelta" type="checkbox" id="%2$s">'
		. '<div class="emme-mazzo__carte">%3$s'
		. '<label class="emme-mazzo__maniglia" for="%2$s"><span class="emme-mazzo__detto">%4$s</span></label>'
		. '</div></div></div>%6$s',
	get_block_wrapper_attributes( $emme_extra ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	esc_attr( $emme_quale ),
	$content, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
	esc_html__( 'Spread the cards', 'emme-blocks' ),
	\Emme\Ancoraggio::apri( $emme_style ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
	\Emme\Ancoraggio::chiudi( $emme_style ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup costante, senza dati.
);
