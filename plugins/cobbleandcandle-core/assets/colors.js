/**
 * Accent colour on Settings → Theme Settings → Look: keeps the colour picker and the text box in step, and shows
 * how readable the colour is on the page background while the owner chooses. The same rules as colors.php; the
 * server checks again on save, so this is only a preview.
 */
( function () {
	const text = document.getElementById( 'cobble-accent' );
	const picker = document.getElementById( 'cobble-accent-picker' );
	const result = document.getElementById( 'cobble-accent-check' );
	const clear = document.getElementById( 'cobble-accent-clear' );
	const strings = window.cobbleColors;
	if ( ! text || ! picker || ! result || ! strings ) {
		return;
	}

	const normalize = ( value ) => {
		let hex = String( value ).trim().replace( /^#?/, '#' );
		if ( /^#[0-9a-f]{3}$/i.test( hex ) ) {
			hex = '#' + hex[ 1 ] + hex[ 1 ] + hex[ 2 ] + hex[ 2 ] + hex[ 3 ] + hex[ 3 ];
		}
		return /^#[0-9a-f]{6}$/i.test( hex ) ? hex.toUpperCase() : '';
	};
	const channels = ( hex ) => [ 1, 3, 5 ].map( ( i ) => parseInt( hex.slice( i, i + 2 ), 16 ) );
	const luminance = ( hex ) => {
		const [ r, g, b ] = channels( hex ).map( ( v ) => {
			v /= 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * r + 0.7152 * g + 0.0722 * b;
	};
	const contrast = ( a, b ) => {
		const la = luminance( a );
		const lb = luminance( b );
		return ( Math.max( la, lb ) + 0.05 ) / ( Math.min( la, lb ) + 0.05 );
	};
	const toHex = ( rgb ) => '#' + rgb.map( ( v ) => Math.round( v ).toString( 16 ).padStart( 2, '0' ) ).join( '' ).toUpperCase();
	const readable = ( hex, bg ) => {
		if ( contrast( hex, bg ) >= 4.5 ) {
			return hex;
		}
		const target = luminance( bg ) < 0.4 ? [ 255, 255, 255 ] : [ 0, 0, 0 ];
		const from = channels( hex );
		for ( let step = 1; step <= 20; step++ ) {
			const candidate = toHex( from.map( ( v, i ) => v + ( target[ i ] - v ) * ( step / 20 ) ) );
			if ( contrast( candidate, bg ) >= 4.5 ) {
				return candidate;
			}
		}
		return toHex( target );
	};
	const fill = ( template, values ) => values.reduce( ( out, value, i ) => out.replace( '%' + ( i + 1 ) + '$s', value ).replace( '%s', i === 0 ? value : '%s' ), template );

	// The page background follows the style that is ticked, so the check matches what will be saved.
	const background = () => {
		const chosen = document.querySelector( 'input[name="cobble_direction"]:checked' );
		return normalize( ( chosen && chosen.getAttribute( 'data-bg' ) ) || result.getAttribute( 'data-bg' ) || '' ) || '#15110D';
	};

	const render = () => {
		const hex = normalize( text.value );
		result.textContent = '';
		if ( '' === text.value.trim() ) {
			result.setAttribute( 'data-level', '' );
			return;
		}
		if ( ! hex ) {
			result.setAttribute( 'data-level', 'low' );
			result.textContent = strings.invalid;
			return;
		}
		picker.value = hex.toLowerCase();
		const bg = background();
		const ratio = contrast( hex, bg );
		const shown = ( Math.round( ratio * 10 ) / 10 ).toFixed( 1 );
		const level = ratio >= 4.5 ? 'good' : ratio >= 3 ? 'ui' : 'low';
		const word = luminance( bg ) < 0.4 ? strings.lighter : strings.darker;
		result.setAttribute( 'data-level', level );
		result.textContent = 'good' === level ? fill( strings.good, [ shown ] ) : fill( strings[ level ], [ shown, word ] );
		if ( 'good' !== level ) {
			const suggestion = readable( hex, bg );
			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'button button-small';
			button.textContent = strings.useThis.replace( '%s', suggestion );
			button.addEventListener( 'click', () => {
				text.value = suggestion;
				render();
				text.focus();
			} );
			result.append( ' ', button );
		}
	};

	text.addEventListener( 'input', render );
	picker.addEventListener( 'input', () => {
		text.value = picker.value.toUpperCase();
		render();
	} );
	document.querySelectorAll( 'input[name="cobble_direction"]' ).forEach( ( radio ) => radio.addEventListener( 'change', render ) );
	if ( clear ) {
		clear.addEventListener( 'click', () => {
			text.value = '';
			render();
			text.focus();
		} );
	}
	render();
} )();
