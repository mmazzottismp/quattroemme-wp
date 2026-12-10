/**
 * Scelta di un colore: TUTTI i colori del sito, divisi per provenienza.
 *
 * COSA SI SALVA
 *
 * Se si sceglie un colore della tavolozza si salva il **riferimento** al
 * preset (`var:preset|color|primary`), non il valore. Cosi' cambiando la
 * variante di stile cambiano anche le pagine gia' fatte. Un colore scelto a
 * mano resta invece quello per sempre: e' legittimo, ma e' l'eccezione.
 *
 * PERCHE' TRE ELENCHI E NON UNO
 *
 * I colori di un sito arrivano da tre parti: quelli del **tema**, quelli
 * **predefiniti di WordPress** (che il nostro tema spegne) e quelli
 * **personalizzati**, aggiunti dagli Stili di quel sito.
 *
 * Fino al 12/11/2026 li mescolavamo in un elenco solo, schiacciandoli per
 * nome interno. Sembrava ordinato e invece faceva sparire roba: sul sito
 * di un sito vero i dieci colori personalizzati portavano gli stessi nomi
 * interni dei sette del tema, quindi li coprivano tutti e sette. Manuel:
 * «vedo i pallini personalizzati, non vedo quelli con il nome Testo,
 * Accento... come dire che o gli uni o gli altri non servono».
 *
 * Aveva ragione, e la regola e' la sua: **nelle tavolozze dentro a una
 * pagina si devono vedere tutti i colori del sito** - quelli del tema, anche
 * se modificati, e quelli aggiunti a mano.
 *
 * Si leggono uno per uno, con i percorsi per provenienza. Non e' una
 * scorciatoia nostra: e' quello che fa WordPress in persona, in
 * `block-editor` (`withColorContext`):
 *
 *     let [ r, n, i ] = useSettings(
 *         'color.palette.custom', 'color.palette.theme', 'color.palette.default'
 *     );
 *
 * I predefiniti si mostrano solo se il tema non li ha spenti, che e' la
 * stessa condizione che usa il core (`color.defaultPalette`).
 *
 * DUE PALLINI ACCESI INSIEME NON SONO UN DIFETTO
 *
 * `ColorPalette` accende un pallino confrontando il **valore**, non il nome:
 * due colori con nomi diversi e lo stesso valore si accendono tutti e due.
 * Manuel, 12/11/2026: «ho scelto un colore dai predefiniti (Accento), ma ha
 * selezionato anche corallo». Sul suo sito il ruolo del tema «Secondo
 * accento» e il personalizzato «corallo» valgono la stessa cosa.
 *
 * Quello che **era** un difetto, e stava qui, e' cosa si salvava: risalivamo
 * al nome partendo dal valore, e con un doppione risalivamo a quello
 * sbagliato. Adesso il nome arriva da WordPress insieme al clic. Vedi
 * `riferimentoColore` in lib/preset.js.
 */

import { useSettings } from '@wordpress/block-editor';
import { BaseControl, ColorPalette } from '@wordpress/components';
import { useInstanceId } from '@wordpress/compose';
import { __ } from '@wordpress/i18n';

import { normalizzaPreset, riferimentoColore } from '../lib/preset';

const PREFISSO = 'var:preset|color|';

/**
 * @param {Object}   props          Proprieta.
 * @param {string}   props.label    Etichetta del controllo.
 * @param {string}   props.value    Valore attuale.
 * @param {Function} props.onChange Chiamata al cambio.
 * @param {string}   [props.help]   Testo di aiuto.
 * @return {Element} Il controllo.
 */
export default function ControlloColore( { label, value, onChange, help } ) {
	const [ tema, predefiniti, personalizzati, mostraPredefiniti, tutta ] = useSettings(
		'color.palette.theme',
		'color.palette.default',
		'color.palette.custom',
		'color.defaultPalette',
		'color.palette'
	);

	const id = useInstanceId( ControlloColore, 'emme-colore' );

	/*
	 * I gruppi, nell'ordine in cui li mette WordPress: prima il tema, poi i
	 * predefiniti, poi quelli aggiunti a mano. I vuoti non si mostrano,
	 * perche' un'intestazione senza pallini sotto e' solo rumore.
	 */
	const gruppi = [
		{ name: __( 'Theme', 'emme-blocks' ), colors: tema },
		...( false === mostraPredefiniti
			? []
			: [ { name: __( 'Default', 'emme-blocks' ), colors: predefiniti } ] ),
		{ name: __( 'Custom', 'emme-blocks' ), colors: personalizzati },
	].filter( ( gruppo ) => Array.isArray( gruppo.colors ) && gruppo.colors.length );

	/*
	 * Il ripiego, se i percorsi per provenienza non dessero niente: l'elenco
	 * unico di prima. Meglio una tavolozza schiacciata che una vuota.
	 */
	const perNome = gruppi.length
		? gruppi.flatMap( ( gruppo ) => gruppo.colors )
		: normalizzaPreset( tutta );

	const colori = gruppi.length ? gruppi : perNome;

	// Dal valore salvato al colore da mostrare acceso nella tavolozza.
	const slug =
		typeof value === 'string' && value.startsWith( PREFISSO ) ? value.slice( PREFISSO.length ) : null;

	/*
	 * Un nome interno puo' comparire DUE VOLTE - una nel tema e una fra i
	 * personalizzati - e in pagina vince il personalizzato. Quindi si cerca
	 * dal fondo: l'ultimo che porta quel nome e' quello che il sito usa
	 * davvero, ed e' quello da far vedere acceso.
	 */
	const ultimoCon = ( prova ) => {
		for ( let i = perNome.length - 1; i >= 0; i-- ) {
			if ( prova( perNome[ i ] ) ) {
				return perNome[ i ];
			}
		}

		return undefined;
	};

	const acceso = slug
		? ultimoCon( ( colore ) => colore.slug === slug )?.color
		: value || undefined;

	return (
		<BaseControl __nextHasNoMarginBottom id={ id } label={ label } help={ help }>
			<ColorPalette
				colors={ colori }
				value={ acceso }
				clearable
				/*
				 * I tre argomenti sono quelli che passa WordPress: il valore,
				 * l'indice del gruppo, e **il nome interno del colore
				 * cliccato**. Il terzo e' quello che conta: senza, lo stesso
				 * colore presente due volte nella tavolozza - una come ruolo
				 * del tema, una fra i personalizzati - non si saprebbe quale
				 * dei due e' stato toccato. Vedi `riferimentoColore`.
				 */
				onChange={ ( scelto, indice, proposto ) => {
					onChange( scelto ? riferimentoColore( scelto, proposto, perNome ) : '' );
				} }
			/>
		</BaseControl>
	);
}
