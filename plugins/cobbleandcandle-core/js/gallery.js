/**
 * The "cobbleandcandle/gallery" Interactivity API store: category chips over a photo grid, and a <dialog> lightbox
 * with previous / next, arrow keys (reading direction aware), Esc, and focus back on the photo that opened it.
 * Shared by the Gallery Grid and Room Details blocks (script module "@cobbleandcandle/gallery").
 *
 * Every tile is a real link to the full image, so the grid works and is crawlable without JavaScript. The filter only
 * toggles `hidden` on `.gitem` tiles and `aria-pressed` on the chips; those elements carry no directives, so a
 * re-render never undoes it. Each gallery's state is its own context, so two galleries on a page stay independent.
 *
 * Markup contract (see resources/views/blocks/gallery-grid.blade.php):
 * - root:  data-wp-interactive="cobbleandcandle/gallery", context { filter, index, caption, count },
 *          data-wp-watch="callbacks.applyFilter" (only where there are chips)
 * - chips: button[data-cat] with data-wp-on--click="actions.filter"
 * - tiles: li.gitem[data-cat] > .gbtn[data-full] with data-wp-on--click="actions.open"
 * - lightbox: dialog.lb with .lb-media, and buttons calling actions.close / actions.prev / actions.next
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
// WordPress 6.8+ wants actions that use the live event wrapped in withSyncEvent().
const withSyncEvent = interactivity.withSyncEvent ?? ( ( action ) => action );

/** The element that opened each gallery's lightbox, to return focus to. */
const openers = new WeakMap();

const rootOf = ( element ) =>
	element.closest( '[data-wp-interactive="cobbleandcandle/gallery"]' );
const tilesOf = ( root ) => [
	...root.querySelectorAll( '.gitem:not([hidden]) .gbtn' ),
];
const isRtl = ( element ) =>
	window.getComputedStyle( element ).direction === 'rtl';

/**
 * Whether a tile shows under a filter. Pure, for tests.
 *
 * @param {string} filter 'all' or a category slug.
 * @param {string} cat    The tile's category slug ('' = none).
 * @return {boolean} Shown.
 */
export const tileShown = ( filter, cat ) => filter === 'all' || filter === cat;

/**
 * Show photo i (wraps around) in the open lightbox.
 *
 * @param {Element} root    Gallery root.
 * @param {Object}  context Its context.
 * @param {number}  i       Index among the visible tiles.
 */
function show( root, context, i ) {
	const tiles = tilesOf( root );
	if ( ! tiles.length ) {
		return;
	}
	const index = ( i + tiles.length ) % tiles.length;
	const tile = tiles[ index ];
	const media = tile.querySelector( '.media' )?.cloneNode( true );
	const img = media?.querySelector( 'img' );
	if ( img && tile.dataset.full ) {
		// The full-size file, not the grid's srcset candidate.
		img.removeAttribute( 'srcset' );
		img.removeAttribute( 'sizes' );
		img.loading = 'eager';
		img.src = tile.dataset.full;
	}
	root.querySelector( '.lb-media' )?.replaceChildren(
		...( media ? [ media ] : [] )
	);
	context.index = index;
	context.caption = tile.querySelector( '.gcap' )?.textContent || '';
	context.count = `${ index + 1 } / ${ tiles.length }`;
}

store( 'cobbleandcandle/gallery', {
	actions: {
		/** A chip: show one category, or all (data-cat="all"). */
		filter() {
			getContext().filter = getElement().ref.dataset.cat || 'all';
		},

		/** A tile: open the lightbox on it instead of following the link. */
		open: withSyncEvent( ( event ) => {
			event.preventDefault();
			const tile = getElement().ref;
			const root = rootOf( tile );
			const context = getContext();
			openers.set( root, tile );
			show( root, context, tilesOf( root ).indexOf( tile ) );
			root.querySelector( 'dialog.lb' )?.showModal();
		} ),

		prev() {
			const root = rootOf( getElement().ref );
			const context = getContext();
			show( root, context, context.index - 1 );
		},

		next() {
			const root = rootOf( getElement().ref );
			const context = getContext();
			show( root, context, context.index + 1 );
		},

		close() {
			rootOf( getElement().ref ).querySelector( 'dialog.lb' )?.close();
		},

		/**
		 * Arrow keys follow the reading direction. Esc is the dialog's own.
		 *
		 * @param {KeyboardEvent} event Key event.
		 */
		keys( event ) {
			const root = rootOf( getElement().ref );
			const context = getContext();
			const step = isRtl( root ) ? -1 : 1;
			if ( event.key === 'ArrowRight' ) {
				show( root, context, context.index + step );
			} else if ( event.key === 'ArrowLeft' ) {
				show( root, context, context.index - step );
			}
		},

		/** The dialog closed (button, Esc or backdrop): empty it and return focus. */
		closed() {
			const root = rootOf( getElement().ref );
			root.querySelector( '.lb-media' )?.replaceChildren();
			const opener = openers.get( root );
			// After the dialog's own focus restore, so the tile that opened it always gets focus back.
			window.requestAnimationFrame( () => opener?.focus() );
		},
	},

	callbacks: {
		/** Apply the current filter to the chips and tiles. Runs on hydration and whenever the filter changes. */
		applyFilter() {
			const { filter } = getContext();
			const root = getElement().ref;
			root.querySelectorAll( 'button[data-cat]' ).forEach( ( chip ) => {
				chip.setAttribute(
					'aria-pressed',
					String( chip.dataset.cat === filter )
				);
			} );
			root.querySelectorAll( '.gitem' ).forEach( ( item ) => {
				item.hidden = ! tileShown( filter, item.dataset.cat || '' );
			} );
		},
	},
} );
