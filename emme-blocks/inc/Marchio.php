<?php
/**
 * Il marchio quattroemme, dove serve dentro a WordPress.
 *
 * UN MARCHIO SOLO, TRE FORME, e non per vezzo: ogni posto ha una misura e
 * delle regole sue.
 *
 * - nel **menu della bacheca** l'icona e' alta 20 px, e a quella misura il
 *   rendering non si legge: il nastro attorno al 4 e il `</>` si impastano.
 *   Misurato il 20/11/2026 sul primo 4M, e di nuovo il 21 e il 22 su questo.
 *   **Ci va lo stesso**, per decisione di Manuel del 22/11: «voglio il mio
 *   logo rimpicciolito in proporzione, pazienza se e' illeggibile, ma voglio
 *   il mio». Il 4M piatto che avevo disegnato per quella misura e' stato
 *   tolto;
 * - in **Bacheca → Aggiornamenti** e nella scheda del plugin l'icona e'
 *   grande 128 o 256 px e sta dentro a un `<img>`: li' va il marchio vero, a
 *   colori, e puo' anche muoversi;
 * - l'**SVG animato** sta sul server degli aggiornamenti, non nel plugin:
 *   e' WordPress a scaricarlo da li', insieme alla notizia che c'e' una
 *   versione nuova.
 *
 * IL MARCHIO NON SI RIDISEGNA, da nessuna parte. Nessuno dei due SVG
 * contiene un disegno: contengono il rendering di Manuel scritto dentro al
 * file, e nell'icona del plugin ci passa sopra un riflesso ritagliato dalla
 * sagoma del marchio stesso. Li compone `marchio/componi-icone.py`. Il
 * primo tentativo - un 4M disegnato a mano, perche' un disegno si anima e
 * una fotografia no - e' stato bocciato il 21/11/2026.
 *
 * Dentro al plugin sta solo `assets/marchio/icona-menu.svg`, che e' l'unico
 * file che il plugin legge davvero. Le icone grandi stanno nel progetto,
 * sotto `marchio/`, e da li' `rilascio/pubblica.ps1` le porta sul server
 * degli aggiornamenti.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

namespace Emme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Da dove si prende il marchio, e in che forma.
 */
final class Marchio {

	/**
	 * La cartella dei file, dentro al plugin.
	 */
	private const CARTELLA = 'assets/marchio/';

	/**
	 * L'icona per il menu della bacheca, pronta da passare a `add_menu_page()`.
	 *
	 * DEVE ESSERE UN `data:image/svg+xml;base64,` E BASTA. Non e' una
	 * preferenza: `wp-admin/menu-header.php` tratta quel prefisso come caso
	 * a se' e lo scrive con `esc_attr()`, mentre qualunque altro valore
	 * passa da `esc_url()`, che butta via i `data:` perche' non sono fra i
	 * protocolli ammessi. Un PNG scritto cosi' sparirebbe senza un errore.
	 *
	 * Per questo l'icona e' un SVG che contiene il rendering vero, e non un
	 * disegno: la fa `marchio/componi-icone.py` e qui si legge e basta.
	 *
	 * WordPress la mette come sfondo a `background-size: 20px auto` e **non
	 * la ricolora**: resta a colori sia da ferma sia sulla pagina aperta.
	 *
	 * @return string L'icona, oppure un dashicon di ripiego se il file manca.
	 */
	public static function per_il_menu(): string {
		$file = EMME_BLOCKS_PATH . self::CARTELLA . 'icona-menu.svg';

		if ( ! is_readable( $file ) ) {
			return 'dashicons-screenoptions';
		}

		return 'data:image/svg+xml;base64,' . base64_encode(
			(string) file_get_contents( $file )
		);
	}

	/**
	 * Le icone del plugin per WordPress, nel formato che si aspetta.
	 *
	 * Vanno nella risposta dell'aggiornamento e nella scheda «Visualizza
	 * dettagli». Le chiavi sono quelle che WordPress legge: `svg` prima di
	 * tutte, poi `2x` e `1x`.
	 *
	 * @param string $base Indirizzo del server degli aggiornamenti, con la barra finale.
	 * @return array<string, string> Le icone.
	 */
	public static function icone( string $base ): array {
		return array(
			'svg'     => $base . 'icone/emme-blocks.svg',
			'2x'      => $base . 'icone/emme-blocks-256.png',
			'1x'      => $base . 'icone/emme-blocks-128.png',
			'default' => $base . 'icone/emme-blocks-128.png',
		);
	}
}
