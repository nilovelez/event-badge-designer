// The default configuration of @wordpress/scripts, with one change: PDF.js
// uses import.meta.url in code that only runs in Node.js, and webpack replaces
// it with the path of the file on the computer that makes the build. A fixed
// value keeps that path out of the plugin.
const { DefinePlugin } = require( 'webpack' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	plugins: [
		...defaultConfig.plugins,
		new DefinePlugin( { 'import.meta.url': JSON.stringify( 'file:///' ) } ),
	],
};
