/**
 * Shared booking helpers for the Reservations and Room Details front ends. Plain functions with no store, bundled into
 * each block's view.js by `@wordpress/scripts`. They mirror the Core plugin's cobble_booking_windows(): Monday-first
 * [first, last seating] minutes per weekday, holiday overrides by ISO date, and a slot step in minutes.
 */

const pad = ( n ) => String( n ).padStart( 2, '0' );

/**
 * A local date as YYYY-MM-DD.
 *
 * @param {Date} date The date.
 * @return {string} ISO date.
 */
export const isoDate = ( date ) =>
	`${ date.getFullYear() }-${ pad( date.getMonth() + 1 ) }-${ pad(
		date.getDate()
	) }`;

/**
 * An ISO date moved by n days (noon, so a daylight-saving change never skips or repeats a day).
 *
 * @param {string} iso ISO date.
 * @param {number} n   Days to add (may be negative).
 * @return {string} ISO date.
 */
export function addDays( iso, n ) {
	const d = new Date( `${ iso }T12:00` );
	d.setDate( d.getDate() + n );
	return isoDate( d );
}

/**
 * The page language, for Intl formatting.
 *
 * @return {string|undefined} BCP 47 tag, or undefined for the browser default.
 */
export const lang = () => document.documentElement.lang || undefined;

/**
 * Table times for one day from a house's booking windows. Skips the next 30 minutes when the day is today.
 *
 * @param {Object|null} windows cobble_booking_windows(): { week, holidays, step }.
 * @param {string}      iso     ISO date.
 * @param {Date}        now     The current moment (injectable for tests).
 * @return {Array<{value: string, label: string}>} Slots: "HH:MM" values and display labels.
 */
export function seatingSlots( windows, iso, now = new Date() ) {
	if ( ! iso || ! windows || ! windows.week ) {
		return [];
	}
	const holidays = windows.holidays || {};
	const range = Object.prototype.hasOwnProperty.call( holidays, iso )
		? holidays[ iso ]
		: windows.week[ ( new Date( `${ iso }T12:00` ).getDay() + 6 ) % 7 ];
	if ( ! range ) {
		return [];
	}
	const timeFormat = new Intl.DateTimeFormat( lang(), {
		hour: 'numeric',
		minute: '2-digit',
	} );
	const soonest =
		iso === isoDate( now )
			? now.getHours() * 60 + now.getMinutes() + 30
			: -1;
	const step = Math.max( 1, Number( windows.step ) || 30 );
	const slots = [];
	for ( let m = range[ 0 ]; m <= range[ 1 ]; m += step ) {
		if ( m < soonest ) {
			continue;
		}
		const h = Math.floor( m / 60 ) % 24;
		slots.push( {
			value: `${ pad( h ) }:${ pad( m % 60 ) }`,
			label: timeFormat.format( new Date( 2000, 0, 1, h, m % 60 ) ),
		} );
	}
	return slots;
}
