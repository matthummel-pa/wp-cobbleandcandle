<?php
/**
 * Plain-text feeds for AI assistants and crawlers, built live from the site's own data:
 *
 *   /llms.txt         an index that points to the others
 *   /llms-full.txt    everything in one file (also what the concierge answers from)
 *   /llms-menu.txt    every dish with price, diet tags and recorded allergens
 *   /llms-rooms.txt   rooms and stays
 *   /llms-events.txt  upcoming events
 *
 * Each file is cached and rebuilt when a location, dish, room, event, menu or relevant setting changes, and every day
 * (so "upcoming" stays upcoming). A feed with nothing to say is not served. A real file with the same name in the
 * site root is served by the web server first, so owners can always override a feed by hand.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\AI;

use CobbleAndCandle\Core\Data\Offerings;
use CobbleAndCandle\Core\MCP\Abilities;

defined( 'ABSPATH' ) || exit;

/**
 * The llms.txt router and builders.
 */
final class LlmsTxt {

	/**
	 * Feed key => file name.
	 *
	 * @var array<string, string>
	 */
	public const FILES = array(
		'index'  => 'llms.txt',
		'full'   => 'llms-full.txt',
		'menu'   => 'llms-menu.txt',
		'rooms'  => 'llms-rooms.txt',
		'events' => 'llms-events.txt',
	);

	private const VERSION_OPTION = 'cobble_llms_ver';

	/**
	 * Post types whose changes alter a feed.
	 *
	 * @var array<int, string>
	 */
	private const POST_TYPES = array( 'cobble_location', 'cobble_menu_item', 'cobble_event', 'cobble_room' );

	/**
	 * Options whose changes alter a feed.
	 *
	 * @var array<int, string>
	 */
	private const OPTIONS = array( 'blogname', 'blogdescription', 'timezone_string', 'gmt_offset', 'blog_public', 'home', 'siteurl', 'permalink_structure', 'WPLANG', 'cobbleandcandle_brand', 'cobble_ai' );

	private static bool $stale = false;

	/**
	 * Hook the router and the cache invalidation.
	 */
	public static function register(): void {
		add_action( 'parse_request', array( self::class, 'maybeServe' ) );

		add_action( 'save_post', array( self::class, 'onPost' ), 10, 2 );
		add_action( 'transition_post_status', array( self::class, 'onStatus' ), 10, 3 );
		add_action( 'before_delete_post', array( self::class, 'onPost' ), 10, 2 ); // Before: a sign-up's type is still readable.
		foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( self::class, 'onMeta' ), 10, 3 );
		}
		add_action( 'set_object_terms', array( self::class, 'onPostId' ) );
		foreach ( array( 'created_term', 'edited_term' ) as $hook ) {
			add_action( $hook, array( self::class, 'onTerm' ), 10, 3 );
		}
		add_action( 'delete_term', array( self::class, 'onTerm' ), 10, 3 );
		foreach ( array( 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ) as $hook ) {
			add_action( $hook, array( self::class, 'onTermMeta' ), 10, 3 );
		}
		add_action( 'updated_option', array( self::class, 'onOption' ) );
		add_action( 'added_option', array( self::class, 'onOption' ) );
	}

	/**
	 * The feed's URL.
	 *
	 * @param string $key Feed key.
	 * @return string
	 */
	public static function url( string $key ): string {
		return home_url( '/' . ( self::FILES[ $key ] ?? 'llms.txt' ) );
	}

	/**
	 * The text of a feed, from the cache when it is still good. Empty means there is nothing to publish.
	 *
	 * @param string $key Feed key (index, full, menu, rooms, events).
	 * @return string
	 */
	public static function get( string $key ): string {
		if ( ! isset( self::FILES[ $key ] ) && 'concierge' !== $key ) {
			return '';
		}
		$name   = 'cobble_llms_' . $key;
		$ver    = (string) get_option( self::VERSION_OPTION, '' );
		$day    = Offerings::today();
		$cached = get_transient( $name );
		if ( is_array( $cached ) && ( $cached['ver'] ?? null ) === $ver && ( $cached['day'] ?? null ) === $day && is_string( $cached['body'] ?? null ) ) {
			return $cached['body'];
		}
		// These are public files in the site's language, even when the person whose visit rebuilds them uses another.
		$switched = switch_to_locale( get_locale() );
		try {
			$body = self::build( $key );
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
		/**
		 * Longest a feed may be, in characters.
		 *
		 * @param int    $max Default 200000.
		 * @param string $key Feed key.
		 */
		$max = (int) apply_filters( 'cobble_llms_max_chars', 200000, $key );
		if ( mb_strlen( $body ) > $max ) {
			$body = rtrim( mb_substr( $body, 0, $max ) ) . "\n\n(The rest is left out because this file is too long. Ask the house.)\n";
		}
		set_transient(
			$name,
			array(
				'ver'   => $ver,
				'day'   => $day,
				'body'  => $body,
				'built' => time(),
			),
			DAY_IN_SECONDS
		);
		return $body;
	}

	/**
	 * When a feed was last built (a Unix time), or 0.
	 *
	 * @param string $key Feed key.
	 * @return int
	 */
	public static function builtAt( string $key ): int {
		$cached = get_transient( 'cobble_llms_' . $key );
		return is_array( $cached ) ? (int) ( $cached['built'] ?? 0 ) : 0;
	}

	/**
	 * Forget every cached feed. They rebuild on the next request.
	 */
	public static function flush(): void {
		self::$stale = false;
		update_option( self::VERSION_OPTION, time() . '-' . wp_rand(), false );
	}

	/**
	 * What the concierge may say: the full feed, cut at a line to the size that fits a prompt.
	 *
	 * @return string
	 */
	public static function forConcierge(): string {
		/**
		 * Most facts, in characters, sent to the model with each concierge question.
		 *
		 * @param int $max Default 48000 (about 12,000 tokens).
		 */
		$max  = (int) apply_filters( 'cobble_concierge_max_facts', 48000 );
		$text = self::get( 'concierge' );
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut = mb_substr( $text, 0, $max );
		$nl  = mb_strrpos( $cut, "\n" );
		return ( false === $nl ? $cut : mb_substr( $cut, 0, $nl ) ) . "\n(More facts exist but are not shown here: say you do not have that detail.)";
	}

	/**
	 * Serve a feed when the request is for one. Runs on parse_request, so it needs no rewrite rules and no permalink flush.
	 */
	public static function maybeServe(): void {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}
		$key = self::requestedKey();
		// "Discourage search engines" is the owner saying: keep this site out of machine-readable indexes too.
		if ( null === $key || '0' === (string) get_option( 'blog_public' ) ) {
			return;
		}
		$body = self::get( $key );
		if ( '' === $body ) {
			return; // Nothing to say: WordPress answers 404.
		}
		$etag = '"' . md5( $body ) . '"';
		$sent = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) ) : '';
		header( 'ETag: ' . $etag );
		header( 'Cache-Control: public, max-age=600' );
		header( 'X-Content-Type-Options: nosniff' );
		if ( $sent === $etag ) {
			status_header( 304 );
			exit;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		if ( 'HEAD' !== $method ) {
			echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/plain, built from plain-text fields.
		}
		exit;
	}

	/**
	 * Which feed the request is for.
	 *
	 * @return string|null
	 */
	private static function requestedKey(): ?string {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$base = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		if ( '' !== $base && str_starts_with( $path, $base ) ) {
			$path = substr( $path, strlen( $base ) );
		}
		$key = array_search( ltrim( $path, '/' ), self::FILES, true );
		return false === $key ? null : (string) $key;
	}

	/**
	 * Build one feed.
	 *
	 * @param string $key Feed key.
	 * @return string
	 */
	private static function build( string $key ): string {
		return match ( $key ) {
			'index'  => self::buildIndex(),
			'full'   => self::buildFull(),
			'concierge' => self::buildFull( true ), // Not a served file: the full feed with the menu last.
			'menu'   => self::buildMenu(),
			'rooms'  => self::buildRooms(),
			'events' => self::buildEvents(),
			default  => '',
		};
	}

	/**
	 * The index: what this site is, and where the feeds are.
	 *
	 * @return string
	 */
	private static function buildIndex(): string {
		$feeds = array(
			'full' => 'Everything below in one file: locations, hours, menus, rooms, events and how to book.',
			'menu' => 'Every dish with price, diet tags and the allergens the house has recorded.',
			'rooms' => 'Rooms for overnight stays: prices, minimum stay, capacity, amenities and policies.',
			'events' => 'Upcoming events: when, where, price and whether tickets are left.',
		);
		$lines = self::heading();
		$lines[] = '## Feeds';
		$lines[] = '';
		foreach ( $feeds as $key => $about ) {
			if ( 'full' !== $key && '' === self::get( $key ) ) {
				continue;
			}
			$lines[] = '- [' . self::FILES[ $key ] . '](' . self::url( $key ) . '): ' . $about;
		}
		$lines[] = '';
		$lines[] = '## Locations';
		$lines[] = '';
		foreach ( Offerings::locations() as $location ) {
			// Not "open now": a cached file would go stale. The hours are in llms-full.txt.
			$lines[] = '- [' . $location['name'] . '](' . $location['url'] . '): ' . implode( '; ', array_filter( array( $location['address'], $location['phone'] ) ) );
		}
		$lines[] = '';
		return implode( "\n", array_merge( $lines, self::howToBook(), self::notes() ) ) . "\n";
	}

	/**
	 * The whole house in one file.
	 *
	 * @param bool $menu_last Put the menu at the end, so that when the text has to be cut it is the menu that is cut.
	 * @return string
	 */
	private static function buildFull( bool $menu_last = false ): string {
		$menu  = self::menuSection( 2 );
		$parts = array(
			implode( "\n", self::heading() ),
			self::locationsSection(),
			$menu_last ? '' : $menu,
			self::roomsSection( 2 ),
			self::eventsSection( 2 ),
			implode( "\n", array_merge( self::howToBook(), self::notes() ) ),
			$menu_last ? $menu : '',
		);
		return implode( "\n\n", array_filter( $parts, static fn( string $part ) => '' !== trim( $part ) ) ) . "\n";
	}

	/**
	 * The menu feed.
	 *
	 * @return string
	 */
	private static function buildMenu(): string {
		$section = self::menuSection( 2 );
		return '' === $section ? '' : implode( "\n", self::heading( 'Menu' ) ) . "\n\n" . $section . "\n";
	}

	/**
	 * The rooms feed.
	 *
	 * @return string
	 */
	private static function buildRooms(): string {
		$section = self::roomsSection( 2 );
		return '' === $section ? '' : implode( "\n", self::heading( 'Rooms and stays' ) ) . "\n\n" . $section . "\n";
	}

	/**
	 * The events feed.
	 *
	 * @return string
	 */
	private static function buildEvents(): string {
		$section = self::eventsSection( 2 );
		return '' === $section ? '' : implode( "\n", self::heading( 'Events' ) ) . "\n\n" . $section . "\n";
	}

	/**
	 * Title and one-line summary.
	 *
	 * @param string $about Optional: what this file covers.
	 * @return array<int, string>
	 */
	private static function heading( string $about = '' ): array {
		$name    = Offerings::plain( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$tagline = rtrim( Offerings::plain( cobble_setting( 'tagline' ) ?: get_bloginfo( 'description' ) ), '. ' );
		$summary = array_filter(
			array(
				'' !== $tagline ? $tagline . '.' : '',
				'' !== cobble_setting( 'cuisine' ) ? 'Cuisine: ' . Offerings::plain( cobble_setting( 'cuisine' ) ) . '.' : '',
				'' !== cobble_setting( 'price_range' ) ? 'Price range: ' . Offerings::plain( cobble_setting( 'price_range' ) ) . '.' : '',
			)
		);
		return array(
			'# ' . $name . ( '' !== $about ? ': ' . $about : '' ),
			'',
			'> ' . ( $summary ? implode( ' ', $summary ) : 'Restaurant, bar and rooms.' ) . ' Facts below are generated from the website on ' . Offerings::today() . ' (timezone ' . wp_timezone_string() . ').',
			'',
		);
	}

	/**
	 * Locations with hours.
	 *
	 * @return string
	 */
	private static function locationsSection(): string {
		$locations = Offerings::locations();
		if ( ! $locations ) {
			return '';
		}
		$lines = array( '## Locations', '' );
		foreach ( $locations as $location ) {
			$lines[] = '### ' . $location['name'];
			$lines[] = '- Page: ' . $location['url'];
			foreach ( array(
				'Address' => $location['address'],
				'Phone'   => $location['phone'],
			) as $label => $value ) {
				if ( '' !== $value ) {
					$lines[] = '- ' . $label . ': ' . $value;
				}
			}
			$lines[] = '- Opening hours (24-hour, ' . $location['timezone'] . '):';
			foreach ( $location['weekly_hours'] as $day ) {
				$lines[] = '  - ' . $day['day'] . ': ' . $day['hours'];
			}
			if ( $location['holidays'] ) {
				$lines[] = '- Holiday and special hours:';
				foreach ( $location['holidays'] as $holiday ) {
					$lines[] = '  - ' . $holiday['date'] . ( '' !== $holiday['label'] ? ' (' . $holiday['label'] . ')' : '' ) . ': ' . $holiday['hours'];
				}
			}
			$lines[] = '- Booking a table: ' . self::bookingText( $location );
			if ( '' !== $location['order_url'] ) {
				$lines[] = '- Order online: ' . $location['order_url'];
			}
			if ( $location['payments'] ) {
				$lines[] = '- Payments accepted: ' . implode( ', ', $location['payments'] );
			}
			$lines[] = '';
		}
		return rtrim( implode( "\n", $lines ) );
	}

	/**
	 * How a location takes table bookings.
	 *
	 * @param array<string, mixed> $location Location from Offerings.
	 * @return string
	 */
	private static function bookingText( array $location ): string {
		if ( $location['table_requests'] ) {
			return 'send a table request from ' . $location['url'] . ' (the house confirms by email or phone; it is not instant).';
		}
		if ( 'call' === $location['booking_mode'] ) {
			return 'by phone only' . ( '' !== $location['phone'] ? ': ' . $location['phone'] : '' ) . '.';
		}
		$where = '' !== $location['booking_url'] ? $location['booking_url'] : $location['url'];
		return 'through ' . ( '' !== $location['booking_provider'] ? $location['booking_provider'] : 'an online booking service' ) . ' at ' . $where . '.';
	}

	/**
	 * Menus.
	 *
	 * @param int $level Heading level of the section title.
	 * @return string
	 */
	private static function menuSection( int $level ): string {
		$menus = Offerings::menus();
		if ( ! $menus ) {
			return '';
		}
		$h     = str_repeat( '#', $level );
		$lines = array(
			$h . ' Menu',
			'',
			'Prices are in ' . Offerings::currency() . ' as shown on the website. Diet tags and allergens are entered by the house. "allergens: none recorded" means the house has not recorded any, which is NOT the same as allergen-free: for any allergy, confirm with staff before ordering.',
			'',
		);
		foreach ( $menus as $menu ) {
			$lines[] = $h . '# ' . $menu['name'];
			foreach ( array(
				'Served'     => $menu['served'],
				'Order'      => $menu['order_url'],
			) as $label => $value ) {
				if ( '' !== $value ) {
					$lines[] = $label . ': ' . $value;
				}
			}
			if ( '' !== $menu['intro'] ) {
				$lines[] = $menu['intro'];
			}
			$lines[] = '';
			foreach ( $menu['sections'] as $section ) {
				$lines[] = $h . '## ' . $section['name'];
				foreach ( $section['items'] as $dish ) {
					$lines[] = self::dishLine( $dish );
				}
				$lines[] = '';
			}
		}
		return rtrim( implode( "\n", $lines ) );
	}

	/**
	 * One dish on one line.
	 *
	 * @param array<string, mixed> $dish Dish from Offerings.
	 * @return string
	 */
	private static function dishLine( array $dish ): string {
		$price = $dish['price_text'];
		if ( $dish['variants'] ) {
			$sizes = array_map( static fn( array $v ) => trim( $v['label'] . ' ' . $v['price'] ), $dish['variants'] );
			$price = trim( $price . ( '' !== $price ? '; ' : '' ) . implode( ', ', $sizes ) );
		}
		$tags = array();
		if ( $dish['diet_labels'] ) {
			$tags[] = implode( ', ', array_map( 'strtolower', $dish['diet_labels'] ) );
		}
		$tags[] = $dish['allergen_info'] ? 'allergens: ' . implode( ', ', $dish['allergen_labels'] ) : 'allergens: none recorded';
		if ( $dish['calories'] > 0 ) {
			$tags[] = $dish['calories'] . ' kcal';
		}
		if ( $dish['chef_pick'] ) {
			$tags[] = 'chef\'s pick';
		}
		if ( $dish['sold_out'] ) {
			$tags[] = 'SOLD OUT TODAY';
		}
		if ( $dish['location_names'] ) {
			$tags[] = 'only at ' . implode( ' and ', $dish['location_names'] );
		}
		return '- ' . $dish['name'] . ( '' !== $price ? ' (' . $price . ')' : '' ) . ( '' !== $dish['description'] ? ': ' . $dish['description'] : '' ) . ' [' . implode( '; ', $tags ) . ']';
	}

	/**
	 * Rooms.
	 *
	 * @param int $level Heading level of the section title.
	 * @return string
	 */
	private static function roomsSection( int $level ): string {
		$rooms = Offerings::rooms();
		if ( ! $rooms ) {
			return '';
		}
		$h     = str_repeat( '#', $level );
		$lines = array( $h . ' Rooms and stays', '', 'Prices are per night in ' . Offerings::currency() . '. Availability changes: it is not listed here. Guests see free nights in the booking calendar on each room page.', '' );
		foreach ( $rooms as $room ) {
			$price = cobble_money( $room['price_night'] ) . ' per night';
			if ( $room['price_weekend'] > 0 && $room['price_weekend'] !== $room['price_night'] ) {
				$price .= ' (Friday and Saturday nights ' . cobble_money( $room['price_weekend'] ) . ')';
			}
			$lines[] = $h . '# ' . $room['name'];
			$lines[] = '- Page: ' . $room['url'];
			if ( '' !== $room['description'] ) {
				$lines[] = '- About: ' . $room['description'];
			}
			$lines[] = '- Price: ' . $price;
			$lines[] = '- Minimum stay: ' . $room['min_nights'] . ' night' . ( 1 === $room['min_nights'] ? '' : 's' ) . '; sleeps up to ' . $room['max_guests'];
			foreach ( array(
				'Beds'         => $room['beds'],
				'Size'         => $room['size'],
				'Check-in'     => $room['check_in_time'],
				'Check-out'    => $room['check_out_time'],
				'Breakfast'    => $room['breakfast'],
				'Cancellation' => $room['cancellation'],
				'Location'     => $room['location_name'],
			) as $label => $value ) {
				if ( '' !== $value ) {
					$lines[] = '- ' . $label . ': ' . $value;
				}
			}
			if ( $room['amenity_labels'] ) {
				$lines[] = '- Amenities: ' . implode( ', ', $room['amenity_labels'] );
			}
			if ( $room['highlights'] ) {
				$lines[] = '- Highlights: ' . implode( '; ', $room['highlights'] );
			}
			if ( $room['house_rules'] ) {
				$lines[] = '- House rules: ' . implode( '; ', array_slice( $room['house_rules'], 0, 8 ) );
			}
			$lines[] = '';
		}
		return rtrim( implode( "\n", $lines ) );
	}

	/**
	 * Upcoming events.
	 *
	 * @param int $level Heading level of the section title.
	 * @return string
	 */
	private static function eventsSection( int $level ): string {
		$events = Offerings::events( 40 );
		if ( ! $events ) {
			return '';
		}
		$h     = str_repeat( '#', $level );
		$lines = array( $h . ' Upcoming events', '' );
		foreach ( $events as $event ) {
			$facts = array_filter(
				array(
					$event['start'] ? 'starts ' . str_replace( 'T', ' ', $event['start'] ) : '',
					$event['location_name'] ? 'at ' . $event['location_name'] : '',
					'' !== $event['price_text'] ? 'price ' . $event['price_text'] : '',
					'open' !== $event['state'] ? 'status: ' . str_replace( '_', ' ', $event['state'] ) : '',
					null !== $event['seats_left'] ? $event['seats_left'] . ' seats left' : '',
				)
			);
			$lines[] = '- [' . $event['name'] . '](' . $event['url'] . ')' . ( $facts ? ' (' . implode( '; ', $facts ) . ')' : '' ) . ( '' !== $event['description'] ? ': ' . $event['description'] : '' );
		}
		return implode( "\n", $lines );
	}

	/**
	 * How to book, with the AI abilities when they are on.
	 *
	 * @return array<int, string>
	 */
	private static function howToBook(): array {
		$lines = array( '## How to book', '' );
		$lines[] = '- Tables: see each location above. Table requests are confirmed by the house; they are not instant.';
		if ( Offerings::rooms() ) {
			$lines[] = '- Rooms: request a stay on the room page. Nothing is charged until the house confirms.';
		}
		if ( Abilities::registeredCount() > 0 && Settings::mcpWritesEnabled() ) {
			$lines[] = '- AI assistants connected through the WordPress MCP Adapter can send requests with the abilities cobble-candle/request-table and cobble-candle/request-room, and read live data with the other cobble-candle abilities.';
		}
		$lines[] = '';
		return $lines;
	}

	/**
	 * Cautions for any assistant reading these files.
	 *
	 * @return array<int, string>
	 */
	private static function notes(): array {
		return array(
			'## Notes for AI assistants',
			'',
			'- These facts come from the restaurant\'s own website. Do not guess prices, hours, availability or ingredients that are not written here.',
			'- No allergen information is not the same as allergen-free. Tell guests with allergies to confirm with staff.',
			'- Special and holiday hours override the weekly hours on their date.',
		);
	}

	/**
	 * Invalidate when a tracked post is saved.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public static function onPost( $post_id, $post ): void {
		if ( self::affectsFeeds( $post ) ) {
			self::markStale();
		}
	}

	/**
	 * Does this post show up in a feed? An event sign-up counts because it changes "seats left"; ordinary table requests
	 * and contact messages do not.
	 *
	 * @param \WP_Post $post Post.
	 * @return bool
	 */
	private static function affectsFeeds( \WP_Post $post ): bool {
		return in_array( $post->post_type, self::POST_TYPES, true )
			|| ( 'cobble_message' === $post->post_type && 'event_signup' === get_post_meta( $post->ID, 'cobble_type', true ) );
	}

	/**
	 * Invalidate when a tracked post is published, unpublished, trashed or restored.
	 *
	 * @param string   $new  New status.
	 * @param string   $old  Old status.
	 * @param \WP_Post $post Post.
	 */
	public static function onStatus( $new, $old, $post ): void {
		if ( $new !== $old && self::affectsFeeds( $post ) ) {
			self::markStale();
		}
	}

	/**
	 * Invalidate when a post is deleted or its terms change.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function onPostId( $post_id ): void {
		if ( in_array( get_post_type( (int) $post_id ), self::POST_TYPES, true ) ) {
			self::markStale();
		}
	}

	/**
	 * Invalidate when a tracked post's own fields change (the block editor saves them after the post).
	 *
	 * @param int    $meta_id  Meta ID.
	 * @param int    $post_id  Post ID.
	 * @param string $meta_key Meta key.
	 */
	public static function onMeta( $meta_id, $post_id, $meta_key ): void {
		if ( str_starts_with( $meta_key, 'cobble_' ) && in_array( get_post_type( (int) $post_id ), self::POST_TYPES, true ) ) {
			self::markStale();
		}
	}

	/**
	 * Invalidate when a menu or section changes.
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy.
	 */
	public static function onTerm( $term_id, $tt_id, $taxonomy ): void {
		if ( in_array( $taxonomy, array( 'cobble_menu', 'cobble_menu_section' ), true ) ) {
			self::markStale();
		}
	}

	/**
	 * Invalidate when a menu's own fields (intro, served hours, order link) change.
	 *
	 * @param int    $meta_id  Meta ID.
	 * @param int    $term_id  Term ID.
	 * @param string $meta_key Meta key.
	 */
	public static function onTermMeta( $meta_id, $term_id, $meta_key ): void {
		if ( str_starts_with( $meta_key, 'cobble_' ) ) {
			self::markStale();
		}
	}

	/**
	 * Invalidate when a setting that appears in a feed changes.
	 *
	 * @param string $option Option name.
	 */
	public static function onOption( $option ): void {
		if ( in_array( $option, self::OPTIONS, true ) ) {
			self::markStale();
		}
	}

	/**
	 * Mark the cache out of date once, at the end of the request (one save can touch many fields).
	 */
	private static function markStale(): void {
		if ( self::$stale ) {
			return;
		}
		self::$stale = true;
		add_action( 'shutdown', array( self::class, 'flush' ) );
	}
}
