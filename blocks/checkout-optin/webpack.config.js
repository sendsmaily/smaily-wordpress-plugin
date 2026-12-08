const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const WooCommerceDependencyExtractionWebpackPlugin = require( '@woocommerce/dependency-extraction-webpack-plugin' );
const MiniCssExtractPlugin = require( 'mini-css-extract-plugin' );

// Remove SASS rule from the default config so we can define our own.
const defaultRules = defaultConfig.module.rules.filter( ( rule ) => {
	return String( rule.test ) !== String( /\.(sc|sa)ss$/ );
} );

module.exports = {
	...defaultConfig,
	entry: {
		'smaily-checkout-optin-block': path.resolve(
			process.cwd(),
			'src',
			'index.js'
		),
		'smaily-checkout-optin-block-frontend': path.resolve(
			process.cwd(),
			'src',
			'frontend.js'
		),
	},
	module: {
		...defaultConfig.module,
		rules: [
			...defaultRules,
			{
				test: /\.(sc|sa)ss$/,
				exclude: /node_modules/,
				use: [
					MiniCssExtractPlugin.loader,
					{ loader: 'css-loader', options: { importLoaders: 1 } },
					{
						loader: 'sass-loader',
						options: {
							sassOptions: {
								includePaths: [ 'src/css' ],
								loadPaths: [ 'src/css', '.' ],
							},
							additionalData: ( content, loaderContext ) => {
								const { resourcePath, rootContext } =
									loaderContext;
								const relativePath = path.relative(
									rootContext,
									resourcePath
								);

								if ( relativePath.startsWith( 'src/css/' ) ) {
									return content;
								}

								// Add code here to prepend to all .scss/.sass files.
								return content;
							},
						},
					},
				],
			},
		],
	},
	plugins: [
		...defaultConfig.plugins.filter(
			( plugin ) =>
				plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
		),
		// The WooCommerce plugin predates React's JSX runtime and would
		// bundle a copy of it: load WordPress's own (6.6+) instead.
		new WooCommerceDependencyExtractionWebpackPlugin( {
			requestToExternal: ( request ) =>
				request === 'react/jsx-runtime' ? 'ReactJSXRuntime' : undefined,
			requestToHandle: ( request ) =>
				request === 'react/jsx-runtime'
					? 'react-jsx-runtime'
					: undefined,
		} ),
		new MiniCssExtractPlugin( {
			filename: `[name].css`,
		} ),
	],
};
