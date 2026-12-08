/**
 * Jest config of the block workspaces' unit tests. Since wp-scripts 36,
 * `wp-scripts test-unit-jest` runs the project's Jest without WordPress's
 * defaults, so a workspace with tests loads this file from its own
 * `jest.config.cjs`.
 */
module.exports = {
	preset: '@wordpress/jest-preset-default',
	transform: {
		'\\.[jt]sx?$': [
			'babel-jest',
			{ presets: [ '@wordpress/babel-preset-default' ] },
		],
	},
};
