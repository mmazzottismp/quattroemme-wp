<?php
/**
 * Quali tipi di contenuto e quali tassonomie esistono su questo sito.
 *
 * COSA SONO, in due righe.
 *
 * WordPress nasce con due tipi di contenuto - gli articoli e le pagine - e
 * con due modi di raggrupparli: le categorie e i tag. Per un catalogo di
 * prodotti, un archivio di eventi o un elenco di persone quei due non
 * bastano: servono «Prodotti», con dentro le famiglie e le forme, e servono
 * che siano cose a se', con il loro posto nella bacheca e il loro indirizzo.
 *
 * Fino a oggi quei tipi si dichiaravano scrivendo PHP. Questo modulo li fa
 * dichiarare dalla bacheca, come il modulo dei campi fa con i campi.
 *
 * Manuel, 22/11/2026: «io non so quali siti faro', non posso sapere quali
 * tassonomie mi occorreranno. Il plugin mi deve permettere di crearle a
 * piacimento, come e quando servono e con la struttura del caso.»
 *
 * COSA FA QUESTO FILE, e cosa fanno gli altri due.
 *
 * - `Definizioni` (qui): l'elenco di quello che esiste e **come si valida**.
 *   Della parte che decide non c'e' niente di WordPress se non la pulizia
 *   del testo, che le prove sostituiscono con una finta: cosi' si prova
 *   senza un sito acceso.
 * - `Registro`: li dichiara a WordPress, etichette comprese, e aggiorna gli
 *   indirizzi quando cambiano.
 * - `Schermata`: le due pagine dove si aggiungono e si tolgono.
 *
 * LE TRE COSE CHE NON SI POSSONO DISFARE, e che la schermata dice prima.
 *
 * 1. **Il nome interno non si cambia piu'.** Finisce negli indirizzi delle
 *    pagine e nella colonna `post_type` del database. Cambiarlo non rinomina
 *    niente: fa sparire tutto quello che era stato scritto col nome vecchio.
 * 2. **Ad albero o piatta si decide alla nascita.** Cambiarlo dopo lascia i
 *    termini con un genitore che nessuno mostra piu'.
 * 3. **Disattivando il plugin i contenuti restano ma non si vedono.** Il tipo
 *    non e' piu' dichiarato, quindi WordPress non sa che esiste: le righe
 *    nel database ci sono tutte e tornano riattivandolo.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

namespace Emme\Tipi;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * L'elenco dei tipi di contenuto e delle tassonomie definiti su questo sito.
 */
final class Definizioni {

	/**
	 * L'opzione che contiene i tipi di contenuto.
	 */
	public const OPZIONE_TIPI = 'emme_tipi';

	/**
	 * L'opzione che contiene le tassonomie.
	 */
	public const OPZIONE_TASSONOMIE = 'emme_tassonomie';

	/**
	 * L'interruttore che dice «gli indirizzi vanno rifatti».
	 *
	 * Vedi `Registro::riscrivi_se_serve()`.
	 */
	public const OPZIONE_INDIRIZZI = 'emme_tipi_indirizzi_da_rifare';

	/**
	 * Quanto puo' essere lungo il nome interno di un tipo di contenuto.
	 *
	 * VENTI, e non e' un numero scelto da noi: `register_post_type()` in
	 * `wp-includes/post.php` rifiuta quello che e' piu' lungo, con
	 * «Post type names must be between 1 and 20 characters in length.»
	 * Verificato sul nucleo 7.1.4.
	 */
	public const MASSIMO_NOME_TIPO = 20;

	/**
	 * Quanto puo' essere lungo il nome interno di una tassonomia.
	 *
	 * TRENTADUE, stessa storia: `register_taxonomy()` in
	 * `wp-includes/taxonomy.php` dice «Taxonomy names must be between 1 and
	 * 32 characters in length.»
	 */
	public const MASSIMO_NOME_TASSONOMIA = 32;

	/**
	 * Quanti tipi di contenuto al massimo.
	 *
	 * Non e' un limite tecnico. Oltre questo numero il menu della bacheca
	 * diventa una colonna da scorrere, e il problema non e' piu' il nostro.
	 */
	public const MASSIMO_TIPI = 20;

	/**
	 * Quante tassonomie al massimo.
	 */
	public const MASSIMO_TASSONOMIE = 30;

	/**
	 * I nomi di tipo di contenuto che WordPress usa gia' per se'.
	 *
	 * Letti dal nucleo 7.1.4, `create_initial_post_types()` in
	 * `wp-includes/post.php`. Dichiararne uno con questi nomi non aggiunge
	 * niente: sovrascrive un pezzo di WordPress, e il sito smette di
	 * funzionare in modi che non si collegano alla schermata da cui si e'
	 * partiti.
	 */
	public const TIPI_RISERVATI = array(
		'post',
		'page',
		'attachment',
		'revision',
		'nav_menu_item',
		'custom_css',
		'customize_changeset',
		'oembed_cache',
		'user_request',
		'wp_block',
		'wp_template',
		'wp_template_part',
		'wp_global_styles',
		'wp_navigation',
		'wp_font_family',
		'wp_font_face',
	);

	/**
	 * I nomi di tassonomia che WordPress usa gia' per se'.
	 *
	 * Letti da `create_initial_taxonomies()` in `wp-includes/taxonomy.php`.
	 */
	public const TASSONOMIE_RISERVATE = array(
		'category',
		'post_tag',
		'nav_menu',
		'link_category',
		'post_format',
		'wp_theme',
		'wp_template_part_area',
		'wp_pattern_category',
	);

	/**
	 * Il prefisso che non si puo' usare.
	 *
	 * `wp_` e' di WordPress per convenzione: non e' vietato dal nucleo, lo
	 * vietiamo noi. Un nome nostro che comincia cosi' sembra del nucleo a
	 * chiunque legga il database fra un anno.
	 */
	public const PREFISSO_VIETATO = 'wp_';

	/**
	 * Cosa puo' avere la schermata di scrittura di un tipo di contenuto.
	 *
	 * Sono i nomi di WordPress, non i nostri: finiscono tali e quali in
	 * `supports`. L'elenco e' corto apposta - sono quelli che hanno senso
	 * per un contenuto che qualcuno scrive.
	 */
	public const SUPPORTI = array(
		'title',
		'editor',
		'thumbnail',
		'excerpt',
		'custom-fields',
		'comments',
		'page-attributes',
		'revisions',
	);

	/**
	 * Quello che un tipo nuovo ha acceso se nessuno dice niente.
	 *
	 * @var string[]
	 */
	public const SUPPORTI_PREDEFINITI = array( 'title', 'editor', 'thumbnail' );

	/**
	 * Tutti i tipi di contenuto definiti, gia' validati.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function tipi(): array {
		$grezzi = get_option( self::OPZIONE_TIPI, array() );

		return self::valida_tipi( is_array( $grezzi ) ? $grezzi : array() );
	}

	/**
	 * Tutte le tassonomie definite, gia' validate.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function tassonomie(): array {
		$grezze = get_option( self::OPZIONE_TASSONOMIE, array() );

		return self::valida_tassonomie( is_array( $grezze ) ? $grezze : array() );
	}

	/**
	 * Valida e scrive i tipi di contenuto.
	 *
	 * Restituisce quello che e' stato scritto davvero, che puo' essere meno
	 * di quello che e' arrivato: chi chiama confronta e dice cos'e' stato
	 * scartato, invece di far sparire una riga in silenzio.
	 *
	 * @param array<int, mixed> $grezzi Le definizioni cosi' come arrivano.
	 * @return array<int, array<string, mixed>> Quelle buone.
	 */
	public static function salva_tipi( array $grezzi ): array {
		$buoni = self::valida_tipi( $grezzi );

		update_option( self::OPZIONE_TIPI, $buoni, false );
		self::indirizzi_da_rifare();

		return $buoni;
	}

	/**
	 * Valida e scrive le tassonomie.
	 *
	 * @param array<int, mixed> $grezze Le definizioni cosi' come arrivano.
	 * @return array<int, array<string, mixed>> Quelle buone.
	 */
	public static function salva_tassonomie( array $grezze ): array {
		$buone = self::valida_tassonomie( $grezze );

		update_option( self::OPZIONE_TASSONOMIE, $buone, false );
		self::indirizzi_da_rifare();

		return $buone;
	}

	/**
	 * Alza l'interruttore degli indirizzi.
	 *
	 * PERCHE' UN INTERRUTTORE E NON IL LAVORO SUBITO.
	 *
	 * Rifare le regole di riscrittura vuol dire riscrivere un'opzione grossa
	 * e rileggere tutti i tipi registrati. Qui, dentro al salvataggio della
	 * schermata, i tipi nuovi **non sono ancora dichiarati**: la
	 * dichiarazione avviene su `init`, e questa pagina gira dopo. Rifarle
	 * adesso vorrebbe dire scriverle senza il tipo appena aggiunto, cioe'
	 * una pagina che risponde «non trovato».
	 *
	 * Quindi si lascia un segno, e il giro dopo - quando tutto e' dichiarato
	 * - `Registro` lo vede e le rifa'.
	 */
	public static function indirizzi_da_rifare(): void {
		update_option( self::OPZIONE_INDIRIZZI, '1', false );
	}

	/**
	 * Tiene solo i tipi di contenuto sensati, e li mette in forma.
	 *
	 * E' la parte che decide, ed e' quella che va provata. Di WordPress qui
	 * dentro c'e' solo la pulizia del testo delle etichette (vedi
	 * `pulisci_etichetta()`), che nelle prove e' sostituita da una finta.
	 *
	 * @param array<int, mixed> $grezzi Le definizioni cosi' come arrivano.
	 * @return array<int, array<string, mixed>>
	 */
	public static function valida_tipi( array $grezzi ): array {
		$fuori = array();
		$visti = array();

		foreach ( $grezzi as $grezzo ) {
			if ( ! is_array( $grezzo ) ) {
				continue;
			}

			$nome = self::pulisci_nome_tipo( (string) ( $grezzo['nome'] ?? '' ) );

			if ( '' === $nome || isset( $visti[ $nome ] ) ) {
				continue;
			}

			$visti[ $nome ] = true;

			$plurale   = self::pulisci_etichetta( (string) ( $grezzo['plurale'] ?? '' ) );
			$singolare = self::pulisci_etichetta( (string) ( $grezzo['singolare'] ?? '' ) );

			/*
			 * SENZA NOME DA LEGGERE NON SI VA AVANTI.
			 *
			 * Il nome interno non si puo' usare come etichetta: nel menu
			 * della bacheca si leggerebbe «forma_costruttiva», e una
			 * schermata si giudica da li'. Il campo e' obbligatorio nel
			 * modulo e lo e' anche qui, perche' le definizioni possono
			 * arrivare anche da un'importazione.
			 */
			if ( '' === $plurale ) {
				continue;
			}

			$fuori[] = array(
				'nome'      => $nome,
				'plurale'   => $plurale,
				'singolare' => '' !== $singolare ? $singolare : $plurale,
				'icona'     => self::pulisci_icona( (string) ( $grezzo['icona'] ?? '' ) ),
				'adAlbero'  => ! empty( $grezzo['adAlbero'] ),
				'archivio'  => ! empty( $grezzo['archivio'] ),
				'supporti'  => self::pulisci_supporti( $grezzo['supporti'] ?? null ),
				'indirizzo' => self::pulisci_indirizzo( (string) ( $grezzo['indirizzo'] ?? '' ), $nome ),
			);

			if ( count( $fuori ) >= self::MASSIMO_TIPI ) {
				break;
			}
		}

		return $fuori;
	}

	/**
	 * Tiene solo le tassonomie sensate, e le mette in forma.
	 *
	 * @param array<int, mixed> $grezze Le definizioni cosi' come arrivano.
	 * @return array<int, array<string, mixed>>
	 */
	public static function valida_tassonomie( array $grezze ): array {
		$fuori = array();
		$viste = array();

		foreach ( $grezze as $grezza ) {
			if ( ! is_array( $grezza ) ) {
				continue;
			}

			$nome = self::pulisci_nome_tassonomia( (string) ( $grezza['nome'] ?? '' ) );

			if ( '' === $nome || isset( $viste[ $nome ] ) ) {
				continue;
			}

			$viste[ $nome ] = true;

			$plurale   = self::pulisci_etichetta( (string) ( $grezza['plurale'] ?? '' ) );
			$singolare = self::pulisci_etichetta( (string) ( $grezza['singolare'] ?? '' ) );

			if ( '' === $plurale ) {
				continue;
			}

			$fuori[] = array(
				'nome'      => $nome,
				'plurale'   => $plurale,
				'singolare' => '' !== $singolare ? $singolare : $plurale,
				'adAlbero'  => ! empty( $grezza['adAlbero'] ),
				'tipi'      => self::pulisci_tipi( $grezza['tipi'] ?? array() ),
				'indirizzo' => self::pulisci_indirizzo( (string) ( $grezza['indirizzo'] ?? '' ), $nome ),
			);

			if ( count( $fuori ) >= self::MASSIMO_TASSONOMIE ) {
				break;
			}
		}

		return $fuori;
	}

	/**
	 * Il nome che si legge a schermo, ripulito.
	 *
	 * PERCHE' NON BASTA `trim()`.
	 *
	 * Queste due parole non restano a casa nostra: diventano le **etichette**
	 * che si passano a `register_post_type()`, e da li' WordPress le stampa
	 * in decine di posti suoi - menu, titoli, messaggi, colonne - piu' quelli
	 * di ogni altro plugin installato. Noi le nostre schermate le scriviamo
	 * tutte protette, ma di quello che fanno gli altri non si risponde, e
	 * basta un posto che non protegge perche' un `<script>` scritto qui
	 * dentro diventi codice che gira nella bacheca di chi passa di li'.
	 *
	 * Chi puo' scriverlo e' un amministratore, che su un sito singolo puo'
	 * gia' mettere codice dove vuole: **su una rete di siti no**, perche' li'
	 * l'amministratore di un sito non ha quel potere, ce l'ha solo il
	 * super amministratore. Li' sarebbe un modo per prendersi piu' di quello
	 * che si ha.
	 *
	 * Costa una riga, e vale anche per le definizioni gia' salvate: `tipi()` e
	 * `tassonomie()` rifanno questa validazione **a ogni lettura**, quindi
	 * quello che e' gia' scritto nel database viene ripulito mentre si legge,
	 * senza bisogno di andarlo a correggere.
	 *
	 * Segnalato il 25/11/2026 da un controllo di sicurezza automatico.
	 *
	 * @param string $grezza Quello che e' stato scritto.
	 * @return string
	 */
	public static function pulisci_etichetta( string $grezza ): string {
		return sanitize_text_field( trim( $grezza ) );
	}

	/**
	 * Il nome interno di un tipo di contenuto, ripulito, o vuoto.
	 *
	 * @param string $grezzo Il nome cosi' come e' stato scritto.
	 * @return string
	 */
	public static function pulisci_nome_tipo( string $grezzo ): string {
		return self::pulisci_nome( $grezzo, self::MASSIMO_NOME_TIPO, self::TIPI_RISERVATI );
	}

	/**
	 * Il nome interno di una tassonomia, ripulito, o vuoto.
	 *
	 * @param string $grezzo Il nome cosi' come e' stato scritto.
	 * @return string
	 */
	public static function pulisci_nome_tassonomia( string $grezzo ): string {
		return self::pulisci_nome( $grezzo, self::MASSIMO_NOME_TASSONOMIA, self::TASSONOMIE_RISERVATE );
	}

	/**
	 * Le regole del nome interno, che valgono per tutti e due.
	 *
	 * LE REGOLE, E PERCHE'.
	 *
	 * - solo lettere minuscole, cifre, trattini e sottolineature: e' quello
	 *   che WordPress accetta in un indirizzo e in una variabile di query;
	 * - comincia con una lettera: un nome che comincia con una cifra diventa
	 *   ambiguo nelle regole di riscrittura, dove i numeri sono gia' le
	 *   pagine;
	 * - almeno due caratteri, e non piu' del massimo di WordPress;
	 * - non uno dei nomi che WordPress usa gia' per se';
	 * - non comincia con `wp_`.
	 *
	 * @param string   $grezzo    Il nome cosi' come e' stato scritto.
	 * @param int      $massimo   Quanto puo' essere lungo.
	 * @param string[] $riservati I nomi gia' presi.
	 * @return string Il nome buono, o stringa vuota.
	 */
	private static function pulisci_nome( string $grezzo, int $massimo, array $riservati ): string {
		$nome = strtolower( trim( $grezzo ) );

		if ( 1 !== preg_match( '/^[a-z][a-z0-9_-]{1,' . ( $massimo - 1 ) . '}$/', $nome ) ) {
			return '';
		}

		if ( in_array( $nome, $riservati, true ) ) {
			return '';
		}

		if ( str_starts_with( $nome, self::PREFISSO_VIETATO ) ) {
			return '';
		}

		return $nome;
	}

	/**
	 * Il pezzo di indirizzo sotto cui stanno le pagine.
	 *
	 * Vuoto vuol dire «come il nome interno», che e' quello che fa WordPress
	 * da solo. Si accettano anche i livelli: `catalogo/prodotti`.
	 *
	 * @param string $grezzo Quello che e' stato scritto.
	 * @param string $nome   Il nome interno, usato come ripiego.
	 * @return string
	 */
	public static function pulisci_indirizzo( string $grezzo, string $nome ): string {
		$pezzi = array();

		foreach ( explode( '/', strtolower( trim( $grezzo ) ) ) as $pezzo ) {
			$pulito = trim( $pezzo );

			if ( 1 === preg_match( '/^[a-z0-9][a-z0-9_-]*$/', $pulito ) ) {
				$pezzi[] = $pulito;
			}
		}

		return array() !== $pezzi ? implode( '/', $pezzi ) : $nome;
	}

	/**
	 * L'icona del menu.
	 *
	 * Solo i nomi delle icone di WordPress - `dashicons-qualcosa` - e il
	 * vuoto. Non si accetta un indirizzo: un'icona presa da fuori sarebbe
	 * una chiamata a un altro server a ogni schermata della bacheca, e in
	 * questo progetto non ce ne sono.
	 *
	 * @param string $grezza Quello che e' stato scritto.
	 * @return string
	 */
	public static function pulisci_icona( string $grezza ): string {
		$icona = strtolower( trim( $grezza ) );

		return 1 === preg_match( '/^dashicons-[a-z0-9-]{1,40}$/', $icona ) ? $icona : '';
	}

	/**
	 * Cosa ha la schermata di scrittura.
	 *
	 * Quello che non conosciamo si butta. Un elenco che resta vuoto diventa
	 * quello predefinito: un tipo senza nemmeno il titolo sarebbe una
	 * schermata bianca.
	 *
	 * @param mixed $grezzi Quello che e' arrivato.
	 * @return string[]
	 */
	public static function pulisci_supporti( mixed $grezzi ): array {
		if ( ! is_array( $grezzi ) ) {
			return self::SUPPORTI_PREDEFINITI;
		}

		$fuori = array();

		foreach ( $grezzi as $uno ) {
			if ( ! is_scalar( $uno ) ) {
				continue;
			}

			$pulito = strtolower( trim( (string) $uno ) );

			if ( in_array( $pulito, self::SUPPORTI, true ) && ! in_array( $pulito, $fuori, true ) ) {
				$fuori[] = $pulito;
			}
		}

		return array() !== $fuori ? $fuori : self::SUPPORTI_PREDEFINITI;
	}

	/**
	 * Su quali tipi di contenuto vale una tassonomia.
	 *
	 * Vuoto vuol dire «gli articoli», come per i campi: una tassonomia che
	 * non sta su niente non comparirebbe da nessuna parte, e chi l'ha appena
	 * creata la cercherebbe senza trovarla.
	 *
	 * I nomi si ripuliscono con le regole dei tipi, **meno quella dei
	 * riservati**: `post` e `page` sono riservati come nomi da creare, ma
	 * sono i primi due su cui si vuole mettere una tassonomia.
	 *
	 * @param mixed $grezzi Quello che e' arrivato.
	 * @return string[]
	 */
	public static function pulisci_tipi( mixed $grezzi ): array {
		if ( ! is_array( $grezzi ) ) {
			return array( 'post' );
		}

		$fuori = array();

		foreach ( $grezzi as $uno ) {
			if ( ! is_scalar( $uno ) ) {
				continue;
			}

			$pulito = strtolower( trim( (string) $uno ) );

			if ( 1 !== preg_match( '/^[a-z][a-z0-9_-]{1,' . ( self::MASSIMO_NOME_TIPO - 1 ) . '}$/', $pulito ) ) {
				continue;
			}

			if ( ! in_array( $pulito, $fuori, true ) ) {
				$fuori[] = $pulito;
			}
		}

		return array() !== $fuori ? $fuori : array( 'post' );
	}
}
