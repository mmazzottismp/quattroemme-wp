<?php
/**
 * Le prove della fisarmonica quattroemme.
 *
 * La cosa che questo blocco promette, e che le prove devono difendere, e' che
 * **non c'e' JavaScript**. Le righe sono i `<details>` del browser: si aprono
 * e si chiudono da sole, rispondono alla tastiera, si fanno trovare da Ctrl+F
 * anche da chiuse, dicono a un lettore di schermo se sono aperte, e «una
 * alla volta» si ottiene con l'attributo `name` - che e' il browser a
 * onorare, come fa con i pulsanti di una scelta singola.
 *
 * E' facile, un domani, «sistemare» una di queste cose con due righe di
 * script - un'animazione piu' morbida, una transizione sull'altezza - e
 * ritrovarsi con una fisarmonica che senza JavaScript non si apre piu'. Da
 * qui le prove.
 *
 * Verificato in un browser vero il 12/11/2026: aperta la prima, la terza che
 * era aperta si e' chiusa da sola; aperta la seconda, la prima si e' chiusa.
 * Una sola aperta, sempre, senza una riga di script.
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
function prova_fis( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nProve della fisarmonica\n=======================\n";

$plugin  = dirname( __DIR__ );
$gruppo  = $plugin . '/src/blocks/fisarmonica';
$voce    = $plugin . '/src/blocks/fisarmonica-voce';

$json_gruppo = json_decode( (string) @file_get_contents( $gruppo . '/block.json' ), true );
$json_voce   = json_decode( (string) @file_get_contents( $voce . '/block.json' ), true );

$render_gruppo = (string) @file_get_contents( $gruppo . '/render.php' );
$render_voce   = (string) @file_get_contents( $voce . '/render.php' );
$edit_gruppo   = senza_commenti( (string) @file_get_contents( $gruppo . '/edit.js' ) );
$edit_voce     = senza_commenti( (string) @file_get_contents( $voce . '/edit.js' ) );
$foglio        = (string) @file_get_contents( $gruppo . '/style.scss' );

prova_fis( 'i due blocchi si leggono', true, is_array( $json_gruppo ) && is_array( $json_voce ) );

// ---------------------------------------------------------------------------
echo "\nNiente JavaScript, e non per modo di dire\n";

/*
 * Nessuno script di vista, ne' sul gruppo ne' sulla riga. Se un domani ne
 * servisse uno, questa prova va cambiata **apposta**, e chi la cambia si
 * trova davanti il commento in cima a questo file.
 */
prova_fis( 'il gruppo non ha uno script di vista', false, isset( $json_gruppo['viewScript'] ) );
prova_fis( 'la riga nemmeno', false, isset( $json_voce['viewScript'] ) );
prova_fis( 'e nessuno dei due accende uno script condiviso', false, str_contains( $render_gruppo . $render_voce, 'wp_enqueue_script' ) );

// ---------------------------------------------------------------------------
echo "\nLe righe sono i details del browser\n";

prova_fis( 'la riga e un details', true, str_contains( $render_voce, '<details ' ) );
prova_fis( 'con dentro un summary', true, str_contains( $render_voce, '<summary' ) );

/*
 * «UNA ALLA VOLTA» SI FA CON IL NOME.
 *
 * I `<details>` che hanno lo stesso `name` si comportano come i pulsanti di
 * una scelta singola: aprendone uno si chiude quello di prima. Lo fa il
 * browser. Dove non e' ancora supportato ne restano aperti piu' d'uno, ed e'
 * il ripiego giusto - si legge tutto, invece di non potersi aprire niente.
 */
prova_fis( 'una alla volta si fa con il nome', true, str_contains( $render_voce, "\$emme_extra['name'] = 'emme-fis-'" ) );
prova_fis( 'e il nome arriva dal gruppo, non dalla riga', true, str_contains( $render_voce, "\$block->context['emme/fisarmonicaUno']" ) );

// ---------------------------------------------------------------------------
echo "\nIl gruppo e la riga si parlano\n";

prova_fis( 'il gruppo offre il suo contesto', 'emmeId', $json_gruppo['providesContext']['emme/fisarmonica'] ?? null );
prova_fis( 'e dice anche se ne resta aperta una sola', 'uno', $json_gruppo['providesContext']['emme/fisarmonicaUno'] ?? null );
prova_fis( 'la riga lo legge', true, in_array( 'emme/fisarmonica', (array) ( $json_voce['usesContext'] ?? array() ), true ) );

// Una riga da sola, trascinata fuori, non deve esistere: il blocco dichiara
// chi e' il suo genitore e WordPress non la offre altrove.
prova_fis( 'la riga sta solo dentro al gruppo', array( 'emme/fisarmonica' ), $json_voce['parent'] ?? array() );
prova_fis( 'e fuori non si disegna', true, str_contains( $render_voce, "if ( '' === \$emme_gruppo )" ) );

// ---------------------------------------------------------------------------
echo "\nIl disegno non rompe il comportamento\n";

/*
 * Il triangolino di fabbrica si toglie perche' ne disegniamo uno nostro, che
 * gira. Si toglie il DISEGNO, non il comportamento: `list-style: none` e lo
 * pseudo-elemento di Safari non toccano ne' il clic, ne' la tastiera, ne'
 * quello che un lettore di schermo annuncia.
 */
prova_fis( 'il segno di fabbrica e solo nascosto', true, str_contains( $foglio, 'list-style: none' ) && str_contains( $foglio, '::-webkit-details-marker' ) );

// Il fuoco si deve vedere: su una fisarmonica girata con il tabulatore e'
// l'unica cosa che dice a che riga si e' arrivati.
prova_fis( 'il fuoco sulla domanda si vede', true, str_contains( $foglio, 'focus-visible' ) );

// Chi ha chiesto meno movimento non deve vedere il segno ruotare.
prova_fis( 'chi vuole meno movimento non lo vede girare', true, str_contains( $foglio, 'prefers-reduced-motion' ) );

// ---------------------------------------------------------------------------
echo "\nNell editor le righe restano aperte\n";

/*
 * Una riga chiusa nell'editor e' una riga che non si puo' scrivere, e per
 * aprirla bisognerebbe cliccare su qualcosa che sul sito fa un'altra cosa.
 * Quindi nell'editor di `<details>` non ce n'e' proprio.
 */
prova_fis( 'nell editor non si disegna un details', false, str_contains( $edit_voce, '<details' ) );
prova_fis( 'e il pannello lo dice', true, str_contains( $edit_gruppo, 'every row stays open' ) );

// La domanda si scrive dentro, non in una casella del pannello: e' testo, e
// il testo si scrive dove si vede.
prova_fis( 'la domanda si scrive nel blocco', true, str_contains( $edit_voce, 'RichText' ) );

// ---------------------------------------------------------------------------
echo "\nQuello che arriva dalla pagina si controlla\n";

prova_fis( 'il segno passa da un elenco chiuso', true, str_contains( $render_gruppo, "array( 'piu', 'freccia', 'nessuno' )" ) );
prova_fis( 'la domanda passa da wp_kses', true, str_contains( $render_voce, 'wp_kses(' ) );
prova_fis( 'una riga senza domanda non esce', true, str_contains( $render_voce, 'wp_strip_all_tags( $emme_titolo )' ) );
prova_fis( 'un gruppo senza righe nemmeno', true, str_contains( $render_gruppo, "'' === trim( \$content )" ) );

// ---------------------------------------------------------------------------
echo "\nL apertura si puo ammorbidire\n";

/*
 * Manuel, 12/11/2026: «quando apro un elemento la fisarmonica si apre di
 * colpo ma sarebbe auspicabile poter gestire il tempo di apertura».
 *
 * Un `<details>` di suo si apre di scatto. Da anni l'unico modo di
 * ammorbidirlo era misurare l'altezza con del JavaScript e animarla a mano:
 * adesso il browser espone il contenuto come pseudo-elemento e lo si anima
 * con il CSS, continuando a non avere una riga di JavaScript.
 *
 * Le due dichiarazioni vanno insieme e separate non servono a niente:
 * `::details-content` da' l'elemento da animare, `interpolate-size` permette
 * di arrivare a `auto`, che e' l'unica altezza che sa quanto e' alta la
 * risposta. Misurato in un browser vero il 12/11/2026: con 400 ms l'altezza
 * e' passata da 58 a 146 px in quattro gradini; con zero e' arrivata a 146
 * al primo fotogramma.
 */
/*
 * Si legge il foglio e il render SENZA i commenti: qui sopra, e dentro ai due
 * file, queste stesse parole stanno anche nelle spiegazioni, e una prova che
 * cerca una parola dentro al codice si fa ingannare da un commento che la
 * nomina. E' successo due volte il 12/11/2026, su questo stesso blocco.
 */
$foglio_pulito = senza_commenti( $foglio );
$render_pulito = senza_commenti( $render_gruppo );

prova_fis( 'il contenuto della riga si anima', true, str_contains( $foglio_pulito, '::details-content' ) );
prova_fis( 'e si puo arrivare a un altezza automatica', true, str_contains( $foglio_pulito, 'interpolate-size: allow-keywords' ) );

// `interpolate-size` si eredita: dichiarato sul riquadro vale per le righe e
// non cambia come si anima il resto del sito.
prova_fis( 'dichiarato sul riquadro, non sulla pagina', true, (bool) preg_match( '/\.emme-fis\s*\{[^}]*interpolate-size/s', $foglio_pulito ) );

// Chi ha chiesto meno movimento non deve vedere nemmeno questa.
prova_fis( 'chi vuole meno movimento non la vede', true, (bool) preg_match( '/prefers-reduced-motion.*details-content/s', $foglio_pulito ) );

// Il tempo arriva dal blocco, non e' inchiodato nel foglio di stile.
prova_fis( 'il tempo e una variabile', true, str_contains( $foglio_pulito, 'var(--emme-fis-tempo' ) );
prova_fis( 'il blocco la scrive', true, str_contains( $render_pulito, '--emme-fis-tempo:' ) );
prova_fis( 'e l editor la scrive uguale', true, str_contains( $edit_gruppo, 'stileFisarmonica' ) );

/*
 * I DUE LIMITI DEVONO COMBACIARE.
 *
 * Un valore che l'editor accetta e il sito rifiuta e' un difetto che si vede
 * solo sul sito, cioe' quando non si sta guardando.
 */
$comune_gruppo = senza_commenti( (string) @file_get_contents( $plugin . '/src/blocks/fisarmonica/comune.js' ) );

prova_fis( 'il massimo in JavaScript', true, str_contains( $comune_gruppo, 'TEMPO_MASSIMO = 1000' ) );
prova_fis( 'e lo stesso massimo in PHP', true, str_contains( $render_pulito, 'min( 1000, $emme_tempo )' ) );
prova_fis( 'sotto zero non si va', true, str_contains( $render_pulito, 'max( 0, ' ) );

// ---------------------------------------------------------------------------
echo "\n=======================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
