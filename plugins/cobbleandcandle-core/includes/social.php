<?php
/**
 * Social links and share buttons: which networks the share buttons offer on posts and events, whether they show names,
 * and the list of profile links (used by the footer). Settings → Theme Settings → Social & sharing.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Networks that have a documented "share this link" address: key => label. Email is a mailto link.
 *
 * @return array<string, string>
 */
function cobble_share_networks() {
	return array(
		'facebook' => 'Facebook',
		'x'        => 'X',
		'whatsapp' => 'WhatsApp',
		'telegram' => 'Telegram',
		'threads'  => 'Threads',
		'email'    => __( 'Email', 'cobbleandcandle-core' ),
	);
}

/**
 * The networks a restaurant is likely to have a profile on, in the order they are offered (keys of the Brand settings).
 *
 * @return string[]
 */
function cobble_profile_networks() {
	return array( 'instagram', 'facebook', 'tiktok', 'x', 'youtube', 'threads', 'bluesky', 'pinterest', 'whatsapp', 'telegram', 'spotify', 'snapchat', 'mastodon', 'reddit', 'tumblr', 'vimeo', 'twitch', 'discord', 'tripadvisor', 'yelp', 'google' );
}

/**
 * Default share settings.
 *
 * @return array<string, mixed>
 */
function cobble_social_defaults() {
	return array(
		'share'        => array( 'facebook', 'x', 'whatsapp', 'email' ),
		'share_copy'   => 1,
		'share_native' => 1,
		'share_labels' => 0,
	);
}

/**
 * Share settings (saved values over the defaults).
 *
 * @return array<string, mixed>
 */
function cobble_social() {
	$saved = (array) get_option( 'cobbleandcandle_social', array() );
	return array_merge( cobble_social_defaults(), $saved );
}

/**
 * The share networks that are switched on, in the order of cobble_share_networks().
 *
 * @return string[]
 */
function cobble_share_enabled() {
	return array_values( array_intersect( array_keys( cobble_share_networks() ), (array) cobble_social()['share'] ) );
}

/**
 * Clean the share settings.
 *
 * @param array<string, mixed> $in Posted values.
 * @return array<string, mixed>
 */
function cobble_social_sanitize( array $in ) {
	return array(
		'share'        => array_values( array_intersect( array_keys( cobble_share_networks() ), array_map( 'sanitize_key', (array) ( $in['share'] ?? array() ) ) ) ),
		'share_copy'   => ! empty( $in['share_copy'] ) ? 1 : 0,
		'share_native' => ! empty( $in['share_native'] ) ? 1 : 0,
		'share_labels' => ! empty( $in['share_labels'] ) ? 1 : 0,
	);
}

/**
 * The Social & sharing tab of Theme Settings (rendered inside its own form).
 */
function cobble_render_social_tab() {
	$s        = cobble_social();
	$icons    = cobble_social_icons();
	$settings = cobble_settings_fields();
	?>
	<h2><?php esc_html_e( 'Social links and share buttons', 'cobbleandcandle-core' ); ?></h2>
	<p><?php esc_html_e( 'Choose the share buttons that show on journal posts and events, and add the profiles you use so they are linked in your footer. The icons are drawn right in the page: nothing extra to load.', 'cobbleandcandle-core' ); ?></p>
	<?php cobble_setup_form_open( 'social' ); ?>
	<input type="hidden" name="cobble_social[sent]" value="1">
	<div class="cobble-card">
		<h3><?php esc_html_e( '1. Share buttons', 'cobbleandcandle-core' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Tick the ones you want visitors to see. Fewer is usually better.', 'cobbleandcandle-core' ); ?></p>
		<fieldset class="cobble-social-share">
			<legend class="screen-reader-text"><?php esc_html_e( 'Share buttons', 'cobbleandcandle-core' ); ?></legend>
			<?php foreach ( cobble_share_networks() as $key => $label ) : ?>
				<label class="cobble-social-check">
					<input type="checkbox" name="cobble_social[share][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $s['share'], true ) ); ?>>
					<span class="cobble-social-ico" aria-hidden="true"><?php echo isset( $icons[ $key ] ) ? cobble_social_icon_svg( $key, 18 ) : '<span class="dashicons dashicons-email"></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from this plugin's own list. ?></span>
					<?php echo esc_html( $label ); ?>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<p><label><input type="checkbox" name="cobble_social[share_copy]" value="1" <?php checked( ! empty( $s['share_copy'] ) ); ?>> <?php esc_html_e( 'Add a “Copy link” button', 'cobbleandcandle-core' ); ?></label></p>
		<p><label><input type="checkbox" name="cobble_social[share_native]" value="1" <?php checked( ! empty( $s['share_native'] ) ); ?>> <?php esc_html_e( 'Add the phone’s own share button (shows only on devices that have one)', 'cobbleandcandle-core' ); ?></label></p>
		<p><label><input type="checkbox" name="cobble_social[share_labels]" value="1" <?php checked( ! empty( $s['share_labels'] ) ); ?>> <?php esc_html_e( 'Show the network name next to each icon', 'cobbleandcandle-core' ); ?></label></p>
	</div>

	<div class="cobble-card">
		<h3><?php esc_html_e( '2. Your profiles', 'cobbleandcandle-core' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Paste the web address of each profile you use. Leave the others empty. Filled ones are linked with their icon in the footer and listed for search engines.', 'cobbleandcandle-core' ); ?></p>
		<table class="form-table" role="presentation">
			<?php foreach ( cobble_profile_networks() as $key ) : ?>
				<?php
				$label = (string) ( $settings[ $key ][0] ?? $key );
				$id    = 'cobble-setting-' . $key;
				?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><span class="cobble-social-ico" aria-hidden="true"><?php echo cobble_social_icon_svg( $key, 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline SVG built from this plugin's own list. ?></span> <?php echo esc_html( $label ); ?></label></th>
					<td><input type="url" class="regular-text" id="<?php echo esc_attr( $id ); ?>" name="cobbleandcandle_brand[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( cobble_setting( $key ) ); ?>" placeholder="https://"></td>
				</tr>
			<?php endforeach; ?>
		</table>
	</div>

	<p class="description"><?php esc_html_e( 'Icons: Simple Icons, free to use under CC0 (public domain). The logos belong to their brands: use them to link to your own profiles or to share, as each brand’s guidelines allow.', 'cobbleandcandle-core' ); ?></p>
	<?php cobble_setup_form_close( 'social' ); ?>
	<?php
}

/**
 * Small styles for the tab (the icon beside each label).
 *
 * @param string $hook Admin page hook.
 */
function cobble_social_admin_assets( $hook ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab is open.
	if ( 'settings_page_cobble-setup' !== $hook || ! isset( $_GET['step'] ) || 'social' !== sanitize_key( wp_unslash( $_GET['step'] ) ) ) {
		return;
	}
	wp_add_inline_style( 'common', '.cobble-social-share{display:flex;flex-wrap:wrap;gap:8px 12px;margin:0 0 12px;padding:0;border:0}.cobble-social-check{display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:0 14px 0 10px;border:1px solid #c3c4c7;border-radius:999px;background:#fff}.cobble-social-check:has(input:checked){border-color:#2271b1;background:#f0f6fc}.cobble-social-ico{display:inline-flex;vertical-align:middle;color:#1d2327}.cobble-social-ico .si{width:18px;height:18px}' );
}
add_action( 'admin_enqueue_scripts', 'cobble_social_admin_assets' );
