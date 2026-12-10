/**
 * Il pannello dove si riempiono i campi personalizzati di un articolo.
 *
 * DOVE SI VEDE: aprendo un articolo, nella colonna di destra, scheda
 * «Articolo», un riquadro che si chiama «Campi quattroemme». C'e' solo se
 * qualche campo e' stato definito in «quattroemme > Campi» per quel tipo di
 * contenuto - se non c'e', non e' rotto: non ci sono campi.
 *
 * PERCHE' NON SI USA LA CASELLA DI WORDPRESS.
 *
 * WordPress una schermata per i campi personalizzati ce l'ha gia', ed e'
 * nascosta dietro a Preferenze > Pannelli. E' una tabella di coppie
 * nome/valore: niente etichette, niente aiuto, nessun controllo su cosa si
 * scrive, e il nome del campo da ribattere a memoria ogni volta. Scrivere
 * «luogo» una volta e «Luogo» un'altra fa due campi diversi, e la scheda
 * resta mezza vuota senza nessun errore.
 *
 * Qui i campi hanno il nome che gli ha dato chi li ha definiti, il tipo
 * giusto di casella, e il nome tecnico non si digita mai.
 *
 * LE API SONO QUELLE STABILI. `PluginDocumentSettingPanel` sta in
 * `@wordpress/editor` dalla 6.6 - prima stava in `@wordpress/edit-post`, da
 * dove e' stato deprecato proprio nella 6.6 - e il plugin dichiara 6.6 come
 * versione minima. `useEntityProp` e' la porta con cui l'editor legge e
 * scrive i dati dell'articolo in corso: scrivendo li' dentro, il salvataggio
 * lo fa WordPress insieme al resto, e il pulsante «Aggiorna» si accende da
 * solo.
 */

import { registerPlugin } from '@wordpress/plugins';
import { PluginDocumentSettingPanel, store as editorStore } from '@wordpress/editor';
import { useSelect } from '@wordpress/data';
import { useEntityProp } from '@wordpress/core-data';
import {
	TextControl,
	TextareaControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Le definizioni, messe li' dal PHP che accoda questo script.
 *
 * Si legge con prudenza: se per qualunque motivo non ci fosse, il pannello
 * non si disegna invece di far saltare l'editor.
 *
 * @return {Array<Object>} I campi definiti sul sito.
 */
function definizioni() {
	const dal = typeof window !== 'undefined' ? window.emmeCampi : null;

	return Array.isArray( dal ) ? dal : [];
}

/**
 * Una casella, del tipo che la definizione dichiara.
 *
 * @param {Object}   props        Proprieta.
 * @param {Object}   props.campo  La definizione del campo.
 * @param {*}        props.valore Il valore attuale.
 * @param {Function} props.cambia Chiamata con il valore nuovo.
 * @return {Element} La casella.
 */
function Casella( { campo, valore, cambia } ) {
	const comuni = {
		label: campo.nome,
		help: campo.aiuto || undefined,
		__nextHasNoMarginBottom: true,
	};

	if ( 'sino' === campo.tipo ) {
		return (
			<ToggleControl
				{ ...comuni }
				checked={ !! valore }
				onChange={ cambia }
			/>
		);
	}

	if ( 'scelta' === campo.tipo ) {
		return (
			<SelectControl
				{ ...comuni }
				__next40pxDefaultSize
				value={ valore ?? '' }
				options={ [
					{ value: '', label: __( '— none —', 'emme-blocks' ) },
					...( campo.opzioni || [] ).map( ( una ) => ( {
						value: una,
						label: una,
					} ) ),
				] }
				onChange={ cambia }
			/>
		);
	}

	if ( 'testolungo' === campo.tipo ) {
		return (
			<TextareaControl
				{ ...comuni }
				value={ valore ?? '' }
				onChange={ cambia }
			/>
		);
	}

	/*
	 * IL RESTO SONO CASELLE DI TESTO, con il tipo giusto.
	 *
	 * `date` e `url` non sono un vezzo: su un telefono cambiano la tastiera
	 * che si apre, e `date` porta con se' il calendario del browser, che
	 * scrive sempre nella forma `AAAA-MM-GG` - quella che il PHP accetta.
	 * Scritta a mano, «03/04» sarebbe il 3 aprile per noi e il 4 marzo per
	 * un americano.
	 */
	const html = {
		numero: 'number',
		data: 'date',
		url: 'url',
	}[ campo.tipo ] || 'text';

	return (
		<TextControl
			{ ...comuni }
			__next40pxDefaultSize
			type={ html }
			value={ valore ?? '' }
			onChange={ ( nuovo ) =>
				cambia( 'number' === html && '' !== nuovo ? Number( nuovo ) : nuovo )
			}
		/>
	);
}

/**
 * Il riquadro nella colonna di destra.
 *
 * @return {Element|null} Il pannello, o niente se qui non c'e' da riempire.
 */
function PannelloCampi() {
	const tipoPost = useSelect(
		( select ) => select( editorStore ).getCurrentPostType(),
		[]
	);

	/*
	 * I GANCI SI CHIAMANO SEMPRE, anche quando non servono.
	 *
	 * Uscire prima con un `return null` salterebbe `useEntityProp`, e React
	 * conta i ganci: saltarne uno a un disegno e non all'altro fa saltare
	 * tutto l'editor. Si chiama, e si decide dopo.
	 */
	const [ meta, setMeta ] = useEntityProp( 'postType', tipoPost, 'meta' );

	const miei = definizioni().filter( ( campo ) =>
		( campo.tipiPost || [] ).includes( tipoPost )
	);

	if ( 0 === miei.length || ! meta ) {
		return null;
	}

	return (
		<PluginDocumentSettingPanel
			name="emme-campi"
			title={ __( 'quattroemme fields', 'emme-blocks' ) }
			className="emme-pannello-campi"
		>
			{ miei.map( ( campo ) => (
				<Casella
					key={ campo.chiave }
					campo={ campo }
					valore={ meta[ campo.chiave ] }
					cambia={ ( nuovo ) =>
						setMeta( { ...meta, [ campo.chiave ]: nuovo } )
					}
				/>
			) ) }
		</PluginDocumentSettingPanel>
	);
}

registerPlugin( 'emme-campi', { render: PannelloCampi } );
