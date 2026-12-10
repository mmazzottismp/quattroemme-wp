/**
 * Mette insieme i pannelli di emmeStyle.
 *
 * Questo componente si scrive una volta sola e lo useranno tutti i blocchi
 * quattroemme: e' il motivo per cui i blocchi della Fase 2 saranno veloci da
 * fare. Chi aggiunge un pannello lo aggiunge qui, e compare ovunque.
 *
 * Non tutti i pannelli hanno senso su tutti i blocchi: un pulsante non dispone
 * niente al proprio interno, quindi il pannello Disposizione gli mostrerebbe
 * solo comandi che non fanno niente. Per questo un blocco puo' chiedere di
 * saltarne qualcuno, con la proprieta' "escludi".
 *
 * Lo schermo selezionato e' stato dell'interfaccia, non del blocco: non viene
 * salvato nella pagina. Se nell'editor si cambia l'anteprima (desktop, tablet,
 * telefono) il selettore la segue, cosi' si imposta sempre lo schermo che si
 * sta guardando.
 */

import { InspectorControls } from '@wordpress/block-editor';
import { PanelBody } from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import AvvisoContrasto from './AvvisoContrasto';
import SelettoreSchermo from './SelettoreSchermo';
import PannelloLayout from './PannelloLayout';
import PannelloSpaziatura from './PannelloSpaziatura';
import PannelloDimensioni from './PannelloDimensioni';
import PannelloTipografia from './PannelloTipografia';
import PannelloPosizione from './PannelloPosizione';
import PannelloScorrimento from './PannelloScorrimento';
import PannelloSfondo from './PannelloSfondo';
import PannelloFiltri from './PannelloFiltri';
import PannelloBordo from './PannelloBordo';
import PannelloHover from './PannelloHover';
import PannelloVisibilita from './PannelloVisibilita';
import PannelloAnimazione from './PannelloAnimazione';
import { DA_WORDPRESS, SCHERMO_PREDEFINITO } from '../lib/schermi';

/**
 * I pannelli, nell'ordine in cui compaiono.
 *
 * Prima quelli che cambiano per schermo, poi quelli che valgono ovunque.
 * La chiave e' il nome con cui un blocco puo' chiedere di saltarlo.
 *
 * Oltre alle chiavi dei pannelli, «escludi» accetta due chiavi che non
 * tolgono un pannello ma una sua **parte**, e sono li' per la stessa ragione:
 * un comando si mostra solo dove qualcuno lo onora.
 *
 * - **`sfondo-animato`**: la tela disegnata dalla scheda grafica. La sanno
 *   mettere in pagina solo il contenitore e il modulo. Fino all'11/11/2026 il
 *   comando compariva su sette blocchi e ne funzionava uno: sceglierlo su un
 *   campo scriveva l'impostazione e non succedeva niente.
 * - **`velo`**: il rettangolo di colore fra lo sfondo e il contenuto. Stessa
 *   storia, scoperta il giorno dopo: l'impalcatura che lo tiene in posizione
 *   ce l'aveva solo il contenitore, e il comando compariva ovunque ci fosse
 *   una fotografia di sfondo.
 * - **`margine`**: lo spazio esterno, dentro al pannello Spaziatura. Lo
 *   toglie la carta del mazzo, dove il margine non e' libero: e' lo spazio
 *   che il mazzo tiene da parte per quando le carte si apriranno, e chi lo
 *   cambiasse farebbe sporgere le carte sopra a quello che sta attorno al
 *   blocco.
 */
const PANNELLI = [
	{ chiave: 'layout', componente: PannelloLayout, perSchermo: true },
	{ chiave: 'spaziatura', componente: PannelloSpaziatura, perSchermo: true },
	{ chiave: 'dimensioni', componente: PannelloDimensioni, perSchermo: true },
	{ chiave: 'tipografia', componente: PannelloTipografia, perSchermo: true },
	{ chiave: 'posizione', componente: PannelloPosizione, perSchermo: true },
	{ chiave: 'scorrimento', componente: PannelloScorrimento, perSchermo: true },
	{ chiave: 'sfondo', componente: PannelloSfondo, perSchermo: false },
	{ chiave: 'filtri', componente: PannelloFiltri, perSchermo: false },
	{ chiave: 'bordo', componente: PannelloBordo, perSchermo: false },
	{ chiave: 'hover', componente: PannelloHover, perSchermo: false },
	{ chiave: 'visibilita', componente: PannelloVisibilita, perSchermo: false },
	{ chiave: 'animazione', componente: PannelloAnimazione, perSchermo: false },
];

/**
 * Mette i pannelli in fila, togliendo quelli esclusi e infilando quelli che
 * un blocco si porta da solo.
 *
 * Un pannello aggiuntivo dichiara { chiave, componente, perSchermo, dopo }:
 * "dopo" e' la chiave del pannello dietro al quale va messo, cosi' finisce
 * vicino a quelli che gli somigliano invece che in fondo. Senza "dopo", o con
 * un nome che non esiste, va in coda.
 *
 * @param {Array} escludi    Chiavi da non mostrare.
 * @param {Array} aggiuntivi Pannelli portati dal blocco.
 * @return {Array} I pannelli da disegnare, nell'ordine giusto.
 */
function componiPannelli( escludi, aggiuntivi ) {
	const parti = {
		sfondo: {
			'sfondo-animato': { sfondoAnimato: false },
			velo: { mostraVelo: false },
		},
		spaziatura: {
			margine: { mostraMargine: false },
		},
	};

	const elenco = PANNELLI.filter( ( { chiave } ) => ! escludi.includes( chiave ) ).map( ( pannello ) => {
		const suoi = parti[ pannello.chiave ];

		if ( ! suoi ) {
			return pannello;
		}

		const aggiunte = Object.entries( suoi )
			.filter( ( [ chiave ] ) => escludi.includes( chiave ) )
			.map( ( [ , props ] ) => props );

		if ( ! aggiunte.length ) {
			return pannello;
		}

		return {
			...pannello,
			props: Object.assign( {}, pannello.props || {}, ...aggiunte ),
		};
	} );

	for ( const pannello of aggiuntivi ) {
		const posizione = elenco.findIndex( ( { chiave } ) => chiave === pannello.dopo );

		if ( posizione === -1 ) {
			elenco.push( pannello );
		} else {
			elenco.splice( posizione + 1, 0, pannello );
		}
	}

	return elenco;
}

/**
 * @param {Object}   props              Proprieta.
 * @param {Object}   props.style        Contenuto di emmeStyle.
 * @param {Function} props.onChange     Chiamata con il nuovo emmeStyle.
 * @param {Array}    [props.escludi]    Chiavi dei pannelli da non mostrare.
 * @param {Array}    [props.aggiuntivi] Pannelli che valgono solo per questo blocco.
 * @return {Element} I pannelli nella colonna di destra.
 */
export default function ControlliEmmeStyle( { style, onChange, escludi = [], aggiuntivi = [] } ) {
	const [ schermo, setSchermo ] = useState( SCHERMO_PREDEFINITO );

	// Lo schermo dell'anteprima dell'editor, se l'editor lo espone. Il punto
	// interrogativo serve perche' nell'editor del sito (Aspetto > Editor) il
	// deposito "core/editor" puo' non esserci.
	const schermoEditor = useSelect(
		( select ) => select( 'core/editor' )?.getDeviceType?.(),
		[]
	);

	useEffect( () => {
		const tradotto = DA_WORDPRESS[ schermoEditor ];

		if ( tradotto ) {
			setSchermo( tradotto );
		}
	}, [ schermoEditor ] );

	const mostrati = componiPannelli( escludi, aggiuntivi );

	// Il selettore dello schermo serve solo se e' rimasto almeno un pannello
	// che cambia da uno schermo all'altro.
	const serveSelettore = mostrati.some( ( { perSchermo } ) => perSchermo );

	return (
		<InspectorControls>
			{ /*
			 * In cima a tutto, prima dei pannelli: un avviso che compare solo
			 * quando serve dev'essere il primo che si vede, altrimenti resta
			 * chiuso dentro un pannello e non lo legge nessuno.
			 */ }
			<AvvisoContrasto style={ style } />

			{ serveSelettore && (
				<PanelBody title={ __( 'quattroemme appearance', 'emme-blocks' ) } initialOpen={ true }>
					<SelettoreSchermo schermo={ schermo } onChange={ setSchermo } />
				</PanelBody>
			) }

			{ mostrati.map( ( { chiave, componente: Pannello, perSchermo, props } ) => (
				<Pannello
					key={ chiave }
					style={ style }
					onChange={ onChange }
					{ ...( perSchermo ? { schermo } : {} ) }
					{ ...( props || {} ) }
				/>
			) ) }
		</InspectorControls>
	);
}
