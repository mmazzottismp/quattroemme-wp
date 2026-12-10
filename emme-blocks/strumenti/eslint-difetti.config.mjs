/**
 * Le regole che trovano i DIFETTI, non la formattazione.
 *
 * Perche' esiste questo file e non si usa `npm run lint:js`: quello porta con
 * se' tutta la configurazione di WordPress, prettier compreso, e su questo
 * progetto da' novecento segnalazioni di spazi e di virgole. Dentro a
 * novecento righe una vera non si vede, quindi nessuno lo lancia, quindi non
 * serve a niente.
 *
 * Qui dentro ci sono solo le regole che trovano codice che **si rompe
 * eseguendolo**. L'11/11/2026 una di queste - `no-shadow` - avrebbe trovato
 * in un secondo un difetto che invece ha fatto comparire «This block has
 * encountered an error» su ogni campo del modulo: la funzione di aiuto si
 * chiamava `righe` come un attributo, l'attributo la copriva, e da li' in poi
 * `righe( opzioni )` voleva dire `6( opzioni )`.
 *
 * Si lancia da solo dentro tests/prove.ps1.
 */

import globals from 'globals';
import react from 'eslint-plugin-react';

export default [
	{
		files: [ 'src/**/*.js', 'shared/**/*.js', 'strumenti/**/*.mjs' ],

		// Senza questo, ESLint non sa che il JSX usa i nomi importati e li
		// segnala tutti come «dichiarati e mai usati».
		plugins: { react },

		languageOptions: {
			// «latest» e non un anno: serve a leggere gli import con
			// `with { type: 'json' }`, che e' come si legge un file JSON.
			ecmaVersion: 'latest',
			sourceType: 'module',
			parserOptions: {
				ecmaFeatures: { jsx: true },
			},
			globals: {
				...globals.browser,
				...globals.node,
				wp: 'readonly',
			},
		},

		rules: {
			// Quello che sta dentro al JSX conta come usato.
			'react/jsx-uses-vars': 'error',
			'react/jsx-uses-react': 'error',

			// Un nome che ne copre un altro. E' il difetto dell'11/11/2026.
			'no-shadow': 'error',

			// Una variabile dichiarata e mai usata e' quasi sempre il segno
			// che qualcosa e' stato rinominato a meta'.
			'no-unused-vars': [ 'error', { args: 'none', varsIgnorePattern: '^_' } ],

			// Un nome che non esiste: errore sicuro appena quella riga gira.
			'no-undef': 'error',

			// Il resto sono tutti casi in cui il codice fa qualcosa di diverso
			// da quello che sembra scritto.
			'no-const-assign': 'error',
			'no-dupe-args': 'error',
			'no-dupe-keys': 'error',
			'no-duplicate-case': 'error',
			'no-func-assign': 'error',
			'no-import-assign': 'error',
			'no-redeclare': 'error',
			'no-self-assign': 'error',
			'no-self-compare': 'error',
			'no-sparse-arrays': 'error',
			'no-unreachable': 'error',
			'no-unsafe-negation': 'error',
			'use-isnan': 'error',
			'valid-typeof': 'error',
		},
	},
];
