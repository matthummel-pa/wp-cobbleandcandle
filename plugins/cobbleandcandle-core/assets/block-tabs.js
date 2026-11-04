/**
 * Cobble & Candle Core, Settings → Theme Settings → Blocks: tabs that show one section of blocks at a time.
 *
 * Follows the WAI-ARIA tabs pattern: the arrow keys, Home and End move between tabs, only the selected tab is in the
 * tab order, and the panel is labelled by the selected tab. The tab bar starts hidden in the markup, so without this
 * script every section stays visible. Sections that are not shown are hidden with the `hidden` attribute, which still
 * submits their checkboxes, so Save blocks always saves every block. The selected tab is kept in the address
 * (#cobble-tab-events), so a reload, a link, or Save blocks returns to it.
 */
( function () {
	'use strict';

	var bar = document.querySelector( '.cobble-block-tabs' );
	var panel = document.getElementById( 'cobble-block-panel' );
	if ( ! bar || ! panel ) {
		return;
	}
	var tabs = Array.prototype.slice.call( bar.querySelectorAll( '[role="tab"]' ) );
	var groups = Array.prototype.slice.call( panel.querySelectorAll( '.cobble-block-group' ) );
	var field = document.querySelector( '.cobble-block-tab-field' );
	var prefix = '#cobble-tab-';
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	function keyOf( tab ) {
		return tab.getAttribute( 'data-tab' );
	}

	function show( key, focus, remember ) {
		var tab = tabs.filter( function ( t ) {
			return keyOf( t ) === key;
		} )[ 0 ];
		if ( ! tab ) {
			tab = tabs[ 0 ];
			key = keyOf( tab );
		}
		tabs.forEach( function ( t ) {
			var on = t === tab;
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
		} );
		panel.setAttribute( 'aria-labelledby', tab.id );
		groups.forEach( function ( group ) {
			var match = 'all' === key || group.getAttribute( 'data-group' ) === key;
			group.classList.remove( 'is-entering' );
			group.hidden = ! match;
			if ( match && ! reduce ) {
				// Restart the animation for every section that is on screen.
				void group.offsetWidth;
				group.classList.add( 'is-entering' );
			}
		} );
		if ( field ) {
			field.value = 'all' === key ? '' : key;
		}
		if ( remember && window.history && history.replaceState ) {
			history.replaceState( null, '', 'all' === key ? location.pathname + location.search : prefix + key );
		}
		if ( focus ) {
			tab.focus();
		}
	}

	groups.forEach( function ( group ) {
		group.addEventListener( 'animationend', function ( event ) {
			if ( event.target === group ) {
				group.classList.remove( 'is-entering' );
			}
		} );
	} );

	tabs.forEach( function ( tab, index ) {
		tab.addEventListener( 'click', function () {
			show( keyOf( tab ), false, true );
		} );
		tab.addEventListener( 'keydown', function ( event ) {
			var next = -1;
			if ( 'ArrowRight' === event.key ) {
				next = ( index + 1 ) % tabs.length;
			} else if ( 'ArrowLeft' === event.key ) {
				next = ( index - 1 + tabs.length ) % tabs.length;
			} else if ( 'Home' === event.key ) {
				next = 0;
			} else if ( 'End' === event.key ) {
				next = tabs.length - 1;
			}
			if ( next > -1 ) {
				event.preventDefault();
				show( keyOf( tabs[ next ] ), true, true );
			}
		} );
	} );

	// Back and forward, or editing the address, change the tab too.
	window.addEventListener( 'hashchange', function () {
		show( 0 === location.hash.indexOf( prefix ) ? location.hash.slice( prefix.length ) : 'all', false, false );
	} );

	bar.hidden = false;
	show( 0 === location.hash.indexOf( prefix ) ? location.hash.slice( prefix.length ) : 'all', false, false );
}() );
