/* Newsletter tab: show only the settings for the chosen way of collecting sign-ups. */
( function () {
	var panels = {
		off: [],
		mailchimp_api: [ 'mailchimp_api', 'own' ],
		form_post: [ 'form_post', 'own' ],
		embed: [ 'embed' ],
		link: [ 'link' ],
		local: [ 'local', 'own' ]
	};
	var radios = document.querySelectorAll( '[data-nl-mode]' );
	function update() {
		var mode = 'off';
		radios.forEach( function ( r ) {
			if ( r.checked ) {
				mode = r.value;
			}
		} );
		document.querySelectorAll( '[data-nl-panel]' ).forEach( function ( el ) {
			el.classList.toggle( 'is-on', ( panels[ mode ] || [] ).indexOf( el.getAttribute( 'data-nl-panel' ) ) !== -1 );
		} );
	}
	radios.forEach( function ( r ) {
		r.addEventListener( 'change', update );
	} );
	update();
}() );
