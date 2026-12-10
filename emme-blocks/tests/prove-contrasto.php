<?php
/**
 * Prove del contrasto.
 *
 * Il 04/11/2026 il contrasto delle quattro varianti era stato verificato con
 * il calcolo — a mano, una volta sola. Bastava ritoccare un colore perche'
 * quella verifica diventasse falsa senza che nessuno se ne accorgesse: e'
 * esattamente il tipo di controllo che va messo in una prova, non in un
 * documento.
 *
 * Qui si controllano tre cose: che la formula sia giusta (su valori di cui si
 * conosce il risultato), che il tema e tutte le sue varianti rispettino il
 * livello AA sulle coppie che usano davvero, e che il gemello JavaScript usi
 * gli stessi numeri del PHP.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once dirname( __DIR__ ) . '/inc/Contrasto.php';

use Emme\Contrasto;

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_contrasto( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nProve del contrasto\n===================\n";

/*
 * I due estremi sono noti e non dipendono da nessuna scelta nostra: nero su
 * bianco fa 21, un colore con se stesso fa 1. Se questi due sbagliano, tutto
 * il resto del file sta misurando con un metro storto.
 */
echo "\nLa formula\n";

prova_contrasto( 'nero su bianco fa 21', 21.0, round( (float) Contrasto::rapporto( '#000000', '#ffffff' ), 2 ) );
prova_contrasto( 'un colore con se stesso fa 1', 1.0, round( (float) Contrasto::rapporto( '#485b4c', '#485b4c' ), 2 ) );
prova_contrasto( 'non conta quale dei due e il testo', true, Contrasto::rapporto( '#000', '#fff' ) === Contrasto::rapporto( '#fff', '#000' ) );
prova_contrasto( 'la forma corta vale come la lunga', Contrasto::rapporto( '#ffffff', '#000000' ), Contrasto::rapporto( '#fff', '#000' ) );
prova_contrasto( 'il cancelletto e facoltativo', Contrasto::rapporto( '#ffffff', '#000000' ), Contrasto::rapporto( 'ffffff', '000000' ) );

echo "\nQuello che non si capisce non si calcola\n";

prova_contrasto( 'un gradiente', null, Contrasto::rapporto( 'linear-gradient(red, blue)', '#fff' ) );
prova_contrasto( 'una variabile CSS', null, Contrasto::rapporto( 'var(--wp--preset--color--base)', '#fff' ) );
prova_contrasto( 'una stringa vuota', null, Contrasto::rapporto( '', '#fff' ) );
prova_contrasto( 'un colore con la trasparenza', null, Contrasto::rapporto( 'rgba(0,0,0,.5)', '#fff' ) );
prova_contrasto( 'cifre che non sono esadecimali', null, Contrasto::rapporto( '#gggggg', '#fff' ) );

/*
 * Il cuore. Le coppie sono quelle che theme.json usa davvero — testo sul
 * fondo, collegamenti, testo dentro il pulsante — e ogni variante di colore
 * deve rispettarle tutte: una variante e' un vestito diverso, non un
 * permesso a diventare illeggibili.
 */
echo "\nIl tema e tutte le sue varianti rispettano il livello AA\n";

$radice = dirname( __DIR__, 2 );
$soglie = Contrasto::soglie();
$coppie = Contrasto::coppie();

prova_contrasto( 'le coppie si leggono', true, count( $coppie ) > 0 );
prova_contrasto( 'la soglia AA e 4,5', 4.5, $soglie['aa'] ?? null );

$file = array_merge(
	array( $radice . '/emme-theme/theme.json' ),
	glob( $radice . '/emme-theme/styles/{,*/}*.json', GLOB_BRACE )
);

$controllate = 0;

foreach ( $file as $percorso ) {
	$dati = json_decode( (string) file_get_contents( $percorso ), true );

	if ( ! is_array( $dati ) ) {
		continue;
	}

	$palette = $dati['settings']['color']['palette'] ?? null;

	// Le varianti di sola tipografia non toccano i colori: non c'e' niente
	// da controllare, ed e' giusto cosi'.
	if ( null === $palette ) {
		continue;
	}

	$colori = array();

	foreach ( $palette as $voce ) {
		$colori[ $voce['slug'] ] = $voce['color'];
	}

	$nome    = basename( $percorso );
	$bassi   = array();
	++$controllate;

	foreach ( $coppie as $coppia ) {
		$testo  = $colori[ $coppia['testo'] ] ?? null;
		$sfondo = $colori[ $coppia['sfondo'] ] ?? null;

		if ( null === $testo || null === $sfondo ) {
			$bassi[] = $coppia['testo'] . ' su ' . $coppia['sfondo'] . ': manca il colore';
			continue;
		}

		$misura = Contrasto::rapporto( $testo, $sfondo );
		$soglia = $soglie[ $coppia['soglia'] ] ?? 4.5;

		if ( null === $misura ) {
			$bassi[] = $coppia['testo'] . ' su ' . $coppia['sfondo'] . ': colore illeggibile nel file';
			continue;
		}

		if ( $misura < $soglia ) {
			$bassi[] = sprintf(
				'%s su %s (%s): %.2f invece di %.1f',
				$coppia['testo'],
				$coppia['sfondo'],
				$coppia['dove'],
				$misura,
				$soglia
			);
		}
	}

	prova_contrasto( $nome, array(), $bassi );
}

prova_contrasto( 'le palette da controllare si trovano', true, $controllate >= 4 );

/*
 * I due gemelli devono dare lo stesso numero, e lo danno solo se hanno gli
 * stessi numeri scritti dentro. Questa prova non esegue il JavaScript: legge
 * il file e cerca le costanti. E' un controllo di superficie, ma prende il
 * caso che capita davvero — una cifra cambiata in uno solo dei due file.
 */
echo "\nIl gemello JavaScript usa gli stessi numeri\n";

$js = (string) file_get_contents( dirname( __DIR__ ) . '/src/lib/contrasto.js' );

foreach ( array( '0.03928', '12.92', '0.055', '1.055', '2.4', '0.2126', '0.7152', '0.0722', '0.05' ) as $numero ) {
	prova_contrasto( "c'e $numero", true, str_contains( $js, $numero ) );
}

/*
 * Trappola ripetuta il 09/11/2026, scrivendo proprio l'avviso del contrasto.
 *
 * `useSettings` restituisce i preset a volte come elenco semplice e a volte
 * divisi per origine (default, theme, custom): dipende dal tipo di preset, e
 * l'elenco di quali sta dentro al core. Chi li legge come semplice array, nel
 * secondo caso si ritrova le mani vuote — e un avviso che non compare non si
 * vede, quindi il difetto resta li'.
 *
 * La regola e' una sola: chi chiama `useSettings` passa da
 * `normalizzaPreset`. Era gia' scritta nella sezione 13 del documento di
 * progetto; adesso e' anche una prova.
 */
echo "\nChi legge i preset li normalizza\n";

$senza_normalizzare = array();

foreach ( glob( dirname( __DIR__ ) . '/src/{controls,blocks,lib}/{,*/}*.js', GLOB_BRACE ) as $percorso ) {
	$sorgente = (string) file_get_contents( $percorso );

	if ( ! str_contains( $sorgente, 'useSettings(' ) ) {
		continue;
	}

	if ( ! str_contains( $sorgente, 'normalizzaPreset' ) ) {
		$senza_normalizzare[] = basename( $percorso );
	}
}

prova_contrasto( 'nessun file legge i preset grezzi', array(), $senza_normalizzare );

echo "\n===================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
