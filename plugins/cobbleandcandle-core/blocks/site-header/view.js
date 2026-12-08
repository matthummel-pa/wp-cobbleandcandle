/**
 * Site Header front end (Interactivity API), store "cobbleandcandle/site-header": the mobile drawer (HANDOFF §8).
 * Opening it moves focus in, makes the rest of the page inert and stops it scrolling; Esc, the close button and focus
 * leaving by Tab are handled here, and focus goes back to the menu button on close.
 *
 * The utility bar (location switcher, open-now status, phone) is the shared "cobbleandcandle/site" store.
 *
 * Context (from the server): { open }.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
const withSyncEvent = interactivity.withSyncEvent ?? ( ( action ) => action );

const FOCUSABLE =
	'a[href],button:not([disabled]),input:not([disabled]),select,textarea,[tabindex]:not([tabindex="-1"])';

/**
 * The header block's root, from any element inside it.
 *
 * @param {Element} element An element inside the block.
 * @return {Element} The root.
 */
const rootOf = ( element ) =>
	element.closest( '[data-wp-interactive="cobbleandcandle/site-header"]' );

/**
 * Lock or free the page behind the drawer: no scrolling, and every top-level part of the page except the one that
 * holds the drawer (the header template part) goes inert.
 *
 * @param {Element} root   The header block.
 * @param {boolean} locked Lock or free.
 */
function lockPage( root, locked ) {
	document.body.style.overflow = locked ? 'hidden' : '';
	document.querySelectorAll( '.wp-site-blocks > *' ).forEach( ( el ) => {
		if ( ! el.contains( root ) ) {
			el.inert = locked;
		}
	} );
}

const { actions } = store( 'cobbleandcandle/site-header', {
	actions: {
		openDrawer() {
			const context = getContext();
			const root = rootOf( getElement().ref );
			context.open = true;
			lockPage( root, true );
			// After the drawer is shown: focus its first control.
			window.requestAnimationFrame( () =>
				root
					.querySelector( '.drawer' )
					?.querySelector( FOCUSABLE )
					?.focus()
			);
		},

		closeDrawer() {
			const context = getContext();
			if ( ! context.open ) {
				return;
			}
			const root = rootOf( getElement().ref );
			context.open = false;
			lockPage( root, false );
			window.requestAnimationFrame( () =>
				root.querySelector( '.hdr-burger' )?.focus()
			);
		},

		/* Esc anywhere closes it (the location switcher stops its own Esc first). */
		escape( event ) {
			if ( event.key === 'Escape' ) {
				actions.closeDrawer();
			}
		},

		/* Tab and Shift+Tab wrap inside the open drawer. */
		trap: withSyncEvent( ( event ) => {
			if ( event.key !== 'Tab' ) {
				return;
			}
			const items = [
				...getElement().ref.querySelectorAll( FOCUSABLE ),
			].filter( ( el ) => el.offsetParent );
			const first = items[ 0 ];
			const last = items[ items.length - 1 ];
			const active = getElement().ref.ownerDocument.activeElement;
			if ( event.shiftKey && active === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && active === last ) {
				event.preventDefault();
				first.focus();
			}
		} ),
	},
} );
