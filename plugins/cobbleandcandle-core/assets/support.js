/**
 * Support tab: choosing a guide in the left menu (or following a link between guides) swaps it into the right-hand pane
 * without reloading the page. Every link is also a real address, so without this script they simply load the page.
 * The server returns safe HTML (support-docs.php filters it), which is placed into the pane as it arrives.
 */
( function () {
	const config = window.cobbleSupport;
	const pane = document.getElementById( 'cobble-support-pane' );
	if ( ! config || ! pane || ! window.fetch || ! window.history || ! window.FormData ) {
		return;
	}

	const nav = document.querySelector( '.cobble-nav' );
	const reduceMotion = () => Boolean( window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches );
	let current = pane.getAttribute( 'data-topic' ) || '';
	let request = null;

	// The page title is "<guide> ‹ Theme Settings ‹ site — WordPress" (the server sets it): keep everything after the
	// first separator and put each new guide's title in front of it.
	const separator = ' ‹ ';
	const cut = document.title.indexOf( separator );
	const baseTitle = cut > -1 ? document.title.slice( cut + separator.length ) : document.title;
	const setTitle = ( heading ) => {
		document.title = heading + separator + baseTitle;
	};

	const titleEl = () => document.getElementById( 'cobble-support-title' );
	const contentEl = () => document.getElementById( 'cobble-support-content' );
	const statusEl = () => document.getElementById( 'cobble-support-status' );

	const markCurrent = ( topic ) => {
		if ( ! nav ) {
			return;
		}
		nav.querySelectorAll( 'a[data-cobble-topic]' ).forEach( ( link ) => {
			if ( link.getAttribute( 'data-cobble-topic' ) === topic ) {
				link.setAttribute( 'aria-current', 'page' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		} );
	};

	// The server already filters the HTML. As a second layer, parse it as an inert document, drop anything that can run
	// or embed, and move the nodes in, so no raw HTML string is ever written into the page.
	const showHtml = ( target, html ) => {
		const doc = new DOMParser().parseFromString( String( html ), 'text/html' );
		doc.querySelectorAll( 'script, style, iframe, object, embed, form, link, meta, base' ).forEach( ( node ) => node.remove() );
		doc.body.querySelectorAll( '*' ).forEach( ( node ) => {
			Array.from( node.attributes ).forEach( ( attribute ) => {
				const name = attribute.name.toLowerCase();
				const value = attribute.value.trim().toLowerCase();
				if ( 0 === name.indexOf( 'on' ) || ( ( 'href' === name || 'src' === name || 'xlink:href' === name ) && /^(javascript|data|vbscript):/.test( value ) ) ) {
					node.removeAttribute( attribute.name );
				}
			} );
		} );
		target.replaceChildren( ...Array.from( doc.body.childNodes ) );
	};

	// Only a link to another guide on this very screen may be switched in place; anything else is left to the browser.
	const staysOnThisScreen = ( href ) => {
		try {
			const target = new URL( href, window.location.href );
			return target.origin === window.location.origin && target.pathname === window.location.pathname;
		} catch ( e ) {
			return false;
		}
	};

	const scrollToHash = ( hash ) => {
		let id = '';
		try {
			id = decodeURIComponent( hash.replace( /^#/, '' ) ); // A hash such as #%zz is not valid: ignore it.
		} catch ( e ) {
			id = '';
		}
		const target = id ? document.getElementById( id ) : null;
		if ( target ) {
			target.scrollIntoView( { block: 'start', behavior: reduceMotion() ? 'auto' : 'smooth' } );
			return true;
		}
		return false;
	};

	const load = ( topic, url, push ) => {
		const hash = url.indexOf( '#' ) > -1 ? url.slice( url.indexOf( '#' ) ) : '';
		const plain = hash ? url.slice( 0, url.indexOf( '#' ) ) : url;

		if ( request ) {
			request.abort();
		}
		const controller = new AbortController();
		request = controller;
		pane.classList.add( 'is-loading' );
		pane.setAttribute( 'aria-busy', 'true' );
		if ( statusEl() ) {
			statusEl().textContent = config.loading;
		}

		const body = new FormData();
		body.append( 'action', 'cobble_support_topic' );
		body.append( 'nonce', config.nonce );
		body.append( 'topic', topic );

		fetch( config.ajaxUrl, { method: 'POST', body, credentials: 'same-origin', signal: controller.signal } )
			.then( ( response ) => response.json() )
			.then( ( result ) => {
				if ( ! result || ! result.success ) {
					throw new Error( 'rejected' );
				}
				titleEl().textContent = result.data.title;
				setTitle( result.data.title );
				showHtml( contentEl(), result.data.html );
				pane.setAttribute( 'data-topic', result.data.topic );
				current = result.data.topic;
				markCurrent( current );
				const here = document.querySelector( '[data-cobble-here]' );
				if ( here ) {
					// The Support toggle names the open guide even when it is closed.
					const label = here.querySelector( '.screen-reader-text' );
					here.textContent = '';
					if ( label ) {
						here.appendChild( label );
					}
					here.appendChild( document.createTextNode( current ? result.data.title : config.overview ) );
				}
				if ( push ) {
					window.history.pushState( { topic: current }, '', plain + hash );
				}
				if ( ! scrollToHash( hash ) ) {
					pane.scrollIntoView( { block: 'start', behavior: reduceMotion() ? 'auto' : 'smooth' } );
				}
				// Move keyboard and screen reader focus to the new title so the change is announced.
				titleEl().focus( { preventScroll: true } );
			} )
			.catch( ( error ) => {
				if ( error && 'AbortError' === error.name ) {
					return;
				}
				if ( staysOnThisScreen( url ) ) {
					window.location.href = url; // Anything went wrong: load the page the ordinary way.
				}
			} )
			.finally( () => {
				if ( request === controller ) {
					request = null;
					pane.classList.remove( 'is-loading' );
					pane.removeAttribute( 'aria-busy' );
					if ( statusEl() ) {
						statusEl().textContent = ''; // The focus move to the new heading says the rest.
					}
				}
			} );
	};

	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest ? event.target.closest( 'a[data-cobble-topic]' ) : null;
		if ( ! link || event.defaultPrevented || 0 !== event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || '_blank' === link.target ) {
			return;
		}
		if ( ! staysOnThisScreen( link.href ) ) {
			return;
		}
		event.preventDefault();
		const topic = link.getAttribute( 'data-cobble-topic' ) || '';
		const hash = link.hash || '';
		if ( topic === current && ! request ) {
			// Already open: just go to the top, or to the heading the link names.
			if ( ! scrollToHash( hash ) ) {
				pane.scrollIntoView( { block: 'start', behavior: reduceMotion() ? 'auto' : 'smooth' } );
			}
			titleEl().focus( { preventScroll: true } );
			return;
		}
		load( topic, link.href, true );
	} );

	window.addEventListener( 'popstate', () => {
		const topic = new URL( window.location.href ).searchParams.get( 'topic' ) || '';
		if ( topic !== current ) {
			load( topic, window.location.href, false );
		}
	} );

	// A guide opened with a heading in the address (…&topic=menus#docs-csv-import) scrolls to it once the page is ready.
	if ( window.location.hash ) {
		window.setTimeout( () => scrollToHash( window.location.hash ), 50 );
	}
}() );
