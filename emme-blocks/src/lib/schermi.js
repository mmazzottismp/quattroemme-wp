/**
 * Gli schermi previsti dal sistema di controlli.
 *
 * Il desktop e la base: le sue impostazioni valgono ovunque. Tablet e telefono
 * sovrascrivono solo quello che dichiarano esplicitamente.
 */

import { __ } from '@wordpress/i18n';

export const SCHERMI = [
	{ chiave: 'desktop', etichetta: __( 'Desktop', 'emme-blocks' ) },
	{ chiave: 'tablet', etichetta: __( 'Tablet', 'emme-blocks' ) },
	{ chiave: 'mobile', etichetta: __( 'Phone', 'emme-blocks' ) },
];

export const SCHERMO_PREDEFINITO = 'desktop';

/**
 * WordPress chiama gli schermi con l'iniziale maiuscola e in inglese.
 * Questa tabella traduce i suoi nomi nei nostri.
 */
export const DA_WORDPRESS = {
	Desktop: 'desktop',
	Tablet: 'tablet',
	Mobile: 'mobile',
};
