<?php
/**
 * Le prove del mazzo di carte quattroemme.
 *
 * Nascono il 12/11/2026 con il blocco, e guardano due cose.
 *
 * LA PRIMA E' IL CONTO. Dove finisce ogni carta si calcola due volte: una
 * dal PHP quando scrive la pagina, una dal JavaScript quando l'editor mostra
 * l'anteprima. Se i due conti divergono, l'anteprima mente: si compone una
 * pagina che a video sembra giusta e sul sito le carte stanno altrove.
 *
 * I numeri attesi stanno in `casi-mazzo.json`, e li legge anche
 * `prove-mazzo.mjs`: se una delle due meta' cambia, una delle due prove
 * diventa rossa. Il caso «cerchio-4» e' verificabile a mano - quattro carte
 * a cento pixel, in alto, a destra, in basso, a sinistra - ed e' li' apposta
 * per avere almeno un ancoraggio che non venga dal codice che si sta
 * provando.
 *
 * LA SECONDA E' IL MECCANISMO. Come la fisarmonica e le schede, questo
 * blocco non ha una riga di JavaScript: basta che qualcuno nasconda la
 * casella di spunta con `display: none`, o tolga lo spazio riservato, e il
 * mazzo smette di funzionare senza che nessuna altra prova se ne accorga.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

require_once __DIR__ . '/aiuti.php';
require_once dirname( __DIR__ ) . '/inc/Mazzo.php';

$passate = 0;
$fallite = 0;

/**
 * Confronta quello che esce con quello che ci si aspetta.
 *
 * @param string $nome     Descrizione della prova.
 * @param mixed  $atteso   Valore atteso.
 * @param mixed  $ottenuto Valore ottenuto.
 */
function prova_mazzo( string $nome, mixed $atteso, mixed $ottenuto ): void {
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

echo "\nProve del mazzo di carte quattroemme\n====================================\n";

$plugin = dirname( __DIR__ );
$gruppo = $plugin . '/src/blocks/mazzo';
$carta  = $plugin . '/src/blocks/mazzo-carta';

$render_gruppo = senza_commenti( (string) @file_get_contents( $gruppo . '/render.php' ) );
$render_carta  = senza_commenti( (string) @file_get_contents( $carta . '/render.php' ) );
$edit_gruppo   = senza_commenti( (string) @file_get_contents( $gruppo . '/edit.js' ) );
$foglio        = senza_commenti( (string) @file_get_contents( $gruppo . '/style.scss' ) );
$output        = senza_commenti( (string) @file_get_contents( $plugin . '/inc/Css/Output.php' ) );

// ---------------------------------------------------------------------------
echo "\nDove finisce ogni carta\n";

$casi = json_decode( (string) @file_get_contents( __DIR__ . '/casi-mazzo.json' ), true );

prova_mazzo( 'la tabella dei casi si legge', true, is_array( $casi ) && array() !== $casi );

foreach ( (array) $casi as $nome => $caso ) {
	$posti = \Emme\Mazzo::posti( (int) $caso['quante'], (array) $caso['opzioni'] );

	prova_mazzo( "$nome: le posizioni", $caso['posti'], $posti );
	prova_mazzo( "$nome: l ingombro", $caso['ingombro'], \Emme\Mazzo::ingombro( $posti ) );
	// Il cast a float non e' pignoleria: un 0.0 scritto nel file dei casi
	// torna indietro da json_decode come intero, e `===` li distingue.
	prova_mazzo( "$nome: quanto sporge una carta storta", (float) $caso['storto'], \Emme\Mazzo::quota_storto( $posti ) );
	prova_mazzo( "$nome: le regole", $caso['foglio'], \Emme\Mazzo::foglio( 'ab12', $posti ) );
}

// ---------------------------------------------------------------------------
echo "\nIl conto si puo controllare a mano\n";

/*
 * Quattro carte attorno a una, a cento pixel: devono finire in alto, a
 * destra, in basso e a sinistra, esatte. E' l'unico punto di queste prove in
 * cui il numero atteso non viene dal codice che si sta provando.
 */
$cerchio = \Emme\Mazzo::posti(
	5,
	array(
		'disposizione' => 'cerchio',
		'distanza'     => 100,
		'girate'       => 'dritte',
	)
);

prova_mazzo( 'la carta centrale non si sposta', array( 0, 0 ), array( $cerchio[0]['x'], $cerchio[0]['y'] ) );
prova_mazzo( 'la prima va in alto', array( 0, -100 ), array( $cerchio[1]['x'], $cerchio[1]['y'] ) );
prova_mazzo( 'la seconda a destra', array( 100, 0 ), array( $cerchio[2]['x'], $cerchio[2]['y'] ) );
prova_mazzo( 'la terza in basso', array( 0, 100 ), array( $cerchio[3]['x'], $cerchio[3]['y'] ) );
prova_mazzo( 'la quarta a sinistra', array( -100, 0 ), array( $cerchio[4]['x'], $cerchio[4]['y'] ) );

// Da ferme sporgono dalla parte in cui poi voleranno: e' quello che fa
// leggere il mucchio come un mazzo e non come una pila di fogli.
prova_mazzo( 'da ferma la prima sporge verso l alto', -8, $cerchio[1]['ry'] );
prova_mazzo( 'la carta centrale sta sopra a tutte', 5, $cerchio[0]['z'] );

// ---------------------------------------------------------------------------
echo "\nIl disordine non e a caso\n";

/*
 * «Lanciate su un tavolo» vuol dire ognuna storta per conto suo. Ma una vera
 * estrazione a sorte darebbe carte diverse a ogni ricarica, e diverse fra
 * editor e sito: le carte ballerebbero.
 */
$prima  = \Emme\Mazzo::posti( 6, array( 'disposizione' => 'sparse' ) );
$seconda = \Emme\Mazzo::posti( 6, array( 'disposizione' => 'sparse' ) );

prova_mazzo( 'lo stesso mazzo da sempre le stesse posizioni', $prima, $seconda );
prova_mazzo( 'ma le carte non sono tutte uguali', false, $prima[1]['rot'] === $prima[2]['rot'] && $prima[2]['rot'] === $prima[3]['rot'] );

// Il rimescolamento deve dare lo stesso numero in PHP e in JavaScript: e' il
// motivo per cui e' fatto di interi a 32 bit e non di seni e coseni.
$numeri = array( \Emme\Mazzo::caso( 0, 3 ), \Emme\Mazzo::caso( 7, 13 ), \Emme\Mazzo::caso( 99, 7 ) );

foreach ( $numeri as $i => $numero ) {
	prova_mazzo( "il numero rimescolato $i sta fra zero e uno", true, $numero >= 0.0 && $numero < 1.0 );
}

// ---------------------------------------------------------------------------
echo "\nQuello che arriva dalla pagina si controlla\n";

prova_mazzo( 'la disposizione passa da un elenco chiuso', true, str_contains( $render_gruppo, 'Mazzo::DISPOSIZIONI' ) );
prova_mazzo( 'il verso delle carte pure', true, str_contains( $render_gruppo, 'Mazzo::GIRATE' ) );
prova_mazzo( 'cosa apre il mazzo pure', true, str_contains( $render_gruppo, 'Mazzo::APERTURE' ) );
prova_mazzo( 'la curva del tempo pure', true, str_contains( $render_gruppo, 'Mazzo::CURVE' ) );
prova_mazzo( 'la durata sta dentro ai suoi limiti', true, str_contains( $render_gruppo, 'Mazzo::TEMPO_MASSIMO' ) );
prova_mazzo( 'un mazzo senza carte non esce', true, str_contains( $render_gruppo, "'' === trim( \$content )" ) );

/*
 * La curva finisce dentro a un attributo `style`. Un elenco chiuso e' quello
 * che impedisce che ci finisca qualcos altro.
 */
prova_mazzo( 'la curva ha quattro valori ammessi', 4, count( \Emme\Mazzo::CURVE ) );
prova_mazzo( 'e una curva inventata diventa la prima', \Emme\Mazzo::CURVE[0], \Emme\Mazzo::dentro( 'url(x)', \Emme\Mazzo::CURVE ) );

// ---------------------------------------------------------------------------
echo "\nLe carte si contano, e si contano i blocchi\n";

/*
 * Le posizioni si danno con `:nth-child()`, cioe' contando i riquadri. Due
 * conseguenze, e tutte e due vanno controllate.
 */
prova_mazzo( 'il gruppo conta i blocchi figli', true, str_contains( $render_gruppo, "parsed_block['innerBlocks']" ) );
prova_mazzo( 'una carta vuota scrive lo stesso il suo riquadro', false, str_contains( $render_carta, "=== trim( \$content )" ) );
prova_mazzo( 'le regole finiscono nel foglio di stile', true, str_contains( $render_gruppo, 'Output::add_rules' ) );
prova_mazzo( 'e Output le sa ricevere', true, str_contains( $output, 'public static function add_rules' ) );
prova_mazzo( 'e le stampa', true, str_contains( $output, 'implode( \'\', self::$regole )' ) );

// ---------------------------------------------------------------------------
echo "\nAprire e chiudere sono due lavori diversi\n";

/*
 * Manuel, 12/11/2026: «il mazzo di carte non si richiude cliccando fuori,
 * ma sempre occorre ricliccare sulla carta e poi cliccare fuori per farlo
 * chiudere».
 *
 * E' la SECONDA volta nella stessa giornata, con la stessa frase: la prima
 * era il riquadro di aiuto dell'ispettore. Ad aprire basta il browser; a
 * chiudere dove uno se lo aspetta non arriva mai niente gratis.
 */
$script = senza_commenti( (string) @file_get_contents( $plugin . '/shared/mazzo.js' ) );

prova_mazzo( 'lo script di chiusura c e', true, '' !== $script );
prova_mazzo( 'un clic da un altra parte chiude', true, str_contains( $script, "addEventListener( 'click'" ) );
prova_mazzo( 'il tasto di uscita chiude', true, str_contains( $script, "'Escape' !== evento.key" ) );
prova_mazzo( 'e il mouse che se ne va chiude, dove e il mouse che apre', true, str_contains( $script, "'mouseleave'" ) );

/*
 * Si ascolta la RISALITA del clic, non la discesa: la discesa arriva prima
 * che il browser abbia cambiato la casella, e si chiuderebbe il mazzo nello
 * stesso gesto che lo apre.
 */
prova_mazzo( 'si ascolta il clic, non la sua discesa', false, str_contains( $script, 'mousedown' ) );
prova_mazzo( 'e nemmeno il tocco che scende', false, str_contains( $script, 'touchstart' ) );

// Il mazzo che contiene quello che si e' cliccato si risparmia: se no,
// cliccare la carta centrale lo aprirebbe e lo chiuderebbe insieme.
prova_mazzo( 'cliccando dentro al mazzo non si chiude', true, str_contains( $script, 'risparmia.contains' ) );

// Dopo il tasto di uscita il fuoco torna sulla casella: se restasse dentro
// a una carta tornata sotto al mucchio, il mazzo si riaprirebbe da solo,
// perche' il fuoco dentro al mazzo lo tiene aperto.
prova_mazzo( 'dopo l uscita il fuoco torna sulla casella', true, str_contains( $script, '.focus()' ) );

// Lo script si carica SOLO dove c'e' un mazzo.
prova_mazzo( 'il mazzo accende il suo script', true, str_contains( $render_gruppo, 'Output::use_mazzo' ) );
prova_mazzo( 'e Output lo sa accendere', true, str_contains( $output, 'public static function use_mazzo' ) );
prova_mazzo( 'una volta sola', true, str_contains( $output, 'if ( self::$mazzi )' ) );

// ---------------------------------------------------------------------------
echo "\nIl meccanismo, che non ha JavaScript\n";

/*
 * Lo script CHIUDE, non apre: se non arriva, il mazzo si apre e si chiude
 * lo stesso ricliccando la carta centrale. Per questo il render non deve
 * scrivere niente che dipenda da lui.
 */
prova_mazzo( 'il mazzo non carica script a mano', false, str_contains( $render_gruppo, 'wp_enqueue_script' ) );
prova_mazzo( 'e in pagina non si scrive nessun marcatore per lo script', false, str_contains( $render_gruppo, 'data-emme-mazzo' ) );

/*
 * La casella di spunta si nasconde senza spegnerla: `display: none` e
 * `visibility: hidden` la toglierebbero dal giro del tabulatore, e con lei
 * il tasto spazio e il fuoco.
 */
prova_mazzo( 'la casella si ritaglia, non si spegne', true, (bool) preg_match( '/\.emme-mazzo__scelta\s*\{[^}]*clip-path:\s*inset\(50%\)/s', $foglio ) );
prova_mazzo( 'e non con display none', false, (bool) preg_match( '/\.emme-mazzo__scelta\s*\{[^}]*display:\s*none/s', $foglio ) );
prova_mazzo( 'e nemmeno con visibility hidden', false, (bool) preg_match( '/\.emme-mazzo__scelta\s*\{[^}]*visibility:\s*hidden/s', $foglio ) );

// L'etichetta e la casella si tengono per mano con `for`: e' quello che fa
// aprire il mazzo al clic, e lo fa il browser.
prova_mazzo( 'l etichetta e legata alla casella', true, str_contains( $render_gruppo, 'for="%2$s"' ) );
prova_mazzo( 'e la casella ha un nome per chi non vede', true, str_contains( $render_gruppo, 'Spread the cards' ) );

/*
 * Il clic si legge con il combinatore dei fratelli, non con `:has()`: la
 * casella sta PRIMA del mucchio, quindi la tilde basta, e funziona anche
 * dove `:has()` non c'e'.
 */
prova_mazzo( 'il clic si legge con il combinatore dei fratelli', true, str_contains( $foglio, '.emme-mazzo__scelta:checked ~ .emme-mazzo__carte' ) );
prova_mazzo( 'e non serve :has()', false, str_contains( $foglio, ':has(' ) );

/*
 * Il fuoco apre il mazzo, ma solo il fuoco di chi gira la pagina con il
 * tabulatore.
 *
 * `:focus-within` sul tavolo - la cosa ovvia da scrivere - era sbagliato:
 * cliccando la carta centrale il browser mette il fuoco sulla casella, che
 * sta dentro al tavolo, e il mazzo restava aperto anche dopo che la casella
 * era stata spenta e il mouse portato via. Misurato in Chrome il
 * 12/11/2026, correggendo il difetto che Manuel aveva segnalato.
 */
prova_mazzo( 'il fuoco del tabulatore apre il mazzo', true, str_contains( $foglio, '.emme-mazzo__scelta:focus-visible ~ .emme-mazzo__carte .emme-mazzo__carta' ) );
prova_mazzo( 'e anche il fuoco dentro a una carta', true, str_contains( $foglio, '.emme-mazzo__carte:focus-within .emme-mazzo__carta' ) );
prova_mazzo( 'ma non il fuoco lasciato li da un clic', false, str_contains( $foglio, '.emme-mazzo__tavolo:focus-within' ) );
prova_mazzo( 'e il fuoco si vede', true, str_contains( $foglio, ':focus-visible' ) );

// ---------------------------------------------------------------------------
echo "\nLo spazio si riserva anche da chiuso\n";

/*
 * Se lo spazio comparisse al momento dell'apertura, aprendo il mazzo tutta
 * la pagina sotto farebbe un salto.
 */
prova_mazzo(
	'il posto e il margine delle carte, non il bordo del tavolo',
	true,
	(bool) preg_match( '/\.emme-mazzo__carta,\s*\.emme-mazzo__maniglia\s*\{.*?margin:\s*\n?\s*calc\(var\(--emme-mazzo-sopra/s', $foglio )
);
prova_mazzo( 'e il posto lo calcola il PHP', true, str_contains( $render_gruppo, '--emme-mazzo-sopra:%dpx' ) );

/*
 * I quattro numeri dicono quanto viaggia il CENTRO di una carta, e una carta
 * e' larga. Messi come bordo interno del tavolo, le carte sporgevano di
 * mezza carta per lato e coprivano quello che stava sopra e sotto al blocco:
 * misurato in Chrome il 12/11/2026. Messi come margine delle carte, la cella
 * della griglia diventa grande quanto serve e il conto torna da solo.
 */
prova_mazzo( 'il tavolo non tiene nessuno spazio', false, (bool) preg_match( '/\.emme-mazzo__tavolo\s*\{[^}]*padding:/s', $foglio ) );

// L'etichetta porta lo stesso margine: se no, aperta, starebbe davanti alle
// altre carte e non si potrebbero piu' cliccare.
prova_mazzo( 'e l etichetta porta lo stesso margine', true, str_contains( $foglio, '.emme-mazzo__carta,' ) );

// I quattro lati sono separati: il ventaglio si apre solo verso l alto, e
// riservargli sotto lo stesso spazio lascerebbe un buco nella pagina.
$ventaglio = \Emme\Mazzo::ingombro(
	\Emme\Mazzo::posti( 5, array( 'disposizione' => 'ventaglio', 'distanza' => 200 ) )
);

prova_mazzo( 'il ventaglio non riserva niente sotto', 0, $ventaglio['sotto'] );
prova_mazzo( 'ma riserva sopra', true, $ventaglio['sopra'] > 150 );

/*
 * E poi c'e' la carta storta, che sporge dal suo stesso riquadro: girata di
 * dodici gradi, una carta larga 240 pixel diventa alta 25 pixel di piu'.
 * Misurato in Chrome il 12/11/2026, e si vedeva: gli angoli delle carte
 * finivano sopra al titolo sotto al blocco.
 */
prova_mazzo( 'il foglio aggiunge quello che sporge da una carta storta', true, str_contains( $foglio, '--emme-mazzo-orlo' ) );
prova_mazzo( 'e il seno lo calcola il PHP, non il CSS', false, str_contains( $foglio, 'sin(' ) );
prova_mazzo( 'il numero arriva in pagina', true, str_contains( $render_gruppo, '--emme-mazzo-storto:%s' ) );
prova_mazzo( 'dritte: niente da aggiungere', 0.0, \Emme\Mazzo::quota_storto( \Emme\Mazzo::posti( 4, array( 'girate' => 'dritte' ) ) ) );

// ---------------------------------------------------------------------------
echo "\nChi ha chiesto meno movimento vede tutto\n";

/*
 * Meno movimento vuol dire niente movimento, non meno contenuto: un mazzo
 * chiuso e immobile sarebbe una carta sola, e il contenuto delle altre non
 * si vedrebbe mai.
 */
prova_mazzo(
	'con meno movimento le carte sono gia aperte',
	true,
	(bool) preg_match( '/prefers-reduced-motion: reduce.*?--emme-mazzo-x.*?transition:\s*none/s', $foglio )
);

// ---------------------------------------------------------------------------
echo "\nNell editor le carte stanno a vista\n";

prova_mazzo( 'l editor le mostra gia aperte', true, str_contains( $edit_gruppo, 'emme-mazzo--aperto' ) );

/*
 * Manuel, 12/11/2026: «come faccio a modificare il titolo di una card?».
 * Le carte si sovrappongono e il titolo sta in cima, cioe' proprio nella
 * striscia che finisce sotto a un'altra carta: cliccare li' selezionava la
 * carta davanti. Nell'editor quello che si vede si deve poter prendere.
 */
$editor_scss = senza_commenti( (string) @file_get_contents( $gruppo . '/editor.scss' ) );

prova_mazzo( 'la carta sotto il puntatore viene davanti', true, str_contains( $editor_scss, '.emme-mazzo__carta:hover' ) );
prova_mazzo( 'e quella che si scrive si raddrizza', true, str_contains( $editor_scss, '.emme-mazzo__carta:focus-within' ) );

/*
 * Raddrizzarsi vuol dire togliere la rotazione, NON tornare al centro: una
 * carta che si sposta mentre la si scrive fa perdere di vista dov'era.
 */
prova_mazzo(
	'raddrizzarsi non vuol dire spostarsi',
	true,
	(bool) preg_match( '/\.emme-mazzo__carta:focus-within\s*\{[^}]*translate\(var\(--emme-mazzo-x/s', $editor_scss )
);
prova_mazzo(
	'e la rotazione sparisce',
	false,
	(bool) preg_match( '/\.emme-mazzo__carta:focus-within\s*\{[^}]*rotate\(/s', $editor_scss )
);

// Si usa il fuoco e non la classe «selezionato» dell'editor, che e' roba
// interna di WordPress e puo' cambiare sotto i piedi.
prova_mazzo( 'si usa il fuoco, non le classi interne di WordPress', false, str_contains( $editor_scss, 'is-selected' ) );

// E il pannello lo dice, se no resta una cosa che si scopre per caso.
prova_mazzo( 'e il pannello spiega come si scrive su una carta', true, str_contains( $edit_gruppo, 'straightens up while you write' ) );

/*
 * «Mettile in fila mentre le scrivo».
 *
 * Manuel, 12/11/2026: «la scritta "Cos'e' questa carta" non si modifica».
 * Montato l'editor vero di WordPress su un banco: il titolo **si scrive**.
 * Ma con le carte piene - titolo su due righe, paragrafo, fotografia - le
 * carte diventano alte, si sovrappongono per davvero, e prendere il pezzo
 * giusto diventa una questione di mira.
 */
prova_mazzo( 'c e il comando per metterle in fila', true, str_contains( $edit_gruppo, 'emme-mazzo--in-fila' ) );
prova_mazzo( 'e in fila le carte non si trasformano piu', true, (bool) preg_match( '/\.emme-mazzo--in-fila\s*\{.*?transform:\s*none/s', $editor_scss ) );
prova_mazzo( 'ne si sovrappongono', true, (bool) preg_match( '/\.emme-mazzo--in-fila\s*\{.*?flex-direction:\s*column/s', $editor_scss ) );

/*
 * E' stato dell'interfaccia, non del blocco: non si salva nella pagina.
 * Come lo schermo selezionato nei pannelli. Se diventasse un attributo,
 * una preferenza di chi scrive finirebbe nel contenuto del sito.
 */
prova_mazzo( 'non si salva nel blocco', false, str_contains( $edit_gruppo, 'setAttributes( { inFila' ) );
prova_mazzo( 'e sta in uno stato dell interfaccia', true, str_contains( $edit_gruppo, 'useState( false )' ) );

$blocco_json = (string) @file_get_contents( $gruppo . '/block.json' );

prova_mazzo( 'e non e fra gli attributi', false, str_contains( $blocco_json, 'inFila' ) );
prova_mazzo( 'e usa lo stesso conto del sito', true, str_contains( $edit_gruppo, 'foglioMazzo' ) );
prova_mazzo( 'contando i blocchi figli', true, str_contains( $edit_gruppo, 'getBlockCount' ) );
prova_mazzo( 'e il pannello dice cosa cambia sul sito', true, str_contains( $edit_gruppo, 'cannot be clicked' ) );

// ---------------------------------------------------------------------------
echo "\n====================================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
