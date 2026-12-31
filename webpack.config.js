const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const MiniCSSExtractPlugin = require( 'mini-css-extract-plugin' );
const path = require( 'path' );

// The plugin loads dist/js/simple-page-ordering.js and dist/css/simple-page-ordering.css (class-simple-page-ordering.php).
module.exports = {
	...defaultConfig,
	entry: {
		'simple-page-ordering': path.resolve(
			process.cwd(),
			'assets/js/src',
			'simple-page-ordering.js'
		),
	},
	output: {
		...defaultConfig.output,
		path: path.resolve( process.cwd(), 'dist' ),
		filename: 'js/[name].js',
	},
	plugins: [
		// Swap the default CSS extraction (dist/[name].css) for dist/css/, and
		// drop the RTL stylesheet, which the plugin doesn't enqueue.
		...defaultConfig.plugins.filter(
			( plugin ) =>
				! ( plugin instanceof MiniCSSExtractPlugin ) &&
				plugin.constructor.name !== 'RtlCssPlugin'
		),
		new MiniCSSExtractPlugin( { filename: 'css/[name].css' } ),
	],
};
