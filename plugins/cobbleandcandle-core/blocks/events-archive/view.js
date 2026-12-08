/**
 * Events Archive front end (Interactivity API), store "cobbleandcandle/events-archive": the type filter chips above
 * the list of upcoming events. "All" is chosen on the server, so every event shows without JavaScript.
 *
 * Context (from the server): { type } on the list; { value } on each chip; { kind } on each event row.
 */
import { store, getContext } from '@wordpress/interactivity';

store( 'cobbleandcandle/events-archive', {
	state: {
		/** The chip is the chosen filter. */
		get isChosen() {
			const { type, value } = getContext();
			return type === value;
		},
		/** The row's type is filtered out. */
		get isFilteredOut() {
			const { type, kind } = getContext();
			return type !== 'all' && type !== kind;
		},
	},
	actions: {
		choose() {
			const context = getContext();
			context.type = context.value;
		},
	},
} );
