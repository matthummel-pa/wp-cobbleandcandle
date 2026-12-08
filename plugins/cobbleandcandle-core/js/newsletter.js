/**
 * The "cobbleandcandle/newsletter" Interactivity API store: our own newsletter forms send without leaving the page
 * (resources/views/partials/newsletter-form.blade.php, used by the Newsletter, Journal and Post Article blocks).
 * Forms that post to the newsletter service itself, and any failure here, fall back to a normal form post.
 *
 * Context (from the server): { own, place, button, sending, label, busy, message, ok }.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext } = interactivity;
// WordPress 6.8+ wants actions that use the live event wrapped in withSyncEvent().
const withSyncEvent = interactivity.withSyncEvent ?? ( ( action ) => action );

store( 'cobbleandcandle/newsletter', {
	actions: {
		submit: withSyncEvent( function* ( event ) {
			const context = getContext();
			if ( ! context.own || context.busy ) {
				return;
			}
			const form = event.target;
			event.preventDefault();
			if ( ! form.reportValidity() ) {
				return;
			}
			context.busy = true;
			context.label = context.sending;
			try {
				// getAttribute: the form has a field named "action", which hides the form.action property.
				const res = yield window.fetch( form.getAttribute( 'action' ), {
					method: 'POST',
					body: new window.FormData( form ),
					headers: {
						'X-Requested-With': 'fetch',
						Accept: 'application/json',
					},
				} );
				const data = yield res.json();
				context.message = String( data.message || '' );
				context.ok = data.status === 'ok';
				if ( context.ok ) {
					form.reset();
					// A conversion for tag tools: the page does not reload, so there is no address to watch for.
					const done = {
						event: 'newsletter_signup',
						placement: context.place,
					};
					window.dataLayer = window.dataLayer || [];
					window.dataLayer.push( done );
					document.dispatchEvent(
						new window.CustomEvent( 'cobble:track', {
							detail: done,
						} )
					);
				}
			} catch {
				form.submit(); // Anything unexpected: let the browser post it the usual way.
			} finally {
				context.busy = false;
				context.label = context.button;
			}
		} ),
	},
} );
