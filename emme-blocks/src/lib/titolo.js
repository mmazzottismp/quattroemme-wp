/**
 * Mette un segno accanto al titolo dei pannelli che hanno qualcosa impostato.
 *
 * Serve a vedere a colpo d'occhio dove si e' gia' messo mano, senza doverli
 * aprire tutti. Con nove pannelli chiusi, trovare quello che si cerca
 * altrimenti diventa una caccia.
 *
 * @param {string}  titolo    Titolo del pannello.
 * @param {boolean} haValori  Vero se il gruppo contiene impostazioni.
 * @return {string} Il titolo, con il segno se serve.
 */
export function segna( titolo, haValori ) {
	return haValori ? `${ titolo } •` : titolo;
}
