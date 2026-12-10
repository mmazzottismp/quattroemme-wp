<?php
/**
 * Dichiara a WordPress i tipi di contenuto e le tassonomie definiti qui.
 *
 * PERCHE' LE ETICHETTE SI SCRIVONO TUTTE, UNA PER UNA.
 *
 * Verrebbe da passare solo `name` e `singular_name` e lasciare il resto a
 * WordPress. Non funziona: `WP_Post_Type::get_default_labels()` non deriva
 * niente dal nome che gli si da', ha due elenchi fissi - uno per gli
 * articoli, uno per le pagine - e usa quelli. Letto sul nucleo 7.1.4:
 *
 *     'add_new_item' => array( __( 'Add Post' ), __( 'Add Page' ) ),
 *     'edit_item'    => array( __( 'Edit Post' ), __( 'Edit Page' ) ),
 *     'not_found'    => array( __( 'No posts found.' ), ... ),
 *
 * Cioe': dentro a «Prodotti» si leggerebbe «Aggiungi articolo», «Modifica
 * articolo», «Nessun articolo trovato». Un tipo di contenuto fatto cosi'
 * funziona e sembra sbagliato, che e' il modo peggiore.
 *
 * QUANDO SI RIFANNO GLI INDIRIZZI.
 *
 * Un tipo nuovo non ha nessuna regola di riscrittura finche' qualcuno non le
 * rifa', e fino ad allora le sue pagine rispondono «non trovato» - mentre
 * nella bacheca sembra tutto a posto. Rifarle a ogni caricamento costerebbe
 * a ogni visita; si rifanno **una volta sola**, al primo giro dopo che la
 * schermata ha cambiato qualcosa, perche' li' i tipi nuovi sono gia'
 * dichiarati. Vedi `Definizioni::indirizzi_da_rifare()`.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

namespace Emme\Tipi;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra tipi di contenuto e tassonomie.
 */
final class Registro {

	/**
	 * I nomi che erano gia' presi da qualcun altro.
	 *
	 * Si riempie mentre si registra, e lo legge la schermata per dirlo: un
	 * tipo definito qui che non compare nella bacheca, senza nessun avviso,
	 * e' mezza giornata persa a cercare il guasto nel posto sbagliato.
	 *
	 * @var array{tipi: string[], tassonomie: string[]}
	 */
	public static array $saltati = array(
		'tipi'       => array(),
		'tassonomie' => array(),
	);

	/**
	 * Aggancia le tre chiamate.
	 *
	 * L'ORDINE CONTA, e sono tre priorita' diverse su `init`:
	 *
	 * - **5** i tipi di contenuto: devono esistere prima di tutto il resto;
	 * - **6** le tassonomie, che si attaccano ai tipi di sopra;
	 * - **99** gli indirizzi, che si rifanno quando tutto e' dichiarato,
	 *   anche quello che dichiarano gli altri plugin.
	 *
	 * I campi personalizzati stanno a 20 (vedi `inc/Campi/Registro.php`):
	 * cosi' un campo su un tipo nostro trova il tipo gia' li'.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'registra_tipi' ), 5 );
		add_action( 'init', array( self::class, 'registra_tassonomie' ), 6 );
		add_action( 'init', array( self::class, 'riscrivi_se_serve' ), 99 );
	}

	/**
	 * Dichiara ogni tipo di contenuto.
	 */
	public static function registra_tipi(): void {
		foreach ( Definizioni::tipi() as $tipo ) {
			/*
			 * NON SI CALPESTA CHI C'ERA PRIMA.
			 *
			 * `register_post_type()` con un nome gia' preso non protesta:
			 * sostituisce. Se un altro plugin ha gia' dichiarato quel nome,
			 * riscriverlo con le nostre impostazioni rompe il suo, e il
			 * guasto si vede altrove. Si salta, e la schermata lo dice.
			 */
			if ( post_type_exists( $tipo['nome'] ) ) {
				self::$saltati['tipi'][] = $tipo['nome'];
				continue;
			}

			register_post_type( $tipo['nome'], self::argomenti_tipo( $tipo ) );
		}
	}

	/**
	 * Dichiara ogni tassonomia.
	 */
	public static function registra_tassonomie(): void {
		foreach ( Definizioni::tassonomie() as $tassonomia ) {
			if ( taxonomy_exists( $tassonomia['nome'] ) ) {
				self::$saltati['tassonomie'][] = $tassonomia['nome'];
				continue;
			}

			register_taxonomy(
				$tassonomia['nome'],
				$tassonomia['tipi'],
				self::argomenti_tassonomia( $tassonomia )
			);
		}
	}

	/**
	 * Rifa' le regole di riscrittura, ma solo se qualcosa e' cambiato.
	 */
	public static function riscrivi_se_serve(): void {
		if ( '1' !== (string) get_option( Definizioni::OPZIONE_INDIRIZZI, '' ) ) {
			return;
		}

		delete_option( Definizioni::OPZIONE_INDIRIZZI );

		/*
		 * `false` vuol dire «non riscrivere il file .htaccess».
		 *
		 * Quel file lo tocca l'installazione, non un plugin: su molti
		 * server non e' nemmeno scrivibile, e il tentativo fallito finisce
		 * in un avviso che non c'entra niente con quello che si stava
		 * facendo. Le regole stanno nell'opzione `rewrite_rules`, ed e'
		 * quella che va aggiornata.
		 */
		flush_rewrite_rules( false );
	}

	/**
	 * Quando il plugin si accende.
	 *
	 * I tipi non sono ancora dichiarati mentre l'attivazione gira, quindi
	 * qui non si puo' fare altro che lasciare il segno: le regole si
	 * rifanno al primo caricamento, quando tutto c'e'.
	 */
	public static function acceso(): void {
		Definizioni::indirizzi_da_rifare();
	}

	/**
	 * Quando il plugin si spegne.
	 *
	 * SI CANCELLANO LE REGOLE, NON SI RIFANNO.
	 *
	 * Mentre la disattivazione gira i nostri tipi sono ancora dichiarati -
	 * il plugin e' caricato - quindi rifare le regole adesso le riscriverebbe
	 * **con** i nostri indirizzi dentro, cioe' esattamente quello che non si
	 * vuole. Cancellando l'opzione, WordPress le ricostruisce da solo al
	 * primo caricamento, e li' noi non ci siamo piu'.
	 */
	public static function spento(): void {
		delete_option( 'rewrite_rules' );
	}

	/**
	 * Gli argomenti con cui dichiarare un tipo di contenuto.
	 *
	 * @param array<string, mixed> $tipo La definizione, gia' validata.
	 * @return array<string, mixed>
	 */
	public static function argomenti_tipo( array $tipo ): array {
		$argomenti = array(
			'labels'       => self::etichette_tipo( (string) $tipo['plurale'], (string) $tipo['singolare'] ),
			'public'       => true,
			'show_ui'      => true,
			'show_in_menu' => true,

			/*
			 * `show_in_rest` E' OBBLIGATORIO, non un di piu'.
			 *
			 * L'editor a blocchi legge e scrive solo attraverso le API REST:
			 * un tipo senza questo si apre con l'editor vecchio, e tutti i
			 * blocchi di questo plugin non ci sono. E' la stessa lezione dei
			 * campi personalizzati, dove un tipo senza REST voleva dire un
			 * pannello che leggeva sempre vuoto.
			 */
			'show_in_rest' => true,
			'hierarchical' => (bool) $tipo['adAlbero'],
			'has_archive'  => (bool) $tipo['archivio'],
			'supports'     => $tipo['supporti'],
			'rewrite'      => array(
				'slug'       => $tipo['indirizzo'],
				'with_front' => false,
			),
		);

		/*
		 * UN TIPO AD ALBERO HA BISOGNO DEGLI ATTRIBUTI.
		 *
		 * Senza `page-attributes` non c'e' il campo «genitore», quindi
		 * l'albero si puo' dichiarare ma non si puo' costruire: tutte le
		 * voci restano in cima. Si accende da solo invece di lasciare a chi
		 * crea il tipo una spunta da indovinare.
		 */
		if ( $argomenti['hierarchical'] && ! in_array( 'page-attributes', $argomenti['supports'], true ) ) {
			$argomenti['supports'][] = 'page-attributes';
		}

		if ( '' !== $tipo['icona'] ) {
			$argomenti['menu_icon'] = $tipo['icona'];
		}

		return $argomenti;
	}

	/**
	 * Gli argomenti con cui dichiarare una tassonomia.
	 *
	 * @param array<string, mixed> $tassonomia La definizione, gia' validata.
	 * @return array<string, mixed>
	 */
	public static function argomenti_tassonomia( array $tassonomia ): array {
		return array(
			'labels'            => self::etichette_tassonomia(
				(string) $tassonomia['plurale'],
				(string) $tassonomia['singolare']
			),
			'public'            => true,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => (bool) $tassonomia['adAlbero'],
			'rewrite'           => array(
				'slug'         => $tassonomia['indirizzo'],
				'with_front'   => false,
				'hierarchical' => (bool) $tassonomia['adAlbero'],
			),
		);
	}

	/**
	 * Le etichette di un tipo di contenuto, costruite dai due nomi.
	 *
	 * @param string $plurale   Come si chiamano in tanti: «Prodotti».
	 * @param string $singolare Come si chiama uno: «Prodotto».
	 * @return array<string, string>
	 */
	public static function etichette_tipo( string $plurale, string $singolare ): array {
		return array(
			'name'                  => $plurale,
			'singular_name'         => $singolare,
			'menu_name'             => $plurale,
			'all_items'             => $plurale,
			/* translators: %s: the singular name of the content type, for example "Product". */
			'add_new_item'          => sprintf( __( 'Add %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the content type. */
			'edit_item'             => sprintf( __( 'Edit %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the content type. */
			'new_item'              => sprintf( __( 'New %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the content type. */
			'view_item'             => sprintf( __( 'View %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the plural name of the content type. */
			'view_items'            => sprintf( __( 'View %s', 'emme-blocks' ), $plurale ),
			/* translators: %s: the plural name of the content type. */
			'search_items'          => sprintf( __( 'Search %s', 'emme-blocks' ), $plurale ),
			/* translators: %s: the plural name of the content type, lowercased by the translator if needed. */
			'not_found'             => sprintf( __( 'No %s found.', 'emme-blocks' ), $plurale ),
			/* translators: %s: the plural name of the content type. */
			'not_found_in_trash'    => sprintf( __( 'No %s found in the Trash.', 'emme-blocks' ), $plurale ),
			/* translators: %s: the plural name of the content type. */
			'archives'              => sprintf( __( '%s archive', 'emme-blocks' ), $plurale ),
			/* translators: %s: the singular name of the content type. */
			'insert_into_item'      => sprintf( __( 'Insert into %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the content type. */
			'uploaded_to_this_item' => sprintf( __( 'Uploaded to this %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the content type. */
			'item_published'        => sprintf( __( '%s published.', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the content type. */
			'item_updated'          => sprintf( __( '%s updated.', 'emme-blocks' ), $singolare ),
			/* translators: %s: the plural name of the content type. */
			'parent_item_colon'     => sprintf( __( 'Parent %s:', 'emme-blocks' ), $singolare ),
		);
	}

	/**
	 * Le etichette di una tassonomia, costruite dai due nomi.
	 *
	 * @param string $plurale   Come si chiamano in tante: «Famiglie».
	 * @param string $singolare Come si chiama una: «Famiglia».
	 * @return array<string, string>
	 */
	public static function etichette_tassonomia( string $plurale, string $singolare ): array {
		return array(
			'name'              => $plurale,
			'singular_name'     => $singolare,
			'menu_name'         => $plurale,
			'all_items'         => $plurale,
			/* translators: %s: the singular name of the taxonomy, for example "Family". */
			'edit_item'         => sprintf( __( 'Edit %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the taxonomy. */
			'update_item'       => sprintf( __( 'Update %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the taxonomy. */
			'add_new_item'      => sprintf( __( 'Add %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the taxonomy. */
			'new_item_name'     => sprintf( __( 'Name of the new %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the taxonomy. */
			'parent_item'       => sprintf( __( 'Parent %s', 'emme-blocks' ), $singolare ),
			/* translators: %s: the singular name of the taxonomy. */
			'parent_item_colon' => sprintf( __( 'Parent %s:', 'emme-blocks' ), $singolare ),
			/* translators: %s: the plural name of the taxonomy. */
			'search_items'      => sprintf( __( 'Search %s', 'emme-blocks' ), $plurale ),
			/* translators: %s: the plural name of the taxonomy. */
			'not_found'         => sprintf( __( 'No %s found.', 'emme-blocks' ), $plurale ),
			/* translators: %s: the plural name of the taxonomy. */
			'no_terms'          => sprintf( __( 'No %s', 'emme-blocks' ), $plurale ),
			/* translators: %s: the plural name of the taxonomy. */
			'back_to_items'     => sprintf( __( 'Back to %s', 'emme-blocks' ), $plurale ),
		);
	}
}
