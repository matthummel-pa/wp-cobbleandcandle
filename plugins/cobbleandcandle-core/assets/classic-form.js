/* Plain post form (menu items): add and remove rows in the repeaters (sizes and prices). */
( function () {
	document.querySelectorAll( '[data-cobble-list]' ).forEach( function ( list ) {
		var rows = list.querySelector( '[data-rows]' );
		var template = list.querySelector( 'template' );
		var add = list.querySelector( '[data-add]' );
		var next = parseInt( list.dataset.next || '0', 10 );

		list.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '[data-add]' ) ) {
				// Copy the blank row (rendered by the server). It uses __i__ for its index; each new row gets the next number,
				// so names never collide. Nodes are cloned and edited, not built from a string.
				var fragment = template.content.cloneNode( true );
				var index = String( next++ );
				fragment.querySelectorAll( '*' ).forEach( function ( el ) {
					Array.prototype.slice.call( el.attributes ).forEach( function ( attr ) {
						if ( attr.value.indexOf( '__i__' ) !== -1 ) {
							el.setAttribute( attr.name, attr.value.split( '__i__' ).join( index ) );
						}
					} );
				} );
				rows.appendChild( fragment );
				var first = rows.lastElementChild.querySelector( 'input, textarea, select' );
				if ( first ) {
					first.focus();
				}
				return;
			}
			var remove = event.target.closest( '[data-remove]' );
			if ( remove ) {
				remove.closest( '.cobble-cf-row' ).remove();
				add.focus(); // Keep keyboard focus somewhere sensible once the row is gone.
			}
		} );
	} );

	// Photo: choose from the media library, show it here, or remove it. Delegated, so rows added later work too.
	var strings = window.cobbleClassicForm || {};
	var frames = new WeakMap();

	function show( box, id, url ) {
		var field = box.querySelector( '[data-photo-id]' );
		var preview = box.querySelector( '[data-photo-preview]' );
		var empty = box.querySelector( '[data-photo-empty]' );
		var choose = box.querySelector( '[data-photo-choose]' );
		var remove = box.querySelector( '[data-photo-remove]' );
		field.value = id ? String( id ) : '0';
		preview.textContent = '';
		if ( url ) {
			var img = document.createElement( 'img' );
			img.src = url;
			img.alt = '';
			preview.appendChild( img );
		}
		if ( empty ) {
			empty.hidden = !! id;
		}
		remove.hidden = ! id;
		choose.textContent = id ? ( strings.change || 'Change photo' ) : ( strings.add || 'Choose photo' );
	}

	document.addEventListener( 'click', function ( event ) {
		var choose = event.target.closest( '[data-photo-choose]' );
		var remove = event.target.closest( '[data-photo-remove]' );
		var box = ( choose || remove ) && ( choose || remove ).closest( '[data-cobble-photo]' );
		if ( ! box ) {
			return;
		}
		if ( remove ) {
			show( box, 0, '' );
			box.querySelector( '[data-photo-choose]' ).focus();
			return;
		}
		if ( ! window.wp || ! wp.media ) {
			return;
		}
		var frame = frames.get( box );
		if ( ! frame ) {
			frame = wp.media( { title: strings.choose || 'Choose a photo', button: { text: strings.use || 'Use this photo' }, library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				var sizes = a.sizes || {};
				var mini = box.classList.contains( 'cobble-cf-mini' );
				var pick = mini ? ( sizes.thumbnail || sizes.medium || sizes.full ) : ( sizes.medium || sizes.large || sizes.full );
				show( box, a.id, ( pick && pick.url ) || a.url );
				box.querySelector( '[data-photo-choose]' ).focus();
			} );
			frames.set( box, frame );
		}
		frame.open();
	} );

	// Description: a quiet character count (long descriptions crowd the menu).
	document.querySelectorAll( '[data-count]' ).forEach( function ( area ) {
		var out = area.parentNode.querySelector( '[data-count-out]' );
		function update() {
			var n = area.value.length;
			out.textContent = n + ' characters' + ( n > 140 ? ' (long: consider trimming)' : '' );
		}
		area.addEventListener( 'input', update );
		update();
	} );
}() );
