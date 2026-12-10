<?php
/**
 * Le due pagine dove si decide quali tipi di contenuto e quali tassonomie
 * esistono su questo sito.
 *
 * Stanno in «quattroemme > Tipi di contenuto» e «quattroemme > Tassonomie».
 *
 * PERCHE' DUE PAGINE E NON UNA.
 *
 * Sono due cose diverse e si creano in due momenti diversi: prima il tipo
 * («Prodotti»), poi i modi di raggrupparlo («Famiglia», «Forma»). In una
 * pagina sola le due tabelle si somigliano abbastanza da confondersi, e un
 * nome interno scritto nella tabella sbagliata e' un errore che non si
 * disfa.
 *
 * PERCHE' NON C'E' UNA RIGA DI JAVASCRIPT.
 *
 * Stessa ragione del modulo dei campi: e' un modulo normale, di quelli che
 * il browser sa gia' mandare, e la conferma prima di togliere e' un secondo
 * giro di pagina invece della finestrella del browser. Si legge con calma
 * cosa succede, invece di doverlo decidere dentro a un riquadro.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

namespace Emme\Tipi;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Il menu e le due pagine dei tipi di contenuto e delle tassonomie.
 */
final class Schermata {

	/**
	 * La chiave della pagina dei tipi di contenuto.
	 */
	public const PAGINA_TIPI = 'emme-tipi';

	/**
	 * La chiave della pagina delle tassonomie.
	 */
	public const PAGINA_TASSONOMIE = 'emme-tassonomie';

	/**
	 * Il permesso che serve per aprirle.
	 *
	 * Dichiarare un tipo di contenuto cambia la bacheca di tutti e gli
	 * indirizzi del sito: e' un'impostazione del sito, non un contenuto.
	 */
	public const PERMESSO = 'manage_options';

	/**
	 * Quante righe vuote offrire per aggiungerne di nuovi.
	 *
	 * UNA, come nei campi, e la decisione e' di Manuel (18/11/2026): «se ne
	 * aggiunge una alla volta, altrimenti dopo il salva vedere sempre tutto
	 * il mappazzone di righe vuote da' fastidio».
	 */
	public const RIGHE_VUOTE = 1;

	/**
	 * Le icone offerte nella tendina.
	 *
	 * Sono quelle di WordPress, che arrivano col carattere delle icone gia'
	 * caricato nella bacheca: nessuna fotografia da caricare, nessuna
	 * chiamata a un altro server. L'elenco e' corto apposta - e' una
	 * scelta, non un catalogo da sfogliare.
	 *
	 * Una definizione importata puo' contenere un'icona che non e' qui:
	 * resta valida (vedi `Definizioni::pulisci_icona()`) e la tendina la
	 * mostra lo stesso, aggiunta in fondo.
	 *
	 * @var string[]
	 */
	public const ICONE = array(
		'dashicons-admin-post',
		'dashicons-admin-page',
		'dashicons-cart',
		'dashicons-products',
		'dashicons-portfolio',
		'dashicons-calendar-alt',
		'dashicons-location',
		'dashicons-groups',
		'dashicons-businessperson',
		'dashicons-building',
		'dashicons-hammer',
		'dashicons-screenoptions',
		'dashicons-format-gallery',
		'dashicons-format-video',
		'dashicons-book',
		'dashicons-megaphone',
		'dashicons-star-filled',
		'dashicons-tag',
		'dashicons-category',
		'dashicons-media-document',
	);

	/**
	 * Aggancia il menu.
	 *
	 * PRIORITA' 11, dopo quella dei campi: il menu «quattroemme» lo crea
	 * `Emme\Campi\Schermata` a priorita' normale, e una sottovoce aggiunta
	 * prima che il menu esista non si attacca da nessuna parte.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 11 );
	}

	/**
	 * Aggiunge le due voci sotto «quattroemme».
	 *
	 * IL SALVATAGGIO NON SI FA QUI DENTRO, SI FA PRIMA.
	 *
	 * `add_submenu_page()` restituisce il nome dell'aggancio della pagina, e
	 * su `load-<aggancio>` WordPress chiama prima di qualunque altra cosa -
	 * prima ancora che la bacheca cominci a scrivere l'HTML. E' li' che si
	 * salva, perche' serve poter mandare la pagina su se stessa, e un rinvio
	 * si puo' chiedere solo finche' non e' stato scritto niente. Vedi
	 * `carica()`.
	 */
	public static function menu(): void {
		$aggancio_tipi = add_submenu_page(
			\Emme\Campi\Schermata::PAGINA,
			__( 'Content types', 'emme-blocks' ),
			__( 'Content types', 'emme-blocks' ),
			self::PERMESSO,
			self::PAGINA_TIPI,
			array( self::class, 'disegna_tipi' )
		);

		$aggancio_tassonomie = add_submenu_page(
			\Emme\Campi\Schermata::PAGINA,
			__( 'Taxonomies', 'emme-blocks' ),
			__( 'Taxonomies', 'emme-blocks' ),
			self::PERMESSO,
			self::PAGINA_TASSONOMIE,
			array( self::class, 'disegna_tassonomie' )
		);

		/*
		 * Quando il permesso manca, `add_submenu_page()` risponde `false` e la
		 * pagina non esiste: non c'e' niente a cui agganciarsi.
		 */
		if ( is_string( $aggancio_tipi ) && '' !== $aggancio_tipi ) {
			add_action(
				'load-' . $aggancio_tipi,
				static function (): void {
					self::carica( 'tipi' );
				}
			);
		}

		if ( is_string( $aggancio_tassonomie ) && '' !== $aggancio_tassonomie ) {
			add_action(
				'load-' . $aggancio_tassonomie,
				static function (): void {
					self::carica( 'tassonomie' );
				}
			);
		}
	}

	/**
	 * Salva, e rimanda la pagina su se stessa.
	 *
	 * PERCHE' IL RINVIO, e non si salva mentre si disegna.
	 *
	 * Manuel, 25/11/2026: «Prodotti e' comparso, ma ho dovuto refreshare la
	 * pagina». Aveva ragione, e il motivo e' preciso: **il menu della bacheca
	 * si costruisce prima**, su `admin_menu`, e il salvataggio avveniva dopo,
	 * mentre la pagina si disegnava. Il tipo nuovo esisteva ma il menu era
	 * gia' stato scritto senza di lui.
	 *
	 * Salvando qui e rimandando la pagina su se stessa, il giro dopo e' una
	 * richiesta nuova: i tipi si dichiarano su `init`, il menu si costruisce
	 * dopo, e la voce c'e'.
	 *
	 * In piu' si toglie un fastidio che c'era da sempre: dopo un salvataggio,
	 * premere F5 **rimandava il modulo**, e il browser chiedeva conferma.
	 * Adesso l'indirizzo e' un indirizzo normale, e ricaricarlo non rifa'
	 * niente.
	 *
	 * @param string $quale `tipi` o `tassonomie`.
	 */
	public static function carica( string $quale ): void {
		if ( ! isset( $_POST[ $quale ] ) && ! isset( $_POST['togli'] ) ) {
			return;
		}

		self::controlla_permesso();
		check_admin_referer( 'emme_' . $quale . '_salva' );

		$togli = '';

		if ( isset( $_POST['togli'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- la pulizia del nome e' la sanificazione.
			$grezzo = (string) wp_unslash( $_POST['togli'] );

			$togli = 'tipi' === $quale
				? Definizioni::pulisci_nome_tipo( $grezzo )
				: Definizioni::pulisci_nome_tassonomia( $grezzo );
		}

		if ( '' !== $togli && ! empty( $_POST['conferma'] ) ) {
			$esito = self::togli_davvero( $quale, $togli );
		} else {
			/*
			 * Il pulsante «Togli» manda anche tutto il resto della tabella: si
			 * salva prima, cosi' quello che era stato scritto nelle altre
			 * righe non va perso mentre si pensa alla conferma.
			 */
			$esito = isset( $_POST[ $quale ] )
				? self::salva_le_righe( $quale )
				: array(
					'esito'    => '',
					'quanti'   => 0,
					'scartate' => 0,
					'nome'     => '',
				);

			$esito['togliere'] = $togli;
		}

		$pagina = 'tipi' === $quale ? self::PAGINA_TIPI : self::PAGINA_TASSONOMIE;

		wp_safe_redirect(
			add_query_arg(
				self::argomenti_esito( $esito ),
				admin_url( 'admin.php?page=' . $pagina )
			)
		);

		exit;
	}

	/**
	 * La pagina dei tipi di contenuto.
	 */
	public static function disegna_tipi(): void {
		self::controlla_permesso();

		$esito = self::messaggio_da_argomenti( 'tipi', self::dalla_query() );
		$tipi  = Definizioni::tipi();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Content types', 'emme-blocks' ) . '</h1>';

		echo '<p>' . esc_html__(
			'WordPress is born with articles and pages. A content type is a third kind of its own: Products, Events, People. It gets its own place in the dashboard, its own address on the site, and the quattroemme "List" block can draw it.',
			'emme-blocks'
		) . '</p>';

		self::avviso_irreversibile();
		self::avviso_saltati( Registro::$saltati['tipi'], true );
		self::avviso_esito( $esito );

		if ( '' !== $esito['da_togliere'] ) {
			self::conferma_togli_tipo( $esito['da_togliere'], $tipi );
		}

		echo '<form method="post">';
		wp_nonce_field( 'emme_tipi_salva' );

		echo '<table class="widefat striped" style="margin-top:1em">';
		self::intestazione(
			array(
				__( 'Internal name', 'emme-blocks' ),
				__( 'Plural label', 'emme-blocks' ),
				__( 'Singular label', 'emme-blocks' ),
				__( 'Structure', 'emme-blocks' ),
				__( 'Icon', 'emme-blocks' ),
				__( 'Writing screen', 'emme-blocks' ),
				__( 'Address', 'emme-blocks' ),
				__( 'Remove', 'emme-blocks' ),
			)
		);
		echo '<tbody>';

		$riga = 0;

		foreach ( $tipi as $tipo ) {
			self::riga_tipo( $riga, $tipo );
			++$riga;
		}

		for ( $vuota = 0; $vuota < self::RIGHE_VUOTE; $vuota++ ) {
			self::riga_tipo( $riga, null );
			++$riga;
		}

		echo '</tbody></table>';

		submit_button( __( 'Save content types', 'emme-blocks' ) );

		echo '</form>';
		echo '</div>';
	}

	/**
	 * La pagina delle tassonomie.
	 */
	public static function disegna_tassonomie(): void {
		self::controlla_permesso();

		$esito      = self::messaggio_da_argomenti( 'tassonomie', self::dalla_query() );
		$tassonomie = Definizioni::tassonomie();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Taxonomies', 'emme-blocks' ) . '</h1>';

		echo '<p>' . esc_html__(
			'A taxonomy is a way of grouping content. Categories and tags are the two WordPress is born with: a taxonomy of your own does the same job with your words, for example Family or Shape on a catalogue of products.',
			'emme-blocks'
		) . '</p>';

		echo '<p>' . esc_html__(
			'Flat or tree is the choice that matters. Flat is a list of labels side by side, like tags. A tree has terms inside other terms, like categories: Motors, and inside it Asynchronous and Synchronous. One taxonomy is one of the two, and the same content can carry several taxonomies at once.',
			'emme-blocks'
		) . '</p>';

		self::avviso_irreversibile();
		self::avviso_saltati( Registro::$saltati['tassonomie'], false );
		self::avviso_esito( $esito );

		if ( '' !== $esito['da_togliere'] ) {
			self::conferma_togli_tassonomia( $esito['da_togliere'], $tassonomie );
		}

		echo '<form method="post">';
		wp_nonce_field( 'emme_tassonomie_salva' );

		echo '<table class="widefat striped" style="margin-top:1em">';
		self::intestazione(
			array(
				__( 'Internal name', 'emme-blocks' ),
				__( 'Plural label', 'emme-blocks' ),
				__( 'Singular label', 'emme-blocks' ),
				__( 'Structure', 'emme-blocks' ),
				__( 'Where it applies', 'emme-blocks' ),
				__( 'Address', 'emme-blocks' ),
				__( 'Remove', 'emme-blocks' ),
			)
		);
		echo '<tbody>';

		$riga = 0;

		foreach ( $tassonomie as $tassonomia ) {
			self::riga_tassonomia( $riga, $tassonomia );
			++$riga;
		}

		for ( $vuota = 0; $vuota < self::RIGHE_VUOTE; $vuota++ ) {
			self::riga_tassonomia( $riga, null );
			++$riga;
		}

		echo '</tbody></table>';

		submit_button( __( 'Save taxonomies', 'emme-blocks' ) );

		echo '</form>';
		echo '</div>';
	}

	/**
	 * Ferma chi non ha il permesso.
	 */
	private static function controlla_permesso(): void {
		if ( ! current_user_can( self::PERMESSO ) ) {
			wp_die( esc_html__( 'You are not allowed to manage content types.', 'emme-blocks' ) );
		}
	}

	/**
	 * Le tre cose che non si possono disfare, dette prima di farle.
	 *
	 * Sta in cima a tutte e due le pagine, sempre, e non si puo' chiudere:
	 * non e' il resoconto di un'operazione andata bene, e' quello che serve
	 * sapere **prima** di premere Salva.
	 */
	private static function avviso_irreversibile(): void {
		echo '<div class="notice notice-info"><p><strong>'
			. esc_html__( 'Three things that cannot be undone later.', 'emme-blocks' )
			. '</strong></p><ol style="margin-left:1.5em">';

		echo '<li>' . esc_html__(
			'The internal name is forever. It ends up in the addresses of the pages and in the database. Changing it later does not rename anything: it hides everything that was written under the old name.',
			'emme-blocks'
		) . '</li>';

		echo '<li>' . esc_html__(
			'Flat or tree is decided at birth. Switching afterwards leaves terms with a parent nobody shows any more.',
			'emme-blocks'
		) . '</li>';

		echo '<li>' . esc_html__(
			'Deactivating this plugin makes the content invisible, not deleted. Nothing is lost: the rows stay in the database and come back when the plugin is active again. Until then, WordPress does not know that type exists.',
			'emme-blocks'
		) . '</li>';

		echo '</ol></div>';
	}

	/**
	 * Avvisa se un nome era gia' preso da qualcun altro.
	 *
	 * @param string[] $saltati I nomi che non siamo riusciti a dichiarare.
	 * @param bool     $sono_tipi Se sono tipi di contenuto o tassonomie.
	 */
	private static function avviso_saltati( array $saltati, bool $sono_tipi ): void {
		if ( array() === $saltati ) {
			return;
		}

		$elenco = implode( ', ', $saltati );

		$messaggio = $sono_tipi
			/* translators: %s: the internal names, separated by commas. */
			? __( 'These names were already taken by WordPress or by another plugin, so they are defined here but not declared by us: %s. Nothing of theirs has been touched. Give yours a different name.', 'emme-blocks' )
			/* translators: %s: the internal names, separated by commas. */
			: __( 'These taxonomy names were already taken by WordPress or by another plugin, so they are defined here but not declared by us: %s. Nothing of theirs has been touched. Give yours a different name.', 'emme-blocks' );

		echo '<div class="notice notice-error"><p>'
			. esc_html( sprintf( $messaggio, $elenco ) )
			. '</p></div>';
	}

	/**
	 * Mostra com'e' andato il salvataggio.
	 *
	 * @param array{messaggio: string, scartate: bool, da_togliere: string} $esito L'esito.
	 */
	private static function avviso_esito( array $esito ): void {
		if ( '' === $esito['messaggio'] ) {
			return;
		}

		$classe = $esito['scartate'] ? 'notice-warning' : 'notice-success';

		echo '<div class="notice ' . esc_attr( $classe ) . ' is-dismissible"><p>'
			. esc_html( $esito['messaggio'] ) . '</p></div>';
	}

	/**
	 * L'intestazione di una tabella.
	 *
	 * @param string[] $colonne I titoli delle colonne.
	 */
	private static function intestazione( array $colonne ): void {
		echo '<thead><tr>';

		foreach ( $colonne as $colonna ) {
			echo '<th scope="col">' . esc_html( $colonna ) . '</th>';
		}

		echo '</tr></thead>';
	}

	/**
	 * Una riga della tabella dei tipi di contenuto.
	 *
	 * @param int                       $indice Il numero della riga nel modulo.
	 * @param array<string, mixed>|null $tipo   Il tipo, o null per una riga vuota.
	 */
	private static function riga_tipo( int $indice, ?array $tipo ): void {
		$base    = 'tipi[' . $indice . ']';
		$esiste  = null !== $tipo;
		$nome    = (string) ( $tipo['nome'] ?? '' );

		echo '<tr>';

		/*
		 * IL NOME INTERNO DI UNO CHE C'E' GIA' NON SI PUO' RISCRIVERE.
		 *
		 * Non e' una precauzione esagerata: cambiarlo qui non rinominerebbe
		 * niente nel database, farebbe sparire tutti i contenuti scritti col
		 * nome di prima - e sembrerebbe una cancellazione. Chi vuole davvero
		 * cambiarlo toglie il tipo e ne fa un altro, che e' la stessa cosa
		 * ma detta a voce alta.
		 */
		echo '<td>';

		if ( $esiste ) {
			echo '<code>' . esc_html( $nome ) . '</code>';
			echo '<input type="hidden" name="' . esc_attr( $base . '[nome]' ) . '" value="' . esc_attr( $nome ) . '">';
		} else {
			echo '<input type="text" name="' . esc_attr( $base . '[nome]' ) . '" value=""'
				. ' maxlength="' . esc_attr( (string) Definizioni::MASSIMO_NOME_TIPO ) . '"'
				. ' pattern="[a-z][a-z0-9_-]+"'
				. ' placeholder="prodotto" class="regular-text">';
		}

		echo '</td>';

		echo '<td><input type="text" name="' . esc_attr( $base . '[plurale]' ) . '"'
			. ' value="' . esc_attr( (string) ( $tipo['plurale'] ?? '' ) ) . '"'
			. ' placeholder="' . esc_attr__( 'Products', 'emme-blocks' ) . '" class="regular-text"></td>';

		echo '<td><input type="text" name="' . esc_attr( $base . '[singolare]' ) . '"'
			. ' value="' . esc_attr( (string) ( $tipo['singolare'] ?? '' ) ) . '"'
			. ' placeholder="' . esc_attr__( 'Product', 'emme-blocks' ) . '" class="regular-text"></td>';

		echo '<td>';
		self::tendina_struttura(
			$base . '[adAlbero]',
			! empty( $tipo['adAlbero'] ),
			__( 'Flat, like articles', 'emme-blocks' ),
			__( 'Tree, like pages', 'emme-blocks' )
		);
		echo '<label style="display:block;white-space:nowrap;margin-top:.5em"><input type="checkbox"'
			. ' name="' . esc_attr( $base . '[archivio]' ) . '" value="1"'
			. checked( ! empty( $tipo['archivio'] ), true, false ) . '> '
			. esc_html__( 'It has an archive page', 'emme-blocks' ) . '</label>';
		echo '</td>';

		echo '<td>';
		self::tendina_icona( $base . '[icona]', (string) ( $tipo['icona'] ?? '' ) );
		echo '</td>';

		echo '<td>';

		$accesi = (array) ( $tipo['supporti'] ?? Definizioni::SUPPORTI_PREDEFINITI );

		foreach ( self::nomi_dei_supporti() as $chiave => $etichetta ) {
			echo '<label style="display:block;white-space:nowrap"><input type="checkbox"'
				. ' name="' . esc_attr( $base . '[supporti][]' ) . '"'
				. ' value="' . esc_attr( $chiave ) . '"'
				. checked( in_array( $chiave, $accesi, true ), true, false ) . '> '
				. esc_html( $etichetta ) . '</label>';
		}

		echo '</td>';

		echo '<td><input type="text" name="' . esc_attr( $base . '[indirizzo]' ) . '"'
			. ' value="' . esc_attr( (string) ( $tipo['indirizzo'] ?? '' ) ) . '"'
			. ' placeholder="' . esc_attr( self::placeholder_indirizzo( $nome ) ) . '" class="regular-text"></td>';

		echo '<td>';

		if ( $esiste ) {
			echo '<button type="submit" class="button-link button-link-delete"'
				. ' name="togli" value="' . esc_attr( $nome ) . '">'
				. esc_html__( 'Remove', 'emme-blocks' ) . '</button>';
		}

		echo '</td>';

		echo '</tr>';
	}

	/**
	 * Una riga della tabella delle tassonomie.
	 *
	 * @param int                       $indice     Il numero della riga nel modulo.
	 * @param array<string, mixed>|null $tassonomia La tassonomia, o null per una riga vuota.
	 */
	private static function riga_tassonomia( int $indice, ?array $tassonomia ): void {
		$base   = 'tassonomie[' . $indice . ']';
		$esiste = null !== $tassonomia;
		$nome   = (string) ( $tassonomia['nome'] ?? '' );

		echo '<tr>';

		echo '<td>';

		if ( $esiste ) {
			echo '<code>' . esc_html( $nome ) . '</code>';
			echo '<input type="hidden" name="' . esc_attr( $base . '[nome]' ) . '" value="' . esc_attr( $nome ) . '">';
		} else {
			echo '<input type="text" name="' . esc_attr( $base . '[nome]' ) . '" value=""'
				. ' maxlength="' . esc_attr( (string) Definizioni::MASSIMO_NOME_TASSONOMIA ) . '"'
				. ' pattern="[a-z][a-z0-9_-]+"'
				. ' placeholder="famiglia" class="regular-text">';
		}

		echo '</td>';

		echo '<td><input type="text" name="' . esc_attr( $base . '[plurale]' ) . '"'
			. ' value="' . esc_attr( (string) ( $tassonomia['plurale'] ?? '' ) ) . '"'
			. ' placeholder="' . esc_attr__( 'Families', 'emme-blocks' ) . '" class="regular-text"></td>';

		echo '<td><input type="text" name="' . esc_attr( $base . '[singolare]' ) . '"'
			. ' value="' . esc_attr( (string) ( $tassonomia['singolare'] ?? '' ) ) . '"'
			. ' placeholder="' . esc_attr__( 'Family', 'emme-blocks' ) . '" class="regular-text"></td>';

		echo '<td>';
		self::tendina_struttura(
			$base . '[adAlbero]',
			! empty( $tassonomia['adAlbero'] ),
			__( 'Flat, like tags', 'emme-blocks' ),
			__( 'Tree, like categories', 'emme-blocks' )
		);
		echo '</td>';

		echo '<td>';

		$scelti = (array) ( $tassonomia['tipi'] ?? array( 'post' ) );

		foreach ( self::tipi_disponibili() as $quale => $etichetta ) {
			echo '<label style="display:block;white-space:nowrap"><input type="checkbox"'
				. ' name="' . esc_attr( $base . '[tipi][]' ) . '"'
				. ' value="' . esc_attr( $quale ) . '"'
				. checked( in_array( $quale, $scelti, true ), true, false ) . '> '
				. esc_html( $etichetta ) . '</label>';
		}

		echo '</td>';

		echo '<td><input type="text" name="' . esc_attr( $base . '[indirizzo]' ) . '"'
			. ' value="' . esc_attr( (string) ( $tassonomia['indirizzo'] ?? '' ) ) . '"'
			. ' placeholder="' . esc_attr( self::placeholder_indirizzo( $nome ) ) . '" class="regular-text"></td>';

		echo '<td>';

		if ( $esiste ) {
			echo '<button type="submit" class="button-link button-link-delete"'
				. ' name="togli" value="' . esc_attr( $nome ) . '">'
				. esc_html__( 'Remove', 'emme-blocks' ) . '</button>';
		}

		echo '</td>';

		echo '</tr>';
	}

	/**
	 * Cosa scrivere in grigio nella casella dell'indirizzo.
	 *
	 * IL GRIGIO DI UNA CASELLA VUOTA E' UNA PROMESSA, e va mantenuta.
	 *
	 * Al primo giro, sulla riga nuova, c'era scritto `prodotti`. Ma lasciando
	 * la casella vuota l'indirizzo diventa il **nome interno**, cioe'
	 * `prodotto` al singolare: il grigio prometteva una cosa e il codice ne
	 * faceva un'altra. L'ha fatto vedere Manuel il 25/11/2026 mandando la
	 * fotografia della schermata, e nel collaudo non si era visto perche' la
	 * casella era stata riempita.
	 *
	 * Su una riga che esiste gia' il nome interno si sa, e si scrive quello.
	 * Su una riga nuova non si sa ancora - si sta scrivendo nella stessa riga
	 * - e allora si dice **cosa succede** invece di inventare un esempio.
	 *
	 * @param string $nome Il nome interno, se c'e' gia'.
	 * @return string
	 */
	public static function placeholder_indirizzo( string $nome ): string {
		return '' !== $nome ? $nome : __( 'like the internal name', 'emme-blocks' );
	}

	/**
	 * La tendina piatta/ad albero.
	 *
	 * E' UNA TENDINA E NON UNA SPUNTA, apposta. Una casella «ad albero» da
	 * spuntare si legge in un modo solo e lascia l'altro caso senza nome: con
	 * la tendina tutte e due le scelte hanno una parola scritta, e chi apre
	 * la pagina legge cosa ha adesso invece di dedurlo da una casella vuota.
	 *
	 * @param string $nome       Il nome del campo nel modulo.
	 * @param bool   $ad_albero  Com'e' adesso.
	 * @param string $dice_piatta Come si chiama «piatta» qui.
	 * @param string $dice_albero Come si chiama «ad albero» qui.
	 */
	private static function tendina_struttura( string $nome, bool $ad_albero, string $dice_piatta, string $dice_albero ): void {
		echo '<select name="' . esc_attr( $nome ) . '">';
		echo '<option value="0"' . selected( $ad_albero, false, false ) . '>' . esc_html( $dice_piatta ) . '</option>';
		echo '<option value="1"' . selected( $ad_albero, true, false ) . '>' . esc_html( $dice_albero ) . '</option>';
		echo '</select>';
	}

	/**
	 * La tendina dell'icona, con l'icona scelta disegnata accanto.
	 *
	 * @param string $nome   Il nome del campo nel modulo.
	 * @param string $icona  L'icona di adesso.
	 */
	private static function tendina_icona( string $nome, string $icona ): void {
		$offerte = self::ICONE;

		// Un'icona arrivata da altrove resta scegliibile invece di sparire
		// dalla tendina al primo salvataggio.
		if ( '' !== $icona && ! in_array( $icona, $offerte, true ) ) {
			$offerte[] = $icona;
		}

		echo '<select name="' . esc_attr( $nome ) . '">';
		echo '<option value=""' . selected( $icona, '', false ) . '>'
			. esc_html__( 'None', 'emme-blocks' ) . '</option>';

		foreach ( $offerte as $offerta ) {
			echo '<option value="' . esc_attr( $offerta ) . '"' . selected( $icona, $offerta, false ) . '>'
				. esc_html( str_replace( 'dashicons-', '', $offerta ) ) . '</option>';
		}

		echo '</select>';

		if ( '' !== $icona ) {
			echo ' <span class="dashicons ' . esc_attr( $icona ) . '" aria-hidden="true"></span>';
		}
	}

	/**
	 * I nomi di quello che puo' avere la schermata di scrittura.
	 *
	 * Le chiavi sono quelle di `Definizioni::SUPPORTI`, e una prova controlla
	 * che i due elenchi combacino: un supporto aggiunto li' e dimenticato
	 * qui sarebbe un supporto che nessuno puo' scegliere.
	 *
	 * @return array<string, string>
	 */
	public static function nomi_dei_supporti(): array {
		return array(
			'title'           => __( 'Title', 'emme-blocks' ),
			'editor'          => __( 'Content', 'emme-blocks' ),
			'thumbnail'       => __( 'Featured image', 'emme-blocks' ),
			'excerpt'         => __( 'Summary', 'emme-blocks' ),
			'custom-fields'   => __( 'Custom fields', 'emme-blocks' ),
			'comments'        => __( 'Comments', 'emme-blocks' ),
			'page-attributes' => __( 'Order and parent', 'emme-blocks' ),
			'revisions'       => __( 'Revisions', 'emme-blocks' ),
		);
	}

	/**
	 * I tipi di contenuto su cui ha senso mettere una tassonomia.
	 *
	 * Stessa regola della schermata dei campi: si chiede `show_in_rest`,
	 * perche' l'editor a blocchi legge e scrive solo da li', e si escludono
	 * per nome i tipi di servizio di WordPress - allegati, blocchi
	 * sincronizzati, modelli, menu - che non sono contenuti che qualcuno
	 * scrive.
	 *
	 * @return array<string, string>
	 */
	private static function tipi_disponibili(): array {
		$di_servizio = array( 'attachment', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_font_family', 'wp_font_face' );

		$fuori = array();

		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $tipo ) {
			if ( in_array( $tipo->name, $di_servizio, true ) || empty( $tipo->show_in_rest ) ) {
				continue;
			}

			$fuori[ $tipo->name ] = $tipo->labels->singular_name ?? $tipo->name;
		}

		return $fuori;
	}

	/**
	 * Il riquadro che chiede conferma prima di togliere un tipo di contenuto.
	 *
	 * DICE QUANTI CONTENUTI CI SONO DENTRO, che e' la domanda che si fa
	 * chiunque stia per cliccare. Togliere la definizione non cancella
	 * niente: i contenuti restano nel database e tornano a vedersi
	 * rimettendo il tipo con lo stesso nome interno.
	 *
	 * @param string                           $nome Il tipo da togliere.
	 * @param array<int, array<string, mixed>> $tipi I tipi definiti.
	 */
	private static function conferma_togli_tipo( string $nome, array $tipi ): void {
		$etichetta = self::etichetta_di( $nome, $tipi );
		$quanti    = self::quanti_contenuti( $nome );

		echo '<div class="notice notice-warning"><p><strong>'
			. esc_html(
				sprintf(
					/* translators: %s: the plural label of the content type. */
					__( 'Remove the content type %s?', 'emme-blocks' ),
					$etichetta
				)
			)
			. '</strong></p><p>'
			. esc_html(
				sprintf(
					/*
					 * translators: 1: the plural label of the content type, 2: how many items are written.
					 *
					 * E' UNA FRASE SOLA, non due forme di plurale: il nostro
					 * catalogo delle traduzioni non le sa fare, e una frase
					 * costruita come «Contenuti: 1» vale per qualunque numero
					 * senza dover inventare meta' macchina per un messaggio.
					 */
					__( 'Items written as %1$s: %2$d. They are not deleted: they stay in the database and come back if you put the type back with the same internal name. Until then they disappear from the dashboard and their pages answer "not found".', 'emme-blocks' ),
					$etichetta,
					$quanti
				)
			)
			. '</p><p>';

		self::pulsanti_conferma( $nome, 'emme_tipi_salva', self::PAGINA_TIPI );

		echo '</p></div>';
	}

	/**
	 * Il riquadro che chiede conferma prima di togliere una tassonomia.
	 *
	 * @param string                           $nome       La tassonomia da togliere.
	 * @param array<int, array<string, mixed>> $tassonomie Le tassonomie definite.
	 */
	private static function conferma_togli_tassonomia( string $nome, array $tassonomie ): void {
		$etichetta = self::etichetta_di( $nome, $tassonomie );
		$quanti    = self::quanti_termini( $nome );

		echo '<div class="notice notice-warning"><p><strong>'
			. esc_html(
				sprintf(
					/* translators: %s: the plural label of the taxonomy. */
					__( 'Remove the taxonomy %s?', 'emme-blocks' ),
					$etichetta
				)
			)
			. '</strong></p><p>'
			. esc_html(
				sprintf(
					/* translators: 1: the plural label of the taxonomy, 2: how many terms exist. */
					__( 'Terms in %1$s: %2$d. What they are attached to stays attached. Nothing is deleted: putting the taxonomy back with the same internal name brings it all back.', 'emme-blocks' ),
					$etichetta,
					$quanti
				)
			)
			. '</p><p>';

		self::pulsanti_conferma( $nome, 'emme_tassonomie_salva', self::PAGINA_TASSONOMIE );

		echo '</p></div>';
	}

	/**
	 * I due pulsanti della conferma.
	 *
	 * @param string $nome   Quello da togliere.
	 * @param string $nonce  Il nome del gettone di sicurezza.
	 * @param string $pagina La pagina a cui tornare.
	 */
	private static function pulsanti_conferma( string $nome, string $nonce, string $pagina ): void {
		echo '<form method="post" style="display:inline">';
		wp_nonce_field( $nonce );
		echo '<input type="hidden" name="togli" value="' . esc_attr( $nome ) . '">';
		echo '<input type="hidden" name="conferma" value="1">';
		echo '<button type="submit" class="button button-primary">'
			. esc_html__( 'Yes, remove it', 'emme-blocks' ) . '</button>';
		echo '</form> ';

		echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . $pagina ) ) . '">'
			. esc_html__( 'Leave it there', 'emme-blocks' ) . '</a>';
	}

	/**
	 * Come si chiama, a parole, quello che ha questo nome interno.
	 *
	 * @param string                           $nome        Il nome interno.
	 * @param array<int, array<string, mixed>> $definizioni Dove cercarlo.
	 * @return string
	 */
	private static function etichetta_di( string $nome, array $definizioni ): string {
		foreach ( $definizioni as $definizione ) {
			if ( $definizione['nome'] === $nome ) {
				return (string) $definizione['plurale'];
			}
		}

		return $nome;
	}

	/**
	 * Quanti contenuti sono scritti con questo tipo.
	 *
	 * SI CONTANO TUTTI GLI STATI, bozze e programmati compresi: chi sta per
	 * togliere un tipo vuole sapere quanta roba c'e', non quanta ne e'
	 * pubblicata.
	 *
	 * @param string $nome Il nome interno del tipo.
	 * @return int
	 */
	private static function quanti_contenuti( string $nome ): int {
		$conti  = wp_count_posts( $nome );
		$quanti = 0;

		foreach ( (array) $conti as $stato => $numero ) {
			unset( $stato );

			$quanti += (int) $numero;
		}

		return $quanti;
	}

	/**
	 * Quanti termini ci sono in questa tassonomia.
	 *
	 * @param string $nome Il nome interno della tassonomia.
	 * @return int
	 */
	private static function quanti_termini( string $nome ): int {
		if ( ! taxonomy_exists( $nome ) ) {
			return 0;
		}

		$quanti = wp_count_terms(
			array(
				'taxonomy'   => $nome,
				'hide_empty' => false,
			)
		);

		return is_wp_error( $quanti ) ? 0 : (int) $quanti;
	}
	/**
	 * Com'e' andata, scritto nell'indirizzo.
	 *
	 * SONO POCHI VALORI, NON UNA FRASE. Nell'indirizzo ci finisce quello che
	 * e' successo - «salvato», quanti ce ne sono, quante righe sono state
	 * buttate - e la frase la ricompone la pagina. Mettere la frase
	 * nell'indirizzo vorrebbe dire fidarsi di un testo che arriva da fuori, e
	 * farlo tradurre due volte.
	 *
	 * @param array<string, mixed> $esito Quello che e' successo.
	 * @return array<string, string> Gli argomenti da aggiungere all'indirizzo.
	 */
	public static function argomenti_esito( array $esito ): array {
		$fuori = array();

		$come = (string) ( $esito['esito'] ?? '' );

		if ( in_array( $come, array( 'salvato', 'tolto' ), true ) ) {
			$fuori['emme-esito'] = $come;
		}

		if ( (int) ( $esito['quanti'] ?? 0 ) > 0 ) {
			$fuori['emme-quanti'] = (string) (int) $esito['quanti'];
		}

		if ( (int) ( $esito['scartate'] ?? 0 ) > 0 ) {
			$fuori['emme-scartate'] = (string) (int) $esito['scartate'];
		}

		if ( '' !== (string) ( $esito['nome'] ?? '' ) ) {
			$fuori['emme-nome'] = (string) $esito['nome'];
		}

		if ( '' !== (string) ( $esito['togliere'] ?? '' ) ) {
			$fuori['emme-togliere'] = (string) $esito['togliere'];
		}

		if ( 'nome' === (string) ( $esito['manca'] ?? '' ) ) {
			$fuori['emme-manca'] = 'nome';
		}

		return $fuori;
	}

	/**
	 * La frase da mostrare, ricomposta da quei pochi valori.
	 *
	 * @param string                $quale `tipi` o `tassonomie`.
	 * @param array<string, string> $dalla_query Gli argomenti arrivati nell'indirizzo.
	 * @return array{messaggio: string, scartate: bool, da_togliere: string}
	 */
	public static function messaggio_da_argomenti( string $quale, array $dalla_query ): array {
		$sono_tipi = 'tipi' === $quale;
		$come      = (string) ( $dalla_query['emme-esito'] ?? '' );
		$quanti    = (int) ( $dalla_query['emme-quanti'] ?? 0 );
		$scartate  = (int) ( $dalla_query['emme-scartate'] ?? 0 );
		$nome      = (string) ( $dalla_query['emme-nome'] ?? '' );

		$da_togliere = $sono_tipi
			? Definizioni::pulisci_nome_tipo( (string) ( $dalla_query['emme-togliere'] ?? '' ) )
			: Definizioni::pulisci_nome_tassonomia( (string) ( $dalla_query['emme-togliere'] ?? '' ) );

		$niente = array(
			'messaggio'   => '',
			'scartate'    => false,
			'da_togliere' => $da_togliere,
		);

		if ( 'tolto' === $come ) {
			$frase = $sono_tipi
				/* translators: %s: the plural label of the content type that was removed. */
				? __( 'Content type removed: %s. What was written is still in the database.', 'emme-blocks' )
				/* translators: %s: the plural label of the taxonomy that was removed. */
				: __( 'Taxonomy removed: %s. Its terms are still in the database.', 'emme-blocks' );

			return array(
				'messaggio'   => sprintf( $frase, $nome ),
				'scartate'    => false,
				'da_togliere' => '',
			);
		}

		if ( 'salvato' !== $come ) {
			return $niente;
		}

		if ( $scartate < 1 ) {
			$frase = $sono_tipi
				/* translators: %d: how many content types are defined. */
				? __( 'Saved. Content types defined: %d. The addresses are rebuilt on the next page load.', 'emme-blocks' )
				/* translators: %d: how many taxonomies are defined. */
				: __( 'Saved. Taxonomies defined: %d. The addresses are rebuilt on the next page load.', 'emme-blocks' );

			return array(
				'messaggio'   => sprintf( $frase, $quanti ),
				'scartate'    => false,
				'da_togliere' => $da_togliere,
			);
		}

		/*
		 * IL CASO PIU' FREQUENTE HA UN MESSAGGIO SUO: quello che manca e' il
		 * nome, e dirlo e' meglio che dire «non si possono usare come sono
		 * scritte», che a quel punto e' un indovinello.
		 */
		if ( 'nome' === (string) ( $dalla_query['emme-manca'] ?? '' ) ) {
			$frase = $sono_tipi
				/* translators: 1: how many rows were not saved, 2: how many content types are defined now. */
				? __( 'Rows not saved because a name is missing: %1$d. Two are needed: the internal name, which is forever and ends up in the addresses, and the plural label, which is what you read in the dashboard. Content types defined: %2$d.', 'emme-blocks' )
				/* translators: 1: how many rows were not saved, 2: how many taxonomies are defined now. */
				: __( 'Rows not saved because a name is missing: %1$d. Two are needed: the internal name, which is forever and ends up in the addresses, and the plural label, which is what you read in the dashboard. Taxonomies defined: %2$d.', 'emme-blocks' );

			return array(
				'messaggio'   => sprintf( $frase, $scartate, $quanti ),
				'scartate'    => true,
				'da_togliere' => $da_togliere,
			);
		}

		$massimo = $sono_tipi ? Definizioni::MASSIMO_NOME_TIPO : Definizioni::MASSIMO_NOME_TASSONOMIA;

		return array(
			'messaggio'   => sprintf(
				/* translators: 1: how many rows were discarded, 2: how many are defined now, 3: the longest an internal name can be. */
				__( 'Rows discarded because we cannot use them as written: %1$d. Defined now: %2$d. An internal name must be lowercase letters, digits, dashes and underscores, must start with a letter, must be no longer than %3$d characters, cannot be one of the names WordPress uses for itself, and cannot start with wp_. The plural label is required.', 'emme-blocks' ),
				$scartate,
				$quanti,
				$massimo
			),
			'scartate'    => true,
			'da_togliere' => $da_togliere,
		);
	}

	/**
	 * Quello che e' arrivato nell'indirizzo, per questa pagina.
	 *
	 * @return array<string, string>
	 */
	private static function dalla_query(): array {
		$fuori = array();

		foreach ( array( 'emme-esito', 'emme-quanti', 'emme-scartate', 'emme-nome', 'emme-togliere', 'emme-manca' ) as $chiave ) {
			if ( isset( $_GET[ $chiave ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- non si cambia niente: si decide solo cosa scrivere a schermo.
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ogni valore passa da messaggio_da_argomenti(), che li tratta come numeri o li ripulisce.
				$fuori[ $chiave ] = sanitize_text_field( (string) wp_unslash( $_GET[ $chiave ] ) );
			}
		}

		return $fuori;
	}

	/**
	 * Toglie una definizione e dice com'e' andata.
	 *
	 * @param string $quale `tipi` o `tassonomie`.
	 * @param string $nome  Il nome interno da togliere.
	 * @return array<string, mixed>
	 */
	private static function togli_davvero( string $quale, string $nome ): array {
		$sono_tipi = 'tipi' === $quale;
		$prima     = $sono_tipi ? Definizioni::tipi() : Definizioni::tassonomie();
		$restano   = array();
		$etichetta = $nome;

		foreach ( $prima as $definizione ) {
			if ( $definizione['nome'] === $nome ) {
				$etichetta = (string) $definizione['plurale'];
				continue;
			}

			$restano[] = $definizione;
		}

		if ( $sono_tipi ) {
			Definizioni::salva_tipi( $restano );
		} else {
			Definizioni::salva_tassonomie( $restano );
		}

		return array(
			'esito'    => 'tolto',
			'quanti'   => count( $restano ),
			'scartate' => 0,
			'nome'     => $etichetta,
			'togliere' => '',
		);
	}

	/**
	 * Salva le righe di una delle due tabelle.
	 *
	 * @param string $quale `tipi` o `tassonomie`.
	 * @return array<string, mixed>
	 */
	private static function salva_le_righe( string $quale ): array {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ogni valore passa dalla validazione di Definizioni.
		$grezze = wp_unslash( $_POST[ $quale ] );

		if ( ! is_array( $grezze ) ) {
			return array(
				'esito'    => '',
				'quanti'   => 0,
				'scartate' => 0,
				'nome'     => '',
				'togliere' => '',
			);
		}

		$tenute     = array();
		$scritte    = 0;
		$senza_nome = 0;

		foreach ( $grezze as $grezza ) {
			if ( ! is_array( $grezza ) ) {
				continue;
			}

			$tenute[] = $grezza;

			/*
			 * LE RIGHE CHE QUALCUNO HA PROVATO A SCRIVERE.
			 *
			 * La riga vuota in fondo arriva sempre e non e' un tentativo:
			 * non si conta. Una riga **toccata** si conta - anche se quello
			 * che e' stato toccato e' solo una spunta - e se poi non esce
			 * dall'altra parte vuol dire che e' stata scartata.
			 */
			if ( ! self::pare_intonsa( $quale, $grezza ) ) {
				++$scritte;

				if ( '' === trim( (string) ( $grezza['nome'] ?? '' ) )
					|| '' === trim( (string) ( $grezza['plurale'] ?? '' ) ) ) {
					++$senza_nome;
				}
			}
		}

		$dopo = 'tipi' === $quale
			? count( Definizioni::salva_tipi( $tenute ) )
			: count( Definizioni::salva_tassonomie( $tenute ) );

		/*
		 * SI DICE QUANTE NE SONO STATE SCARTATE, non «salvato».
		 *
		 * Una riga scritta male - un nome con uno spazio, un nome gia' preso
		 * da WordPress - viene buttata, e senza questo numero sparirebbe in
		 * silenzio: chi guarda penserebbe di averla salvata.
		 */
		return array(
			'esito'    => 'salvato',
			'quanti'   => $dopo,
			'scartate' => max( 0, $scritte - $dopo ),
			'nome'     => '',
			'togliere' => '',
			'manca'    => $senza_nome >= max( 0, $scritte - $dopo ) && $senza_nome > 0 ? 'nome' : '',
		);
	}

	/**
	 * Se una riga del modulo e' rimasta come e' arrivata.
	 *
	 * SERVE A NON DIRE «SALVATO» QUANDO NON SI E' SALVATO NIENTE.
	 *
	 * La riga vuota in fondo torna indietro a ogni invio, e finche' nessuno
	 * la tocca non e' un tentativo. Ma «toccata» non vuol dire solo «ci ha
	 * scritto il nome»: chi spunta un supporto, cambia la struttura o sceglie
	 * un'icona ha provato a fare qualcosa, e se quella riga poi sparisce va
	 * detto perche'.
	 *
	 * Difetto trovato da Manuel il 26/11/2026 sulla schermata gemella dei
	 * campi: aveva spuntato un tipo di contenuto senza scrivere il nome,
	 * aveva salvato, e la spunta era tornata indietro **senza nessun
	 * avviso**, perche' quella riga non si contava come tentativo.
	 *
	 * @param string               $quale  `tipi` o `tassonomie`.
	 * @param array<string, mixed> $grezza La riga cosi' come e' arrivata.
	 * @return bool Vero se nessuno l'ha toccata.
	 */
	public static function pare_intonsa( string $quale, array $grezza ): bool {
		foreach ( array( 'nome', 'plurale', 'singolare', 'indirizzo', 'icona' ) as $casella ) {
			if ( '' !== trim( (string) ( $grezza[ $casella ] ?? '' ) ) ) {
				return false;
			}
		}

		if ( ! empty( $grezza['adAlbero'] ) ) {
			return false;
		}

		if ( 'tipi' === $quale ) {
			if ( ! empty( $grezza['archivio'] ) ) {
				return false;
			}

			return Definizioni::SUPPORTI_PREDEFINITI
				=== Definizioni::pulisci_supporti( $grezza['supporti'] ?? null );
		}

		return array( 'post' ) === Definizioni::pulisci_tipi( $grezza['tipi'] ?? array() );
	}
}
