/**
 * @wordpress/scripts config, extended by the shared store entries.
 *
 * The defaults build every blocks/<name>/block.json that names an editorScript or viewScriptModule into build/<name>/.
 * This adds the shared Interactivity stores as script modules of their own, each registered once
 * (includes/interactivity.php) so it never ends up copied inside each block's view.js:
 * - js/site-store.js -> build/site-store.js, module "@cobbleandcandle/site" (current location, open-now status);
 * - js/gallery.js    -> build/gallery.js, module "@cobbleandcandle/gallery" (photo filter and lightbox);
 * - js/share.js      -> build/share.js, module "@cobbleandcandle/share" (copy link, device share sheet);
 * - js/newsletter.js -> build/newsletter.js, module "@cobbleandcandle/newsletter" (forms that send in place).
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
			gallery: path.resolve( __dirname, 'js/gallery.js' ),
			share: path.resolve( __dirname, 'js/share.js' ),
			newsletter: path.resolve( __dirname, 'js/newsletter.js' ),
		} ),
	},
];
