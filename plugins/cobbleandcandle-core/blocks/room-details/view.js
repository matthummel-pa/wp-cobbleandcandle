/**
 * Room Details front end (Interactivity API), store "cobbleandcandle/room-details": the stay picker.
 *
 * A two-month availability calendar loaded from the room's REST route, check-in / check-out picking that skips booked
 * nights, the minimum stay, a running total with weekend prices, and an optional dinner table on the first night (times
 * from the house's booking windows). The native date inputs stay the accessible source of truth: the calendar only
 * fills them, and the server re-checks every request (cobble_room_booking in the Core plugin).
 *
 * The room's photo strip uses the shared "cobbleandcandle/gallery" store (js/gallery.js).
 *
 * State lives in the form's context, filled by the server (resources/views/blocks/room-details.blade.php); update()
 * recomputes every derived field after each change, so the directives only read plain values.
 */
import { store, getContext, getElement } from '@wordpress/interactivity';
import { addDays, isoDate, lang, seatingSlots } from '../../js/booking';

const MONTHS_AHEAD = 11;
// Longest stay the server accepts (cobble_stay_problem in the Core plugin).
const MAX_NIGHTS = 30;

/**
 * Nights of a stay: every date from check-in up to (not including) check-out.
 *
 * Stops one night past `limit`, so a caller can tell a stay that is too long without walking a typed-in decade.
 *
 * @param {string} from  Check-in (ISO).
 * @param {string} to    Check-out (ISO).
 * @param {number} limit Longest stay worth listing in full.
 * @return {string[]} ISO dates.
 */
export function nightsBetween( from, to, limit = MAX_NIGHTS ) {
	const out = [];
	for ( let d = from; d < to && out.length <= limit; d = addDays( d, 1 ) ) {
		out.push( d );
	}
	return out;
}

/**
 * Price of a stay: Friday and Saturday nights at the weekend price when there is one.
 *
 * @param {string[]} nights       ISO dates.
 * @param {number}   priceNight   Nightly price.
 * @param {number}   priceWeekend Friday / Saturday price (0 = same).
 * @return {number} Total.
 */
export function stayTotal( nights, priceNight, priceWeekend ) {
	return nights.reduce( ( sum, n ) => {
		const day = new Date( `${ n }T12:00` ).getDay();
		const weekend = ( day === 5 || day === 6 ) && priceWeekend;
		return sum + ( weekend ? priceWeekend : priceNight );
	}, 0 );
}

/**
 * First day after the last month the calendar can show from `today` (the exclusive end of the availability fetch).
 *
 * @param {string} today ISO date.
 * @return {string} ISO date.
 */
function calendarEnd( today ) {
	const base = new Date( `${ today }T12:00` );
	return isoDate(
		new Date(
			base.getFullYear(),
			base.getMonth() + MONTHS_AHEAD + 2,
			1,
			12
		)
	);
}

/**
 * Booked nights for a range from the room's REST route, or null when the request fails.
 *
 * @param {string} rest REST URL.
 * @param {string} from First night (ISO).
 * @param {string} to   Exclusive end (ISO).
 * @return {Promise<Object|null>} Response body.
 */
async function fetchAvailability( rest, from, to ) {
	const url = new URL( rest );
	url.searchParams.set( 'from', from );
	url.searchParams.set( 'to', to );
	const res = await window.fetch( url, { credentials: 'same-origin' } );
	return res.ok ? res.json() : null;
}

/**
 * The two months shown, with each day's state.
 *
 * @param {Object} context The form's context.
 * @param {Set}    full    Booked nights.
 * @return {Array<Object>} Months for data-wp-each.
 */
function buildMonths( context, full ) {
	const { checkIn, checkOut, today, labels } = context;
	const base = new Date( `${ today }T12:00` );
	const title = new Intl.DateTimeFormat( lang(), {
		month: 'long',
		year: 'numeric',
	} );
	const long = new Intl.DateTimeFormat( lang(), {
		weekday: 'long',
		day: 'numeric',
		month: 'long',
	} );
	const choosingOut = checkIn && ! checkOut;
	return [ 0, 1 ].map( ( k ) => {
		const first = new Date(
			base.getFullYear(),
			base.getMonth() + context.offset + k,
			1,
			12
		);
		const count = new Date(
			first.getFullYear(),
			first.getMonth() + 1,
			0
		).getDate();
		const days = [];
		for ( let d = 1; d <= count; d++ ) {
			const date = new Date(
				first.getFullYear(),
				first.getMonth(),
				d,
				12
			);
			const iso = isoDate( date );
			const taken = full.has( iso );
			const past = iso < today;
			const canOut =
				choosingOut &&
				iso > checkIn &&
				nightsBetween( checkIn, iso ).every( ( n ) => ! full.has( n ) );
			const end = iso === checkIn || iso === checkOut;
			days.push( {
				iso,
				n: d,
				disabled: past || ( taken && ! canOut ),
				selected: end,
				full: taken,
				past,
				end,
				inStay: !! (
					checkIn &&
					checkOut &&
					iso >= checkIn &&
					iso <= checkOut
				),
				label: `${ long.format( date ) }, ${
					taken ? labels.full : labels.free
				}`,
			} );
		}
		const blank = ( first.getDay() + 6 ) % 7; // Monday first.
		return {
			key: `${ first.getFullYear() }-${ first.getMonth() }`,
			label: title.format( first ),
			blanks: Array.from( { length: blank }, ( _, i ) => `b${ i }` ),
			days,
		};
	} );
}

/** Booked nights per room (keyed by its REST URL), kept out of the reactive context: a Set, read often. */
const booked = new Map();
const fullOf = ( context ) => booked.get( context.rest ) || new Set();

/**
 * Recompute every field the directives read.
 *
 * @param {Object} context The form's context.
 */
function update( context ) {
	const full = fullOf( context );
	const minNights = context.minNights || 1;
	const stay =
		context.checkIn && context.checkOut > context.checkIn
			? nightsBetween( context.checkIn, context.checkOut )
			: [];

	let problem = '';
	if ( stay.length > MAX_NIGHTS ) {
		problem = context.labels.max;
	} else if ( stay.length && stay.length < minNights ) {
		problem = context.labels.min;
	} else if ( stay.some( ( n ) => full.has( n ) ) ) {
		problem = context.labels.taken;
	}

	context.dinnerSlots = context.checkIn
		? seatingSlots( context.windows, context.checkIn )
		: [];
	if (
		! context.dinnerSlots.some( ( s ) => s.value === context.dinnerTime )
	) {
		context.dinnerTime = '';
	}
	const dinnerOk = ! context.dinner || context.dinnerTime !== '';

	context.problem = problem;
	context.valid = stay.length > 0 && problem === '' && dinnerOk;
	context.minOut = context.checkIn
		? addDays( context.checkIn, minNights )
		: context.tomorrow;
	context.maxOut = context.checkIn
		? addDays( context.checkIn, MAX_NIGHTS )
		: null;
	context.needDates = ! context.checkIn;
	context.noDinnerSlots =
		!! context.checkIn && context.dinnerSlots.length === 0;
	context.nightsLabel = (
		stay.length === 1 ? context.labels.nights : context.labels.nightsPlural
	).replace( '%d', stay.length );

	context.total = '';
	if ( context.valid && context.priceNight ) {
		const sum = stayTotal( stay, context.priceNight, context.priceWeekend );
		try {
			context.total = new Intl.NumberFormat( lang(), {
				style: 'currency',
				currency: context.currency,
				maximumFractionDigits: sum % 1 ? 2 : 0,
			} ).format( sum );
		} catch {
			context.total = String( sum );
		}
	}

	context.atStart = context.offset <= 0;
	context.atEnd = context.offset >= MONTHS_AHEAD;
	if ( context.ready ) {
		context.months = buildMonths( context, full );
	}
}

store( 'cobbleandcandle/room-details', {
	state: {
		/** The submit button waits for a valid stay (only once JavaScript runs; the no-JS form posts as it is). */
		get cannotSubmit() {
			return ! getContext().valid;
		},
	},
	actions: {
		/** A calendar day: the first click sets check-in, a later free day sets check-out. */
		pick() {
			const context = getContext();
			const iso = context.day.iso;
			const full = fullOf( context );
			if (
				context.checkIn &&
				! context.checkOut &&
				iso > context.checkIn &&
				nightsBetween( context.checkIn, iso ).every(
					( n ) => ! full.has( n )
				)
			) {
				context.checkOut = iso;
			} else if ( ! full.has( iso ) ) {
				context.checkIn = iso;
				context.checkOut = '';
			}
			update( context );
		},
		prevMonth() {
			const context = getContext();
			context.offset = Math.max( 0, context.offset - 1 );
			update( context );
		},
		nextMonth() {
			const context = getContext();
			context.offset = Math.min( MONTHS_AHEAD, context.offset + 1 );
			update( context );
		},
		setCheckIn() {
			const context = getContext();
			context.checkIn = getElement().ref.value;
			if ( context.checkOut <= context.checkIn ) {
				context.checkOut = '';
			}
			update( context );
		},
		setCheckOut() {
			const context = getContext();
			context.checkOut = getElement().ref.value;
			update( context );
		},
		toggleDinner() {
			const context = getContext();
			context.dinner = getElement().ref.checked;
			update( context );
		},
		setDinnerTime() {
			const context = getContext();
			context.dinnerTime = getElement().ref.value;
			update( context );
		},
	},
	callbacks: {
		/** Load booked nights for the next year; until then (or if it fails) the calendar stays hidden. */
		*initPicker() {
			const context = getContext();
			context.weekdays = Array.from( { length: 7 }, ( _, i ) => ( {
				key: `w${ i }`,
				label: new Intl.DateTimeFormat( lang(), {
					weekday: 'narrow',
				} ).format( new Date( 2024, 0, 1 + i ) ), // 1 Jan 2024 was a Monday.
			} ) );
			update( context );
			try {
				let from = context.today;
				let to = calendarEnd( from );
				const full = new Set();
				// A page rendered before midnight on a month's last day (or served from cache) can carry an older
				// "today" than the server's: fetch again for any month that shifts into view, so every shown night is
				// covered before the calendar appears.
				for ( let tries = 0; tries < 2; tries++ ) {
					const data = yield fetchAvailability(
						context.rest,
						from,
						to
					);
					if ( ! data ) {
						return;
					}
					( data.full || [] ).forEach( ( n ) => full.add( n ) );
					context.today = data.today || context.today;
					const end = calendarEnd( context.today );
					if ( end <= to ) {
						break;
					}
					from = to;
					to = end;
				}
				booked.set( context.rest, full );
				context.ready = true;
				update( context );
			} catch {
				// The calendar stays hidden; the date inputs still work and the server re-checks every request.
			}
		},
	},
} );
