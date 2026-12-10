/**
 * Il selettore di icone.
 *
 * Mostra un pulsante con l'icona scelta; cliccandolo si apre l'elenco, diviso
 * per gruppi, con una casella di ricerca in cima. La ricerca ignora accenti e
 * maiuscole, e guarda sia il nome dell'icona sia il nome del gruppo: scrivendo
 * "contatti" escono tutte quelle di quel gruppo.
 *
 * Lo si e' scritto come componente a se' perche' lo useranno anche gli altri
 * blocchi con un'icona dentro.
 */

import { BaseControl, Button, Dropdown, SearchControl } from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import { useMemo, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import Icona from './Icona';
import { cercaIcone, nomeIcona, perGruppo } from '../lib/icone';
import './selettore-icona.scss';

/**
 * @param {Object}   props            Proprieta.
 * @param {string}   props.valore     Nome breve dell'icona scelta, oppure stringa vuota.
 * @param {Function} props.onChange   Chiamata con il nuovo nome breve.
 * @param {string}   [props.etichetta] Etichetta sopra il selettore.
 * @param {string}   [props.aiuto]    Riga di spiegazione sotto.
 * @return {Element} Il selettore.
 */
export default function SelettoreIcona( { valore, onChange, etichetta, aiuto } ) {
	const idControllo = useInstanceId( SelettoreIcona, 'emme-selettore-icona' );

	return (
		<BaseControl
			__nextHasNoMarginBottom
			id={ idControllo }
			label={ etichetta || __( 'Icon', 'emme-blocks' ) }
			help={ aiuto }
		>
			<div className="emme-selettore">
				<Dropdown
					popoverProps={ { placement: 'left-start', offset: 12 } }
					renderToggle={ ( { isOpen, onToggle } ) => (
						<Button
							__next40pxDefaultSize
							variant="secondary"
							className="emme-selettore__apri"
							id={ idControllo }
							onClick={ onToggle }
							aria-expanded={ isOpen }
						>
							{ valore ? <Icona slug={ valore } /> : null }
							<span className={ valore ? '' : 'emme-selettore__vuoto' }>
								{ valore
									? nomeIcona( valore ) || valore
									: __( 'No icon', 'emme-blocks' ) }
							</span>
						</Button>
					) }
					renderContent={ ( { onClose } ) => (
						<ElencoIcone
							valore={ valore }
							onScegli={ ( slug ) => {
								onChange( slug );
								onClose();
							} }
						/>
					) }
				/>

				{ valore && (
					<Button
						__next40pxDefaultSize
						variant="tertiary"
						isDestructive
						onClick={ () => onChange( '' ) }
					>
						{ __( 'Remove', 'emme-blocks' ) }
					</Button>
				) }
			</div>
		</BaseControl>
	);
}

/**
 * Il contenuto dell'elenco che si apre.
 *
 * @param {Object}   props          Proprieta.
 * @param {string}   props.valore   Icona scelta.
 * @param {Function} props.onScegli Chiamata con il nome breve scelto.
 * @return {Element} L'elenco.
 */
function ElencoIcone( { valore, onScegli } ) {
	const [ ricerca, setRicerca ] = useState( '' );

	// Il raggruppamento si rifa' solo quando cambia quello che e' stato scritto.
	const gruppi = useMemo( () => perGruppo( cercaIcone( ricerca ) ), [ ricerca ] );

	return (
		<div className="emme-elenco-icone">
			<SearchControl
				__nextHasNoMarginBottom
				value={ ricerca }
				onChange={ setRicerca }
				placeholder={ __( 'Search: phone, award, home...', 'emme-blocks' ) }
			/>

			{ gruppi.length === 0 && (
				<p className="emme-elenco-icone__niente">
					{ __( 'No icon with this name.', 'emme-blocks' ) }
				</p>
			) }

			{ gruppi.map( ( gruppo ) => (
				<div key={ gruppo.chiave }>
					<p className="emme-elenco-icone__gruppo">{ gruppo.etichetta }</p>

					<div className="emme-elenco-icone__griglia">
						{ gruppo.icone.map( ( icona ) => (
							<Button
								key={ icona.slug }
								className={ `emme-elenco-icone__voce${
									icona.slug === valore ? ' is-scelta' : ''
								}` }
								label={ nomeIcona( icona.slug ) }
								showTooltip
								onClick={ () => onScegli( icona.slug ) }
							>
								<Icona slug={ icona.slug } />
							</Button>
						) ) }
					</div>
				</div>
			) ) }
		</div>
	);
}
