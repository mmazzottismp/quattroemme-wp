<?php
/**
 * Le domande dell'elenco: quali articoli, quanti, in che ordine.
 *
 * PERCHE' STA FUORI DAL RENDER
 *
 * Perche' e' l'unico pezzo dell'elenco che si puo' provare senza disegnare
 * niente: si danno gli attributi, si guarda la domanda che ne esce. Dentro a
 * `render.php` sarebbe mescolata al markup e si potrebbe controllare solo
 * guardando l'HTML, cioe' tardi e male.
 *
 * I LIMITI NON SONO PRUDENZA, SONO PROTEZIONE.
 *
 * `quanti` e' limitato a 50. Un elenco senza limite, messo in una pagina di
 * un sito con diecimila articoli, li carica tutti: la pagina non si apre
 * piu' e non c'e' nessun messaggio che spieghi perche'. Chi ha bisogno di
 * mostrarne di piu' usa la paginazione, non un numero piu' grande.
 *
 * LA PAGINAZIONE, aggiunta il 22/11/2026.
 *
 * Fino a quel giorno un archivio oltre i cinquanta articoli si fermava li',
 * e non lo diceva. Adesso `quanti` vuol dire «quanti per pagina» e sotto
 * all'elenco compaiono i numeri.
 *
 * Tre cose lette nel nucleo e non supposte, perche' sbagliarle non da'
 * errori - da' pagine che ripetono o saltano articoli:
 *
 *   1. **con `offset` impostato, WordPress ignora il numero di pagina.** In
 *      `WP_Query::get_posts()` il limite si scrive
 *      `LIMIT <offset>, <per_page>` **oppure** `LIMIT (page-1)*per_page,
 *      <per_page>`: o l'uno o l'altro. Noi abbiamo gia' `salta`, quindi
 *      l'offset ce lo calcoliamo tutto noi;
 *   2. **`max_num_pages` non tiene conto dell'offset.** In
 *      `set_found_posts()` e' `ceil( found_posts / posts_per_page )`, e
 *      `found_posts` e' il totale che corrisponde, saltati compresi. Con
 *      `salta` maggiore di zero esce una pagina di troppo, vuota. Anche
 *      questo conto ce lo facciamo noi;
 *   3. **senza `no_found_rows => false` non c'e' nessun totale**, e quindi
 *      nessun numero di pagine. Quella riga era gia' li' con scritto
 *      perche' un giorno sarebbe servita.
 *
 * E una combinazione che non ha senso: **ordine casuale e paginazione
 * insieme**. Ogni pagina rimescolerebbe, quindi lo stesso articolo
 * comparirebbe due volte e un altro mai. Non si vieta di scegliere le due
 * cose - si ignora la paginazione, e il pannello dice perche'.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

namespace Emme;

/**
 * Costruisce la domanda da fare a WordPress.
 */
final class Elenco {

	/**
	 * Quanti articoli al massimo puo' chiedere un elenco solo.
	 */
	public const MASSIMO = 50;

	/**
	 * I modi di ordinare, e come si traducono per WordPress.
	 *
	 * Le parole a sinistra sono quelle che si scelgono nel pannello; quelle a
	 * destra sono di WordPress. Tenerle separate vuol dire che il pannello
	 * puo' parlare come parla una persona - «dal piu' recente» - senza
	 * inventare niente sotto.
	 */
	private const ORDINI = array(
		'recenti' => array( 'orderby' => 'date', 'order' => 'DESC' ),
		'vecchi'  => array( 'orderby' => 'date', 'order' => 'ASC' ),
		'titolo'  => array( 'orderby' => 'title', 'order' => 'ASC' ),
		'casuale' => array( 'orderby' => 'rand', 'order' => 'DESC' ),
		'mano'    => array( 'orderby' => 'menu_order title', 'order' => 'ASC' ),
	);

	/**
	 * I modi di impaginare, cioe' cosa compare sotto all'elenco.
	 *
	 * - `niente`: l'elenco e' uno solo e finisce li'. E' quello di fabbrica,
	 *   cosi' nessun elenco gia' costruito cambia aspetto da solo;
	 * - `numeri`: 1 2 3 … con le frecce ai lati, come un archivio;
	 * - `frecce`: solo «precedente» e «successivo», per un diario dove i
	 *   numeri di pagina non dicono niente a nessuno.
	 */
	private const PAGINAZIONI = array( 'niente', 'numeri', 'frecce' );

	/**
	 * I modi di ordinare che il pannello offre.
	 *
	 * @return string[]
	 */
	public static function ordini(): array {
		return array_keys( self::ORDINI );
	}

	/**
	 * I modi di impaginare che il pannello offre.
	 *
	 * @return string[]
	 */
	public static function paginazioni(): array {
		return self::PAGINAZIONI;
	}

	/**
	 * Come va impaginato questo elenco, davvero.
	 *
	 * «Davvero» perche' non basta leggere l'attributo: con l'ordine casuale
	 * la paginazione si ignora, e il motivo sta in cima al file.
	 *
	 * @param array<string, mixed> $attributes Attributi del blocco.
	 * @return string Uno fra `niente`, `numeri`, `frecce`.
	 */
	public static function paginazione( array $attributes ): string {
		$modo = (string) ( $attributes['paginazione'] ?? 'niente' );

		if ( ! in_array( $modo, self::PAGINAZIONI, true ) ) {
			return 'niente';
		}

		// Chi eredita non sceglie l'ordine: lo decide l'indirizzo aperto.
		$ordine = empty( $attributes['eredita'] )
			? (string) ( $attributes['ordine'] ?? 'recenti' )
			: 'recenti';

		if ( 'casuale' === $ordine ) {
			return 'niente';
		}

		return $modo;
	}

	/**
	 * Il nome del parametro che porta il numero di pagina nell'indirizzo.
	 *
	 * UNO PER BLOCCO, e non per eleganza: due elenchi impaginati nella
	 * stessa pagina con lo stesso nome si muoverebbero insieme, e andando
	 * alla pagina 2 del primo si andrebbe alla 2 anche del secondo. Il
	 * nucleo risolve lo stesso problema allo stesso modo, con
	 * `query-<numero>-page`.
	 *
	 * @param string $emme_id Identificativo del blocco.
	 * @return string Il nome del parametro.
	 */
	public static function chiave( string $emme_id ): string {
		$pulito = preg_replace( '/[^a-z0-9]/', '', strtolower( $emme_id ) );

		return 'elenco-' . ( (string) $pulito ) . '-pagina';
	}

	/**
	 * Che pagina ha chiesto chi sta guardando.
	 *
	 * Prende l'elenco dei parametri invece di leggere `$_GET` da sola, cosi'
	 * si prova senza un browser e senza WordPress.
	 *
	 * @param array<string, mixed> $parametri Quello che arriva dall'indirizzo.
	 * @param string               $emme_id   Identificativo del blocco.
	 * @return int Il numero di pagina, almeno 1.
	 */
	public static function pagina_chiesta( array $parametri, string $emme_id ): int {
		$chiave = self::chiave( $emme_id );
		$grezzo = $parametri[ $chiave ] ?? 1;

		// Quello che arriva dall'indirizzo e' sempre testo, e puo' essere
		// qualunque cosa: una parola, un numero negativo, un elenco.
		if ( ! is_scalar( $grezzo ) ) {
			return 1;
		}

		return max( 1, (int) $grezzo );
	}

	/**
	 * Quante pagine vengono fuori.
	 *
	 * NON SI USA `max_num_pages` e il motivo sta in cima al file: quel conto
	 * non toglie i saltati, e con `salta` maggiore di zero promette una
	 * pagina in piu' di quelle che esistono - che aperta e' vuota.
	 *
	 * @param int                  $trovati    Quanti articoli corrispondono in tutto.
	 * @param array<string, mixed> $attributes Attributi del blocco.
	 * @return int Quante pagine, almeno 1.
	 */
	public static function pagine( int $trovati, array $attributes ): int {
		$quanti = max( 1, min( self::MASSIMO, (int) ( $attributes['quanti'] ?? 6 ) ) );
		$salta  = max( 0, (int) ( $attributes['salta'] ?? 0 ) );

		$restano = max( 0, $trovati - $salta );

		return max( 1, (int) ceil( $restano / $quanti ) );
	}

	/**
	 * Quanto passa fra la comparsa di una scheda e quella dopo.
	 *
	 * A COSA SERVE. Il ritardo di un'animazione e' uno solo per blocco, e
	 * dentro a un elenco la scheda e' disegnata una volta e ripetuta: tutte
	 * le schede hanno quindi lo stesso ritardo e compaiono **insieme**. Con
	 * questo numero ognuna aspetta un po' piu' della precedente.
	 *
	 * ZERO VUOL DIRE SPENTO, ed e' il valore di fabbrica: nessun elenco gia'
	 * costruito cambia comportamento.
	 *
	 * IL MASSIMO E' 400 MILLESIMI, e non e' prudenza. Con cinquanta schede
	 * per pagina, mezzo secondo di scarto vuol dire che l'ultima comparirebbe
	 * **venticinque secondi** dopo la prima: chi scorre vede una pagina
	 * mezza vuota e crede che il sito sia rotto.
	 *
	 * @param array<string, mixed> $attributes Attributi del blocco.
	 * @return int Millesimi di secondo, fra 0 e 400.
	 */
	public static function scalare( array $attributes ): int {
		$valore = $attributes['scalare'] ?? 0;

		if ( ! is_numeric( $valore ) ) {
			return 0;
		}

		return max( 0, min( 400, (int) $valore ) );
	}

	/**
	 * Gli argomenti da passare a `paginate_links()`.
	 *
	 * STA QUI E NON NEL RENDER perche' e' una decisione, non del disegno: si
	 * danno tre numeri e si guarda cosa ne esce, senza WordPress attorno.
	 *
	 * `type => array` serve a tutte e due le forme: per i numeri si incollano
	 * tutti i pezzi, per le frecce si tengono solo i due agli estremi. Cosi'
	 * gli indirizzi li costruisce sempre il nucleo e non li scriviamo noi -
	 * che con i permalink, le sottocartelle e i parametri gia' presenti
	 * nell'indirizzo e' un lavoro che si sbaglia.
	 *
	 * @param int    $pagina Pagina che si sta guardando.
	 * @param int    $pagine Quante pagine ci sono in tutto.
	 * @param string $chiave Nome del parametro, oppure stringa vuota per chi
	 *                       eredita: li' il numero di pagina sta
	 *                       nell'indirizzo e lo sa gia' WordPress.
	 * @return array<string, mixed> Argomenti per `paginate_links()`.
	 */
	public static function argomenti_pagine( int $pagina, int $pagine, string $chiave = '' ): array {
		$pagine = max( 1, $pagine );

		/*
		 * CHI E' FUORI MISURA SI FERMA UN PASSO OLTRE L'ULTIMA.
		 *
		 * Chiedendo la pagina 99 di un elenco che ne ha cinque, il
		 * collegamento «precedente» portava alla 98: un'altra pagina vuota.
		 * Fermando il conto a sei, «precedente» porta alla cinque, che e'
		 * l'ultima che esiste davvero.
		 *
		 * Non si riporta direttamente alla cinque perche' allora la cinque
		 * risulterebbe quella che si sta guardando, e verrebbe stampata
		 * senza collegamento: chi e' finito li' resterebbe senza il modo di
		 * arrivarci.
		 */
		$argomenti = array(
			'type'         => 'array',
			'total'        => $pagine,
			'current'      => min( max( 1, $pagina ), $pagine + 1 ),
			'prev_next'    => true,
			'end_size'     => 1,
			'mid_size'     => 2,
			'aria_current' => 'page',
		);

		/*
		 * Chi eredita non tocca niente: `paginate_links()` da solo guarda la
		 * domanda principale e l'indirizzo aperto, che e' esattamente
		 * quello che serve dentro a uno stampo di archivio.
		 */
		if ( '' !== $chiave ) {
			$argomenti['format'] = '?' . $chiave . '=%#%';
		}

		return $argomenti;
	}

	/**
	 * La domanda da fare a WordPress, a partire dagli attributi del blocco.
	 *
	 * @param array<string, mixed> $attributes Attributi del blocco.
	 * @param int                  $corrente   L'articolo che si sta leggendo, o 0.
	 * @param int                  $pagina     Che pagina mostrare, da 1 in su.
	 * @return array<string, mixed> Argomenti per WP_Query.
	 */
	public static function domanda( array $attributes, int $corrente = 0, int $pagina = 1 ): array {
		$tipo = (string) ( $attributes['tipo'] ?? 'post' );

		// Un tipo di contenuto che non esiste, o che non si mostra in
		// pagina, non si chiede: si ripiega sugli articoli.
		if ( ! post_type_exists( $tipo ) || ! is_post_type_viewable( $tipo ) ) {
			$tipo = 'post';
		}

		$quanti = (int) ( $attributes['quanti'] ?? 6 );
		$quanti = max( 1, min( self::MASSIMO, $quanti ) );

		$salta = max( 0, (int) ( $attributes['salta'] ?? 0 ) );

		$ordine = (string) ( $attributes['ordine'] ?? 'recenti' );
		$ordine = isset( self::ORDINI[ $ordine ] ) ? $ordine : 'recenti';

		$impagina = 'niente' !== self::paginazione( $attributes );
		$pagina   = $impagina ? max( 1, $pagina ) : 1;

		$domanda = array(
			'post_type'           => $tipo,
			'post_status'         => 'publish',
			'posts_per_page'      => $quanti,

			/*
			 * L'OFFSET SE LO CALCOLA TUTTO LUI, saltati e pagina insieme.
			 *
			 * Non si puo' passare `offset` e `paged` e sperare che WordPress
			 * li sommi: `WP_Query::get_posts()` usa l'uno **oppure**
			 * l'altro, e con `offset` impostato il numero di pagina non lo
			 * guarda nessuno. Chi lo scopre lo scopre vedendo la pagina 2
			 * mostrare gli stessi articoli della 1.
			 */
			'offset'              => $salta + ( $pagina - 1 ) * $quanti,
			'orderby'             => self::ORDINI[ $ordine ]['orderby'],
			'order'               => self::ORDINI[ $ordine ]['order'],
			'ignore_sticky_posts' => true,

			/*
			 * Il conteggio totale si chiede SOLO se serve a qualcosa.
			 *
			 * E' una seconda interrogazione al database su ogni pagina che
			 * contiene un elenco: per una fascia «ultime tre notizie» e'
			 * lavoro buttato. Con la paginazione invece e' l'unico modo di
			 * sapere quante pagine ci sono.
			 */
			'no_found_rows'       => ! $impagina,
		);

		// Il filtro per termine: «solo gli articoli della categoria Eventi».
		$tassonomia = (string) ( $attributes['tassonomia'] ?? '' );
		$termini    = $attributes['termini'] ?? array();

		if ( '' !== $tassonomia && is_array( $termini ) && array() !== $termini && taxonomy_exists( $tassonomia ) ) {
			$puliti = array_values( array_filter( array_map( 'intval', $termini ) ) );

			if ( array() !== $puliti ) {
				$domanda['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => $tassonomia,
						'field'    => 'term_id',
						'terms'    => $puliti,
					),
				);
			}
		}

		/*
		 * L'ARTICOLO CHE SI STA GIA' LEGGENDO SI TOGLIE, di fabbrica.
		 *
		 * Serve al caso piu' comune di tutti: «altri articoli» in fondo alla
		 * pagina di un articolo. Trovarci dentro quello che si sta leggendo
		 * e' il genere di dettaglio che nessuno nota mentre costruisce e che
		 * tutti notano guardando il sito finito.
		 */
		if ( $corrente > 0 && ! empty( $attributes['escludiCorrente'] ) ) {
			$domanda['post__not_in'] = array( $corrente );
		}

		return $domanda;
	}
}
