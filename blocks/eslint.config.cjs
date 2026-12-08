/**
 * ESLint config of the block workspaces (ESLint 10 flat config).
 *
 * `wp-scripts lint-js` uses its own default config unless the workspace has
 * an `eslint.config.cjs`, so each workspace has one that loads this file.
 * On top of the WordPress preset it keeps what the wp-scripts 27 setup did:
 * WordPress and WooCommerce packages are runtime externals (the build turns
 * them into `wp.*` / `wc.*` globals), so they need not be installed or
 * listed, and the unit tests are Jest tests.
 */
const wpPlugin = require( '@wordpress/eslint-plugin' );
const jestPlugin = require( 'eslint-plugin-jest' );

// The WordPress packages a block bundles itself are not externals.
const externals =
	'^@wordpress/(?!(icons|interface|style-engine))|^@woocommerce/';

module.exports = [
	{ ignores: [ '**/build/**', '**/node_modules/**', '**/vendor/**' ] },
	...wpPlugin.configs.recommended,
	{
		languageOptions: {
			parserOptions: {
				requireConfigFile: false,
				babelOptions: {
					presets: [
						require.resolve( '@wordpress/babel-preset-default' ),
					],
				},
			},
		},
		settings: {
			'import/internal-regex': externals,
		},
		rules: {
			'import/no-unresolved': [ 'error', { ignore: [ externals ] } ],
		},
	},
	{
		...jestPlugin.configs[ 'flat/recommended' ],
		files: [ '**/__tests__/**/*.js' ],
	},
];
