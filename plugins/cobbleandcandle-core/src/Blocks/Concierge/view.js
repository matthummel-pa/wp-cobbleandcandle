/**
 * AI House Concierge: front-end behaviour, as a WordPress Interactivity API module. No other script is loaded.
 *
 * The drawer is a native <dialog>: showModal() traps focus and makes the page inert, Esc closes it, and focus goes
 * back to the button that opened it. This file opens and closes it and sends questions. Everything a guest or the
 * model writes is added with textContent, never as HTML.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
// WordPress 6.8+ wants actions that use the live event wrapped in withSyncEvent(). Older versions do not have it.
const withSyncEvent = interactivity.withSyncEvent ?? ( ( action ) => action );

const MAX_HISTORY = 6;
const histories = new WeakMap();
let anonymous = false;

const rootOf = ( element ) => element.closest( '.cobble-concierge' );

const { state } = store( 'cobbleConcierge', {
	actions: {
		open() {
			const root = rootOf( getElement().ref );
			const dialog = root.querySelector( 'dialog' );
			if ( ! dialog.open ) {
				dialog.showModal();
			}
			root.querySelector( 'textarea' ).focus();
		},

		close() {
			rootOf( getElement().ref ).querySelector( 'dialog' ).close();
		},

		// A click on the dim area outside the panel lands on the <dialog> itself.
		backdrop: withSyncEvent( ( event ) => {
			if ( event.target === event.currentTarget ) {
				event.currentTarget.close();
			}
		} ),

		// Enter sends, Shift+Enter makes a new line.
		keydown: withSyncEvent( ( event ) => {
			if ( event.key === 'Enter' && ! event.shiftKey && ! event.isComposing ) {
				event.preventDefault();
				event.target.form.requestSubmit();
			}
		} ),

		send: withSyncEvent( function* ( event ) {
			event.preventDefault();
			const context = getContext();
			const root = rootOf( getElement().ref );
			const input = root.querySelector( 'textarea' );
			const text = input.value.trim();
			if ( ! text || context.busy ) {
				return;
			}
			context.busy = true;
			input.value = '';
			addMessage( root, 'user', text );
			const pending = addMessage( root, 'bot', state.i18n.thinking );
			pending.classList.add( 'is-pending' );
			const history = ( histories.get( root ) || [] ).slice( -MAX_HISTORY );

			let reply = null;
			let problem = '';
			try {
				let response = yield post( text, history );
				if ( response.status === 403 ) {
					// A cached page can carry old nonces: get fresh ones and try once more.
					const fresh = yield fetch( state.nonceEndpoint, { credentials: 'omit', cache: 'no-store' } );
					if ( fresh.ok ) {
						const tokens = yield fresh.json();
						state.nonce = tokens.nonce;
						state.restNonce = tokens.rest_nonce;
						// The new nonces were made for a signed-out visitor (no cookie was sent to fetch them), so ask the same way.
						anonymous = true;
						response = yield post( text, history );
					}
					if ( response.status === 403 ) {
						problem = state.i18n.reload;
					}
				}
				if ( ! problem ) {
					const data = yield response.json();
					if ( response.ok && data && typeof data.answer === 'string' ) {
						reply = data;
					} else {
						problem = ( data && typeof data.message === 'string' && data.message ) || state.i18n.error;
					}
				}
			} catch ( error ) {
				problem = state.i18n.error;
			}

			pending.classList.remove( 'is-pending' );
			if ( reply ) {
				setText( pending, state.i18n.house, reply.answer );
				addAction( root, reply.suggest );
				histories.set( root, history.concat( [ { role: 'user', text }, { role: 'assistant', text: reply.answer } ] ).slice( -MAX_HISTORY ) );
			} else {
				pending.classList.add( 'is-error' );
				setText( pending, state.i18n.house, problem );
			}
			context.busy = false;
			input.focus();
		} ),
	},
} );

function post( message, history ) {
	return fetch( state.endpoint, {
		method: 'POST',
		credentials: anonymous ? 'omit' : 'same-origin',
		headers: {
			'Content-Type': 'application/json',
			'X-Cobble-Nonce': state.nonce,
			'X-WP-Nonce': state.restNonce,
		},
		body: JSON.stringify( { message, history } ),
	} );
}

/** One chat bubble. The speaker's name is read by screen readers and hidden from sight. */
function setText( paragraph, speaker, text ) {
	const who = document.createElement( 'span' );
	who.className = 'cobble-concierge__sr';
	who.textContent = speaker + ': ';
	paragraph.replaceChildren( who, document.createTextNode( text ) );
}

function addMessage( root, role, text ) {
	const log = root.querySelector( '.cobble-concierge__log' );
	const paragraph = document.createElement( 'p' );
	paragraph.className = 'cobble-concierge__msg is-' + role;
	setText( paragraph, role === 'user' ? state.i18n.you : state.i18n.house, text );
	log.append( paragraph );
	log.scrollTop = log.scrollHeight;
	return paragraph;
}

/** A link to the booking or menu page the server picked. Only http(s) links are shown. */
function addAction( root, suggest ) {
	if ( ! suggest || ! suggest.url ) {
		return;
	}
	let url;
	try {
		url = new URL( suggest.url, window.location.href );
	} catch ( error ) {
		return;
	}
	if ( url.protocol !== 'http:' && url.protocol !== 'https:' ) {
		return;
	}
	const log = root.querySelector( '.cobble-concierge__log' );
	const link = document.createElement( 'a' );
	link.className = 'cobble-concierge__link';
	link.href = url.href;
	link.textContent = String( suggest.label || '' );
	const wrap = document.createElement( 'p' );
	wrap.className = 'cobble-concierge__actions';
	wrap.append( link );
	log.append( wrap );
	log.scrollTop = log.scrollHeight;
}
