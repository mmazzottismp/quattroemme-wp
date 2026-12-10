<?php
/**
 * Prove della libreria di pattern.
 *
 * Un pattern sbagliato non si rompe: si inserisce lo stesso e sembra a posto.
 * Un attributo scritto male viene semplicemente ignorato, una chiave di
 * schermo inventata non produce nessuna regola, un colore scritto a mano
 * resta uguale cambiando variante di stile. Tutti difetti che si vedono solo
 * guardando, e solo se si sa cosa guardare.
 *
 * Per questo le prove qui sono quasi tutte sul testo del markup: e' il posto
 * dove un pattern mente.
 *
 * Una in particolare nasce da un errore vero del 09/11/2026: avevo scritto
 * `"telefono"` come chiave di schermo invece di `"mobile"`. Il pattern
 * funzionava, ma su telefono non succedeva niente di quello che avevo
 * scritto, e non lo diceva nessuno.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once __DIR__ . '/aiuti.php';

require_once dirname( __DIR__ ) . '/inc/Icons.php';
require_once dirname( __DIR__ ) . '/inc/Animazioni.php';
require_once dirname( __DIR__ ) . '/inc/Sfondi.php';

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_pattern( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

/**
 * Legge un'intestazione dal commento in cima al file.
 *
 * @param string $sorgente Il file.
 * @param string $campo    Il nome dell'intestazione.
 * @return string Il valore, o stringa vuota.
 */
function intestazione( string $sorgente, string $campo ): string {
	if ( preg_match( '/^\s*\*\s*' . preg_quote( $campo, '/' ) . ':\s*(.+)$/mi', $sorgente, $trovato ) ) {
		return trim( $trovato[1] );
	}

	return '';
}

/**
 * Tutti i blocchi quattroemme usati in un markup, con i loro attributi.
 *
 * @param string $markup Il contenuto del pattern.
 * @return array<int, array{nome: string, attributi: array<string, mixed>}> I blocchi trovati.
 */
function blocchi_nel_markup( string $markup ): array {
	$trovati = array();

	if ( ! preg_match_all( '/<!--\s*wp:(emme\/[a-z0-9-]+)\s*(\{.*?\})?\s*\/?-->/s', $markup, $tutti, PREG_SET_ORDER ) ) {
		return $trovati;
	}

	foreach ( $tutti as $uno ) {
		$attributi = array();

		if ( isset( $uno[2] ) && '' !== $uno[2] ) {
			$letti = json_decode( $uno[2], true );

			// Un JSON che non si legge e' gia' un difetto, e lo segnala la
			// prova apposta piu' sotto: qui si tiene l'array vuoto.
			$attributi = is_array( $letti ) ? $letti : array( '__rotto' => $uno[2] );
		}

		$trovati[] = array(
			'nome'      => $uno[1],
			'attributi' => $attributi,
		);
	}

	return $trovati;
}

/**
 * Appiattisce emmeStyle in percorsi tipo "background.animato.tipo".
 *
 * @param array<string, mixed> $albero Il pezzo di emmeStyle.
 * @param string               $prefisso Percorso accumulato.
 * @return array<string, mixed> Percorso => valore.
 */
function percorsi_stile( array $albero, string $prefisso = '' ): array {
	$fuori = array();

	foreach ( $albero as $chiave => $valore ) {
		$percorso = '' === $prefisso ? (string) $chiave : $prefisso . '.' . $chiave;

		if ( is_array( $valore ) && array() !== $valore && ! array_is_list( $valore ) ) {
			$fuori = array_merge( $fuori, percorsi_stile( $valore, $percorso ) );
		} else {
			$fuori[ $percorso ] = $valore;
		}
	}

	return $fuori;
}

echo "\nProve della libreria di pattern\n==============================\n";

$plugin = dirname( __DIR__ );
$file = (array) glob( $plugin . '/patterns/*.php' );
sort( $file );

echo "\nI file ci sono\n";
prova_pattern( 'la cartella patterns non e vuota', true, is_array( $file ) && count( $file ) >= 10 );

if ( ! is_array( $file ) || array() === $file ) {
	echo "\n==============================\n";
	echo "Passate: $passate   Fallite: $fallite\n\n";

	exit( 1 );
}

/*
 * Le categorie ammesse: la nostra, piu' quelle che registra WordPress. Una
 * categoria inventata non da' errore — il pattern finisce semplicemente in
 * nessun cassetto, e si trova solo cercandolo per nome.
 */
$categorie_core = array(
	'featured',
	'posts',
	'text',
	'gallery',
	'call-to-action',
	'banner',
	'header',
	'footer',
	'about',
	'contact',
	'services',
	'testimonials',
	'team',
	'portfolio',
	'columns',
	'media',
	'audio',
	'video',
);

$icone      = array_keys( \Emme\Icons::all() );
$animazioni = array_keys( \Emme\Animazioni::tipi() );
$sfondi     = array_keys( \Emme\Sfondi::tipi() );
$mappa      = json_decode( (string) file_get_contents( $plugin . '/shared/style-map.json' ), true );

// I percorsi che il generatore tratta a mano e che quindi non stanno nella
// tabella: lo dice la tabella stessa, nella voce _casiParticolari.
/*
 * La lista sta in tests/aiuti.php, non qui: serviva a due prove e per un po'
 * ne sono esistite due copie. Il 16/11/2026 questa era rimasta indietro di
 * tutto il gruppo `hover`, e il primo pattern che ha usato `hover.scale` e'
 * stato segnalato come sbagliato senza esserlo.
 */
$fuori_tabella = percorsi_a_mano();

$schermi_ammessi = array( 'desktop', 'tablet', 'mobile' );
$blocchi_nostri  = array();

foreach ( (array) glob( $plugin . '/src/blocks/*/block.json' ) as $percorso ) {
	$dati = json_decode( (string) file_get_contents( (string) $percorso ), true );

	if ( isset( $dati['name'] ) ) {
		$blocchi_nostri[] = $dati['name'];
	}
}

$senza_titolo   = array();
$slug_sbagliati = array();
$categorie_male = array();
$colori_a_mano  = array();
$json_rotti     = array();
$blocchi_ignoti = array();
$schermi_ignoti = array();
$percorsi_male  = array();
$icone_ignote   = array();
$anim_ignote    = array();
$sfondi_ignoti  = array();
$testo_nudo     = array();
$id_visti       = array();
$id_doppi       = array();
$id_storti      = array();

foreach ( $file as $percorso ) {
	$sorgente = (string) file_get_contents( $percorso );
	$nome     = basename( $percorso );
	$markup   = (string) preg_replace( '/^.*?\?>\n/s', '', $sorgente );

	// 1. Le intestazioni che servono a WordPress per mostrarlo.
	foreach ( array( 'Title', 'Slug', 'Description', 'Categories' ) as $campo ) {
		if ( '' === intestazione( $sorgente, $campo ) ) {
			$senza_titolo[] = "$nome: manca $campo";
		}
	}

	// 2. Lo slug deve avere il nostro prefisso e combaciare con il nome del
	// file, tolto il numero d'ordine: altrimenti cercare il file partendo da
	// quello che si vede nell'editor diventa un indovinello.
	$slug   = intestazione( $sorgente, 'Slug' );
	$atteso = 'emme-blocks/' . preg_replace( '/^\d+-|\.php$/', '', $nome );

	if ( $slug !== $atteso ) {
		$slug_sbagliati[] = "$nome: $slug invece di $atteso";
	}

	// 3. Le categorie.
	foreach ( array_filter( array_map( 'trim', explode( ',', intestazione( $sorgente, 'Categories' ) ) ) ) as $categoria ) {
		if ( 'quattroemme' !== $categoria && ! in_array( $categoria, $categorie_core, true ) ) {
			$categorie_male[] = "$nome: $categoria";
		}
	}

	if ( ! str_contains( intestazione( $sorgente, 'Categories' ), 'quattroemme' ) ) {
		$categorie_male[] = "$nome: manca la categoria quattroemme";
	}

	// 4. Niente colori scritti a mano: un pattern deve cambiare aspetto
	// insieme alla variante di stile, e un esadecimale non cambia.
	if ( preg_match_all( '/#[0-9a-fA-F]{3,8}\b/', $markup, $trovati ) ) {
		foreach ( $trovati[0] as $colore ) {
			// Gli ancoraggi (#contatti, #primo) non sono colori.
			if ( preg_match( '/^#[0-9a-fA-F]{3}$|^#[0-9a-fA-F]{6}$|^#[0-9a-fA-F]{8}$/', $colore ) ) {
				$colori_a_mano[] = "$nome: $colore";
			}
		}
	}

	// 5. Ogni blocco nostro citato deve esistere, e i suoi attributi devono
	// essere leggibili.
	foreach ( blocchi_nel_markup( $markup ) as $blocco ) {
		if ( ! in_array( $blocco['nome'], $blocchi_nostri, true ) ) {
			$blocchi_ignoti[] = "$nome: " . $blocco['nome'];
		}

		if ( isset( $blocco['attributi']['__rotto'] ) ) {
			$json_rotti[] = "$nome: " . substr( $blocco['attributi']['__rotto'], 0, 60 );
			continue;
		}

		$attributi = $blocco['attributi'];

		// L'identificativo: minuscolo, alfanumerico, e mai ripetuto.
		if ( isset( $attributi['emmeId'] ) && '' !== $attributi['emmeId'] ) {
			$id = (string) $attributi['emmeId'];

			if ( ! preg_match( '/^[a-z0-9]{4,12}$/', $id ) ) {
				$id_storti[] = "$nome: $id";
			}

			if ( isset( $id_visti[ $id ] ) ) {
				$id_doppi[] = "$id: $nome e " . $id_visti[ $id ];
			} else {
				$id_visti[ $id ] = $nome;
			}
		}

		if ( ! isset( $attributi['emmeStyle'] ) || ! is_array( $attributi['emmeStyle'] ) ) {
			continue;
		}

		foreach ( percorsi_stile( $attributi['emmeStyle'] ) as $percorso_stile => $valore ) {
			$pezzi = explode( '.', $percorso_stile );

			// I percorsi per schermo finiscono con la chiave dello schermo e
			// a volte con il lato (spacing.padding.desktop.top).
			$radice = implode( '.', array_slice( $pezzi, 0, 2 ) );

			if ( in_array( $percorso_stile, $fuori_tabella, true ) ) {
				continue;
			}

			// Lo schermo, se c'e', deve essere uno dei tre veri.
			foreach ( $pezzi as $pezzo ) {
				if ( in_array( $pezzo, array( 'telefono', 'cellulare', 'phone', 'tel' ), true ) ) {
					$schermi_ignoti[] = "$nome: $percorso_stile";
				}
			}

			if ( ! isset( $mappa[ $radice ] ) && ! in_array( $radice, array( 'background.animato', 'background.overlay', 'background.image' ), true ) ) {
				$percorsi_male[] = "$nome: $percorso_stile";
			}
		}

		// Gli elenchi chiusi: icone, animazioni, sfondi.
		if ( isset( $attributi['icona'] ) && '' !== $attributi['icona'] && ! in_array( $attributi['icona'], $icone, true ) ) {
			$icone_ignote[] = "$nome: " . $attributi['icona'];
		}

		$tipo_anim = $attributi['emmeStyle']['animation']['type'] ?? '';

		if ( '' !== $tipo_anim && ! in_array( $tipo_anim, $animazioni, true ) ) {
			$anim_ignote[] = "$nome: $tipo_anim";
		}

		$tipo_sfondo = $attributi['emmeStyle']['background']['animato']['tipo'] ?? '';

		if ( '' !== $tipo_sfondo && ! in_array( $tipo_sfondo, $sfondi, true ) ) {
			$sfondi_ignoti[] = "$nome: $tipo_sfondo";
		}
	}

	/*
	 * 6. Nessun testo scritto nudo dentro il markup: tutto quello che si
	 * legge deve passare da esc_html__, altrimenti resta in una lingua sola
	 * per sempre e le prove delle traduzioni non lo vedono nemmeno.
	 *
	 * La classe e' `[^<\s]` e non `\S`: `\S` comprende anche il minore-di,
	 * quindi con `\S` un `<p><a href="...">` risultava testo nudo. Sbagliato
	 * la prima volta proprio cosi'.
	 */
	if ( preg_match_all( '/<(h[1-6]|p|li)\b[^>]*>(?!<\?php)([^<]*[^<\s][^<]*)</', $markup, $nudi, PREG_SET_ORDER ) ) {
		foreach ( $nudi as $uno ) {
			$testo = trim( $uno[2] );

			// Un numero non e' una stringa da tradurre: metterlo nel catalogo
			// vorrebbe dire chiedere a un traduttore di tradurre "400".
			if ( preg_match( '/^[0-9 .,%+-]+$/', $testo ) ) {
				continue;
			}

			$testo_nudo[] = "$nome: " . substr( $testo, 0, 50 );
		}
	}
}

echo "\nI blocchi si aprono e si chiudono\n";

/*
 * Il controllo piu' importante su un markup scritto a mano. Un
 * `<!-- /wp:... -->` di troppo o in meno non da' nessun errore: l'editor
 * mostra il pattern con dentro un "blocco non valido", e capire quale sia
 * guardando il risultato e' lungo.
 *
 * Si tiene una pila: ogni apertura entra, ogni chiusura deve trovare in cima
 * esattamente il blocco che chiude.
 */
$sbilanciati = array();

foreach ( $file as $percorso ) {
	$nome   = basename( $percorso );
	$markup = (string) preg_replace( '/^.*?\?>\n/s', '', (string) file_get_contents( $percorso ) );
	$pila   = array();

	if ( preg_match_all( '/<!--\s*(\/)?wp:([a-z0-9\/-]+)(.*?)(\/)?-->/s', $markup, $tutti, PREG_SET_ORDER ) ) {
		foreach ( $tutti as $uno ) {
			$chiusura   = '/' === ( $uno[1] ?? '' );
			$blocco     = $uno[2];
			$autochiuso = '/' === ( $uno[4] ?? '' );

			if ( $autochiuso ) {
				continue;
			}

			if ( ! $chiusura ) {
				$pila[] = $blocco;
				continue;
			}

			$ultimo = array_pop( $pila );

			if ( $ultimo !== $blocco ) {
				$sbilanciati[] = "$nome: chiude $blocco ma era aperto " . ( null === $ultimo ? 'niente' : $ultimo );
			}
		}
	}

	if ( array() !== $pila ) {
		$sbilanciati[] = "$nome: restano aperti " . implode( ', ', $pila );
	}
}

prova_pattern( 'nessun blocco sbilanciato', array(), $sbilanciati );

echo "\nLe intestazioni\n";
prova_pattern( 'nessuna intestazione mancante', array(), $senza_titolo );
prova_pattern( 'lo slug combacia con il nome del file', array(), $slug_sbagliati );
prova_pattern( 'le categorie esistono', array(), $categorie_male );

echo "\nIl markup\n";
prova_pattern( 'nessun attributo illeggibile', array(), $json_rotti );
prova_pattern( 'nessun blocco inventato', array(), $blocchi_ignoti );
prova_pattern( 'nessun colore scritto a mano', array(), $colori_a_mano );
prova_pattern( 'nessun testo fuori da esc_html__', array(), $testo_nudo );

echo "\nGli attributi di aspetto\n";
prova_pattern( 'nessuna chiave di schermo inventata', array(), $schermi_ignoti );
prova_pattern( 'nessun percorso fuori dalla tabella', array(), $percorsi_male );
prova_pattern( 'nessuna icona inesistente', array(), $icone_ignote );
prova_pattern( 'nessuna animazione inesistente', array(), $anim_ignote );
prova_pattern( 'nessuno sfondo inesistente', array(), $sfondi_ignoti );

echo "\nGli identificativi\n";
prova_pattern( 'nessun identificativo ripetuto', array(), $id_doppi );
prova_pattern( 'tutti scritti bene', array(), $id_storti );
prova_pattern( 'ce ne sono', true, count( $id_visti ) > 20 );

/*
 * L'ultima: il plugin deve registrarli davvero, e dopo i blocchi. Un pattern
 * registrato prima dei suoi blocchi comparirebbe con dentro dei blocchi che
 * non esistono ancora.
 */
echo "\nIl plugin li registra\n";

$principale = (string) file_get_contents( $plugin . '/emme-blocks.php' );
$registro   = (string) file_get_contents( $plugin . '/inc/Patterns.php' );

prova_pattern( 'il file principale aggancia Patterns', true, str_contains( $principale, 'Patterns::init()' ) );
prova_pattern( 'dopo i blocchi, non prima', true, str_contains( $registro, "'registra' ), 20" ) );
prova_pattern( 'registra la categoria', true, str_contains( $registro, 'register_block_pattern_category' ) );
prova_pattern( 'e ogni pattern', true, str_contains( $registro, 'register_block_pattern(' ) );
prova_pattern( 'legge le intestazioni con get_file_data', true, str_contains( $registro, 'get_file_data' ) );

// I pattern non stanno piu' nel tema: due case diverse vorrebbero dire due
// categorie "quattroemme" nell'inseritore e nessuno che sa dove guardare.
prova_pattern( 'il tema non ne ha piu', false, is_dir( dirname( $plugin ) . '/emme-theme/patterns' ) );

/*
 * E infine si esegue davvero la registrazione, con dei surrogati al posto
 * delle funzioni di WordPress.
 *
 * Questa parte nasce da un errore del 09/11/2026: `self::DOMINIO` dentro
 * Patterns, dove quella costante non esisteva. Errore fatale alla prima
 * visita, e nessuna prova se n'era accorta — perche' guardavano il TESTO del
 * file e non lo eseguivano. L'ho visto solo aprendo il sito.
 */
echo "\nLa registrazione gira davvero\n";

define( 'EMME_BLOCKS_PATH', $plugin . '/' );

$registrati  = array();
$categorie   = array();
$agganciati  = array();
$tradotti    = array();

/**
 * Surrogato: raccoglie gli agganci invece di eseguirli.
 *
 * @param string $hook     Nome dell'aggancio.
 * @param mixed  $funzione Cosa agganciare.
 * @param int    $priorita Priorita'.
 */
function add_action( $hook, $funzione, $priorita = 10 ) {
	global $agganciati;
	$agganciati[] = array( $hook, $priorita );
}

/**
 * Surrogato: restituisce il testo com'e'.
 *
 * @param string $testo   Il testo.
 * @param string $dominio Il dominio.
 * @return string Il testo.
 */
function __( $testo, $dominio = 'default' ) {
	return $testo;
}

/**
 * Surrogato di esc_html__.
 *
 * @param string $testo   Il testo.
 * @param string $dominio Il dominio.
 * @return string Il testo.
 */
function esc_html__( $testo, $dominio = 'default' ) {
	return $testo;
}

/**
 * Surrogato: segna che la traduzione con contesto e' stata chiesta.
 *
 * E' il cuore di questa prova: se il titolo di un pattern non passa di qui,
 * nell'editor resta in inglese anche su un sito italiano.
 *
 * @param string $testo    Il testo.
 * @param string $contesto Il contesto.
 * @param string $dominio  Il dominio.
 * @return string Il testo.
 */
function translate_with_gettext_context( $testo, $contesto, $dominio = 'default' ) {
	global $tradotti;
	$tradotti[] = array( $contesto, $testo, $dominio );

	return $testo;
}

/**
 * Surrogato: raccoglie i pattern registrati.
 *
 * @param string               $slug I nome del pattern.
 * @param array<string, mixed> $dati I suoi dati.
 */
function register_block_pattern( $slug, $dati ) {
	global $registrati;
	$registrati[ $slug ] = $dati;
}

/**
 * Surrogato: raccoglie le categorie registrate.
 *
 * @param string               $slug Nome della categoria.
 * @param array<string, mixed> $dati I suoi dati.
 */
function register_block_pattern_category( $slug, $dati ) {
	global $categorie;
	$categorie[ $slug ] = $dati;
}

/**
 * Surrogato di get_file_data: legge le intestazioni dal commento in cima.
 *
 * Stessa logica del core, ridotta all'osso: il vero get_file_data vive in
 * wp-includes/functions.php, che tira dentro mezzo WordPress.
 *
 * @param string                $file       Il file.
 * @param array<string, string> $predefinite Nome del campo => etichetta.
 * @return array<string, string> I valori letti.
 */
function get_file_data( $file, $predefinite ) {
	$testa = (string) file_get_contents( $file, false, null, 0, 8192 );
	$testa = str_replace( "\r", "\n", $testa );
	$fuori = array();

	foreach ( $predefinite as $campo => $etichetta ) {
		if ( preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*' . preg_quote( $etichetta, '/' ) . ':(.*)$/mi', $testa, $trovato ) && $trovato[1] ) {
			$fuori[ $campo ] = trim( (string) preg_replace( '/\s*(?:\*\/|\?>).*/', '', $trovato[1] ) );
		} else {
			$fuori[ $campo ] = '';
		}
	}

	return $fuori;
}

require_once $plugin . '/inc/Traduzioni.php';
require_once $plugin . '/inc/Patterns.php';

\Emme\Patterns::init();
\Emme\Patterns::registra();

prova_pattern( 'si aggancia a init dopo i blocchi', array( array( 'init', 20 ) ), $agganciati );
prova_pattern( 'registra la categoria quattroemme', true, isset( $categorie['quattroemme'] ) );
prova_pattern( 'registra tutti i pattern', count( $file ), count( $registrati ) );

$senza_contenuto = array();

foreach ( $registrati as $slug => $dati ) {
	if ( ! str_contains( (string) ( $dati['content'] ?? '' ), '<!-- wp:' ) ) {
		$senza_contenuto[] = "$slug: nessun blocco nel contenuto";
	}

	if ( str_contains( (string) ( $dati['content'] ?? '' ), '<?php' ) ) {
		$senza_contenuto[] = "$slug: il PHP non e stato eseguito";
	}
}

prova_pattern( 'ognuno ha il suo contenuto', array(), $senza_contenuto );

// Titolo e descrizione devono passare dalla traduzione con contesto: e'
// esattamente il passaggio che mancava.
$contesti = array();

foreach ( $tradotti as $uno ) {
	$contesti[ $uno[0] ] = ( $contesti[ $uno[0] ] ?? 0 ) + 1;
}

prova_pattern( 'ogni titolo passa dalla traduzione', count( $file ), $contesti['Pattern title'] ?? 0 );
prova_pattern( 'e ogni descrizione pure', count( $file ), $contesti['Pattern description'] ?? 0 );

/*
 * I VALORI CHE RIPIEGANO IN SILENZIO.
 *
 * Aspetto, livello e peso di un titolo si scelgono da un elenco chiuso, e
 * un valore che non c'e' NON da' errore: `Titoli::aspetto()` e le sue
 * sorelle ripiegano sul valore piu' comune, apposta, perche' una pagina
 * scritta con una versione futura del plugin deve restare leggibile con
 * una vecchia.
 *
 * Buono in pagina, pessimo in un pattern: il 18/11/2026 tutti e tre i
 * pattern di elenco dicevano `"aspetto":"scheda"`, che non esiste, e
 * nessuno se n'era accorto perche' il titolo si disegnava lo stesso.
 */
$titoli = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/shared/titoli.json' ), true );

$ammessi = array(
	'aspetto' => array_keys( (array) ( $titoli['aspetti'] ?? array() ) ),
	'livello' => (array) ( $titoli['livelli'] ?? array() ),
	'peso'    => array_keys( (array) ( $titoli['pesi'] ?? array() ) ),
);

$inventati = array();

foreach ( $file as $percorso ) {
	$sorgente = (string) file_get_contents( $percorso );
	$nome     = basename( $percorso );

	foreach ( $ammessi as $chiave => $valori ) {
		// Un elenco vuoto vuol dire che quella voce non sta nella libreria:
		// senza elenco non c e niente da controllare.
		if ( array() === $valori ) {
			continue;
		}

		preg_match_all( '/"' . $chiave . '":"([a-z0-9-]+)"/', $sorgente, $trovati );

		foreach ( $trovati[1] as $valore ) {
			if ( ! in_array( $valore, $valori, true ) ) {
				$inventati[] = "$nome: $chiave = $valore";
			}
		}
	}
}

prova_pattern( 'nessun aspetto, livello o peso inventato', array(), $inventati );

echo "\n==============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
