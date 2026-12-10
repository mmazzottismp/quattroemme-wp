/**
 * Registrazione di una carta del mazzo quattroemme.
 */

import { registerBlockType } from '@wordpress/blocks';
import { InnerBlocks } from '@wordpress/block-editor';

import metadata from './block.json';
import Edit from './edit';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * Blocco dinamico con dei blocchi dentro: il contenuto interno si salva.
	 *
	 * @return {Element} Solo il contenuto interno.
	 */
	save() {
		return <InnerBlocks.Content />;
	},
} );
