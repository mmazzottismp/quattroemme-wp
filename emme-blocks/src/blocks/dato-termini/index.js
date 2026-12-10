/**
 * Registrazione di le categorie o le etichette dell articolo in corso.
 */

import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Blocco dinamico: il contenuto lo legge render.php dall articolo in
	 * corso. Non si salva niente nella pagina, se no un articolo cambiato
	 * dopo resterebbe quello vecchio dove era gia stato inserito.
	 *
	 * @return {null} Niente.
	 */
	save() {
		return null;
	},
} );
