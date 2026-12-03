<?php
/**
 * Starts the classes in src/: the AI helpers, the llms.txt feeds, the MCP abilities and the concierge. The older
 * procedural code in includes/ is loaded by cobbleandcandle-core.php and is not touched by this class.
 *
 * Everything here is safe on any WordPress version the plugin supports (6.6 and newer): the parts that need
 * WordPress 6.9 (Abilities API) or 7.0 (AI Client) check for their functions and otherwise do nothing.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Bootstrap.
 */
final class Plugin {

	/**
	 * Register every module's hooks.
	 */
	public static function boot(): void {
		AI\Settings::register();
		AI\LlmsTxt::register();
		AI\AdminWorkflows::register();
		AI\Health::register();
		MCP\Abilities::register();
		Rest\ConciergeController::register();
		Blocks\Concierge\Concierge::register();
		add_action( 'admin_init', array( self::class, 'privacyPolicy' ) );
	}

	/**
	 * Suggested privacy-policy text for the AI features (Settings → Privacy → Policy Guide).
	 */
	public static function privacyPolicy(): void {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'Cobble & Candle Core: AI features', 'cobbleandcandle-core' ),
			wp_kses_post(
				'<p>' . __( 'If the site owner connects an AI provider and turns the AI features on, some text is sent to that provider to be processed: questions typed into the AI House Concierge (together with this site’s public menu, hours, room and event information), and, when staff use the AI helpers in the dashboard, dish names for menu imports, a sentence about holiday hours, or the text of a guest’s request when staff ask for a draft reply. Replies drafted for staff are never sent to guests automatically. Concierge questions are not stored by this site.', 'cobbleandcandle-core' ) . '</p><p>'
				. __( 'Which provider receives this text, and how it is kept, is described in that provider’s own privacy policy. Please add it here.', 'cobbleandcandle-core' ) . '</p><p>'
				. __( 'AI assistants connected through the WordPress MCP Adapter can read the public menus, hours, rooms and events and, if the owner allows it, send table and room requests on a guest’s behalf. Those requests are kept like any other request under Messages and Bookings.', 'cobbleandcandle-core' ) . '</p>'
			)
		);
	}
}
