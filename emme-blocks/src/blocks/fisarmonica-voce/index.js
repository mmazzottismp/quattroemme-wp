/**
 * Registrazione di una riga della fisarmonica.
 */

import { registerBlockType } from '@wordpress/blocks';
import { InnerBlocks } from '@wordpress/block-editor';

import metadata from './block.json';
import Edit from './edit';
import './editor.scss';

registerBlockType( metadata.name, {
	edit: Edit,

	/**
	 * La riga ha dei blocchi dentro - la risposta - e vanno salvati.
	 *
	 * @return {Element} Solo il contenuto interno.
	 */
	save() {
		return <InnerBlocks.Content />;
	},
} );
