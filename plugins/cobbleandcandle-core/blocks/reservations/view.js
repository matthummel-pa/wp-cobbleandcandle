/**
 * Reservations front end (Interactivity API), store "cobbleandcandle/reservations".
 *
 * - The table request form: picks the first date with free seatings, lists the times for the chosen date from the
 *   house's booking windows, and names the request on the submit button ("Request a table for 2 · 7:30pm").
 * - The booking provider facade: the OpenTable / Resy / other iframe only loads when the guest asks for it.
 *
 * Which house is shown (the cards and panels) belongs to the shared "cobbleandcandle/site" store, so the choice follows
 * the location switcher in the header and is remembered across pages.
 *
 * Each form's state is its own context (data-wp-context), filled by the server so the first paint is right without
 * JavaScript. Without JavaScript the form still posts: the date and party fields are native, and a <noscript> time
 * field stands in for the slot buttons. The server re-checks every request (cobble_reservation in the Core plugin).
 */
import { store, getContext, getElement } from '@wordpress/interactivity';
import { addDays, isoDate, lang, seatingSlots } from '../../js/booking';

const LOOK_AHEAD_DAYS = 14;

/**
 * Recompute the fields the directives read from the form's inputs.
 *
 * @param {Object} context The form's context.
 */
function update( context ) {
	context.slots = seatingSlots( context.windows, context.date );
	context.hasSlots = context.slots.length > 0;
	if ( ! context.slots.some( ( s ) => s.value === context.time ) ) {
		context.time = '';
	}
	context.dayLabel = context.date
		? `· ${ new Intl.DateTimeFormat( lang(), {
				weekday: 'short',
				day: 'numeric',
				month: 'short',
			} ).format( new Date( `${ context.date }T12:00` ) ) }`
		: '';
	const slot = context.slots.find( ( s ) => s.value === context.time );
	context.submitLabel = slot
		? context.submit
				.replace( '%1$s', context.party )
				.replace( '%2$s', slot.label )
		: context.submitEmpty;
}

store( 'cobbleandcandle/reservations', {
	state: {
		/** The submit button waits for a time (only once JavaScript runs; the no-JS form posts as it is). */
		get cannotSubmit() {
			return ! getContext().time;
		},
		/** This slot is the chosen time (inside data-wp-each, so context.slot is the slot). */
		get slotChecked() {
			const context = getContext();
			return context.slot?.value === context.time;
		},
	},
	actions: {
		setDate() {
			const context = getContext();
			context.date = getElement().ref.value;
			update( context );
		},
		setParty() {
			const context = getContext();
			context.party = getElement().ref.value;
			update( context );
		},
		setTime() {
			const context = getContext();
			context.time = context.slot.value;
			update( context );
		},
		/** Booking provider facade: load the iframe only now. */
		loadEmbed() {
			const context = getContext();
			context.src = context.url;
			context.loaded = true;
		},
	},
	callbacks: {
		/** Start on the first day in the next two weeks that still has a seating. */
		initForm() {
			const context = getContext();
			if ( ! context.date ) {
				const today = isoDate( new Date() );
				for ( let k = 0; k < LOOK_AHEAD_DAYS; k++ ) {
					const day = addDays( today, k );
					if ( seatingSlots( context.windows, day ).length ) {
						context.date = day;
						break;
					}
				}
			}
			update( context );
		},
	},
} );
