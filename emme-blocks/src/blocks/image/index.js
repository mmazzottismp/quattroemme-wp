/**
 * Registrazione dell'immagine quattroemme.
 */

import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Il blocco e' dinamico: il tag dell'immagine lo costruisce render.php a
	 * ogni visita, chiedendo a WordPress le misure giuste. Cosi' se un giorno
	 * si rigenerano le miniature, le pagine gia' scritte ne approfittano da
	 * sole, senza doverle riaprire.
	 *
	 * @return {null} Niente.
	 */
	save() {
		return null;
	},
} );
