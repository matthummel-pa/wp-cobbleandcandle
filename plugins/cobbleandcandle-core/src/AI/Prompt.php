<?php
/**
 * One place that calls wp_ai_client_prompt(). It asks for JSON that matches a schema, never trusts what
 * comes back, and returns a WP_Error instead of throwing, so a failed AI call never breaks a save or a page.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\AI;

defined( 'ABSPATH' ) || exit;

/**
 * Structured prompts.
 */
final class Prompt {

	/**
	 * Ask the model for JSON that matches $schema.
	 *
	 * The schema is sent to the provider (as_json_response) and enforced again here with WordPress's own
	 * validator, so a model that ignores it, or a prompt-injection that bends it, still cannot hand back
	 * unexpected fields or values. Callers still escape and sanitize what they use.
	 *
	 * @param string               $system Instructions (trusted).
	 * @param string               $prompt The request, including any guest or file text (untrusted data).
	 * @param array<string, mixed> $schema JSON Schema for the answer: an object, with `required` and `additionalProperties` set.
	 * @param array<string, mixed> $args   Optional: temperature (float, default 0.2), max_tokens (int, default 1500), timeout (seconds, default 45).
	 * @return array<string, mixed>|\WP_Error The validated answer, or a WP_Error whose message is safe to show.
	 */
	public static function json( string $system, string $prompt, array $schema, array $args = array() ): array|\WP_Error {
		/**
		 * Answer a structured prompt without calling the WordPress AI Client: for tests, or a site that uses its own
		 * AI service. Return a JSON string, an array or a WP_Error; null (the default) means "use the AI Client".
		 * The answer is still checked against the schema, so it gets no more trust than a model's.
		 *
		 * @param string|array<string, mixed>|\WP_Error|null $answer Default null.
		 * @param string                                     $system Instructions.
		 * @param string                                     $prompt The request.
		 * @param array<string, mixed>                       $schema JSON Schema for the answer.
		 */
		$pre = apply_filters( 'cobble_ai_pre_json', null, $system, $prompt, $schema );
		if ( null !== $pre ) {
			if ( is_wp_error( $pre ) ) {
				return self::failed( (string) $pre->get_error_code() );
			}
			return self::decode( is_string( $pre ) ? $pre : (string) wp_json_encode( $pre ), $schema );
		}
		if ( ! ProviderStatus::isAvailable() ) {
			return new \WP_Error( 'cobble_ai_unavailable', __( 'AI is not set up on this site.', 'cobbleandcandle-core' ), array( 'status' => 503 ) );
		}

		$timeout = max( 5.0, (float) ( $args['timeout'] ?? 45 ) );
		$bump    = static fn(): float => $timeout;
		add_filter( 'wp_ai_client_default_request_timeout', $bump, 99 );
		try {
			$raw = self::builder( $system, $prompt, $schema, $args )->generate_text();
		} catch ( \Throwable $e ) {
			$raw = new \WP_Error( 'cobble_ai_exception', $e->getMessage() );
		} finally {
			remove_filter( 'wp_ai_client_default_request_timeout', $bump, 99 );
		}

		if ( is_wp_error( $raw ) ) {
			return self::failed( (string) $raw->get_error_code() );
		}
		if ( '' === trim( $raw ) ) {
			return self::failed( 'cobble_ai_empty' );
		}
		return self::decode( $raw, $schema );
	}

	/**
	 * The request as a prompt builder. The system instruction and the JSON schema are essential. Temperature and the
	 * token ceiling are preferences: some models accept neither, and asking for one would leave no connected model able
	 * to answer, so a preference is dropped when no model supports the request with it. These checks make no API call.
	 *
	 * @param string               $system Instructions.
	 * @param string               $prompt The request.
	 * @param array<string, mixed> $schema JSON Schema for the answer.
	 * @param array<string, mixed> $args   temperature, max_tokens.
	 * @return \WP_AI_Client_Prompt_Builder
	 */
	private static function builder( string $system, string $prompt, array $schema, array $args ): \WP_AI_Client_Prompt_Builder {
		$temperature = (float) ( $args['temperature'] ?? 0.2 );
		$max_tokens  = (int) ( $args['max_tokens'] ?? 1500 );
		$base        = static fn() => wp_ai_client_prompt( $prompt )->using_system_instruction( $system )->as_json_response( $schema );
		// Most preferred first. The token ceiling is kept longest: it caps what one answer can cost.
		$preferred = array(
			static fn() => $base()->using_temperature( $temperature )->using_max_tokens( $max_tokens ),
			static fn() => $base()->using_max_tokens( $max_tokens ),
			static fn() => $base()->using_temperature( $temperature ),
		);
		foreach ( $preferred as $attempt ) {
			$builder = $attempt();
			if ( $builder->is_supported_for_text_generation() ) {
				return $builder;
			}
		}
		return $base();
	}

	/**
	 * Parse and validate a model's JSON answer.
	 *
	 * @param string               $raw    Model output.
	 * @param array<string, mixed> $schema JSON Schema.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function decode( string $raw, array $schema ): array|\WP_Error {
		$text = trim( $raw );
		// Some models wrap JSON in a fenced block even when asked not to.
		$text = (string) preg_replace( '/^```(?:json)?\s*|\s*```$/i', '', $text );
		$data = json_decode( $text, true, 24 );
		if ( ! is_array( $data ) ) {
			return self::failed( 'cobble_ai_bad_json' );
		}
		$valid = rest_validate_value_from_schema( $data, $schema, 'ai' );
		if ( is_wp_error( $valid ) ) {
			return self::failed( 'cobble_ai_schema' );
		}
		$clean = rest_sanitize_value_from_schema( $data, $schema, 'ai' );
		return is_array( $clean ) ? $clean : self::failed( 'cobble_ai_schema' );
	}

	/**
	 * A failure the guest or editor can be told about. The provider's own message is never shown (it can echo
	 * the prompt); only a code reaches the log, with no names, emails or message text.
	 *
	 * @param string $code Error code.
	 * @return \WP_Error
	 */
	private static function failed( string $code ): \WP_Error {
		if ( function_exists( 'cobble_log' ) ) {
			cobble_log( 'warning', 'ai', 'AI request failed.', array( 'code' => $code ) );
		}
		return new \WP_Error(
			'cobble_ai_failed',
			__( 'The AI service did not give a usable answer. Nothing was changed. Try again in a moment.', 'cobbleandcandle-core' ),
			array( 'status' => 502 )
		);
	}
}
