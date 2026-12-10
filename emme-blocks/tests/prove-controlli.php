<?php
/**
 * Le regole dei comandi dell'editor, controllate sul sorgente.
 *
 * Nasce l'11/11/2026 da un difetto che Manuel ha segnalato due volte prima
 * che lo capissi. Diceva: «se clicco "pick from a list" non vedo cambiare
 * nulla, sembra sempre un campo testo». Aveva ragione, e la causa non era nel
 * campo: era nel menu.
 *
 * **Il SelectControl di WordPress non sa fare i gruppi.** Quello che fa con
 * la proprieta' `options` e' questo, e basta
 * (wp-includes/js/dist/components.js, SelectOptions):
 *
 *     options.map( ( { id, label, value, ...resto } ) =>
 *         <option value={ value } { ...resto }>{ label }</option> )
 *
 * Nessun `optgroup`, da nessuna parte. Dandogli una voce fatta come
 * `{ label: 'Scelte', options: [ ... ] }` non esce un gruppo: esce **una riga
 * sola** scritta «Scelte» e **senza valore** - e una `<option>` senza valore,
 * quando la si sceglie, restituisce il proprio testo. Cosi' il menu dei tipi
 * di campo aveva tre righe sole, e sceglierne una scriveva nel blocco un tipo
 * inesistente che il sito trattava come testo semplice.
 *
 * Lo stesso difetto era nei menu delle animazioni e degli sfondi animati, con
 * lo stesso effetto: si poteva scegliere solo «nessuna».
 *
 * Nessuna prova poteva vederlo: le prove PHP guardano quello che il sito
 * disegna, il controllo dei difetti del JavaScript guarda la sintassi, e di
 * sintassi sbagliata non ce n'era. La regola di qui guarda invece **come i
 * comandi vengono messi insieme**, che e' il posto dove il difetto stava.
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
function prova_controllo( string $nome, mixed $atteso, mixed $ottenuto ): void {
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
 * Tutti i file JavaScript del sorgente.
 *
 * @param string $cartella Da dove partire.
 * @return array<string, string> Percorso corto => contenuto.
 */
function sorgenti_js( string $cartella ): array {
	$fuori = array();

	$giro = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $cartella, FilesystemIterator::SKIP_DOTS ) );

	foreach ( $giro as $file ) {
		if ( ! $file->isFile() || 'js' !== $file->getExtension() ) {
			continue;
		}

		$percorso = str_replace( '\\', '/', (string) $file->getPathname() );
		$corto    = substr( $percorso, strpos( $percorso, '/src/' ) + 1 );

		$fuori[ $corto ] = (string) file_get_contents( $percorso );
	}

	ksort( $fuori );

	return $fuori;
}

echo "\nProve dei comandi dell editor\n=============================\n";

$plugin = dirname( __DIR__ );
$js     = sorgenti_js( $plugin . '/src' );

prova_controllo( 'il sorgente si legge', true, count( $js ) > 20 );

// Le funzioni che decidono cosa si salva stanno qui, fuori dai componenti,
// perche' una decisione dentro a React non si prova senza montarlo.
$preset = senza_commenti( (string) @file_get_contents( $plugin . '/src/lib/preset.js' ) );

// ---------------------------------------------------------------------------
// 1. Chi costruisce un elenco A GRUPPI.
//
// Non si scrivono a mano i nomi delle tre funzioni di oggi: si cercano. Una
// libreria nuova che raggruppi le sue voci entra nella prova da sola, senza
// che nessuno si ricordi di aggiungerla.
// ---------------------------------------------------------------------------
$raggruppanti = array();

foreach ( $js as $nome => $sorgente ) {
	if ( ! str_starts_with( $nome, 'src/lib/' ) ) {
		continue;
	}

	if ( ! preg_match_all( '/export function (\w+)\(\s*\)\s*\{(.*?)\n\}/s', $sorgente, $trovate, PREG_SET_ORDER ) ) {
		continue;
	}

	foreach ( $trovate as $funzione ) {
		if ( str_contains( $funzione[2], 'options:' ) ) {
			$raggruppanti[] = $funzione[1];
		}
	}
}

sort( $raggruppanti );

prova_controllo(
	'le funzioni che raggruppano si riconoscono',
	array( 'opzioniAnimazione', 'opzioniSfondo', 'opzioniTipo' ),
	$raggruppanti
);

// ---------------------------------------------------------------------------
// 2. Un elenco a gruppi non arriva mai a un SelectControl.
//
// Per ogni `options={ qualcosa() }` si guarda il tag che lo contiene: e' il
// tag aperto piu' vicino prima della proprieta'. Vale finche' nessuno scrive
// un altro elemento dentro a una proprieta' della stessa riga, cosa che qui
// non succede e che, se succedesse, farebbe fallire la prova invece che
// passarla per sbaglio.
// ---------------------------------------------------------------------------
$sbagliati = array();
$giusti    = array();

foreach ( $js as $nome => $sorgente ) {
	foreach ( $raggruppanti as $funzione ) {
		$cercato = 'options={ ' . $funzione . '() }';
		$da      = 0;

		while ( false !== ( $dove = strpos( $sorgente, $cercato, $da ) ) ) {
			$da = $dove + 1;

			$prima = substr( $sorgente, 0, $dove );

			if ( ! preg_match_all( '/<([A-Z]\w*)/', $prima, $tag ) ) {
				$sbagliati[] = $nome . ': ' . $funzione . ' fuori da un comando';
				continue;
			}

			$contenitore = (string) end( $tag[1] );

			if ( 'SelettoreRaggruppato' === $contenitore ) {
				$giusti[] = $nome . ': ' . $funzione;
				continue;
			}

			$sbagliati[] = $nome . ': ' . $funzione . ' dentro <' . $contenitore . '>';
		}
	}
}

prova_controllo( 'nessun elenco a gruppi finisce in un SelectControl', array(), $sbagliati );
prova_controllo( 'e ogni funzione che raggruppa e usata', count( $raggruppanti ), count( $giusti ) );

// ---------------------------------------------------------------------------
// 3. Il comando che fa i gruppi li fa davvero.
// ---------------------------------------------------------------------------
$comando = $js['src/controls/SelettoreRaggruppato.js'] ?? '';

prova_controllo( 'il comando a gruppi esiste', true, '' !== $comando );
prova_controllo( 'disegna un optgroup vero', true, str_contains( $comando, '<optgroup' ) );
prova_controllo( 'e passa i gruppi come figli, non come options', false, str_contains( $comando, 'options={' ) );

// ---------------------------------------------------------------------------
// 4. I gruppi dichiarati nelle librerie hanno tutti un nome.
//
// Un gruppo senza nome diventa un `optgroup` con l'etichetta vuota: una riga
// grigia muta in mezzo al menu.
// ---------------------------------------------------------------------------
$senza_nome = array();

foreach ( array( 'campi', 'animazioni', 'sfondi' ) as $libreria ) {
	$dati = json_decode( (string) file_get_contents( $plugin . '/shared/' . $libreria . '.json' ), true );
	$lib  = $js[ 'src/lib/' . $libreria . '.js' ] ?? '';

	$gruppi = $dati['gruppi'] ?? array();
	$gruppi = array_is_list( $gruppi ) ? $gruppi : array_keys( $gruppi );

	foreach ( $gruppi as $chiave ) {
		if ( ! preg_match( '/^\t\t\'?' . preg_quote( (string) $chiave, '/' ) . '\'?:\s*__\(/m', $lib ) ) {
			$senza_nome[] = $libreria . '/' . $chiave;
		}
	}
}

prova_controllo( 'ogni gruppo ha il suo nome tradotto', array(), $senza_nome );

// ---------------------------------------------------------------------------
// 5. Chi OFFRE lo sfondo animato lo sa anche DISEGNARE.
//
// Nasce dalla sera dell'11/11/2026, da Manuel: «ho provato a impostare uno
// sfondo animato in un campo, ma non funziona». Il pannello lo offriva su
// **sette** blocchi e uno solo metteva in pagina la tela: sugli altri sei
// l'impostazione si salvava e non succedeva niente. E' lo stesso difetto del
// menu a gruppi, in un altro posto: un comando che dice di poter fare una
// cosa che nessuno fa.
//
// La prova lega le due meta': se un blocco non esclude «sfondo-animato» dalle
// sue esclusioni, il suo render.php deve leggere `background.animato` e il suo
// foglio deve portarsi dietro le regole della tela.
// ---------------------------------------------------------------------------
$offrono  = array();
$senza    = array();
$sfogli   = array();
$cartelle = (array) glob( $plugin . '/src/blocks/*', GLOB_ONLYDIR );

foreach ( $cartelle as $cartella ) {
	$nome = basename( (string) $cartella );
	$edit = $js[ 'src/blocks/' . $nome . '/edit.js' ] ?? '';

	if ( ! str_contains( $edit, 'ControlliEmmeStyle' ) ) {
		continue;
	}

	// Chi esclude il pannello intero, o la sola parte animata, non lo offre.
	if ( preg_match( "/escludi=\{ \[([^\]]*)\]/", $edit, $tolti ) ) {
		$elenco = $tolti[1];

		if ( str_contains( $elenco, "'sfondo'" ) || str_contains( $elenco, "'sfondo-animato'" ) ) {
			continue;
		}
	}

	$offrono[] = $nome;

	$render = (string) @file_get_contents( $cartella . '/render.php' );
	$foglio = (string) @file_get_contents( $cartella . '/style.scss' );

	if ( ! str_contains( $render, "['background']['animato']" ) ) {
		$senza[] = $nome;
	}

	if ( ! str_contains( $foglio, 'styles/sfondo-animato' ) ) {
		$sfogli[] = $nome;
	}
}

sort( $offrono );

/*
 * QUATTRO BLOCCHI, e l'elenco e' scritto a mano apposta.
 *
 * Dare la tela a un blocco e' una decisione di prodotto, non una conseguenza
 * del codice: questa prova diventa rossa ogni volta che l'elenco cambia, e
 * chi la aggiorna lo fa guardando se quella scelta ha senso. Il 12/11/2026
 * Manuel ha chiesto di darla anche al titolo e alla fisarmonica, che erano
 * rimasti fuori per una decisione presa da me senza chiedergliela.
 *
 * La RIGA della fisarmonica resta fuori di proposito: uno sfondo che si muove
 * dietro a ogni riga sarebbero cinque tele che girano insieme su cinque
 * domande. Dietro al gruppo invece e' una sola.
 */
prova_controllo( 'i blocchi che offrono lo sfondo animato', array( 'container', 'fisarmonica', 'heading', 'modulo', 'schede' ), $offrono );
prova_controllo( 'e ognuno mette in pagina la tela', array(), $senza );
prova_controllo( 'e ognuno porta le regole della tela', array(), $sfogli );

// ---------------------------------------------------------------------------
// 6. Lo stesso per il VELO colorato.
//
// Trovato il 12/11/2026 guardando il velo dopo lo sfondo animato: aveva lo
// stesso difetto, e per giunta il giorno prima l'avevo allargato io, dando al
// modulo uno sfondo animato senza dargli il velo che ci va sopra.
//
// Il velo e' un rettangolo di colore fra lo sfondo e il contenuto. Colore e
// trasparenza li scrive il generatore sullo `::before` di qualunque blocco,
// ma senza l'impalcatura - `content`, `position`, `inset` - quel `::before`
// non si vede: e l'impalcatura ce l'aveva solo il contenitore.
// ---------------------------------------------------------------------------
$offrono_velo = array();
$senza_classe = array();
$senza_regole = array();

foreach ( $cartelle as $cartella ) {
	$nome = basename( (string) $cartella );
	$edit = $js[ 'src/blocks/' . $nome . '/edit.js' ] ?? '';

	if ( ! str_contains( $edit, 'ControlliEmmeStyle' ) ) {
		continue;
	}

	if ( preg_match( "/escludi=\{ \[([^\]]*)\]/", $edit, $tolti ) ) {
		$elenco = $tolti[1];

		if ( str_contains( $elenco, "'sfondo'" ) || str_contains( $elenco, "'velo'" ) ) {
			continue;
		}
	}

	$offrono_velo[] = $nome;

	$render = (string) @file_get_contents( $cartella . '/render.php' );
	$foglio = (string) @file_get_contents( $cartella . '/style.scss' );

	if ( ! str_contains( $render, 'emme-has-overlay' ) ) {
		$senza_classe[] = $nome;
	}

	if ( ! str_contains( $edit, 'emme-has-overlay' ) ) {
		$senza_classe[] = $nome . ' (editor)';
	}

	if ( ! str_contains( $foglio, 'styles/velo' ) ) {
		$senza_regole[] = $nome;
	}
}

sort( $offrono_velo );

prova_controllo( 'i blocchi che offrono il velo', array( 'container', 'fisarmonica', 'heading', 'modulo', 'schede' ), $offrono_velo );
prova_controllo( 'e ognuno dichiara di averlo, in pagina e nell editor', array(), $senza_classe );
prova_controllo( 'e ognuno porta le regole del velo', array(), $senza_regole );

// ---------------------------------------------------------------------------
// 7. La «i» che apre la spiegazione.
//
// Due proprieta' che sembrano dettagli e non lo sono: Manuel le ha trovate
// tutte e due al primo uso, il 12/11/2026.
//
// `resize` di sua natura e' acceso, e fa stringere il riquadro fino a entrare
// nello spazio disponibile: dentro all'ispettore, che e' una colonna da 280
// px, usciva largo un centinaio di pixel con una parola per riga.
//
// `focusOnMount` di sua natura mette a fuoco il primo elemento che si puo'
// mettere a fuoco DENTRO al riquadro - e dentro c'e' solo un paragrafo,
// quindi nessuno. Il fuoco restava sul pulsante «i», che sta dentro al
// contenitore del menu a tendina, e `closeIfFocusOutside` non scattava mai:
// bisognava cliccare prima dentro al riquadro e poi fuori.
//
// Si controllano qui perche' sono invisibili: il riquadro si apre lo stesso,
// e chi legge il codice non ha modo di sapere che senza quelle due righe si
// comporta male.
// ---------------------------------------------------------------------------
echo "\nLa «i» che apre la spiegazione\n";

$segno = $js['src/controls/AiutoInfo.js'] ?? '';

prova_controllo( 'il comando esiste', true, '' !== $segno );
prova_controllo( 'non si fa stringere dallo spazio', true, str_contains( $segno, 'resize: false' ) );
prova_controllo( 'e si sposta invece di schiacciarsi', true, str_contains( $segno, 'shift: true' ) );
prova_controllo( 'il fuoco entra, se no non si chiude piu', true, str_contains( $segno, 'focusOnMount: true' ) );
prova_controllo( 'si apre al clic, non al passaggio del mouse', true, str_contains( $segno, 'onClick: onToggle' ) || str_contains( $segno, 'onClick={ onToggle }' ) );

// La larghezza si dichiara sul riquadro, non sul paragrafo: a stringere era
// il riquadro, e un massimo scritto sul testo non lo ferma.
$foglio_segno = (string) @file_get_contents( $plugin . '/src/controls/aiuto-info.scss' );

prova_controllo( 'la larghezza e dichiarata sul riquadro', true, str_contains( $foglio_segno, '.emme-aiuto__tip .components-popover__content' ) );
prova_controllo( 'con un minimo, non solo un massimo', true, str_contains( $foglio_segno, 'min-width' ) );

/*
 * LA RIGA DI UNA MISURA: numero e unita' sulla STESSA riga.
 *
 * Manuel, 12/11/2026: «devi mettere la casella che accoglierà il numero e la
 * select tutto nella stessa riga, quindi la select per l'unità di misura
 * sarà stretta, non occorre quella cosa gigante che hai fatto». Misurato sul
 * banco con i componenti veri, in una colonna da 280 px: numero 167 px,
 * unita' 72 px, stessa riga, otto pixel di distanza.
 */
prova_controllo( 'numero e unita stanno su una riga', true, str_contains( $foglio_segno, '.emme-misura__riga' ) && str_contains( $foglio_segno, 'display: flex' ) );
prova_controllo( 'e la tendina dell unita sta stretta', true, (bool) preg_match( '/\.emme-misura__unita\s*\{[^}]*width:\s*7\dpx/s', $foglio_segno ) );

// ---------------------------------------------------------------------------
// 8. Un'ombra non si scrive a mano.
//
// Manuel, 12/11/2026, davanti al campo «Alone dietro al testo»: «non ha una
// dimensione, un colore, cosa devo impostare qui?». Era una casella libera, e
// per riempirla bisognava sapere a memoria la sintassi del CSS: quattro cose
// diverse attaccate su una riga sola.
//
// E' la stessa famiglia del numero senza unita' di misura: il campo sa cosa
// gli serve e non lo dice. Da qui in avanti un'ombra si offre a pezzi, e
// questa regola diventa rossa se qualcuno rimette una casella libera.
// ---------------------------------------------------------------------------
echo "\nUn ombra si offre a pezzi\n";

$ombra = senza_commenti( $js['src/controls/ControlloOmbra.js'] ?? '' );

prova_controllo( 'il comando esiste', true, '' !== $ombra );
prova_controllo( 'spezza con la funzione che si puo provare', true, str_contains( $ombra, 'spezzaOmbra' ) );
prova_controllo( 'e rimette insieme con la sua gemella', true, str_contains( $ombra, 'unisciOmbra' ) );

// Le due parole di Manuel: una dimensione e un colore.
prova_controllo( 'offre un colore', true, str_contains( $ombra, '<ControlloColore' ) );
prova_controllo( 'offre delle dimensioni con l unita accanto', true, str_contains( $ombra, '<ControlloDimensione' ) );

/*
 * LA TRAPPOLA INVISIBILE: il colore del tema dentro a un valore composto.
 *
 * Un colore della tavolozza si salva come `var:preset|color|primary`, che e'
 * una scorciatoia di WordPress. Il nostro generatore la traduce, ma **solo
 * quando e' tutto il valore**: dentro a un'ombra - `0 0 12px var:preset|...`
 * - non la tocca nessuno, arriverebbe al browser cosi' com'e', e il browser
 * butterebbe via la dichiarazione senza dirlo a nessuno.
 *
 * Non si vede leggendo il codice e non si vede guardando l'editor: si vede
 * solo sul sito, e solo se si sceglie un colore del tema invece di uno
 * scritto a mano. Per questo la regola sta qui.
 */
prova_controllo( 'il colore del tema entra come variabile CSS vera', true, str_contains( $ombra, 'coloreInCss' ) );
prova_controllo( 'e si rilegge per riaccendere la tavolozza', true, str_contains( $ombra, 'coloreDaCss' ) );

// Quello che c'era scritto a mano prima non si butta via.
prova_controllo( 'un ombra scritta a mano resta modificabile', true, str_contains( $ombra, 'pezzi.libero' ) );

/*
 * «UN'OMBRA SOLO PER QUESTO BLOCCO» DEVE RESTARE SCELTA.
 *
 * Manuel, 12/11/2026: «se scelgo un'ombra solo per questo blocco non
 * funziona, se lo scelgo ritorna a nessuna».
 *
 * La causa stava in una riga: la voce scelta si ricavava **dal valore
 * salvato**. Ma un'ombra dedicata appena scelta non ha ancora nessun
 * valore - i suoi pezzi si compongono dopo - quindi il menu tornava a
 * «nessuna» da solo, e ai pezzi non ci si arrivava mai.
 *
 * E' la stessa famiglia del comando che si mostra e non fa niente: qui il
 * comando c'era, si poteva scegliere, e si disfaceva da solo.
 */
$scelta_ombra = senza_commenti( $js['src/controls/ControlloOmbraScelta.js'] ?? '' );

prova_controllo( 'la voce dedicata si ricorda, non si deduce dal valore', true, str_contains( $scelta_ombra, 'useState( false )' ) );
prova_controllo( 'scegliendola si apre anche da vuoto', true, str_contains( $preset, "aperta ? OMBRA_DEDICATA : ''" ) );
prova_controllo( 'e scegliendo altro si richiude', true, str_contains( $scelta_ombra, 'setAperta( false )' ) );

/*
 * E non si salva nel blocco: una volta che l'ombra ha i suoi pezzi, il
 * valore da solo basta a riconoscerla. Uno stato dell'interfaccia dentro al
 * contenuto della pagina e' contenuto che non vuol dire niente.
 */
prova_controllo( 'ma non finisce fra gli attributi', false, str_contains( $scelta_ombra, 'setAttributes' ) );

// ---------------------------------------------------------------------------
echo "\nIl colore di un icona si puo scegliere\n";

/*
 * Manuel, 12/11/2026: «non si sceglie il colore?».
 *
 * Si sceglieva - l'icona e' disegnata con il tratto a `currentColor`, quindi
 * prende il colore del testo - ma non c'era modo di farlo: il colore del
 * testo sta nel pannello Tipografia, e il blocco icona lo esclude, perche'
 * un'icona non ha ne' corpo ne' interlinea ne' maiuscoletto.
 *
 * E' il rovescio del difetto che si ripete: non un comando offerto e non
 * onorato, ma una cosa **onorata e non offerta**.
 */
$icona_edit = senza_commenti( $js['src/blocks/icon/edit.js'] ?? '' );
$icone_php  = senza_commenti( (string) @file_get_contents( $plugin . '/inc/Icons.php' ) );

prova_controllo( 'l icona prende il colore del testo', true, str_contains( $icone_php, "'currentColor'" ) );
prova_controllo( 'e il blocco offre un comando per sceglierlo', true, str_contains( $icona_edit, '<ControlloColore' ) );
prova_controllo( 'che scrive dove il disegno lo legge', true, str_contains( $icona_edit, "'typography.color'" ) );

// Il pannello Tipografia resta escluso: il resto di quel pannello su
// un'icona sarebbero comandi che non fanno niente.
prova_controllo( 'il pannello tipografia resta fuori', true, (bool) preg_match( "~escludi=\{\s*\[[^\]]*'tipografia'~s", $icona_edit ) );

/*
 * E nessun pannello offre piu' un'ombra come casella di testo.
 *
 * Si guarda ogni elemento `<TextControl`, nel sorgente senza commenti: se fra
 * le sue proprieta' compare un'ombra, la casella libera e' tornata.
 */
$a_mano = array();

foreach ( $js as $nome_file => $sorgente_file ) {
	if ( ! str_starts_with( $nome_file, 'src/controls/' ) ) {
		continue;
	}

	foreach ( preg_split( '/<(?=[A-Z])/', senza_commenti( $sorgente_file ) ) as $pezzo ) {
		if ( ! str_starts_with( (string) $pezzo, 'TextControl' ) ) {
			continue;
		}

		if ( str_contains( (string) $pezzo, 'textShadow' ) || str_contains( (string) $pezzo, '.shadow' ) ) {
			$a_mano[] = $nome_file;
		}
	}
}

prova_controllo( 'nessun pannello offre un ombra come casella libera', array(), $a_mano );

// ---------------------------------------------------------------------------
// 9. Un comando che non fa niente.
//
// Manuel, 12/11/2026: «ho messo il selettore attivo su "Resta in cima mentre
// la pagina scorre" ma non mi pare che abbia sortito alcun effetto».
//
// Non era un difetto del generatore: `position: sticky` lo scriveva davvero.
// Il punto e' che in CSS un elemento appiccicato con **tutte le distanze a
// `auto`** non ha nessun bordo a cui fermarsi, e scorre via come se la
// proprieta' non ci fosse. Misurato in un browser vero lo stesso giorno: dopo
// 1200 px di scorrimento, quello senza distanza stava a -620 px fuori dalla
// finestra, quello con `top: 0` stava esattamente a 0.
//
// Quindi scegliere il comportamento senza dire dove fermarsi e' un comando
// che non fa niente, e lo si scopre solo guardando la pagina. Si propone
// zero, che vuol dire «attaccato al bordo» ed e' anche il caso piu' comune.
// ---------------------------------------------------------------------------
echo "\nL appiccicato nasce con la sua distanza\n";

$posizione = senza_commenti( $js['src/controls/PannelloPosizione.js'] ?? '' );

prova_controllo( 'il pannello esiste', true, '' !== $posizione );
prova_controllo( 'scegliere il modo passa da una funzione', true, str_contains( $posizione, 'scegliTipo' ) );
prova_controllo( 'che guarda se la distanza c e gia', true, str_contains( $posizione, "leggi( style, 'position.top', schermo )" ) );
prova_controllo( 'e se non c e la scrive', true, str_contains( $posizione, "scrivi( prossimo, 'position.top', schermo, '0' )" ) );

// Solo per l'appiccicato: il sovrapposto vuole le distanze che decide chi
// compone, e metterne una d'ufficio lo sposterebbe senza che l'abbia chiesto.
prova_controllo( 'solo per l appiccicato', true, str_contains( $posizione, "'sticky' !== scelta" ) );

// ---------------------------------------------------------------------------
// 10. Chi offre l'ancoraggio lo deve onorare.
//
// Manuel, 12/11/2026, sulla fisarmonica: «guarda come l'ho impostata, non si
// aggancia alla pagina in alto e la distanza l'ho impostata a wide».
//
// Il pannello «Scorrimento» era offerto da tutti e undici i blocchi e onorato
// dal solo contenitore. Il CSS c'era - il generatore scrive le regole per
// ogni blocco - ma l'ancoraggio non e' solo CSS: vuole il marcatore
// `data-emme-anc`, lo script acceso, e un segnaposto attorno al blocco che
// gli tenga il posto quando esce dal flusso.
//
// E' la QUARTA volta che lo stesso difetto si presenta nella stessa forma -
// una possibilita' offerta da molti blocchi e disegnata da uno - dopo lo
// sfondo animato, il velo, e i due blocchi nuovi. Per questo la regola non
// guarda un blocco: guarda **tutti quelli che offrono il pannello**.
// ---------------------------------------------------------------------------
echo "\nChi offre l ancoraggio lo onora\n";

$offrono_ancora = array();
$senza_ancora   = array();

foreach ( $js as $nome_file => $sorgente_file ) {
	if ( ! preg_match( '~^src/blocks/([^/]+)/edit\.js$~', $nome_file, $pezzi_nome ) ) {
		continue;
	}

	$nome_blocco = $pezzi_nome[1];
	$edit_pulito = senza_commenti( $sorgente_file );

	// Chi esclude il pannello non lo offre, e qui non c'entra.
	if ( preg_match( "~escludi=\{\s*\[[^\]]*'scorrimento'~s", $edit_pulito ) ) {
		continue;
	}

	$offrono_ancora[] = $nome_blocco;

	$render_blocco = senza_commenti(
		(string) @file_get_contents( $plugin . '/src/blocks/' . $nome_blocco . '/render.php' )
	);

	if ( ! str_contains( $render_blocco, 'Ancoraggio::' ) ) {
		$senza_ancora[] = $nome_blocco;
	}
}

sort( $offrono_ancora );

/*
 * `fisarmonica-voce` NON c'e', ed e' una scelta.
 *
 * Una riga di fisarmonica ha gia' qualcuno che le decide l'altezza:
 * l'apertura. L'ancoraggio che si rimpicciolisce ne vuole decidere un'altra,
 * nello stesso momento, e due calcoli sulla stessa altezza litigano. Manuel
 * l'ha provato il 12/11/2026: «per l'ancoraggio della fisarmonica togli
 * l'intero pannello».
 *
 * Il gruppo lo tiene: una fisarmonica intera che resta in vista mentre si
 * legge e' una cosa sensata.
 */
prova_controllo(
	'i blocchi che offrono l ancoraggio',
	array( 'button', 'campo', 'carosello', 'container', 'contatore', 'fisarmonica', 'flip', 'heading', 'icon', 'image', 'mazzo', 'modulo', 'schede' ),
	$offrono_ancora
);
prova_controllo( 'e ognuno lo onora davvero', array(), $senza_ancora );

/*
 * Le tre cose che servono, dichiarate in un posto solo.
 *
 * Erano scritte a mano dentro al render del contenitore, ed e' il motivo per
 * cui nessun altro blocco le aveva: una regola copiata non si copia.
 */
$classe_ancora = senza_commenti( (string) @file_get_contents( $plugin . '/inc/Ancoraggio.php' ) );

prova_controllo( 'il marcatore che lo script legge', true, str_contains( $classe_ancora, 'data-emme-anc' ) );
prova_controllo( 'lo script acceso solo dove serve', true, str_contains( $classe_ancora, 'use_ancoraggio' ) );
prova_controllo( 'e il segnaposto che tiene il posto', true, str_contains( $classe_ancora, 'emme-anc-posto' ) );

// Il contenitore non ha piu' la sua copia scritta a mano.
$render_contenitore = senza_commenti( (string) @file_get_contents( $plugin . '/src/blocks/container/render.php' ) );

prova_controllo( 'il contenitore passa dalla classe come gli altri', false, str_contains( $render_contenitore, "'data-emme-anc'" ) );

// ---------------------------------------------------------------------------
// 11. L'ombra, a tre livelli.
//
// Manuel, 12/11/2026: «"la mia ombra" mi sta bene, ma deve esserci la
// possibilita' di definire e modificare un'ombra anche sul singolo blocco,
// quindi sul blocco posso scegliere i preset 1, 2, 3, la mia ombra, oppure
// ombra dedicata».
//
// Tre livelli in un comando solo: le ombre del tema (che seguono la variante
// di stile), «la mia ombra» che e' una quarta del tema, e l'ombra dedicata
// che vale su quel blocco e si compone a pezzi. Le prime due si salvano come
// riferimento, la terza come valore.
// ---------------------------------------------------------------------------
echo "\nL ombra si sceglie su tre livelli\n";

$scelta_ombra = senza_commenti( $js['src/controls/ControlloOmbraScelta.js'] ?? '' );

prova_controllo( 'il comando esiste', true, '' !== $scelta_ombra );
prova_controllo( 'elenca le ombre del tema', true, str_contains( $scelta_ombra, "useSettings( 'shadow.presets'" ) );
prova_controllo( 'le salva come riferimento, non come valore', true, str_contains( $preset, "PREFISSO_OMBRA = 'var:preset|shadow|'" ) );
prova_controllo( 'e apre quella dedicata', true, str_contains( $scelta_ombra, '<ControlloOmbra' ) );

// L'ombra dedicata ha un pezzo in piu' delle altre: di quanto cresce oltre al
// blocco prima di sfumare. Senza, meta' delle ombre vere non si possono fare.
prova_controllo( 'con quanto si allarga', true, str_contains( $scelta_ombra, 'estensione' ) );

/*
 * E i due pannelli che offrono un'ombra passano tutti e due da li'.
 *
 * Prima erano due menu a tendina scritti a mano, uguali e separati: due
 * elenchi da tenere allineati sono un elenco che prima o poi si disallinea.
 */
$con_ombra = array();
$a_tendina = array();

foreach ( array( 'PannelloBordo', 'PannelloHover' ) as $quale ) {
	$sorgente_pannello = senza_commenti( $js[ 'src/controls/' . $quale . '.js' ] ?? '' );

	if ( ! str_contains( $sorgente_pannello, 'shadow' ) ) {
		continue;
	}

	$con_ombra[] = $quale;

	if ( ! str_contains( $sorgente_pannello, '<ControlloOmbraScelta' ) ) {
		$a_tendina[] = $quale;
	}

	// Il vecchio menu scritto a mano non deve tornare.
	if ( str_contains( $sorgente_pannello, 'var:preset|shadow|' ) ) {
		$a_tendina[] = $quale . ' (elenco scritto a mano)';
	}
}

prova_controllo( 'i pannelli che offrono un ombra', array( 'PannelloBordo', 'PannelloHover' ), $con_ombra );
prova_controllo( 'e passano tutti dallo stesso comando', array(), $a_tendina );

/*
 * LA CURVA DEL TEMPO DEL PASSAGGIO, che era inchiodata a «morbida».
 *
 * Le voci devono essere **le stesse** della comparsa: due vocabolari per la
 * stessa cosa si imparano due volte e si confondono una volta sola.
 */
$hover_pannello = senza_commenti( $js['src/controls/PannelloHover.js'] ?? '' );
$anim_pannello  = senza_commenti( $js['src/controls/PannelloAnimazione.js'] ?? '' );

prova_controllo( 'il passaggio ha la sua curva', true, str_contains( $hover_pannello, "'hover.easing'" ) );

foreach ( array( 'cubic-bezier(0.42, 0, 0.58, 1)', 'linear', 'cubic-bezier(0.34, 1.3, 0.64, 1)' ) as $voce ) {
	prova_controllo(
		'la voce «' . $voce . '» e la stessa della comparsa',
		true,
		str_contains( $hover_pannello, $voce ) && str_contains( $anim_pannello, $voce )
	);
}

// ---------------------------------------------------------------------------
// 12. Nella tavolozza si vedono TUTTI i colori del sito.
//
// Manuel, 12/11/2026, guardando la tavolozza dentro a una pagina: «vedo i
// pallini personalizzati, non vedo quelli con il nome Testo, Accento... come
// dire che o gli uni o gli altri non servono. Nelle tavolozze dentro a una
// pagina devo poterli vedere tutti i miei colori, quelli del tema anche se
// modificati e quelli personalizzati».
//
// Li mescolavamo in un elenco solo, schiacciandoli per nome interno. Sul sito
// di un sito vero i dieci colori personalizzati portavano gli stessi nomi
// interni dei dieci del tema, quindi li coprivano tutti: in pagina se ne
// vedevano dieci invece di venti, e i dieci del tema sembravano inutili.
//
// Si leggono per provenienza, con i percorsi che usa WordPress in persona
// (`withColorContext` in block-editor). Misurato in un banco con i componenti
// veri: venti pallini, con le intestazioni «Tema» e «Personalizzati».
// ---------------------------------------------------------------------------
echo "\nNella tavolozza si vedono tutti i colori del sito\n";

$comando_colore = senza_commenti( $js['src/controls/ControlloColore.js'] ?? '' );

prova_controllo( 'il comando esiste', true, '' !== $comando_colore );

foreach ( array( 'color.palette.theme', 'color.palette.default', 'color.palette.custom' ) as $percorso ) {
	prova_controllo(
		'legge ' . $percorso,
		true,
		str_contains( $comando_colore, "'" . $percorso . "'" )
	);
}

// I predefiniti di WordPress si mostrano solo se il tema non li ha spenti:
// stessa condizione del core.
prova_controllo( 'e rispetta chi li ha spenti', true, str_contains( $comando_colore, "'color.defaultPalette'" ) );

// I tre elenchi restano tre, con la loro intestazione.
prova_controllo( 'i gruppi arrivano separati alla tavolozza', true, str_contains( $comando_colore, 'colors: tema' ) || str_contains( $comando_colore, "colors: tema" ) );
prova_controllo( 'con il nome del gruppo', true, str_contains( $comando_colore, "__( 'Theme'" ) && str_contains( $comando_colore, "__( 'Custom'" ) );

/*
 * E IL NOME SI SALVA SOLO SE PORTA A QUEL COLORE.
 *
 * Con due tavolozze sovrapposte un nome interno compare due volte, e in
 * pagina vince il personalizzato. Salvando il nome dopo aver cliccato il
 * pallino del tema, in pagina uscirebbe l'altro colore: si vedrebbe verde
 * dove si e' cliccato marrone.
 */
prova_controllo( 'si cerca dal fondo, dove vince il personalizzato', true, str_contains( $comando_colore, 'ultimoCon' ) );

/*
 * La decisione su cosa salvare e' uscita dal componente ed e' diventata una
 * funzione sua, `riferimentoColore`, perche' una decisione dentro a un
 * componente React non si prova senza montarlo. Adesso ha la sua tabella di
 * casi in tests/prove-colore.mjs.
 */
prova_controllo( 'la decisione sta in una funzione che si puo provare', true, str_contains( $preset, 'export function riferimentoColore' ) );
prova_controllo( 'e il comando la usa', true, str_contains( $comando_colore, 'riferimentoColore(' ) );
prova_controllo( 'il nome si salva solo se porta a quel colore', true, str_contains( $preset, 'sicuro ?' ) );

/*
 * Manuel, 12/11/2026: «ho scelto un colore dai predefiniti (Accento), ma ha
 * selezionato anche corallo e lo ha impostato sul titolo».
 *
 * Due colori con nomi diversi e lo STESSO valore: risalendo al nome dal
 * valore si risaliva a quello sbagliato. Il nome del pallino cliccato lo
 * passa WordPress come terzo argomento di onChange - misurato sul
 * componente vero - e da li' si prende.
 */
prova_controllo( 'il nome del pallino cliccato arriva da WordPress', true, str_contains( $comando_colore, '( scelto, indice, proposto )' ) );
prova_controllo( 'e lo si controlla prima di fidarsene', true, str_contains( $preset, "typeof proposto === 'string'" ) );

// ---------------------------------------------------------------------------
/*
 * NIENTE INTERFACCE SUPERATE, E NIENTE SPERIMENTALI.
 *
 * Due difetti diversi, tutti e due silenziosi:
 *
 *   - un componente **superato** funziona ancora, scrive solo un avviso in
 *     console che nessuno legge, e un giorno sparisce. `ButtonGroup` e'
 *     superato dalla 6.8;
 *   - un componente **sperimentale** - tutto quello che comincia per
 *     `__experimental` - puo' cambiare forma o sparire da una versione
 *     all'altra **senza nemmeno l'avviso**. E' il motivo per cui il
 *     sostituto che WordPress indica per `ButtonGroup`,
 *     `__experimentalToggleGroupControl`, qui non si usa: quel comando sta
 *     in cima a ogni pannello di ogni blocco.
 *
 * Qui si guardano i sorgenti: se uno dei due rientra, queste righe
 * diventano rosse.
 */
echo "\nNiente componenti superati ne sperimentali\n";

$sorgenti = array();

/*
 * SI GUARDA TUTTO `src/`, NON TRE CARTELLE SU CINQUE.
 *
 * Fino al 10/12/2026 qui erano elencate a mano `controls`, `blocks` e `lib`.
 * Restavano fuori `src/pannelli` - 186 righe di codice vero dell'editor, che
 * si compila a parte in `build/pannello-campi.js` - e tutto quello che
 * sarebbe nato dopo. Un'API sperimentale entrata li' dentro non avrebbe fatto
 * diventare rossa nessuna prova, e un'API sperimentale sparisce da una
 * versione all'altra di WordPress senza preavviso.
 *
 * Adesso si legge l'intera `src/`, piu' `shared/`, che e' codice che il sito
 * manda al browser. Una cartella nuova e' coperta dal giorno in cui nasce,
 * senza che nessuno si ricordi di aggiungerla qui.
 */
foreach ( array( '/../src', '/../shared' ) as $cartella ) {
	$dove = __DIR__ . $cartella;

	if ( ! is_dir( $dove ) ) {
		continue;
	}

	$giro = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dove ) );

	foreach ( $giro as $file ) {
		if ( $file->isFile() && in_array( $file->getExtension(), array( 'js', 'jsx', 'scss', 'css' ), true ) ) {
			$sorgenti[ $file->getPathname() ] = (string) file_get_contents( $file->getPathname() );
		}
	}
}

prova_controllo( 'i sorgenti si leggono', true, count( $sorgenti ) > 20 );

/*
 * E si controlla di stare guardando davvero tutto: se un domani qualcuno
 * restringesse l'elenco delle cartelle, questo numero scenderebbe e la prova
 * direbbe che il controllo si e' ristretto, invece di restare verde su meno
 * file.
 */
$quanti_file = count( $sorgenti );

prova_controllo( 'e sono tanti quanti i file che esistono', true, $quanti_file >= 90 );

/**
 * In quali file compare una parola, saltando i commenti che la nominano.
 *
 * I commenti spiegano PERCHE' una cosa non si usa, e devono poterla
 * nominare: quello che non deve esserci e' l'uso vero, cioe' un `import` o
 * una chiamata.
 *
 * @param array<string, string> $sorgenti Percorso -> contenuto.
 * @param string                $parola   La parola cercata.
 * @return string[] I file che la usano davvero.
 */
function usano( array $sorgenti, string $parola ): array {
	$trovati = array();

	foreach ( $sorgenti as $percorso => $contenuto ) {
		foreach ( explode( "\n", $contenuto ) as $riga ) {
			$pulita = ltrim( $riga );

			// Righe di commento: saltate.
			if ( '' === $pulita || str_starts_with( $pulita, '*' ) || str_starts_with( $pulita, '//' ) || str_starts_with( $pulita, '/*' ) ) {
				continue;
			}

			if ( str_contains( $riga, $parola ) ) {
				$trovati[] = basename( $percorso );
				break;
			}
		}
	}

	return $trovati;
}

$superati = usano( $sorgenti, 'ButtonGroup' );
$sperimentali = usano( $sorgenti, '__experimental' );

prova_controllo( 'nessuno usa ButtonGroup, superato dalla 6.8', array(), $superati );
prova_controllo( 'e nessuno usa un componente sperimentale', array(), $sperimentali );

// E il gruppo deve restare un gruppo anche per chi non vede: era
// `ButtonGroup` a metterci `role="group"`, adesso ce lo mettiamo noi.
$selettore = (string) @file_get_contents( __DIR__ . '/../src/controls/SelettoreSchermo.js' );

prova_controllo(
	'i tre pulsanti restano un gruppo solo per chi ascolta',
	true,
	str_contains( $selettore, 'role="group"' )
);

// L'aspetto non deve cambiare: le regole che dava WordPress adesso sono
// nostre, e senza quel foglio i tre pulsanti si staccherebbero.
prova_controllo(
	'e l aspetto del gruppo e nostro',
	true,
	is_readable( __DIR__ . '/../src/controls/selettore-schermo.scss' )
		&& str_contains( $selettore, "import './selettore-schermo.scss'" )
);

echo "\n=============================\n";
echo "Passate: $passate   Fallite: $fallite\n\n";

exit( $fallite > 0 ? 1 : 0 );
