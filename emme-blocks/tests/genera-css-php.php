<?php
/**
 * Genera con il PHP il CSS di tutti i casi di prova, e lo stampa come JSON.
 *
 * Serve al confronto con il generatore JavaScript: vedi prove-confronto.mjs.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once dirname( __DIR__ ) . '/inc/Css/Builder.php';

use Emme\Css\Builder;

$casi = json_decode( (string) file_get_contents( __DIR__ . '/casi.json' ), true );

if ( ! is_array( $casi ) ) {
	fwrite( STDERR, "casi.json non leggibile\n" );
	exit( 2 );
}

$fuori = array();

foreach ( $casi as $nome => $style ) {
	if ( str_starts_with( (string) $nome, '_' ) || ! is_array( $style ) ) {
		continue;
	}

	$fuori[ $nome ] = Builder::block_stylesheet( 'prova01', $style );
}

echo json_encode( $fuori, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
