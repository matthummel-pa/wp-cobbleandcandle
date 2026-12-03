<?php
/**
 * Adds three abilities to the ones in includes/ai.php: a search across dishes, rooms and events, and two that send a
 * table or room request. They share that module's category and its "Assistant tools" switch, and are marked public
 * for the MCP Adapter. Names are cobble-candle/<ability>.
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

	public const CATEGORY = 'cobbleandcandle';

	/**
	 * The abilities this class adds.
	 *
	 * @var array<int, string>
	 */
	public const NAMES = array(
		'cobble-candle/search-offerings',
		'cobble-candle/request-table',
		'cobble-candle/request-room',
	);

	/**
	 * Hook into the list includes/ai.php registers.
	 */
	public static function register(): void {
		add_filter( 'cobble_ai_abilities', array( self::class, 'add' ) );
	}

	/**
	 * Add these abilities to the list.
	 *
	 * @param array<string, array<string, mixed>> $abilities Abilities so far.
	 * @return array<string, array<string, mixed>>
	 */
	public static function add( $abilities ): array {
		return array_merge( (array) $abilities, self::definitions() );
	}

	/**
	 * How many of these abilities are registered right now.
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
		$date = array(
			'type'    => 'string',
			'pattern' => '^\d{4}-\d{2}-\d{2}$',
		);
		$str  = array( 'type' => 'string' );
		$int  = array( 'type' => 'integer' );

		$strings = array(
			'type'  => 'array',
			'items' => $str,
		);
		$slug    = array(
			'type'        => 'string',
			'maxLength'   => 200,
			'description' => 'A location slug from cobbleandcandle/get-venue-info.',
		);

		$read  = self::meta( true );
		$write = self::meta( false );
		// Writes are for the MCP Adapter, which authenticates its callers. Over plain REST (wp-abilities/v1) anyone could post to them with no page load.
		$write['show_in_rest'] = false;

		$ref_note = __( 'This is a request, not a confirmed booking: the house confirms it by email or phone. Never tell the guest it is confirmed.', 'cobbleandcandle-core' );

		return array(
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
						'location'                  => $slug,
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
				'description'         => __( 'Sends a table request for a guest. It is checked against the location’s opening and holiday hours and booking times (if the time cannot be taken, the error lists the times that can), then arrives as a pending request the house confirms by email or phone. Needs the guest’s real name, email and phone, so ask the guest first. Returns a reference number. ', 'cobbleandcandle-core' ) . $ref_note,
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'additionalProperties' => false,
					'required'             => array( 'location', 'date', 'time', 'party_size', 'guest_name', 'email', 'phone' ),
					'properties'           => array(
						'location'      => $slug,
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
						'location'      => $str,
						'location_name' => $str,
						'date'          => $str,
						'time'          => $str,
						'party_size'    => $int,
						'message'       => $str,
					),
				),
				'execute_callback'    => array( Handlers::class, 'requestTable' ),
				'permission_callback' => array( Handlers::class, 'allowWrite' ),
				'meta'                => $write,
			),
			'cobble-candle/request-room'    => array(
				'label'               => __( 'Request a room', 'cobbleandcandle-core' ),
				'description'         => __( 'Sends an overnight stay request for a guest, using a room id from cobbleandcandle/get-rooms. It checks the minimum stay, the guest limit and the room calendar, works out the total (weekend nights use the weekend price), and creates a pending request. Nothing is charged. Needs the guest’s real name and email, so ask the guest first. Returns a reference number and the quoted total. ', 'cobbleandcandle-core' ) . $ref_note,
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
			'public'       => true,
			'annotations'  => array(
				'readonly'    => $readonly,
				'destructive' => false,
				'idempotent'  => $readonly,
			),
			'mcp'          => array(
				'public' => true,
				'type'   => 'tool',
			),
		);
	}
}
