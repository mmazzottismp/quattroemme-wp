/**
 * Un controllo per scegliere una misura: prima i preset del tema, poi, se
 * proprio serve, un valore scritto a mano.
 *
 * L'ordine non e' casuale. Un valore preso dai preset (var:preset|spacing|40)
 * cambia da solo quando si cambia la variante di stile del cliente; un valore
 * scritto a mano (40px) resta li' per sempre. Quindi i preset vengono per primi
 * e il campo libero e' l'eccezione, non la regola.
 */

import { useSettings } from '@wordpress/block-editor';
import { SelectControl } from '@wordpress/components';
import { __, _x } from '@wordpress/i18n';

import ControlloDimensione, { UNITA } from './ControlloDimensione';
import { normalizzaPreset } from '../lib/preset';

const PERSONALIZZATO = '__personalizzato';

/**
 * Da dove si pescano i preset, per ogni tipo di misura.
 *
 * La chiave "preset" e' il nome che WordPress usa nelle variabili CSS: per le
 * dimensioni del testo e' font-size, con il trattino.
 */
const TIPI = {
	spacing: {
		impostazione: 'spacing.spacingSizes',
		preset: 'spacing',
		unita: UNITA.spazio,
		partenza: '1rem',
	},
	fontSize: {
		impostazione: 'typography.fontSizes',
		preset: 'font-size',
		unita: UNITA.testo,
		partenza: '1rem',
	},
};

/**
 * @param {Object}   props          Proprieta.
 * @param {string}   props.label    Etichetta del controllo.
 * @param {string}   props.value    Valore attuale.
 * @param {Function} props.onChange Chiamata al cambio.
 * @param {string}   [props.tipo]   "spacing" (predefinito) oppure "fontSize".
 * @param {string}   [props.help]   Testo di aiuto.
 * @return {Element} Il controllo.
 */
export default function ControlloMisura( { label, value, onChange, tipo = 'spacing', help } ) {
	const config = TIPI[ tipo ] || TIPI.spacing;
	const [ impostazione ] = useSettings( config.impostazione );
	const preset = normalizzaPreset( impostazione );

	const prefisso = `var:preset|${ config.preset }|`;
	const valoriPreset = preset.map( ( { slug } ) => `${ prefisso }${ slug }` );
	const attuale = value || '';
	const eLibero = attuale !== '' && ! valoriPreset.includes( attuale );

	const opzioni = [
		{ value: '', label: __( 'Not set', 'emme-blocks' ) },
		...preset.map( ( { slug, name } ) => ( {
			value: `${ prefisso }${ slug }`,
			label: name || slug,
		} ) ),
		{ value: PERSONALIZZATO, label: __( 'My own value…', 'emme-blocks' ) },
	];

	return (
		<>
			<SelectControl
				__nextHasNoMarginBottom
				__next40pxDefaultSize
				label={ label }
				help={ help }
				value={ eLibero ? PERSONALIZZATO : attuale }
				options={ opzioni }
				onChange={ ( scelta ) => {
					// Passando a "valore mio" si parte da una misura plausibile,
					// cosi' il campo non resta vuoto e senza effetto.
					if ( scelta === PERSONALIZZATO ) {
						onChange( eLibero ? attuale : config.partenza );
						return;
					}

					onChange( scelta );
				} }
			/>

			{ eLibero && (
				<ControlloDimensione
					label={ _x( 'Size', 'length control', 'emme-blocks' ) }
					unita={ config.unita }
					value={ attuale }
					onChange={ onChange }
				/>
			) }
		</>
	);
}
