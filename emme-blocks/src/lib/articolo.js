/**
 * «Quale articolo sto disegnando?», lato editor.
 *
 * E' la meta' in JavaScript di `inc/Contenuto.php`, ma non ne e' il gemello:
 * le due meta' rispondono alla stessa domanda in due momenti diversi e con
 * due mezzi diversi. Sul sito il PHP legge dal database; nell'editor si
 * chiede al magazzino dei dati gia' caricati, perche' l'editor ce l'ha
 * davanti e non deve andare a prenderlo.
 *
 * Il contesto arriva da WordPress: `postId` e `postType`, le stesse due
 * informazioni che usano tutti i blocchi del nucleo.
 */

import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';

/**
 * L'articolo in corso, come lo vede l'editor adesso.
 *
 * `getEditedEntityRecord` e non `getEntityRecord`: dentro allo stampo di un
 * articolo, se qualcuno ne sta cambiando il titolo in quel momento, si vede
 * la versione in modifica invece di quella salvata. Fuori da li' le due
 * cose coincidono.
 *
 * @param {Object} context Il contesto del blocco.
 * @return {Object|null} L'articolo, oppure null se non c'e' nessun articolo.
 */
export function useArticolo( context ) {
	const { postId, postType } = context || {};

	return useSelect(
		( select ) => {
			if ( ! postId || ! postType ) {
				return null;
			}

			return select( coreStore ).getEditedEntityRecord( 'postType', postType, postId ) || null;
		},
		[ postId, postType ]
	);
}

/**
 * Se c'e' un articolo di cui parlare.
 *
 * @param {Object} context Il contesto del blocco.
 * @return {boolean} Vero se il blocco sa di chi sta parlando.
 */
export function cEUnArticolo( context ) {
	return !! ( context?.postId && context?.postType );
}

/**
 * Il tipo di contenuto in corso: come si chiama e cosa prevede.
 *
 * SERVE AI MESSAGGI, e non e' un dettaglio.
 *
 * Un blocchetto che dice «questo articolo non ha nessuna fotografia in
 * evidenza» dice cosa manca e non dove si rimedia, e chi lo legge resta li'.
 * Per dirlo servono due cose che stanno tutte e due qui dentro: **come si
 * chiama** il tipo di contenuto - «Prodotto», non «Articolo» - perche' e' il
 * nome scritto sulla scheda del pannello dove si deve andare; e **cosa
 * prevede**, perche' se quel tipo la fotografia in evidenza non ce l'ha, il
 * posto dove mandare non esiste e mandarcelo lo stesso e' peggio di tacere.
 *
 * Manuel, 26/11/2026, davanti a quel messaggio: «come faccio a scegliere
 * l'immagine?!».
 *
 * `getPostType()` e' il selettore pubblico di `core-data`, e restituisce
 * anche `labels` e `supports`.
 *
 * @param {Object} context Il contesto del blocco.
 * @return {Object|null} Il tipo di contenuto, oppure null.
 */
export function useTipoContenuto( context ) {
	const { postType } = context || {};

	return useSelect(
		( select ) => ( postType ? select( coreStore ).getPostType( postType ) || null : null ),
		[ postType ]
	);
}

/**
 * Come si chiama, al singolare, il tipo di contenuto in corso.
 *
 * E' il nome che si legge sulla scheda del pannello di destra, quindi e' la
 * parola giusta da scrivere in un messaggio che manda li'.
 *
 * @param {Object|null} tipo     Quello che torna da `useTipoContenuto()`.
 * @param {string}      ripiego  Come chiamarlo se non si sa ancora.
 * @return {string} Il nome.
 */
export function nomeDelTipo( tipo, ripiego ) {
	return tipo?.labels?.singular_name || ripiego;
}

/**
 * Se il tipo di contenuto in corso prevede una certa cosa.
 *
 * I nomi sono quelli di WordPress - `thumbnail`, `excerpt`, `editor` - cioe'
 * le stesse parole che si spuntano nella colonna «Schermata di scrittura»
 * della nostra schermata dei tipi.
 *
 * Quando `supports` non e' ancora arrivato si risponde **vero**: un messaggio
 * che accusa il tipo di non prevedere una cosa, detto mentre i dati stanno
 * ancora caricando, sarebbe una bugia che compare per mezzo secondo a ogni
 * apertura.
 *
 * @param {Object|null} tipo  Quello che torna da `useTipoContenuto()`.
 * @param {string}      cosa  Il nome WordPress della cosa.
 * @return {boolean} Vero se lo prevede.
 */
export function tipoPrevede( tipo, cosa ) {
	if ( ! tipo?.supports ) {
		return true;
	}

	return !! tipo.supports[ cosa ];
}
