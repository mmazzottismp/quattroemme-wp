/**
 * La classe con cui un blocco aggancia i suoi stili.
 *
 * QUESTO FILE ESISTE PER UN DIFETTO VERO, trovato il 20/11/2026.
 *
 * Un blocco porta addosso una classe, `emme-b-<identificativo>`, e il
 * generatore scrive le sue regole su quella classe. Sono due pezzi di codice
 * diversi che devono incontrarsi su una stringa: se la costruiscono ognuno a
 * modo suo, non si incontrano e il blocco resta senza stili senza che niente
 * segnali l'errore.
 *
 * E' successo: il generatore ripuliva l'identificativo (via tutto quello che
 * non e' una lettera minuscola o una cifra) e l'editor no. Con gli
 * identificativi generati dentro l'editor - sei caratteri fra lettere e cifre
 * - la differenza non si vedeva mai. Con quelli scritti dagli script che
 * compongono le pagine, dove un trattino ci sta benissimo (`at1-i`),
 * l'editor scriveva `emme-b-at1-i` e il generatore cercava `.emme-b-at1i`.
 * Da li' «nell'editor si vede diverso dal sito».
 *
 * Quindi quella stringa si costruisce **in un posto solo**, qui, e tutti
 * passano da qui: i blocchi per scrivere la classe, il generatore per
 * scrivere il selettore.
 *
 * Il gemello in PHP e' `Builder::clean_id()`, e le due ripuliture devono
 * restare identiche: c'e' una prova che le confronta.
 */

/**
 * Ripulisce un identificativo di blocco.
 *
 * Tiene solo lettere minuscole e cifre, perche' quello che resta finisce
 * dentro a un nome di classe e dentro a un selettore CSS.
 *
 * @param {string} emmeId Identificativo salvato, anche vuoto o sporco.
 * @return {string} L'identificativo ripulito, eventualmente vuoto.
 */
export function ripulisciId( emmeId ) {
	return String( emmeId || '' )
		.toLowerCase()
		.replace( /[^a-z0-9]/g, '' );
}

/**
 * La classe di aggancio di un blocco.
 *
 * @param {string} emmeId Identificativo salvato, anche vuoto o sporco.
 * @return {string} La classe, oppure la stringa vuota se non c'e' niente da agganciare.
 */
export function classeBlocco( emmeId ) {
	const pulito = ripulisciId( emmeId );

	return pulito ? `emme-b-${ pulito }` : '';
}
