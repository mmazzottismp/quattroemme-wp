/**
 * Registrazione del pulsante quattroemme.
 */

import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Il blocco e' dinamico: l'HTML lo costruisce render.php a ogni visita.
	 * Nella pagina non si salva niente, solo gli attributi nel commento del
	 * blocco.
	 *
	 * @return {null} Niente.
	 */
	save() {
		return null;
	},
} );
