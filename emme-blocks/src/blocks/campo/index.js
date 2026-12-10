/**
 * Registrazione del campo di un modulo.
 */

import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Blocco dinamico: il campo lo scrive render.php, che e' anche l'unico
	 * che sa con quale nome viaggia e che cosa c'era scritto dentro dopo un
	 * invio andato storto.
	 *
	 * @return {null} Niente.
	 */
	save() {
		return null;
	},
} );
