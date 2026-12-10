/**
 * Registrazione dell'elenco di contenuti.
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
	 * Blocco dinamico CHE ANNIDA, quindi save() non puo' restituire null.
	 *
	 * Il contenuto interno - la scheda che si ripete - lo salva save() e
	 * nient'altro. Senza, WordPress scrive il blocco come autochiudente, la
	 * scheda non arriva mai nel database, e l'elenco esce vuoto senza nessun
	 * errore. Lezione gia' pagata una volta, l'11/11/2026, sul modulo.
	 *
	 * @return {Element} Il contenuto interno.
	 */
	save() {
		return <InnerBlocks.Content />;
	},
} );
