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
		'payments'      => array( __( 'Payment methods', 'cobbleandcandle-core' ), 'payments', __( 'Tick what you take. Shown in the footer as “We accept”, and the default on every location page. A location that takes something different has its own list: edit the location → Payments accepted.', 'cobbleandcandle-core' ) ),
		'payments_note' => array( __( 'Payment note', 'cobbleandcandle-core' ), 'text', __( 'Optional, up to 120 characters, shown next to the list. e.g. “Cash only at the bar” or “Cards from £5”.', 'cobbleandcandle-core' ) ),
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
		'ai_llms'     => array( __( 'llms.txt for AI search', 'cobbleandcandle-core' ), 'onoff', __( 'Publishes /llms.txt, /llms-full.txt and one file each for menus, rooms and events: plain-text summaries of your places, hours, menus, rooms and events that AI search and assistants can read. Rebuilt whenever you edit content. A real llms.txt file on your server wins.', 'cobbleandcandle-core' ) ),
		'ai_crawlers' => array( __( 'AI crawlers in robots.txt', 'cobbleandcandle-core' ), 'crawlers', __( 'Says which AI crawlers are welcome. “Search and assistants” are the ones that fetch a page when someone asks a question; “training” ones collect pages in bulk. Leave robots.txt alone if you manage it yourself. A real robots.txt file on your server overrides this.', 'cobbleandcandle-core' ) ),
		'ai_abilities' => array( __( 'Assistant tools', 'cobbleandcandle-core' ), 'onoff', __( 'Lets AI assistants ask your site for opening hours, the menu, events, rooms and whether a room is free, and search across them, through the WordPress Abilities API (WordPress 6.9 or newer; reachable by assistants through the MCP Adapter plugin). Nothing can be booked or changed unless you also allow requests below.', 'cobbleandcandle-core' ) ),
		'message_months' => array( __( 'Keep guest messages and support tickets for (months)', 'cobbleandcandle-core' ), 'months', __( 'Messages and tickets older than this are deleted automatically, once a day. 0 keeps them forever. Bookings are never deleted.', 'cobbleandcandle-core' ) ),
		'remove_data' => array( __( 'Remove data on uninstall', 'cobbleandcandle-core' ), 'checkbox', __( 'Delete all locations, menus, menu items, events, rooms, bookings, messages and gallery categories when this plugin is deleted. Leave unticked to keep your content.', 'cobbleandcandle-core' ) ),
	);
}

/**
 * The payment methods an establishment can say it takes: slug => label. Brand names are not translated. Filterable, so a
 * site can add one (for example a local wallet) without a plugin update.
 *
 * @return array<string, string>
 */
function cobble_payment_options() {
	return (array) apply_filters(
		'cobble_payment_options',
		array(
			'cash'        => __( 'Cash', 'cobbleandcandle-core' ),
			'debit'       => __( 'Debit cards', 'cobbleandcandle-core' ),
			'visa'        => 'Visa',
			'mastercard'  => 'Mastercard',
			'amex'        => 'American Express',
			'discover'    => 'Discover',
			'diners'      => 'Diners Club',
			'jcb'         => 'JCB',
			'unionpay'    => 'UnionPay',
			'apple_pay'   => 'Apple Pay',
			'google_pay'  => 'Google Pay',
			'contactless' => __( 'Contactless', 'cobbleandcandle-core' ),
			'paypal'      => 'PayPal',
			'venmo'       => 'Venmo',
			'gift_cards'  => __( 'Gift cards', 'cobbleandcandle-core' ),
			'checks'      => __( 'Checks', 'cobbleandcandle-core' ),
		)
	);
}

/**
 * What the Brand tab says the business accepts, in the order of cobble_payment_options(), with the short note.
 *
 * @return array{methods: array<string, string>, note: string}
 */
function cobble_payments_accepted() {
	$chosen  = array_filter( array_map( 'trim', explode( ',', cobble_setting( 'payments' ) ) ) );
	$methods = array();
	foreach ( cobble_payment_options() as $slug => $label ) {
		if ( in_array( $slug, $chosen, true ) ) {
			$methods[ $slug ] = (string) $label;
		}
	}
	return array(
		'methods' => $methods,
		'note'    => cobble_setting( 'payments_note' ),
	);
}

/**
 * What one location takes for payment. A location that ticked its own methods shows exactly those, with its own note.
 * A location with none ticked shows the site-wide list, and its own note when it has one, else the site-wide note.
 *
 * @param int $location_id Location post ID.
 * @return array{methods: array<string, string>, note: string, own: bool} Labels by method; whether the location has its own list.
 */
function cobble_location_payments( $location_id ) {
	$options = cobble_payment_options();
	$ticked  = array_map( 'strval', (array) get_post_meta( $location_id, 'cobble_payments', true ) );
	$own     = array_intersect_key( $options, array_flip( $ticked ) ); // In the order of the option list.
	$note    = mb_substr( trim( (string) get_post_meta( $location_id, 'cobble_payments_note', true ) ), 0, 120 );
	if ( $own ) {
		return array(
			'methods' => array_map( 'strval', $own ),
			'note'    => $note,
			'own'     => true,
		);
	}
	$site = cobble_payments_accepted();
	return array(
		'methods' => $site['methods'],
		'note'    => '' !== $note ? $note : $site['note'],
		'own'     => false,
	);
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
		// unticked checkbox is simply not sent, so it still turns off. The payment boxes always send an empty first value,
		// so a form that has them can still clear them.
		if ( ! array_key_exists( $key, $input ) && 'checkbox' !== $type && array_key_exists( $key, $old ) ) {
			$out[ $key ] = $old[ $key ];
			continue;
		}
		if ( 'payments' === $type ) {
			// A list of ticked boxes from the form, or the saved comma-separated string coming back through a backup import.
			// Only known methods are kept, in the order of the option list.
			$raw         = $input[ $key ] ?? array();
			$raw         = is_string( $raw ) ? explode( ',', $raw ) : ( is_array( $raw ) ? $raw : array() );
			$picked      = array_map( 'sanitize_key', array_filter( $raw, 'is_scalar' ) );
			$out[ $key ] = implode( ',', array_values( array_intersect( array_keys( cobble_payment_options() ), $picked ) ) );
			continue;
		}
		$value = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : ''; // options.php has already unslashed.
		if ( 'image' === $type ) {
			$id          = absint( $value );
			$out[ $key ] = $id && wp_attachment_is_image( $id ) ? $id : 0;
		} elseif ( 'checkbox' === $type ) {
			$out[ $key ] = '1' === $value ? '1' : '';
		} elseif ( 'onoff' === $type ) {
			$out[ $key ] = 'off' === $value ? 'off' : 'on';
		} elseif ( 'crawlers' === $type ) {
			$out[ $key ] = in_array( $value, array( 'allow', 'search', 'off' ), true ) ? $value : 'allow';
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
		} elseif ( 'payments_note' === $key ) {
			$out[ $key ] = mb_substr( trim( sanitize_text_field( (string) $value ) ), 0, 120 );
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
		array( __( 'Search & currency', 'cobbleandcandle-core' ), __( 'Shown to Google and other search engines.', 'cobbleandcandle-core' ), array( 'cuisine', 'price_range', 'currency' ), true ),
		array( __( 'Payments', 'cobbleandcandle-core' ), __( 'Shown in the footer’s bottom bar, and on each location page that has no list of its own.', 'cobbleandcandle-core' ), array( 'payments', 'payments_note' ), true ),
		array( __( 'Connections', 'cobbleandcandle-core' ), __( 'Send new requests to another system. Booking and ordering links are set on each location.', 'cobbleandcandle-core' ), array( 'webhook_url', 'webhook_secret' ), true ),
		array( __( 'AI search & assistants', 'cobbleandcandle-core' ), __( 'Make your hours, menu and rooms easy for AI search and assistants to find and quote correctly. The first three are on by default, only answer requests and send nothing anywhere.', 'cobbleandcandle-core' ), array( 'ai_llms', 'ai_crawlers', 'ai_abilities' ), true ),
		array( __( 'Data & privacy', 'cobbleandcandle-core' ), '', cobble_is_pro() ? array( 'message_months', 'remove_data' ) : array( 'remove_data' ), false ),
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
	foreach ( $groups as list( $heading, $intro, $keys, $is_pro_group ) ) :
		if ( $is_pro_group && ! cobble_is_pro() ) :
			?>
			<h3><?php echo esc_html( $heading ); ?> <?php echo cobble_pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cobble_pro_badge(). ?></h3>
			<p class="description"><?php echo esc_html( $intro ); ?> <?php esc_html_e( 'Part of the Pro features. Your saved values are kept.', 'cobbleandcandle-core' ); ?></p>
			<?php
			continue;
		endif;
		?>
		<h3><?php echo esc_html( $heading ); ?></h3>
		<?php if ( '' !== $intro ) : ?>
			<p class="description"><?php echo esc_html( $intro ); ?></p>
		<?php endif; ?>
		<table class="form-table" role="presentation">
			<?php foreach ( array_intersect_key( $fields, array_flip( $keys ) ) as $key => list( $label, $type, $help ) ) : ?>
				<?php cobble_render_setting_row( $key, $label, $type, $help ); ?>
			<?php endforeach; ?>
			<?php
			/**
			 * Extra rows at the end of a Brand tab group, such as the AI switches.
			 *
			 * @param array<int, string> $keys The group's setting keys.
			 */
			do_action( 'cobble_render_brand_group_rows', $keys );
			?>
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
	if ( 'payments' === $type ) {
		$chosen = array_filter( array_map( 'trim', explode( ',', $value ) ) );
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $label ); ?></th>
			<td>
				<fieldset>
					<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
					<input type="hidden" name="<?php echo esc_attr( $name . '[]' ); ?>" value=""><?php // Always sent, so ticking nothing still clears the list and a form without these boxes leaves it alone. ?>
					<?php foreach ( cobble_payment_options() as $slug => $method_label ) : ?>
						<label style="display:inline-block;min-width:12em;margin:0 12px 8px 0">
							<input type="checkbox" name="<?php echo esc_attr( $name . '[]' ); ?>" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $chosen, true ) ); ?>>
							<?php echo esc_html( $method_label ); ?>
						</label>
					<?php endforeach; ?>
					<?php if ( '' !== $help ) : ?>
						<p class="description"><?php echo esc_html( $help ); ?></p>
					<?php endif; ?>
				</fieldset>
			</td>
		</tr>
		<?php
		return;
	}
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<?php if ( 'image' === $type ) : ?>
				<div class="cobble-image-field">
					<div class="cobble-image-preview"><?php echo $value ? wp_get_attachment_image( (int) $value, 'medium', false, array( 'style' => 'max-height:80px;width:auto' ) ) : ''; ?></div>
					<input type="hidden" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
					<button type="button" class="button cobble-image-choose"><?php esc_html_e( 'Choose logo', 'cobbleandcandle-core' ); ?></button>
					<button type="button" class="button-link cobble-image-remove"<?php echo $value ? '' : ' hidden'; ?>><?php esc_html_e( 'Remove', 'cobbleandcandle-core' ); ?></button>
				</div>
			<?php elseif ( 'checkbox' === $type ) : ?>
				<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value, '1' ); ?>>
			<?php elseif ( 'onoff' === $type ) : ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
					<option value="on" <?php selected( cobble_setting( $key, 'on' ), 'on' ); ?>><?php esc_html_e( 'On', 'cobbleandcandle-core' ); ?></option>
					<option value="off" <?php selected( cobble_setting( $key, 'on' ), 'off' ); ?>><?php esc_html_e( 'Off', 'cobbleandcandle-core' ); ?></option>
				</select>
			<?php elseif ( 'crawlers' === $type ) : ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
					<option value="allow" <?php selected( cobble_setting( $key, 'allow' ), 'allow' ); ?>><?php esc_html_e( 'Welcome search and assistants, and training', 'cobbleandcandle-core' ); ?></option>
					<option value="search" <?php selected( cobble_setting( $key, 'allow' ), 'search' ); ?>><?php esc_html_e( 'Welcome search and assistants, not training', 'cobbleandcandle-core' ); ?></option>
					<option value="off" <?php selected( cobble_setting( $key, 'allow' ), 'off' ); ?>><?php esc_html_e( 'Leave robots.txt alone', 'cobbleandcandle-core' ); ?></option>
				</select>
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
