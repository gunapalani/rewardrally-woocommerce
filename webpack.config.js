const defaultConfig = require('@wordpress/scripts/config/webpack.config');
const WooCommerceDependencyExtractionWebpackPlugin = require('@woocommerce/dependency-extraction-webpack-plugin');

const baseConfig = Array.isArray(defaultConfig) ? defaultConfig[0] : defaultConfig;

module.exports = {
	...baseConfig,
	entry: {
		'admin-page': './src/admin-page/index.js',
		'storefront': './src/storefront/index.js',
		'admin-settings': './src/admin-settings/index.js',
	},
	plugins: [
		...baseConfig.plugins.filter(
			(plugin) =>
				plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
		),
		new WooCommerceDependencyExtractionWebpackPlugin(),
	],
};

