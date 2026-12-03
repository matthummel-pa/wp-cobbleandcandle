<?php
/**
 * AI settings, kept in their own option (`cobble_ai`) so saving another settings tab can never switch
 * them off. Shown on Settings → Theme Settings → Brand, saved with that tab.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\AI;

defined( 'ABSPATH' ) || exit;

/**
 * Toggles for the concierge and for AI-assistant booking requests.
 */
final class Settings {

	private const OPTION = 'cobble_ai';

	/**
	 * Hook the settings into the Brand tab.
	 */
	public static function register(): void {
		add_action( 'cobble_render_brand_fields_after', array( self::class, 'render' ) );
		add_action( 'cobble_setup_brand_saved', array( self::class, 'save' ) );
	}

	/**
	 * Is the concierge on? Needs the owner's switch AND a connected AI provider: with no provider there is nothing to talk to.
	 *
	 * @return bool
	 */
	public static function conciergeEnabled(): bool {
		return (bool) self::get( 'concierge' ) && ProviderStatus::isAvailable();
	}

	/**
	 * Most questions the concierge answers in a day, for the whole site. A ceiling on what the AI provider can bill.
	 *
	 * @return int
	 */
	public static function conciergeDailyCap(): int {
		$saved = get_option( self::OPTION, array() );
		$cap   = is_array( $saved ) && isset( $saved['concierge_daily'] ) ? (int) $saved['concierge_daily'] : 150;
		return min( 5000, max( 10, $cap ) );
	}

	/**
	 * May AI assistants send table and room requests through the MCP abilities? Off until the owner says yes.
	 *
	 * @return bool
	 */
	public static function mcpWritesEnabled(): bool {
		/**
		 * Whether AI assistants may create booking requests through the MCP abilities.
		 *
		 * @param bool $enabled The owner's switch (Settings → Theme Settings → Brand → AI).
		 */
		return (bool) apply_filters( 'cobble_mcp_writes_enabled', (bool) self::get( 'mcp_writes' ) );
	}

	/**
	 * One saved value.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public static function get( string $key ): bool {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) && ! empty( $saved[ $key ] );
	}

	/**
	 * The AI group of the Brand tab. It sits inside that tab's own form.
	 */
	public static function render(): void {
		$can_concierge = ProviderStatus::isAvailable();
		$can_writes    = function_exists( 'wp_register_ability' );
		if ( ! $can_concierge && ! $can_writes ) {
			return;
		}
		?>
		<h3><?php esc_html_e( 'AI', 'cobbleandcandle-core' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Optional. Everything here is off until you turn it on, and the site works the same without it.', 'cobbleandcandle-core' ); ?></p>
		<table class="form-table" role="presentation">
			<?php if ( $can_concierge ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'AI House Concierge', 'cobbleandcandle-core' ); ?></th>
					<td>
						<input type="hidden" name="cobble_ai[concierge]" value="0">
						<label for="cobble-ai-concierge">
							<input type="checkbox" id="cobble-ai-concierge" name="cobble_ai[concierge]" value="1" <?php checked( self::get( 'concierge' ) ); ?>>
							<?php esc_html_e( 'Enable AI House Concierge', 'cobbleandcandle-core' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Adds an “Ask the house” button that opens a chat drawer. It answers only from your locations, hours, menus, rooms and events, and sends guests to the booking and menu pages. Guests’ questions go to the AI provider you connected under Settings → Connectors. Answers can still be wrong: it tells guests to check allergens with staff.', 'cobbleandcandle-core' ); ?></p>
						<p style="margin:12px 0 0">
							<label for="cobble-ai-concierge-daily"><?php esc_html_e( 'Most questions answered per day, whole site', 'cobbleandcandle-core' ); ?></label>
							<input type="number" id="cobble-ai-concierge-daily" name="cobble_ai[concierge_daily]" min="10" max="5000" step="10" class="small-text" value="<?php echo esc_attr( (string) self::conciergeDailyCap() ); ?>">
						</p>
						<p class="description"><?php esc_html_e( 'Each question is a paid request to your AI provider, so this is your ceiling. One visitor can ask 8 questions per 10 minutes and 30 a day.', 'cobbleandcandle-core' ); ?></p>
					</td>
				</tr>
			<?php endif; ?>
			<?php if ( $can_writes ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'AI assistants can send requests', 'cobbleandcandle-core' ); ?></th>
					<td>
						<input type="hidden" name="cobble_ai[mcp_writes]" value="0">
						<label for="cobble-ai-mcp-writes">
							<input type="checkbox" id="cobble-ai-mcp-writes" name="cobble_ai[mcp_writes]" value="1" <?php checked( self::get( 'mcp_writes' ) ); ?>>
							<?php esc_html_e( 'Let connected AI assistants send table and room requests', 'cobbleandcandle-core' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'For assistants connected through the WordPress MCP Adapter. A request is checked against your hours, minimum stays and calendar, then arrives as a pending request you confirm, exactly like a form request. Rate-limited. Reading your hours, menus, rooms and events is always allowed.', 'cobbleandcandle-core' ); ?></p>
					</td>
				</tr>
			<?php endif; ?>
		</table>
		<?php
	}

	/**
	 * Save the AI group. Runs inside cobble_setup_save(), after it has checked the nonce and manage_options.
	 */
	public static function save(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by cobble_setup_save() before this action fires.
		$posted = isset( $_POST['cobble_ai'] ) && is_array( $_POST['cobble_ai'] ) ? map_deep( wp_unslash( $_POST['cobble_ai'] ), 'sanitize_text_field' ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! is_array( $posted ) ) {
			return;
		}
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		foreach ( array( 'concierge', 'mcp_writes' ) as $key ) {
			// A switch that was not on the form (AI not set up) keeps what was saved.
			if ( array_key_exists( $key, $posted ) ) {
				$saved[ $key ] = '1' === (string) ( is_array( $posted[ $key ] ) ? '' : $posted[ $key ] ) ? 1 : 0;
			}
		}
		if ( array_key_exists( 'concierge_daily', $posted ) && is_scalar( $posted['concierge_daily'] ) ) {
			$saved['concierge_daily'] = min( 5000, max( 10, absint( $posted['concierge_daily'] ) ) );
		}
		update_option( self::OPTION, $saved, false );
	}
}
