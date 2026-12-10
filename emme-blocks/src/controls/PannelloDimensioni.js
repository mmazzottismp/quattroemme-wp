/**
 * Pannello Dimensioni: quanto e' largo e quanto e' alto il contenitore.
 *
 * Qui non ci sono preset del tema: larghezze e altezze dipendono dal disegno
 * della singola sezione, non dalla scala di spaziature. Quindi campo libero,
 * con l'avvertenza di preferire le misure relative.
 *
 * Campo libero pero' non vuol dire campo che accetta qualunque cosa: una
 * misura senza unita' non e' una misura, e il browser butta via la riga senza
 * dire niente. Da qui ControlloDimensione, che quando si esce dal campo
 * attacca `px` a un numero rimasto nudo.
 */

import { PanelBody } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import ControlloDimensione, { UNITA } from './ControlloDimensione';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

const CAMPI = [
	{
		percorso: 'size.width',
		unita: UNITA.larghezza,
		etichetta: __( 'Width', 'emme-blocks' ),
		aiuto: __( 'For example 100%, 40rem. Percentages work better than pixels.', 'emme-blocks' ),
	},
	{
		percorso: 'size.maxWidth',
		unita: UNITA.larghezza,
		etichetta: __( 'Maximum width', 'emme-blocks' ),
		aiuto: __( 'Past this size the container stops growing wider.', 'emme-blocks' ),
	},
	{
		percorso: 'size.minWidth',
		unita: UNITA.larghezza,
		etichetta: __( 'Minimum width', 'emme-blocks' ),
		aiuto: __(
			'Below this size it stops narrowing. Useful for a column that must not become too narrow.',
			'emme-blocks'
		),
	},
	{
		percorso: 'size.minHeight',
		unita: UNITA.altezza,
		etichetta: __( 'Minimum height', 'emme-blocks' ),
		aiuto: __( 'For example 60vh, that is six tenths of the screen height.', 'emme-blocks' ),
	},
];

/**
 * @param {Object}   props          Proprieta.
 * @param {Object}   props.style    Contenuto di emmeStyle.
 * @param {Function} props.onChange Chiamata con il nuovo emmeStyle.
 * @param {string}   props.schermo  Schermo su cui si sta lavorando.
 * @return {Element} Il pannello.
 */
export default function PannelloDimensioni( { style, onChange, schermo } ) {
	return (
		<PanelBody title={ segna( __( 'Dimensions', 'emme-blocks' ), !! style.size ) } initialOpen={ false }>
			{ CAMPI.map( ( { percorso, etichetta, aiuto, unita } ) => (
				<ControlloDimensione
					key={ percorso }
					label={ etichetta }
					help={ aiuto }
					unita={ unita }
					value={ leggi( style, percorso, schermo ) || '' }
					onChange={ ( misura ) => onChange( scrivi( style, percorso, schermo, misura ) ) }
				/>
			) ) }
		</PanelBody>
	);
}
