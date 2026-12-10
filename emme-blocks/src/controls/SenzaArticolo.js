/**
 * Il segnaposto dei blocchetti, quando non c'e' nessun articolo.
 *
 * PERCHE' NON BASTA NON DISEGNARE NIENTE.
 *
 * Sul sito un blocchetto fuori posto sparisce, ed e' giusto. Nell'editor no:
 * un blocco che c'e', occupa una riga e non mostra niente **sembra rotto**, e
 * chi lo ha inserito passa dieci minuti a cercare cosa ha sbagliato.
 *
 * Quindi dice tre cose: cos'e', perche' non mostra niente, e dove andrebbe
 * messo. La terza e' quella che serve davvero.
 *
 * Il testo e' lo stesso per tutti e sei i blocchetti, con dentro il nome di
 * quello che si sta guardando: sei spiegazioni diverse per lo stesso
 * problema si scrivono sei volte e si correggono una sola.
 *
 * E NON PROMETTE COSA SUCCEDERA' SUL SITO.
 *
 * La prima versione diceva «sul sito non mostrera' niente», e non e' vero in
 * un caso che capita davvero: una parte del modello - la testata - modificata
 * per conto suo. Li' l'editor non sa di quale articolo si parli, ma sul sito
 * quella testata sta dentro alla pagina di un articolo, e il blocchetto
 * ricade su quello. E' lo stesso comportamento dei blocchi del nucleo, ed e'
 * voluto.
 *
 * Quindi il testo dice solo quello che e' certo: **qui** non c'e' niente da
 * mostrare, e dove andrebbe messo. Una frase di aiuto sbagliata e' peggio di
 * una frase in meno.
 */

import { Placeholder } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

/**
 * @param {Object} props      Proprieta.
 * @param {string} props.nome Il nome del blocchetto, gia' tradotto.
 * @param {string} props.icona Il nome dell'icona di WordPress.
 * @return {Element} Il segnaposto.
 */
export default function SenzaArticolo( { nome, icona = 'info' } ) {
	return (
		<Placeholder
			icon={ icona }
			label={ nome }
			instructions={ sprintf(
				/* translators: %s: the name of the block, for example «Post title». */
				__(
					'%s draws a piece of an article, so it needs to know which one. On this screen there is no article to speak of, so it shows nothing. It belongs inside a list of posts, or in the single post template.',
					'emme-blocks'
				),
				nome
			) }
		/>
	);
}
