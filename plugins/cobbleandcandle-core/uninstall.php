<?php
/**
 * Uninstall Cobble & Candle Core.
 *
 * Always removes temporary data (rate-limit counters, queued webhook deliveries). Content (locations, menu items, events, rooms, bookings, messages,
 * menus, sections, gallery categories) and the Theme Settings → Brand are deleted only if "Remove data
 * on uninstall" was ticked in Settings → Theme Settings → Brand. Runs for every site on multisite.
 *
 * @package CobbleAndCandleCore
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Clean up one site.
 */
function cobble_uninstall_site() {
	global $wpdb;
	$settings = get_option( 'cobbleandcandle_brand', array() );
	if ( is_array( $settings ) && ! empty( $settings['remove_data'] ) ) {
		// The plugin is not loaded during uninstall: register its types so terms can be found and deleted.
		require_once __DIR__ . '/includes/post-types.php';
		require_once __DIR__ . '/includes/rooms.php';
		require_once __DIR__ . '/includes/messages.php';
		require_once __DIR__ . '/includes/tickets.php';
		cobble_register_content_types();
		cobble_register_room_types();
		cobble_register_message_type();
		cobble_register_ticket_type();
		foreach ( array( 'cobble_location', 'cobble_menu_item', 'cobble_event', 'cobble_room', 'cobble_booking', 'cobble_message', 'cobble_ticket' ) as $post_type ) {
			$ids = get_posts(
				array(
					'post_type'   => $post_type,
					'post_status' => array_keys( get_post_stati() ),
					'numberposts' => -1,
					'fields'      => 'ids',
				)
			);
			foreach ( $ids as $id ) {
				wp_delete_post( $id, true );
			}
		}
		foreach ( array( 'cobble_menu', 'cobble_menu_section', 'cobble_gallery' ) as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'fields'     => 'ids',
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				wp_delete_term( $term, $taxonomy );
			}
		}
		delete_option( 'cobbleandcandle_brand' );
		delete_transient( 'cobble_llms' );
		delete_transient( 'cobble_llms_full' );
		delete_option( 'cobble_blocks_disabled' );
		delete_option( 'cobble_accent' );
		delete_option( 'cobble_style_colors' );
		// Fonts the owner added: the choice, the list and the downloaded files.
		delete_option( 'cobble_fonts' );
		delete_option( 'cobble_font_roles' );
		$cobble_fonts_dir = trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'cobbleandcandle-fonts';
		foreach ( (array) glob( $cobble_fonts_dir . '/*.woff2' ) as $cobble_font_file ) {
			wp_delete_file( $cobble_font_file );
		}
		if ( is_dir( $cobble_fonts_dir ) && ! is_link( $cobble_fonts_dir ) ) { // Never follow a link out of the uploads folder.
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
			global $wp_filesystem;
			if ( $wp_filesystem ) {
				$wp_filesystem->rmdir( $cobble_fonts_dir, true );
			}
		}
		delete_option( 'cobble_announcement' );
	}
	// AI settings and the llms.txt caches hold nothing worth keeping.
	delete_option( 'cobble_ai' );
	delete_option( 'cobble_llms_ver' );
	foreach ( array( 'index', 'full', 'menu', 'rooms', 'events', 'concierge' ) as $cobble_feed ) {
		delete_transient( 'cobble_llms_' . $cobble_feed );
	}
	delete_transient( 'cobble_cc_page_reservations' );
	delete_transient( 'cobble_cc_page_contact' );
	delete_transient( 'cobble_llms_probe' );
	// A connected service's access token is a secret: always removed, whatever "Remove data" says.
	delete_option( 'cobble_connections' );
	wp_clear_scheduled_hook( 'cobble_connections_sync' );
	delete_transient( 'cobble_eb_sync_lock' );
	wp_clear_scheduled_hook( 'cobble_ical_sync' );
	wp_unschedule_hook( 'cobble_ical_sync_room' );
	delete_transient( 'cobble_gfonts_index' ); // The cached Google Fonts list.
	delete_option( 'cobble_log' ); // Event log: temporary diagnostics.
	delete_option( 'cobble_docs_store' ); // 1.4.0 to 1.4.2 kept every guide in this one option.
	delete_option( 'cobble_docs_index' ); // The saved list of guides read from the documentation site...
	// ...and each saved guide.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup on uninstall.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'cobble_docs_page_' ) . '%' ) );
	delete_option( 'cobble_ticket_lock' );
	delete_transient( 'cobble_docs_backoff' );
	// What was typed in a ticket form and not yet sent (a name, an email and a message) and the send counters.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_cobble_ticket_' ) . '%', $wpdb->esc_like( '_transient_timeout_cobble_ticket_' ) . '%', $wpdb->esc_like( '_site_transient_cobble_ticket_' ) . '%', $wpdb->esc_like( '_site_transient_timeout_cobble_ticket_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup on uninstall.
	wp_clear_scheduled_hook( 'cobble_prune_messages' );
	// Waiting webhook deliveries hold guest details in a transient. Delete them by id: with a persistent object cache
	// they live only in the cache, where the prefix query below cannot reach them. Also unschedules the cron events.
	require_once __DIR__ . '/includes/webhooks.php';
	cobble_webhook_clear_queue();
	delete_option( 'cobble_webhook_last' );
	delete_option( 'cobble_mail_failures' );
	delete_option( 'cobble_db_version' );
	delete_option( 'cobble_migrating' );
	delete_option( 'cobble_flush_rewrites' );
	// Rate-limit counters (transients named cobble_rl_*) and queued webhook payloads (cobble_wh_*, which hold guest
	// details). They expire on their own; removed here so nothing outlives the plugin.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_cobble_rl_' ) . '%', $wpdb->esc_like( '_transient_timeout_cobble_rl_' ) . '%', $wpdb->esc_like( '_transient_cobble_wh_' ) . '%', $wpdb->esc_like( '_transient_timeout_cobble_wh_' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-off cleanup on uninstall; no API deletes transients by prefix.
}

if ( is_multisite() ) {
	$cobble_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0, // 0 = every site; the default stops at 100.
		)
	);
	foreach ( $cobble_sites as $cobble_site ) {
		switch_to_blog( $cobble_site );
		cobble_uninstall_site();
		restore_current_blog();
	}
} else {
	cobble_uninstall_site();
}
