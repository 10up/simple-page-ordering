/**
 * ESLint flat config. Extends the `@wordpress/scripts` default config.
 */

/**
 * WordPress dependencies
 */
import defaultConfig from '@wordpress/scripts/config/eslint.config.cjs';

export default [
	{
		ignores: [
			'artifacts/**',
			'dist/**',
			'node_modules/**',
			'release/**',
			'vendor/**',
		],
	},
	...defaultConfig,
	{
		files: [ 'assets/js/src/**/*.js' ],
		languageOptions: {
			globals: {
				// Core's inline editing script, on the same screen.
				inlineEditPost: 'readonly',
				jQuery: 'readonly',
				Node: 'readonly',
			},
		},
	},
];
