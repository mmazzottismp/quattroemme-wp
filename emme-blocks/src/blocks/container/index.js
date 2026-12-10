/**
 * Registrazione del contenitore quattroemme.
 */

import { registerBlockType } from '@wordpress/blocks';
import { InnerBlocks } from '@wordpress/block-editor';

import metadata from './block.json';
import Edit from './edit';
import './style.scss';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Il blocco e' dinamico: l'HTML del contenitore lo costruisce render.php a
	 * ogni visita. Nella pagina si salva soltanto il contenuto interno, cioe' i
	 * blocchi annidati, che restano leggibili anche senza il plugin.
	 *
	 * @return {Element} Solo il contenuto interno.
	 */
	save() {
		return <InnerBlocks.Content />;
	},
} );
