/**
 * Registrazione del titolo dell'articolo.
 */

import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Blocco dinamico: il titolo lo legge render.php dall'articolo in corso.
	 * Non si salva niente nel contenuto, se no un titolo cambiato dopo
	 * resterebbe quello vecchio nelle pagine gia' scritte.
	 *
	 * @return {null} Niente.
	 */
	save() {
		return null;
	},
} );
