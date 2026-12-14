<?php
/**
 * Free and Pro editions.
 *
 * The free edition has the menu (dishes, menus and sections, import and export, the menu feed and the menu blocks) and the
 * page shell around it (header, footer, page headings, the blog templates, the settings screens and support). Every other
 * feature is Pro: locations and hours, table requests, events, rooms and bookings, the gallery, private dining, the contact
 * form, the newsletter, connections, the announcement bar, search-engine markup and the AI features.
 *
 * One switch decides: cobble_is_pro(). The Cobble & Candle theme answers it from its licence (Freemius). With no theme that
 * answers, the plugin is Pro, so a plugin used on its own never locks itself.
 *
 * Locking never deletes anything. A locked content type is simply not registered, so its rows stay in the database and are
 * back the moment the site is unlocked. Nothing here may run before the theme has loaded (after_setup_theme), because the
 * theme is what sets the answer.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether this site has the Pro features.
 *
 * @return bool
 */
function cobble_is_pro() {
	/**
	 * Whether the Pro features are unlocked. The theme answers from its licence; the default is true.
	 *
	 * @param bool $is_pro Default true.
	 */
	return (bool) apply_filters( 'cobble_is_pro', true );
}

/**
 * Where "Unlock all features" goes: the theme's pricing page when it has one, else the product page.
 *
 * @return string
 */
function cobble_upgrade_url() {
	/**
	 * The address of the upgrade (checkout or pricing) page.
	 *
	 * @param string $url Default: the product page.
	 */
	return (string) apply_filters( 'cobble_upgrade_url', 'https://matthummel.com/themes/cobble-and-candle/' );
}

/**
 * Blocks the free edition keeps, by folder name. Every other block in this plugin is Pro.
 *
 * @return array<int, string>
 */
function cobble_free_blocks() {
	$free = array(
		// The menu.
		'full-menu',
		'menu-teaser',
		'chef-picks',
		// The page shell and the blog templates.
		'site-header',
		'site-footer',
		'page-hero',
		'not-found',
		'journal',
		'post-article',
	);
	/**
	 * Blocks that work without a licence (folder names under blocks/).
	 *
	 * @param array<int, string> $free Folder names.
	 */
	return array_values( array_unique( array_map( 'strval', (array) apply_filters( 'cobble_free_blocks', $free ) ) ) );
}

/**
 * Whether a block (folder name such as "hero", or "cobbleandcandle/hero") is Pro-only.
 *
 * @param string $name Block folder name or full block name.
 * @return bool
 */
function cobble_is_pro_block( $name ) {
	$name = (string) $name;
	if ( 0 === strpos( $name, 'cobbleandcandle/' ) ) {
		$name = substr( $name, 16 );
	}
	return '' !== $name && ! in_array( $name, cobble_free_blocks(), true );
}

/**
 * Whether a Pro-only block must stay silent on this site right now.
 *
 * @param string $name Block folder name or full block name.
 * @return bool
 */
function cobble_block_is_locked( $name ) {
	return ! cobble_is_pro() && cobble_is_pro_block( $name );
}

/**
 * What the Pro edition adds, for the "Unlock all features" screen: label => one line.
 *
 * @return array<string, string>
 */
function cobble_pro_features() {
	return array(
		__( 'Locations and opening hours', 'cobbleandcandle-core' )       => __( 'Every house with its address, hours, holiday hours, “open now” status and payments.', 'cobbleandcandle-core' ),
		__( 'Table requests and private dining', 'cobbleandcandle-core' ) => __( 'Booking forms, OpenTable and Resy links, inquiry forms, and the Messages inbox.', 'cobbleandcandle-core' ),
		__( 'Events', 'cobbleandcandle-core' )                            => __( 'Suppers, tastings and music with tickets, sign-ups and calendar links.', 'cobbleandcandle-core' ),
		__( 'Rooms and stays', 'cobbleandcandle-core' )                   => __( 'Rooms, prices, availability, booking requests and calendar sync.', 'cobbleandcandle-core' ),
		__( 'Gallery, story and layout blocks', 'cobbleandcandle-core' )  => __( 'Photo gallery, hero, story, timeline, values, reviews, press quotes and the mobile action bar.', 'cobbleandcandle-core' ),
		__( 'Contact form and newsletter', 'cobbleandcandle-core' )       => __( 'A contact form and newsletter sign-ups that go to Mailchimp, Constant Contact and others.', 'cobbleandcandle-core' ),
		__( 'Connect services', 'cobbleandcandle-core' )                  => __( 'Webhooks, Eventbrite, booking and ordering links, social profiles and sharing.', 'cobbleandcandle-core' ),
		__( 'Announcement bar and search markup', 'cobbleandcandle-core' ) => __( 'A site-wide notice bar, and the structured data and share tags search engines read.', 'cobbleandcandle-core' ),
		__( 'AI features', 'cobbleandcandle-core' )                       => __( 'llms.txt for AI search, assistant tools, the AI helpers and the guest concierge chat.', 'cobbleandcandle-core' ),
	);
}

/**
 * Settings tabs that are Pro-only.
 *
 * @return array<int, string>
 */
function cobble_pro_tabs() {
	return array( 'connect', 'newsletter', 'social' );
}

/**
 * The "Pro" tag shown beside a locked feature's name in the settings.
 *
 * @return string HTML, already escaped.
 */
function cobble_pro_badge() {
	return '<span class="cobble-pro-badge">' . esc_html__( 'Pro', 'cobbleandcandle-core' ) . '</span>';
}

/**
 * The "Unlock all features" button.
 *
 * @param string $class_name Extra class names.
 * @return string HTML, already escaped.
 */
function cobble_unlock_button( $class_name = 'button button-primary' ) {
	return '<a class="' . esc_attr( $class_name ) . '" href="' . esc_url( cobble_upgrade_url() ) . '">' . esc_html__( 'Unlock all features', 'cobbleandcandle-core' ) . '</a>';
}

/**
 * The note that replaces a Pro screen or panel while the site is on the free edition.
 *
 * @param string $feature What is locked, for example “Events”.
 */
function cobble_render_locked_panel( $feature ) {
	?>
	<div class="cobble-locked" role="note">
		<h2><?php echo esc_html( $feature ); ?> <?php echo cobble_pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cobble_pro_badge(). ?></h2>
		<p>
			<?php
			printf(
				/* translators: %s: the name of the locked feature. */
				esc_html__( '%s is part of the full Cobble & Candle theme. This site is on the free edition, which has the menu. Your content is safe: nothing is deleted, and it all comes back when you unlock.', 'cobbleandcandle-core' ),
				esc_html( $feature )
			);
			?>
		</p>
		<p><?php echo cobble_unlock_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cobble_unlock_button(). ?></p>
	</div>
	<?php
}

/**
 * The full list of what the unlock adds, with the button. Shown on the free edition at the top of Theme Settings.
 */
function cobble_render_unlock_banner() {
	if ( cobble_is_pro() ) {
		return;
	}
	?>
	<section class="cobble-card cobble-unlock" aria-labelledby="cobble-unlock-title">
		<h2 id="cobble-unlock-title"><?php esc_html_e( 'You are using the free edition', 'cobbleandcandle-core' ); ?></h2>
		<p><?php esc_html_e( 'The free edition has the menu: dishes, menus and sections, spreadsheet import and export, and the menu blocks. Unlock the rest with one licence. Nothing you add now is lost when you do.', 'cobbleandcandle-core' ); ?></p>
		<details>
			<summary><?php esc_html_e( 'What “Unlock all features” adds', 'cobbleandcandle-core' ); ?></summary>
			<ul class="cobble-unlock-list">
				<?php foreach ( cobble_pro_features() as $label => $text ) : ?>
					<li><strong><?php echo esc_html( $label ); ?></strong>: <?php echo esc_html( $text ); ?></li>
				<?php endforeach; ?>
			</ul>
		</details>
		<p><?php echo cobble_unlock_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cobble_unlock_button(). ?></p>
	</section>
	<?php
}

/**
 * Mark Pro blocks in the inserter: “Hero (Pro)”. Runs on the final block arguments, so the translated title gets the tag.
 *
 * @param array<string, mixed> $args Block type arguments.
 * @param string               $name Block name.
 * @return array<string, mixed>
 */
function cobble_label_pro_blocks( $args, $name ) {
	if ( 0 !== strpos( (string) $name, 'cobbleandcandle/' ) || ! cobble_block_is_locked( (string) $name ) || empty( $args['title'] ) ) {
		return $args;
	}
	$args['title']       = sprintf(
		/* translators: %s: a block name, for example “Hero”. */
		__( '%s (Pro)', 'cobbleandcandle-core' ),
		$args['title']
	);
	$args['description'] = trim( (string) ( $args['description'] ?? '' ) . ' ' . __( 'Pro feature: shows nothing to visitors until the site is unlocked.', 'cobbleandcandle-core' ) );
	return $args;
}
add_filter( 'register_block_type_args', 'cobble_label_pro_blocks', 10, 2 );

/**
 * The note a locked block shows in the editor preview instead of its content.
 *
 * @param string $name Block folder name.
 * @return string HTML.
 */
function cobble_locked_block_notice( $name ) {
	$type  = WP_Block_Type_Registry::get_instance()->get_registered( 'cobbleandcandle/' . $name );
	$title = $type && ! empty( $type->title ) ? preg_replace( '/ \(Pro\)$/', '', (string) $type->title ) : $name;
	return '<p class="cobble-locked-block">'
		. esc_html(
			sprintf(
				/* translators: %s: a block name. */
				__( '%s is a Pro feature. It shows nothing to visitors until the site is unlocked. Theme Settings has the Unlock all features button.', 'cobbleandcandle-core' ),
				$title
			)
		)
		. '</p>';
}

/**
 * The admin-post actions that belong to Pro features: forms visitors send and the screens that save Pro settings.
 *
 * @return array<int, string>
 */
function cobble_pro_actions() {
	return array(
		'cobble_contact',
		'cobble_inquiry',
		'cobble_reservation',
		'cobble_event_signup',
		'cobble_event_question',
		'cobble_room_booking',
		'cobble_booking_status',
		'cobble_newsletter',
		'cobble_newsletter_export',
		'cobble_connection',
		'cobble_menu_import_enrich',
	);
}

/**
 * Stop a Pro form or action while the site is on the free edition. A page cached before the site was locked can still send
 * one; the visitor gets a plain message instead of a half-working form.
 */
function cobble_guard_pro_actions() {
	global $pagenow;
	if ( 'admin-post.php' !== $pagenow || cobble_is_pro() ) {
		return;
	}
	$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only reading the action name to refuse it; the handlers check nonces.
	if ( ! in_array( $action, cobble_pro_actions(), true ) ) {
		return;
	}
	wp_die(
		esc_html__( 'This feature is not available on this site right now. Please contact the site owner by phone or email.', 'cobbleandcandle-core' ),
		esc_html__( 'Not available', 'cobbleandcandle-core' ),
		array(
			'response'  => 403,
			'back_link' => true,
		)
	);
}
add_action( 'admin_init', 'cobble_guard_pro_actions', 0 );

/**
 * Remove the Pro routes from the REST API on the free edition, so nothing answers on them.
 *
 * @param array<string, mixed> $endpoints Routes.
 * @return array<string, mixed>
 */
function cobble_lock_rest_routes( $endpoints ) {
	if ( cobble_is_pro() ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		$route = (string) $route;
		if ( 0 === strpos( $route, '/cobbleandcandle/v1/rooms' ) || 0 === strpos( $route, '/cobble-candle/v1/concierge' ) || 0 === strpos( $route, '/cobbleandcandle/v1/ai/' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
}
add_filter( 'rest_endpoints', 'cobble_lock_rest_routes' );

/**
 * Flush the rewrite rules once when the edition changes, so /locations/ and the other Pro addresses appear on unlock and go
 * away on lock without a visit to Settings → Permalinks.
 */
function cobble_flush_on_edition_change() {
	// WP-CLI can run without the theme (--skip-themes), where nothing answers and the site reads as Pro.
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		return;
	}
	$now = cobble_is_pro() ? 'pro' : 'free';
	$was = get_option( 'cobble_edition' );
	if ( $was === $now ) {
		return;
	}
	// Calendars are not synced while locked, so nights booked elsewhere in the meantime are missing: sync at once.
	if ( 'free' === $was && 'pro' === $now ) {
		wp_schedule_single_event( time(), 'cobble_ical_sync' );
	}
	update_option( 'cobble_edition', $now, false );
	flush_rewrite_rules( false );
}
add_action( 'init', 'cobble_flush_on_edition_change', 99 );
