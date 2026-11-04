<?php
/**
 * Accent colour: one brand colour for buttons, links and highlights, chosen on the Look tab of Settings → Theme Settings.
 *
 * The owner picks one colour. Everything else is worked out so the site stays readable:
 * - the text on a button is black or white, whichever reads better on the accent;
 * - the accent used on the hero and in the footer is nudged lighter or darker for those backgrounds when it would be hard to read;
 * - the colour chosen is checked against the page background (WCAG contrast) and a colour that is too faint is not saved.
 *
 * Stored in the `cobble_accent` option (a #RRGGBB value, or empty to use the style's own colour).
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

const COBBLE_ACCENT_OPTION = 'cobble_accent';

/**
 * A clean #RRGGBB value from user input, or '' when it is not a colour.
 *
 * @param mixed $value Raw value (#abc, #AABBCC, with or without the #).
 * @return string
 */
function cobble_color_normalize( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$value = trim( (string) $value );
	if ( '' !== $value && '#' !== $value[0] ) {
		$value = '#' . $value;
	}
	$hex = sanitize_hex_color( $value );
	if ( ! is_string( $hex ) || '' === $hex ) {
		return '';
	}
	if ( 4 === strlen( $hex ) ) { // #abc becomes #aabbcc.
		$hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
	}
	return strtoupper( $hex );
}

/**
 * Relative luminance (WCAG 2.2).
 *
 * @param string $hex #RRGGBB.
 * @return float
 */
function cobble_color_luminance( $hex ) {
	$channels = array( hexdec( substr( $hex, 1, 2 ) ), hexdec( substr( $hex, 3, 2 ) ), hexdec( substr( $hex, 5, 2 ) ) );
	foreach ( $channels as $i => $value ) {
		$value          = $value / 255;
		$channels[ $i ] = $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

/**
 * Contrast ratio between two colours (1 to 21).
 *
 * @param string $a #RRGGBB.
 * @param string $b #RRGGBB.
 * @return float
 */
function cobble_color_contrast( $a, $b ) {
	$la = cobble_color_luminance( $a );
	$lb = cobble_color_luminance( $b );
	return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
}

/**
 * White, soft black or black, whichever reads best on a colour (always at least 4.5:1).
 *
 * @param string $hex #RRGGBB.
 * @return string
 */
function cobble_color_text_on( $hex ) {
	$white = cobble_color_contrast( $hex, '#FFFFFF' );
	$ink   = cobble_color_contrast( $hex, '#111111' );
	if ( max( $white, $ink ) < 4.5 ) { // Mid greys: soft black falls just short, pure black never does.
		return '#000000';
	}
	return $white >= $ink ? '#FFFFFF' : '#111111';
}

/**
 * Move a colour towards white (on a dark background) or black (on a light one) until it reaches a contrast ratio,
 * changing it as little as possible. A colour that already reaches it is returned unchanged.
 *
 * @param string $hex     #RRGGBB.
 * @param string $against Background #RRGGBB.
 * @param float  $minimum Contrast ratio to reach.
 * @return string
 */
function cobble_color_readable_on( $hex, $against, $minimum = 4.5 ) {
	if ( cobble_color_contrast( $hex, $against ) >= $minimum ) {
		return $hex;
	}
	$target = cobble_color_luminance( $against ) < 0.4 ? array( 255, 255, 255 ) : array( 0, 0, 0 );
	$from   = array( hexdec( substr( $hex, 1, 2 ) ), hexdec( substr( $hex, 3, 2 ) ), hexdec( substr( $hex, 5, 2 ) ) );
	for ( $step = 1; $step <= 20; $step++ ) {
		$mix       = $step / 20;
		$candidate = sprintf(
			'#%02X%02X%02X',
			(int) round( $from[0] + ( $target[0] - $from[0] ) * $mix ),
			(int) round( $from[1] + ( $target[1] - $from[1] ) * $mix ),
			(int) round( $from[2] + ( $target[2] - $from[2] ) * $mix )
		);
		if ( cobble_color_contrast( $candidate, $against ) >= $minimum ) {
			return $candidate;
		}
	}
	return sprintf( '#%02X%02X%02X', $target[0], $target[1], $target[2] );
}

/**
 * The saved accent colour ('' when the style's own is used). Checked again on every read, because it is printed into CSS.
 *
 * @return string
 */
function cobble_accent() {
	return cobble_color_normalize( get_option( COBBLE_ACCENT_OPTION, '' ) );
}

/**
 * The surfaces the accent sits on for a style: page, hero and footer backgrounds.
 *
 * @param string $direction Style slug ('' for the active one).
 * @return array{page: string, hero: string, footer: string}
 */
function cobble_accent_surfaces( $direction = '' ) {
	$all     = cobble_setup_directions();
	$slug    = '' !== $direction ? $direction : cobble_setup_current_direction();
	$surface = isset( $all[ $slug ]['surfaces'] ) && is_array( $all[ $slug ]['surfaces'] ) ? array_values( $all[ $slug ]['surfaces'] ) : array();
	$page    = cobble_color_normalize( $surface[0] ?? '' );
	$page    = '' !== $page ? $page : cobble_color_normalize( $all[ $slug ]['sw'][0] ?? '' );
	$page    = '' !== $page ? $page : '#15110D';
	$hero    = cobble_color_normalize( $surface[1] ?? '' );
	$footer  = cobble_color_normalize( $surface[2] ?? '' );
	return array(
		'page'   => $page,
		'hero'   => '' !== $hero ? $hero : $page,
		'footer' => '' !== $footer ? $footer : $page,
	);
}

/**
 * How a colour reads on the page background.
 *
 * @param string $hex        #RRGGBB.
 * @param string $background Page background #RRGGBB.
 * @return array{ratio: float, level: string, message: string, suggestion: string} Level: good (4.5+), ui (3 to 4.5), low (under 3).
 */
function cobble_accent_check( $hex, $background ) {
	$ratio      = round( cobble_color_contrast( $hex, $background ), 1 );
	$lighter    = cobble_color_luminance( $background ) < 0.4;
	$suggestion = cobble_color_readable_on( $hex, $background, 4.5 );
	if ( $ratio >= 4.5 ) {
		return array(
			'ratio'      => $ratio,
			'level'      => 'good',
			'message'    => sprintf( /* translators: %s: contrast ratio such as 7.2. */ __( 'Easy to read: %s to 1 against the page background. Good for buttons, links and text.', 'cobbleandcandle-core' ), number_format_i18n( $ratio, 1 ) ),
			'suggestion' => '',
		);
	}
	if ( $ratio >= 3 ) {
		return array(
			'ratio'      => $ratio,
			'level'      => 'ui',
			'message'    => sprintf( /* translators: 1: contrast ratio such as 3.6, 2: lighter or darker. */ __( 'Fine for buttons and icons (%1$s to 1), but small text and links in this colour will be hard to read. A %2$s shade is easier on the eyes.', 'cobbleandcandle-core' ), number_format_i18n( $ratio, 1 ), $lighter ? __( 'lighter', 'cobbleandcandle-core' ) : __( 'darker', 'cobbleandcandle-core' ) ),
			'suggestion' => $suggestion,
		);
	}
	return array(
		'ratio'      => $ratio,
		'level'      => 'low',
		'message'    => sprintf( /* translators: 1: contrast ratio such as 1.8, 2: lighter or darker. */ __( 'Too faint (%1$s to 1): it would nearly disappear into the page, so it can’t be saved. Pick a %2$s shade.', 'cobbleandcandle-core' ), number_format_i18n( $ratio, 1 ), $lighter ? __( 'lighter', 'cobbleandcandle-core' ) : __( 'darker', 'cobbleandcandle-core' ) ),
		'suggestion' => $suggestion,
	);
}

/**
 * Save the accent from the Look tab. Returns the problem to show, or '' when it was saved (or cleared).
 *
 * @param string $raw   What was typed or picked ('' clears it).
 * @param string $style Style slug the owner is saving with (the one that will be active).
 * @return string
 */
function cobble_accent_save( $raw, $style ) {
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		delete_option( COBBLE_ACCENT_OPTION );
		return '';
	}
	$hex = cobble_color_normalize( $raw );
	if ( '' === $hex ) {
		return __( 'The accent colour was not saved: it has to look like #B14E25.', 'cobbleandcandle-core' );
	}
	$check = cobble_accent_check( $hex, cobble_accent_surfaces( $style )['page'] );
	if ( 'low' === $check['level'] ) {
		return sprintf( /* translators: 1: the colour, 2: explanation. */ __( 'The accent colour %1$s was not saved. %2$s', 'cobbleandcandle-core' ), $hex, $check['message'] );
	}
	update_option( COBBLE_ACCENT_OPTION, $hex, false );
	return '';
}

/**
 * The CSS that applies the accent, or '' when none is set.
 *
 * @return string
 */
function cobble_accent_css() {
	$accent = cobble_accent();
	if ( '' === $accent ) {
		return '';
	}
	$surface = cobble_accent_surfaces();
	$hero    = cobble_color_readable_on( $accent, $surface['hero'] );
	$footer  = cobble_color_readable_on( $accent, $surface['footer'] );
	// html:root beats the style's own [data-theme] block, which has the same weight as a plain :root.
	return sprintf(
		'html:root{--color-accent:%1$s;--color-accent-contrast:%2$s;--color-hero-accent:%3$s;--footer-accent:%4$s;--footer-accent-contrast:%5$s}',
		$accent,
		cobble_color_text_on( $accent ),
		$hero,
		$footer,
		cobble_color_text_on( $footer )
	);
}

/**
 * Print it on the front end, after the theme's own styles.
 */
function cobble_accent_print() {
	$css = cobble_accent_css();
	if ( '' !== $css ) {
		echo '<style id="cobble-accent">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from values that cobble_color_normalize() reduced to #RRGGBB.
	}
}
add_action( 'wp_head', 'cobble_accent_print', 100 );

/**
 * Block editor: the same colour in the editor canvas, so previews match the front end.
 *
 * @param array<string, mixed> $settings Editor settings.
 * @return array<string, mixed>
 */
function cobble_accent_editor_styles( $settings ) {
	$css = cobble_accent_css();
	if ( '' !== $css ) {
		$settings['styles']   = isset( $settings['styles'] ) && is_array( $settings['styles'] ) ? $settings['styles'] : array();
		$settings['styles'][] = array( 'css' => $css );
	}
	return $settings;
}
add_filter( 'block_editor_settings_all', 'cobble_accent_editor_styles', 30 );

/**
 * The Accent colour row for the Look tab.
 */
function cobble_render_accent_row() {
	$accent  = cobble_accent();
	$surface = cobble_accent_surfaces();
	$shown   = '' !== $accent ? $accent : '';
	$check   = '' !== $accent ? cobble_accent_check( $accent, $surface['page'] ) : null;
	?>
	<tr>
		<th scope="row"><label for="cobble-accent"><?php esc_html_e( 'Accent colour', 'cobbleandcandle-core' ); ?></label></th>
		<td>
			<p class="cobble-accent-field">
				<input type="color" id="cobble-accent-picker" value="<?php echo esc_attr( '' !== $shown ? strtolower( $shown ) : '#c79a55' ); ?>" aria-label="<?php esc_attr_e( 'Pick a colour', 'cobbleandcandle-core' ); ?>">
				<input type="text" id="cobble-accent" name="cobble_accent" value="<?php echo esc_attr( $shown ); ?>" placeholder="<?php esc_attr_e( 'Style’s own colour', 'cobbleandcandle-core' ); ?>" maxlength="7" size="9" autocomplete="off" spellcheck="false" class="code" aria-describedby="cobble-accent-help cobble-accent-check">
				<button type="button" class="button" id="cobble-accent-clear"><?php esc_html_e( 'Use the style’s own colour', 'cobbleandcandle-core' ); ?></button>
			</p>
			<p class="description" id="cobble-accent-help"><?php esc_html_e( 'Used for buttons, links and highlights. Button text switches between black and white by itself, and the hero and footer get a matching shade that stays readable. Leave empty to use the style’s own colour.', 'cobbleandcandle-core' ); ?></p>
			<p id="cobble-accent-check" class="cobble-accent-check" aria-live="polite" data-level="<?php echo esc_attr( $check ? $check['level'] : '' ); ?>" data-bg="<?php echo esc_attr( $surface['page'] ); ?>"><?php echo $check ? esc_html( $check['message'] ) : ''; ?></p>
		</td>
	</tr>
	<?php
}

/**
 * Scripts for the live contrast check on the Look tab.
 *
 * @param string $hook Current admin page hook.
 */
function cobble_enqueue_color_assets( $hook ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab is open.
	if ( 'settings_page_cobble-setup' !== $hook || ! isset( $_GET['step'] ) || 'look' !== sanitize_key( wp_unslash( $_GET['step'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab is open, nothing is changed.
		return;
	}
	wp_enqueue_script( 'cobble-colors', COBBLE_CORE_URL . 'assets/colors.js', array(), COBBLE_CORE_VERSION, true );
	wp_localize_script(
		'cobble-colors',
		'cobbleColors',
		array(
			/* translators: %s: contrast ratio such as 7.2. */
			'good'     => __( 'Easy to read: %s to 1 against the page background. Good for buttons, links and text.', 'cobbleandcandle-core' ),
			/* translators: 1: contrast ratio such as 3.6, 2: lighter or darker. */
			'ui'       => __( 'Fine for buttons and icons (%1$s to 1), but small text and links in this colour will be hard to read. A %2$s shade is easier on the eyes.', 'cobbleandcandle-core' ),
			/* translators: 1: contrast ratio such as 1.8, 2: lighter or darker. */
			'low'      => __( 'Too faint (%1$s to 1): it would nearly disappear into the page, so it can’t be saved. Pick a %2$s shade.', 'cobbleandcandle-core' ),
			'lighter'  => __( 'lighter', 'cobbleandcandle-core' ),
			'darker'   => __( 'darker', 'cobbleandcandle-core' ),
			'invalid'  => __( 'Type a colour like #B14E25.', 'cobbleandcandle-core' ),
			/* translators: %s: a colour such as #B14E25. */
			'useThis'  => __( 'Use %s', 'cobbleandcandle-core' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'cobble_enqueue_color_assets' );
