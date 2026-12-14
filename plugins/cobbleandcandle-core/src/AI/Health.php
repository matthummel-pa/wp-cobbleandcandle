<?php
/**
 * Rows for Tools → Cobble & Candle status that add to the ones in includes/ai.php: is the WordPress AI Client there, is
 * a connector set up, may assistants send requests, and do the text files answer from the real site.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\AI;

use CobbleAndCandle\Core\MCP\Abilities;

defined( 'ABSPATH' ) || exit;

/**
 * AI health checks.
 */
final class Health {

	private const PROBE_TRANSIENT = 'cobble_llms_probe';

	/**
	 * Hook into the status page.
	 */
	public static function register(): void {
		add_filter( 'cobble_status_checks', array( self::class, 'checks' ) );
	}

	/**
	 * Forget the last feed test, so the next look tests again.
	 */
	public static function forgetProbe(): void {
		delete_transient( self::PROBE_TRANSIENT );
	}

	/**
	 * Add the AI rows.
	 *
	 * @param array<int, array{0: string, 1: string, 2: string}> $checks Existing rows.
	 * @return array<int, array{0: string, 1: string, 2: string}>
	 */
	public static function checks( $checks ): array {
		global $wp_version;
		$checks = (array) $checks;
		$report = ProviderStatus::report();

		if ( ! $report['client'] ) {
			$checks[] = array( __( 'WordPress AI Client', 'cobbleandcandle-core' ), 'info', __( 'Not available: it arrived in WordPress 7.0. The AI helpers stay hidden and everything else works as before.', 'cobbleandcandle-core' ) );
		} elseif ( ! $report['enabled'] ) {
			$checks[] = array( __( 'WordPress AI Client', 'cobbleandcandle-core' ), 'info', __( 'Present, but AI is turned off for this site (wp_supports_ai is false).', 'cobbleandcandle-core' ) );
		} else {
			/* translators: %s: WordPress version */
			$checks[] = array( __( 'WordPress AI Client', 'cobbleandcandle-core' ), 'ok', sprintf( __( 'Available (WordPress %s).', 'cobbleandcandle-core' ), $wp_version ) );
		}

		if ( $report['client'] && $report['enabled'] && ! cobble_is_pro() ) {
			$checks[] = array( __( 'AI connector', 'cobbleandcandle-core' ), 'info', __( 'The AI helpers are part of the Pro features. Use Unlock all features in Theme Settings to turn them on.', 'cobbleandcandle-core' ) );
		} elseif ( $report['client'] && $report['enabled'] ) {
			if ( $report['json'] ) {
				$checks[] = array(
					__( 'AI connector', 'cobbleandcandle-core' ),
					'ok',
					$report['vision']
						? __( 'A provider with a model that returns structured JSON is connected. It also accepts images.', 'cobbleandcandle-core' )
						: __( 'A provider with a model that returns structured JSON is connected. It does not accept images.', 'cobbleandcandle-core' ),
				);
			} elseif ( $report['text'] ) {
				$checks[] = array( __( 'AI connector', 'cobbleandcandle-core' ), 'warn', __( 'A provider is connected, but none of its models can return structured JSON, which the helpers need. Try another model or provider under Settings → Connectors.', 'cobbleandcandle-core' ) );
			} else {
				$checks[] = array( __( 'AI connector', 'cobbleandcandle-core' ), 'info', __( 'No provider is connected. Add one under Settings → Connectors to turn on the AI helpers. Optional.', 'cobbleandcandle-core' ) );
			}
		}

		if ( function_exists( 'wp_register_ability' ) && cobble_ai_enabled( 'ai_abilities' ) ) {
			$count    = Abilities::registeredCount();
			$total    = count( Abilities::NAMES );
			$writes   = Settings::mcpWritesEnabled() ? __( 'Requests from AI assistants are ON.', 'cobbleandcandle-core' ) : __( 'Requests from AI assistants are off (reading is allowed).', 'cobbleandcandle-core' );
			$checks[] = array(
				__( 'Search and request tools', 'cobbleandcandle-core' ),
				$count === $total ? 'ok' : 'warn',
				/* translators: 1: abilities registered, 2: abilities expected, 3: whether writes are on */
				sprintf( __( '%1$d of %2$d registered. %3$s Assistants also need the MCP Adapter plugin.', 'cobbleandcandle-core' ), $count, $total, $writes ),
			);
		}

		foreach ( self::feedRows() as $row ) {
			$checks[] = $row;
		}

		if ( ProviderStatus::isAvailable() ) {
			$checks[] = array(
				__( 'AI House Concierge', 'cobbleandcandle-core' ),
				'info',
				Settings::conciergeEnabled() ? __( 'On: guests see an “Ask the house” button.', 'cobbleandcandle-core' ) : __( 'Off. Turn it on under Settings → Theme Settings → Brand → AI.', 'cobbleandcandle-core' ),
			);
		}
		return $checks;
	}

	/**
	 * The text files to test. llms.txt itself has its own row from includes/ai.php.
	 *
	 * @return array<string, string> File name => which text.
	 */
	private static function files(): array {
		if ( ! cobble_ai_enabled( 'ai_llms' ) || ! get_option( 'blog_public' ) ) {
			return array();
		}
		return array_diff( cobble_ai_llms_files(), array( 'index' ) );
	}

	/**
	 * One row per file: is there something to publish, how big, and does the real site answer for it.
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}>
	 */
	private static function feedRows(): array {
		// Building and fetching the files belongs on the status screen, not on every screen that reads the health checks.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'tools_page_cobble-status' !== $screen->id ) {
			return array();
		}
		$probe = self::probe();
		$rows  = array();
		foreach ( self::files() as $file => $which ) {
			$body = cobble_ai_llms( $which );
			if ( '' === $body ) {
				$rows[] = array( '/' . $file, 'info', __( 'Not published: there is nothing to list yet.', 'cobbleandcandle-core' ) );
				continue;
			}
			/* translators: %s: size in KB */
			$size   = sprintf( __( '%s KB.', 'cobbleandcandle-core' ), number_format_i18n( strlen( $body ) / 1024, 1 ) );
			$seen   = $probe[ $file ] ?? array( 'state' => 'info', 'text' => '' );
			$rows[] = array( '/' . $file, $seen['state'], trim( $size . ' ' . $seen['text'] ) );
		}
		return $rows;
	}

	/**
	 * Fetch each published feed from this site, the way a crawler would, and compare. Cached for ten minutes.
	 *
	 * @return array<string, array{state: string, text: string}>
	 */
	private static function probe(): array {
		$cached = get_transient( self::PROBE_TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		// The checklist and the support report read these rows too: only the status screen itself makes the requests.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which admin page is open.
		if ( ! is_admin() || ! isset( $_GET['page'] ) || 'cobble-status' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return array();
		}
		$out = array();
		foreach ( self::files() as $file => $which ) {
			if ( '' === cobble_ai_llms( $which ) ) {
				continue;
			}
			$response = wp_remote_get(
				home_url( '/' . $file ),
				array(
					'timeout'     => 4,
					'redirection' => 2,
					'sslverify'   => (bool) apply_filters( 'https_local_ssl_verify', false ),
					'headers'     => array( 'Accept' => 'text/plain' ),
				)
			);
			if ( is_wp_error( $response ) ) {
				$out[ $file ] = array(
					'state' => 'info',
					'text'  => __( 'Could not test from this server (a loopback request failed). Open it in a browser to check.', 'cobbleandcandle-core' ),
				);
				continue;
			}
			$code = (int) wp_remote_retrieve_response_code( $response );
			$type = (string) wp_remote_retrieve_header( $response, 'content-type' );
			if ( 200 === $code && str_starts_with( strtolower( $type ), 'text/plain' ) ) {
				$out[ $file ] = array(
					'state' => 'ok',
					'text'  => __( 'Answers as plain text.', 'cobbleandcandle-core' ),
				);
			} else {
				$out[ $file ] = array(
					'state' => 'warn',
					/* translators: 1: HTTP status, 2: content type */
					'text'  => sprintf( __( 'Answered HTTP %1$d (%2$s) instead of plain text. A cache, security plugin or server rule may be in the way, or the site is hidden from search engines.', 'cobbleandcandle-core' ), $code, '' !== $type ? $type : '?' ),
				);
			}
		}
		set_transient( self::PROBE_TRANSIENT, $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}
}
