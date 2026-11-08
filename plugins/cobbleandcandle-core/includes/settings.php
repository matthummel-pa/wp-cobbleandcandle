<?php
/**
 * Brand settings (the Brand tab of Settings → Theme Settings): logo, brand line, cuisine, price range, currency and
 * social profiles. Stored in the `cobbleandcandle_brand` option so they survive a theme switch.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings fields: key => [label, type, help].
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function cobble_settings_fields() {
	return array(
		'logo_id'     => array( __( 'Logo', 'cobbleandcandle-core' ), 'image', __( 'Shown in the header and footer instead of the monogram crest. SVG or PNG, about 120 px tall.', 'cobbleandcandle-core' ) ),
		'tagline'     => array( __( 'Brand line', 'cobbleandcandle-core' ), 'text', __( 'Short line under the name, e.g. “Dining rooms” or “Tavern & kitchen”.', 'cobbleandcandle-core' ) ),
		'est'         => array( __( 'Established (year)', 'cobbleandcandle-core' ), 'text', __( 'Shown as “Est. 1888” and around the crest. Leave empty to hide.', 'cobbleandcandle-core' ) ),
		'cuisine'     => array( __( 'Cuisine', 'cobbleandcandle-core' ), 'text', __( 'For search engines, e.g. “Modern British, Seafood”.', 'cobbleandcandle-core' ) ),
		'price_range' => array( __( 'Price range', 'cobbleandcandle-core' ), 'text', __( 'For search engines, e.g. “$$$”.', 'cobbleandcandle-core' ) ),
		'currency'    => array( __( 'Currency (ISO code)', 'cobbleandcandle-core' ), 'text', __( 'Used for menu and ticket prices in search results, e.g. USD, GBP, EUR.', 'cobbleandcandle-core' ) ),
		'creator_photo'        => array( __( 'Your photo or logo', 'cobbleandcandle-core' ), 'image', __( 'A small round picture in the demo strip. Square works best.', 'cobbleandcandle-core' ) ),
		'creator_tagline'      => array( __( 'Tagline', 'cobbleandcandle-core' ), 'text', __( 'One short line about you, e.g. “Built by Jane Smith, WordPress developer in Gettysburg”. Up to 120 characters.', 'cobbleandcandle-core' ) ),
		'creator_button_label' => array( __( 'Button text', 'cobbleandcandle-core' ), 'text', __( 'e.g. “Hire me” or “Get in touch”. Up to 30 characters. Leave the link empty to hide the button.', 'cobbleandcandle-core' ) ),
		'creator_button_url'   => array( __( 'Button link', 'cobbleandcandle-core' ), 'url', __( 'Your contact page or booking link. Opens in a new tab.', 'cobbleandcandle-core' ) ),
		'instagram'   => array( 'Instagram', 'url', '' ),
		'facebook'    => array( 'Facebook', 'url', '' ),
		'tiktok'      => array( 'TikTok', 'url', '' ),
		'x'           => array( 'X (Twitter)', 'url', '' ),
		'youtube'     => array( 'YouTube', 'url', '' ),
		'tripadvisor' => array( 'Tripadvisor', 'url', '' ),
		'yelp'        => array( 'Yelp', 'url', '' ),
		'google'      => array( __( 'Google Business Profile', 'cobbleandcandle-core' ), 'url', '' ),
		'threads'     => array( 'Threads', 'url', '' ),
		'bluesky'     => array( 'Bluesky', 'url', '' ),
		'pinterest'   => array( 'Pinterest', 'url', '' ),
		'whatsapp'    => array( 'WhatsApp', 'url', '' ),
		'telegram'    => array( 'Telegram', 'url', '' ),
		'spotify'     => array( 'Spotify', 'url', '' ),
		'snapchat'    => array( 'Snapchat', 'url', '' ),
		'mastodon'    => array( 'Mastodon', 'url', '' ),
		'reddit'      => array( 'Reddit', 'url', '' ),
		'tumblr'      => array( 'Tumblr', 'url', '' ),
		'vimeo'       => array( 'Vimeo', 'url', '' ),
		'twitch'      => array( 'Twitch', 'url', '' ),
		'discord'     => array( 'Discord', 'url', '' ),
		'webhook_url' => array( __( 'Webhook address', 'cobbleandcandle-core' ), 'webhook', __( 'Optional. An https:// address (Zapier, Make, n8n, your CRM). We send it a signed message when a guest sends a table request, an inquiry, a message or a room booking request. Leave empty to turn off.', 'cobbleandcandle-core' ) ),
		'webhook_secret' => array( __( 'Webhook secret', 'cobbleandcandle-core' ), 'secret', __( 'Used to sign each message so the receiver can check it came from this site. Made for you when you save an address. Keep it private.', 'cobbleandcandle-core' ) ),
		'message_months' => array( __( 'Keep guest messages and support tickets for (months)', 'cobbleandcandle-core' ), 'months', __( 'Messages and tickets older than this are deleted automatically, once a day. 0 keeps them forever. Bookings are never deleted.', 'cobbleandcandle-core' ) ),
		'remove_data' => array( __( 'Remove data on uninstall', 'cobbleandcandle-core' ), 'checkbox', __( 'Delete all locations, menus, menu items, events, rooms, bookings, messages and gallery categories when this plugin is deleted. Leave unticked to keep your content.', 'cobbleandcandle-core' ) ),
	);
}

/**
 * Whether this theme build has the demo strip (the store zip leaves it out), so the Brand tab only offers its settings
 * when there is a strip to show them in.
 *
 * @return bool
 */
function cobble_demo_strip_available() {
	return (bool) apply_filters( 'cobble_demo_strip_available', file_exists( get_theme_file_path( 'resources/views/partials/demo-strip.blade.php' ) ) );
}

/**
 * Is the demo bar (style and business-type switchers, "Get this theme") part of the active theme build? Only the demo zip
 * has it. The store zip leaves its view out, so the editor does not offer the "Show demo switchers" setting there.
 *
 * @return bool
 */
function cobble_demo_bar_available() {
	return (bool) apply_filters( 'cobble_demo_bar_available', file_exists( get_theme_file_path( 'resources/views/partials/demo-bar.blade.php' ) ) );
}

/**
 * One setting value (raw; escape on output).
 *
 * @param string $key     Setting key.
 * @param string $fallback Value when unset.
 * @return string
 */
function cobble_setting( $key, $fallback = '' ) {
	$saved = get_option( 'cobbleandcandle_brand', array() );
	$value = is_array( $saved ) && isset( $saved[ $key ] ) ? (string) $saved[ $key ] : '';
	return '' !== $value ? $value : $fallback;
}

/**
 * Social profile URLs that are set: service => url.
 *
 * @return array<string, string>
 */
function cobble_social_profiles() {
	$out = array();
	foreach ( cobble_profile_networks() as $service ) {
		$url = cobble_setting( $service );
		if ( '' !== $url ) {
			$out[ $service ] = $url;
		}
	}
	return $out;
}

/**
 * Sanitize the whole settings array against the field list.
 *
 * @param mixed $input Submitted values.
 * @return array<string, string|int>
 */
function cobble_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	$old   = (array) get_option( 'cobbleandcandle_brand', array() );
	$out   = array();
	foreach ( cobble_settings_fields() as $key => list( , $type ) ) {
		// A setting that was not on the submitted form keeps its saved value (the social links have their own tab). An
		// unticked checkbox is simply not sent, so it still turns off.
		if ( ! array_key_exists( $key, $input ) && 'checkbox' !== $type && array_key_exists( $key, $old ) ) {
			$out[ $key ] = $old[ $key ];
			continue;
		}
		$value = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : ''; // options.php has already unslashed.
		if ( 'image' === $type ) {
			$id          = absint( $value );
			$out[ $key ] = $id && wp_attachment_is_image( $id ) ? $id : 0;
		} elseif ( 'checkbox' === $type ) {
			$out[ $key ] = '1' === $value ? '1' : '';
		} elseif ( 'months' === $type ) {
			$out[ $key ] = '' === $value ? '12' : (string) min( 120, absint( $value ) );
		} elseif ( 'url' === $type || 'webhook' === $type ) {
			$url         = esc_url_raw( (string) $value );
			$out[ $key ] = 'webhook' === $type ? cobble_webhook_check_address( $url, (string) $value ) : $url;
		} elseif ( 'secret' === $type ) {
			// Kept exactly as typed. sanitize_text_field() would strip tags and %xx sequences from a secret pasted from
			// another tool, and every delivery would then fail its signature check with no clue why. The value is only
			// ever used as an HMAC key and printed with esc_attr(), so the only things removed are control characters
			// (a stray newline from copying) and surrounding spaces.
			$out[ $key ] = trim( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $value ) );
		} elseif ( 'currency' === $key ) {
			$code        = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $value ) );
			$out[ $key ] = 3 === strlen( $code ) ? $code : '';
		} elseif ( 'est' === $key ) {
			$out[ $key ] = substr( preg_replace( '/[^0-9]/', '', (string) $value ), 0, 4 );
		} elseif ( 'creator_tagline' === $key || 'creator_button_label' === $key ) {
			$out[ $key ] = mb_substr( trim( sanitize_text_field( (string) $value ) ), 0, 'creator_tagline' === $key ? 120 : 30 );
		} else {
			$out[ $key ] = sanitize_text_field( (string) $value );
		}
	}
	if ( '' !== $out['webhook_url'] && '' === $out['webhook_secret'] ) {
		$out['webhook_secret'] = wp_generate_password( 32, false );
	}
	return $out;
}

/**
 * Register the option and the settings page.
 */
function cobble_register_settings() {
	register_setting(
		'cobbleandcandle',
		'cobbleandcandle_brand',
		array(
			'type'              => 'object',
			'sanitize_callback' => 'cobble_sanitize_settings',
			'default'           => array(),
		)
	);
}
add_action( 'admin_init', 'cobble_register_settings' );

/**
 * Scripts for Settings → Theme Settings: the logo picker on the Brand tab, the section tabs on Blocks.
 *
 * @param string $hook Current admin page hook.
 */
function cobble_enqueue_settings_assets( $hook ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab is open.
	if ( 'settings_page_cobble-setup' !== $hook || ! isset( $_GET['step'] ) ) {
		return;
	}
	$step = sanitize_key( wp_unslash( $_GET['step'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab is open, nothing is changed.
	$step = array( 'place' => 'brand', 'settings' => 'brand' )[ $step ] ?? $step; // Links to the old Your place and More settings tabs.
	if ( 'brand' === $step ) {
		wp_enqueue_media();
		wp_enqueue_script( 'cobble-settings', COBBLE_CORE_URL . 'assets/settings.js', array( 'jquery' ), COBBLE_CORE_VERSION, true );
	} elseif ( 'blocks' === $step ) {
		wp_enqueue_script( 'cobble-block-tabs', COBBLE_CORE_URL . 'assets/block-tabs.js', array(), COBBLE_CORE_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'cobble_enqueue_settings_assets' );

/**
 * The brand fields, in groups, for the Brand tab of Settings → Theme Settings. They sit inside that tab's own form and
 * are saved with "Your place" by cobble_setup_save(), so the tab has one Save button.
 */
function cobble_render_brand_fields() {
	$fields = cobble_settings_fields();
	$groups = array(
		array( __( 'Brand', 'cobbleandcandle-core' ), __( 'How your name and mark appear across the site.', 'cobbleandcandle-core' ), array( 'logo_id', 'tagline', 'est' ) ),
		array( __( 'Search & currency', 'cobbleandcandle-core' ), __( 'Shown to Google and other search engines.', 'cobbleandcandle-core' ), array( 'cuisine', 'price_range', 'currency' ) ),
		array( __( 'Demo strip', 'cobbleandcandle-core' ), __( 'For showing the theme off. A strip under the demo bar says demo content is included and introduces you. The demo bar only shows while the header’s demo switchers are on, never on a live site.', 'cobbleandcandle-core' ), array( 'creator_photo', 'creator_tagline', 'creator_button_label', 'creator_button_url' ) ),
		array( __( 'Connections', 'cobbleandcandle-core' ), __( 'Send new requests to another system. Booking and ordering links are set on each location.', 'cobbleandcandle-core' ), array( 'webhook_url', 'webhook_secret' ) ),
		array( __( 'Data & privacy', 'cobbleandcandle-core' ), '', array( 'message_months', 'remove_data' ) ),
	);
	?>
	<p class="description">
		<?php
		printf(
			/* translators: 1: link to the Social & sharing tab, 2: link to the Newsletter tab. */
			esc_html__( 'Looking for your social profile links or the newsletter? They have their own tabs: %1$s and %2$s.', 'cobbleandcandle-core' ),
			'<a href="' . esc_url( cobble_setup_url( 'social' ) ) . '">' . esc_html__( 'Social & sharing', 'cobbleandcandle-core' ) . '</a>',
			'<a href="' . esc_url( cobble_setup_url( 'newsletter' ) ) . '">' . esc_html__( 'Newsletter', 'cobbleandcandle-core' ) . '</a>'
		);
		?>
	</p>
	<?php
	foreach ( $groups as list( $heading, $intro, $keys ) ) :
		if ( in_array( 'creator_photo', $keys, true ) && ! cobble_demo_strip_available() ) {
			continue; // The theme build has no demo strip, so there is nothing to set.
		}
		?>
		<h3><?php echo esc_html( $heading ); ?></h3>
		<?php if ( '' !== $intro ) : ?>
			<p class="description"><?php echo esc_html( $intro ); ?></p>
		<?php endif; ?>
		<table class="form-table" role="presentation">
			<?php foreach ( array_intersect_key( $fields, array_flip( $keys ) ) as $key => list( $label, $type, $help ) ) : ?>
				<?php cobble_render_setting_row( $key, $label, $type, $help ); ?>
			<?php endforeach; ?>
		</table>
		<?php
	endforeach;
}

/**
 * One settings row.
 *
 * @param string $key   Setting key.
 * @param string $label Label.
 * @param string $type  Field type.
 * @param string $help  Help text.
 */
function cobble_render_setting_row( $key, $label, $type, $help ) {
	$id    = 'cobble-setting-' . $key;
	$name  = 'cobbleandcandle_brand[' . $key . ']';
	$value = cobble_setting( $key );
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<?php if ( 'image' === $type ) : ?>
				<div class="cobble-image-field">
					<div class="cobble-image-preview"><?php echo $value ? wp_get_attachment_image( (int) $value, 'medium', false, array( 'style' => 'max-height:80px;width:auto' ) ) : ''; ?></div>
					<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
					<button type="button" class="button cobble-image-choose"><?php 'creator_photo' === $key ? esc_html_e( 'Choose photo', 'cobbleandcandle-core' ) : esc_html_e( 'Choose logo', 'cobbleandcandle-core' ); ?></button>
					<button type="button" class="button-link cobble-image-remove"<?php echo $value ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'cobbleandcandle-core' ); ?></button>
				</div>
			<?php elseif ( 'checkbox' === $type ) : ?>
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value, '1' ); ?>>
			<?php elseif ( 'months' === $type ) : ?>
				<input type="number" min="0" max="120" step="1" class="small-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( cobble_setting( $key, '12' ) ); ?>">
			<?php elseif ( 'secret' === $type ) : ?>
				<?php // Hidden by default so it is not left on screen; the owner needs to read it once to paste it into the other system. autocomplete stops password managers filling in a login password. ?>
				<input type="password" autocomplete="new-password" spellcheck="false" class="regular-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
				<?php // The visible word changes (Show / Hide) so sighted users can see the state, and the name read aloud changes with it ("Show secret" / "Hide secret"). No aria-pressed: a label that changes and a pressed state together would announce the state twice. ?>
				<button type="button" class="button cobble-secret-toggle" aria-controls="<?php echo esc_attr( $id ); ?>" data-show="<?php esc_attr_e( 'Show', 'cobbleandcandle-core' ); ?>" data-hide="<?php esc_attr_e( 'Hide', 'cobbleandcandle-core' ); ?>"><span class="cobble-secret-toggle__label"><?php esc_html_e( 'Show', 'cobbleandcandle-core' ); ?></span><span class="screen-reader-text"> <?php esc_html_e( 'secret', 'cobbleandcandle-core' ); ?></span></button>
			<?php else : ?>
				<input type="<?php echo in_array( $type, array( 'url', 'webhook' ), true ) ? 'url' : 'text'; ?>" class="regular-text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endif; ?>
			<?php if ( '' !== $help ) : ?>
				<p class="description"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * Currency for structured data: the setting, else USD.
 *
 * @param string $currency Default.
 * @return string
 */
function cobble_currency_from_settings( $currency ) {
	return cobble_setting( 'currency', $currency );
}
add_filter( 'cobble_currency', 'cobble_currency_from_settings', 5 );
