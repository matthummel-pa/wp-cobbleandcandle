/**
 * Colours on Settings → Theme Settings → Look: for each style, keeps the colour picker and the text box in step, shows
 * how readable each pair is while the owner chooses, and updates a small preview. The same rules as colors.php; the
 * server checks again on save, so this is only a preview.
 */
( function () {
	const strings = window.cobbleColors;
	if ( ! strings ) {
		return;
	}

	const normalize = ( value ) => {
		let hex = String( value ).trim().replace( /^#?/, '#' );
		if ( /^#[0-9a-f]{3}$/i.test( hex ) ) {
			hex = '#' + hex[ 1 ] + hex[ 1 ] + hex[ 2 ] + hex[ 2 ] + hex[ 3 ] + hex[ 3 ];
		}
		return /^#[0-9a-f]{6}$/i.test( hex ) ? hex.toUpperCase() : '';
	};
	const luminance = ( hex ) => {
		const [ r, g, b ] = [ 1, 3, 5 ].map( ( i ) => {
			const v = parseInt( hex.slice( i, i + 2 ), 16 ) / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * r + 0.7152 * g + 0.0722 * b;
	};
	const contrast = ( a, b ) => {
		const la = luminance( a );
		const lb = luminance( b );
		return ( Math.max( la, lb ) + 0.05 ) / ( Math.min( la, lb ) + 0.05 );
	};
	const textOn = ( hex ) => {
		const white = contrast( hex, '#FFFFFF' );
		const ink = contrast( hex, '#111111' );
		if ( Math.max( white, ink ) < 4.5 ) {
			return '#000000';
		}
		return white >= ink ? '#FFFFFF' : '#111111';
	};
	// Fills %1$s, %2$d ... and, for a single value, a plain %s.
	const fill = ( template, values ) => {
		const out = values.reduce( ( text, value, i ) => text.replace( '%' + ( i + 1 ) + '$s', value ).replace( '%' + ( i + 1 ) + '$d', value ), template );
		return 1 === values.length ? out.replace( '%s', values[ 0 ] ) : out;
	};
	const symbols = { good: '✓', ui: '!', low: '✕' };

	document.querySelectorAll( '.cobble-colors' ).forEach( ( panel ) => {
		let defaults = {};
		let pairs = [];
		try {
			defaults = JSON.parse( panel.getAttribute( 'data-defaults' ) || '{}' );
			pairs = JSON.parse( panel.getAttribute( 'data-pairs' ) || '[]' );
		} catch ( e ) {
			return;
		}
		const name = panel.getAttribute( 'data-name' ) || '';
		const summary = panel.querySelector( 'summary' );
		const list = panel.querySelector( '.cobble-color-checks' );
		const rows = Array.from( panel.querySelectorAll( '.cobble-color-row' ) ).map( ( row ) => ( {
			text: row.querySelector( '.cobble-color-text' ),
			picker: row.querySelector( '.cobble-color-picker' ),
			reset: row.querySelector( '.cobble-color-reset' ),
		} ) );
		const role = ( row ) => row.text.getAttribute( 'data-role' );
		const own = ( row ) => {
			const hex = normalize( row.text.value );
			return hex && hex !== defaults[ role( row ) ] ? hex : '';
		};

		const render = () => {
			const eff = Object.assign( {}, defaults );
			let changed = 0;
			rows.forEach( ( row ) => {
				const hex = own( row );
				const typed = row.text.value.trim() !== '';
				row.text.setAttribute( 'aria-invalid', typed && ! normalize( row.text.value ) ? 'true' : 'false' );
				if ( hex ) {
					eff[ role( row ) ] = hex;
					changed++;
				}
			} );

			// Preview.
			const paint = ( selector, props ) => {
				const el = panel.querySelector( selector );
				if ( el ) {
					Object.keys( props ).forEach( ( key ) => {
						el.style[ key ] = props[ key ];
					} );
				}
			};
			paint( '.pv-page', { background: eff.bg, color: eff.text } );
			paint( '.pv-hero', { background: eff.hero, color: eff.hero_text } );
			paint( '.pv-card', { background: eff.surface } );
			paint( '.pv-card i', { color: eff.muted } );
			paint( '.pv-card u', { color: eff.brand_alt } );
			paint( '.pv-btn', { background: eff.accent, color: eff.accent ? textOn( eff.accent ) : '' } );
			paint( '.pv-board', { background: eff.board, color: eff.board_ink } );
			paint( '.pv-foot', { background: eff.footer, color: eff.footer_text } );

			// Readability of each pair.
			if ( list ) {
				list.textContent = '';
				pairs.forEach( ( pair ) => {
					if ( ! eff[ pair[ 0 ] ] || ! eff[ pair[ 1 ] ] ) {
						return;
					}
					const ratio = contrast( eff[ pair[ 0 ] ], eff[ pair[ 1 ] ] );
					const level = ratio >= 4.5 ? 'good' : ratio >= 3 ? 'ui' : 'low';
					const item = document.createElement( 'li' );
					item.setAttribute( 'data-level', level );
					const mark = document.createElement( 'span' );
					mark.setAttribute( 'aria-hidden', 'true' );
					mark.textContent = symbols[ level ];
					item.append( mark, ' ' + fill( strings.line, [ pair[ 2 ], ( Math.round( ratio * 10 ) / 10 ).toFixed( 1 ), strings[ level ] ] ) );
					list.append( item );
				} );
			}

			if ( summary ) {
				summary.textContent = changed ? fill( strings.changed, [ name, changed ] ) : fill( strings.plain, [ name ] );
			}
		};

		rows.forEach( ( row ) => {
			row.text.addEventListener( 'input', () => {
				const hex = normalize( row.text.value );
				row.picker.value = ( hex || defaults[ role( row ) ] || '#000000' ).toLowerCase();
				render();
			} );
			row.picker.addEventListener( 'input', () => {
				row.text.value = row.picker.value.toUpperCase();
				render();
			} );
			if ( row.reset ) {
				row.reset.addEventListener( 'click', () => {
					row.text.value = '';
					row.picker.value = ( defaults[ role( row ) ] || '#000000' ).toLowerCase();
					render();
					row.text.focus();
				} );
			}
		} );

		const resetAll = panel.querySelector( '.cobble-colors-reset' );
		if ( resetAll ) {
			resetAll.addEventListener( 'click', () => {
				rows.forEach( ( row ) => {
					row.text.value = '';
					row.picker.value = ( defaults[ role( row ) ] || '#000000' ).toLowerCase();
				} );
				render();
				resetAll.focus();
			} );
		}
		render();
	} );
} )();
