/**
 * Il selettore desktop / tablet / telefono.
 *
 * Sta in cima ai pannelli e decide su quale schermo si sta lavorando: tutti i
 * controlli responsive scrivono sullo schermo selezionato qui. E' lo stesso
 * meccanismo dei page builder che Manuel gia' usa.
 */

/*
 * NIENTE `ButtonGroup`, dal 22/11/2026.
 *
 * WordPress l'ha dichiarato superato nella 6.8 e indica come sostituto
 * `__experimentalToggleGroupControl`. Quel sostituto **non si puo' usare**:
 * tutto quello che comincia per `__experimental` puo' cambiare o sparire da
 * una versione all'altra senza preavviso, e questo comando sta in cima a
 * **ogni** pannello di **ogni** blocco. Il giorno che cambiasse, si
 * romperebbero tutti insieme.
 *
 * Guardato cosa faceva `ButtonGroup` davvero, nel sorgente di WordPress:
 * disegna un `<div role="group">` e basta, tutto il resto e' foglio di
 * stile. Quindi si fa qui, e le sei regole stanno in
 * `selettore-schermo.scss`, ricopiate dalle sue.
 *
 * `role="group"` resta e non e' decorativo: e' quello che fa dire a un
 * lettore di schermo che i tre pulsanti sono una scelta sola.
 */

import { Button, BaseControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { SCHERMI } from '../lib/schermi';

import './selettore-schermo.scss';

/**
 * @param {Object}   props          Proprieta.
 * @param {string}   props.schermo  Schermo attualmente selezionato.
 * @param {Function} props.onChange Chiamata quando si cambia schermo.
 * @return {Element} Il selettore.
 */
export default function SelettoreSchermo( { schermo, onChange } ) {
	return (
		<BaseControl
			__nextHasNoMarginBottom
			id="emme-selettore-schermo"
			label={ __( 'You are setting', 'emme-blocks' ) }
			help={ __(
				'Desktop applies everywhere. Tablet and phone only change what you set on them.',
				'emme-blocks'
			) }
		>
			<div role="group" className="emme-selettore-schermo">
				{ SCHERMI.map( ( { chiave, etichetta } ) => (
					<Button
						key={ chiave }
						size="compact"
						variant={ schermo === chiave ? 'primary' : 'secondary' }
						isPressed={ schermo === chiave }
						onClick={ () => onChange( chiave ) }
					>
						{ etichetta }
					</Button>
				) ) }
			</div>
		</BaseControl>
	);
}
