/**
 * Post Article front end (Interactivity API), store "cobbleandcandle/post-article": the reading progress bar, a thin
 * line at the top that fills as the article scrolls past. It is decoration (aria-hidden) and hidden by CSS under
 * prefers-reduced-motion. Share links and the newsletter form use their own shared stores.
 */
import { store, getElement } from '@wordpress/interactivity';

store( 'cobbleandcandle/post-article', {
	callbacks: {
		/** Scroll listener, throttled to one update per frame; the bar's transform is set directly. */
		progress() {
			const bar = getElement().ref;
			const article =
				bar.parentElement.querySelector( '.jpost-text' ) ||
				bar.parentElement;
			let frame = 0;
			const update = () => {
				frame = 0;
				const r = article.getBoundingClientRect();
				const total = r.height - window.innerHeight * 0.6;
				// A short post fits on one screen: the bar is full once its end is in view.
				let p = r.bottom <= window.innerHeight ? 1 : 0;
				if ( total > 0 ) {
					p = Math.min( 1, Math.max( 0, -r.top / total ) );
				}
				bar.style.transform = `scaleX(${ p })`;
			};
			const onScroll = () => {
				if ( ! frame ) {
					frame = window.requestAnimationFrame( update );
				}
			};
			window.addEventListener( 'scroll', onScroll, { passive: true } );
			update();
			return () => window.removeEventListener( 'scroll', onScroll );
		},
	},
} );
