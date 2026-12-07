/**
 * @wordpress/scripts config, extended by one entry.
 *
 * The defaults build every blocks/<name>/block.json that names an editorScript or viewScriptModule into build/<name>/.
 * This adds js/site-store.js as a script module of its own (build/site-store.js): the shared "cobbleandcandle/site"
 * Interactivity store (current location, open-now status) that several blocks bind to. It is registered once as the
 * module "@cobbleandcandle/site" (includes/interactivity.php), so it never ends up copied inside each block's view.js.
 */
const path = require( 'path' );
const [ scriptConfig, moduleConfig ] = require( '@wordpress/scripts/config/webpack.config' );

module.exports = [
	scriptConfig,
	{
		...moduleConfig,
		entry: async () => ( {
			...( typeof moduleConfig.entry === 'function' ? await moduleConfig.entry() : moduleConfig.entry ),
			'site-store': path.resolve( __dirname, 'js/site-store.js' ),
		} ),
	},
];
