const defaultConfig = require('@wordpress/scripts/config/webpack.config');
const WooCommerceDependencyExtractionWebpackPlugin = require('@woocommerce/dependency-extraction-webpack-plugin');

const baseConfig = Array.isArray(defaultConfig) ? defaultConfig[0] : defaultConfig;

module.exports = {
	...baseConfig,
	entry: {
		'storefront': './src/storefront/index.js',
	},
	plugins: [
		...baseConfig.plugins.filter(
			(plugin) =>
				plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
		),
		new WooCommerceDependencyExtractionWebpackPlugin(),
	],
};

