<?php
/**
 * La firma dei pacchetti: controlla che l'aggiornamento arrivi davvero da noi.
 *
 * A COSA SERVE, visto che si scarica gia' da HTTPS.
 *
 * HTTPS protegge il **viaggio**: nessuno sulla strada puo' sostituire il
 * pacchetto mentre arriva. Non protegge la **partenza**: chi entrasse
 * nell'account da cui pubblichiamo potrebbe mettere sullo scaffale un
 * pacchetto suo, e ogni sito che ha questo plugin se lo installerebbe da
 * solo, eseguendolo. E' il rischio piu' grosso di tutto il progetto, perche'
 * non dipende da quanto e' scritto bene il codice.
 *
 * La firma chiude quel buco. Il pacchetto viene firmato **sul computer di
 * chi pubblica**, con una chiave privata che non sta ne' nel repository ne'
 * sullo scaffale; qui dentro c'e' solo la chiave **pubblica**, che serve a
 * controllare e non a firmare. Chi prendesse il controllo dello scaffale
 * potrebbe mettere li' quello che vuole, ma non saprebbe firmarlo, e i siti
 * rifiuterebbero di installarlo.
 *
 * COME, e perche' cosi'.
 *
 * Ed25519 con `sodium_*`, che **sta dentro a PHP dal 7.2**: nessuna libreria
 * da installare, nessun servizio, niente che possa mancare su un hosting
 * normale. La firma e' staccata - non si tocca lo ZIP - e viaggia nel
 * manifesto, accanto all'indirizzo del pacchetto.
 *
 * QUANDO NON FA NIENTE.
 *
 * Finche' `CHIAVE_PUBBLICA` e' vuota questo modulo non si aggancia a niente
 * e gli aggiornamenti funzionano come prima. Serve a non rompere i siti gia'
 * installati nel giorno in cui la firma entra in funzione: la chiave arriva
 * con un aggiornamento, e da quello dopo si verifica.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

namespace Emme\Updates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Verifica la firma dei nostri pacchetti prima che WordPress li installi.
 */
final class Firma {

	/**
	 * La chiave pubblica di quattroemme, in base64.
	 *
	 * NON E' UN SEGRETO: serve solo a controllare le firme, non a farle. La
	 * scrive `rilascio/firma.php --genera-chiavi`, che tiene la chiave
	 * privata fuori dal progetto.
	 *
	 * Vuota = la verifica non si attiva. Vedi la nota in testa al file.
	 */
	public const CHIAVE_PUBBLICA = 'XjxAagMKznU94ZZ7XaaFs3p4n80kAlYi0pRIrM6Igp8=';

	/**
	 * Quanto puo' essere lungo un pacchetto che accettiamo di scaricare.
	 *
	 * Non e' una difesa dal falso: e' per non riempire il disco di un sito
	 * se dallo scaffale arrivasse un file sbagliato di cento gigabyte. I
	 * nostri pacchetti stanno sotto i due megabyte.
	 */
	public const MASSIMO_BYTE = 64 * 1024 * 1024;

	/**
	 * Si aggancia solo se c'e' una chiave e se PHP sa verificare.
	 */
	public static function init(): void {
		if ( ! self::attiva() ) {
			return;
		}

		add_filter( 'upgrader_pre_download', array( self::class, 'prima_di_scaricare' ), 10, 4 );
	}

	/**
	 * Se la verifica e' in funzione su questo sito.
	 *
	 * @return bool
	 */
	public static function attiva(): bool {
		return '' !== self::CHIAVE_PUBBLICA && function_exists( 'sodium_crypto_sign_verify_detached' );
	}

	/**
	 * Scarica il pacchetto, lo verifica, e lo passa a WordPress.
	 *
	 * PERCHE' SI SCARICA QUI invece di lasciar fare a WordPress: e' l'unico
	 * punto in cui si ha il file in mano **prima** che venga scompattato ed
	 * eseguito. `upgrader_pre_download` accetta tre risposte: `false` per
	 * dire «fai tu», il percorso di un file gia' scaricato, oppure un errore
	 * che ferma tutto.
	 *
	 * @param bool|string|\WP_Error $risposta  Quello che hanno gia' deciso gli altri.
	 * @param string                $pacchetto L'indirizzo da scaricare.
	 * @param object                $chi       L'oggetto che sta aggiornando.
	 * @param array<string, mixed>  $extra     Cosa si sta aggiornando.
	 * @return bool|string|\WP_Error
	 */
	public static function prima_di_scaricare( $risposta, $pacchetto, $chi, $extra = array() ) {
		unset( $chi, $extra );

		// Qualcun altro ha gia' deciso: non ci si mette in mezzo.
		if ( false !== $risposta ) {
			return $risposta;
		}

		$manifesto = self::manifesto_di( (string) $pacchetto );

		// Non e' roba nostra: lo scarica WordPress come sempre.
		if ( null === $manifesto ) {
			return false;
		}

		$firma = (string) ( $manifesto['firma'] ?? '' );

		if ( '' === $firma ) {
			return new \WP_Error(
				'emme_firma_mancante',
				__( 'This quattroemme package has no signature, so it was not installed. A package without a signature cannot be told apart from one put there by somebody else. Check for updates again in a few minutes: if it keeps happening, the one who publishes it has to sign it.', 'emme-blocks' )
			);
		}

		if ( ! function_exists( 'download_url' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$file = download_url( (string) $pacchetto );

		if ( is_wp_error( $file ) ) {
			return $file;
		}

		$esito = self::verifica_file( (string) $file, $firma );

		if ( true !== $esito ) {
			wp_delete_file( (string) $file );

			return $esito;
		}

		return $file;
	}

	/**
	 * Controlla un file gia' scaricato contro la sua firma.
	 *
	 * @param string $file  Il percorso sul disco.
	 * @param string $firma La firma in base64, dal manifesto.
	 * @return true|\WP_Error Vero, oppure il motivo per cui non va.
	 */
	public static function verifica_file( string $file, string $firma ) {
		if ( ! is_readable( $file ) ) {
			return new \WP_Error( 'emme_firma_file', __( 'The downloaded package could not be read.', 'emme-blocks' ) );
		}

		$quanto = (int) filesize( $file );

		if ( $quanto <= 0 || $quanto > self::MASSIMO_BYTE ) {
			return new \WP_Error( 'emme_firma_misura', __( 'The downloaded package has a size we do not expect, so it was not installed.', 'emme-blocks' ) );
		}

		$contenuto = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- e' un file locale appena scaricato, non un indirizzo.

		if ( false === $contenuto ) {
			return new \WP_Error( 'emme_firma_file', __( 'The downloaded package could not be read.', 'emme-blocks' ) );
		}

		if ( ! self::verifica( $contenuto, $firma, self::CHIAVE_PUBBLICA ) ) {
			return new \WP_Error(
				'emme_firma_sbagliata',
				__( 'The signature of this quattroemme package does not match, so it was not installed. Either the file arrived damaged, or it is not the one we published: in both cases installing it would be a bad idea.', 'emme-blocks' )
			);
		}

		return true;
	}

	/**
	 * Il confronto vero e proprio.
	 *
	 * STA IN UN METODO SUO, e senza niente di WordPress dentro, perche' e' la
	 * parte che decide: cosi' si prova senza un sito acceso.
	 *
	 * Le chiavi e le firme arrivano come testo in base64: quello che non si
	 * decodifica, o che non ha la lunghezza giusta, e' «no» e basta - non si
	 * passa a sodium, che su una lunghezza sbagliata si ferma con
	 * un'eccezione invece di rispondere.
	 *
	 * @param string $contenuto Il file intero.
	 * @param string $firma     La firma in base64.
	 * @param string $chiave    La chiave pubblica in base64.
	 * @return bool Vero se la firma e' quella giusta.
	 */
	public static function verifica( string $contenuto, string $firma, string $chiave ): bool {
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
	 * Il manifesto che parla di questo pacchetto, se e' nostro.
	 *
	 * @param string $pacchetto L'indirizzo che WordPress sta per scaricare.
	 * @return array<string, mixed>|null
	 */
	private static function manifesto_di( string $pacchetto ) {
		if ( '' === $pacchetto ) {
			return null;
		}

		$manifesto = Checker::manifest();

		if ( null === $manifesto || empty( $manifesto['package'] ) ) {
			return null;
		}

		return (string) $manifesto['package'] === $pacchetto ? $manifesto : null;
	}
}
