<?php
/**
 * Small rate limits for the AI routes and abilities. The key can be an IP address, a user ID or a fixed name for a
 * site-wide ceiling; nothing is stored but a hashed key and a counter that expires on its own.
 *
 * The count goes up in one step, so a burst of simultaneous requests cannot all read "0" and slip through: with a
 * persistent object cache it uses the cache's own atomic increment, and without one an SQL UPDATE on the transient's row.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Fixed-window counters.
 */
final class RateLimiter {

	private const CACHE_GROUP = 'cobble_rate_limit';

	/**
	 * Count one hit, and say whether it is allowed.
	 *
	 * @param string $bucket Name of what is limited, e.g. "concierge".
	 * @param string $key    Who is limited: an IP, a user ID, or "site".
	 * @param int    $limit  Hits allowed per window.
	 * @param int    $window Window in seconds.
	 * @return bool True when the hit is allowed.
	 */
	public static function allow( string $bucket, string $key, int $limit, int $window ): bool {
		return self::hit( 'cobble_rl_' . md5( $bucket . '|' . $key ), $window ) <= $limit;
	}

	/**
	 * Add one to a counter and return the new count.
	 *
	 * @param string $name   Counter name.
	 * @param int    $window Seconds until it starts again from zero.
	 * @return int
	 */
	private static function hit( string $name, int $window ): int {
		if ( wp_using_ext_object_cache() ) {
			wp_cache_add( $name, 0, self::CACHE_GROUP, $window );
			$count = wp_cache_incr( $name, 1, self::CACHE_GROUP );
			return false === $count ? PHP_INT_MAX : (int) $count; // A cache that cannot count refuses.
		}

		global $wpdb;
		// Without a persistent cache a transient is a row in the options table. Start it (with its expiry) once, then
		// add one in the database itself: two requests at the same moment each get their own number.
		$row = '_transient_' . $name;
		if ( false === get_transient( $name ) ) {
			// INSERT IGNORE, not set_transient(): a request that arrives a moment later must not put the count back to zero.
			add_option( '_transient_timeout_' . $name, time() + $window, '', false );
			$wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '0', 'off')", $row ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- starting the atomic counter.
			wp_cache_delete( 'notoptions', 'options' );
		}
		$changed = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = option_value + 1 WHERE option_name = %s", $row ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- an atomic counter has to be one statement.
		if ( ! $changed ) {
			// The row is gone (cleaned up between the two steps): start it again at this hit, never at zero.
			set_transient( $name, 1, $window );
			return 1;
		}
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $row ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- read back what that statement wrote.
	}

	/**
	 * The visitor's address for a limit. The site's own client-IP rule applies (a proxy can be taught through the
	 * `cobble_client_ip` filter). An IPv6 address is cut to its /64, because one visitor usually controls a whole /64
	 * and could otherwise send from billions of "different" addresses.
	 *
	 * @return string
	 */
	public static function ip(): string {
		$ip = function_exists( 'cobble_client_ip' ) ? cobble_client_ip() : '';
		// An IPv4 visitor written the IPv6 way keeps their own address.
		if ( preg_match( '/^::ffff:(\d+\.\d+\.\d+\.\d+)$/i', $ip, $mapped ) ) {
			return $mapped[1];
		}
		if ( str_contains( $ip, ':' ) ) {
			$packed = inet_pton( $ip );
			if ( false !== $packed && 16 === strlen( $packed ) ) {
				return bin2hex( substr( $packed, 0, 8 ) ) . '/64';
			}
		}
		return $ip;
	}

	/**
	 * Address plus signed-in user, for abilities that already need the caller to be authenticated by the MCP Adapter.
	 *
	 * @return string
	 */
	public static function visitor(): string {
		return self::ip() . '|' . get_current_user_id();
	}
}
