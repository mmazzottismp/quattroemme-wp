/**
 * Un menu a tendina con le voci divise in gruppi.
 *
 * Esiste per una ragione sola: **il SelectControl di WordPress non sa fare i
 * gruppi.** La sua proprieta' `options` vuole un elenco piatto, e quello che
 * ne fa e' questo (wp-includes/js/dist/components.js, SelectOptions):
 *
 *     options.map( ( { id, label, value, ...resto } ) =>
 *         <option value={ value } { ...resto }>{ label }</option> )
 *
 * Non c'e' nessun `optgroup`, da nessuna parte. Passandogli una voce fatta
 * come `{ label: 'Scelte', options: [ ... ] }` non si ottiene un gruppo: si
 * ottiene **una riga sola**, scritta «Scelte», senza valore. E una `<option>`
 * senza valore, quando la si sceglie, restituisce il proprio testo. Il menu
 * dei tipi di campo ha funzionato cosi' fino all'11/11/2026: tre righe
 * selezionabili - «Written answers», «Pick from a list», «Special» - e
 * sceglierne una scriveva nel blocco un tipo che non esiste, che il sito poi
 * trattava come testo semplice. Da fuori sembrava che il menu non facesse
 * niente.
 *
 * La strada buona c'e' ed e' dichiarata: lo stesso componente accetta dei
 * **figli**, e quando ci sono usa quelli al posto di `options`. Quindi i
 * gruppi si scrivono a mano, con gli `optgroup` veri dell'HTML.
 *
 * L'elenco in ingresso resta quello di sempre, cosi' le librerie non cambiano
 * forma: una voce con dentro `options` diventa un gruppo, una voce semplice
 * resta una riga.
 */

import { SelectControl } from '@wordpress/components';

/**
 * @param {Object} props         Le stesse proprieta' di SelectControl.
 * @param {Array}  props.options Le voci, con o senza gruppi.
 * @return {Element} Il menu.
 */
export default function SelettoreRaggruppato( { options = [], ...resto } ) {
	return (
		<SelectControl { ...resto }>
			{ options.map( ( voce, posto ) =>
				Array.isArray( voce.options ) ? (
					<optgroup key={ `gruppo-${ posto }` } label={ voce.label }>
						{ voce.options.map( ( scelta ) => (
							<option
								key={ scelta.value }
								value={ scelta.value }
								disabled={ scelta.disabled }
							>
								{ scelta.label }
							</option>
						) ) }
					</optgroup>
				) : (
					<option key={ voce.value } value={ voce.value } disabled={ voce.disabled }>
						{ voce.label }
					</option>
				)
			) }
		</SelectControl>
	);
}
