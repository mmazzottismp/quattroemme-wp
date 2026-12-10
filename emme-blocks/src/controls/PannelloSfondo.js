/**
 * Pannello Sfondo: colore, immagine, velo colorato e sfondo animato.
 *
 * Non e' responsive, per scelta dichiarata nello schema: un'immagine diversa
 * sul telefono si ottiene, quando serve davvero, con due contenitori e la
 * visibilita. Tenere lo sfondo semplice evita che ogni sezione diventi tre
 * sezioni da mantenere.
 *
 * Lo sfondo animato non e' un'immagine ne' un video: e' una formula che la
 * scheda grafica esegue punto per punto. Pesa pochi chilobyte e non cresce se
 * il contenitore e' grande. Nell'editor si vede la sfumatura FERMA, con gli
 * stessi colori: il movimento si guarda sul sito.
 */

import { MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { PanelBody, Button, SelectControl, RangeControl, Notice } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { aiuto } from './AiutoInfo';
import ControlloColore from './ControlloColore';
import SelettoreRaggruppato from './SelettoreRaggruppato';
import { opzioniSfondo, notaSfondo, sfondoHaMisura } from '../lib/sfondi';
import { leggi, scrivi } from '../lib/valori';
import { segna } from '../lib/titolo';

// I colori di partenza vengono dalla tavolozza del tema, non scritti a mano:
// cosi' lo sfondo e' gia' intonato appena lo si accende, e cambia da solo
// passando a un'altra variante di stile.
const COLORI_DI_PARTENZA = {
	colore1: 'var:preset|color|base-2',
	colore2: 'var:preset|color|primary',
	colore3: 'var:preset|color|accent',
};

/**
 * @param {Object}   props                 Proprieta.
 * @param {Object}   props.style           Contenuto di emmeStyle.
 * @param {Function} props.onChange        Chiamata con il nuovo emmeStyle.
 * @param {boolean}  [props.sfondoAnimato] Falso nei blocchi che non sanno
 *                                         disegnare la tela: il comando non
 *                                         si mostra proprio. Lo decide
 *                                         ControlliEmmeStyle, con la chiave
 *                                         «sfondo-animato» fra le esclusioni.
 * @param {boolean}  [props.mostraVelo]    Falso nei blocchi che non hanno
 *                                         l'impalcatura del velo. Stessa
 *                                         ragione e stesso meccanismo.
 * @return {Element} Il pannello.
 */
export default function PannelloSfondo( { style, onChange, sfondoAnimato = true, mostraVelo = true } ) {
	const imposta = ( percorso, valore ) => onChange( scrivi( style, percorso, null, valore ) );
	const immagine = leggi( style, 'background.image' ) || {};
	const velo = leggi( style, 'background.overlay' ) || {};
	const animato = leggi( style, 'background.animato' ) || {};
	const tipoAnimato = animato.tipo || '';

	return (
		<PanelBody title={ segna( __( 'Background', 'emme-blocks' ), !! style.background ) } initialOpen={ false }>
			<ControlloColore
				label={ __( 'Background colour', 'emme-blocks' ) }
				value={ leggi( style, 'background.color' ) }
				onChange={ ( colore ) => imposta( 'background.color', colore ) }
			/>

			<MediaUploadCheck>
				<MediaUpload
					allowedTypes={ [ 'image' ] }
					value={ immagine.id }
					onSelect={ ( scelta ) =>
						imposta( 'background.image', {
							...immagine,
							id: scelta.id,
							url: scelta.url,
							size: immagine.size || 'cover',
							position: immagine.position || 'center center',
							repeat: immagine.repeat || 'no-repeat',
						} )
					}
					render={ ( { open } ) => (
						<div style={ { marginBottom: '16px' } }>
							<Button variant="secondary" onClick={ open }>
								{ immagine.url
									? __( 'Change background image', 'emme-blocks' )
									: __( 'Choose a background image', 'emme-blocks' ) }
							</Button>

							{ immagine.url && (
								<Button
									variant="link"
									isDestructive
									style={ { marginLeft: '8px' } }
									onClick={ () => imposta( 'background.image', '' ) }
								>
									{ __( 'Remove', 'emme-blocks' ) }
								</Button>
							) }
						</div>
					) }
				/>
			</MediaUploadCheck>

			{ immagine.url && (
				<>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'How it fills', 'emme-blocks' ) }
						value={ immagine.size || 'cover' }
						options={ [
							{ value: 'cover', label: __( 'Fills everything (may crop)', 'emme-blocks' ) },
							{ value: 'contain', label: __( 'Fully visible (may leave gaps)', 'emme-blocks' ) },
							{ value: 'auto', label: __( 'Original size', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => imposta( 'background.image', { ...immagine, size: scelta } ) }
					/>

					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Where it aligns', 'emme-blocks' ) }
						value={ immagine.position || 'center center' }
						options={ [
							{ value: 'center center', label: __( 'Centre', 'emme-blocks' ) },
							{ value: 'top center', label: __( 'Top', 'emme-blocks' ) },
							{ value: 'bottom center', label: __( 'Bottom', 'emme-blocks' ) },
							{ value: 'center left', label: __( 'Left', 'emme-blocks' ) },
							{ value: 'center right', label: __( 'Right', 'emme-blocks' ) },
						] }
						onChange={ ( scelta ) => imposta( 'background.image', { ...immagine, position: scelta } ) }
					/>

				</>
			) }

			{ sfondoAnimato && (
				<>
					<hr />

					<SelettoreRaggruppato
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Animated background', 'emme-blocks' ) }
						help={ aiuto( __(
							'Drawn by the graphics card, it is not an image: it weighs a few kilobytes and does not grow when the container is large.',
							'emme-blocks'
						) ) }
						value={ tipoAnimato }
						options={ opzioniSfondo() }
						onChange={ ( scelta ) => {
							// Spegnendolo si tolgono anche le sue impostazioni: restare
							// con tre colori e una velocita senza sfondo non ha senso.
							if ( scelta === '' ) {
								imposta( 'background.animato', '' );
								return;
							}

							imposta( 'background.animato', {
								...COLORI_DI_PARTENZA,
								...animato,
								tipo: scelta,
							} );
						} }
					/>

					{ !! notaSfondo( tipoAnimato ) && (
						<p className="emme-nota-animazione">{ notaSfondo( tipoAnimato ) }</p>
					) }

					{ !! tipoAnimato && (
						<>
							<ControlloColore
								label={ __( 'First colour', 'emme-blocks' ) }
								value={ animato.colore1 }
								onChange={ ( colore ) => imposta( 'background.animato.colore1', colore ) }
							/>

							<ControlloColore
								label={ __( 'Second colour', 'emme-blocks' ) }
								value={ animato.colore2 }
								onChange={ ( colore ) => imposta( 'background.animato.colore2', colore ) }
							/>

							<ControlloColore
								label={ __( 'Third colour', 'emme-blocks' ) }
								value={ animato.colore3 }
								onChange={ ( colore ) => imposta( 'background.animato.colore3', colore ) }
							/>

							<RangeControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Speed', 'emme-blocks' ) }
								help={ __( '100 is the normal speed.', 'emme-blocks' ) }
								value={ animato.velocita || 100 }
								min={ 10 }
								max={ 300 }
								step={ 10 }
								onChange={ ( quanto ) =>
									imposta( 'background.animato.velocita', quanto === 100 ? '' : quanto )
								}
							/>

							<RangeControl
								__nextHasNoMarginBottom
								__next40pxDefaultSize
								label={ __( 'Intensity', 'emme-blocks' ) }
								help={ aiuto( __(
									'How far the pattern moves away from the still gradient. Low stays discreet, high takes over.',
									'emme-blocks'
								) ) }
								value={ animato.intensita || 100 }
								min={ 10 }
								max={ 200 }
								step={ 10 }
								onChange={ ( quanto ) =>
									imposta( 'background.animato.intensita', quanto === 100 ? '' : quanto )
								}
							/>

							{ /*
							 * COSA FA IL DISEGNO QUANDO IL BLOCCO SI ALZA.
							 *
							 * Manuel, 12/11/2026: «se apro una riga della
							 * fisarmonica e ho lo sfondo 3D, esso zooma. E'
							 * un effetto che forse mi piace, ma credo sia un
							 * bug». Non era un bug - il disegno prende la sua
							 * misura dal riquadro, quindi si stira con lui -
							 * ed e' diventato una scelta.
							 *
							 * Si mostra solo sui disegni che rispondono: le
							 * onde hanno nel fondo una sfumatura dall'alto al
							 * basso, e quella deve coprire il blocco comunque.
							 */ }
							{ sfondoHaMisura( tipoAnimato ) && (
								<SelectControl
									__nextHasNoMarginBottom
									__next40pxDefaultSize
									label={ __( 'When the block gets taller', 'emme-blocks' ) }
									help={ aiuto( [
										__(
											'The first one keeps the drawing stuck to the edges: the block grows and the drawing stretches with it, so it looks like it is zooming. It is how it has always been.',
											'emme-blocks'
										),
										__(
											'The second one gives the drawing a size of its own: the block grows and more of the drawing shows, with the same grain. Two blocks of different heights then look alike.',
											'emme-blocks'
										),
									] ) }
									value={ animato.misura || 'riquadro' }
									options={ [
										{ value: 'riquadro', label: __( 'The drawing stretches with it', 'emme-blocks' ) },
										{ value: 'larghezza', label: __( 'The drawing keeps its size', 'emme-blocks' ) },
									] }
									onChange={ ( scelta ) =>
										imposta(
											'background.animato.misura',
											'riquadro' === scelta ? '' : scelta
										)
									}
								/>
							) }

							<Notice status="info" isDismissible={ false }>
								{ __(
									'Here you see the still gradient: the movement is seen on the site. People who asked their computer to reduce animations will see the still background there too.',
									'emme-blocks'
								) }
							</Notice>
						</>
					) }
				</>
			) }

			{ /*
			 * Il velo vale sia sopra una foto sia sopra uno sfondo animato, ed
			 * e' proprio sull'animato che serve di piu': un disegno che si
			 * muove cambia chiarezza sotto il testo, quindi un contrasto che
			 * va bene in un istante puo' sparire in quello dopo. Finche' questo
			 * comando compariva solo con un'immagine, l'unico rimedio era non
			 * metterci testo sopra.
			 */ }
			{ mostraVelo && ( !! immagine.url || !! tipoAnimato ) && (
				<>
					<hr />

					<ControlloColore
						label={ __( 'Coloured veil over the background', 'emme-blocks' ) }
						help={ aiuto( __(
							'It makes the text stand out. On an animated background it is almost always needed: the pattern moves, and the contrast moves with it.',
							'emme-blocks'
						) ) }
						value={ velo.color }
						onChange={ ( colore ) =>
							imposta( 'background.overlay', colore ? { ...velo, color: colore } : '' )
						}
					/>

					{ velo.color && (
						<RangeControl
							__nextHasNoMarginBottom
							__next40pxDefaultSize
							label={ __( 'How much it covers', 'emme-blocks' ) }
							value={ velo.opacity === undefined ? 0.4 : velo.opacity }
							min={ 0 }
							max={ 1 }
							step={ 0.05 }
							onChange={ ( quanto ) =>
								imposta( 'background.overlay', { ...velo, opacity: quanto } )
							}
						/>
					) }
				</>
			) }
		</PanelBody>
	);
}
