<?php
/**
 * Plugin Name:       Cobble & Candle Demo Bar
 * Plugin URI:        https://github.com/matthummel-pa/wp-cobbleandcandle
 * Description:       The "Theme demo" bar for the Cobble & Candle demo site: business type and style switchers, a "Get this theme" button, an Acreline button, and a strip that introduces you. For demo sites only; never install it on a customer's site.
 * Version:           1.0.1
 * Requires at least: 6.6
 * Requires PHP:      8.3
 * Author:            Matt Hummel
 * Author URI:        https://matthummel.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cobbleandcandle-demo-bar
 *
 * @package CobbleAndCandleDemoBar
 */

defined( 'ABSPATH' ) || exit;

define( 'CBDB_VERSION', '1.0.1' );
define( 'CBDB_DIR', plugin_dir_path( __FILE__ ) );
define( 'CBDB_URL', plugin_dir_url( __FILE__ ) );
define( 'CBDB_OPTION', 'cobbleandcandle_demo_bar' );
require_once CBDB_DIR . 'includes/acreline.php';

// A demo site is not a sale: keep Freemius (opt-in and license prompts) off. The theme only sets its product ID when none
// is defined yet, and plugins load before the theme.
if ( ! defined( 'COBBLE_FREEMIUS_ID' ) ) {
	define( 'COBBLE_FREEMIUS_ID', '' );
}

/**
 * Is the Cobble & Candle theme (or a child of it) running? The bar reads its style directions and business kinds.
 *
 * @return bool
 */
function cbdb_theme_ready() {
	return function_exists( '\App\directions' ) && function_exists( '\App\kinds' );
}

/**
 * Saved settings over the defaults. The strip details fall back to the ones that older theme builds kept in the Brand
 * tab (creator_*), so moving to this plugin does not lose them.
 *
 * @return array<string, mixed>
 */
function cbdb_settings() {
	$brand = (array) get_option( 'cobbleandcandle_brand', array() );
	$def   = array(
		'link'         => 'https://matthummel.com/projects/cobbleandcandle/',
		'show_strip'   => 1,
		'photo'        => (int) ( $brand['creator_photo'] ?? 0 ),
		'tagline'      => (string) ( $brand['creator_tagline'] ?? '' ),
		'button_label' => (string) ( $brand['creator_button_label'] ?? '' ),
		'button_url'   => (string) ( $brand['creator_button_url'] ?? '' ),
	);
	return array_merge( $def, (array) get_option( CBDB_OPTION, array() ) );
}

/**
 * Clean the posted settings.
 *
 * @param mixed $in Posted values.
 * @return array<string, mixed>
 */
function cbdb_sanitize( $in ) {
	$in = is_array( $in ) ? $in : array();
	return array(
		'link'         => esc_url_raw( (string) ( $in['link'] ?? '' ) ),
		'show_strip'   => ! empty( $in['show_strip'] ) ? 1 : 0,
		'photo'        => absint( $in['photo'] ?? 0 ),
		'tagline'      => mb_substr( trim( sanitize_text_field( (string) ( $in['tagline'] ?? '' ) ) ), 0, 120 ),
		'button_label' => mb_substr( trim( sanitize_text_field( (string) ( $in['button_label'] ?? '' ) ) ), 0, 30 ),
		'button_url'   => esc_url_raw( (string) ( $in['button_url'] ?? '' ) ),
	);
}

/**
 * Should the bar print on this request? Front end only, and never in feeds or the block editor.
 *
 * @return bool
 */
function cbdb_active() {
	return ! is_admin() && ! is_feed() && cbdb_theme_ready();
}

/**
 * A small inline icon (the plugin draws its own, so it does not depend on the theme's sprite).
 *
 * @param string $name palette | arrow | close | pin.
 * @return string SVG markup.
 */
function cbdb_icon( $name ) {
	$paths = array(
		'palette' => '<path d="M12 3a9 9 0 1 0 0 18c1.2 0 2-.8 2-1.8 0-.5-.2-.9-.5-1.3-.3-.4-.5-.8-.5-1.3 0-1 .8-1.8 1.8-1.8H17a4 4 0 0 0 4-4C21 6.5 17 3 12 3z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10.5" cy="7.5" r="1"/><circle cx="15" cy="7.5" r="1"/>',
		'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'close'   => '<path d="M6 6l12 12M18 6L6 18"/>',
		'pin'     => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
	);
	return '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ( $paths[ $name ] ?? '' ) . '</svg>'; // Static markup written above.
}

/**
 * Before the page paints: re-apply a visitor's chosen style (or ?theme=), remembered per business kind.
 */
function cbdb_prepaint() {
	if ( ! cbdb_active() ) {
		return;
	}
	$pattern = implode( '|', array_map( 'preg_quote', array_keys( \App\directions() ) ) );
	$js      = "(function(d){try{var k=d.documentElement.dataset.kind?'rm-theme:'+d.documentElement.dataset.kind:'rm-theme';var t=new URLSearchParams(location.search).get('theme')||localStorage.getItem(k);if(/^(" . $pattern . ")$/.test(t)){d.documentElement.dataset.theme=t;localStorage.setItem(k,t)}}catch(e){}})(document);";
	echo wp_get_inline_script_tag( $js ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- script tag built by core; the pattern is the theme's own direction slugs, regex-quoted.
}
add_action( 'wp_head', 'cbdb_prepaint', 2 );

/**
 * Print the bar at the top of the page.
 */
function cbdb_render() {
	if ( ! cbdb_active() ) {
		return;
	}
	$s          = cbdb_settings();
	$directions = \App\directions();
	$current    = function_exists( '\App\direction' ) ? \App\direction() : '';
	$kind_now   = function_exists( '\App\page_kind' ) ? \App\page_kind() : '';
	if ( '' === $kind_now && is_front_page() ) {
		$kind_now = 'restaurant';
	}
	$kinds = array();
	if ( function_exists( '\App\kind_home_url' ) ) {
		foreach ( \App\kinds() as $slug => $def ) {
			$url = \App\kind_home_url( $slug );
			if ( '' !== $url ) {
				$kinds[ $slug ] = array( $url, (string) $def['label'] );
			}
		}
	}
	$photo = (int) $s['photo'];
	$url   = esc_url( (string) $s['button_url'] );
	$label = '' !== (string) $s['button_label'] ? (string) $s['button_label'] : __( 'Get in touch', 'cobbleandcandle-demo-bar' );
	?>
	<div class="demobar" id="cbdb" data-demobar>
		<div class="container demobar-in">
			<span class="demobar-brand"><?php echo cbdb_icon( 'palette' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><strong><?php esc_html_e( 'Cobble & Candle', 'cobbleandcandle-demo-bar' ); ?></strong> <span class="demobar-tag"><?php esc_html_e( 'Theme demo', 'cobbleandcandle-demo-bar' ); ?></span></span>
			<div class="demobar-sw">
				<?php if ( count( $kinds ) > 1 ) : ?>
					<nav class="kindsw" aria-label="<?php esc_attr_e( 'Demo: business type', 'cobbleandcandle-demo-bar' ); ?>">
						<span class="kindsw-label"><?php echo cbdb_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Demo', 'cobbleandcandle-demo-bar' ); ?></span></span>
						<?php foreach ( $kinds as $slug => list( $kind_url, $kind_label ) ) : ?>
							<a class="ksw" href="<?php echo esc_url( $kind_url ); ?>"<?php echo $slug === $kind_now ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $kind_label ); ?></a>
						<?php endforeach; ?>
					</nav>
				<?php endif; ?>
				<div class="themesw" role="group" aria-label="<?php esc_attr_e( 'Demo style direction', 'cobbleandcandle-demo-bar' ); ?>">
					<span class="themesw-label"><?php echo cbdb_icon( 'palette' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Style', 'cobbleandcandle-demo-bar' ); ?></span></span>
					<?php foreach ( $directions as $key => $d ) : ?>
						<button type="button" class="tsw" data-set-theme="<?php echo esc_attr( $key ); ?>" title="<?php echo esc_attr( (string) $d['title'] ); ?>" aria-pressed="<?php echo $key === $current ? 'true' : 'false'; ?>">
							<span class="tsw-sw" style="<?php echo esc_attr( '--sw-a:' . sanitize_hex_color( (string) $d['sw'][0] ) . ';--sw-b:' . sanitize_hex_color( (string) $d['sw'][1] ) ); ?>" aria-hidden="true"></span>
							<span class="tsw-l"><?php echo esc_html( (string) $d['label'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="demobar-r">
				<?php if ( '' !== (string) $s['link'] ) : ?>
					<a class="demobar-cta" href="<?php echo esc_url( (string) $s['link'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get this theme', 'cobbleandcandle-demo-bar' ); ?><?php echo cbdb_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="sr"> <?php esc_html_e( '(opens in a new tab)', 'cobbleandcandle-demo-bar' ); ?></span></a>
				<?php endif; ?>
				<?php cbdb_acreline_button(); ?>
				<button type="button" class="demobar-x" data-demobar-close><?php echo cbdb_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="sr"><?php esc_html_e( 'Hide the demo bar', 'cobbleandcandle-demo-bar' ); ?></span></button>
			</div>
		</div>
		<?php if ( ! empty( $s['show_strip'] ) ) : ?>
			<div class="demobar-strip">
				<div class="container demobar-strip-in">
					<?php
					if ( $photo ) {
						echo wp_get_attachment_image( $photo, 'thumbnail', false, array( 'class' => 'demobar-photo', 'alt' => '', 'loading' => 'lazy', 'width' => 28, 'height' => 28 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core builds and escapes the image tag.
					}
					?>
					<p class="demobar-note"><strong><?php esc_html_e( 'Demo content included.', 'cobbleandcandle-demo-bar' ); ?></strong> <span class="demobar-more"><?php esc_html_e( 'The dishes, photos and text here are samples you can replace.', 'cobbleandcandle-demo-bar' ); ?></span></p>
					<?php cbdb_acreline_line(); ?>
					<?php if ( '' !== (string) $s['tagline'] ) : ?>
						<p class="demobar-by"><?php echo esc_html( (string) $s['tagline'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $url ) : ?>
						<a class="demobar-cta" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $label ); ?><?php echo cbdb_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="sr"> <?php esc_html_e( '(opens in a new tab)', 'cobbleandcandle-demo-bar' ); ?></span></a>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
	// Hide it before it paints when the visitor closed it earlier in this session.
	echo wp_get_inline_script_tag( "try{if(sessionStorage.getItem('rm-demobar')==='hidden'){document.getElementById('cbdb').hidden=true}}catch(e){}" ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static script built by core.
}
add_action( 'wp_body_open', 'cbdb_render', 20 );

/**
 * The bar's own styles and script (the theme carries none of it).
 */
function cbdb_assets() {
	if ( ! cbdb_active() ) {
		return;
	}
	wp_enqueue_style( 'cobbleandcandle-demo-bar', CBDB_URL . 'assets/demo-bar.css', array(), CBDB_VERSION );
	wp_enqueue_script( 'cobbleandcandle-demo-bar', CBDB_URL . 'assets/demo-bar.js', array(), CBDB_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'cbdb_assets' );

/* ---------------------------------------------------------------- settings page */

/**
 * Settings → Demo bar.
 */
function cbdb_menu() {
	add_options_page( __( 'Demo bar', 'cobbleandcandle-demo-bar' ), __( 'Demo bar', 'cobbleandcandle-demo-bar' ), 'manage_options', 'cobbleandcandle-demo-bar', 'cbdb_page' );
}
add_action( 'admin_menu', 'cbdb_menu' );

/**
 * Register the one option.
 */
function cbdb_register() {
	register_setting(
		'cbdb',
		CBDB_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'cbdb_sanitize',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'cbdb_register' );

/**
 * Media picker for the strip photo.
 *
 * @param string $hook Admin page hook.
 */
function cbdb_admin_assets( $hook ) {
	if ( 'settings_page_cobbleandcandle-demo-bar' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'cobbleandcandle-demo-bar-admin', CBDB_URL . 'assets/admin.js', array(), CBDB_VERSION, array( 'in_footer' => true ) );
}
add_action( 'admin_enqueue_scripts', 'cbdb_admin_assets' );

/**
 * Render the settings page.
 */
function cbdb_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s     = cbdb_settings();
	$photo = (int) $s['photo'];
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Demo bar', 'cobbleandcandle-demo-bar' ); ?></h1>
		<p><?php esc_html_e( 'The bar above the header on this demo site: business type and style switchers, a "Get this theme" button, an Acreline button, and a strip that says demo content is included and introduces you. It is only for demo sites, so it lives in its own plugin: deactivate it and the bar is gone.', 'cobbleandcandle-demo-bar' ); ?></p>
		<?php if ( ! cbdb_theme_ready() ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'The Cobble & Candle theme is not active, so the bar has nothing to show. Activate the theme to see it.', 'cobbleandcandle-demo-bar' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'cbdb' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cbdb-link"><?php esc_html_e( '“Get this theme” link', 'cobbleandcandle-demo-bar' ); ?></label></th>
					<td><input type="url" class="regular-text" id="cbdb-link" name="<?php echo esc_attr( CBDB_OPTION ); ?>[link]" value="<?php echo esc_attr( (string) $s['link'] ); ?>" placeholder="https://"><p class="description"><?php esc_html_e( 'Where the button in the bar goes. Leave empty to hide the button.', 'cobbleandcandle-demo-bar' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Strip', 'cobbleandcandle-demo-bar' ); ?></th>
					<td><label><input type="checkbox" name="<?php echo esc_attr( CBDB_OPTION ); ?>[show_strip]" value="1" <?php checked( ! empty( $s['show_strip'] ) ); ?>> <?php esc_html_e( 'Show the strip under the bar', 'cobbleandcandle-demo-bar' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Your photo or logo', 'cobbleandcandle-demo-bar' ); ?></th>
					<td>
						<input type="hidden" id="cbdb-photo" name="<?php echo esc_attr( CBDB_OPTION ); ?>[photo]" value="<?php echo esc_attr( (string) $photo ); ?>">
						<span id="cbdb-photo-preview"><?php echo $photo ? wp_get_attachment_image( $photo, array( 48, 48 ), false, array( 'style' => 'border-radius:50%;vertical-align:middle' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core builds and escapes the image tag. ?></span>
						<button type="button" class="button" id="cbdb-photo-choose"><?php esc_html_e( 'Choose photo', 'cobbleandcandle-demo-bar' ); ?></button>
						<button type="button" class="button-link" id="cbdb-photo-clear"><?php esc_html_e( 'Remove', 'cobbleandcandle-demo-bar' ); ?></button>
						<p class="description"><?php esc_html_e( 'A small round picture in the strip. Square works best.', 'cobbleandcandle-demo-bar' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cbdb-tagline"><?php esc_html_e( 'Tagline', 'cobbleandcandle-demo-bar' ); ?></label></th>
					<td><input type="text" class="large-text" maxlength="120" id="cbdb-tagline" name="<?php echo esc_attr( CBDB_OPTION ); ?>[tagline]" value="<?php echo esc_attr( (string) $s['tagline'] ); ?>"><p class="description"><?php esc_html_e( 'One short line about you. Up to 120 characters.', 'cobbleandcandle-demo-bar' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbdb-label"><?php esc_html_e( 'Button text', 'cobbleandcandle-demo-bar' ); ?></label></th>
					<td><input type="text" class="regular-text" maxlength="30" id="cbdb-label" name="<?php echo esc_attr( CBDB_OPTION ); ?>[button_label]" value="<?php echo esc_attr( (string) $s['button_label'] ); ?>"><p class="description"><?php esc_html_e( 'For example “Hire me”. Up to 30 characters.', 'cobbleandcandle-demo-bar' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbdb-url"><?php esc_html_e( 'Button link', 'cobbleandcandle-demo-bar' ); ?></label></th>
					<td><input type="url" class="regular-text" id="cbdb-url" name="<?php echo esc_attr( CBDB_OPTION ); ?>[button_url]" value="<?php echo esc_attr( (string) $s['button_url'] ); ?>" placeholder="https://"><p class="description"><?php esc_html_e( 'Your contact page or booking link. Opens in a new tab. Leave empty to hide the button.', 'cobbleandcandle-demo-bar' ); ?></p></td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
