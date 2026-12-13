<?php
/**
 * Is a WordPress AI provider ready to use? Every AI feature in this plugin asks here first, so on
 * WordPress 6.6 to 6.9, or with no connector set up, the buttons, routes and blocks simply stay away.
 *
 * Checks use the WordPress 7.0 AI Client: wp_ai_client_prompt() and the builder's is_supported_for_*()
 * methods. Those methods match the request against the models the connected providers offer and make no
 * API call, so asking is cheap.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\AI;

defined( 'ABSPATH' ) || exit;

/**
 * Capability checks for the WordPress AI Client.
 */
final class ProviderStatus {

	/**
	 * Text for support checks. A builder with no prompt cannot be asked what it supports.
	 */
	private const PROBE_TEXT = 'ping';

	/**
	 * A 1×1 PNG, sent only to ask whether any connected model accepts an image as input. Never sent to a provider.
	 */
	private const PROBE_IMAGE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

	/**
	 * Per-request answers (a support check walks the provider registry, so ask once).
	 *
	 * @var array<string, bool>
	 */
	private static array $memo = array();

	/**
	 * Does this WordPress have the AI Client at all (WordPress 7.0 or newer)?
	 *
	 * @return bool
	 */
	public static function clientExists(): bool {
		return function_exists( 'wp_ai_client_prompt' );
	}

	/**
	 * Can this site generate structured (JSON) text right now? True only on WordPress 7.0+ with a connector
	 * that a text model can be reached through. Every admin button, REST route and block that needs AI gates on this.
	 *
	 * Filter `cobble_ai_is_available` can switch AI features off for a site, or on for tests.
	 *
	 * @return bool
	 */
	public static function isAvailable(): bool {
		// The AI features are Pro: with the site locked there is nothing to connect to (includes/license.php).
		if ( ! cobble_is_pro() ) {
			return false;
		}
		$available = self::memo(
			'json',
			// The two things every request here cannot do without (see Prompt::builder()).
			static fn( object $builder ) => $builder->using_system_instruction( self::PROBE_TEXT )->as_json_response(
				array(
					'type'       => 'object',
					'properties' => array(
						'ok' => array( 'type' => 'boolean' ),
					),
				)
			)
		);

		/**
		 * Whether AI features are available on this site.
		 *
		 * @param bool $available Result of the WordPress AI Client support check.
		 */
		return (bool) apply_filters( 'cobble_ai_is_available', $available );
	}

	/**
	 * Does a connected model accept an image as input?
	 *
	 * WordPress documents no dedicated vision check, so this asks the builder whether text generation is
	 * supported for a request that carries an image file. No workflow in this plugin sends images yet; the
	 * answer is shown on Tools → Cobble & Candle status so a future image feature can gate on it.
	 *
	 * @return bool
	 */
	public static function supportsVision(): bool {
		if ( ! self::isAvailable() ) {
			return false;
		}
		return self::memo(
			'vision',
			static fn( object $builder ) => $builder->with_file( self::PROBE_IMAGE )
		);
	}

	/**
	 * What the status screen reports.
	 *
	 * @return array{client: bool, enabled: bool, text: bool, json: bool, vision: bool}
	 */
	public static function report(): array {
		$client  = self::clientExists();
		$enabled = $client && ( ! function_exists( 'wp_supports_ai' ) || (bool) wp_supports_ai() );
		return array(
			'client'  => $client,
			'enabled' => $enabled,
			'text'    => self::memo( 'text', static fn( object $builder ) => $builder ),
			'json'    => self::isAvailable(),
			'vision'  => self::supportsVision(),
		);
	}

	/**
	 * Forget the per-request answers (tests, and after a connector is saved).
	 */
	public static function reset(): void {
		self::$memo = array();
	}

	/**
	 * Run one support check, once per request.
	 *
	 * @param string   $key       Memo key.
	 * @param callable $configure Receives the builder and returns it, configured for the request being checked.
	 * @return bool
	 */
	private static function memo( string $key, callable $configure ): bool {
		if ( ! array_key_exists( $key, self::$memo ) ) {
			self::$memo[ $key ] = self::check( $configure );
		}
		return self::$memo[ $key ];
	}

	/**
	 * Ask the AI Client whether text generation is supported for a configured request. Never throws:
	 * any failure means "not available".
	 *
	 * @param callable $configure Receives the builder and returns it, configured.
	 * @return bool
	 */
	private static function check( callable $configure ): bool {
		if ( ! function_exists( 'wp_ai_client_prompt' ) ) {
			return false;
		}
		// The site (or host) can turn AI off for the whole install; WordPress 7.0 exposes this as wp_supports_ai().
		if ( function_exists( 'wp_supports_ai' ) && ! wp_supports_ai() ) {
			return false;
		}
		try {
			$builder = $configure( wp_ai_client_prompt( self::PROBE_TEXT ) );
			return is_object( $builder ) && true === $builder->is_supported_for_text_generation();
		} catch ( \Throwable $e ) {
			return false;
		}
	}
}
