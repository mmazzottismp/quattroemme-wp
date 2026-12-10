/**
 * Registrazione della scheda a due facce.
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
	 * Blocco dinamico: l'impalcatura che fa girare la scheda la costruisce
	 * render.php a ogni visita. Nella pagina si salvano solo le due facce,
	 * cioe' due contenitori, che restano leggibili anche senza il plugin.
	 *
	 * @return {Element} Solo il contenuto interno.
	 */
	save() {
		return <InnerBlocks.Content />;
	},
} );
