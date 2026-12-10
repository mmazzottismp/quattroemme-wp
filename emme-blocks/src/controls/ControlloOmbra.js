/**
 * Un'ombra, a pezzi: il colore, quanto sfuma, di quanto si sposta.
 *
 * PERCHE' COSI'
 *
 * Il 12/11/2026 Manuel ha aperto il pannello del testo, ha trovato «Alone
 * dietro al testo» e ha chiesto: «non ha una dimensione, un colore, cosa devo
 * impostare qui?». La casella era libera e si aspettava una riga di CSS -
 * `0 0 12px #ffffff` - cioe' chiedeva di sapere a memoria una sintassi per
 * ottenere una cosa che si descrive in due parole: un alone bianco, morbido.
 *
 * E' lo stesso difetto delle misure senza unita': il campo sa cosa gli serve
 * e non lo dice. Il rimedio e' lo stesso: **si fa vedere di che pezzi e'
 * fatta**, con una tavolozza per il colore e le caselle con l'unita' accanto
 * per le distanze.
 *
 * Il colore sta per primo perche' e' la prima cosa che si sceglie.
 *
 * QUELLO CHE NON SI TOCCA
 *
 * Chi aveva gia' scritto una riga a mano - o ne ha scritte due separate da
 * virgola, che il CSS permette - se la ritrova intatta in una casella di
 * testo, con un pulsante per ricominciare dai campi. Vedi `lib/ombre.js`.
 */

import { BaseControl, Button, TextControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import AiutoInfo from './AiutoInfo';
import ControlloColore from './ControlloColore';
import ControlloDimensione from './ControlloDimensione';
import { UNITA } from '../lib/misure';
import { spezzaOmbra, unisciOmbra } from '../lib/ombre';
import { coloreDaCss, coloreInCss } from '../lib/preset';

import './ombra.scss';

/**
 * La sfumatura che si propone quando si sceglie il colore per primo.
 *
 * Senza sfumatura l'ombra sta esattamente dietro al testo e non si vede: si
 * sceglierebbe un colore, non cambierebbe niente, e sembrerebbe rotto. Con
 * dodici pixel si vede subito, ed e' la misura dell'alone che usiamo da
 * sempre sulle fotografie.
 */
const SFUMATURA_PROPOSTA = '12px';

/**
 * @param {Object}   props               Proprieta.
 * @param {string}   props.label         Etichetta del campo.
 * @param {string}   props.value         L'ombra salvata.
 * @param {Function} props.onChange      Chiamata con la nuova ombra.
 * @param {string[]} [props.spiegazione] Le frasi dietro alla «i».
 * @param {boolean}  [props.estensione]  Se offrire anche di quanto l'ombra
 *                                       cresce oltre al blocco. L'ombra di un
 *                                       testo non ce l'ha.
 * @return {Element} Il comando.
 */
export default function ControlloOmbra( {
	label,
	value,
	onChange,
	spiegazione = [],
	estensione = false,
} ) {
	const pezzi = spezzaOmbra( value, { estensione } );

	const cambia = ( nuovi ) => onChange( unisciOmbra( { ...pezzi, ...nuovi }, { estensione } ) );

	/**
	 * Sceglie il colore, proponendo una sfumatura se non c'e' nient'altro.
	 *
	 * @param {string} scelto Il colore scelto nella tavolozza.
	 */
	const scegliColore = ( scelto ) => {
		const colore = coloreInCss( scelto );
		const nudo = '' === pezzi.sfumatura && '' === pezzi.orizzontale && '' === pezzi.verticale;

		cambia( {
			colore,
			sfumatura: '' !== colore && nudo ? SFUMATURA_PROPOSTA : pezzi.sfumatura,
		} );
	};

	return (
		<div className="emme-ombra">
			<div className="emme-misura__intestazione">
				<BaseControl.VisualLabel>{ label }</BaseControl.VisualLabel>
				<AiutoInfo testo={ spiegazione } />
			</div>

			{ pezzi.libero ? (
				<>
					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ label }
						hideLabelFromVision
						help={ __(
							'This shadow is written by hand, or there is more than one: it stays as it is.',
							'emme-blocks'
						) }
						value={ pezzi.valore }
						onChange={ onChange }
					/>

					<Button variant="secondary" size="small" onClick={ () => onChange( '' ) }>
						{ __( 'Start again from the fields', 'emme-blocks' ) }
					</Button>
				</>
			) : (
				<div className="emme-ombra__pezzi">
					{ /*
					 * Si dice da DOVE vengono quei pallini.
					 *
					 * Manuel ha passato mezza giornata fra tre comandi che
					 * fanno la stessa cosa in tre modi: questo, l'editor
					 * delle ombre di WordPress (che la tavolozza non la
					 * mostra) e quello dei blocchi del nucleo. Una riga che
					 * dice «sono i colori del sito» basta a capire in quale
					 * dei tre si e' finiti.
					 */ }
					<ControlloColore
						label={ __( 'Shadow colour', 'emme-blocks' ) }
						help={ __(
							'They are the colours of the site palette, the same ones you find under Styles, Colours.',
							'emme-blocks'
						) }
						value={ coloreDaCss( pezzi.colore ) }
						onChange={ scegliColore }
					/>

					<ControlloDimensione
						label={ __( 'Softness', 'emme-blocks' ) }
						help={ __(
							'Zero gives a sharp copy of the text; the higher it is, the softer and wider the glow.',
							'emme-blocks'
						) }
						unita={ UNITA.spazio }
						minimo={ 0 }
						value={ pezzi.sfumatura }
						onChange={ ( misura ) => cambia( { sfumatura: misura } ) }
					/>

					<ControlloDimensione
						label={ __( 'Offset to the right', 'emme-blocks' ) }
						help={ __(
							'Leave it at zero for a glow all around. A negative number moves the shadow to the left.',
							'emme-blocks'
						) }
						unita={ UNITA.spazio }
						value={ pezzi.orizzontale }
						onChange={ ( misura ) => cambia( { orizzontale: misura } ) }
					/>

					<ControlloDimensione
						label={ __( 'Offset downwards', 'emme-blocks' ) }
						help={ __(
							'Leave it at zero for a glow all around. A negative number moves the shadow upwards.',
							'emme-blocks'
						) }
						unita={ UNITA.spazio }
						value={ pezzi.verticale }
						onChange={ ( misura ) => cambia( { verticale: misura } ) }
					/>

					{ estensione && (
						<ControlloDimensione
							label={ __( 'How much it spreads', 'emme-blocks' ) }
							help={ __(
								'The shadow grows beyond the block on every side before it fades.',
								'emme-blocks'
							) }
							unita={ UNITA.spazio }
							value={ pezzi.estensione }
							onChange={ ( misura ) => cambia( { estensione: misura } ) }
						/>
					) }
				</div>
			) }
		</div>
	);
}
