<?php
/**
 * Prove dell'elenco di contenuti: la domanda che fa e come si impagina.
 *
 * QUESTE PROVE NON C'ERANO, e la classe era stata scritta apposta per
 * averle: «e' l'unico pezzo dell'elenco che si puo' provare senza disegnare
 * niente», dice il commento in testa a `inc/Elenco.php`. Dal 15/11/2026 al
 * 22/11/2026 quel pezzo non e' stato provato da nessuno.
 *
 * Girano senza WordPress: le tre funzioni del nucleo che servono sono
 * surrogate qui sotto, come in prove-moduli.php.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

/*
 * I SURROGATI, tenuti stretti di proposito.
 *
 * Dicono di si' solo a quello che su un sito vero esiste davvero, cosi' le
 * prove sul ripiego - «un tipo che non esiste diventa post» - provano
 * qualcosa invece di passare sempre.
 */
if ( ! function_exists( 'post_type_exists' ) ) {
	/**
	 * @param string $tipo Tipo di contenuto.
	 * @return bool
	 */
	function post_type_exists( string $tipo ): bool {
		return in_array( $tipo, array( 'post', 'page', 'evento', 'allegato' ), true );
	}
}

if ( ! function_exists( 'is_post_type_viewable' ) ) {
	/**
	 * @param string $tipo Tipo di contenuto.
	 * @return bool
	 */
	function is_post_type_viewable( string $tipo ): bool {
		// «allegato» esiste ma non si mostra: e' il caso che distingue le
		// due domande, che altrimenti sembrerebbero la stessa.
		return 'allegato' !== $tipo;
	}
}

if ( ! function_exists( 'taxonomy_exists' ) ) {
	/**
	 * @param string $tassonomia Nome della tassonomia.
	 * @return bool
	 */
	function taxonomy_exists( string $tassonomia ): bool {
		return in_array( $tassonomia, array( 'category', 'post_tag', 'genere' ), true );
	}
}

require_once dirname( __DIR__ ) . '/inc/Elenco.php';

use Emme\Elenco;

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_el( string $nome, mixed $atteso, mixed $ottenuto ): void {
	global $passate, $fallite;

	if ( $atteso === $ottenuto ) {
		++$passate;
		echo "  ok   $nome\n";

		return;
	}

	++$fallite;
	echo "  NO   $nome\n";
	echo '       atteso:   ' . str_replace( "\n", ' ', var_export( $atteso, true ) ) . "\n";
	echo '       ottenuto: ' . str_replace( "\n", ' ', var_export( $ottenuto, true ) ) . "\n";
}

echo "\nProve dell elenco di contenuti\n";
echo "==============================\n";

// ---------------------------------------------------------------------------
echo "\nLa domanda di base\n";

$base = Elenco::domanda( array() );

prova_el( 'di fabbrica chiede gli articoli', 'post', $base['post_type'] );
prova_el( 'solo quelli pubblicati', 'publish', $base['post_status'] );
prova_el( 'sei per volta', 6, $base['posts_per_page'] );
prova_el( 'dal piu recente', 'date', $base['orderby'] );
prova_el( 'in discesa', 'DESC', $base['order'] );
prova_el( 'senza partire da piu avanti', 0, $base['offset'] );

// Senza paginazione il totale non si chiede: e' una interrogazione in piu'
// al database su ogni pagina che contiene un elenco.
prova_el( 'e senza contare il totale', true, $base['no_found_rows'] );

// ---------------------------------------------------------------------------
echo "\nQuello che non esiste non si chiede\n";

prova_el(
	'un tipo inventato diventa articolo',
	'post',
	Elenco::domanda( array( 'tipo' => 'inventato' ) )['post_type']
);

prova_el(
	'un tipo che esiste si rispetta',
	'evento',
	Elenco::domanda( array( 'tipo' => 'evento' ) )['post_type']
);

prova_el(
	'un tipo che non si mostra in pagina diventa articolo',
	'post',
	Elenco::domanda( array( 'tipo' => 'allegato' ) )['post_type']
);

prova_el(
	'un ordine inventato diventa il piu recente',
	'date',
	Elenco::domanda( array( 'ordine' => 'inventato' ) )['orderby']
);

// ---------------------------------------------------------------------------
echo "\nI limiti non sono prudenza, sono protezione\n";

prova_el(
	'piu di cinquanta non se ne chiedono',
	Elenco::MASSIMO,
	Elenco::domanda( array( 'quanti' => 5000 ) )['posts_per_page']
);

prova_el( 'e meno di uno nemmeno', 1, Elenco::domanda( array( 'quanti' => 0 ) )['posts_per_page'] );
prova_el( 'un numero negativo diventa uno', 1, Elenco::domanda( array( 'quanti' => -8 ) )['posts_per_page'] );
prova_el( 'saltarne meno di zero non si puo', 0, Elenco::domanda( array( 'salta' => -3 ) )['offset'] );

// ---------------------------------------------------------------------------
echo "\nIl filtro per termine\n";

$filtrata = Elenco::domanda(
	array(
		'tassonomia' => 'category',
		'termini'    => array( 3, 7 ),
	)
);

prova_el( 'chiede la tassonomia giusta', 'category', $filtrata['tax_query'][0]['taxonomy'] );
prova_el( 'con i termini giusti', array( 3, 7 ), $filtrata['tax_query'][0]['terms'] );

prova_el(
	'una tassonomia inventata non filtra niente',
	false,
	isset( Elenco::domanda( array( 'tassonomia' => 'inventata', 'termini' => array( 3 ) ) )['tax_query'] )
);

prova_el(
	'e nemmeno una tassonomia senza termini',
	false,
	isset( Elenco::domanda( array( 'tassonomia' => 'category', 'termini' => array() ) )['tax_query'] )
);

// Quello che arriva dal pannello puo' essere sporco: voci vuote, testo.
prova_el(
	'i termini sporchi si puliscono',
	array( 5 ),
	Elenco::domanda( array( 'tassonomia' => 'category', 'termini' => array( 0, '5', 'ciao' ) ) )['tax_query'][0]['terms']
);

// ---------------------------------------------------------------------------
echo "\nL articolo che si sta leggendo\n";

prova_el(
	'si toglie, se lo si e chiesto',
	array( 42 ),
	Elenco::domanda( array( 'escludiCorrente' => true ), 42 )['post__not_in']
);

prova_el(
	'non si toglie se non lo si e chiesto',
	false,
	isset( Elenco::domanda( array( 'escludiCorrente' => false ), 42 )['post__not_in'] )
);

prova_el(
	'e fuori da un articolo non c e niente da togliere',
	false,
	isset( Elenco::domanda( array( 'escludiCorrente' => true ), 0 )['post__not_in'] )
);

// ---------------------------------------------------------------------------
/*
 * LA PAGINAZIONE, aggiunta il 22/11/2026.
 *
 * Il difetto che chiudeva: un archivio oltre i cinquanta articoli si fermava
 * li' e non lo diceva.
 */
echo "\nCome si impagina\n";

prova_el( 'di fabbrica non si impagina', 'niente', Elenco::paginazione( array() ) );
prova_el( 'a numeri, se lo si chiede', 'numeri', Elenco::paginazione( array( 'paginazione' => 'numeri' ) ) );
prova_el( 'a frecce, se lo si chiede', 'frecce', Elenco::paginazione( array( 'paginazione' => 'frecce' ) ) );
prova_el( 'un modo inventato non impagina', 'niente', Elenco::paginazione( array( 'paginazione' => 'inventato' ) ) );

/*
 * ORDINE CASUALE E PAGINAZIONE NON STANNO INSIEME.
 *
 * Ogni pagina rimescolerebbe: lo stesso articolo comparirebbe due volte e un
 * altro mai. Non da' nessun errore, da' un archivio che mente.
 */
prova_el(
	'col mescolato la paginazione si ignora',
	'niente',
	Elenco::paginazione( array( 'paginazione' => 'numeri', 'ordine' => 'casuale' ) )
);

prova_el(
	'ma chi eredita non sceglie l ordine, quindi si impagina',
	'numeri',
	Elenco::paginazione( array( 'paginazione' => 'numeri', 'ordine' => 'casuale', 'eredita' => true ) )
);

// ---------------------------------------------------------------------------
echo "\nIl numero di pagina arriva dall indirizzo\n";

prova_el( 'il parametro porta il nome del blocco', 'elenco-ab12cd-pagina', Elenco::chiave( 'ab12cd' ) );
prova_el( 'e si ripulisce di quello che non ci va', 'elenco-ab12-pagina', Elenco::chiave( 'AB/1 2' ) );

$chiave = Elenco::chiave( 'ab12cd' );

prova_el( 'senza parametro si sta alla prima', 1, Elenco::pagina_chiesta( array(), 'ab12cd' ) );
prova_el( 'il numero si legge', 3, Elenco::pagina_chiesta( array( $chiave => '3' ), 'ab12cd' ) );

/*
 * QUELLO CHE ARRIVA DALL'INDIRIZZO LO SCRIVE CHIUNQUE.
 *
 * Non e' un caso di scuola: un numero negativo diventerebbe un offset
 * negativo, e un offset negativo in SQL e' un errore che finisce in pagina.
 */
prova_el( 'zero diventa uno', 1, Elenco::pagina_chiesta( array( $chiave => '0' ), 'ab12cd' ) );
prova_el( 'un negativo diventa uno', 1, Elenco::pagina_chiesta( array( $chiave => '-5' ), 'ab12cd' ) );
prova_el( 'una parola diventa uno', 1, Elenco::pagina_chiesta( array( $chiave => 'due' ), 'ab12cd' ) );
prova_el( 'un elenco diventa uno', 1, Elenco::pagina_chiesta( array( $chiave => array( 9 ) ), 'ab12cd' ) );

// Due elenchi nella stessa pagina non si muovono insieme.
prova_el(
	'il parametro di un altro blocco non lo muove',
	1,
	Elenco::pagina_chiesta( array( Elenco::chiave( 'zzzzzz' ) => '4' ), 'ab12cd' )
);

// ---------------------------------------------------------------------------
echo "\nDa che punto comincia la pagina\n";

$impaginato = array( 'paginazione' => 'numeri', 'quanti' => 10 );

prova_el( 'la prima parte da zero', 0, Elenco::domanda( $impaginato, 0, 1 )['offset'] );
prova_el( 'la seconda parte da dieci', 10, Elenco::domanda( $impaginato, 0, 2 )['offset'] );
prova_el( 'la quinta parte da quaranta', 40, Elenco::domanda( $impaginato, 0, 5 )['offset'] );

/*
 * SALTARE E IMPAGINARE SI SOMMANO, e il conto lo facciamo noi.
 *
 * WordPress non li somma: `WP_Query::get_posts()` usa `offset` **oppure** il
 * numero di pagina, mai tutti e due. Passandoglieli entrambi, la pagina 2
 * mostrerebbe gli stessi articoli della 1.
 */
prova_el(
	'chi salta il primo, alla seconda pagina parte da undici',
	11,
	Elenco::domanda( array( 'paginazione' => 'numeri', 'quanti' => 10, 'salta' => 1 ), 0, 2 )['offset']
);

prova_el(
	'senza paginazione il numero di pagina non sposta niente',
	0,
	Elenco::domanda( array( 'quanti' => 10 ), 0, 7 )['offset']
);

// Il totale serve solo a chi impagina.
prova_el( 'chi impagina chiede il totale', false, Elenco::domanda( $impaginato )['no_found_rows'] );
prova_el( 'chi non impagina no', true, Elenco::domanda( array( 'quanti' => 10 ) )['no_found_rows'] );

// ---------------------------------------------------------------------------
/*
 * QUANTE PAGINE, e perche' non si usa `max_num_pages`.
 *
 * Quello di WordPress e' `ceil( found_posts / posts_per_page )` - letto in
 * `set_found_posts()` - e `found_posts` e' il totale che corrisponde,
 * **saltati compresi**. Con `salta` maggiore di zero promette una pagina in
 * piu' di quelle che esistono, e quella pagina aperta e' vuota.
 */
echo "\nQuante pagine vengono fuori\n";

$dieci = array( 'quanti' => 10 );

prova_el( 'venticinque in pagine da dieci fanno tre pagine', 3, Elenco::pagine( 25, $dieci ) );
prova_el( 'venti ne fanno due esatte', 2, Elenco::pagine( 20, $dieci ) );
prova_el( 'ventuno ne fanno tre', 3, Elenco::pagine( 21, $dieci ) );
prova_el( 'uno ne fa una', 1, Elenco::pagine( 1, $dieci ) );
prova_el( 'nessuno ne fa comunque una', 1, Elenco::pagine( 0, $dieci ) );

prova_el(
	'i saltati non contano come pagina',
	2,
	Elenco::pagine( 21, array( 'quanti' => 10, 'salta' => 1 ) )
);

prova_el(
	'e saltandone piu di quanti ce ne sono resta una pagina',
	1,
	Elenco::pagine( 3, array( 'quanti' => 10, 'salta' => 50 ) )
);

// ---------------------------------------------------------------------------
echo "\nGli argomenti dei collegamenti\n";

$suoi = Elenco::argomenti_pagine( 2, 5, 'elenco-ab12cd-pagina' );

prova_el( 'dicono quante pagine', 5, $suoi['total'] );
prova_el( 'e quale si sta guardando', 2, $suoi['current'] );
prova_el( 'col parametro nostro', '?elenco-ab12cd-pagina=%#%', $suoi['format'] );

// A pezzi, perche' le frecce si tengono e i numeri si buttano, o viceversa.
prova_el( 'e li vogliono a pezzi', 'array', $suoi['type'] );

$ereditati = Elenco::argomenti_pagine( 2, 5 );

prova_el(
	'chi eredita non impone nessun formato',
	false,
	isset( $ereditati['format'] )
);

/*
 * CHI E' FUORI MISURA SI FERMA UN PASSO OLTRE L'ULTIMA.
 *
 * Misurato il 22/11/2026 chiedendo la pagina 99 di un elenco che ne ha
 * cinque: «precedente» portava alla 98, cioe' a un'altra pagina vuota.
 */
prova_el(
	'la pagina 99 di cinque si ferma alla sesta',
	6,
	Elenco::argomenti_pagine( 99, 5, 'x' )['current']
);

// Non alla quinta: li' la quinta risulterebbe quella aperta e verrebbe
// stampata senza collegamento, cioe' senza il modo di arrivarci.
prova_el(
	'e non alla quinta, che resterebbe irraggiungibile',
	true,
	6 !== 5 && 6 === Elenco::argomenti_pagine( 99, 5, 'x' )['current']
);

prova_el( 'una pagina dentro misura resta dov e', 3, Elenco::argomenti_pagine( 3, 5, 'x' )['current'] );
prova_el( 'e lo zero diventa la prima', 1, Elenco::argomenti_pagine( 0, 5, 'x' )['current'] );

// ---------------------------------------------------------------------------
/*
 * UNA DOPO L'ALTRA.
 *
 * Il difetto che chiudeva: il ritardo di un'animazione e' uno solo per
 * blocco, e dentro a un elenco la scheda e' disegnata una volta e ripetuta.
 * Tutte le copie avevano quindi lo stesso ritardo e comparivano insieme.
 */
echo "\nUna scheda dopo l altra\n";

prova_el( 'di fabbrica compaiono insieme', 0, Elenco::scalare( array() ) );
prova_el( 'il numero scelto si rispetta', 120, Elenco::scalare( array( 'scalare' => 120 ) ) );

/*
 * IL MASSIMO E' 400, e non e' prudenza: con cinquanta schede per pagina,
 * mezzo secondo di scarto vuol dire che l'ultima arriva venticinque secondi
 * dopo la prima. Chi scorre vede una pagina mezza vuota.
 */
prova_el( 'sopra i 400 si taglia', 400, Elenco::scalare( array( 'scalare' => 5000 ) ) );
prova_el( 'un negativo diventa zero', 0, Elenco::scalare( array( 'scalare' => -50 ) ) );
prova_el( 'una parola diventa zero', 0, Elenco::scalare( array( 'scalare' => 'tanto' ) ) );
prova_el( 'e un numero scritto come testo si legge', 75, Elenco::scalare( array( 'scalare' => '75' ) ) );

/*
 * IL CONTO LO FA IL CSS, e queste due righe guardano che ci sia: la regola
 * deve sommare il ritardo del blocco al posto della voce per lo scarto.
 * Rimettendo `animation-delay: var(--emme-anim-ritardo, 0ms)` diventano
 * rosse.
 */
$animazioni = (string) @file_get_contents( __DIR__ . '/../shared/animazioni.css' );

prova_el(
	'il ritardo tiene conto del posto della voce',
	true,
	str_contains( $animazioni, 'var(--emme-anim-posto, 0) * var(--emme-anim-scalare, 0ms)' )
);

// Senza elenco attorno le due variabili non esistono, e i valori di ripiego
// riportano il conto al ritardo semplice: nessun blocco gia' costruito
// cambia comportamento.
prova_el(
	'e senza elenco attorno vale zero',
	true,
	str_contains( $animazioni, '--emme-anim-posto, 0' )
		&& str_contains( $animazioni, '--emme-anim-scalare, 0ms' )
);

// E il posto lo scrive chi ripete le schede, perche' in CSS un figlio il suo
// posto non lo sa.
$resa = (string) @file_get_contents( __DIR__ . '/../src/blocks/elenco/render.php' );

prova_el( 'il posto lo scrive l elenco su ogni voce', true, str_contains( $resa, '--emme-anim-posto:' ) );
prova_el( 'e lo scarto una volta sola sull elenco', true, str_contains( $resa, '--emme-anim-scalare:' ) );

echo "\n==============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
