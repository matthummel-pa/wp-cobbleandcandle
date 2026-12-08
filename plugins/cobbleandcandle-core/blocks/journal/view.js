/**
 * Journal front end (Interactivity API), store "cobbleandcandle/journal": categories, sort, search and page numbers
 * swap the posts in place with a short fade, and the address, title and back button follow. Real links and a real
 * search form stay in the markup, so without JavaScript (or on any error) the browser simply follows them.
 *
 * The swapped parts (data-j="head|feature|grid|extras|sort") hold plain server markup with no directives, so they are
 * replaced as DOM; nothing reactive renders inside them. A screen-reader status line announces the new list.
 *
 * Context (from the server): { statusOne, statusOther } ("%d post" / "%d posts").
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
const withSyncEvent = interactivity.withSyncEvent ?? ( ( action ) => action );

const ROOT = '[data-wp-interactive="cobbleandcandle/journal"]';
const REGIONS = [ 'head', 'feature', 'grid', 'extras' ];
const FADE_MS = 200;
const caches = new WeakMap(); // Journal root => Map( href => parsed document ), for this page view.
const busy = new WeakSet(); // Journal roots mid-swap.
const leaving = new WeakSet(); // Journal roots whose pending swap was replaced by a full page load.

/**
 * A fetched journal page, parsed (cached per Journal block for the page view).
 *
 * @param {Element} root The journal block root.
 * @param {string}  href Address.
 * @return {Promise<Document>} The page.
 */
async function fetchDoc( root, href ) {
	if ( ! caches.has( root ) ) {
		caches.set( root, new Map() );
	}
	const pages = caches.get( root );
	if ( ! pages.has( href ) ) {
		const res = await window.fetch( href, {
			headers: { 'X-Requested-With': 'fetch' },
		} );
		if ( ! res.ok ) {
			throw new Error( 'bad response' );
		}
		pages.set(
			href,
			new window.DOMParser().parseFromString(
				await res.text(),
				'text/html'
			)
		);
	}
	return pages.get( href );
}

/**
 * Copy a fresh part's children into the live part.
 *
 * @param {Element|null} live  Element on the page.
 * @param {Element|null} fresh Matching element from the fetched page.
 */
function swap( live, fresh ) {
	if ( live && fresh ) {
		live.replaceChildren(
			...[ ...fresh.childNodes ].map( ( n ) =>
				document.importNode( n, true )
			)
		);
	}
}

/**
 * Which persistent controls a journal root has (they stay outside the swapped parts).
 *
 * @param {Element} el A journal root.
 * @return {string} A signature to compare.
 */
function controls( el ) {
	return [ '[data-j="chips"]', '[data-j="sort"]', '.jsearch' ]
		.map( ( sel ) => ( el.querySelector( sel ) ? '1' : '0' ) )
		.join( '' );
}

/**
 * Leave the swap for a full page load.
 *
 * @param {Element} root The journal block root.
 * @param {string}  href Address.
 */
function leave( root, href ) {
	leaving.add( root );
	window.location.href = href;
}

/**
 * Show another journal page in place.
 *
 * @param {Element}      root    The journal block root.
 * @param {Object}       context Its context.
 * @param {string}       href    Address to show.
 * @param {boolean}      push    Add a history entry.
 * @param {Element|null} from    The link that was followed, for focus.
 */
async function go( root, context, href, push, from = null ) {
	if ( busy.has( root ) ) {
		return;
	}
	busy.add( root );
	leaving.delete( root );
	const box = root.querySelector( '.jsearch input[type="search"]' );
	const typed = box ? box.value : '';
	const reduce = window.matchMedia(
		'(prefers-reduced-motion: reduce)'
	).matches;
	const fading = [ ...root.querySelectorAll( '.jfade' ) ];
	fading.forEach( ( el ) => el.classList.add( 'is-fading' ) );
	try {
		const [ doc ] = await Promise.all( [
			fetchDoc( root, href ),
			new Promise( ( r ) =>
				window.setTimeout( r, reduce ? 0 : FADE_MS )
			),
		] );
		if ( ! root.isConnected || leaving.has( root ) ) {
			return; // Removed from the page, or a full page load replaced this swap.
		}
		// The matching block on the fetched page: the same position among Journal blocks, else the first one.
		const position = [ ...document.querySelectorAll( ROOT ) ].indexOf(
			root
		);
		const all = doc.querySelectorAll( ROOT );
		const next = all[ position ] || all[ 0 ];
		if ( ! next || controls( next ) !== controls( root ) ) {
			throw new Error( 'not the same journal' );
		}
		REGIONS.forEach( ( key ) =>
			swap(
				root.querySelector( `[data-j="${ key }"]` ),
				next.querySelector( `[data-j="${ key }"]` )
			)
		);

		// Chips keep their place (and focus); only which one is current changes.
		const chipLinks = [ ...next.querySelectorAll( '[data-j="chips"] a' ) ];
		root.querySelectorAll( '[data-j="chips"] a' ).forEach( ( a ) => {
			const match = chipLinks.find(
				( c ) => c.getAttribute( 'href' ) === a.getAttribute( 'href' )
			);
			if ( match && match.hasAttribute( 'aria-current' ) ) {
				a.setAttribute(
					'aria-current',
					match.getAttribute( 'aria-current' )
				);
			} else {
				a.removeAttribute( 'aria-current' );
			}
		} );

		// Sort links are replaced; focus returns to the same position.
		const sort = root.querySelector( '[data-j="sort"]' );
		const wasSort = from && from.closest( '[data-j="sort"]' );
		const index = wasSort
			? [ ...from.parentNode.children ].indexOf( from )
			: -1;
		swap( sort, next.querySelector( '[data-j="sort"]' ) );
		if ( index > -1 ) {
			sort.querySelectorAll( 'a' )[ index ]?.focus();
		}

		const freshBox = next.querySelector( '.jsearch input[type="search"]' );
		if ( box && freshBox && box.value === typed ) {
			// Only when the visitor has not typed in the box while the page loaded.
			box.value = freshBox.value;
		}
		document.title = doc.title;
		if ( push ) {
			window.history.pushState( { journal: true }, '', href );
		}

		const count = root.querySelectorAll( '.jgrid .jcard, .jfeat' ).length;
		const template =
			( count === 1 ? context.statusOne : context.statusOther ) || '%d';
		root.querySelector( '[data-j="status"]' ).textContent =
			( root.querySelector( '[data-j="head"] h1' )?.textContent || '' ) +
			' · ' +
			template.replace( '%d', count );

		if ( from && from.closest( '.jpages' ) ) {
			// The page-number link was replaced: put focus back at the top of the posts, so keyboard users keep their place.
			root.querySelector( '.jr-list' )?.scrollIntoView( {
				behavior: reduce ? 'auto' : 'smooth',
				block: 'start',
			} );
			root.querySelector( '[data-j="posts-heading"]' )?.focus( {
				preventScroll: true,
			} );
		}
	} catch {
		if ( root.isConnected && ! leaving.has( root ) ) {
			leave( root, href );
		}
	} finally {
		window.requestAnimationFrame( () =>
			fading.forEach( ( el ) => el.classList.remove( 'is-fading' ) )
		);
		busy.delete( root );
	}
}

store( 'cobbleandcandle/journal', {
	actions: {
		/* Category chips, sort links and page numbers. */
		link: withSyncEvent( ( event ) => {
			const a = event.target.closest( 'a' );
			if (
				! a ||
				event.defaultPrevented ||
				event.button !== 0 ||
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}
			if ( ! a.closest( '[data-j="chips"], [data-j="sort"], .jpages' ) ) {
				return;
			}
			const url = new URL( a.href, window.location.href );
			if ( url.origin !== window.location.origin ) {
				return;
			}
			event.preventDefault();
			const root = getElement().ref;
			if ( busy.has( root ) ) {
				leave( root, url.href ); // A click during a swap just opens the page.
				return;
			}
			go( root, getContext(), url.href, true, a );
		} ),

		/* The journal search form. */
		search: withSyncEvent( ( event ) => {
			const form = event.target.closest( '.jsearch' );
			if ( ! form ) {
				return;
			}
			const root = getElement().ref;
			if ( busy.has( root ) ) {
				leaving.add( root ); // A search during a swap: the form's own GET goes ahead and retires the swap.
				return;
			}
			event.preventDefault();
			const url = new URL( form.action, window.location.href );
			url.search = '';
			new window.FormData( form ).forEach( ( v, k ) =>
				url.searchParams.set( k, v )
			);
			go( root, getContext(), url.href, true );
		} ),
	},
	callbacks: {
		/* Back and forward between swapped pages. */
		init() {
			const root = getElement().ref;
			const context = getContext();
			window.history.replaceState(
				{ ...( window.history.state || {} ), journal: true },
				'',
				window.location.href
			);
			const onPop = ( event ) => {
				if ( event.state && event.state.journal ) {
					go( root, context, window.location.href, false );
				}
			};
			window.addEventListener( 'popstate', onPop );
			return () => window.removeEventListener( 'popstate', onPop );
		},
	},
} );
