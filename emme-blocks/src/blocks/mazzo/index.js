/**
 * Registrazione del mazzo di carte quattroemme.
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
	 * Blocco dinamico, ma con dei blocchi dentro: il contenuto interno si
	 * salva. Restituire niente vorrebbe dire perdere le carte, come e'
	 * successo al modulo di contatto l'11/11/2026.
	 *
	 * @return {Element} Solo il contenuto interno.
	 */
	save() {
		return <InnerBlocks.Content />;
	},
} );
