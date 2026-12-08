/**
 * The "cobbleandcandle/share" Interactivity API store: the copy-link button and the device's own share sheet on share
 * rows (resources/views/partials/share-links.blade.php, used by Event Details and Post Article). The service links
 * are plain anchors to each service's share page, so they need no script.
 *
 * Context (from the server): { url, title, text, copied, note }.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext } = interactivity;

const NOTE_MS = 4000;
const timers = new WeakMap();

/**
 * Show a short note under the buttons, then clear it.
 *
 * @param {Object} context The share row's context.
 * @param {string} text    The note.
 */
function say( context, text ) {
	context.note = text;
	window.clearTimeout( timers.get( context ) );
	timers.set(
		context,
		window.setTimeout( () => {
			context.note = '';
		}, NOTE_MS )
	);
}

store( 'cobbleandcandle/share', {
	state: {
		/** Only in the browser, so the server keeps the share-sheet button hidden. */
		get canShare() {
			return typeof window.navigator.share === 'function';
		},
	},
	actions: {
		*copy() {
			const context = getContext();
			try {
				yield window.navigator.clipboard.writeText( context.url );
				say( context, context.copied );
			} catch {
				say( context, context.url ); // No clipboard access: show the link so it can be copied by hand.
			}
		},
		*native() {
			const context = getContext();
			const { url, title, text } = context;
			try {
				yield window.navigator.share( { title, text, url } );
			} catch ( error ) {
				// Cancelling the sheet is not an error. Anything else: show the link so it can be copied by hand.
				if ( error?.name !== 'AbortError' ) {
					say( context, url );
				}
			}
		},
	},
} );
