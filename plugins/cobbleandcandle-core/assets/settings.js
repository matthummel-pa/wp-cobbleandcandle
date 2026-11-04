/**
 * Cobble & Candle Core on Settings → Theme Settings → More settings: the logo picker (WordPress media library) and the
 * show/hide button for secret fields.
 */
( function ( $ ) {
	$( '.cobble-secret-toggle' ).on( 'click', function () {
		const button = $( this );
		const input = $( '#' + button.attr( 'aria-controls' ) );
		const reveal = 'password' === input.attr( 'type' );
		input.attr( 'type', reveal ? 'text' : 'password' );
		// The labels are translated in the markup (data-show / data-hide), not here.
		button.find( '.cobble-secret-toggle__label' ).text( reveal ? button.attr( 'data-hide' ) : button.attr( 'data-show' ) );
	} );

	$( '.cobble-image-field' ).each( function () {
		const field = $( this );
		const input = field.find( 'input[type=hidden]' );
		const preview = field.find( '.cobble-image-preview' );
		const remove = field.find( '.cobble-image-remove' );
		let frame;

		field.find( '.cobble-image-choose' ).on( 'click', function () {
			frame = frame || wp.media( { library: { type: 'image' }, multiple: false } );
			frame.off( 'select' ).on( 'select', function () {
				const image = frame.state().get( 'selection' ).first().toJSON();
				const url = ( image.sizes && image.sizes.medium ? image.sizes.medium : image ).url;
				input.val( image.id );
				preview.empty().append( $( '<img>', { src: url, alt: '', css: { maxHeight: '80px', width: 'auto' } } ) );
				remove.prop( 'hidden', false );
			} );
			frame.open();
		} );

		remove.on( 'click', function () {
			input.val( '' );
			preview.empty();
			remove.prop( 'hidden', true );
		} );
	} );
} )( jQuery );
