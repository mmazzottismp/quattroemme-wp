/**
 * La «i» che apre la spiegazione.
 *
 * PERCHE'
 *
 * Le spiegazioni sotto ai comandi erano diventate dei paragrafi: tre o
 * quattro righe sotto a ogni casella, che su un pannello con dieci comandi
 * vogliono dire trenta righe di testo fra un campo e l'altro. Manuel,
 * 12/11/2026: «le didascalie per ogni misura che si inserisce o cose del tipo
 * [...] rimuovile e al loro posto metti una piccola "i" cosi' cliccandola
 * appare un tip che riporta quel testo».
 *
 * Il testo non si butta: si nasconde dietro un clic. Chi sa gia' cosa fa un
 * comando non lo legge mai, chi non lo sa lo trova quando serve.
 *
 * COME
 *
 * Un `Dropdown` del nucleo, che e' la stessa cosa che usa gia' il selettore
 * delle icone: si apre al clic, si chiude cliccando fuori o con Esc, e porta
 * il fuoco dentro e fuori come si deve. Fatto a mano con un `Popover` nudo
 * toccherebbe scriversi tutto questo.
 *
 * Si apre al **clic** e non al passaggio del mouse, come ha chiesto Manuel:
 * su un telefono o su un tablet il passaggio del mouse non esiste, e una
 * spiegazione che si legge solo col mouse e' una spiegazione a meta'.
 */

import { Button, Dropdown } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import './aiuto-info.scss';

/**
 * @param {Object}                 props       Proprieta.
 * @param {string|Array<string>}   props.testo La spiegazione: una frase, o
 *                                             piu' frasi che diventano
 *                                             paragrafi distinti.
 * @return {Element|null} La «i», oppure niente se non c'e' niente da dire.
 */
export default function AiutoInfo( { testo } ) {
	/*
	 * PIU' FRASI DIVENTANO PIU' PARAGRAFI, non una frase sola.
	 *
	 * Il 12/11/2026 due spiegazioni venivano incollate con uno spazio in
	 * mezzo, e usciva: «Per esempio 100%, 40rem. Meglio le percentuali dei
	 * pixel. volte il testo della pagina». Manuel: «questo testo non si
	 * capisce». Due frasi giuste attaccate fanno una frase sbagliata, ed e'
	 * la stessa famiglia dell'etichetta cucita da due pezzi: il testo non si
	 * compone, si scrive.
	 */
	const frasi = ( Array.isArray( testo ) ? testo : [ testo ] ).filter( Boolean );

	if ( ! frasi.length ) {
		return null;
	}

	return (
		<Dropdown
			className="emme-aiuto"
			popoverProps={ {
				className: 'emme-aiuto__tip',
				placement: 'bottom-end',
				offset: 4,

				/*
				 * NIENTE RIMPICCIOLIMENTO.
				 *
				 * `Popover` di sua natura ha `resize: true`, cioe' si stringe
				 * fino a entrare nello spazio che ha. Dentro all'ispettore,
				 * che e' una colonna da 280 px, quello spazio e' poco: la
				 * spiegazione usciva larga un centinaio di pixel, con una
				 * parola per riga. Manuel, 12/11/2026: «troppo strette».
				 *
				 * Spento il rimpicciolimento e acceso lo scorrimento
				 * (`shift`), il riquadro tiene la sua larghezza e si sposta
				 * per restare dentro allo schermo invece di schiacciarsi.
				 */
				resize: false,
				shift: true,

				/*
				 * IL FUOCO DEVE ENTRARE, se no non si chiude piu'.
				 *
				 * `Dropdown` si chiude quando il fuoco **esce** dal suo
				 * contenitore: lo fa `closeIfFocusOutside`, che guarda dove
				 * sta `document.activeElement`. Qui dentro pero' non c'e'
				 * niente da mettere a fuoco - e' un paragrafo - quindi con il
				 * valore di fabbrica (`firstElement`) il fuoco restava sul
				 * pulsante «i», che sta DENTRO al contenitore: cliccando
				 * fuori non usciva niente e il riquadro restava aperto.
				 * Bisognava cliccare prima dentro al riquadro e poi fuori,
				 * ed e' esattamente quello che Manuel ha descritto.
				 *
				 * Con `true` il fuoco va sul riquadro stesso. Da li' il primo
				 * clic fuori lo chiude, e lo chiude anche Esc.
				 */
				focusOnMount: true,
			} }
			renderToggle={ ( { isOpen, onToggle } ) => (
				<Button
					className="emme-aiuto__segno"
					size="small"
					icon="info-outline"
					label={ __( 'What this is for', 'emme-blocks' ) }
					showTooltip
					aria-expanded={ isOpen }
					onClick={ onToggle }
				/>
			) }
			renderContent={ () => (
				<div className="emme-aiuto__testo">
					{ frasi.map( ( frase ) => (
						<p key={ frase }>{ frase }</p>
					) ) }
				</div>
			) }
		/>
	);
}

/**
 * La «i» da passare dove un comando del nucleo si aspetta un aiuto.
 *
 * I comandi di WordPress accettano nella proprieta' `help` qualunque cosa si
 * possa disegnare, non solo del testo: passandogli questo, al posto del
 * paragrafo compare la «i».
 *
 * @param {string} testo La spiegazione.
 * @return {Element|null} La «i».
 */
export function aiuto( testo ) {
	return <AiutoInfo testo={ testo } />;
}
