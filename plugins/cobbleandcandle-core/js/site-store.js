/**
 * The "cobbleandcandle/site" Interactivity API store: which location the visitor is looking at, and whether each
 * location is open right now. Shared by the Site Header's utility bar and location switcher, the Hours Strip and the
 * Full Menu. The server fills the state (includes/interactivity.php) and renders the first paint with it, so the page
 * is right with no JavaScript; this module then applies the visitor's saved location and keeps the open-now status
 * current on cached pages (it mirrors cobble_location_status() in PHP).
 *
 * Other scripts can follow it through two document events: `cobble:location` (the location changed) and `cobble:status`
 * (statuses were recomputed), and ask for a change with `cobble:choose-location` { slug }; this store answers that and
 * calls preventDefault() so the sender knows it was handled. Themes before 1.10.0 kept an Alpine copy in step this way.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
// WordPress 6.8+ wants actions that use the live event wrapped in withSyncEvent(). Older versions do not have it.
const withSyncEvent = interactivity.withSyncEvent ?? ( ( action ) => action );

const root = document.documentElement;
const COOKIE = 'cobble_loc';
const LEGACY_COOKIE = 'cc_loc'; // The cookie's name before the 1.0 prefix change. The new name wins.
const REFRESH_MS = 60000;
let booted = false;

/* ---------------------------------------------------------------- Open-now status (pure, also used by tests). */

const pad = ( n ) => String( n ).padStart( 2, '0' );

/**
 * Today's date (as a UTC midnight Date) and minutes past midnight in the restaurant's timezone.
 *
 * @param {string} tz  A timezone name ("America/New_York") or a fixed offset ("+05:30"), as wp_timezone_string() gives.
 * @param {Date}   now The moment to convert.
 * @return {{date: Date, minutes: number}} Date and minutes.
 */
export function siteNow( tz, now = new Date() ) {
	let y, mo, d, h, mi;
	if ( tz && tz.includes( '/' ) ) {
		const parts = Object.fromEntries(
			new Intl.DateTimeFormat( 'en-US', {
				timeZone: tz,
				year: 'numeric',
				month: '2-digit',
				day: '2-digit',
				hour: '2-digit',
				minute: '2-digit',
				hourCycle: 'h23',
			} )
				.formatToParts( now )
				.map( ( p ) => [ p.type, p.value ] )
		);
		( { year: y, month: mo, day: d, hour: h, minute: mi } = parts );
	} else {
		const m = ( tz || '' ).match( /^([+-])(\d{2}):(\d{2})$/ );
		const offset = m
			? ( m[ 1 ] === '-' ? -1 : 1 ) *
				( Number( m[ 2 ] ) * 60 + Number( m[ 3 ] ) )
			: 0;
		const t = new Date( now.getTime() + offset * 60000 );
		[ y, mo, d, h, mi ] = [
			t.getUTCFullYear(),
			t.getUTCMonth() + 1,
			t.getUTCDate(),
			t.getUTCHours(),
			t.getUTCMinutes(),
		];
	}
	return {
		date: new Date(
			Date.UTC( Number( y ), Number( mo ) - 1, Number( d ) )
		),
		minutes: Number( h ) * 60 + Number( mi ),
	};
}

const isoDay = ( date ) => date.toISOString().slice( 0, 10 );
const addDays = ( date, n ) => new Date( date.getTime() + n * 86400000 );

function windowOn( windows, date ) {
	const iso = isoDay( date );
	if (
		windows.holidays &&
		Object.prototype.hasOwnProperty.call( windows.holidays, iso )
	) {
		return windows.holidays[ iso ];
	}
	return windows.week[ ( date.getUTCDay() + 6 ) % 7 ];
}

/**
 * "5:30pm", "midnight", or "17:30" on a 24-hour site (mirrors cobble_time_label()).
 *
 * @param {number} minutes Minutes past midnight (may pass 1440).
 * @param {Object} labels  cobble_status_labels().
 * @return {string} Label.
 */
export function timeLabel( minutes, labels ) {
	const m = ( ( minutes % 1440 ) + 1440 ) % 1440;
	if ( labels.clock24 ) {
		return `${ pad( Math.floor( m / 60 ) ) }:${ pad( m % 60 ) }`;
	}
	if ( m === 0 ) {
		return labels.midnight;
	}
	if ( m === 720 ) {
		return labels.noon;
	}
	const h = Math.floor( m / 60 );
	const h12 = h % 12 || 12;
	const suffix = h < 12 ? 'am' : 'pm';
	return m % 60
		? `${ h12 }:${ pad( m % 60 ) }${ suffix }`
		: `${ h12 }${ suffix }`;
}

/**
 * Open-now status for one location (mirrors cobble_location_status()).
 *
 * @param {Object} windows       cobble_status_windows(): Monday-first [open, close] minutes and holiday overrides.
 * @param {Object} config        Site settings.
 * @param {string} config.tz     IANA time zone of the site.
 * @param {Object} config.labels Status labels from cobble_status_labels().
 * @param {string} config.lang   BCP 47 language tag for time formatting.
 * @param {Date}   now           The moment to check.
 * @return {{state: string, text: string}} 'open' | 'warn' | 'off', and the phrase to show.
 */
export function computeStatus(
	windows,
	{ tz, labels, lang },
	now = new Date()
) {
	const { date, minutes } = siteNow( tz, now );
	const open = ( left, close ) => ( {
		state: left <= 60 ? 'warn' : 'open',
		text: ( left <= 60 ? labels.soon : labels.open ).replace(
			'%s',
			timeLabel( close, labels )
		),
	} );
	const yesterday = windowOn( windows, addDays( date, -1 ) );
	if (
		yesterday &&
		yesterday[ 1 ] > 1440 &&
		minutes < yesterday[ 1 ] - 1440
	) {
		return open( yesterday[ 1 ] - 1440 - minutes, yesterday[ 1 ] );
	}
	const today = windowOn( windows, date );
	if ( today && minutes >= today[ 0 ] && minutes < today[ 1 ] ) {
		return open( today[ 1 ] - minutes, today[ 1 ] );
	}
	if ( today && minutes < today[ 0 ] ) {
		return {
			state: 'off',
			text: labels.opensToday.replace(
				'%s',
				timeLabel( today[ 0 ], labels )
			),
		};
	}
	for ( let k = 1; k <= 7; k++ ) {
		const day = addDays( date, k );
		const w = windowOn( windows, day );
		if ( w ) {
			const when =
				k === 1
					? labels.tomorrow
					: new Intl.DateTimeFormat( lang || undefined, {
							weekday: 'short',
							timeZone: 'UTC',
						} ).format( day );
			return {
				state: 'off',
				text: labels.opensLater
					.replace( '%1$s', when )
					.replace( '%2$s', timeLabel( w[ 0 ], labels ) ),
			};
		}
	}
	return { state: 'off', text: labels.closed };
}

/* ---------------------------------------------------------------- Store. */

function readCookie( name ) {
	const match = document.cookie.match(
		new RegExp( `(?:^|; )${ name }=([^;]*)` )
	);
	try {
		return match ? decodeURIComponent( match[ 1 ] ) : '';
	} catch {
		return '';
	}
}

/**
 * The location to show: ?loc= (what the server rendered), then the visitor's saved choice, then the server's.
 * The cookie is applied here rather than on the server so cached pages stay shareable.
 *
 * @return {number} Index into state.locations.
 */
function initialIndex() {
	const wanted =
		new URLSearchParams( window.location.search ).get( 'loc' ) ||
		readCookie( COOKIE ) ||
		readCookie( LEGACY_COOKIE );
	const index = ( state.locations || [] ).findIndex(
		( l ) => l.slug === wanted
	);
	return index > -1 ? index : state.current;
}

/** Copy the current location into the flat state the directives read (state.loc, state.isCurrent). */
function sync() {
	const loc = state.locations?.[ state.current ];
	if ( ! loc ) {
		return;
	}
	const orderLinks = [ ...( loc.order_links || [] ) ];
	state.loc = {
		...loc,
		status: { ...loc.status },
		order_links: orderLinks,
		no_order: orderLinks.length === 0,
	};
	state.isCurrent = Object.fromEntries(
		state.locations.map( ( l, i ) => [ l.slug, i === state.current ] )
	);
	root.dataset.loc = loc.slug;
}

/**
 * The location switcher's root, from any element inside it.
 *
 * @param {Element} element Any element inside the switcher.
 * @return {Element|null} The switcher root.
 */
const switcherOf = ( element ) => element.closest( '.locsw' );
const optionsOf = ( switcher ) => [
	...switcher.querySelectorAll( '[role="option"]' ),
];

// No client-side defaults for state: the server provides all of it (includes/interactivity.php), and a value defined
// here would overwrite the server's when the store merges.
const { state, actions } = store( 'cobbleandcandle/site', {
	state: {
		/**
		 * The Call link for the current location, or the brand number from the element's context when the location has
		 * none (the Mobile Action Bar). Getters are not defaults: the server copy is a wp_interactivity_state() closure
		 * in resources/views/blocks/mobile-bar.blade.php.
		 *
		 * @return {string} A tel: link, or ''.
		 */
		get callTel() {
			return state.loc?.tel || getContext()?.fallbackTel || '';
		},
	},
	actions: {
		/**
		 * Make a location current, remember it on this device and tell other scripts (cobble:location).
		 *
		 * @param {number} index Index into state.locations.
		 */
		setLocation( index ) {
			const loc = state.locations?.[ index ];
			if ( ! loc ) {
				return;
			}
			state.current = index;
			sync();
			document.cookie = `${ COOKIE }=${ encodeURIComponent( loc.slug ) };path=/;max-age=31536000;samesite=lax`;
			document.cookie = `${ LEGACY_COOKIE }=;path=/;max-age=0;samesite=lax`;
			document.dispatchEvent(
				new CustomEvent( 'cobble:location', {
					detail: { index, slug: loc.slug },
				} )
			);
		},

		/** Recompute every location's status; badges outside the directives update by data-status-of. */
		refreshStatus() {
			if ( ! state.locations || ! state.labels?.closed ) {
				return;
			}
			const config = {
				tz: state.tz,
				labels: state.labels,
				lang: root.lang,
			};
			state.locations.forEach( ( loc ) => {
				if ( ! loc.windows ) {
					return;
				}
				loc.status = computeStatus( loc.windows, config );
				document
					.querySelectorAll(
						`[data-status-of="${ window.CSS.escape( loc.slug ) }"]`
					)
					.forEach( ( el ) => {
						el.dataset.state = loc.status.state;
						const text = el.querySelector( '.status-t' );
						if ( text ) {
							text.textContent = loc.status.text;
						}
					} );
			} );
			sync();
			document.dispatchEvent(
				new CustomEvent( 'cobble:status', {
					detail: {
						statuses: state.locations.map( ( l ) => l.status ),
					},
				} )
			);
		},

		/* Location switcher: a button and a listbox with roving focus (HANDOFF §8). Context: { open }. */

		toggle() {
			if ( getContext().open ) {
				actions.close();
			} else {
				actions.show();
			}
		},

		show() {
			const context = getContext();
			const switcher = switcherOf( getElement().ref );
			context.open = true;
			// After the list is shown: focus the current location.
			window.requestAnimationFrame( () =>
				optionsOf( switcher )[ state.current ]?.focus()
			);
		},

		close( returnFocus = false ) {
			const context = getContext();
			if ( ! context.open ) {
				return;
			}
			context.open = false;
			if ( returnFocus === true ) {
				switcherOf( getElement().ref )
					.querySelector( '.locsw-btn' )
					?.focus();
			}
		},

		choose() {
			actions.setLocation( getContext().index );
			actions.close( true );
		},

		/* For location cards in other blocks (Reservations): make the card's location current. Context: { index }. */
		pick() {
			actions.setLocation( getContext().index );
		},

		/* The button opens the list with ArrowDown too. */
		buttonKeys: withSyncEvent( ( event ) => {
			if ( event.key === 'ArrowDown' ) {
				event.preventDefault();
				actions.show();
			}
		} ),

		listKeys: withSyncEvent( ( event ) => {
			const items = optionsOf( switcherOf( getElement().ref ) );
			const at = items.indexOf(
				event.target.closest( '[role="option"]' )
			);
			const go = ( i ) => {
				event.preventDefault();
				items[ ( i + items.length ) % items.length ]?.focus();
			};
			if ( event.key === 'ArrowDown' ) {
				go( at + 1 );
			} else if ( event.key === 'ArrowUp' ) {
				go( at - 1 );
			} else if ( event.key === 'Home' ) {
				go( 0 );
			} else if ( event.key === 'End' ) {
				go( items.length - 1 );
			} else if ( event.key === 'Enter' || event.key === ' ' ) {
				event.preventDefault();
				if ( at > -1 ) {
					actions.setLocation( at );
					actions.close( true );
				}
			} else if ( event.key === 'Tab' ) {
				actions.close();
			}
		} ),

		/* Esc closes the list without also closing anything around it (the mobile drawer). */
		escape: withSyncEvent( ( event ) => {
			if ( event.key === 'Escape' && getContext().open ) {
				event.stopPropagation();
				actions.close( true );
			}
		} ),

		clickOutside( event ) {
			if ( ! switcherOf( getElement().ref ).contains( event.target ) ) {
				actions.close();
			}
		},

		/* "Change location" buttons elsewhere fire cobble-open-locations on window; only a visible switcher answers. */
		openFromPage() {
			const switcher = switcherOf( getElement().ref );
			if ( ! switcher || ! switcher.offsetParent ) {
				return;
			}
			const reduce = window.matchMedia(
				'(prefers-reduced-motion: reduce)'
			).matches;
			window.scrollTo( { top: 0, behavior: reduce ? 'auto' : 'smooth' } );
			actions.show();
		},

		/* For buttons in other blocks: open the switcher. The click stops here so the switcher's click-outside
		   handler on document does not close it again straight away. */
		openLocations: withSyncEvent( ( event ) => {
			event.stopPropagation();
			window.dispatchEvent( new CustomEvent( 'cobble-open-locations' ) );
		} ),
	},

	callbacks: {
		/**
		 * Runs once per page, from the first element that carries data-wp-init="callbacks.boot": apply the visitor's
		 * saved location and start the open-now clock.
		 */
		boot() {
			if ( booted ) {
				return;
			}
			booted = true;
			const index = initialIndex();
			if ( index !== state.current ) {
				actions.setLocation( index );
			} else {
				sync();
			}
			actions.refreshStatus();
			window.setInterval( () => actions.refreshStatus(), REFRESH_MS );
		},
	},
} );

/* Another script asks for a location by slug; answer it and mark it handled. */
document.addEventListener( 'cobble:choose-location', ( event ) => {
	const index = ( state.locations || [] ).findIndex(
		( l ) => l.slug === event.detail?.slug
	);
	if ( index > -1 ) {
		event.preventDefault();
		actions.setLocation( index );
	}
} );
