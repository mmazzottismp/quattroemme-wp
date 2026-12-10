<?php
/**
 * Le prove delle schede quattroemme.
 *
 * Nascono il 12/11/2026 con il blocco, e guardano la cosa che lo rende
 * diverso da un pannello qualsiasi: **non c'e' una riga di JavaScript**.
 * «Una sola fra tante» la fa il browser, con un gruppo di pulsanti di
 * scelta, e da li' arrivano gratis le frecce, lo stato annunciato e il
 * fatto che non possa non partire.
 *
 * Quello che si controlla qui e' che quel meccanismo resti: basta che
 * qualcuno tolga il `name` comune, o nasconda il pulsante con
 * `display: none`, e le schede smettono di funzionare senza che nessuna
 * altra prova se ne accorga.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once __DIR__ . '/aiuti.php';

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_schede( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nProve delle schede quattroemme\n==============================\n";

$plugin = dirname( __DIR__ );
$gruppo = $plugin . '/src/blocks/schede';
$voce   = $plugin . '/src/blocks/schede-voce';

$render_gruppo = senza_commenti( (string) @file_get_contents( $gruppo . '/render.php' ) );
$render_voce   = senza_commenti( (string) @file_get_contents( $voce . '/render.php' ) );
$edit_gruppo   = senza_commenti( (string) @file_get_contents( $gruppo . '/edit.js' ) );
$edit_voce     = senza_commenti( (string) @file_get_contents( $voce . '/edit.js' ) );
$foglio        = senza_commenti( (string) @file_get_contents( $gruppo . '/style.scss' ) );

echo "\nI file ci sono\n";

prova_schede( 'il gruppo ha il suo render', true, '' !== $render_gruppo );
prova_schede( 'la voce ha il suo render', true, '' !== $render_voce );
prova_schede( 'e il gruppo ha il suo foglio di stile', true, '' !== $foglio );

// ---------------------------------------------------------------------------
echo "\nNiente JavaScript: lo fa il browser\n";

/*
 * Il cuore del blocco. Un gruppo di pulsanti di scelta con lo stesso `name`
 * da' tre cose che a scriverle a mano si sbagliano sempre in un pezzo: una
 * sola aperta, le frecce che spostano, lo stato annunciato.
 */
prova_schede( 'ogni voce e un pulsante di scelta', true, str_contains( $render_voce, 'type="radio"' ) );
prova_schede( 'il nome del gruppo arriva dal blocco che le tiene insieme', true, str_contains( $render_voce, "\$block->context['emme/schede']" ) );
prova_schede( 'e la linguetta e un etichetta legata a quel pulsante', true, str_contains( $render_voce, '<label class="emme-sch__linguetta" for=' ) );

// Nessuna voce nasce accesa: a dire quale si vede per prima e' il CSS.
prova_schede( 'nessuna voce nasce accesa', false, str_contains( $render_voce, 'checked' ) );
prova_schede(
	'e finche nessuno ha cliccato si vede la prima',
	true,
	str_contains( $foglio, ':not(:has(.emme-sch__scelta:checked)) .emme-sch__voce:first-child .emme-sch__corpo' )
);

// Nessuno script, da nessuna parte.
prova_schede( 'il gruppo non chiede nessuno script', false, str_contains( $render_gruppo, 'Output::use_' ) && ! str_contains( $render_gruppo, 'use_sfondo' ) && ! str_contains( $render_gruppo, 'use_animations' ) && ! str_contains( $render_gruppo, 'use_ancoraggio' ) );
prova_schede( 'e il blocco non dichiara uno script per il sito', false, str_contains( (string) @file_get_contents( $gruppo . '/block.json' ), '"viewScript"' ) );

// ---------------------------------------------------------------------------
echo "\nIl pulsante si nasconde senza spegnerlo\n";

/*
 * `display: none` e `visibility: hidden` tolgono un elemento dal giro del
 * tabulatore: il pulsante sparirebbe davvero, e con lui le frecce. Si
 * rimpicciolisce e si porta fuori dalla vista, che e' il modo di nascondere
 * una cosa lasciandola utilizzabile.
 */
prova_schede( 'non si spegne con display none', false, (bool) preg_match( '/\.emme-sch__scelta\s*\{[^}]*display:\s*none/s', $foglio ) );
prova_schede( 'ne con visibility hidden', false, (bool) preg_match( '/\.emme-sch__scelta\s*\{[^}]*visibility:\s*hidden/s', $foglio ) );
prova_schede( 'si ritaglia e si porta fuori', true, (bool) preg_match( '/\.emme-sch__scelta\s*\{[^}]*clip-path/s', $foglio ) );

// Il fuoco si deve vedere, e sta sul pulsante: si disegna sulla linguetta.
prova_schede( 'il fuoco si vede sulla linguetta', true, str_contains( $foglio, '.emme-sch__scelta:focus-visible + .emme-sch__linguetta' ) );

// ---------------------------------------------------------------------------
echo "\nLa disposizione, e le due trappole del 12/11/2026\n";

/*
 * 1. `repeat( auto-fit, ... )` con una misura intrinseca non e' valido: il
 *    browser buttava via la dichiarazione e le linguette andavano a capo a
 *    meta' parola.
 * 2. `grid-column: 1 / -1` senza colonne dichiarate non spanna niente: il
 *    pannello restava largo quanto una linguetta.
 *
 * Con una riga che va a capo nessuno dei due problemi esiste, e il pannello
 * e' largo quanto il blocco. Misurato in Chrome: pannello 760 su un blocco
 * di 760.
 */
prova_schede( 'non si usa una griglia', false, str_contains( $foglio, 'grid-template-columns' ) );
prova_schede( 'il pannello va a capo e prende tutta la riga', true, str_contains( $foglio, 'flex: 0 0 100%' ) );
prova_schede( 'e sta dopo tutte le linguette', true, (bool) preg_match( '/\.emme-sch__corpo\s*\{[^}]*order:\s*1/s', $foglio ) );

// ---------------------------------------------------------------------------
echo "\nIl ripiego dove :has() non c e\n";

/*
 * Senza `:has()` nessuna regola che decide il pannello vale, quindi non se
 * ne vedrebbe nessuno: una pagina muta. Il ripiego rimette tutto in fila.
 */
prova_schede( 'c e un ripiego dichiarato', true, str_contains( $foglio, '@supports not selector(:has(*))' ) );
prova_schede( 'e rimette i pannelli in fila', true, (bool) preg_match( '/@supports not selector\(:has\(\*\)\).*?\.emme-sch__corpo\s*\{\s*display:\s*block/s', $foglio ) );

// ---------------------------------------------------------------------------
echo "\nNell editor i pannelli restano aperti\n";

/*
 * Un pannello nascosto nell'editor e' un pannello che non si puo' scrivere.
 * Stessa scelta della fisarmonica, per la stessa ragione.
 */
prova_schede( 'nell editor non c e nessun pulsante di scelta', false, str_contains( $edit_voce, 'type="radio"' ) );
prova_schede( 'e il pannello lo dice', true, str_contains( $edit_gruppo, 'every panel stays open' ) );

// Il titolo si scrive dentro al blocco, dove si vede.
prova_schede( 'il titolo si scrive nel blocco', true, str_contains( $edit_voce, 'RichText' ) );

// ---------------------------------------------------------------------------
echo "\nQuello che arriva dalla pagina si controlla\n";

prova_schede( 'l aspetto passa da un elenco chiuso', true, str_contains( $render_gruppo, "array( 'linguette', 'pillole', 'sottolineate' )" ) );
prova_schede( 'l allineamento pure', true, str_contains( $render_gruppo, "array( 'sinistra', 'centro', 'destra', 'distese' )" ) );
prova_schede( 'il titolo passa da wp_kses', true, str_contains( $render_voce, 'wp_kses(' ) );
prova_schede( 'una voce senza titolo non esce', true, str_contains( $render_voce, 'wp_strip_all_tags( $emme_titolo )' ) );
prova_schede( 'un gruppo senza voci nemmeno', true, str_contains( $render_gruppo, "'' === trim( \$content )" ) );

// Il gruppo si annuncia a chi non vede.
prova_schede( 'il gruppo ha un nome per i lettori di schermo', true, str_contains( $render_gruppo, "'aria-label'" ) );

// ---------------------------------------------------------------------------
echo "\n==============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
