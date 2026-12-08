/**
 * The theme's icons inside the editor canvas. The front end draws them from an inline SVG sprite; the editor has no
 * sprite, so the theme passes the same paths as window.cobbleIcons (app/setup.php, enqueue_block_editor_assets).
 * Without the theme, icons show as an empty square of the same size and the picker falls back to a short list.
 */
const FALLBACK_ICONS = [ 'flame', 'leaf', 'clock', 'star', 'glass', 'users' ];

/**
 * Icon names the theme offers.
 *
 * @return {Array<string>} Names.
 */
export function iconNames() {
	const icons = window.cobbleIcons;
	return icons && typeof icons === 'object'
		? Object.keys( icons )
		: FALLBACK_ICONS;
}

/**
 * Icon choices for a SelectControl.
 *
 * @return {Array<{label: string, value: string}>} Options.
 */
export function iconOptions() {
	return iconNames().map( ( name ) => ( { label: name, value: name } ) );
}

/**
 * One theme icon, decorative (aria-hidden), as the front end draws it.
 *
 * @param {Object} props             Props.
 * @param {string} props.name        Icon name (sprite symbol without the "i-" prefix).
 * @param {string} [props.className] Classes.
 * @return {Element} SVG.
 */
export function ThemeIcon( { name, className = 'i' } ) {
	const paths = window.cobbleIcons?.[ name ];
	if ( typeof paths !== 'string' ) {
		return <span className={ className } aria-hidden="true" />;
	}
	// The paths are the theme's own static sprite (resources/views/partials/icon-sprite.blade.php), not user input.
	return (
		<svg
			className={ className }
			viewBox="0 0 24 24"
			aria-hidden="true"
			focusable="false"
			dangerouslySetInnerHTML={ { __html: paths } }
		/>
	);
}
