<?php
/**
 * The AI House Concierge: an opt-in "Ask the house" button and slide-over drawer built with the WordPress
 * Interactivity API (no other script, no library). It is a native <dialog>, so focus is trapped, Esc closes it and the
 * page behind is inert, without code of ours. Colours, type and radii come from the theme's CSS custom properties,
 * with fallbacks, so it follows every style direction by itself.
 *
 * It shows only when the owner turned it on (Settings → Theme Settings → Brand → AI) and a provider is connected.
 * Turned on, it appears on every page; place the block to choose where its markup sits (there is only ever one).
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\Blocks\Concierge;

use CobbleAndCandle\Core\AI\Settings;
use CobbleAndCandle\Core\Rest\ConciergeController;

defined( 'ABSPATH' ) || exit;

/**
 * Block registration and markup.
 */
final class Concierge {

	private const BLOCK  = 'cobbleandcandle/concierge';
	private const MODULE = '@cobbleandcandle/concierge';

	private static bool $rendered = false;

	/**
	 * Hook the block and the automatic footer drawer.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'registerBlock' ) );
		// In the head, not when the markup is made: WordPress prints the import map (which lets the module find
		// @wordpress/interactivity) in the head, so a module enqueued later in the footer cannot load.
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueueAssets' ) );
		// Before WordPress prints script modules and Interactivity data in the footer (priority 10).
		add_action( 'wp_footer', array( self::class, 'footer' ), 5 );
	}

	/**
	 * Load the script module and styles on every page while the concierge is on. They are small, and the button shows on every page.
	 */
	public static function enqueueAssets(): void {
		if ( ! wp_style_is( 'cobble-concierge', 'registered' ) || ! Settings::conciergeEnabled() ) {
			return;
		}
		wp_enqueue_style( 'cobble-concierge' );
		wp_enqueue_script_module( self::MODULE );
	}

	/**
	 * Register the block and its assets.
	 */
	public static function registerBlock(): void {
		if ( ! function_exists( 'wp_register_script_module' ) || ! function_exists( 'wp_interactivity_state' ) ) {
			return; // WordPress 6.5 added the Interactivity API: older versions simply have no concierge.
		}
		$url = COBBLE_CORE_URL . 'src/Blocks/Concierge/';
		wp_register_style( 'cobble-concierge', $url . 'style.css', array(), COBBLE_CORE_VERSION );
		wp_register_script_module( self::MODULE, $url . 'view.js', array( '@wordpress/interactivity' ), COBBLE_CORE_VERSION );
		register_block_type(
			COBBLE_CORE_DIR . 'src/Blocks/Concierge/block.json',
			array( 'render_callback' => array( self::class, 'render' ) )
		);
	}

	/**
	 * Print the drawer on every page when the concierge is on and the block was not placed by hand.
	 */
	public static function footer(): void {
		if ( self::$rendered || is_admin() || is_feed() || is_embed() || ! Settings::conciergeEnabled() || ! function_exists( 'wp_interactivity_state' ) ) {
			return;
		}
		// Through render_block() so WordPress processes the Interactivity directives in the markup.
		echo render_block( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup escaped in render().
			array(
				'blockName'    => self::BLOCK,
				'attrs'        => array(),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * The block's markup.
	 *
	 * @return string
	 */
	public static function render(): string {
		if ( ! Settings::conciergeEnabled() ) {
			// In the editor's preview say why nothing shows; on the site, nothing.
			if ( defined( 'REST_REQUEST' ) && REST_REQUEST && current_user_can( 'edit_posts' ) ) {
				return '<p>' . esc_html__( 'The AI House Concierge is off. Turn it on under Settings → Theme Settings → Brand → AI (needs an AI provider under Settings → Connectors).', 'cobbleandcandle-core' ) . '</p>';
			}
			return '';
		}
		if ( self::$rendered ) {
			return ''; // One drawer per page.
		}
		self::$rendered = true;

		// Normally already enqueued in the head (enqueueAssets); this covers a block rendered somewhere that skipped it.
		wp_enqueue_style( 'cobble-concierge' );
		wp_enqueue_script_module( self::MODULE );
		wp_interactivity_state(
			'cobbleConcierge',
			array(
				'endpoint'      => rest_url( ConciergeController::ROUTE_NS . '/concierge' ),
				'nonceEndpoint' => rest_url( ConciergeController::ROUTE_NS . '/concierge/nonce' ),
				'nonce'         => wp_create_nonce( ConciergeController::ACTION ),
				'restNonce'     => wp_create_nonce( 'wp_rest' ),
				'i18n'          => array(
					'thinking' => __( 'Thinking…', 'cobbleandcandle-core' ),
					'you'      => __( 'You', 'cobbleandcandle-core' ),
					'house'    => __( 'The house', 'cobbleandcandle-core' ),
					'error'    => __( 'Sorry, something went wrong. Please try again, or call us.', 'cobbleandcandle-core' ),
					'reload'   => __( 'This page has been open a while. Please reload it and try again.', 'cobbleandcandle-core' ),
				),
			)
		);

		$name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		ob_start();
		?>
		<div <?php echo get_block_wrapper_attributes( array( 'class' => 'cobble-concierge', 'data-wp-interactive' => 'cobbleConcierge' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core. ?>
			<?php echo wp_interactivity_data_wp_context( array( 'busy' => false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by core. ?>>
			<button type="button" class="cobble-concierge__launcher" aria-haspopup="dialog" data-wp-on--click="actions.open">
				<svg class="cobble-concierge__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M4 4h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4v-4H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/></svg>
				<span><?php esc_html_e( 'Ask the house', 'cobbleandcandle-core' ); ?></span>
			</button>
			<dialog class="cobble-concierge__drawer" aria-labelledby="cobble-concierge-title" data-wp-on--click="actions.backdrop">
				<div class="cobble-concierge__panel">
					<header class="cobble-concierge__header">
						<h2 id="cobble-concierge-title" class="cobble-concierge__title"><?php esc_html_e( 'Ask the house', 'cobbleandcandle-core' ); ?></h2>
						<button type="button" class="cobble-concierge__close" data-wp-on--click="actions.close">
							<span aria-hidden="true">×</span>
							<span class="cobble-concierge__sr"><?php esc_html_e( 'Close', 'cobbleandcandle-core' ); ?></span>
						</button>
					</header>
					<p class="cobble-concierge__note"><?php esc_html_e( 'An AI assistant that answers from this website’s information. It can make mistakes: for allergies, prices and availability, confirm with the house.', 'cobbleandcandle-core' ); ?></p>
					<div class="cobble-concierge__log" role="log" aria-live="polite" aria-relevant="additions" aria-label="<?php esc_attr_e( 'Conversation', 'cobbleandcandle-core' ); ?>" tabindex="0" data-wp-bind--aria-busy="context.busy">
						<?php // One line on purpose: the bubble keeps its whitespace (pre-wrap), so line breaks here would show as a gap. ?>
						<?php /* translators: %s: restaurant name */ ?>
						<p class="cobble-concierge__msg is-bot"><span class="cobble-concierge__sr"><?php esc_html_e( 'The house', 'cobbleandcandle-core' ); ?>: </span><?php echo esc_html( sprintf( __( 'Welcome to %s. Ask me about our hours, menus, rooms or events.', 'cobbleandcandle-core' ), $name ) ); ?></p>
					</div>
					<form class="cobble-concierge__form" data-wp-on--submit="actions.send">
						<label for="cobble-concierge-input" class="cobble-concierge__label"><?php esc_html_e( 'Your question', 'cobbleandcandle-core' ); ?></label>
						<textarea id="cobble-concierge-input" class="cobble-concierge__input" rows="2" maxlength="500" required data-wp-on--keydown="actions.keydown"></textarea>
						<button type="submit" class="cobble-concierge__send" data-wp-bind--disabled="context.busy"><?php esc_html_e( 'Send', 'cobbleandcandle-core' ); ?></button>
					</form>
				</div>
			</dialog>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
