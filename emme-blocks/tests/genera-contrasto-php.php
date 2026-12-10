<?php
/**
 * Produce i contrasti calcolati dal PHP, perche' il JavaScript li confronti.
 *
 * Stesso meccanismo di genera-css-php.php: questo file non prova niente, fa
 * solo uscire dei numeri. Il confronto lo fa prove-contrasto.mjs.
 *
 * Le coppie sono quelle vere del tema e delle sue varianti, piu' i casi
 * limite — i due estremi e i valori che non si devono poter calcolare.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once dirname( __DIR__ ) . '/inc/Contrasto.php';

use Emme\Contrasto;

$da_provare = array(
	array( '#000000', '#ffffff' ),
	array( '#fff', '#000' ),
	array( 'ffffff', '000000' ),
	array( '#485b4c', '#485b4c' ),
	array( '#7f7f7f', '#808080' ),
	// Quelli che non si devono poter calcolare: il JavaScript deve dire
	// null esattamente come il PHP, non zero e non uno.
	array( 'linear-gradient(red, blue)', '#ffffff' ),
	array( 'var(--wp--preset--color--base)', '#ffffff' ),
	array( 'rgba(0,0,0,.5)', '#ffffff' ),
	array( '', '#ffffff' ),
	array( '#gggggg', '#ffffff' ),
);

// Tutte le coppie dichiarate, su tutte le palette che il tema spedisce.
$radice = dirname( __DIR__, 2 );
$file   = array_merge(
	array( $radice . '/emme-theme/theme.json' ),
	glob( $radice . '/emme-theme/styles/{,*/}*.json', GLOB_BRACE )
);

foreach ( $file as $percorso ) {
	$dati    = json_decode( (string) file_get_contents( $percorso ), true );
	$palette = $dati['settings']['color']['palette'] ?? null;

	if ( ! is_array( $palette ) ) {
		continue;
	}

	$colori = array();

	foreach ( $palette as $voce ) {
		$colori[ $voce['slug'] ] = $voce['color'];
	}

	foreach ( Contrasto::coppie() as $coppia ) {
		$testo  = $colori[ $coppia['testo'] ] ?? null;
		$sfondo = $colori[ $coppia['sfondo'] ] ?? null;

		if ( null !== $testo && null !== $sfondo ) {
			$da_provare[] = array( $testo, $sfondo );
		}
	}
}

$risultati = array();

foreach ( $da_provare as $coppia ) {
	$risultati[ $coppia[0] . '|' . $coppia[1] ] = Contrasto::rapporto( $coppia[0], $coppia[1] );
}

echo json_encode( $risultati, JSON_UNESCAPED_SLASHES );
