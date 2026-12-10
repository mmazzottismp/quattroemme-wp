<?php
/**
 * Porta fuori e porta dentro le definizioni: tipi di contenuto, tassonomie,
 * campi personalizzati.
 *
 * PERCHE' ESISTE QUESTO FILE
 *
 * I DATI del cliente stanno gia' tutti nelle tabelle native di WordPress: i
 * contenuti in `wp_posts`, i valori dei campi in `wp_postmeta` una riga per
 * chiave, i termini in `wp_terms`. Non c'e' nessuna tabella nostra e non
 * c'e' nessuna disinstallazione che cancelli: a plugin spento quei dati
 * restano, e li legge chiunque.
 *
 * Quello che NON viaggiava era lo SCHEMA, cioe' la struttura che rende quei
 * dati leggibili: quali tipi esistono, quali tassonomie, quali campi, di che
 * tipo, con quali scelte. Sta in tre opzioni di `wp_options`, e
 * l'esportazione standard di WordPress - Strumenti → Esporta, formato WXR -
 * porta via post e termini, non le opzioni (verificato sul nucleo 7.1.4,
 * `wp-admin/includes/export.php`).
 *
 * Il risultato era il peggiore dei lock-in: non sul dato, sullo schema. Il
 * cliente poteva portarsi via i contenuti e non la chiave per leggerli.
 *
 * E C'E' UNA TRAPPOLA PEGGIORE, che e' il motivo del secondo file.
 *
 * A plugin spento il tipo di contenuto non e' piu' registrato, e la pagina
 * Strumenti → Esporta elenca SOLO i tipi registrati
 * (`get_post_types( array( 'can_export' => true ) )`, export.php:108): quei
 * contenuti non sono nemmeno esportabili con lo strumento standard finche'
 * qualcosa non ridichiara il tipo. Per questo qui si genera anche un
 * mu-plugin: un file PHP che si attiva da solo, senza che nessuno lo accenda,
 * e che sopravvive anche allo spegnimento del plugin E al cambio di tema.
 * Il cliente lo mette in `wp-content/mu-plugins/` e il suo sito torna
 * leggibile ed esportabile senza di noi.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

namespace Emme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * La schermata che esporta e importa le definizioni.
 */
class Trasferimento {

	/**
	 * Lo slug della pagina.
	 */
	public const PAGINA = 'emme-trasferimento';

	/**
	 * Chi puo' usarla. Le definizioni valgono per tutto il sito.
	 */
	public const PERMESSO = 'manage_options';

	/**
	 * Il nome del file che si scarica.
	 */
	public const NOME_FILE = 'quattroemme-definizioni';

	/**
	 * La versione del formato.
	 *
	 * Serve a chi un domani leggera' un file fatto oggi: se il formato
	 * cambiasse, questo numero dice quale dei due si sta guardando.
	 */
	public const FORMATO = 1;

	/**
	 * Aggancia la pagina e le due azioni.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 12 );
		add_action( 'admin_post_emme_esporta', array( self::class, 'esporta' ) );
		add_action( 'admin_post_emme_importa', array( self::class, 'importa' ) );
	}

	/**
	 * Mette la voce sotto al menu quattroemme.
	 *
	 * @return void
	 */
	public static function menu(): void {
		add_submenu_page(
			\Emme\Campi\Schermata::PAGINA,
			__( 'Export and import', 'emme-blocks' ),
			__( 'Export and import', 'emme-blocks' ),
			self::PERMESSO,
			self::PAGINA,
			array( self::class, 'disegna' )
		);
	}

	/**
	 * Tutto quello che c'e' da portare fuori.
	 *
	 * @return array<string, mixed> Le definizioni.
	 */
	public static function definizioni(): array {
		return array(
			'formato'     => self::FORMATO,
			'prodotto'    => 'quattroemme Blocks',
			'versione'    => defined( 'EMME_BLOCKS_VERSION' ) ? EMME_BLOCKS_VERSION : '',
			'tipi'        => \Emme\Tipi\Definizioni::tipi(),
			'tassonomie'  => \Emme\Tipi\Definizioni::tassonomie(),
			'campi'       => \Emme\Campi\Definizioni::tutte(),
		);
	}

	/**
	 * Il file PHP che ridichiara tutto senza questo plugin.
	 *
	 * Non chiama niente di nostro: dentro ci sono solo funzioni del nucleo di
	 * WordPress e i valori gia' calcolati. E' scritto per essere leggibile,
	 * perche' chi lo apre fra due anni deve capirlo senza di noi.
	 *
	 * @param array<string, mixed> $definizioni Quelle da scrivere.
	 * @return string Il contenuto del file.
	 */
	/**
	 * Un testo reso innocuo per stare dentro a un commento del file generato.
	 *
	 * DUE COSE CHE NON SI INDOVINANO.
	 *
	 * 1. `?>` dentro a un commento di riga CHIUDE DAVVERO il blocco PHP.
	 *    Un'etichetta scritta «Prodotti ?> qualcosa» uscirebbe dal commento e
	 *    il resto diventerebbe contenuto del file.
	 * 2. Un a capo finisce il commento e manda a riga nuova quello che segue,
	 *    che a quel punto PHP prova a eseguire.
	 *
	 * Le etichette le scrive un amministratore, che sul SUO sito potrebbe gia'
	 * fare di tutto: di per se' non sarebbe una scalata. Ma questo file esce
	 * dal sito e viene installato su un ALTRO - il cliente lo mette in
	 * mu-plugins - e quello che attraversa un confine si tratta come ostile.
	 *
	 * @param string $grezzo Il testo come l'ha scritto l'utente.
	 * @return string Il testo che puo' stare in un commento.
	 */
	public static function commento( string $grezzo ): string {
		$senza_acapo = (string) preg_replace( '/[\r\n\t]+/', ' ', $grezzo );
		$senza_fine  = str_replace( array( '?>', '<?' ), ' ', $senza_acapo );

		/*
		 * Il taglio si fa con le espressioni regolari e non con `mb_substr`:
		 * mbstring e' un'estensione che puo' non esserci - il PHP da riga di
		 * comando di Local non la carica - mentre il modificatore `u` di PCRE
		 * c'e' sempre, e non spezza a meta' una lettera accentata.
		 */
		$tagliato = (string) preg_replace( '/^(.{0,80}).*$/us', '$1', $senza_fine );
		$stretto  = (string) preg_replace( '/ {2,}/', ' ', $tagliato );

		return trim( $stretto );
	}

	/**
	 * Dice se un nome interno e' quello che ci si aspetta.
	 *
	 * I nomi passano gia' dalla validazione quando si salvano, ma qui si
	 * ricontrollano: fra il salvataggio e l'esportazione ci sono un database
	 * e tutto quello che puo' scriverci dentro. Un nome che non torna non si
	 * aggiusta, si salta - meglio un file con un tipo in meno che un file che
	 * non si apre.
	 *
	 * @param mixed $grezzo Il nome.
	 * @return bool
	 */
	public static function nome_buono( mixed $grezzo ): bool {
		return is_string( $grezzo ) && 1 === preg_match( '/^[a-z][a-z0-9_-]{0,31}$/', $grezzo );
	}

	public static function mu_plugin( array $definizioni ): string {
		$righe   = array();
		$saltati = 0;

		$righe[] = '<?php';
		$righe[] = '/**';
		$righe[] = ' * Plugin Name: quattroemme - tipi, tassonomie e campi';
		$righe[] = ' * Description: Ridichiara a WordPress i tipi di contenuto, le tassonomie e i';
		$righe[] = ' *              campi personalizzati di questo sito, senza bisogno del plugin';
		$righe[] = ' *              quattroemme Blocks. I contenuti restano raggiungibili,';
		$righe[] = ' *              modificabili ed esportabili anche se il plugin viene spento.';
		$righe[] = ' * Version: 1.0.0';
		$righe[] = ' * License: GPL-2.0-or-later';
		$righe[] = ' *';
		$righe[] = ' * COME SI USA: si mette in wp-content/mu-plugins/. I file di quella cartella';
		$righe[] = ' * si attivano da soli: non compaiono nell elenco dei plugin e non si possono';
		$righe[] = ' * spegnere per sbaglio.';
		$righe[] = ' *';
		$righe[] = ' * ATTENZIONE: se il plugin quattroemme Blocks e acceso, questo file non fa';
		$righe[] = ' * niente - controlla da se se il tipo esiste gia e in quel caso si fa da';
		$righe[] = ' * parte. Non c e nessun conflitto a tenerli tutti e due.';
		$righe[] = ' *';
		$righe[] = ' * Generato da quattroemme Blocks. Rigenerarlo quando si cambiano le';
		$righe[] = ' * definizioni: questo file e una fotografia, non si aggiorna da solo.';
		$righe[] = ' */';
		$righe[] = '';
		$righe[] = "if ( ! defined( 'ABSPATH' ) ) {";
		$righe[] = "\texit;";
		$righe[] = '}';
		$righe[] = '';
		$righe[] = "add_action( 'init', static function () {";
		$righe[] = '';

		foreach ( $definizioni['tipi'] as $tipo ) {
			if ( ! self::nome_buono( $tipo['nome'] ?? null ) ) {
				++$saltati;
				continue;
			}

			$argomenti = \Emme\Tipi\Registro::argomenti_tipo( $tipo );
			$nome      = self::scrivi_array( (string) $tipo['nome'] );

			$righe[] = "\t// " . self::commento( (string) ( $tipo['plurale'] ?? '' ) );
			$righe[] = "\tif ( ! post_type_exists( " . $nome . ' ) ) {';
			$righe[] = "\t\tregister_post_type( " . $nome . ', ' . self::scrivi_array( $argomenti, 3 ) . ' );';
			$righe[] = "\t}";
			$righe[] = '';
		}

		foreach ( $definizioni['tassonomie'] as $tassonomia ) {
			$per_quali = array_filter( (array) ( $tassonomia['tipi'] ?? array() ), array( self::class, 'nome_buono' ) );

			if ( ! self::nome_buono( $tassonomia['nome'] ?? null ) || array() === $per_quali ) {
				++$saltati;
				continue;
			}

			$argomenti = \Emme\Tipi\Registro::argomenti_tassonomia( $tassonomia );
			$nome      = self::scrivi_array( (string) $tassonomia['nome'] );
			$per       = self::scrivi_array( array_values( $per_quali ), 3 );

			$righe[] = "\t// " . self::commento( (string) ( $tassonomia['plurale'] ?? '' ) );
			$righe[] = "\tif ( ! taxonomy_exists( " . $nome . ' ) ) {';
			$righe[] = "\t\tregister_taxonomy( " . $nome . ', ' . $per . ', ' . self::scrivi_array( $argomenti, 3 ) . ' );';
			$righe[] = "\t}";
			$righe[] = '';
		}

		foreach ( $definizioni['campi'] as $campo ) {
			if ( ! self::nome_buono( $campo['chiave'] ?? null ) ) {
				++$saltati;
				continue;
			}

			foreach ( (array) $campo['tipi_post'] as $tipo_post ) {
				if ( ! self::nome_buono( $tipo_post ) ) {
					++$saltati;
					continue;
				}

				$dove = self::scrivi_array( (string) $tipo_post );

				$righe[] = "\t// " . self::commento( (string) ( $campo['nome'] ?? '' ) ) . ' (' . $tipo_post . ')';
				$righe[] = "\tadd_post_type_support( " . $dove . ", 'custom-fields' );";
				$righe[] = "\tregister_post_meta(";
				$righe[] = "\t\t" . $dove . ',';
				$righe[] = "\t\t" . self::scrivi_array( (string) $campo['chiave'] ) . ',';
				$righe[] = "\t\t" . self::scrivi_array(
					array(
						'type'         => \Emme\Campi\Registro::tipo_rest( (string) $campo['tipo'] ),
						'single'       => true,
						'default'      => \Emme\Campi\Registro::vuoto( (string) $campo['tipo'] ),
						'show_in_rest' => true,
						'description'  => (string) $campo['nome'],
					),
					3
				);
				$righe[] = "\t);";
				$righe[] = '';
			}
		}

		$righe[] = '}, 5 );';
		$righe[] = '';

		if ( $saltati > 0 ) {
			$righe[] = '// ATTENZIONE: ' . (int) $saltati . ' definizioni non sono state scritte qui';
			$righe[] = '// dentro perche il loro nome interno non e nella forma attesa. Vanno';
			$righe[] = '// guardate nella schermata Esporta e importa del plugin.';
			$righe[] = '';
		}

		return implode( "\n", $righe );
	}

	/**
	 * Scrive un array in PHP leggibile.
	 *
	 * `var_export()` da' una riga sola lunghissima con dentro `array (`, che
	 * nessuno rilegge volentieri. Questa scrive con le parentesi quadre e
	 * l'indentazione giusta.
	 *
	 * @param mixed $valore     Quello da scrivere.
	 * @param int   $profondita A che livello di indentazione si sta.
	 * @return string Il PHP.
	 */
	public static function scrivi_array( mixed $valore, int $profondita = 0 ): string {
		if ( is_bool( $valore ) ) {
			return $valore ? 'true' : 'false';
		}

		if ( is_int( $valore ) || is_float( $valore ) ) {
			return (string) $valore;
		}

		if ( null === $valore ) {
			return 'null';
		}

		if ( ! is_array( $valore ) ) {
			return "'" . str_replace( array( '\\', "'" ), array( '\\\\', "\\'" ), (string) $valore ) . "'";
		}

		if ( array() === $valore ) {
			return 'array()';
		}

		$dentro   = str_repeat( "\t", $profondita + 1 );
		$chiusura = str_repeat( "\t", $profondita );
		$lista    = array_keys( $valore ) === range( 0, count( $valore ) - 1 );
		$pezzi    = array();

		foreach ( $valore as $chiave => $voce ) {
			$scritto = self::scrivi_array( $voce, $profondita + 1 );

			// Anche la chiave passa dallo scrittore: oggi le chiavi vengono
			// dal nostro codice, ma un array e' un array e domani potrebbe
			// arrivare da fuori.
			$pezzi[] = $lista
				? $dentro . $scritto . ','
				: $dentro . self::scrivi_array( (string) $chiave ) . ' => ' . $scritto . ',';
		}

		return "array(\n" . implode( "\n", $pezzi ) . "\n" . $chiusura . ')';
	}

	/**
	 * Manda giu' il file chiesto.
	 *
	 * @return void
	 */
	public static function esporta(): void {
		if ( ! current_user_can( self::PERMESSO ) ) {
			wp_die( esc_html__( 'You are not allowed to export the definitions.', 'emme-blocks' ) );
		}

		check_admin_referer( 'emme_esporta' );

		$definizioni = self::definizioni();
		$come        = isset( $_POST['come'] ) ? sanitize_key( wp_unslash( $_POST['come'] ) ) : 'json';

		if ( 'php' === $come ) {
			$contenuto = self::mu_plugin( $definizioni );
			$nome      = self::NOME_FILE . '.php';
			$tipo      = 'text/plain';
		} else {
			$contenuto = (string) wp_json_encode( $definizioni, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			$nome      = self::NOME_FILE . '.json';
			$tipo      = 'application/json';
		}

		nocache_headers();
		header( 'Content-Type: ' . $tipo . '; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $nome . '"' );
		header( 'Content-Length: ' . strlen( $contenuto ) );

		echo $contenuto; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- e' un file da scaricare, non HTML: qui l'escaping lo romperebbe.
		exit;
	}

	/**
	 * Rilegge un file di definizioni e lo salva.
	 *
	 * Non si fida di niente: quello che arriva passa dalle stesse funzioni di
	 * validazione che usa la schermata, che sono scritte apposta per ricevere
	 * roba che viene da fuori.
	 *
	 * @return void
	 */
	public static function importa(): void {
		if ( ! current_user_can( self::PERMESSO ) ) {
			wp_die( esc_html__( 'You are not allowed to import the definitions.', 'emme-blocks' ) );
		}

		check_admin_referer( 'emme_importa' );

		$grezzo = isset( $_POST['definizioni'] ) ? wp_unslash( $_POST['definizioni'] ) : '';
		$letto  = is_string( $grezzo ) ? json_decode( $grezzo, true ) : null;

		if ( ! is_array( $letto ) ) {
			self::torna( 'non-si-legge' );
		}

		$quanti = 0;

		if ( isset( $letto['tipi'] ) && is_array( $letto['tipi'] ) ) {
			$quanti += count( \Emme\Tipi\Definizioni::salva_tipi( $letto['tipi'] ) );
		}

		if ( isset( $letto['tassonomie'] ) && is_array( $letto['tassonomie'] ) ) {
			$quanti += count( \Emme\Tipi\Definizioni::salva_tassonomie( $letto['tassonomie'] ) );
		}

		if ( isset( $letto['campi'] ) && is_array( $letto['campi'] ) ) {
			$quanti += count( \Emme\Campi\Definizioni::salva( $letto['campi'] ) );
		}

		\Emme\Tipi\Definizioni::indirizzi_da_rifare();

		self::torna( 'fatto', $quanti );
	}

	/**
	 * Rimanda alla pagina con l'esito.
	 *
	 * @param string $esito  Cosa e' successo.
	 * @param int    $quanti Quante voci.
	 * @return void
	 */
	private static function torna( string $esito, int $quanti = 0 ): void {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => self::PAGINA,
					'esito'  => $esito,
					'quanti' => $quanti,
				),
				admin_url( 'admin.php' )
			)
		);

		exit;
	}

	/**
	 * Disegna la pagina.
	 *
	 * @return void
	 */
	public static function disegna(): void {
		if ( ! current_user_can( self::PERMESSO ) ) {
			return;
		}

		$definizioni = self::definizioni();

		/*
		 * NIENTE PLURALI.
		 *
		 * `_n()` chiede al catalogo due forme per ogni frase, e il nostro
		 * catalogo - `languages/it_IT.json`, una riga per stringa - non le
		 * sa tenere. Una prova lo dice a chi ci prova, e ci ha preso il
		 * 10/12/2026. Qui il conto si scrive come un elenco di coppie
		 * «cosa: quanti», che non ha ne' singolare ne' plurale e si legge
		 * meglio di una frase.
		 */
		$conti = array(
			__( 'Content types', 'emme-blocks' ) => count( $definizioni['tipi'] ),
			__( 'Taxonomies', 'emme-blocks' )    => count( $definizioni['tassonomie'] ),
			__( 'Custom fields', 'emme-blocks' ) => count( $definizioni['campi'] ),
		);

		$esito = isset( $_GET['esito'] ) ? sanitize_key( wp_unslash( $_GET['esito'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- si legge solo per scegliere un messaggio.

		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Export and import', 'emme-blocks' ); ?></h1>

			<?php if ( 'fatto' === $esito ) : ?>
				<div class="notice notice-success"><p><?php echo esc_html__( 'Definitions imported.', 'emme-blocks' ); ?></p></div>
			<?php elseif ( 'non-si-legge' === $esito ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html__( 'That file is not a definitions file: it could not be read as JSON.', 'emme-blocks' ); ?></p></div>
			<?php endif; ?>

			<h2><?php echo esc_html__( 'Take them out', 'emme-blocks' ); ?></h2>

			<table class="widefat striped" style="max-width:28em">
				<tbody>
				<?php foreach ( $conti as $cosa => $quanti ) : ?>
					<tr>
						<td><?php echo esc_html( $cosa ); ?></td>
						<td style="text-align:right"><strong><?php echo esc_html( (string) $quanti ); ?></strong></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<p></p>

			<p><?php echo esc_html__( 'The content itself is already in WordPress: posts, terms and field values live in its own tables, and they stay there whatever happens to this plugin. What you take out here is the structure that makes them readable.', 'emme-blocks' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:1em">
				<?php wp_nonce_field( 'emme_esporta' ); ?>
				<input type="hidden" name="action" value="emme_esporta">
				<input type="hidden" name="come" value="json">
				<?php submit_button( __( 'Download the definitions (JSON)', 'emme-blocks' ), 'primary', 'submit', false ); ?>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block">
				<?php wp_nonce_field( 'emme_esporta' ); ?>
				<input type="hidden" name="action" value="emme_esporta">
				<input type="hidden" name="come" value="php">
				<?php submit_button( __( 'Download the standalone file (PHP)', 'emme-blocks' ), 'secondary', 'submit', false ); ?>
			</form>

			<h3><?php echo esc_html__( 'What the standalone file is for', 'emme-blocks' ); ?></h3>

			<p><?php echo esc_html__( 'With this plugin switched off, WordPress no longer knows that your content types exist: the posts stay in the database, but they disappear from the dashboard and from the standard export, which only lists registered types.', 'emme-blocks' ); ?></p>

			<p><?php echo esc_html__( 'The standalone file declares them again on its own. Put it in wp-content/mu-plugins/ and the site stays readable and exportable without this plugin, and without this theme. If the plugin is on, the file steps aside: there is no conflict in keeping both.', 'emme-blocks' ); ?></p>

			<hr>

			<h2><?php echo esc_html__( 'Bring them in', 'emme-blocks' ); ?></h2>

			<p><?php echo esc_html__( 'Paste a definitions file here to recreate the same types, taxonomies and fields on this site. What is already here with the same internal name is replaced; nothing that was written in the posts is touched.', 'emme-blocks' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'emme_importa' ); ?>
				<input type="hidden" name="action" value="emme_importa">
				<textarea name="definizioni" rows="8" class="large-text code" placeholder="<?php echo esc_attr__( 'Paste the content of quattroemme-definizioni.json', 'emme-blocks' ); ?>"></textarea>
				<?php submit_button( __( 'Import', 'emme-blocks' ) ); ?>
			</form>
		</div>
		<?php
	}
}
