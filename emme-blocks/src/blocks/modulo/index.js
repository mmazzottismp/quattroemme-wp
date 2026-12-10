/**
 * Registrazione del modulo di contatto.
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
	 * Il blocco e' dinamico — il modulo lo scrive `render.php`, perche' ogni
	 * visita ha bisogno di una chiave di sicurezza e di un orario nuovi — ma
	 * **il contenuto interno si salva**, cioe' i campi.
	 *
	 * `return null` come fanno i blocchi senza contenuto dentro (il pulsante,
	 * l'icona) qui e' un difetto grosso e silenzioso: i campi restano
	 * nell'editor, si vedono nella vista a elenco, e nella pagina non viene
	 * scritto niente. Il modulo esce vuoto, e per giunta cambiare un campo non
	 * «sporca» piu' la pagina, quindi l'editor dice che e' gia' salvata.
	 * Successo l'11/11/2026; una prova ora lo impedisce.
	 *
	 * @return {Element} Solo il contenuto interno.
	 */
	save() {
		return <InnerBlocks.Content />;
	},
} );
