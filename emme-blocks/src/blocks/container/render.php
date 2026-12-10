<?php
/**
 * Resa sul sito del contenitore quattroemme.
 *
 * Due cose succedono qui. La prima: il blocco dichiara le proprie regole al
 * generatore, che le raccoglie e le stampa una volta sola in testa alla pagina
 * (vedi inc/Css/Output.php). La seconda: si costruisce il tag che avvolge il
 * contenuto.
 *
 * @var array    $attributes Attributi salvati nel blocco.
 * @var string   $content    Contenuto interno, gia' reso da WordPress.
 * @var WP_Block $block      Istanza del blocco.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$emme_tag_ammessi = array( 'div', 'section', 'header', 'footer', 'main', 'article', 'aside', 'nav', 'a' );

$emme_style = isset( $attributes['emmeStyle'] ) && is_array( $attributes['emmeStyle'] ) ? $attributes['emmeStyle'] : array();

// Se il blocco e' stato salvato prima che l'editor gli assegnasse il suo
// identificativo, se ne ricava uno dalle impostazioni: senza, il blocco
// perderebbe tutto lo stile senza dare nessun errore. Vedi Builder::ensure_id().
$emme_id = \Emme\Css\Builder::ensure_id( (string) ( $attributes['emmeId'] ?? '' ), $emme_style );
$emme_tag   = isset( $attributes['tagName'] ) && in_array( $attributes['tagName'], $emme_tag_ammessi, true )
	? (string) $attributes['tagName']
	: 'div';

// Il blocco dichiara le sue regole: le scrive il generatore, non noi.
if ( '' !== $emme_id && array() !== $emme_style ) {
	\Emme\Css\Builder::add( $emme_id, $emme_style );
}

$emme_classi = array( 'emme-container' );

if ( '' !== $emme_id ) {
	$emme_classi[] = 'emme-b-' . $emme_id;
}

// Il velo colorato vuole una struttura sua, che vive nel foglio di stile del blocco.
if ( ! empty( $emme_style['background']['overlay'] ) ) {
	$emme_classi[] = 'emme-has-overlay';
}

// Lo sfondo animato: una tela dietro al contenuto, disegnata dalla scheda
// grafica. Qui si decide solo se metterla; il disegno lo sceglie il nome,
// e i colori arrivano dalle variabili che scrive il generatore.
$emme_sfondo = $emme_style['background']['animato']['tipo'] ?? '';
$emme_tela   = '';

if ( \Emme\Sfondi::valida( $emme_sfondo ) ) {
	$emme_classi[] = 'emme-has-sfondo';

	$emme_tela = sprintf(
		'<canvas class="emme-sfondo-animato" data-emme-sfondo="%s" aria-hidden="true"></canvas>',
		esc_attr( $emme_sfondo )
	);

	\Emme\Css\Output::use_sfondo();
}

$emme_extra = array( 'class' => implode( ' ', $emme_classi ) );

// Animazione di comparsa. Il tipo viaggia come attributo, non come classe,
// perche' il foglio delle animazioni si aggancia a quello; durata e ritardo
// arrivano invece dal generatore, come variabili sul singolo blocco.
$emme_anim = $emme_style['animation']['type'] ?? '';
if ( \Emme\Animazioni::valida( $emme_anim ) ) {
	$emme_extra['data-emme-anim'] = $emme_anim;

	// Il valore predefinito e' "una volta sola": si scrive solo l'eccezione.
	if ( isset( $emme_style['animation']['once'] ) && false === $emme_style['animation']['once'] ) {
		$emme_extra['data-emme-anim-once'] = '0';
	}

	\Emme\Css\Output::use_animations();
}

/*
 * COMPORTAMENTO ALLO SCORRIMENTO.
 *
 * Il blocco si marca con `data-emme-anc` e il JavaScript fa il resto. Dentro
 * l'attributo viaggiano solo le due cose che il CSS non puo' esprimere da
 * solo: se deve ridursi e se deve sparire scendendo. Le misure - dove si
 * ferma, quanto resta del contenuto, quanto sta sopra - sono gia' variabili
 * scritte dal generatore.
 *
 * Il blocco viene anche AVVOLTO in un segnaposto. Serve perche' una barra
 * ancorata esce dal flusso, e senza qualcuno che le tenga il posto il
 * contenuto sotto salterebbe su di colpo: il segnaposto resta alto quanto la
 * barra a riposo. Il comportamento e' stato osservato nel browser su una
 * pagina pubblica il 10/11/2026 e riscritto da zero.
 */
$emme_extra = \Emme\Ancoraggio::segna( $emme_style, $emme_extra );

/*
 * IL COLLEGAMENTO, quando il contenitore e' tutto cliccabile.
 *
 * Succede solo col tag `a`: gli altri otto non possono portare un `href`, e
 * l'editor tiene le due cose allineate scrivendo l'uno quando si scrive
 * l'altro. Qui si ricontrolla comunque, perche' il contenuto di una pagina
 * si puo' scrivere anche senza passare dall'editor.
 *
 * Gli attributi li calcola `\Emme\Collegamento`, che li restituisce filtrati
 * nei protocolli ma NON codificati per l'HTML: a codificarli ci pensa
 * `get_block_wrapper_attributes()` con `esc_attr()`. Farlo due volte
 * romperebbe gli indirizzi con un parametro in query, e in silenzio.
 */
if ( 'a' === $emme_tag ) {
	/*
	 * DENTRO A UN ELENCO L'INDIRIZZO NON PUO' ESSERE SCRITTO A MANO.
	 *
	 * La scheda si disegna una volta e si ripete trenta: un indirizzo fisso
	 * porterebbe tutte e trenta le schede allo stesso articolo. Quindi
	 * «porta all'articolo che sto disegnando» e' un'altra cosa dall'indirizzo,
	 * e vince su di lui quando e' accesa.
	 *
	 * Fuori da un elenco serve lo stesso: nello stampo dell'articolo singolo
	 * una scheda che porta a se' stessa non ha senso, ma `Contenuto::quale()`
	 * li' risponde con l'articolo che si sta leggendo, e il contenitore
	 * diventa semplicemente un collegamento a quella stessa pagina. Chi
	 * accende questa opzione fuori da un elenco sta sbagliando posto, e
	 * l'editor glielo dice.
	 */
	$emme_indirizzo = (string) ( $attributes['href'] ?? '' );

	if ( ! empty( $attributes['collegaArticolo'] ) ) {
		$emme_articolo = \Emme\Contenuto::quale( $block ?? null );

		$emme_indirizzo = $emme_articolo > 0 && \Emme\Contenuto::si_puo_mostrare( $block ?? null )
			? (string) get_permalink( $emme_articolo )
			: '';
	}

	$emme_extra = array_merge(
		$emme_extra,
		\Emme\Collegamento::attributi(
			$emme_indirizzo,
			! empty( $attributes['apriNuovaScheda'] ),
			! empty( $attributes['nofollow'] )
		)
	);

	// Un `<a>` senza indirizzo non e' un collegamento: non si raggiunge col
	// tabulatore e un lettore di schermo non lo annuncia. Meglio un `div`.
	if ( ! isset( $emme_extra['href'] ) ) {
		$emme_tag = 'div';
	}
}

// get_block_wrapper_attributes() aggiunge da solo le classi aggiuntive e
// l'ancora HTML dichiarate nei supporti del blocco.
$emme_wrapper = get_block_wrapper_attributes( $emme_extra );

$emme_markup = sprintf(
	'<%1$s %2$s>%3$s%4$s</%1$s>',
	$emme_tag, // gia' verificato contro l'elenco dei tag ammessi.
	$emme_wrapper, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- gia sanificato da get_block_wrapper_attributes().
	$emme_tela, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- il nome del disegno e gia passato da Sfondi::valida e da esc_attr.
	$content // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- contenuto interno gia reso da WordPress.
);

$emme_markup = \Emme\Ancoraggio::apri( $emme_style ) . $emme_markup . \Emme\Ancoraggio::chiudi( $emme_style );

echo $emme_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- composto qui sopra da parti gia sanificate.
