/**
 * Registrazione del titolo quattroemme.
 */

import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Blocco dinamico: il titolo lo scrive `render.php`.
	 *
	 * Niente contenuto interno, quindi `null` e' giusto: il testo viaggia in
	 * un attributo, non in un blocco figlio. Se un giorno il titolo dovesse
	 * contenere altri blocchi, questa riga andrebbe cambiata in
	 * `<InnerBlocks.Content />` - vedi la prova in tests/prove-blocchi.php.
	 *
	 * @return {null} Niente.
	 */
	save() {
		return null;
	},
} );
