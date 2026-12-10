/**
 * Calcolo delle regole CSS nell'editor.
 *
 * E' il gemello di inc/Css/Builder.php e legge la STESSA tabella,
 * shared/style-map.json. E' il motivo per cui l'anteprima nell'editor e la
 * pagina vera dicono la stessa cosa: non sono due calcoli scritti separatamente
 * che prima o poi divergono, sono lo stesso calcolo su due linguaggi.
 *
 * Se si tocca uno dei due, si tocca anche l'altro. Le prove del generatore PHP
 * stanno in tests/prove-builder.php.
 */

import tabella from '../../shared/style-map.json' with { type: 'json' };
import { classeBlocco, ripulisciId } from './classe.js';

const LATI = [ 'top', 'right', 'bottom', 'left' ];
const SCHERMI_NOTI = [ 'desktop', 'tablet', 'mobile' ];

const VALORE_AMMESSO = /^[A-Za-z0-9 _.,%#()/+*:|-]+$/;
const VALORE_VIETATO = [ 'javascript:', 'expression(', 'url(', '</', '/*', '*/' ];

/**
 * La tabella senza le note, cioe' senza le chiavi che iniziano con l'underscore.
 */
const REGOLE = Object.fromEntries(
	Object.entries( tabella ).filter(
		( [ chiave, regola ] ) => ! chiave.startsWith( '_' ) && regola && typeof regola === 'object'
	)
);

/**
 * Trasforma var:preset|color|primary in var(--wp--preset--color--primary).
 *
 * Stessa regola applicata da WordPress: togliere "var:", sostituire ogni "|"
 * con "--", avvolgere in var(--wp--...).
 *
 * @param {string} valore Valore grezzo.
 * @return {string} Valore pronto per il CSS.
 */
export function risolviPreset( valore ) {
	if ( typeof valore !== 'string' || ! valore.startsWith( 'var:' ) ) {
		return valore;
	}

	return `var(--wp--${ valore.slice( 4 ).replaceAll( '|', '--' ) })`;
}

/**
 * Controlla che le parentesi tonde siano in pari.
 *
 * @param {string} valore Valore da esaminare.
 * @return {boolean} Vero se sono in pari.
 */
function parentesiInPari( valore ) {
	let profondita = 0;

	for ( const carattere of valore ) {
		if ( carattere === '(' ) {
			profondita++;
		} else if ( carattere === ')' ) {
			profondita--;
			if ( profondita < 0 ) {
				return false;
			}
		}
	}

	return profondita === 0;
}

/**
 * Filtra un valore, come fa il PHP. Restituisce null se non e accettabile.
 *
 * @param {*} valore Valore grezzo.
 * @return {string|null} Valore pulito, oppure null.
 */
export function valorePulito( valore ) {
	if ( typeof valore === 'number' ) {
		valore = String( valore );
	}

	if ( typeof valore !== 'string' ) {
		return null;
	}

	valore = valore.trim();

	if ( valore === '' || valore.length > 200 ) {
		return null;
	}

	const minuscolo = valore.toLowerCase();

	if ( VALORE_VIETATO.some( ( vietato ) => minuscolo.includes( vietato ) ) ) {
		return null;
	}

	if ( ! VALORE_AMMESSO.test( valore ) || ! parentesiInPari( valore ) ) {
		return null;
	}

	return risolviPreset( valore );
}

/**
 * Pesca un valore annidato seguendo un percorso puntato.
 *
 * @param {Object} dati     Struttura da cui pescare.
 * @param {string} percorso Percorso, es. "spacing.padding".
 * @return {*} Il valore, oppure undefined.
 */
function valoreA( dati, percorso ) {
	let corrente = dati;

	for ( const chiave of percorso.split( '.' ) ) {
		if ( ! corrente || typeof corrente !== 'object' ) {
			return undefined;
		}
		corrente = corrente[ chiave ];
	}

	return corrente;
}

/**
 * Dice se un valore parla per schermo.
 *
 * @param {*} valore Valore da esaminare.
 * @return {boolean} Vero se responsive.
 */
function eResponsive( valore ) {
	return (
		!! valore &&
		typeof valore === 'object' &&
		! Array.isArray( valore ) &&
		SCHERMI_NOTI.some( ( schermo ) => schermo in valore )
	);
}

/**
 * Trasforma una voce della tabella nelle sue dichiarazioni.
 *
 * @param {Object} regola Voce della tabella.
 * @param {*}      valore Valore gia scelto per lo schermo.
 * @return {Object} Proprieta CSS e valori.
 */
/**
 * Controlla che un valore sia fra quelli che la tabella dichiara ammessi.
 *
 * Gemello di Builder::value_allowed(). Deve rifiutare esattamente le stesse
 * cose, altrimenti l anteprima mostrerebbe un valore che il sito scarta.
 *
 * @param {Object} regola Voce della tabella.
 * @param {*}      valore Valore gia scelto per lo schermo.
 * @return {boolean} Vero se il valore puo passare.
 */
function valoreAmmesso( regola, valore ) {
	if ( Array.isArray( regola.valori ) ) {
		// Confronto su stringa: dal contenuto della pagina un numero puo
		// arrivare sia come 400 sia come "400".
		return regola.valori.map( String ).includes( String( valore ) );
	}

	if ( regola.minimo !== undefined || regola.massimo !== undefined ) {
		const numero = Number( valore );

		if ( valore === '' || valore === null || Number.isNaN( numero ) ) {
			return false;
		}

		if ( regola.minimo !== undefined && numero < regola.minimo ) {
			return false;
		}

		if ( regola.massimo !== undefined && numero > regola.massimo ) {
			return false;
		}
	}

	return true;
}

function dichiarazioniDaRegola( regola, valore ) {
	// Prima di tutto: il valore e fra quelli ammessi? Vedi valoreAmmesso().
	if ( ( ! valore || typeof valore !== 'object' ) && ! valoreAmmesso( regola, valore ) ) {
		return {};
	}

	// Proprieta a quattro angoli.
	if ( regola.corners && valore && typeof valore === 'object' ) {
		const angoli = {
			topLeft: 'top-left',
			topRight: 'top-right',
			bottomRight: 'bottom-right',
			bottomLeft: 'bottom-left',
		};
		const fuori = {};

		for ( const [ chiave, css ] of Object.entries( angoli ) ) {
			if ( ! ( chiave in valore ) ) {
				continue;
			}

			const pulito = valorePulito( valore[ chiave ] );

			if ( pulito !== null ) {
				fuori[ regola.corners.replace( '{corner}', css ) ] = pulito;
			}
		}

		return fuori;
	}

	// Proprieta a quattro lati.
	if ( regola.box && valore && typeof valore === 'object' ) {
		const fuori = {};

		for ( const lato of LATI ) {
			if ( ! ( lato in valore ) ) {
				continue;
			}

			const pulito = valorePulito( valore[ lato ] );

			if ( pulito !== null ) {
				fuori[ regola.box.replace( '{side}', lato ) ] = pulito;
			}
		}

		return fuori;
	}

	if ( ! regola.css || ( valore && typeof valore === 'object' ) ) {
		return {};
	}

	const grezzo = typeof valore === 'boolean' ? String( valore ) : String( valore );
	let tradotto = regola.map && regola.map[ grezzo ] !== undefined ? regola.map[ grezzo ] : grezzo;

	if ( regola.format ) {
		tradotto = regola.format.replace( '{v}', tradotto );
	}

	const pulito = valorePulito( tradotto );

	if ( pulito === null ) {
		return {};
	}

	const fuori = { [ regola.css ]: pulito };

	// Regole aggiuntive legate a un valore preciso, per esempio la griglia a 12 colonne.
	if ( regola.extra && regola.extra[ grezzo ] ) {
		for ( const [ proprieta, extra ] of Object.entries( regola.extra[ grezzo ] ) ) {
			const extraPulito = valorePulito( extra );

			if ( extraPulito !== null ) {
				fuori[ proprieta ] = extraPulito;
			}
		}
	}

	return fuori;
}

/**
 * Sfondo immagine: da un oggetto solo nascono piu proprieta.
 *
 * @param {Object} style Contenuto di emmeStyle.
 * @return {Object} Proprieta CSS e valori.
 */
function dichiarazioniImmagine( style ) {
	const immagine = style?.background?.image;

	if ( ! immagine || ! immagine.url ) {
		return {};
	}

	// Stesso controllo del PHP: solo http, https o percorsi relativi alla radice.
	if ( ! /^(https?:\/\/|\/)[A-Za-z0-9_.,%#()/+:?&=-]+$/.test( String( immagine.url ).trim() ) ) {
		return {};
	}

	const fuori = { 'background-image': `url(${ String( immagine.url ).trim() })` };

	const semplici = {
		size: 'background-size',
		position: 'background-position',
		repeat: 'background-repeat',
		attachment: 'background-attachment',
	};

	for ( const [ chiave, proprieta ] of Object.entries( semplici ) ) {
		if ( immagine[ chiave ] === undefined ) {
			continue;
		}

		const pulito = valorePulito( immagine[ chiave ] );

		if ( pulito !== null ) {
			fuori[ proprieta ] = pulito;
		}
	}

	return fuori;
}

/**
 * Calcola le dichiarazioni di uno schermo.
 *
 * Regola di fondo, identica al PHP: il desktop e la base e riceve anche tutte
 * le proprieta non responsive; tablet e telefono ricevono solo cio che e stato
 * indicato esplicitamente per loro.
 *
 * @param {Object} style   Contenuto di emmeStyle.
 * @param {string} schermo desktop, tablet o mobile.
 * @return {Object} Proprieta CSS e valori.
 */
export function dichiarazioni( style, schermo, stato = '' ) {
	let fuori = {};

	if ( ! style || typeof style !== 'object' ) {
		return fuori;
	}

	for ( const [ percorso, regola ] of Object.entries( REGOLE ) ) {
		// Ogni voce appartiene a uno stato: quello normale oppure il passaggio
		// del mouse. Si mescolano solo se si chiede lo stesso.
		if ( ( regola.stato || '' ) !== stato ) {
			continue;
		}

		let valore = valoreA( style, percorso );

		if ( valore === undefined ) {
			continue;
		}

		if ( eResponsive( valore ) ) {
			if ( ! ( schermo in valore ) ) {
				continue;
			}
			valore = valore[ schermo ];
		} else if ( schermo !== 'desktop' ) {
			continue;
		}

		fuori = { ...fuori, ...dichiarazioniDaRegola( regola, valore ) };
	}

	if ( stato === 'hover' ) {
		return {
			...fuori,
			...trasformazioneHover( style ),
			...dichiarazioniFiltriHover( style ),
		};
	}

	// L interruttore dello scorrimento e responsive: una testata ancorata su
	// telefono mangia schermo, e spesso si spegne.
	fuori = { ...fuori, ...interruttoreScorrimento( style, schermo ) };

	// L ordine e lo stesso del PHP, e non e un dettaglio: le dichiarazioni
	// escono nell ordine in cui entrano, quindi due ordini diversi darebbero
	// due CSS diversi a parita di contenuto.
	if ( schermo === 'desktop' ) {
		fuori = { ...fuori, ...dichiarazioniScorrimento( style ) };
		fuori = { ...fuori, ...dichiarazioniImmagine( style ) };
		fuori = { ...fuori, ...dichiarazioniFiltri( style?.filters ) };
		fuori = { ...fuori, ...predefinitiAnimazione( style ) };
		fuori = { ...fuori, ...transizioneHover( style ) };
	}

	// La visibilita va per ultima: scritta in fondo, vince sulle regole di sopra.
	if ( Array.isArray( style?.visibility?.hideOn ) && style.visibility.hideOn.includes( schermo ) ) {
		fuori.display = 'none';
	}

	return fuori;
}

/**
 * Durata e ritardo dell animazione, scritti sempre quando c e un animazione.
 *
 * Le variabili CSS si ereditano: un contenitore animato dentro un altro, senza
 * durata propria, si prenderebbe quella del padre. Scrivendole sempre, no.
 *
 * @param {Object} style Contenuto di emmeStyle.
 * @return {Object} Proprieta CSS e valori.
 */
function predefinitiAnimazione( style ) {
	const tipo = style?.animation?.type;

	if ( ! tipo || tipo === 'none' ) {
		return {};
	}

	// I limiti sono quelli della tabella: queste due righe vengono scritte
	// dopo il giro automatico e lo sovrascrivono, quindi senza rileggerli un
	// valore fuori scala rientrerebbe proprio da qui.
	return {
		'--emme-anim-durata': `${ neiLimiti( 'animation.duration', style.animation.duration, 800 ) }ms`,
		'--emme-anim-ritardo': `${ neiLimiti( 'animation.delay', style.animation.delay, 0 ) }ms`,
	};
}

/**
 * Un numero riportato dentro i limiti che la tabella dichiara.
 *
 * Gemello di Builder::nei_limiti(). Fuori scala si torna al predefinito
 * invece di tagliare al minimo o al massimo: un valore assurdo e quasi
 * sempre un errore o un tentativo, e in nessuno dei due casi si vuole
 * indovinare cosa intendesse.
 *
 * @param {string} percorso    Chiave della tabella.
 * @param {*}      valore      Valore grezzo.
 * @param {number} predefinito Valore da usare se non va bene.
 * @return {number} Il numero da scrivere.
 */
function neiLimiti( percorso, valore, predefinito ) {
	const regola = REGOLE[ percorso ] || {};

	if ( valore === undefined || valore === null || ! valoreAmmesso( regola, valore ) ) {
		return predefinito;
	}

	return Number( valore );
}

/**
 * I filtri grafici: bianco e nero, luminosita, saturazione, sfocatura.
 *
 * Gemello di Builder::filter_declarations(). Quattro impostazioni distinte
 * nell editor ma una sola proprieta CSS, che prende un elenco. L ordine e
 * fisso perche il CSS deve venire identico nei due generatori, e i valori
 * neutri non si scrivono perche non farebbero niente.
 *
 * @param {Object} filtri Il gruppo dei filtri, se c e.
 * @return {Object} Proprieta CSS e valori.
 */
function dichiarazioniFiltri( filtri ) {
	if ( ! filtri || typeof filtri !== 'object' ) {
		return {};
	}

	// chiave: [ funzione CSS, unita, valore che non fa niente ]
	const previsti = {
		grayscale: [ 'grayscale', '%', 0 ],
		brightness: [ 'brightness', '%', 100 ],
		contrast: [ 'contrast', '%', 100 ],
		saturate: [ 'saturate', '%', 100 ],
		blur: [ 'blur', 'px', 0 ],
	};

	const pezzi = [];

	for ( const [ chiave, come ] of Object.entries( previsti ) ) {
		const grezzo = filtri[ chiave ];

		if ( typeof grezzo !== 'number' || Number.isNaN( grezzo ) ) {
			continue;
		}

		if ( grezzo === come[ 2 ] ) {
			continue;
		}

		// Niente zeri inutili in coda: 80 e non 80.00.
		const scritto = String( Number( grezzo.toFixed( 2 ) ) );

		pezzi.push( `${ come[ 0 ] }(${ scritto }${ come[ 1 ] })` );
	}

	return pezzi.length ? { filter: pezzi.join( ' ' ) } : {};
}

/**
 * I filtri al passaggio del mouse. Gemello di hover_filter_declarations().
 *
 * Sul passaggio del mouse un valore neutro non vuol dire "non fare niente",
 * vuol dire "annulla quello che c era": la foto in bianco e nero che torna a
 * colori e' esattamente questo. Quindi si parte dai filtri normali e ci si
 * scrive sopra quelli del mouse, e se dopo la fusione non resta niente si
 * scrive "filter: none", altrimenti resterebbe in vigore quello di sotto.
 *
 * @param {Object} style Contenuto di emmeStyle.
 * @return {Object} Proprieta CSS e valori.
 */
function dichiarazioniFiltriHover( style ) {
	const sopra = style?.hover?.filters;

	if ( ! sopra || typeof sopra !== 'object' || Object.keys( sopra ).length === 0 ) {
		return {};
	}

	const sotto = style?.filters && typeof style.filters === 'object' ? style.filters : {};
	const uscita = dichiarazioniFiltri( { ...sotto, ...sopra } );

	if ( Object.keys( uscita ).length ) {
		return uscita;
	}

	// Niente da applicare: serve comunque annullare quello di sotto.
	return Object.keys( dichiarazioniFiltri( sotto ) ).length ? { filter: 'none' } : {};
}

/**
 * Sollevamento e ingrandimento al passaggio del mouse: due controlli, una sola
 * proprieta CSS, quindi si compongono qui.
 *
 * @param {Object} style Contenuto di emmeStyle.
 * @return {Object} Proprieta CSS e valori.
 */
function trasformazioneHover( style ) {
	const pezzi = [];
	const lift = style?.hover?.lift;

	if ( lift ) {
		const pulito = valorePulito( lift );

		if ( pulito !== null ) {
			pezzi.push( `translateY(-${ pulito })` );
		}
	}

	const scale = style?.hover?.scale;

	if ( typeof scale === 'number' && ! Number.isNaN( scale ) ) {
		pezzi.push( `scale(${ String( scale ) })` );
	}

	// La rotazione piatta.
	const rotate = style?.hover?.rotate;

	if ( typeof rotate === 'number' && ! Number.isNaN( rotate ) && rotate !== 0 ) {
		pezzi.push( `rotate(${ String( rotate ) }deg)` );
	}

	// L inclinazione nello spazio. La prospettiva va per prima nell elenco,
	// altrimenti non si applica alle rotazioni che seguono.
	const tilt = style?.hover?.tilt;

	if ( typeof tilt === 'number' && ! Number.isNaN( tilt ) && tilt !== 0 ) {
		pezzi.unshift( 'perspective(800px)' );
		pezzi.push( `rotateX(${ String( tilt ) }deg)` );
	}

	return pezzi.length ? { transform: pezzi.join( ' ' ) } : {};
}

/**
 * La transizione che rende morbido il passaggio del mouse.
 *
 * @param {Object} style Contenuto di emmeStyle.
 * @return {Object} Proprieta CSS e valori.
 */
function transizioneHover( style ) {
	const hover = style?.hover;

	if ( ! hover || typeof hover !== 'object' || Object.keys( hover ).length === 0 ) {
		return {};
	}

	const proprieta = {
		background: 'background-color',
		color: 'color',
		borderColor: 'border-color',
		shadow: 'box-shadow',
		opacity: 'opacity',
		lift: 'transform',
		scale: 'transform',
		rotate: 'transform',
		tilt: 'transform',
		filters: 'filter',
	};

	const elenco = [];

	for ( const [ chiave, css ] of Object.entries( proprieta ) ) {
		if ( hover[ chiave ] !== undefined && ! elenco.includes( css ) ) {
			elenco.push( css );
		}
	}

	if ( ! elenco.length ) {
		return {};
	}

	/*
	 * LA CURVA DEL TEMPO.
	 *
	 * Era inchiodata a `ease`. A parita' di durata una curva che parte
	 * svelta e rallenta si legge piu' rapida di una simmetrica, ed e' la
	 * stessa scelta che c'e' gia' per le comparse: le voci sono le stesse
	 * quattro, per non far imparare due vocabolari.
	 *
	 * Si ripulisce come ogni altro valore: questa proprieta' non passa dalla
	 * tabella, quindi il controllo va fatto qui. Gemello di
	 * Builder::hover_transition() in PHP.
	 */
	const curva = hover.easing === undefined ? null : valorePulito( hover.easing );

	return {
		'transition-property': elenco.join( ',' ),
		'transition-duration': 'var(--emme-hover-durata, 300ms)',
		'transition-timing-function': curva === null ? 'ease' : curva,
	};
}

/**
 * Il velo colorato: vive su uno pseudo-elemento, come nel PHP.
 *
 * @param {Object} style Contenuto di emmeStyle.
 * @return {Object} Proprieta CSS e valori.
 */
/**
 * L interruttore dello scorrimento, uno per schermo.
 *
 * E il gemello di Builder::scroll_switch() in PHP.
 *
 * @param {Object} style   Contenuto di emmeStyle.
 * @param {string} schermo desktop, tablet o mobile.
 * @return {Object} Le dichiarazioni.
 */
function interruttoreScorrimento( style, schermo ) {
	const pin = style?.scroll?.pin;

	if ( ! pin || typeof pin !== 'object' || ! ( schermo in pin ) ) {
		return {};
	}

	return { '--emme-anc-on': pin[ schermo ] ? '1' : '0' };
}

/**
 * Le misure dello scorrimento, scritte come variabili.
 *
 * E il gemello di Builder::scroll_declarations() in PHP. Qui nascono solo i
 * numeri; il comportamento lo fa shared/testata-ancorata.js.
 *
 * @param {Object} style Contenuto di emmeStyle.
 * @return {Object} Le dichiarazioni.
 */
function dichiarazioniScorrimento( style ) {
	const scroll = style?.scroll;

	if ( ! scroll || typeof scroll !== 'object' ) {
		return {};
	}

	const fuori = {};

	for ( const [ chiave, variabile ] of [
		[ 'minHeight', '--emme-anc-hmin' ],
		[ 'top', '--emme-anc-top' ],
		[ 'threshold', '--emme-anc-soglia' ],
	] ) {
		if ( scroll[ chiave ] === undefined ) {
			continue;
		}

		const pulito = valorePulito( scroll[ chiave ] );

		if ( pulito !== null ) {
			fuori[ variabile ] = pulito;
		}
	}

	if ( typeof scroll.contentMin === 'number' && ! Number.isNaN( scroll.contentMin ) ) {
		fuori[ '--emme-anc-pmin' ] = String( Math.max( 0.1, Math.min( 1, scroll.contentMin ) ) );
	}

	if ( typeof scroll.zIndex === 'number' && ! Number.isNaN( scroll.zIndex ) ) {
		fuori[ '--emme-anc-z' ] = String( Math.max( 0, Math.min( 999, Math.trunc( scroll.zIndex ) ) ) );
	}

	return fuori;
}

/**
 * Sfondo e ombra della barra mentre e ancorata.
 *
 * E il gemello di Builder::scroll_pinned_declarations() in PHP.
 *
 * @param {Object} style Contenuto di emmeStyle.
 * @return {Object} Le dichiarazioni.
 */
function dichiarazioniAncorata( style ) {
	const scroll = style?.scroll;

	if ( ! scroll || typeof scroll !== 'object' ) {
		return {};
	}

	const fuori = {};

	for ( const [ chiave, proprieta ] of [
		[ 'background', 'background-color' ],
		[ 'shadow', 'box-shadow' ],
	] ) {
		if ( scroll[ chiave ] === undefined ) {
			continue;
		}

		const pulito = valorePulito( scroll[ chiave ] );

		if ( pulito !== null ) {
			fuori[ proprieta ] = pulito;
		}
	}

	return fuori;
}

function dichiarazioniVelo( style ) {
	const velo = style?.background?.overlay;

	if ( ! velo || typeof velo !== 'object' ) {
		return {};
	}

	const fuori = {};

	if ( velo.color ) {
		const pulito = valorePulito( velo.color );

		if ( pulito !== null ) {
			fuori[ 'background-color' ] = pulito;
		}
	}

	if ( typeof velo.opacity === 'number' && ! Number.isNaN( velo.opacity ) ) {
		fuori.opacity = String( Math.max( 0, Math.min( 1, velo.opacity ) ) );
	}

	return fuori;
}

/**
 * Quanti pezzi al massimo si mettono in ordine dentro a un contenitore.
 * Come nel gemello PHP: oltre, il numero si butta.
 */
const ORDINE_MASSIMI_PEZZI = 50;

/**
 * La regola che ferma il contenuto a una certa larghezza.
 *
 * Il contenitore resta largo - cosi il suo colore arriva ai bordi dello
 * schermo - e sono i FIGLI a fermarsi e a mettersi in mezzo. E il modo in cui
 * WordPress fa il suo «vincolato», ed e quello che fa a meno del contenitore
 * dentro al contenitore. La spiegazione per esteso sta nel gemello PHP,
 * Builder::larghezza_contenuto_rules().
 *
 * @param {Object} style   Contenuto di emmeStyle.
 * @param {string} schermo Schermo in esame.
 * @param {string} classe  Classe del blocco, con un punto davanti.
 * @return {Object} Selettore => dichiarazioni.
 */
export function regoleLarghezzaContenuto( style, schermo, classe ) {
	const misura = style?.layout?.larghezzaContenuto?.[ schermo ];
	const posizione = style?.layout?.posizioneContenuto?.[ schermo ];

	const pulita =
		typeof misura === 'string' && misura.trim() !== '' ? valorePulito( misura ) : null;

	const sulContenuto = {};

	if ( pulita !== null ) {
		sulContenuto[ 'max-width' ] = pulita;
	}

	// Dove sta il contenuto: due margini automatici lo mettono in mezzo, uno
	// solo lo spinge dalla parte opposta. Si scrive anche da sola, su uno
	// schermo dove la larghezza non e stata ridichiarata.
	const MARGINI = { start: '0 auto', center: 'auto', end: 'auto 0' };

	if ( typeof posizione === 'string' && MARGINI[ posizione ] ) {
		sulContenuto[ 'margin-inline' ] = MARGINI[ posizione ];
	} else if ( pulita !== null ) {
		sulContenuto[ 'margin-inline' ] = 'auto';
	}

	if ( ! Object.keys( sulContenuto ).length ) {
		return {};
	}

	return { [ `:where(${ classe }) > *` ]: sulContenuto };
}

/**
 * Le regole che mettono in ordine i pezzi dentro a un contenitore.
 *
 * L ORDINE LO DICHIARA IL GRUPPO, NON IL PEZZO: un figlio non sa di essere
 * il terzo, lo sa solo chi li ha tutti. La spiegazione per esteso sta nel
 * gemello PHP, Builder::ordine_contenuto_rules().
 *
 * @param {Object} style   Contenuto di emmeStyle.
 * @param {string} schermo Schermo in esame.
 * @param {string} classe  Classe del blocco, con un punto davanti.
 * @return {Object} Selettore => dichiarazioni.
 */
export function regoleOrdineContenuto( style, schermo, classe ) {
	const scelta = style?.layout?.ordineContenuto?.[ schermo ];

	if ( scelta === undefined || scelta === null ) {
		return {};
	}

	const dentro = `:where(${ classe }) > `;

	// `naturale` non e l assenza di una regola: le regole senza @media
	// valgono su tutti gli schermi, quindi un ordine scelto per il monitor
	// arriva anche al telefono e va DISFATTO. A pari merito decide l ordine
	// in cui i pezzi sono scritti.
	if ( scelta === 'naturale' ) {
		// `:nth-child(n)` prende tutti i figli e PESA QUANTO le regole che
		// deve disfare: un `> *` nudo vale meno e perde, anche dentro a un
		// @media. La spiegazione per esteso sta nel gemello PHP.
		return { [ `${ dentro }*:nth-child(n)` ]: { order: '0' } };
	}

	if ( ! Array.isArray( scelta ) ) {
		return {};
	}

	const regole = {};
	let posto = 0;

	for ( const voce of scelta ) {
		const quale = Number( voce );

		if ( ! Number.isInteger( quale ) || quale < 1 || quale > ORDINE_MASSIMI_PEZZI ) {
			continue;
		}

		posto += 1;
		regole[ `${ dentro }*:nth-child(${ quale })` ] = { order: String( posto ) };
	}

	return regole;
}

/**
 * Tutte le regole di un blocco, divise per schermo e selettore.
 *
 * E' il gemello di Builder::rules_for() in PHP.
 *
 * @param {string} emmeId Identificativo del blocco.
 * @param {Object} style  Contenuto di emmeStyle.
 * @return {Object} Schermi, selettori e dichiarazioni.
 */
export function regoleBlocco( emmeId, style ) {
	const id = ripulisciId( emmeId );

	if ( ! id ) {
		return {};
	}

	/*
	 * IL SELETTORE PORTA LA CLASSE DUE VOLTE, come nel gemello PHP.
	 *
	 * WordPress azzera il margine di sopra del primo figlio e quello di sotto
	 * dell'ultimo con una regola di forza 0,2,0. Una classe sola perde, e lo
	 * Spazio esterno del pannello non farebbe niente sul primo e sull'ultimo
	 * blocco di un contenitore. La spiegazione per esteso sta in Builder.php.
	 */
	const classe = `.${ classeBlocco( emmeId ) }`;
	const base = classe + classe;
	const fuori = {};

	for ( const schermo of SCHERMI_NOTI ) {
		const decl = dichiarazioni( style, schermo );
		const velo = schermo === 'desktop' ? dichiarazioniVelo( style ) : {};

		if ( Object.keys( decl ).length ) {
			fuori[ schermo ] = { ...( fuori[ schermo ] || {} ), [ base ]: decl };

			// In un contenitore a flex o a griglia lo spazio fra i figli lo
			// decide `gap`: i margini del browser si sommerebbero. Il perche'
			// per esteso sta nel gemello PHP, Builder::rules_for().
			if ( decl.display === 'flex' || decl.display === 'grid' ) {
				fuori[ schermo ] = {
					...fuori[ schermo ],
					[ `:where(${ classe }) > *` ]: { 'margin-block': '0' },
				};
			}
		}

		/*
		 * Le altre regole sui figli, tutte sullo stesso giro perche
		 * finiscono sullo stesso selettore - `:where(.x) > *` lo scrive gia
		 * il reset dei margini - e assegnando si cancellerebbero a vicenda:
		 *
		 * - fin dove arriva il contenuto, che fa a meno del contenitore
		 *   dentro al contenitore;
		 * - l ordine dei pezzi, scritto dal gruppo perche un pezzo non sa di
		 *   essere il terzo.
		 */
		const suiFigli = {};

		for ( const gruppo of [
			regoleLarghezzaContenuto( style, schermo, classe ),
			regoleOrdineContenuto( style, schermo, classe ),
		] ) {
			for ( const [ dove, cosa ] of Object.entries( gruppo ) ) {
				suiFigli[ dove ] = { ...( suiFigli[ dove ] || {} ), ...cosa };
			}
		}

		for ( const [ dove, cosa ] of Object.entries( suiFigli ) ) {
			// Si FONDE, non si sostituisce: `:where(.x) > *` lo scrive gia il
			// reset dei margini quando il contenitore e flex o grid.
			fuori[ schermo ] = {
				...( fuori[ schermo ] || {} ),
				[ dove ]: { ...( ( fuori[ schermo ] || {} )[ dove ] || {} ), ...cosa },
			};
		}

		if ( Object.keys( velo ).length ) {
			fuori[ schermo ] = { ...( fuori[ schermo ] || {} ), [ `${ base }::before` ]: velo };
		}

		// Sfondo e ombra da ancorata: un selettore a parte, che vale solo
		// mentre la classe c e. La mette e la toglie il JavaScript.
		const ancorata = schermo === 'desktop' ? dichiarazioniAncorata( style ) : {};

		if ( Object.keys( ancorata ).length ) {
			fuori[ schermo ] = { ...( fuori[ schermo ] || {} ), [ `${ base }.is-ancorata` ]: ancorata };
		}
	}

	const hover = dichiarazioni( style, 'desktop', 'hover' );

	if ( Object.keys( hover ).length ) {
		fuori.desktop = { ...( fuori.desktop || {} ), [ selettoreHover( style, base ) ]: hover };
	}

	return fuori;
}

/**
 * Il selettore sotto cui vanno le dichiarazioni del passaggio del mouse.
 *
 * Gemello di Builder::hover_selector() in PHP, dove sta anche il perche' del
 * `:where()` attorno all antenato: senza, il gruppo vincerebbe sul passaggio
 * del mouse del blocco stesso.
 *
 * @param {Object} style Contenuto di emmeStyle.
 * @param {string} base  Selettore del blocco, classe doppia.
 * @return {string} Il selettore.
 */
function selettoreHover( style, base ) {
	const scatto = style?.hover?.trigger || '';
	const gruppo = `:where([data-emme-hov]:hover) ${ base }`;

	if ( scatto === 'gruppo' ) {
		return gruppo;
	}

	if ( scatto === 'altri' ) {
		return `${ gruppo }:not(:hover)`;
	}

	return `${ base }:hover`;
}

/**
 * Il foglio di stile di un singolo blocco, pronto da mettere in pagina.
 *
 * E' il gemello di Builder::stylesheet(), ma per un blocco solo: nell'editor
 * ogni blocco porta con se' le proprie regole, cosi' i punti di rottura si
 * vedono davvero quando si cambia l'anteprima a tablet o telefono. E' questa
 * la differenza con il passo precedente, dove l'editor mostrava solo il
 * desktop.
 *
 * @param {string} emmeId      Identificativo del blocco.
 * @param {Object} style       Contenuto di emmeStyle.
 * @param {Object} breakpoints Larghezze massime di tablet e telefono.
 * @return {string} Il CSS.
 */
export function foglioBlocco( emmeId, style, breakpoints ) {
	const regole = regoleBlocco( emmeId, style );

	const scrivi = ( selettori ) =>
		Object.entries( selettori || {} )
			.map(
				( [ selettore, decl ] ) =>
					`${ selettore }{${ Object.entries( decl )
						.map( ( [ p, v ] ) => `${ p }:${ v }` )
						.join( ';' ) };}`
			)
			.join( '' );

	let css = scrivi( regole.desktop );

	for ( const schermo of [ 'tablet', 'mobile' ] ) {
		const dentro = scrivi( regole[ schermo ] );

		if ( dentro ) {
			css += `@media (max-width:${ parseInt( breakpoints?.[ schermo ], 10 ) || ( schermo === 'tablet' ? 1024 : 767 ) }px){${ dentro }}`;
		}
	}

	return css;
}

/**
 * Converte le dichiarazioni nel formato che React vuole per l'attributo style.
 *
 * React vuole i nomi in minuscolo con la maiuscola interna (paddingTop) invece
 * dei trattini (padding-top).
 *
 * @param {Object} style   Contenuto di emmeStyle.
 * @param {string} schermo Schermo da rappresentare.
 * @return {Object} Oggetto pronto per l'attributo style di React.
 */
export function stileInline( style, schermo = 'desktop' ) {
	const fuori = {};

	for ( const [ proprieta, valore ] of Object.entries( dichiarazioni( style, schermo ) ) ) {
		const camel = proprieta.replace( /-([a-z])/g, ( _, lettera ) => lettera.toUpperCase() );
		fuori[ camel ] = valore;
	}

	return fuori;
}
