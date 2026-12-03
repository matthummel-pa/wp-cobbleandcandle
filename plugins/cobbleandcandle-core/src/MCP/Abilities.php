<?php
/**
 * Registers this house's abilities with the WordPress Abilities API (WordPress 6.9+) and marks each one public
 * for the MCP Adapter (meta.mcp.public). Before 6.9 the hooks never fire and nothing happens.
 *
 * Five read-only abilities share the public data, one searches across it, and two (write) send a table or room
 * request. Names are cobble-candle/<ability>.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\MCP;

defined( 'ABSPATH' ) || exit;

/**
 * Ability definitions.
 */
final class Abilities {

	public const CATEGORY = 'cobble-candle';

	/**
	 * Every ability this plugin registers.
	 *
	 * @var array<int, string>
	 */
	public const NAMES = array(
		'cobble-candle/get-locations',
		'cobble-candle/get-hours',
		'cobble-candle/get-menu',
		'cobble-candle/get-rooms',
		'cobble-candle/get-events',
		'cobble-candle/search-offerings',
		'cobble-candle/request-table',
		'cobble-candle/request-room',
	);

	/**
	 * Hook the registration. The Abilities API fires these only on WordPress 6.9 and newer.
	 */
	public static function register(): void {
		add_action( 'wp_abilities_api_categories_init', array( self::class, 'registerCategory' ) );
		add_action( 'wp_abilities_api_init', array( self::class, 'registerAbilities' ) );
	}

	/**
	 * The category the abilities sit in.
	 */
	public static function registerCategory(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Restaurant and rooms', 'cobbleandcandle-core' ),
				'description' => __( 'Locations, opening hours, menus, rooms and events, and table and room requests.', 'cobbleandcandle-core' ),
			)
		);
	}

	/**
	 * Register every ability.
	 */
	public static function registerAbilities(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		foreach ( self::definitions() as $name => $args ) {
			wp_register_ability( $name, $args );
		}
	}

	/**
	 * How many of this plugin's abilities are registered right now.
	 *
	 * @return int
	 */
	public static function registeredCount(): int {
		if ( ! function_exists( 'wp_has_ability' ) ) {
			return 0;
		}
		$count = 0;
		foreach ( self::NAMES as $name ) {
			if ( wp_has_ability( $name ) ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Arguments for each wp_register_ability() call.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function definitions(): array {
		$date    = array(
			'type'    => 'string',
			'pattern' => '^\d{4}-\d{2}-\d{2}$',
		);
		$str     = array( 'type' => 'string' );
		$int     = array( 'type' => 'integer' );
		$bool    = array( 'type' => 'boolean' );
		$strings = array(
			'type'  => 'array',
			'items' => $str,
		);

		$read  = self::meta( true );
		$write = self::meta( false );
		// Writes are for the MCP Adapter, which authenticates its callers. Over plain REST (wp-abilities/v1) anyone could post to them with no page load.
		$write['show_in_rest'] = false;
		$open  = array( 'default' => array() ); // Lets an assistant call a no-argument ability without sending {}.

		$hours_row = array(
			'type'       => 'object',
			'properties' => array(
				'day'   => $str,
				'hours' => $str,
			),
		);
		$location  = array(
			'type'       => 'object',
			'required'   => array( 'id', 'name' ),
			'properties' => array(
				'id'               => $int,
				'name'             => $str,
				'url'              => $str,
				'address'          => $str,
				'phone'            => $str,
				'status'           => $str,
				'timezone'         => $str,
				'weekly_hours'     => array(
					'type'  => 'array',
					'items' => $hours_row,
				),
				'holidays'         => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'date'  => $str,
							'label' => $str,
							'hours' => $str,
						),
					),
				),
				'booking_mode'     => $str,
				'booking_url'      => $str,
				'booking_provider' => $str,
				'table_requests'   => $bool,
				'order_url'        => $str,
				'payments'         => $strings,
			),
		);
		$dish      = array(
			'type'       => 'object',
			'required'   => array( 'id', 'name' ),
			'properties' => array(
				'id'              => $int,
				'name'            => $str,
				'description'     => $str,
				'menu'            => $str,
				'section'         => $str,
				'price_text'      => $str,
				'price_from'      => array( 'type' => array( 'number', 'null' ) ),
				'variants'        => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'properties' => array(
							'label' => $str,
							'price' => $str,
						),
					),
				),
				'diet'            => $strings,
				'diet_labels'     => $strings,
				'allergens'       => $strings,
				'allergen_labels' => $strings,
				'allergen_info'   => $bool,
				'calories'        => $int,
				'sold_out'        => $bool,
				'flag'            => $str,
				'chef_pick'       => $bool,
				'location_names'  => $strings,
			),
		);
		$room      = array(
			'type'       => 'object',
			'required'   => array( 'id', 'name' ),
			'properties' => array(
				'id'             => $int,
				'name'           => $str,
				'url'            => $str,
				'description'    => $str,
				'price_night'    => array( 'type' => 'number' ),
				'price_weekend'  => array( 'type' => 'number' ),
				'currency'       => $str,
				'min_nights'     => $int,
				'max_guests'     => $int,
				'beds'           => $str,
				'size'           => $str,
				'amenities'      => $strings,
				'amenity_labels' => $strings,
				'check_in_time'  => $str,
				'check_out_time' => $str,
				'breakfast'      => $str,
				'cancellation'   => $str,
				'house_rules'    => $strings,
				'highlights'     => $strings,
				'location_name'  => $str,
				'available'      => $bool,
				'stay'           => array(
					'type'       => 'object',
					'properties' => array(
						'check_in'  => $str,
						'check_out' => $str,
						'nights'    => $int,
						'problem'   => $str,
						'total'     => array( 'type' => 'number' ),
					),
				),
			),
		);
		$event     = array(
			'type'       => 'object',
			'required'   => array( 'id', 'name' ),
			'properties' => array(
				'id'            => $int,
				'name'          => $str,
				'url'           => $str,
				'description'   => $str,
				'start'         => $str,
				'end'           => $str,
				'date'          => $str,
				'end_date'      => $str,
				'price_text'    => $str,
				'location_id'   => $int,
				'location_name' => $str,
				'status'        => $str,
				'state'         => $str,
				'seats_left'    => array( 'type' => array( 'integer', 'null' ) ),
				'signup'        => $bool,
				'booking_url'   => $str,
				'host'          => $str,
				'age'           => $str,
				'doors'         => $str,
				'kind'          => $str,
			),
		);

		$ref_note = __( 'This is a request, not a confirmed booking: the house confirms it by email or phone. Never tell the guest it is confirmed.', 'cobbleandcandle-core' );

		return array(
			'cobble-candle/get-locations'   => array(
				'label'               => __( 'Get locations', 'cobbleandcandle-core' ),
				'description'         => __( 'Lists the restaurant’s locations with address, phone, whether it is open now, weekly opening hours, upcoming holiday hours, and how guests book a table (this site’s form, or another booking service).', 'cobbleandcandle-core' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array_merge(
					array(
						'type'                 => 'object',
						'additionalProperties' => false, // No "properties" key: an empty PHP array would be published as [].
					),
					$open
				),
				'output_schema'       => array(
					'type'       => 'object',
					'required'   => array( 'locations' ),
					'properties' => array(
						'locations' => array(
							'type'  => 'array',
							'items' => $location,
						),
					),
				),
				'execute_callback'    => array( Handlers::class, 'getLocations' ),
				'permission_callback' => array( Handlers::class, 'allowRead' ),
				'meta'                => $read,
			),
			'cobble-candle/get-hours'       => array(
				'label'               => __( 'Get opening hours', 'cobbleandcandle-core' ),
				'description'         => __( 'Opening hours for one location over 1 to 14 days from a date (default today), with holiday overrides and, for each day, the times a table can be requested. Times are 24-hour in the location’s timezone.', 'cobbleandcandle-core' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'required'             => array( 'location_id' ),
					'additionalProperties' => false,
					'properties'           => array(
						'location_id' => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'date'        => $date,
						'days'        => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 14,
							'default' => 1,
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'required'   => array( 'location_id', 'days' ),
					'properties' => array(
						'location_id' => $int,
						'location'    => $str,
						'timezone'    => $str,
						'status_now'  => $str,
						'days'        => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'date'          => $str,
									'weekday'       => $str,
									'closed'        => $bool,
									'hours'         => $str,
									'holiday'       => $str,
									'first_seating' => $str,
									'last_seating'  => $str,
									'slots'         => $strings,
								),
							),
						),
					),
				),
				'execute_callback'    => array( Handlers::class, 'getHours' ),
				'permission_callback' => array( Handlers::class, 'allowRead' ),
				'meta'                => $read,
			),
			'cobble-candle/get-menu'        => array(
				'label'               => __( 'Get menu', 'cobbleandcandle-core' ),
				'description'         => __( 'The menus with sections and dishes: description, price and sizes, diet tags (v vegetarian, vg vegan, gf gluten-free), allergens the house has recorded, calories and whether a dish is sold out today. A dish with no allergen information is NOT allergen-free.', 'cobbleandcandle-core' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'default'              => array(),
					'properties'           => array(
						'location_id'      => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'menu'             => array( 'type' => 'string' ),
						'include_sold_out' => array(
							'type'    => 'boolean',
							'default' => true,
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'required'   => array( 'menus' ),
					'properties' => array(
						'currency' => $str,
						'notes'    => $str,
						'menus'    => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'name'      => $str,
									'intro'     => $str,
									'served'    => $str,
									'order_url' => $str,
									'sections'  => array(
										'type'  => 'array',
										'items' => array(
											'type'       => 'object',
											'properties' => array(
												'name'  => $str,
												'items' => array(
													'type'  => 'array',
													'items' => $dish,
												),
											),
										),
									),
								),
							),
						),
					),
				),
				'execute_callback'    => array( Handlers::class, 'getMenu' ),
				'permission_callback' => array( Handlers::class, 'allowRead' ),
				'meta'                => $read,
			),
			'cobble-candle/get-rooms'       => array(
				'label'               => __( 'Get rooms', 'cobbleandcandle-core' ),
				'description'         => __( 'The rooms for an overnight stay: nightly and weekend price, minimum nights, maximum guests, beds, amenities, check-in and check-out, cancellation and house rules. Send check_in and check_out to also get availability and a total for those dates.', 'cobbleandcandle-core' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'default'              => array(),
					'properties'           => array(
						'check_in'  => $date,
						'check_out' => $date,
						'guests'    => array(
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'required'   => array( 'rooms' ),
					'properties' => array(
						'currency' => $str,
						'rooms'    => array(
							'type'  => 'array',
							'items' => $room,
						),
					),
				),
				'execute_callback'    => array( Handlers::class, 'getRooms' ),
				'permission_callback' => array( Handlers::class, 'allowRead' ),
				'meta'                => $read,
			),
			'cobble-candle/get-events'      => array(
				'label'               => __( 'Get events', 'cobbleandcandle-core' ),
				'description'         => __( 'Upcoming events (tastings, live music, dinners): when, where, price, whether it is sold out, cancelled or postponed, seats left, and the ticket link.', 'cobbleandcandle-core' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'default'              => array(),
					'properties'           => array(
						'from'        => $date,
						'limit'       => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 50,
							'default' => 20,
						),
						'location_id' => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'required'   => array( 'events' ),
					'properties' => array(
						'events' => array(
							'type'  => 'array',
							'items' => $event,
						),
					),
				),
				'execute_callback'    => array( Handlers::class, 'getEvents' ),
				'permission_callback' => array( Handlers::class, 'allowRead' ),
				'meta'                => $read,
			),
			'cobble-candle/search-offerings' => array(
				'label'               => __( 'Search dishes, rooms and events', 'cobbleandcandle-core' ),
				'description'         => __( 'Answers questions that mix limits, such as "vegan starters under $12 without nuts", "a room for two with a fireplace on 14 March" or "free events on Saturday". Every filter is optional and they combine. A diet or allergen filter returns dishes only; amenities return rooms only; guests returns rooms and events with enough space. Allergen filters only keep dishes where the house recorded allergen information.', 'cobbleandcandle-core' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'default'              => array(),
					'properties'           => array(
						'type'                      => array(
							'type' => 'string',
							'enum' => array( 'menu', 'room', 'event' ),
						),
						'query'                     => array(
							'type'      => 'string',
							'maxLength' => 100,
						),
						'max_price'                 => array(
							'type'    => 'number',
							'minimum' => 0,
						),
						'exclude_allergens'         => array(
							'type'        => 'array',
							'items'       => $str,
							'description' => 'Allergens the dish must not contain, e.g. milk, eggs, fish, shellfish, tree nuts, peanuts, wheat, soy, sesame.',
						),
						'include_unknown_allergens' => array(
							'type'        => 'boolean',
							'description' => 'Also return dishes with no recorded allergen information (default false).',
						),
						'diet'                      => array(
							'type'        => 'array',
							'items'       => $str,
							'description' => 'Every tag must match: vegetarian, vegan, gluten-free, spicy.',
						),
						'date'                      => array_merge( $date, array( 'description' => 'Events on this date; rooms free that night.' ) ),
						'amenities'                 => array(
							'type'        => 'array',
							'items'       => $str,
							'description' => 'Room amenities that must all be present, e.g. wifi, fireplace.',
						),
						'guests'                    => array(
							'type'        => 'integer',
							'minimum'     => 1,
							'maximum'     => 20,
							'description' => 'People to seat or sleep: rooms that sleep this many, events with this many seats left.',
						),
						'location_id'               => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'limit'                     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 25,
							'default' => 10,
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'required'   => array( 'total', 'results' ),
					'properties' => array(
						'total'    => $int,
						'returned' => $int,
						'notes'    => $strings,
						'results'  => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'required'   => array( 'type', 'id', 'name' ),
								'properties' => array(
									'type'        => array(
										'type' => 'string',
										'enum' => array( 'menu', 'room', 'event' ),
									),
									'id'          => $int,
									'name'        => $str,
									'description' => $str,
									'url'         => $str,
									'price_text'  => $str,
								),
							),
						),
					),
				),
				'execute_callback'    => array( Handlers::class, 'search' ),
				'permission_callback' => array( Handlers::class, 'allowRead' ),
				'meta'                => $read,
			),
			'cobble-candle/request-table'   => array(
				'label'               => __( 'Request a table', 'cobbleandcandle-core' ),
				'description'         => __( 'Sends a table request for a guest. It is checked against the location’s opening and holiday hours and booking times, then arrives as a pending request the house confirms by email or phone. Needs the guest’s real name, email and phone, so ask the guest first. Returns a reference number. ', 'cobbleandcandle-core' ) . $ref_note,
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'location_id', 'date', 'time', 'party_size', 'guest_name', 'email', 'phone' ),
					'properties'           => array(
						'location_id'   => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'date'          => $date,
						'time'          => array(
							'type'        => 'string',
							'pattern'     => '^([01]\d|2[0-3]):[0-5]\d$',
							'description' => '24-hour HH:MM in the location’s timezone.',
						),
						'party_size'    => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 8,
						),
						'guest_name'    => array(
							'type'      => 'string',
							'minLength' => 1,
							'maxLength' => 200,
						),
						'email'         => array(
							'type'      => 'string',
							'format'    => 'email',
							'maxLength' => 254,
						),
						'phone'         => array(
							'type'      => 'string',
							'minLength' => 3,
							'maxLength' => 40,
						),
						'dietary_notes' => array(
							'type'      => 'string',
							'maxLength' => 1000,
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'required'   => array( 'reference', 'status' ),
					'properties' => array(
						'reference'   => $str,
						'status'      => array(
							'type' => 'string',
							'enum' => array( 'pending' ),
						),
						'location_id' => $int,
						'location'    => $str,
						'date'        => $str,
						'time'        => $str,
						'party_size'  => $int,
						'message'     => $str,
					),
				),
				'execute_callback'    => array( Handlers::class, 'requestTable' ),
				'permission_callback' => array( Handlers::class, 'allowWrite' ),
				'meta'                => $write,
			),
			'cobble-candle/request-room'    => array(
				'label'               => __( 'Request a room', 'cobbleandcandle-core' ),
				'description'         => __( 'Sends an overnight stay request for a guest. It checks the minimum stay, the guest limit and the room calendar, works out the total (weekend nights use the weekend price), and creates a pending request. Nothing is charged. Needs the guest’s real name and email, so ask the guest first. Returns a reference number and the quoted total. ', 'cobbleandcandle-core' ) . $ref_note,
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'room_id', 'check_in', 'check_out', 'guests', 'guest_name', 'email' ),
					'properties'           => array(
						'room_id'    => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'check_in'   => $date,
						'check_out'  => $date,
						'guests'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 20,
						),
						'guest_name' => array(
							'type'      => 'string',
							'minLength' => 1,
							'maxLength' => 200,
						),
						'email'      => array(
							'type'      => 'string',
							'format'    => 'email',
							'maxLength' => 254,
						),
						'phone'      => array(
							'type'      => 'string',
							'maxLength' => 40,
						),
						'notes'      => array(
							'type'      => 'string',
							'maxLength' => 4000,
						),
					),
				),
				'output_schema'       => array(
					'type'       => 'object',
					'required'   => array( 'reference', 'status', 'total' ),
					'properties' => array(
						'reference'  => $str,
						'status'     => array(
							'type' => 'string',
							'enum' => array( 'pending' ),
						),
						'room_id'    => $int,
						'room'       => $str,
						'check_in'   => $str,
						'check_out'  => $str,
						'nights'     => $int,
						'guests'     => $int,
						'currency'   => $str,
						'total'      => array( 'type' => 'number' ),
						'total_text' => $str,
						'message'    => $str,
						'breakdown'  => array(
							'type'  => 'array',
							'items' => array(
								'type'       => 'object',
								'properties' => array(
									'night' => $str,
									'price' => array( 'type' => 'number' ),
								),
							),
						),
					),
				),
				'execute_callback'    => array( Handlers::class, 'requestRoom' ),
				'permission_callback' => array( Handlers::class, 'allowWrite' ),
				'meta'                => $write,
			),
		);
	}

	/**
	 * Ability meta: public for the MCP Adapter, exposed over REST, and honest about whether it changes anything.
	 *
	 * @param bool $readonly True for abilities that only read.
	 * @return array<string, mixed>
	 */
	private static function meta( bool $readonly ): array {
		return array(
			'show_in_rest' => true,
			'annotations'  => array(
				'readonly'    => $readonly,
				'destructive' => false,
				'idempotent'  => $readonly,
			),
			'mcp'          => array(
				'public' => true,
			),
		);
	}
}
