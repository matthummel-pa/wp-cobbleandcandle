/**
 * Cobble & Candle Core: "Draft Reply with AI" on table requests, messages and room bookings.
 *
 * Calls the signed-in editor's REST route, puts the draft in a textarea and never sends anything: the owner reads it,
 * edits it and opens it in their own email app. Strings come from window.cobbleAi (see src/AI/AdminWorkflows.php).
 */
( function ( wp ) {
	const config = window.cobbleAi;
	if ( ! config || ! wp || ! wp.apiFetch ) {
		return;
	}

	document.querySelectorAll( '.cobble-ai-reply' ).forEach( ( box ) => {
		const button = box.querySelector( '.cobble-ai-draft' );
		const intent = box.querySelector( '.cobble-ai-intent' );
		const body = box.querySelector( '.cobble-ai-body' );
		const status = box.querySelector( '.cobble-ai-status' );
		const mail = box.querySelector( '.cobble-ai-mail' );
		if ( ! button || ! body || ! status || ! mail ) {
			return;
		}
		let subject = box.dataset.subject || '';

		const updateMail = () => {
			const query = 'subject=' + encodeURIComponent( subject ) + '&body=' + encodeURIComponent( body.value );
			mail.setAttribute( 'href', 'mailto:' + encodeURIComponent( box.dataset.email || '' ).replace( '%40', '@' ) + '?' + query );
		};
		body.addEventListener( 'input', updateMail );
		updateMail();

		button.addEventListener( 'click', () => {
			button.disabled = true;
			status.textContent = config.busy;
			wp.apiFetch( {
				path: config.path,
				method: 'POST',
				data: { post_id: Number( box.dataset.post ), intent: intent ? intent.value : 'auto' },
			} )
				.then( ( result ) => {
					body.value = result.body || '';
					if ( result.subject ) {
						subject = result.subject;
					}
					updateMail();
					const check = Array.isArray( result.check ) && result.check.length ? ' ' + config.check + ' ' + result.check.join( ' · ' ) : '';
					status.textContent = config.done + check;
					body.focus();
				} )
				.catch( () => {
					status.textContent = config.failed;
				} )
				.finally( () => {
					button.disabled = false;
				} );
		} );
	} );
} )( window.wp );
