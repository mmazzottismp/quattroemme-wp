/**
 * L'etichetta di un campo, con la «i» accanto.
 *
 * Una riga sola, e sta qui perche' serviva in tre posti: la misura con
 * l'unita', i pezzi di un'ombra e la scelta di come un blocco sta nella
 * pagina. Alla terza copia la riga diventa un componente, se no la quarta la
 * si scrive leggermente diversa e due campi vicini smettono di assomigliarsi.
 *
 * La «i» sta **accanto all'etichetta e non sotto al campo** per due ragioni.
 * La prima: una didascalia di tre righe sotto a ogni campo, in un pannello
 * con dieci campi, sono trenta righe di testo in mezzo ai comandi. La
 * seconda, trovata il 12/11/2026 su uno scatto di Manuel: la didascalia
 * faceva da zeppa sotto alla casella e mandava fuori asse quello che le
 * stava a fianco.
 */

import { BaseControl } from '@wordpress/components';

import AiutoInfo from './AiutoInfo';

import './aiuto-info.scss';

/**
 * @param {Object}          props       Proprieta.
 * @param {string}          props.label L'etichetta.
 * @param {string[]|string} props.testo Le frasi dietro alla «i». Frasi
 *                                      INTERE: un pezzo di frase, letto da
 *                                      solo, non vuol dire niente.
 * @return {Element} La riga.
 */
export default function EtichettaAiuto( { label, testo } ) {
	return (
		<div className="emme-etichetta">
			<BaseControl.VisualLabel>{ label }</BaseControl.VisualLabel>
			<AiutoInfo testo={ testo } />
		</div>
	);
}
