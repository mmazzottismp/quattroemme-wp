/**
 * Registrazione dell'icona quattroemme.
 */

import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Blocco dinamico: il disegno lo scrive render.php leggendo la libreria.
	 * Cosi' se un giorno si corregge un'icona, le pagine gia' scritte prendono
	 * il disegno nuovo senza doverle riaprire.
	 *
	 * @return {null} Niente.
	 */
	save() {
		return null;
	},
} );
