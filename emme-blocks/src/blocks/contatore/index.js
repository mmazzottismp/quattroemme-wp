/**
 * Registrazione del contatore quattroemme.
 */

import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Blocco dinamico senza blocchi dentro: il sito lo ridisegna ogni volta,
	 * e non c'e' niente da salvare nel contenuto della pagina.
	 *
	 * @return {null} Niente.
	 */
	save() {
		return null;
	},
} );
