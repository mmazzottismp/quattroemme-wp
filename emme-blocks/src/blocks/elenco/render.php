<?php
/**
 * Resa sul sito dell'elenco di contenuti.
 *
 * COSA FA, IN UNA RIGA: prende gli articoli e ripete una volta per ognuno i
 * blocchi che ha dentro, dicendo loro di quale articolo si tratta.
 *
 * IL MECCANISMO E' QUELLO DEL NUCLEO, e non per pigrizia: e' l'unico modo
 * perche' i nostri blocchetti e quelli di WordPress funzionino **tutti e
 * due** dentro a questo elenco. Letto in
 * `wp-includes/blocks/post-template.php` il 15/11/2026, sono tre cose:
 *
 * 1. si filtra `render_block_context` con priorita' **1** - presto, cosi' chi
 *    filtra dopo vede i valori gia' messi;
 * 2. si rende una copia del blocco con il nome cambiato in qualcosa che non
 *    esiste (`core/null`), se no il blocco interno rifarebbe il proprio
 *    involucro una volta per articolo;
 * 3. si rende con `dynamic => false`, che disegna i blocchi dentro senza
 *    richiamare il render di questo.
 *
 * Sbagliarne una non da' errori: da' una pagina storta.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Contenuto interno, gia' reso da WordPress.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Un elenco senza niente dentro non ha una scheda da ripetere.
if ( ! isset( $block ) || ! $block instanceof WP_Block || array() === $block->parsed_block['innerBlocks'] ) {
	return '';
}

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );

if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

/*
 * EREDITARE, che e' quello che serve in uno stampo di archivio.
 *
 * Li' non si decide cosa pescare: lo dice l'indirizzo che il visitatore ha
 * aperto. Categoria News, pagina 2, risultati di una ricerca. Si riusa la
 * query principale invece di farne una nostra, se no l'elenco mostrerebbe
 * sempre la stessa cosa su tutti gli archivi.
 */
$emme_modo = \Emme\Elenco::paginazione( $attributes );

if ( ! empty( $attributes['eredita'] ) ) {
	global $wp_query;

	$emme_query = $wp_query;

	/*
	 * Qui il numero di pagina non lo decidiamo noi: sta nell'indirizzo
	 * (`/categoria/news/page/2/`) e WordPress ha gia' fatto la domanda
	 * giusta. Si leggono i due numeri e basta.
	 */
	$emme_pagina = max( 1, (int) get_query_var( 'paged' ) );
	$emme_pagine = max( 1, (int) $wp_query->max_num_pages );
	$emme_chiave = '';
} else {
	$emme_corrente = is_singular() ? (int) get_queried_object_id() : 0;

	/*
	 * IL NOME DEL PARAMETRO HA BISOGNO DI UN IDENTIFICATIVO, sempre.
	 *
	 * Un elenco inserito dall'editor ce l'ha: glielo da' `useEmmeId`. Ma
	 * `ensure_id` restituisce stringa vuota a un blocco senza stile e senza
	 * identificativo - per esempio uno scritto a mano in un pattern - e due
	 * elenchi cosi' nella stessa pagina si muoverebbero insieme. Si ripiega
	 * su un'impronta degli attributi, che e' stabile e diversa fra due
	 * elenchi che chiedono cose diverse.
	 */
	$emme_nome = '' !== $emme_id
		? $emme_id
		: substr( md5( (string) wp_json_encode( $attributes ) ), 0, 6 );

	$emme_chiave = \Emme\Elenco::chiave( $emme_nome );

	/*
	 * Qui invece la domanda e' nostra, e il numero di pagina viaggia in un
	 * parametro che porta il nome del blocco: due elenchi impaginati nella
	 * stessa pagina devono potersi muovere uno per volta.
	 *
	 * `wp_unslash` perche' WordPress aggiunge le barre rovesciate a quello
	 * che arriva, e il numero si legge dopo averle tolte. La pulizia vera
	 * la fa `pagina_chiesta`, che quello che non e' un numero lo butta.
	 */
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- e' un indirizzo da leggere, non un invio.
	$emme_chiesta = isset( $_GET ) && is_array( $_GET ) ? wp_unslash( $_GET ) : array();

	$emme_pagina = 'niente' === $emme_modo
		? 1
		: \Emme\Elenco::pagina_chiesta( $emme_chiesta, $emme_nome );

	$emme_query = new WP_Query( \Emme\Elenco::domanda( $attributes, $emme_corrente, $emme_pagina ) );

	$emme_pagine = 'niente' === $emme_modo
		? 1
		: \Emme\Elenco::pagine( (int) $emme_query->found_posts, $attributes );

	/*
	 * QUANDO NON TROVA NIENTE, WORDPRESS NON CONTA NEMMENO.
	 *
	 * Trovato misurando il 22/11/2026, chiedendo la pagina 99 di un elenco
	 * che ne ha cinque: compariva il messaggio «non c'e' niente qui» e
	 * **nessun collegamento**, cioe' nessun modo per tornare indietro. Il
	 * codice per mostrarli c'era ed era giusto; era il totale a essere zero.
	 *
	 * Il motivo sta in `WP_Query::set_found_posts()`, che comincia cosi':
	 *
	 *     if ( $query_vars['no_found_rows'] || ( is_array( $this->posts ) && ! $this->posts ) ) {
	 *         return;
	 *     }
	 *
	 * Niente articoli, nessun conteggio: `found_posts` resta a zero anche se
	 * di articoli ce ne sono tredici. E' ragionevole - risparmia una
	 * interrogazione quando non c'e' niente da impaginare - ma qui lascia
	 * chi e' finito fuori misura senza uscita.
	 *
	 * Si richiede allora il solo totale, e **solo in questo caso**: capita a
	 * chi scrive un indirizzo a mano o segue un collegamento vecchio, non a
	 * chi naviga.
	 */
	if ( 'niente' !== $emme_modo && $emme_pagina > 1 && 0 === (int) $emme_query->found_posts ) {
		$emme_conta                   = \Emme\Elenco::domanda( $attributes, $emme_corrente, 1 );
		$emme_conta['fields']         = 'ids';
		$emme_conta['posts_per_page'] = 1;

		// Dal principio, se no il totale sarebbe di nuovo parziale: i
		// saltati li toglie `pagine()`, che li deve trovare dentro.
		$emme_conta['offset'] = 0;

		$emme_sonda  = new WP_Query( $emme_conta );
		$emme_pagine = \Emme\Elenco::pagine( (int) $emme_sonda->found_posts, $attributes );
	}
}

/**
 * I collegamenti alle altre pagine, pronti da stampare.
 *
 * Fuori dal ciclo e prima di stamparlo, perche' serve in due punti: sotto
 * all'elenco pieno, e sotto al messaggio di un elenco vuoto. Il secondo caso
 * non e' teorico: chi arriva alla pagina 99 di un archivio che ne ha tre
 * vedrebbe una pagina vuota **senza un modo per tornare indietro**.
 *
 * @param string $modo   Come impaginare.
 * @param int    $pagina Pagina che si sta guardando.
 * @param int    $pagine Quante pagine ci sono.
 * @param string $chiave Nome del parametro, vuoto per chi eredita.
 * @param string $align  Allineamento del blocco: `wide`, `full` o vuoto.
 * @return string Il pezzo di pagina, oppure stringa vuota.
 */
$emme_pagine_html = static function ( string $modo, int $pagina, int $pagine, string $chiave, string $align ): string {
	if ( 'niente' === $modo || $pagine < 2 ) {
		return '';
	}

	$pezzi = paginate_links( \Emme\Elenco::argomenti_pagine( $pagina, $pagine, $chiave ) );

	if ( ! is_array( $pezzi ) || array() === $pezzi ) {
		return '';
	}

	/*
	 * A FRECCE si tengono solo i due agli estremi. Si riconoscono dalle
	 * classi che ci mette il nucleo - `prev page-numbers` e `next
	 * page-numbers` - invece di rifare i collegamenti a mano: quelli
	 * tengono conto dei permalink, delle sottocartelle e dei parametri gia'
	 * presenti nell'indirizzo, che e' il pezzo che si sbaglia.
	 */
	if ( 'frecce' === $modo ) {
		$pezzi = array_values(
			array_filter(
				$pezzi,
				static fn( $pezzo ) => str_contains( $pezzo, 'prev page-numbers' )
					|| str_contains( $pezzo, 'next page-numbers' )
			)
		);

		if ( array() === $pezzi ) {
			return '';
		}
	}

	/*
	 * I collegamenti prendono l'allineamento del blocco.
	 *
	 * Senza, un elenco largo quanto lo schermo si ritroverebbe i numeri
	 * stretti in mezzo, larghi quanto il testo: sembrano di un altro
	 * blocco. Le classi sono quelle di WordPress, cosi' il tema le tratta
	 * come tratta le sue.
	 */
	$allineamento = in_array( $align, array( 'wide', 'full' ), true ) ? ' align' . $align : '';

	return sprintf(
		'<nav class="emme-elenco__pagine emme-elenco__pagine--%1$s%2$s" aria-label="%3$s">%4$s</nav>',
		esc_attr( $modo ),
		esc_attr( $allineamento ),
		esc_attr__( 'Pages of this list', 'emme-blocks' ),
		implode( '', $pezzi ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- collegamenti prodotti da paginate_links().
	);
};

$emme_classi = array( 'emme-elenco' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

$emme_extra = array( 'class' => implode( ' ', $emme_classi ) );

/*
 * Quanto passa fra una scheda e l'altra sta sull'elenco e non sulle voci:
 * e' lo stesso numero per tutte, e scritto una volta sola si eredita.
 */
if ( \Emme\Elenco::scalare( $attributes ) > 0 ) {
	$emme_extra['style'] = '--emme-anim-scalare:' . \Emme\Elenco::scalare( $attributes ) . 'ms';
}

$emme_wrapper = get_block_wrapper_attributes( $emme_extra );

// --- niente da mostrare ------------------------------------------------------
if ( ! $emme_query->have_posts() ) {
	$emme_niente = trim( (string) ( $attributes['niente'] ?? '' ) );

	$emme_sotto = $emme_pagine_html( $emme_modo, $emme_pagina, $emme_pagine, $emme_chiave, (string) ( $attributes['align'] ?? '' ) );

	/*
	 * Senza un messaggio scritto, un elenco vuoto **sparisce**. E' voluto:
	 * la fascia «ultime news» di una Home, su un sito che non ha ancora
	 * notizie, non deve lasciare un riquadro vuoto con una scritta di
	 * servizio. Chi invece sta facendo un archivio scrive il messaggio.
	 *
	 * L'eccezione sono le pagine: se ci sono altre pagine, i collegamenti si
	 * mostrano comunque. Chi e' arrivato alla pagina 99 di un archivio che
	 * ne ha tre si trova una pagina vuota, e senza quei collegamenti non ha
	 * nessun modo per tornare indietro.
	 */
	if ( '' === $emme_niente && '' === $emme_sotto ) {
		return '';
	}

	printf(
		'<div %1$s>%2$s%3$s</div>',
		$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
		'' !== $emme_niente
			? '<p class="emme-elenco__niente">' . esc_html( $emme_niente ) . '</p>'
			: '',
		$emme_sotto // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- composto qui sopra, gia sanificato.
	);

	return;
}

// --- il ciclo ----------------------------------------------------------------
$emme_dentro  = '';
$emme_scalare = \Emme\Elenco::scalare( $attributes );
$emme_posto   = 0;

while ( $emme_query->have_posts() ) {
	$emme_query->the_post();

	$emme_copia = $block->parsed_block;

	// Vedi il punto 2 in cima: senza questo, ogni giro rifarebbe l'involucro
	// dell'elenco dentro all'elenco.
	$emme_copia['blockName'] = 'core/null';

	$emme_quale = (int) get_the_ID();
	$emme_tipo  = (string) get_post_type();

	$emme_dillo = static function ( $contesto ) use ( $emme_quale, $emme_tipo ) {
		$contesto['postId']   = $emme_quale;
		$contesto['postType'] = $emme_tipo;

		return $contesto;
	};

	add_filter( 'render_block_context', $emme_dillo, 1 );
	$emme_scheda = ( new WP_Block( $emme_copia ) )->render( array( 'dynamic' => false ) );
	remove_filter( 'render_block_context', $emme_dillo, 1 );

	/*
	 * Le classi dell'articolo sulla voce: `get_post_class()` aggiunge il
	 * tipo, le categorie, lo stato. Sono quelle che permettono di dare un
	 * aspetto diverso alle schede di una certa categoria senza toccare il
	 * blocco - una cosa che su un sito vero si finisce sempre per volere.
	 */
	/*
	 * IL POSTO DELLA VOCE, che in CSS un figlio non sa.
	 *
	 * Serve alla comparsa una dopo l'altra: la scheda e' disegnata una volta
	 * sola e ripetuta, quindi tutte le copie hanno lo stesso ritardo e
	 * compaiono insieme. Qui invece il posto si sa - siamo noi a ripeterle -
	 * e si scrive sulla voce. Si eredita, quindi arriva alla scheda anche se
	 * e' annidata.
	 *
	 * Si scrive SOLO quando serve: senza scalare, un attributo di stile su
	 * ogni voce sarebbe peso per niente.
	 */
	$emme_posti = $emme_scalare > 0
		? ' style="--emme-anim-posto:' . $emme_posto . '"'
		: '';

	$emme_dentro .= '<li class="' . esc_attr( implode( ' ', get_post_class( 'emme-elenco__voce' ) ) ) . '"'
		. $emme_posti // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- composto qui da un intero.
		. '>'
		. $emme_scheda
		. '</li>';

	++$emme_posto;
}

wp_reset_postdata();

$emme_sotto = $emme_pagine_html( $emme_modo, $emme_pagina, $emme_pagine, $emme_chiave, (string) ( $attributes['align'] ?? '' ) );

/*
 * LA LISTA RESTA L'INVOLUCRO, e i collegamenti le stanno accanto.
 *
 * Il primo tentativo era avvolgere lista e collegamenti in un `div` che
 * portasse le classi del blocco. Sbagliato, e in un modo che non da' nessun
 * errore: le regole del pannello Layout - «tre colonne», «a griglia» - sono
 * scritte proprio su quella classe. Spostandole sul `div` le colonne
 * avrebbero disposto **due** caselle, la lista e i numeri, invece delle
 * schede.
 *
 * Quindi i collegamenti escono come fratello della lista. E' permesso: la
 * resa di un blocco dinamico non deve avere per forza una radice sola.
 */
printf(
	'<ul %1$s>%2$s</ul>%3$s',
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$emme_dentro, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- composto dai blocchi interni, gia resi da WordPress.
	$emme_sotto // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- composto qui sopra, gia sanificato.
);
