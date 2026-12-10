/**
 * L'ombra di un blocco: una del tema, oppure una fatta su misura qui.
 *
 * PERCHE' COSI'
 *
 * Manuel, 12/11/2026: «"la mia ombra" mi sta bene, ma deve esserci la
 * possibilita' di definire e modificare un'ombra anche sul singolo blocco,
 * quindi sul blocco posso scegliere i preset 1, 2, 3, la mia ombra, oppure
 * ombra dedicata».
 *
 * Quindi tre livelli, in un comando solo:
 *
 * - **le ombre del tema** - Leggera, Media, Marcata - che stanno in
 *   `theme.json` e cambiano insieme alla variante di stile. Sono la scelta
 *   normale, e il motivo per cui un sito ha un'aria sola;
 * - **«la mia ombra»**, che e' una quarta ombra del tema, pensata per essere
 *   cambiata in un posto e vista cambiare dappertutto;
 * - **«ombra dedicata»**, che vale solo su quel blocco e si compone a pezzi -
 *   colore, sfumatura, i due spostamenti, quanto si allarga.
 *
 * Le prime due si salvano come riferimento (`var:preset|shadow|media`), cosi'
 * cambiando la variante cambiano anche le pagine gia' fatte. La terza si
 * salva come valore, ed e' legittimo che resti quella per sempre: e'
 * l'eccezione, e si sceglie sapendo di sceglierla.
 */

import { useSettings } from '@wordpress/block-editor';
import { SelectControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import ControlloOmbra from './ControlloOmbra';
import EtichettaAiuto from './EtichettaAiuto';
import { normalizzaPreset, voceOmbra, PREFISSO_OMBRA, OMBRA_DEDICATA } from '../lib/preset';

/**
 * @param {Object}   props               Proprieta.
 * @param {string}   props.label         Etichetta del campo.
 * @param {string}   props.value         Quello che c'e' salvato.
 * @param {Function} props.onChange      Chiamata con il nuovo valore.
 * @param {string}   [props.vuoto]       Come si chiama «nessuna».
 * @param {string[]} [props.spiegazione] Le frasi dietro alla «i».
 * @return {Element} Il comando.
 */
export default function ControlloOmbraScelta( {
	label,
	value,
	onChange,
	vuoto,
	spiegazione = [],
} ) {
	const [ ombre, ombrePredefinite ] = useSettings( 'shadow.presets', 'shadow.defaultPresets' );
	const elenco = normalizzaPreset( ombre, { includiPredefiniti: false !== ombrePredefinite } );

	const salvato = value || '';
	const daPreset = salvato.startsWith( PREFISSO_OMBRA );

	/*
	 * «OMBRA DEDICATA» VA RICORDATA, PERCHE' NASCE VUOTA.
	 *
	 * Manuel, 12/11/2026: «se scelgo un'ombra solo per questo blocco non
	 * funziona, se lo scelgo ritorna a nessuna».
	 *
	 * Era vero, e la causa stava in una riga: la voce scelta si ricavava
	 * **dal valore salvato**. Ma un'ombra dedicata appena scelta non ha
	 * ancora nessun valore - i suoi pezzi si compongono dopo - quindi il
	 * valore restava vuoto, e vuoto vuol dire «nessuna»: il menu tornava
	 * indietro da solo e ai pezzi non ci si arrivava **mai**.
	 *
	 * Adesso la voce si ricorda qui, come stato dell'interfaccia. Non si
	 * salva nel blocco e non serve che ci stia: una volta che l'ombra ha i
	 * suoi pezzi, il valore da solo basta a riconoscerla.
	 */
	const [ aperta, setAperta ] = useState( false );

	// Vuoto, un'ombra del tema, oppure una scritta qui: non c'e' un quarto
	// caso. La riga che decide sta in lib/preset.js, dove si puo' provare.
	const scelta = voceOmbra( salvato, aperta );

	/**
	 * Cambia il livello.
	 *
	 * Passando a «dedicata» si parte **da vuoto** e non dall'ombra del tema
	 * che c'era: quelle del tema sono fatte di due ombre sovrapposte, e due
	 * ombre insieme il comando a pezzi non le sa spezzare - si finirebbe
	 * dentro alla casella di testo, che e' il posto da cui questo comando
	 * esiste per non passare.
	 *
	 * @param {string} nuova La voce scelta.
	 */
	const cambia = ( nuova ) => {
		if ( OMBRA_DEDICATA === nuova ) {
			setAperta( true );
			onChange( '' !== salvato && ! daPreset ? salvato : '' );

			return;
		}

		setAperta( false );
		onChange( nuova );
	};

	return (
		<div className="emme-ombra-scelta">
			<EtichettaAiuto label={ label } testo={ spiegazione } />

			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ label }
				hideLabelFromVision
				value={ scelta }
				options={ [
					{ value: '', label: vuoto || __( 'None', 'emme-blocks' ) },
					...elenco.map( ( { slug, name } ) => ( {
						value: `${ PREFISSO_OMBRA }${ slug }`,
						label: name || slug,
					} ) ),
					{ value: OMBRA_DEDICATA, label: __( 'A shadow just for this block', 'emme-blocks' ) },
				] }
				onChange={ cambia }
			/>

			{ OMBRA_DEDICATA === scelta && (
				<ControlloOmbra
					label={ __( 'The shadow of this block', 'emme-blocks' ) }
					spiegazione={ [
						__(
							'It lives on this block alone: changing the style variation of the site will not change it. The shadows of the theme will.',
							'emme-blocks'
						),
					] }
					estensione
					value={ daPreset ? '' : salvato }
					onChange={ onChange }
				/>
			) }
		</div>
	);
}
