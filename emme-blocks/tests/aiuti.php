<?php
/**
 * Gli aiuti che servono a piu' di un file di prove.
 *
 * Qui dentro ci va solo quello che e' servito **due volte**: una funzione
 * scritta in un posto comune prima di esserci servita davvero e' una
 * scommessa su come andra' a finire.
 *
 * @package EmmeBlocks
 */

declare( strict_types = 1 );

if ( ! function_exists( 'senza_commenti' ) && ! function_exists( 'percorsi_a_mano' ) ) {

	/**
	 * Il sorgente senza i commenti.
	 *
	 * Le prove che cercano una parola dentro al codice si fanno ingannare da
	 * un commento che nomina quella parola. E' successo due volte il
	 * 12/11/2026, tutte e due con dei blocchi nuovi:
	 *
	 * - nel `index.js` del titolo un commento spiegava quando servirebbe
	 *   `InnerBlocks.Content`, e la regola ha creduto che lo usasse;
	 * - nel `edit.js` della riga della fisarmonica un commento diceva «qui
	 *   NON c'e' nessun `<details>`», e la prova ha letto `<details`.
	 *
	 * E' la stessa famiglia della stringa raccolta da dentro a un commento,
	 * del 09/11: un controllo che legge il sorgente **come testo** va fatto
	 * su un sorgente senza commenti.
	 *
	 * Non e' un analizzatore di JavaScript e non pretende di esserlo: toglie
	 * i commenti con le barre, su una riga o su piu' righe. Basta che il
	 * discorso non venga scambiato per codice.
	 *
	 * MA LE STRINGHE SI SALTANO, e non e' un di piu'.
	 *
	 * La prima versione era due espressioni regolari, e si mangiava il codice
	 * vero. In `src/blocks/image/edit.js` c'e' scritto `accept="image/*"`:
	 * quella barra-asterisco **dentro a una stringa** apriva un commento che
	 * si chiudeva 34 righe dopo, e per tutte quelle righe ogni prova che
	 * legge il sorgente come testo era cieca. Nessuno se ne era accorto,
	 * perche' una prova cieca passa.
	 *
	 * Trovato il 13/11/2026, e misurato: nelle cartelle che le prove
	 * esaminano - `src`, `inc`, `patterns`, `shared` - era l'unico punto. Gli
	 * altri 22 stanno dentro ai file di prova (`glob( '.../blocks/*' )`), che
	 * nessuno scandisce.
	 *
	 * QUELLO CHE ANCORA NON SA FARE, dichiarato invece che scoperto dopo:
	 * gli heredoc del PHP e le espressioni regolari del JavaScript non sono
	 * riconosciuti come stringhe. Un `/*` dentro a uno di quelli
	 * ingannerebbe ancora. Non ce ne sono, e una prova lo controlla.
	 *
	 * @param string $sorgente Il file come sta sul disco.
	 * @return string Lo stesso file, senza i commenti.
	 */
	function senza_commenti( string $sorgente ): string {
		$fuori    = '';
		$lunghezza = strlen( $sorgente );
		$i        = 0;

		// Dove siamo: '' fuori da tutto, oppure il carattere che ha aperto
		// la stringa in cui ci troviamo.
		$stringa = '';

		while ( $i < $lunghezza ) {
			$c  = $sorgente[ $i ];
			$d  = $i + 1 < $lunghezza ? $sorgente[ $i + 1 ] : '';

			// --- dentro a una stringa: si copia tutto fino alla chiusura ---
			if ( '' !== $stringa ) {
				$fuori .= $c;

				if ( '\\' === $c && '' !== $d ) {
					// Lo scappamento si porta dietro il carattere dopo, che
					// potrebbe essere proprio la virgoletta di chiusura.
					$fuori .= $d;
					$i     += 2;
					continue;
				}

				if ( $c === $stringa ) {
					$stringa = '';
				}

				++$i;
				continue;
			}

			// --- fuori: una stringa che comincia ---
			if ( "'" === $c || '"' === $c || '`' === $c ) {
				$stringa = $c;
				$fuori  .= $c;
				++$i;
				continue;
			}

			// --- fuori: un commento su piu' righe ---
			if ( '/' === $c && '*' === $d ) {
				$fine = strpos( $sorgente, '*/', $i + 2 );
				$i    = false === $fine ? $lunghezza : $fine + 2;
				continue;
			}

			// --- fuori: un commento fino a fine riga ---
			if ( '/' === $c && '/' === $d ) {
				$fine = strpos( $sorgente, "\n", $i );
				$i    = false === $fine ? $lunghezza : $fine;
				continue;
			}

			$fuori .= $c;
			++$i;
		}

		return $fuori;
	}

	/**
	 * Le proprieta' che il generatore costruisce A MANO, fuori dalla tabella.
	 *
	 * PERCHE' STA QUI E NON IN UNA PROVA SOLA
	 *
	 * Perche' serve a due prove diverse - `prove-builder` controlla che lo
	 * schema e la tabella siano d'accordo, `prove-pattern` controlla che un
	 * pattern non usi un percorso inventato - e per un po' ne sono esistite
	 * due copie. Il 16/11/2026 la seconda era rimasta indietro di tutto il
	 * gruppo `hover`: il primo pattern che ha usato `hover.scale` e' stato
	 * segnalato come sbagliato, e sbagliato non era.
	 *
	 * Una regola copiata non si copia: quando cambia, ne cambia una sola.
	 *
	 * @return string[] I percorsi, in forma `gruppo.proprieta`.
	 */
	function percorsi_a_mano(): array {
		return array(
			// Diventano piu' di una regola CSS.
			'background.image',
			'background.overlay',
			'hover.lift',
			'hover.scale',
			'hover.rotate',
			'hover.tilt',
			'hover.filters',
			'hover.easing',
			'filters.grayscale',
			'filters.brightness',
			'filters.contrast',
			'filters.saturate',
			'filters.blur',
			'visibility.hideOn',
			'animation.type',
			'animation.once',

			// Non diventano CSS affatto: cambiano il selettore, o diventano
			// un attributo sul blocco.
			'hover.trigger',
			'hover.group',
			'background.animato.tipo',

			// La larghezza del contenuto, e dove sta, diventano una regola SUI
			// FIGLI e non sul contenitore: cosi' il contenitore resta largo e
			// quello che ha dentro si ferma. Le due escono dalla stessa
			// funzione, Builder::larghezza_contenuto_rules().
			'layout.larghezzaContenuto',
			'layout.posizioneContenuto',

			// L'ordine del contenuto diventa una regola PER OGNI FIGLIO,
			// scritta dal gruppo con :nth-child, perche' un pezzo non puo'
			// sapere di essere il terzo. Vedi Builder::ordine_contenuto_rules().
			'layout.ordineContenuto.desktop',
			'layout.ordineContenuto.tablet',
			'layout.ordineContenuto.mobile',

			// Lo scorrimento e' un comportamento: variabili e attributi, non
			// regole. Vedi prove-ancoraggio.php.
			'scroll.pin.desktop',
			'scroll.pin.tablet',
			'scroll.pin.mobile',
			'scroll.mode',
			'scroll.threshold',
			'scroll.minHeight',
			'scroll.contentMin',
			'scroll.top',
			'scroll.zIndex',
			'scroll.background',
			'scroll.shadow',
			'scroll.hideDown',
		);
	}
}
