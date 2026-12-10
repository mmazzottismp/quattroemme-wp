<?php
/**
 * Prove del contratto pubblico.
 *
 * Il contenuto di una pagina WordPress e' un commento HTML dentro al database:
 * `<!-- wp:emme/carosello {"larghezza":60} -->`. Dentro ci finiscono il nome
 * del blocco, i nomi degli attributi e gli slug dei preset.
 *
 * Quei nomi quindi non sono nostri: sono scritti nei siti dei clienti, e
 * nessuno andra' a riscriverli a mano. Cambiarne uno non rompe il nostro
 * codice — tutte le prove restano verdi — rompe le pagine gia' consegnate, e
 * lo si scopre settimane dopo.
 *
 * Queste prove confrontano `contratto.json` con quello che c'e' davvero. Non
 * verificano che il codice funzioni: verificano che non abbiamo cambiato
 * idea per sbaglio. Aggiungere e' sempre permesso, togliere e rinominare no.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_contratto( string $nome, mixed $atteso, mixed $ottenuto ): void {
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
 * Legge un file JSON e lo restituisce come array.
 *
 * @param string $file Percorso completo.
 * @return array<string, mixed>|null L'array, oppure null se il file non si legge.
 */
function leggi_json( string $file ): ?array {
	if ( ! is_readable( $file ) ) {
		return null;
	}

	$dati = json_decode( (string) file_get_contents( $file ), true );

	return is_array( $dati ) ? $dati : null;
}

echo "\nProve del contratto pubblico\n============================\n";

$radice    = dirname( __DIR__, 2 );
$contratto = leggi_json( __DIR__ . '/contratto.json' );
$tema      = leggi_json( $radice . '/emme-theme/theme.json' );

echo "\nI file si leggono\n";
prova_contratto( 'contratto.json', true, null !== $contratto );
prova_contratto( 'theme.json del tema', true, null !== $tema );

if ( null === $contratto || null === $tema ) {
	echo "\n============================\n";
	echo "Passate: $passate   Fallite: $fallite\n\n";

	exit( 1 );
}

/*
 * I blocchi veri, letti dai block.json. La chiave e' il nome pubblico
 * (`emme/carosello`), il valore l'elenco ordinato dei suoi attributi.
 */
$sul_disco = array();

foreach ( glob( dirname( __DIR__ ) . '/src/blocks/*/block.json' ) as $file ) {
	$dati = leggi_json( $file );

	if ( null === $dati || empty( $dati['name'] ) ) {
		continue;
	}

	$attributi = array_keys( $dati['attributes'] ?? array() );
	sort( $attributi );

	$sul_disco[ $dati['name'] ] = array(
		'attributi' => $attributi,
		'completi'  => $dati['attributes'] ?? array(),
	);
}

echo "\nI blocchi consegnati esistono ancora\n";

foreach ( array_keys( $contratto['blocchi'] ) as $nome ) {
	prova_contratto( $nome, true, isset( $sul_disco[ $nome ] ) );
}

/*
 * E NESSUN BLOCCO PUO' RESTARE FUORI DAL CONTRATTO SENZA CHE QUALCUNO LO
 * DECIDA.
 *
 * Fino al 10/12/2026 il contratto congelava otto blocchi su ventitre: era
 * fermo al giorno in cui era stato scritto, e tutto quello che era nato dopo
 * - la fisarmonica, le schede, il mazzo, il contatore, il titolo, i sei
 * blocchetti dei dati, l'elenco - si poteva rinominare senza che diventasse
 * rossa nessuna prova. Proprio i piu' recenti, cioe' quelli su cui si mette
 * ancora le mani.
 *
 * Non bastava aggiungerli: bastava dimenticarsene una volta e il buco
 * tornava. Questa prova fa in modo che un blocco nuovo non possa essere
 * dimenticato: o entra nel contratto, o viene dichiarato escluso con il
 * motivo scritto. Si congela con `node strumenti/congela-contratto.mjs`.
 */
echo "\nE nessun blocco e rimasto fuori dal contratto\n";

$fuori_dal_contratto = array_values(
	array_diff(
		array_keys( $sul_disco ),
		array_keys( $contratto['blocchi'] ),
		array_keys( $contratto['esclusi'] ?? array() )
	)
);

prova_contratto( 'tutti i blocchi su disco sono congelati o esclusi', array(), $fuori_dal_contratto );

$esclusi_senza_motivo = array();

foreach ( $contratto['esclusi'] ?? array() as $nome => $motivo ) {
	if ( ! is_string( $motivo ) || strlen( trim( $motivo ) ) < 20 ) {
		$esclusi_senza_motivo[] = $nome;
	}
}

prova_contratto( 'e ogni escluso dice perche lo e', array(), $esclusi_senza_motivo );

/*
 * Il cuore della prova. Un attributo sparito o rinominato non si vede
 * dall'editor — il blocco nuovo funziona benissimo — ma nelle pagine gia'
 * salvate quel valore resta scritto e nessuno lo legge piu': la pagina torna
 * ai valori predefiniti, in silenzio.
 */
echo "\nNessun attributo e sparito o cambiato nome\n";

foreach ( $contratto['blocchi'] as $nome => $congelati ) {
	if ( ! isset( $sul_disco[ $nome ] ) ) {
		continue;
	}

	$mancanti = array_values( array_diff( $congelati, $sul_disco[ $nome ]['attributi'] ) );

	prova_contratto( $nome, array(), $mancanti );
}

/*
 * Un attributo senza valore predefinito arriva a render.php come niente, e
 * questo vale anche per le pagine salvate prima che l'attributo esistesse:
 * sono la maggioranza. Il predefinito e' quello che fa sopravvivere il
 * vecchio contenuto a un blocco nuovo.
 */
echo "\nOgni attributo ha un valore predefinito\n";

foreach ( $sul_disco as $nome => $blocco ) {
	$senza = array();

	foreach ( $blocco['completi'] as $chiave => $definizione ) {
		if ( ! is_array( $definizione ) || ! array_key_exists( 'default', $definizione ) ) {
			$senza[] = $chiave;
		}
	}

	prova_contratto( $nome, array(), $senza );
}

/*
 * Gli slug dei preset finiscono nel contenuto come
 * `var:preset|color|primary`. Rinominare `primary` nel tema significa che
 * ogni pagina gia' fatta punta a un colore che non esiste piu', e un colore
 * che non esiste non si vede: lo sfondo diventa trasparente senza un errore.
 */
echo "\nGli slug dei preset del tema esistono ancora\n";

$slug_tema = array(
	'colori'     => array(),
	'spaziature' => array(),
	'corpi'      => array(),
	'caratteri'  => array(),
);

foreach ( $tema['settings']['color']['palette'] ?? array() as $voce ) {
	$slug_tema['colori'][] = $voce['slug'];
}

foreach ( $tema['settings']['spacing']['spacingSizes'] ?? array() as $voce ) {
	$slug_tema['spaziature'][] = $voce['slug'];
}

foreach ( $tema['settings']['typography']['fontSizes'] ?? array() as $voce ) {
	$slug_tema['corpi'][] = $voce['slug'];
}

foreach ( $tema['settings']['typography']['fontFamilies'] ?? array() as $voce ) {
	$slug_tema['caratteri'][] = $voce['slug'];
}

foreach ( $contratto['preset'] as $famiglia => $congelati ) {
	$mancanti = array_values( array_diff( $congelati, $slug_tema[ $famiglia ] ?? array() ) );

	prova_contratto( $famiglia, array(), $mancanti );
}

/*
 * Questa e' la prova che tiene insieme le due richieste che sembrano opposte:
 * "centinaia di siti diversi" e "non rompere quelli consegnati". Si fanno
 * convivere in un modo solo — una variazione cambia i VALORI e mai gli SLUG.
 * Una variazione che togliesse `accent` dalla palette spegnerebbe ogni blocco
 * che lo usa, in tutti i siti che adottano quella variazione.
 */
echo "\nLe variazioni cambiano i valori, non gli slug\n";

$varianti = glob( $radice . '/emme-theme/styles/{,*/}*.json', GLOB_BRACE );

foreach ( $varianti as $file ) {
	$dati = leggi_json( $file );

	// Su Windows `glob` restituisce percorsi con le barre miste: si livellano
	// tutte in avanti, altrimenti il prefisso da togliere non combacia.
	$nome = str_replace(
		str_replace( '\\', '/', $radice ) . '/emme-theme/styles/',
		'',
		str_replace( '\\', '/', $file )
	);

	if ( null === $dati ) {
		continue;
	}

	// Una variazione che non tocca la palette va benissimo: eredita quella del
	// tema. Si controllano solo quelle che la ridichiarano.
	$palette = $dati['settings']['color']['palette'] ?? null;

	if ( null === $palette ) {
		continue;
	}

	$suoi = array();

	foreach ( $palette as $voce ) {
		$suoi[] = $voce['slug'];
	}

	$mancanti = array_values( array_diff( $contratto['preset']['colori'], $suoi ) );

	prova_contratto( $nome, array(), $mancanti );
}

prova_contratto( 'le variazioni si trovano', true, count( $varianti ) > 0 );

/*
 * L'altra meta' del contratto: i blocchi chiedono i colori al tema, quindi
 * senza quel tema non funzionano. Il plugin deve dirlo, e deve nominare il
 * tema giusto — una costante scritta male fa comparire l'avviso proprio
 * mentre il tema e' attivo, che e' il modo piu' veloce per farlo ignorare.
 */
echo "\nIl plugin dichiara il tema che gli serve\n";

require_once dirname( __DIR__ ) . '/inc/TemaRichiesto.php';

$cartella_tema = basename( $radice . '/emme-theme' );
$principale    = (string) file_get_contents( dirname( __DIR__ ) . '/emme-blocks.php' );

prova_contratto( 'nomina la cartella del tema', $cartella_tema, \Emme\TemaRichiesto::TEMA );
prova_contratto( 'quella cartella esiste', true, is_dir( $radice . '/emme-theme' ) );
prova_contratto( 'il file principale lo aggancia', true, str_contains( $principale, 'TemaRichiesto::init()' ) );
prova_contratto( 'con un altro tema avvisa', true, \Emme\TemaRichiesto::serve_avviso( 'twentytwentyfive' ) );
prova_contratto( 'con il nostro tema sta zitto', false, \Emme\TemaRichiesto::serve_avviso( 'emme-theme' ) );

/*
 * Non e' un errore: e' il promemoria. Un blocco nuovo entra nel contratto il
 * giorno in cui viene rilasciato, non il giorno in cui viene scritto — prima
 * di allora i suoi nomi si possono ancora cambiare gratis.
 */
echo "\nBlocchi non ancora congelati\n";

$esclusi = array_keys( $contratto['esclusi'] ?? array() );
$nuovi   = array_values( array_diff( array_keys( $sul_disco ), array_keys( $contratto['blocchi'] ), $esclusi ) );

if ( array() === $nuovi ) {
	echo "  --   nessuno: tutti i blocchi sono nel contratto\n";
} else {
	foreach ( $nuovi as $nome ) {
		echo "  --   $nome: da aggiungere a contratto.json quando lo rilasci\n";
	}
}

foreach ( $esclusi as $nome ) {
	echo "  --   $nome: escluso di proposito (" . $contratto['esclusi'][ $nome ] . ")\n";
}

echo "\n============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
