<?php
/**
 * Colours for each style, chosen on the Look tab of Settings → Theme Settings.
 *
 * Every style (Lampwright, Ember & Arch, Ashlar & Iron, Daylight) has a colour picker for each kind of colour: page
 * background, cards, text, muted text, accent, secondary, hero, menu board and footer. A box left empty keeps the style's
 * own colour, which is read from the theme's tokens.css so it is never a copy that could drift.
 *
 * The owner chooses the main colours; the shades that depend on them are worked out so the site stays readable: the
 * text on a button, the accent used on the hero and the footer, the second card shade, the footer's muted text and
 * the colours that follow the accent or the text (focus ring, small labels, menu board title). Each pair that must be read
 * (text on its background and so on) is checked as WCAG contrast, and a pair that is too faint is not saved.
 *
 * Stored in the `cobble_style_colors` option: style => role => #RRGGBB, overrides only.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

const COBBLE_STYLE_COLORS_OPTION = 'cobble_style_colors';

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
 * Red, green and blue of a colour (0 to 255).
 *
 * @param string $hex #RRGGBB.
 * @return array{0: int, 1: int, 2: int}
 */
function cobble_color_channels( $hex ) {
	return array( (int) hexdec( substr( $hex, 1, 2 ) ), (int) hexdec( substr( $hex, 3, 2 ) ), (int) hexdec( substr( $hex, 5, 2 ) ) );
}

/**
 * Relative luminance (WCAG 2.2).
 *
 * @param string $hex #RRGGBB.
 * @return float
 */
function cobble_color_luminance( $hex ) {
	$channels = cobble_color_channels( $hex );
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
 * Blend two colours: 0 is all of the first, 1 all of the second.
 *
 * @param string $a      #RRGGBB.
 * @param string $b      #RRGGBB.
 * @param float  $weight Share of the second colour.
 * @return string
 */
function cobble_color_mix( $a, $b, $weight ) {
	$from = cobble_color_channels( $a );
	$to   = cobble_color_channels( $b );
	return sprintf(
		'#%02X%02X%02X',
		(int) round( $from[0] + ( $to[0] - $from[0] ) * $weight ),
		(int) round( $from[1] + ( $to[1] - $from[1] ) * $weight ),
		(int) round( $from[2] + ( $to[2] - $from[2] ) * $weight )
	);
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
	$target = cobble_color_luminance( $against ) < 0.4 ? '#FFFFFF' : '#000000';
	for ( $step = 1; $step <= 20; $step++ ) {
		$candidate = cobble_color_mix( $hex, $target, $step / 20 );
		if ( cobble_color_contrast( $candidate, $against ) >= $minimum ) {
			return $candidate;
		}
	}
	return $target;
}

/**
 * How readable one colour is on another: good (4.5 and up), ui (3 to 4.5: fine for buttons and large text) or low (under 3).
 *
 * @param string $foreground #RRGGBB.
 * @param string $background #RRGGBB.
 * @return array{ratio: float, level: string}
 */
function cobble_color_check( $foreground, $background ) {
	$ratio = cobble_color_contrast( $foreground, $background );
	return array(
		'ratio' => round( $ratio, 1 ),
		'level' => $ratio >= 4.5 ? 'good' : ( $ratio >= 3 ? 'ui' : 'low' ),
	);
}

/**
 * The kinds of colour that have a picker: role => label, token in tokens.css, and a hint.
 *
 * @return array<string, array{label: string, token: string, hint: string}>
 */
function cobble_color_roles() {
	return array(
		'bg'          => array( 'label' => __( 'Page background', 'cobbleandcandle-core' ), 'token' => 'color-bg', 'hint' => __( 'Behind the whole page.', 'cobbleandcandle-core' ) ),
		'surface'     => array( 'label' => __( 'Cards and panels', 'cobbleandcandle-core' ), 'token' => 'color-surface', 'hint' => __( 'Menu cards, forms and boxes.', 'cobbleandcandle-core' ) ),
		'text'        => array( 'label' => __( 'Text', 'cobbleandcandle-core' ), 'token' => 'color-text', 'hint' => __( 'Headings and body text.', 'cobbleandcandle-core' ) ),
		'muted'       => array( 'label' => __( 'Muted text', 'cobbleandcandle-core' ), 'token' => 'color-muted', 'hint' => __( 'Captions, hours and small print.', 'cobbleandcandle-core' ) ),
		'accent'      => array( 'label' => __( 'Accent', 'cobbleandcandle-core' ), 'token' => 'color-accent', 'hint' => __( 'Buttons, links and highlights. Button text is black or white by itself.', 'cobbleandcandle-core' ) ),
		'brand_alt'   => array( 'label' => __( 'Secondary colour', 'cobbleandcandle-core' ), 'token' => 'color-brand-alt', 'hint' => __( 'A second highlight. Small labels made from it are kept readable by themselves.', 'cobbleandcandle-core' ) ),
		'hero'        => array( 'label' => __( 'Hero background', 'cobbleandcandle-core' ), 'token' => 'color-hero', 'hint' => __( 'The big banner at the top of a page.', 'cobbleandcandle-core' ) ),
		'hero_text'   => array( 'label' => __( 'Hero text', 'cobbleandcandle-core' ), 'token' => 'color-hero-text', 'hint' => __( 'Text on the banner.', 'cobbleandcandle-core' ) ),
		'board'       => array( 'label' => __( 'Menu board background', 'cobbleandcandle-core' ), 'token' => 'color-board', 'hint' => __( 'The chalkboard-style menu.', 'cobbleandcandle-core' ) ),
		'board_ink'   => array( 'label' => __( 'Menu board text', 'cobbleandcandle-core' ), 'token' => 'color-board-ink', 'hint' => __( 'Dish names and prices on the board.', 'cobbleandcandle-core' ) ),
		'footer'      => array( 'label' => __( 'Footer background', 'cobbleandcandle-core' ), 'token' => 'footer-bg', 'hint' => __( 'The bottom of every page.', 'cobbleandcandle-core' ) ),
		'footer_text' => array( 'label' => __( 'Footer text', 'cobbleandcandle-core' ), 'token' => 'footer-text', 'hint' => __( 'Links and text in the footer.', 'cobbleandcandle-core' ) ),
	);
}

/**
 * The pairs that must be read: [text role, background role, label].
 *
 * @return array<int, array{0: string, 1: string, 2: string}>
 */
function cobble_color_pairs() {
	return array(
		array( 'text', 'bg', __( 'Text on the page', 'cobbleandcandle-core' ) ),
		array( 'text', 'surface', __( 'Text on cards', 'cobbleandcandle-core' ) ),
		array( 'muted', 'bg', __( 'Muted text on the page', 'cobbleandcandle-core' ) ),
		array( 'accent', 'bg', __( 'Accent on the page', 'cobbleandcandle-core' ) ),
		array( 'hero_text', 'hero', __( 'Hero text', 'cobbleandcandle-core' ) ),
		array( 'board_ink', 'board', __( 'Menu board text', 'cobbleandcandle-core' ) ),
		array( 'footer_text', 'footer', __( 'Footer text', 'cobbleandcandle-core' ) ),
	);
}

/**
 * A style's colour tokens from the theme (name => #RRGGBB), or none when the theme can't say.
 *
 * @param string $slug Style slug.
 * @return array<string, string>
 */
function cobble_style_color_tokens( $slug ) {
	if ( ! function_exists( 'App\\direction_tokens' ) ) {
		return array();
	}
	$tokens = call_user_func( 'App\\direction_tokens', (string) $slug );
	return is_array( $tokens ) ? $tokens : array();
}

/**
 * The style's own colour for each role that has a picker.
 *
 * @param string $slug Style slug.
 * @return array<string, string> role => #RRGGBB.
 */
function cobble_style_color_defaults( $slug ) {
	$tokens = cobble_style_color_tokens( $slug );
	$out    = array();
	foreach ( cobble_color_roles() as $role => $info ) {
		$hex = cobble_color_normalize( $tokens[ $info['token'] ] ?? '' );
		if ( '' !== $hex ) {
			$out[ $role ] = $hex;
		}
	}
	return $out;
}

/**
 * Every style's saved colours, cleaned again on every read (they are printed into CSS): style => role => #RRGGBB.
 * A colour the owner chose with the older single Accent box counts for every style that has no accent of its own.
 *
 * @return array<string, array<string, string>>
 */
function cobble_style_colors() {
	$saved  = get_option( COBBLE_STYLE_COLORS_OPTION, array() );
	$saved  = is_array( $saved ) ? $saved : array();
	$legacy = cobble_color_normalize( get_option( 'cobble_accent', '' ) );
	$out    = array();
	foreach ( array_keys( cobble_setup_directions() ) as $slug ) {
		$defaults = cobble_style_color_defaults( $slug );
		$row      = is_array( $saved[ $slug ] ?? null ) ? $saved[ $slug ] : array();
		if ( '' !== $legacy && ! isset( $row['accent'] ) ) {
			$row['accent'] = $legacy;
		}
		foreach ( $defaults as $role => $default ) {
			$hex = cobble_color_normalize( $row[ $role ] ?? '' );
			if ( '' !== $hex && $hex !== $default ) {
				$out[ $slug ][ $role ] = $hex;
			}
		}
	}
	return $out;
}

/**
 * A style's colours as they will look: the style's own, with the owner's choices on top.
 *
 * @param string                $slug      Style slug.
 * @param array<string, string> $overrides Chosen colours (role => #RRGGBB).
 * @return array<string, string>
 */
function cobble_style_color_effective( $slug, array $overrides ) {
	return array_merge( cobble_style_color_defaults( $slug ), $overrides );
}

/**
 * How each pair that must be read comes out for a style.
 *
 * @param string                $slug      Style slug.
 * @param array<string, string> $overrides Chosen colours.
 * @return array<int, array{label: string, ratio: float, level: string}>
 */
function cobble_style_color_checks( $slug, array $overrides ) {
	$eff = cobble_style_color_effective( $slug, $overrides );
	$out = array();
	foreach ( cobble_color_pairs() as list( $fg, $bg, $label ) ) {
		if ( isset( $eff[ $fg ], $eff[ $bg ] ) ) {
			$out[] = array_merge( array( 'label' => $label ), cobble_color_check( $eff[ $fg ], $eff[ $bg ] ) );
		}
	}
	return $out;
}

/**
 * The CSS variables a style needs for the owner's colours: the chosen ones plus the shades worked out from them. Only
 * what differs from the style's own values is returned (name without dashes => #RRGGBB).
 *
 * @param string                $slug      Style slug.
 * @param array<string, string> $overrides Chosen colours.
 * @return array<string, string>
 */
function cobble_style_color_declarations( $slug, array $overrides ) {
	if ( ! $overrides ) {
		return array();
	}
	$tokens   = cobble_style_color_tokens( $slug );
	$roles    = cobble_color_roles();
	$defaults = cobble_style_color_defaults( $slug );
	$eff      = array_merge( $defaults, $overrides );
	$decl     = array();
	$set      = static function ( $token, $value ) use ( &$decl, $tokens ) {
		if ( strtoupper( (string) ( $tokens[ $token ] ?? '' ) ) !== $value ) {
			$decl[ $token ] = $value;
		}
	};
	$changed  = static fn( $role ) => isset( $overrides[ $role ] );

	foreach ( $overrides as $role => $hex ) {
		if ( isset( $roles[ $role ] ) ) {
			$decl[ $roles[ $role ]['token'] ] = $hex;
		}
	}

	// The accent on buttons, on the hero and in the footer: each is the accent, made readable for where it sits.
	if ( $changed( 'accent' ) ) {
		$set( 'color-accent-contrast', cobble_color_text_on( $eff['accent'] ) );
	}
	if ( isset( $tokens['color-hero-accent'], $eff['hero'] ) && ( $changed( 'accent' ) || $changed( 'hero' ) ) ) {
		$set( 'color-hero-accent', cobble_color_readable_on( $changed( 'accent' ) ? $eff['accent'] : $tokens['color-hero-accent'], $eff['hero'] ) );
	}
	if ( isset( $tokens['footer-accent'], $eff['footer'] ) && ( $changed( 'accent' ) || $changed( 'footer' ) ) ) {
		$footer_accent = cobble_color_readable_on( $changed( 'accent' ) ? $eff['accent'] : $tokens['footer-accent'], $eff['footer'] );
		$set( 'footer-accent', $footer_accent );
		$set( 'footer-accent-contrast', cobble_color_text_on( $footer_accent ) );
	}

	// Second card shade and the footer's quieter shades.
	if ( $changed( 'surface' ) && isset( $eff['text'] ) ) {
		$set( 'color-surface-2', cobble_color_mix( $eff['surface'], $eff['text'], 0.08 ) );
	}
	if ( ( $changed( 'footer' ) || $changed( 'footer_text' ) ) && isset( $eff['footer'], $eff['footer_text'] ) ) {
		$set( 'footer-surface', cobble_color_mix( $eff['footer'], $eff['footer_text'], 0.07 ) );
		$set( 'footer-muted', cobble_color_readable_on( cobble_color_mix( $eff['footer_text'], $eff['footer'], 0.25 ), $eff['footer'], 4.5 ) );
	}

	// Colours that follow another: the focus ring follows the text or the accent, small labels follow the secondary colour
	// or the accent, the board title follows the accent. A follower keeps readable on the surface it sits on.
	$followers = array(
		array( 'color-focus', 'bg', 3.0 ),
		array( 'color-eyebrow', 'bg', 4.5 ),
		array( 'color-board-title', 'board', 4.5 ),
	);
	foreach ( $followers as list( $token, $surface_role, $minimum ) ) {
		if ( ! isset( $tokens[ $token ], $eff[ $surface_role ] ) ) {
			continue;
		}
		$own     = strtoupper( $tokens[ $token ] );
		$value   = null;
		$follows = false;
		foreach ( array( 'text', 'accent', 'brand_alt' ) as $role ) {
			if ( $changed( $role ) && isset( $defaults[ $role ] ) && $defaults[ $role ] === $own ) {
				$value   = $eff[ $role ];
				$follows = true;
				break;
			}
		}
		if ( ! $follows && isset( $decl['color-hero-accent'], $tokens['color-hero-accent'] ) && strtoupper( $tokens['color-hero-accent'] ) === $own ) {
			$value   = $decl['color-hero-accent'];
			$follows = true;
		}
		if ( $follows || $changed( $surface_role ) ) {
			$set( $token, cobble_color_readable_on( null !== $value ? $value : $own, $eff[ $surface_role ], $minimum ) );
		}
	}

	return $decl;
}

/**
 * CSS for the front end: one block per style that has colours, scoped to that style so pages that show a different
 * style (a demo page) keep their own look. The attribute selector outweighs the style's own [data-theme] block.
 *
 * @return string
 */
function cobble_style_colors_css() {
	$css = '';
	foreach ( cobble_style_colors() as $slug => $overrides ) {
		$decl = cobble_style_color_declarations( $slug, $overrides );
		if ( ! $decl ) {
			continue;
		}
		$parts = array();
		foreach ( $decl as $token => $hex ) {
			$parts[] = '--' . $token . ':' . $hex;
		}
		$css .= 'html[data-theme="' . $slug . '"]{' . implode( ';', $parts ) . '}';
	}
	return $css;
}

/**
 * Print it after the theme's own styles.
 */
function cobble_style_colors_print() {
	$css = cobble_style_colors_css();
	if ( '' !== $css ) {
		echo '<style id="cobble-style-colors">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- style slugs come from the theme's own list and every value was reduced to #RRGGBB.
	}
}
add_action( 'wp_head', 'cobble_style_colors_print', 100 );

/**
 * Block editor: the active style's colours in the editor canvas, so previews match the front end.
 *
 * @param array<string, mixed> $settings Editor settings.
 * @return array<string, mixed>
 */
function cobble_style_colors_editor_styles( $settings ) {
	$slug      = cobble_setup_current_direction();
	$overrides = cobble_style_colors()[ $slug ] ?? array();
	$decl      = cobble_style_color_declarations( $slug, $overrides );
	if ( $decl ) {
		$parts = array();
		foreach ( $decl as $token => $hex ) {
			$parts[] = '--' . $token . ':' . $hex;
		}
		$settings['styles']   = isset( $settings['styles'] ) && is_array( $settings['styles'] ) ? $settings['styles'] : array();
		$settings['styles'][] = array( 'css' => ':root{' . implode( ';', $parts ) . '}' );
	}
	return $settings;
}
add_filter( 'block_editor_settings_all', 'cobble_style_colors_editor_styles', 30 );

/**
 * Save the colours from the Look tab: all of them or none, with the reasons when none. A box left empty, or set to the
 * style's own colour, stores nothing.
 *
 * @param mixed $posted cobble_colors: style => role => value.
 * @return array<int, string> Problems to show (empty when saved).
 */
function cobble_style_colors_save( $posted ) {
	$posted     = is_array( $posted ) ? $posted : array();
	$directions = cobble_setup_directions();
	$roles      = cobble_color_roles();
	$new        = array();
	$errors     = array();

	foreach ( $directions as $slug => $direction ) {
		$name     = (string) ( $direction['label'] ?? $slug );
		$defaults = cobble_style_color_defaults( $slug );
		$row      = is_array( $posted[ $slug ] ?? null ) ? $posted[ $slug ] : array();
		foreach ( $roles as $role => $info ) {
			if ( ! isset( $defaults[ $role ] ) || ! isset( $row[ $role ] ) || ! is_scalar( $row[ $role ] ) || '' === trim( (string) $row[ $role ] ) ) {
				continue;
			}
			$hex = cobble_color_normalize( $row[ $role ] );
			if ( '' === $hex ) {
				/* translators: 1: style name, 2: kind of colour. */
				$errors[] = sprintf( __( '%1$s, %2$s: use a colour like #B14E25.', 'cobbleandcandle-core' ), $name, $info['label'] );
			} elseif ( $hex !== $defaults[ $role ] ) {
				$new[ $slug ][ $role ] = $hex;
			}
		}
	}
	if ( ! $errors ) {
		foreach ( $new as $slug => $overrides ) {
			foreach ( cobble_style_color_checks( $slug, $overrides ) as $check ) {
				if ( 'low' === $check['level'] ) {
					/* translators: 1: style name, 2: what is hard to read, 3: contrast ratio such as 1.8. */
					$errors[] = sprintf( __( '%1$s: %2$s is too faint to read (%3$s to 1).', 'cobbleandcandle-core' ), (string) ( $directions[ $slug ]['label'] ?? $slug ), $check['label'], number_format_i18n( $check['ratio'], 1 ) );
				}
			}
		}
	}
	if ( $errors ) {
		array_unshift( $errors, __( 'The colours were not saved. Nothing changed until every colour is right:', 'cobbleandcandle-core' ) );
		return $errors;
	}
	if ( $new ) {
		update_option( COBBLE_STYLE_COLORS_OPTION, $new, false );
	} else {
		delete_option( COBBLE_STYLE_COLORS_OPTION );
	}
	delete_option( 'cobble_accent' ); // Folded into the colours above, so a later reset really resets.
	return array();
}

/**
 * The sentence for a result level.
 *
 * @param string $level good, ui or low.
 * @return string
 */
function cobble_color_level_text( $level ) {
	$text = array(
		'good' => __( 'easy to read', 'cobbleandcandle-core' ),
		'ui'   => __( 'hard to read when small', 'cobbleandcandle-core' ),
		'low'  => __( 'too faint to save', 'cobbleandcandle-core' ),
	);
	return $text[ $level ] ?? '';
}

/**
 * The colour pickers for one style, inside its card on the Look tab.
 *
 * @param string $slug  Style slug.
 * @param string $label Style name.
 */
function cobble_render_style_colors( $slug, $label ) {
	$defaults = cobble_style_color_defaults( $slug );
	if ( ! $defaults ) {
		return;
	}
	$overrides = cobble_style_colors()[ $slug ] ?? array();
	$eff       = array_merge( $defaults, $overrides );
	$roles     = cobble_color_roles();
	$checks    = cobble_style_color_checks( $slug, $overrides );
	$symbol    = array( 'good' => '✓', 'ui' => '!', 'low' => '✕' );
	$count     = count( $overrides );
	?>
	<details class="cobble-colors" data-style="<?php echo esc_attr( $slug ); ?>" data-name="<?php echo esc_attr( $label ); ?>" data-defaults="<?php echo esc_attr( (string) wp_json_encode( $defaults ) ); ?>" data-pairs="<?php echo esc_attr( (string) wp_json_encode( cobble_color_pairs() ) ); ?>"<?php echo $count ? ' open' : ''; ?>>
		<summary>
			<?php
			echo esc_html(
				$count
					? sprintf( /* translators: 1: style name, 2: number of changed colours. */ __( 'Colours for %1$s (%2$d changed)', 'cobbleandcandle-core' ), $label, $count )
					: sprintf( /* translators: %s: style name. */ __( 'Colours for %s', 'cobbleandcandle-core' ), $label )
			);
			?>
		</summary>
		<div class="cobble-colors-body">
			<div class="cobble-colors-grid">
				<?php foreach ( $roles as $role => $info ) : ?>
					<?php
					if ( ! isset( $defaults[ $role ] ) ) {
						continue;
					}
					$id = 'cobble-color-' . $slug . '-' . $role;
					?>
					<div class="cobble-color-row">
						<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $info['label'] ); ?></label>
						<span class="cobble-color-inputs">
							<input type="color" class="cobble-color-picker" value="<?php echo esc_attr( strtolower( $eff[ $role ] ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: kind of colour, 2: style name. */ __( 'Pick a colour: %1$s, %2$s', 'cobbleandcandle-core' ), $info['label'], $label ) ); ?>">
							<input type="text" id="<?php echo esc_attr( $id ); ?>" class="cobble-color-text code" name="cobble_colors[<?php echo esc_attr( $slug ); ?>][<?php echo esc_attr( $role ); ?>]" data-role="<?php echo esc_attr( $role ); ?>" value="<?php echo esc_attr( $overrides[ $role ] ?? '' ); ?>" placeholder="<?php echo esc_attr( $defaults[ $role ] ); ?>" maxlength="7" size="9" autocomplete="off" spellcheck="false" aria-describedby="<?php echo esc_attr( $id . '-hint' ); ?>">
							<button type="button" class="button cobble-color-reset" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: kind of colour, 2: style name. */ __( 'Use the style’s own colour: %1$s, %2$s', 'cobbleandcandle-core' ), $info['label'], $label ) ); ?>"><?php esc_html_e( 'Reset', 'cobbleandcandle-core' ); ?></button>
						</span>
						<span class="description" id="<?php echo esc_attr( $id . '-hint' ); ?>"><?php echo esc_html( $info['hint'] ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="cobble-colors-side">
				<div class="cobble-style-preview" aria-hidden="true">
					<div class="pv-page" style="background:<?php echo esc_attr( $eff['bg'] ?? '' ); ?>;color:<?php echo esc_attr( $eff['text'] ?? '' ); ?>">
						<div class="pv-hero" style="background:<?php echo esc_attr( $eff['hero'] ?? '' ); ?>;color:<?php echo esc_attr( $eff['hero_text'] ?? '' ); ?>">Aa</div>
						<div class="pv-card" style="background:<?php echo esc_attr( $eff['surface'] ?? '' ); ?>">
							<b>Aa</b> <i style="color:<?php echo esc_attr( $eff['muted'] ?? '' ); ?>">Aa</i> <u style="color:<?php echo esc_attr( $eff['brand_alt'] ?? '' ); ?>">Aa</u>
							<span class="pv-btn" style="background:<?php echo esc_attr( $eff['accent'] ?? '' ); ?>;color:<?php echo esc_attr( isset( $eff['accent'] ) ? cobble_color_text_on( $eff['accent'] ) : '' ); ?>">Book</span>
						</div>
						<div class="pv-board" style="background:<?php echo esc_attr( $eff['board'] ?? '' ); ?>;color:<?php echo esc_attr( $eff['board_ink'] ?? '' ); ?>">Aa</div>
						<div class="pv-foot" style="background:<?php echo esc_attr( $eff['footer'] ?? '' ); ?>;color:<?php echo esc_attr( $eff['footer_text'] ?? '' ); ?>">Aa</div>
					</div>
				</div>
				<ul class="cobble-color-checks" aria-live="polite">
					<?php foreach ( $checks as $check ) : ?>
						<li data-level="<?php echo esc_attr( $check['level'] ); ?>"><span aria-hidden="true"><?php echo esc_html( $symbol[ $check['level'] ] ); ?></span> <?php echo esc_html( sprintf( /* translators: 1: what is read, 2: contrast ratio such as 7.2, 3: how readable. */ __( '%1$s: %2$s to 1, %3$s', 'cobbleandcandle-core' ), $check['label'], number_format_i18n( $check['ratio'], 1 ), cobble_color_level_text( $check['level'] ) ) ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p><button type="button" class="button cobble-colors-reset"><?php esc_html_e( 'Use all of this style’s own colours', 'cobbleandcandle-core' ); ?></button></p>
			</div>
		</div>
	</details>
	<?php
}

/**
 * Scripts for the live checks and preview on the Look tab.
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
			/* translators: 1: what is read, 2: contrast ratio such as 7.2, 3: how readable. */
			'line'    => __( '%1$s: %2$s to 1, %3$s', 'cobbleandcandle-core' ),
			'good'    => cobble_color_level_text( 'good' ),
			'ui'      => cobble_color_level_text( 'ui' ),
			'low'     => cobble_color_level_text( 'low' ),
			/* translators: 1: style name, 2: number of changed colours. */
			'changed' => __( 'Colours for %1$s (%2$d changed)', 'cobbleandcandle-core' ),
			/* translators: %s: style name. */
			'plain'   => __( 'Colours for %s', 'cobbleandcandle-core' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'cobble_enqueue_color_assets' );
