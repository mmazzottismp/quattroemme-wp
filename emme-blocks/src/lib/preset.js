/**
 * Normalizza gli elenchi di preset che arrivano da WordPress.
 *
 * WordPress "appiattisce" solo alcuni tipi di preset prima di consegnarli:
 * colori, spaziature e dimensioni del testo arrivano come elenco semplice,
 * mentre altri - le ombre, per esempio - arrivano divisi per origine, in un
 * oggetto con le chiavi default, theme e custom. L'elenco di quali vengono
 * appiattiti sta dentro il codice del core e non e' una cosa su cui fare conto.
 *
 * Quindi non si fa conto: si accettano tutte e due le forme.
 *
 * Trovato il 04/11/2026, perche' il menu delle ombre risultava vuoto.
 */

/**
 * Ordine di precedenza, dal meno al piu' importante.
 *
 * E' lo stesso di WordPress: quello che definisce l'utente batte il tema, che
 * a sua volta batte i valori predefiniti del core.
 */
const ORIGINI = [ 'default', 'theme', 'custom' ];

/**
 * @param {Array|Object|undefined} valore                     Quello che ha restituito useSettings.
 * @param {Object}                 [opzioni]                  Opzioni.
 * @param {boolean}                [opzioni.includiPredefiniti] Se includere i preset del core.
 *        Quando il tema dichiara defaultPresets: false, i valori predefiniti di
 *        WordPress arrivano lo stesso nei dati grezzi: sta a noi non mostrarli,
 *        altrimenti il menu si riempie di roba che il tema ha escluso apposta.
 * @return {Array} L'elenco dei preset, sempre come array.
 */
export function normalizzaPreset( valore, { includiPredefiniti = true } = {} ) {
	if ( Array.isArray( valore ) ) {
		return valore;
	}

	if ( ! valore || typeof valore !== 'object' ) {
		return [];
	}

	// Diviso per origine: si uniscono, e a parita' di slug vince l'origine
	// piu' importante.
	const perSlug = new Map();

	for ( const origine of ORIGINI ) {
		if ( origine === 'default' && ! includiPredefiniti ) {
			continue;
		}

		const elenco = valore[ origine ];

		if ( ! Array.isArray( elenco ) ) {
			continue;
		}

		for ( const preset of elenco ) {
			if ( preset && preset.slug ) {
				perSlug.set( preset.slug, preset );
			}
		}
	}

	return [ ...perSlug.values() ];
}

/**
 * Prefisso con cui si salva il riferimento a un colore della palette.
 */
export const PREFISSO_COLORE = 'var:preset|color|';

/**
 * Come si scrive lo stesso riferimento quando sta **dentro** a un valore.
 *
 * La forma `var:preset|color|primary` e' una scorciatoia di WordPress, e la
 * capisce solo chi la traduce: il nostro generatore lo fa, ma **solo quando
 * e' tutto il valore**. Dentro a un'ombra - `0 0 12px var:preset|...` - non
 * la traduce nessuno e arriverebbe al browser cosi' com'e', cioe' rotta.
 *
 * Per questo un colore che finisce dentro a un valore composto si scrive
 * gia' come variabile CSS vera.
 */
const PREFISSO_CSS = 'var(--wp--preset--color--';

/**
 * Dal riferimento alla variabile CSS vera.
 *
 * @param {string} valore Il colore salvato.
 * @return {string} Il colore pronto per stare dentro a un valore composto.
 */
export function coloreInCss( valore ) {
	if ( typeof valore !== 'string' || ! valore.startsWith( PREFISSO_COLORE ) ) {
		return valore || '';
	}

	return `${ PREFISSO_CSS }${ valore.slice( PREFISSO_COLORE.length ) })`;
}

/**
 * Il contrario: dalla variabile CSS al riferimento.
 *
 * Serve a riaccendere il colore giusto nella tavolozza quando si riapre un
 * blocco: senza, un colore del tema tornerebbe indietro come testo e la
 * tavolozza risulterebbe spenta.
 *
 * @param {string} valore Il colore letto da un valore composto.
 * @return {string} Il riferimento, oppure il colore com'era.
 */
export function coloreDaCss( valore ) {
	if ( typeof valore !== 'string' || ! valore.startsWith( PREFISSO_CSS ) || ! valore.endsWith( ')' ) ) {
		return valore || '';
	}

	return PREFISSO_COLORE + valore.slice( PREFISSO_CSS.length, -1 );
}

/**
 * Il prefisso con cui si salva il riferimento a un'ombra del tema.
 */
export const PREFISSO_OMBRA = 'var:preset|shadow|';

/**
 * La voce che apre l'ombra fatta su misura, nel comando a tre livelli.
 *
 * Non e' un valore CSS e non puo' essere confusa con uno: e' scelta apposta
 * perche' non possa mai finire in pagina per sbaglio.
 */
export const OMBRA_DEDICATA = '__dedicata';

/**
 * Quale voce mostrare nel comando dell'ombra.
 *
 * SEMBRA UNA RIGA E INVECE E' UN DIFETTO CHE SI RIPETE
 *
 * Manuel, 12/11/2026: «se scelgo un'ombra solo per questo blocco non
 * funziona, se lo scelgo ritorna a nessuna».
 *
 * La voce si ricavava **solo dal valore salvato**. Ma un'ombra dedicata
 * appena scelta non ha ancora nessun valore - i suoi pezzi, colore e
 * sfumatura e spostamenti, si compongono dopo - e vuoto vuol dire
 * «nessuna»: il menu tornava indietro da solo e ai pezzi non ci si arrivava
 * **mai**.
 *
 * Serve quindi ricordarsi che qualcuno ha scelto quella voce, anche mentre
 * non c'e' ancora niente da salvare. Una volta che l'ombra ha i suoi pezzi,
 * il valore da solo basta a riconoscerla.
 *
 * E' la stessa famiglia del comando che si mostra e non fa niente, ma
 * rovesciata: qui il comando c'era e si **disfaceva da solo**.
 *
 * @param {string}  salvato Il valore che sta nel blocco.
 * @param {boolean} aperta  Se qualcuno ha appena scelto «dedicata».
 * @return {string} La voce da mostrare selezionata.
 */
export function voceOmbra( salvato, aperta ) {
	const valore = typeof salvato === 'string' ? salvato : '';

	if ( '' === valore ) {
		return aperta ? OMBRA_DEDICATA : '';
	}

	return valore.startsWith( PREFISSO_OMBRA ) ? valore : OMBRA_DEDICATA;
}

/**
 * Che cosa salvare quando qualcuno clicca un pallino della tavolozza.
 *
 * IL PROBLEMA: UN COLORE NON BASTA A RITROVARE IL SUO NOME
 *
 * `ColorPalette` di WordPress chiama `onChange` con il **valore** del colore
 * cliccato. Da li' bisogna risalire al nome interno per poter salvare il
 * riferimento al preset invece dell'esadecimale - che e' tutto il punto:
 * un riferimento segue la variante di stile, un esadecimale resta li' per
 * sempre.
 *
 * E risalire dal valore non si puo', se lo stesso colore sta nella tavolozza
 * **due volte**. Manuel, 12/11/2026, con uno scatto: «ho scelto un colore
 * dai predefiniti (Accento), ma ha selezionato anche corallo». Sul suo sito
 * il ruolo del tema «Secondo accento» e il colore personalizzato «corallo»
 * hanno due nomi diversi e **lo stesso valore**: cliccando quello del tema,
 * cercando per valore si trovava l'altro.
 *
 * LA SOLUZIONE: LO SLUG ARRIVA, BASTA GUARDARLO
 *
 * Misurato sul componente vero di WordPress 7.1: `onChange` riceve **tre**
 * argomenti - il valore, l'indice del gruppo, e **il nome interno del
 * colore cliccato**. Quel terzo argomento dice esattamente quale pallino e'
 * stato toccato, e toglie ogni ambiguita'.
 *
 * Non ci si appoggia pero' a occhi chiusi: il nome si usa **solo se esiste
 * davvero nella tavolozza e porta a quel colore**. Se un domani WordPress
 * smettesse di passarlo, si torna da soli a cercare per valore, che e' quello
 * che si faceva prima e che sbaglia solo nel caso dei doppioni.
 *
 * @param {string}        scelto   Il valore del colore cliccato.
 * @param {string|null}   proposto Il nome interno, se WordPress lo passa.
 * @param {Array<Object>} elenco   Tutti i colori del sito, in ordine di precedenza.
 * @return {string} Il riferimento al preset, oppure il colore com'e'.
 */
export function riferimentoColore( scelto, proposto, elenco ) {
	if ( typeof scelto !== 'string' || '' === scelto ) {
		return '';
	}

	const uguale = ( colore ) =>
		typeof colore?.color === 'string' && colore.color.toLowerCase() === scelto.toLowerCase();

	const colori = Array.isArray( elenco ) ? elenco : [];

	/*
	 * L'ultimo che porta un nome e' quello che il sito usa davvero: a parita'
	 * di nome, in pagina vince il personalizzato, che sta in fondo.
	 */
	const ultimoCon = ( prova ) => {
		for ( let i = colori.length - 1; i >= 0; i-- ) {
			if ( prova( colori[ i ] ) ) {
				return colori[ i ];
			}
		}

		return undefined;
	};

	// Prima strada: il nome che ci ha passato WordPress, se tiene.
	if ( typeof proposto === 'string' && proposto ) {
		const suo = ultimoCon( ( colore ) => colore?.slug === proposto );

		if ( suo && uguale( suo ) ) {
			return `${ PREFISSO_COLORE }${ proposto }`;
		}
	}

	// Seconda strada: si cerca per valore, come si faceva prima.
	const trovato = ultimoCon( uguale );

	/*
	 * E si salva il nome **solo se quel nome porta davvero a questo colore**.
	 * Con due tavolozze sovrapposte capita questo: nel tema «Testo» e'
	 * marrone, fra i personalizzati lo stesso nome e' verde, e in pagina
	 * vince il verde. Salvando il nome, in pagina uscirebbe un colore diverso
	 * da quello cliccato. Quando succede si salva il colore cosi' com'e'.
	 */
	const sicuro = trovato && uguale( ultimoCon( ( colore ) => colore?.slug === trovato.slug ) );

	return sicuro ? `${ PREFISSO_COLORE }${ trovato.slug }` : scelto;
}

/**
 * Da quello che c'e' salvato al colore vero.
 *
 * Un colore salvato puo' essere un riferimento alla palette
 * (`var:preset|color|primary`) oppure un valore scritto a mano. Nel primo
 * caso il valore vero si sa solo guardando la palette, e cambia con la
 * variante di stile: e' tutto il punto dei preset.
 *
 * Restituisce null quando non c'e' niente da risolvere o quando lo slug non
 * esiste in quella palette — non si inventa un colore di ripiego, perche' un
 * colore sbagliato porterebbe a un contrasto sbagliato.
 *
 * @param {string} valore  Il valore salvato.
 * @param {Array}  palette I colori del tema, gia' normalizzati.
 * @return {string|null} Il colore, oppure null.
 */
export function risolviColore( valore, palette ) {
	if ( typeof valore !== 'string' || '' === valore ) {
		return null;
	}

	if ( ! valore.startsWith( PREFISSO_COLORE ) ) {
		return valore;
	}

	const slug = valore.slice( PREFISSO_COLORE.length );
	const trovato = ( palette || [] ).find( ( colore ) => colore?.slug === slug );

	return trovato?.color ?? null;
}
