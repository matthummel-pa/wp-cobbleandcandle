/**
 * Menu Teaser front end (Interactivity API), store "cobbleandcandle/menu-teaser": ARIA tabs, one per menu
 * (HANDOFF §8). Arrow keys follow the reading direction, Home and End jump, and only the selected tab is in the Tab
 * order (roving tabindex). The server renders the first tab selected, so the block reads right without JavaScript.
 *
 * Context (from the server): { active } on the block; { index } on each tab and panel.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
const withSyncEvent = interactivity.withSyncEvent ?? ( ( action ) => action );

store( 'cobbleandcandle/menu-teaser', {
	state: {
		get isSelected() {
			const { active, index } = getContext();
			return active === index;
		},
		get tabIndex() {
			const { active, index } = getContext();
			return active === index ? 0 : -1;
		},
	},
	actions: {
		select() {
			const context = getContext();
			context.active = context.index;
		},

		keys: withSyncEvent( ( event ) => {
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
} );
