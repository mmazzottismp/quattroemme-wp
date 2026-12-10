<?php
/**
 * La firma dei pacchetti del tema.
 *
 * E' il gemello di `emme-blocks/inc/Updates/Firma.php`, scritto con le
 * funzioni invece che con una classe perche' cosi' e' fatto il resto del
 * tema. La spiegazione lunga - a cosa serve una firma quando c'e' gia'
 * HTTPS, e perche' Ed25519 - sta nel file del plugin e non si ripete qui:
 * quello che cambia e' solo da dove arriva il manifesto.
 *
 * **Il tema non dipende dal plugin**: un sito puo' avere solo il tema, e la
 * verifica deve funzionare lo stesso.
 *
 * Finche' `EMME_THEME_CHIAVE_PUBBLICA` e' vuota non si aggancia niente e gli
 * aggiornamenti vanno come prima.
 *
 * @package EmmeTheme
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * La chiave pubblica di quattroemme, in base64.
 *
 * La scrive `rilascio/firma.php --genera-chiavi`. E' la stessa del plugin:
 * una coppia sola per tutto il progetto, cosi' chi pubblica ha una cosa sola
 * da custodire.
 */
const EMME_THEME_CHIAVE_PUBBLICA = 'XjxAagMKznU94ZZ7XaaFs3p4n80kAlYi0pRIrM6Igp8=';

/**
 * Quanto puo' essere lungo un pacchetto che accettiamo di scaricare.
 */
const EMME_THEME_FIRMA_MASSIMO = 67108864;

/**
 * Se la verifica e' in funzione su questo sito.
 *
 * @return bool
 */
function emme_theme_firma_attiva(): bool {
	return '' !== EMME_THEME_CHIAVE_PUBBLICA
		&& function_exists( 'sodium_crypto_sign_verify_detached' );
}

/**
 * Il confronto vero e proprio.
 *
 * Quello che non si decodifica, o che non ha la lunghezza giusta, e' «no» e
 * basta: a sodium non ci arriva, perche' su una lunghezza sbagliata si ferma
 * con un'eccezione invece di rispondere.
 *
 * @param string $contenuto Il file intero.
 * @param string $firma     La firma in base64.
 * @param string $chiave    La chiave pubblica in base64.
 * @return bool
 */
function emme_theme_firma_buona( string $contenuto, string $firma, string $chiave ): bool {
	if ( ! function_exists( 'sodium_crypto_sign_verify_detached' ) ) {
		return false;
	}

	$firma_grezza  = base64_decode( $firma, true );
	$chiave_grezza = base64_decode( $chiave, true );

	if ( false === $firma_grezza || false === $chiave_grezza ) {
		return false;
	}

	if ( SODIUM_CRYPTO_SIGN_BYTES !== strlen( $firma_grezza )
		|| SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES !== strlen( $chiave_grezza ) ) {
		return false;
	}

	try {
		return sodium_crypto_sign_verify_detached( $firma_grezza, $contenuto, $chiave_grezza );
	} catch ( \Throwable $guaio ) {
		unset( $guaio );

		return false;
	}
}

/**
 * Scarica il pacchetto del tema, lo verifica, e lo passa a WordPress.
 *
 * @param bool|string|WP_Error $risposta  Quello che hanno gia' deciso gli altri.
 * @param string               $pacchetto L'indirizzo da scaricare.
 * @param object               $chi       Chi sta aggiornando.
 * @param array<string, mixed> $extra     Cosa si sta aggiornando.
 * @return bool|string|WP_Error
 */
function emme_theme_firma_prima_di_scaricare( $risposta, $pacchetto, $chi = null, $extra = array() ) {
	unset( $chi, $extra );

	if ( false !== $risposta ) {
		return $risposta;
	}

	$manifesto = emme_theme_update_manifest();

	if ( null === $manifesto || empty( $manifesto['package'] ) ) {
		return false;
	}

	if ( (string) $manifesto['package'] !== (string) $pacchetto ) {
		return false;
	}

	$firma = (string) ( $manifesto['firma'] ?? '' );

	if ( '' === $firma ) {
		return new WP_Error(
			'emme_theme_firma_mancante',
			__( 'This quattroemme package has no signature, so it was not installed. A package without a signature cannot be told apart from one put there by somebody else.', 'emme-theme' )
		);
	}

	if ( ! function_exists( 'download_url' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}

	$file = download_url( (string) $pacchetto );

	if ( is_wp_error( $file ) ) {
		return $file;
	}

	$quanto = (int) filesize( (string) $file );

	if ( $quanto <= 0 || $quanto > EMME_THEME_FIRMA_MASSIMO ) {
		wp_delete_file( (string) $file );

		return new WP_Error(
			'emme_theme_firma_misura',
			__( 'The downloaded package has a size we do not expect, so it was not installed.', 'emme-theme' )
		);
	}

	$contenuto = file_get_contents( (string) $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- file locale appena scaricato.

	if ( false === $contenuto || ! emme_theme_firma_buona( $contenuto, $firma, EMME_THEME_CHIAVE_PUBBLICA ) ) {
		wp_delete_file( (string) $file );

		return new WP_Error(
			'emme_theme_firma_sbagliata',
			__( 'The signature of this quattroemme package does not match, so it was not installed. Either the file arrived damaged, or it is not the one we published.', 'emme-theme' )
		);
	}

	return $file;
}

if ( emme_theme_firma_attiva() ) {
	add_filter( 'upgrader_pre_download', 'emme_theme_firma_prima_di_scaricare', 10, 4 );
}
