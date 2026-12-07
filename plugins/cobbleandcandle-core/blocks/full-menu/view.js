/**
 * Full Menu front end (Interactivity API): dietary filters (AND logic), allergens to avoid, search, list or photo
 * layout, print, menu tabs and section scrollspy. Dishes not served at the visitor's location are hidden too, so the
 * filter follows the shared "cobbleandcandle/site" store's current location.
 *
 * The server renders every dish; the filter only toggles `hidden` on rows (`.mrow`, `.dish`) and sections (`.mcat`).
 * Those elements carry no directives, so a re-render never puts them back. The block's own state lives in its
 * context (data-wp-context), so two menus on one page filter independently.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
const withSyncEvent = interactivity.withSyncEvent ?? ( ( action ) => action );

const VIEW_KEY = 'cobble-menu-view';
const SEARCH_DELAY = 150;
const searchTimers = new WeakMap();

const site = store( 'cobbleandcandle/site' );
const rootOf = ( element ) => element.closest( '.section--menu' );

/**
 * Which rows the filters hide. Pure, so it can be unit tested without a DOM.
 *
 * @param {Object}   row           A dish: { diet: string[], allergens: string[], locs: string[], search: string }.
 * @param {Object}   filters       { diets: string[], avoid: string[], query: string, slug: string }.
 * @param {string[]} filters.diets Diets every shown dish must have (AND).
 * @param {string[]} filters.avoid Allergens no shown dish may contain.
 * @param {string}   filters.query Lower-cased search text.
 * @param {string}   filters.slug  Current location slug ('' = any).
 * @return {{here: boolean, match: boolean}} Served at this location; passes the filters.
 */
export function rowVisibility( row, { diets, avoid, query, slug } ) {
	const here = ! slug || ! row.locs.length || row.locs.includes( slug );
	const match =
		diets.every( ( d ) => row.diet.includes( d ) ) &&
		! avoid.some( ( a ) => row.allergens.includes( a ) ) &&
		( ! query || row.search.includes( query ) );
	return { here, match };
}

const words = ( value ) => ( value || '' ).split( ' ' ).filter( Boolean );

function setView( view ) {
	const context = getContext();
	context.view = view;
	context.isList = view === 'list';
	context.isPhotos = view === 'photos';
	try {
		window.localStorage.setItem( VIEW_KEY, view );
	} catch {}
}

/**
 * Print one menu or all of them. The print styles read data-printing on <html>. Other menus are hidden with the hidden
 * attribute, which no print style can override, so they are shown for the print and hidden again afterwards.
 *
 * @param {string}      scope 'current' or 'all'.
 * @param {HTMLElement} root  The block's section.
 */
function printMenus( scope, root ) {
	const html = document.documentElement;
	const others =
		scope === 'all'
			? [ ...root.querySelectorAll( '.menu-panel[hidden]' ) ]
			: [];
	const done = () => {
		delete html.dataset.printing;
		others.forEach( ( el ) => {
			el.hidden = true;
		} );
		window.removeEventListener( 'afterprint', done );
	};
	others.forEach( ( el ) => {
		el.hidden = false;
	} );
	html.dataset.printing = scope;
	window.addEventListener( 'afterprint', done );
	window.print();
}

function toggleIn( list, value, on ) {
	const next = list.filter( ( v ) => v !== value );
	return on ? [ ...next, value ] : next;
}

store( 'cobbleandcandle/full-menu', {
	actions: {
		toggleDiet( event ) {
			const context = getContext();
			context.diets = toggleIn(
				context.diets,
				event.target.value,
				event.target.checked
			);
		},

		toggleAvoid( event ) {
			const context = getContext();
			context.avoid = toggleIn(
				context.avoid,
				event.target.value,
				event.target.checked
			);
			context.avoidCount = context.avoid.length;
			context.noAvoid = context.avoid.length === 0;
		},

		/* Search after a short pause in typing. */
		search( event ) {
			const context = getContext();
			const input = event.target;
			window.clearTimeout( searchTimers.get( input ) );
			searchTimers.set(
				input,
				window.setTimeout( () => {
					context.query = input.value;
				}, SEARCH_DELAY )
			);
		},

		clear() {
			const context = getContext();
			context.diets = [];
			context.avoid = [];
			context.avoidCount = 0;
			context.noAvoid = true;
			context.query = '';
			// The inputs are the source of truth for what is ticked; clear them too.
			const root = rootOf( getElement().ref );
			root.querySelectorAll(
				'.filters input, .menu-allergens input'
			).forEach( ( input ) => {
				input.checked = false;
			} );
			const box = root.querySelector( '.menu-search input' );
			if ( box ) {
				box.value = '';
			}
		},

		showList() {
			setView( 'list' );
		},

		showPhotos() {
			setView( 'photos' );
		},

		/* Print the menu being looked at, or every menu. */
		printCurrent() {
			printMenus( 'current', rootOf( getElement().ref ) );
		},

		printAll() {
			printMenus( 'all', rootOf( getElement().ref ) );
		},

		selectTab() {
			const context = getContext();
			const tabs = [
				...getElement()
					.ref.closest( '[role="tablist"]' )
					.querySelectorAll( '[role="tab"]' ),
			];
			context.active = tabs.indexOf( getElement().ref );
		},

		/* ARIA tabs: arrows follow the reading direction, Home / End, roving tabindex (HANDOFF §8). */
		tabKeys: withSyncEvent( ( event ) => {
			const context = getContext();
			const list = getElement().ref;
			const tabs = [ ...list.querySelectorAll( '[role="tab"]' ) ];
			const step =
				window.getComputedStyle( list ).direction === 'rtl' ? -1 : 1;
			const go = ( i ) => {
				event.preventDefault();
				context.active = ( i + tabs.length ) % tabs.length;
				tabs[ context.active ].focus();
			};
			if ( event.key === 'ArrowRight' ) {
				go( context.active + step );
			} else if ( event.key === 'ArrowLeft' ) {
				go( context.active - step );
			} else if ( event.key === 'Home' ) {
				go( 0 );
			} else if ( event.key === 'End' ) {
				go( tabs.length - 1 );
			}
		} ),
	},

	callbacks: {
		/* A visitor's own choice of layout is remembered on this device. */
		init() {
			let saved = '';
			try {
				saved = window.localStorage.getItem( VIEW_KEY ) || '';
			} catch {}
			if ( saved === 'list' || saved === 'photos' ) {
				setView( saved );
			}
		},

		/* Re-runs whenever a filter, the search text or the visitor's location changes. */
		apply() {
			const context = getContext();
			const root = getElement().ref;
			const filters = {
				diets: [ ...context.diets ],
				avoid: [ ...context.avoid ],
				query: context.query.trim().toLowerCase(),
				slug: site.state.loc?.slug || '',
			};
			const filtering =
				filters.diets.length > 0 ||
				filters.avoid.length > 0 ||
				filters.query !== '';
			let hidden = 0;
			root.querySelectorAll( '.mrow, .dish' ).forEach( ( el ) => {
				const { here, match } = rowVisibility(
					{
						diet: words( el.dataset.diet ),
						allergens: words( el.dataset.allergens ),
						locs: words( el.dataset.locs ),
						search: el.dataset.search || '',
					},
					filters
				);
				el.hidden = ! ( here && match );
				if ( here && ! match ) {
					hidden++;
				}
			} );
			// A section emptied by filters says so; one with nothing served at this location disappears.
			root.querySelectorAll( '.mcat' ).forEach( ( section ) => {
				const empty = ! section.querySelector(
					'.mrow:not([hidden]), .dish:not([hidden])'
				);
				const note = section.querySelector( '.mcat-empty' );
				section.hidden = empty && ( ! filtering || ! note );
				if ( note ) {
					note.hidden = ! empty;
				}
			} );
			let summary = '';
			if ( filtering ) {
				summary =
					hidden === 1
						? context.hiddenOne
						: context.hiddenMany.replace( '%d', hidden );
			}
			context.summary = summary;
		},

		/* Tabs and panels follow context.active (they carry no directives of their own). */
		tabs() {
			const { active } = getContext();
			const root = getElement().ref;
			root.querySelectorAll( '[role="tab"]' ).forEach( ( tab, i ) => {
				tab.setAttribute( 'aria-selected', String( i === active ) );
				tab.tabIndex = i === active ? 0 : -1;
			} );
			root.querySelectorAll( '[role="tabpanel"]' ).forEach(
				( panel, i ) => {
					panel.hidden = i !== active;
				}
			);
		},

		/* Section links: aria-current follows the section in view (IntersectionObserver scrollspy). */
		scrollspy() {
			const nav = getElement().ref;
			const links = [ ...nav.querySelectorAll( 'a[href^="#"]' ) ];
			const mark = ( id ) =>
				links.forEach( ( a ) => {
					if ( a.hash.slice( 1 ) === id ) {
						a.setAttribute( 'aria-current', 'true' );
					} else {
						a.removeAttribute( 'aria-current' );
					}
				} );
			links.forEach( ( a ) =>
				a.addEventListener( 'click', () => mark( a.hash.slice( 1 ) ) )
			);
			if ( ! ( 'IntersectionObserver' in window ) ) {
				return;
			}
			const spy = new window.IntersectionObserver(
				( entries ) =>
					entries.forEach( ( entry ) => {
						if ( entry.isIntersecting ) {
							mark( entry.target.id );
						}
					} ),
				{ rootMargin: '-30% 0px -60% 0px' }
			);
			links.forEach( ( a ) => {
				const section = document.getElementById( a.hash.slice( 1 ) );
				if ( section ) {
					spy.observe( section );
				}
			} );
			return () => spy.disconnect();
		},
	},
} );
