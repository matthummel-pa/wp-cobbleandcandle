<?php
/**
 * Plugin Name:       Cobble & Candle Core
 * Plugin URI:        https://github.com/matthummel-pa/wp-cobbleandcandle
 * Description:       Locations, menus and events for the Cobble & Candle restaurant theme. Your content stays when you switch themes.
 * Version:           1.11.0
 * Requires at least: 6.9
 * Requires PHP:      8.3
 * Author:            Matt Hummel
 * Author URI:        https://matthummel.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cobbleandcandle-core
 * Domain Path:       /languages
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

define( 'COBBLE_CORE_VERSION', '1.11.0' );
define( 'COBBLE_CORE_FILE', __FILE__ );
define( 'COBBLE_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'COBBLE_CORE_URL', plugin_dir_url( __FILE__ ) );

/**
 * Translations bundled in languages/ (wp-content/languages/plugins/ wins when present).
 */
function cobble_load_textdomain() {
	load_plugin_textdomain( 'cobbleandcandle-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'init', 'cobble_load_textdomain', 0 );

require_once COBBLE_CORE_DIR . 'includes/license.php';
require_once COBBLE_CORE_DIR . 'includes/migrate.php';
require_once COBBLE_CORE_DIR . 'includes/post-types.php';
require_once COBBLE_CORE_DIR . 'includes/interactivity.php';
require_once COBBLE_CORE_DIR . 'includes/blocks.php';
require_once COBBLE_CORE_DIR . 'includes/bindings.php';
require_once COBBLE_CORE_DIR . 'includes/block-picker.php';
require_once COBBLE_CORE_DIR . 'includes/fonts.php';
require_once COBBLE_CORE_DIR . 'includes/providers.php';
require_once COBBLE_CORE_DIR . 'includes/webhooks.php';
require_once COBBLE_CORE_DIR . 'includes/connections.php';
require_once COBBLE_CORE_DIR . 'includes/fields.php';
require_once COBBLE_CORE_DIR . 'includes/hours.php';
require_once COBBLE_CORE_DIR . 'includes/locations.php';
require_once COBBLE_CORE_DIR . 'includes/menus.php';
require_once COBBLE_CORE_DIR . 'includes/menu-import.php';
require_once COBBLE_CORE_DIR . 'includes/menu-terms.php';
require_once COBBLE_CORE_DIR . 'includes/menu-feed.php';
require_once COBBLE_CORE_DIR . 'includes/ai.php';
require_once COBBLE_CORE_DIR . 'includes/classic-form.php';
require_once COBBLE_CORE_DIR . 'includes/settings.php';
require_once COBBLE_CORE_DIR . 'includes/admin-ui.php';
require_once COBBLE_CORE_DIR . 'includes/status.php';
require_once COBBLE_CORE_DIR . 'includes/forms.php';
require_once COBBLE_CORE_DIR . 'includes/messages.php';
require_once COBBLE_CORE_DIR . 'includes/inquiry.php';
require_once COBBLE_CORE_DIR . 'includes/reservations.php';
require_once COBBLE_CORE_DIR . 'includes/contact.php';
require_once COBBLE_CORE_DIR . 'includes/events.php';
require_once COBBLE_CORE_DIR . 'includes/rooms.php';
require_once COBBLE_CORE_DIR . 'includes/ical.php';
require_once COBBLE_CORE_DIR . 'includes/seo.php';

require_once COBBLE_CORE_DIR . 'includes/journal.php';
require_once COBBLE_CORE_DIR . 'includes/newsletter.php';
require_once COBBLE_CORE_DIR . 'includes/social-icons.php';
require_once COBBLE_CORE_DIR . 'includes/social.php';
require_once COBBLE_CORE_DIR . 'includes/seed.php';
require_once COBBLE_CORE_DIR . 'includes/seed-images.php';
require_once COBBLE_CORE_DIR . 'includes/setup.php';
require_once COBBLE_CORE_DIR . 'includes/setup-pages.php';
require_once COBBLE_CORE_DIR . 'includes/colors.php';
require_once COBBLE_CORE_DIR . 'includes/checklist.php';
require_once COBBLE_CORE_DIR . 'includes/announcement.php';
require_once COBBLE_CORE_DIR . 'includes/backup.php';
require_once COBBLE_CORE_DIR . 'includes/support-docs.php';
require_once COBBLE_CORE_DIR . 'includes/support.php';
require_once COBBLE_CORE_DIR . 'includes/tickets.php';

/**
 * Classes in src/ (CobbleAndCandle\Core\…): the AI helpers, llms.txt feeds, MCP abilities and the concierge.
 * PSR-4 by hand, so the plugin still needs no Composer on the server.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'CobbleAndCandle\\Core\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$file = COBBLE_CORE_DIR . 'src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);
\CobbleAndCandle\Core\Plugin::boot();

register_activation_hook(
	__FILE__,
	static function () {
		cobble_register_content_types();
		cobble_register_room_types();
		flush_rewrite_rules();
	}
);
register_deactivation_hook(
	__FILE__,
	static function () {
		// Unregister first so the flush drops this plugin's rewrite rules.
		foreach ( array( 'cobble_location', 'cobble_menu_item', 'cobble_event', 'cobble_room', 'cobble_booking', 'cobble_message' ) as $post_type ) {
			unregister_post_type( $post_type );
		}
		wp_clear_scheduled_hook( 'cobble_ical_sync' );
		wp_unschedule_hook( 'cobble_ical_sync_room' );
		wp_clear_scheduled_hook( 'cobble_prune_messages' );
		// Queued webhook deliveries hold guest details; with the plugin off nothing would ever send or clear them.
		cobble_webhook_clear_queue();
		flush_rewrite_rules();
	}
);
