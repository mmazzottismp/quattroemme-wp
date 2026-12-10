<?php
/**
 * Resa sul sito di un campo personalizzato dell'articolo in corso.
 *
 * PERCHE' LEGGE DA WORDPRESS E NON DA UN PLUGIN DI CAMPI.
 *
 * I campi personalizzati li conserva **WordPress**, nella sua tabella dei
 * metadati. I plugin che servono a riempirli non sono il magazzino: sono
 * la schermata comoda, con le etichette e i testi di aiuto.
 *
 * Quindi qui si legge con `get_post_meta()`, che e' la porta di WordPress, e
 * il blocco funziona con uno di quei plugin, senza, e con qualunque altra
 * cosa. E' la
 * regola del progetto: nessuna dipendenza da un plugin di altri per una cosa
 * che il nucleo sa gia' fare.
 *
 * I CAMPI PROTETTI NON SI MOSTRANO.
 *
 * Chi decide quali lo sono e' `is_protected_meta()`, non noi. Di suo rifiuta
 * i campi che cominciano con una sottolineatura - la convenzione di WordPress
 * per i campi **di servizio**: la lista delle modifiche, le impostazioni
 * interne dei plugin, le chiavi di qualche integrazione - ma passa anche da
 * un filtro, con cui un plugin dichiara protetti i campi suoi.
 *
 * Il controllo scritto a mano - «comincia per sottolineatura» - quel filtro
 * non lo sentiva, quindi un campo che un plugin aveva **dichiarato da non
 * mostrare** sarebbe uscito in pagina.
 *
 * Se un giorno servisse mostrarne uno, si decide allora e si dichiara: un
 * controllo che si allenta «tanto per comodita'» e' il modo in cui si
 * pubblicano le cose sbagliate.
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

$emme_chiave = trim( (string) ( $attributes['chiave'] ?? '' ) );

// Nessun campo scelto: il blocco e' appena stato inserito e non c'e' niente
// da leggere.
if ( '' === $emme_chiave ) {
	return '';
}

// I campi protetti non escono in pagina. Vedi la nota qui sopra.
if ( is_protected_meta( $emme_chiave, 'post' ) ) {
	return '';
}

if ( ! \Emme\Contenuto::si_puo_mostrare( $block ?? null ) ) {
	return '';
}

/*
 * I campi di un articolo chiuso da password restano dentro. Li' ci sta il
 * prezzo, la data del corso, il posto: roba che la password serve proprio a
 * non far leggere.
 */
if ( \Emme\Contenuto::protetto( $block ?? null ) ) {
	return '';
}

$emme_valore = get_post_meta( \Emme\Contenuto::quale( $block ?? null ), $emme_chiave, true );

/*
 * UN CAMPO PUO' CONTENERE QUALUNQUE COSA, anche un elenco o un oggetto -
 * qualche plugin ci mette dentro delle strutture. Quello non si stampa:
 * diventerebbe
 * la parola «Array» in mezzo a una scheda. Si mostra solo quello che e'
 * testo o numero.
 */
if ( ! is_scalar( $emme_valore ) ) {
	return '';
}

$emme_valore = trim( (string) $emme_valore );

// Un campo vuoto non lascia un buco: in un elenco sarebbe una riga alta per
// niente su una scheda si' e una no.
if ( '' === $emme_valore ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

/*
 * PRIMA E DOPO, che servono piu' di quanto sembri.
 *
 * «Dal 19 settembre» e «12 posti» sono la stessa cosa scritta due volte:
 * nel campo sta il dato nudo, e la parola attorno la mette chi compone. Se
 * si scrivesse tutto nel campo, cambiare «posti» in «iscritti» vorrebbe
 * dire riaprire cinquanta articoli.
 */
$emme_prima = (string) ( $attributes['prima'] ?? '' );
$emme_dopo  = (string) ( $attributes['dopo'] ?? '' );

$emme_classi = array( 'emme-dato-campo' );

if ( ! empty( $attributes['inRiga'] ) ) {
	$emme_classi[] = 'emme-dato-campo--in-riga';
}

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

/*
 * Il tag e' uno `span` quando sta in riga e un `div` quando sta per conto
 * suo: uno `span` a blocco e' valido ma si comporta in modo sorprendente
 * dentro a una griglia, e un `div` in mezzo a una frase la spezza.
 */
$emme_tag = empty( $attributes['inRiga'] ) ? 'div' : 'span';

printf(
	'<%1$s %2$s>%3$s%4$s%5$s</%1$s>',
	$emme_tag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- deciso qui sopra fra due valori fissi.
	get_block_wrapper_attributes( array( 'class' => implode( ' ', $emme_classi ) ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	esc_html( $emme_prima ),
	esc_html( $emme_valore ),
	esc_html( $emme_dopo )
);
