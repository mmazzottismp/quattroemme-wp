/**
 * Un campo del modulo dentro l'editor.
 *
 * Si vede com'e' fatto, ma **spento**: niente si puo' scrivere dentro. Un
 * campo compilabile nell'editor farebbe credere che quello che si scrive
 * resti da qualche parte, e invece non resta da nessuna.
 */

import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	TextareaControl,
	ToggleControl,
	Notice,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from '../../controls/AiutoInfo';
import ControlliEmmeStyle from '../../controls/ControlliEmmeStyle';
import SelettoreRaggruppato from '../../controls/SelettoreRaggruppato';
import { foglioBlocco } from '../../lib/css';
import { breakpoints } from '../../lib/breakpoints';
import { useEmmeId } from '../../lib/useEmmeId';
import {
	opzioniTipo,
	opzioniAutocompletamento,
	formaTipo,
	haOpzioni,
	haSegnaposto,
	chiaveDa,
	notaTipo,
} from '../../lib/campi';
import { classiCampo } from './comune';

/**
 * Le voci di un campo a scelta, una per riga.
 *
 * NON si chiama `righe`: c'e' un attributo che si chiama cosi' - quante righe
 * e' alto un messaggio - e dentro ai componenti lo copriva. Da li' in poi
 * `righe( opzioni )` voleva dire `6( opzioni )`, e il blocco non si disegnava
 * piu': nell'editor compariva «This block has encountered an error».
 *
 * @param {string} testo Il contenuto della casella.
 * @return {string[]} Le voci, senza righe vuote.
 */
function vociDa( testo ) {
	return String( testo || '' )
		.split( /\r\n|\r|\n/ )
		.map( ( voce ) => voce.trim() )
		.filter( Boolean );
}

/**
 * L'anteprima del comando, spenta.
 *
 * @param {Object} props           Proprieta.
 * @param {Object} props.attributi Gli attributi del campo.
 * @return {Element} L'anteprima.
 */
function Anteprima( { attributi } ) {
	const { tipo, segnaposto, opzioni, etichetta, righe } = attributi;
	const forma = formaTipo( tipo );
	const voci = vociDa( opzioni );

	if ( 'textarea' === forma.elemento ) {
		return (
			<textarea
				className="emme-campo__comando emme-campo__comando--testo"
				rows={ righe || 6 }
				placeholder={ segnaposto }
				disabled
			/>
		);
	}

	if ( 'select' === forma.elemento ) {
		return (
			<select className="emme-campo__comando emme-campo__comando--tendina" disabled>
				<option>{ segnaposto || __( 'Choose…', 'emme-blocks' ) }</option>
				{ voci.map( ( voce ) => (
					<option key={ voce }>{ voce }</option>
				) ) }
			</select>
		);
	}

	if ( 'radio' === forma.elemento || 'checkbox' === forma.elemento ) {
		if ( ! voci.length ) {
			return (
				<p className="emme-campo__vuoto">
					{ __( 'No choices yet: write them in the panel, one per line.', 'emme-blocks' ) }
				</p>
			);
		}

		return (
			<div className="emme-campo__scelte">
				{ voci.map( ( voce ) => (
					<label className="emme-campo__voce" key={ voce }>
						<input type={ forma.elemento } className="emme-campo__scelta" disabled />
						<span>{ voce }</span>
					</label>
				) ) }
			</div>
		);
	}

	if ( 'consenso' === forma.elemento ) {
		return (
			<label className="emme-campo__voce emme-campo__voce--consenso">
				<input type="checkbox" className="emme-campo__scelta" disabled />
				<span>{ etichetta || __( 'Text of the consent', 'emme-blocks' ) }</span>
			</label>
		);
	}

	return (
		<input
			type={ forma.html || 'text' }
			className="emme-campo__comando"
			placeholder={ segnaposto }
			disabled
		/>
	);
}

/**
 * @param {Object}   props               Proprieta del blocco.
 * @param {Object}   props.attributes    Attributi salvati.
 * @param {Function} props.setAttributes Funzione per salvarli.
 * @param {string}   props.clientId      Identificativo interno del blocco.
 * @param {Object}   props.context       Contesto ereditato dal modulo.
 * @return {Element} Il blocco nell'editor.
 */
export default function Edit( { attributes, setAttributes, clientId, context } ) {
	const {
		emmeId,
		emmeStyle,
		tipo,
		nome,
		etichetta,
		descrizione,
		segnaposto,
		obbligatorio,
		opzioni,
		autocompletamento,
		righe,
	} = attributes;

	useEmmeId( emmeId, clientId, setAttributes );

	const dentroUnModulo = Boolean( context?.[ 'emme/modulo' ] );
	const consenso = 'consenso' === tipo;

	const blockProps = useBlockProps( {
		className: `${ classiCampo( emmeId, tipo ) } emme-campo-editor`,
	} );

	const foglio = emmeId ? foglioBlocco( emmeId, emmeStyle, breakpoints() ) : '';

	/**
	 * Cambia l'etichetta e, finche' nessuno ha toccato il nome, lo tiene
	 * agganciato.
	 *
	 * Il nome e' la colonna con cui il campo finisce nel database e nella
	 * posta: scriverlo a mano e' una seccatura, ma cambiarlo dopo rinomina
	 * una colonna di dati gia' raccolti. Da qui il compromesso: si riempie da
	 * solo finche' combacia, poi smette.
	 *
	 * @param {string} testo La nuova etichetta.
	 */
	const cambiaEtichetta = ( testo ) => {
		const agganciato = ! nome || nome === chiaveDa( etichetta );

		setAttributes( agganciato ? { etichetta: testo, nome: chiaveDa( testo ) } : { etichetta: testo } );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'The question', 'emme-blocks' ) } initialOpen>
					<SelettoreRaggruppato
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'What is being asked', 'emme-blocks' ) }
						help={ notaTipo( tipo ) }
						value={ tipo }
						options={ opzioniTipo() }
						onChange={ ( scelta ) => setAttributes( { tipo: scelta } ) }
					/>

					{ 'input' === formaTipo( tipo ).elemento && (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'The written answers all look the same on the page: one line. What changes is the keyboard a phone shows, what the browser checks before sending, and what the site accepts.',
								'emme-blocks'
							) }
						</Notice>
					) }

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ consenso ? __( 'Text next to the tick', 'emme-blocks' ) : __( 'Label', 'emme-blocks' ) }
						help={
							consenso
								? __(
										'A link is allowed here, written as HTML: it is where the privacy notice goes.',
										'emme-blocks'
								  )
								: __( 'What is written above the field. Keep it short.', 'emme-blocks' )
						}
						value={ etichetta }
						onChange={ cambiaEtichetta }
					/>

					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Required', 'emme-blocks' ) }
						help={ aiuto( __(
							'Marked with an asterisk, and the form will not be sent without it. Ask only for what is really needed: every required field loses someone.',
							'emme-blocks'
						) ) }
						checked={ obbligatorio }
						onChange={ ( acceso ) => setAttributes( { obbligatorio: acceso } ) }
					/>

					{ ! consenso && (
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Explanation below the field', 'emme-blocks' ) }
							value={ descrizione }
							onChange={ ( testo ) => setAttributes( { descrizione: testo } ) }
						/>
					) }

					{ haSegnaposto( tipo ) && (
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'Grey text inside the field', 'emme-blocks' ) }
							help={ aiuto( __(
								'An example, not the label: it disappears as soon as someone types, so what it says is lost.',
								'emme-blocks'
							) ) }
							value={ segnaposto }
							onChange={ ( testo ) => setAttributes( { segnaposto: testo } ) }
						/>
					) }

					{ 'paragrafo' === tipo && (
						<TextControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							type="number"
							min={ 2 }
							max={ 30 }
							label={ __( 'How many lines tall', 'emme-blocks' ) }
							help={ aiuto( __(
								'It can always be dragged longer by whoever is writing. Six lines say «write something», two say «be brief».',
								'emme-blocks'
							) ) }
							value={ String( righe ) }
							onChange={ ( quante ) =>
								setAttributes( { righe: Math.max( 2, Math.min( 30, parseInt( quante, 10 ) || 6 ) ) } )
							}
						/>
					) }

					{ haOpzioni( tipo ) && (
						<TextareaControl
							__nextHasNoMarginBottom
							label={ __( 'The choices, one per line', 'emme-blocks' ) }
							value={ opzioni }
							onChange={ ( testo ) => setAttributes( { opzioni: testo } ) }
						/>
					) }
				</PanelBody>

				<PanelBody title={ __( 'How it is filled in', 'emme-blocks' ) } initialOpen={ false }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'What this field asks for', 'emme-blocks' ) }
						help={ aiuto( __(
							'Saying it lets the browser offer what it already has stored. On a form with name, address and town it turns several boxes into one confirmation.',
							'emme-blocks'
						) ) }
						value={ autocompletamento }
						options={ opzioniAutocompletamento() }
						onChange={ ( scelta ) => setAttributes( { autocompletamento: scelta } ) }
					/>

					<TextControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Name in the database', 'emme-blocks' ) }
						help={ aiuto( __(
							'The column this field ends up in, in the saved messages and in the CSV. It fills itself in from the label; change it and the old messages keep the old name.',
							'emme-blocks'
						) ) }
						value={ nome }
						onChange={ ( testo ) => setAttributes( { nome: chiaveDa( testo ) } ) }
					/>
				</PanelBody>
			</InspectorControls>

			<ControlliEmmeStyle
				style={ emmeStyle || {} }
				onChange={ ( nuovo ) => setAttributes( { emmeStyle: nuovo } ) }
				escludi={ [ 'hover', 'sfondo-animato', 'velo' ] }
			/>

			{ foglio && <style>{ foglio }</style> }
			<div { ...blockProps }>
				{ ! dentroUnModulo && (
					<Notice status="warning" isDismissible={ false }>
						{ __( 'This field is outside a form, so it will not appear on the site.', 'emme-blocks' ) }
					</Notice>
				) }

				{ ! consenso && etichetta && (
					<span className="emme-campo__etichetta">
						{ etichetta }
						{ obbligatorio && <span className="emme-campo__stella">*</span> }
					</span>
				) }

				{ ! consenso && descrizione && <p className="emme-campo__aiuto">{ descrizione }</p> }

				<Anteprima attributi={ attributes } />
			</div>
		</>
	);
}
