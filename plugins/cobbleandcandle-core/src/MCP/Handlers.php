<?php
/**
 * What each ability does. Read abilities share the house's public data (Data\Offerings). The two write abilities
 * check the same rules as the booking forms, then call the same functions the forms call, so a request that comes
 * from an AI assistant arrives as the same pending request in the same place.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\MCP;

use CobbleAndCandle\Core\AI\Settings;
use CobbleAndCandle\Core\Data\Offerings;
use CobbleAndCandle\Core\Support\RateLimiter;

defined( 'ABSPATH' ) || exit;

/**
 * Ability callbacks.
 */
final class Handlers {

	/**
	 * Read abilities expose only what the public site already shows.
	 *
	 * @return bool
	 */
	public static function allowRead(): bool {
		return true;
	}

	/**
	 * Write abilities need the owner's switch (Settings → Theme Settings → Brand → AI).
	 *
	 * @return bool|\WP_Error
	 */
	public static function allowWrite(): bool|\WP_Error {
		if ( ! Settings::mcpWritesEnabled() ) {
			return new \WP_Error( 'cobble_mcp_writes_disabled', __( 'This site does not take requests from AI assistants. Ask the guest to use the booking form on the website.', 'cobbleandcandle-core' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Locations with hours and how to book.
	 *
	 * @return array<string, mixed>
	 */
	public static function getLocations(): array {
		return array( 'locations' => Offerings::locations() );
	}

	/**
	 * Hours for a location over a few days.
	 *
	 * @param array<string, mixed>|null $input location_id, date, days.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function getHours( $input = null ): array|\WP_Error {
		$input    = is_array( $input ) ? $input : array();
		$location = Offerings::location( absint( $input['location_id'] ?? 0 ) );
		if ( ! $location ) {
			return self::noLocation();
		}
		$date = isset( $input['date'] ) ? sanitize_text_field( (string) $input['date'] ) : Offerings::today();
		if ( ! cobble_is_valid_date( $date ) ) {
			return new \WP_Error( 'cobble_invalid_date', __( 'Use a real date as YYYY-MM-DD.', 'cobbleandcandle-core' ), array( 'status' => 400 ) );
		}
		$days = min( 14, max( 1, absint( $input['days'] ?? 1 ) ) );
		$out  = array();
		for ( $i = 0; $i < $days; $i++ ) {
			$day = gmdate( 'Y-m-d', strtotime( $date . ' 12:00:00 UTC +' . $i . ' days' ) );
			$out[] = Offerings::day( $location['id'], $day );
		}
		return array(
			'location_id' => $location['id'],
			'location'    => $location['name'],
			'timezone'    => $location['timezone'],
			'status_now'  => $location['status'],
			'days'        => $out,
		);
	}

	/**
	 * Menus and dishes.
	 *
	 * @param array<string, mixed>|null $input location_id, menu, include_sold_out.
	 * @return array<string, mixed>
	 */
	public static function getMenu( $input = null ): array|\WP_Error {
		$limited = self::throttleRead();
		if ( $limited ) {
			return $limited;
		}
		$input    = is_array( $input ) ? $input : array();
		$location = absint( $input['location_id'] ?? 0 );
		$name     = isset( $input['menu'] ) ? strtolower( sanitize_text_field( (string) $input['menu'] ) ) : '';
		$sold     = ! array_key_exists( 'include_sold_out', $input ) || ! empty( $input['include_sold_out'] );
		$menus    = array();
		foreach ( Offerings::menus() as $menu ) {
			if ( '' !== $name && strtolower( $menu['name'] ) !== $name ) {
				continue;
			}
			$sections = array();
			foreach ( $menu['sections'] as $section ) {
				$items = array_values(
					array_filter(
						$section['items'],
						static fn( array $item ) => ( $sold || ! $item['sold_out'] ) && self::servedAt( $item, $location )
					)
				);
				if ( $items ) {
					$section['items'] = $items;
					$sections[]       = $section;
				}
			}
			if ( $sections ) {
				$menu['sections'] = $sections;
				$menus[]          = $menu;
			}
		}
		return array(
			'currency' => Offerings::currency(),
			'menus'    => $menus,
			'notes'    => self::allergenNote(),
		);
	}

	/**
	 * Rooms, with a quote and availability when dates are given.
	 *
	 * @param array<string, mixed>|null $input check_in, check_out, guests.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function getRooms( $input = null ): array|\WP_Error {
		$limited = self::throttleRead();
		if ( $limited ) {
			return $limited;
		}
		$input     = is_array( $input ) ? $input : array();
		$check_in  = isset( $input['check_in'] ) ? sanitize_text_field( (string) $input['check_in'] ) : '';
		$check_out = isset( $input['check_out'] ) ? sanitize_text_field( (string) $input['check_out'] ) : '';
		$guests    = max( 1, absint( $input['guests'] ?? 1 ) );
		$dated     = '' !== $check_in && '' !== $check_out;
		if ( ( '' !== $check_in ) !== ( '' !== $check_out ) ) {
			return new \WP_Error( 'cobble_need_both_dates', __( 'Send both check_in and check_out, or neither.', 'cobbleandcandle-core' ), array( 'status' => 400 ) );
		}
		$rooms = array();
		foreach ( Offerings::rooms() as $room ) {
			if ( $dated ) {
				$data      = cobble_room( $room['id'] );
				$problem   = cobble_stay_problem( $data, $check_in, $check_out, $guests );
				$room['available'] = '' === $problem;
				$room['stay']      = array(
					'check_in'  => $check_in,
					'check_out' => $check_out,
					'nights'    => count( cobble_stay_nights( $check_in, $check_out ) ),
					'problem'   => '' === $problem ? '' : self::stayProblemText( $data, $check_in, $check_out, $guests, $problem ),
					'total'     => '' === $problem ? (float) cobble_stay_total( $data, $check_in, $check_out ) : 0.0,
				);
			}
			$rooms[] = $room;
		}
		return array(
			'currency' => Offerings::currency(),
			'rooms'    => $rooms,
		);
	}

	/**
	 * Upcoming events.
	 *
	 * @param array<string, mixed>|null $input from, limit, location_id.
	 * @return array<string, mixed>
	 */
	public static function getEvents( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$from     = isset( $input['from'] ) && cobble_is_valid_date( (string) $input['from'] ) ? (string) $input['from'] : Offerings::today();
		$limit    = min( 50, max( 1, absint( $input['limit'] ?? 20 ) ) );
		$location = absint( $input['location_id'] ?? 0 );
		$events   = array_values(
			array_filter(
				Offerings::events( 100 ),
				static fn( array $event ) => $event['end_date'] >= $from && ( ! $location || ! $event['location_id'] || $event['location_id'] === $location )
			)
		);
		return array( 'events' => array_slice( $events, 0, $limit ) );
	}

	/**
	 * Search dishes, rooms and events with several limits at once.
	 *
	 * @param array<string, mixed>|null $input type, query, max_price, exclude_allergens, diet, date, amenities, location_id, limit, include_unknown_allergens.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function search( $input = null ): array|\WP_Error {
		$limited = self::throttleRead();
		if ( $limited ) {
			return $limited;
		}
		$input = is_array( $input ) ? $input : array();
		$types = array( 'menu', 'room', 'event' );
		$type  = isset( $input['type'] ) ? sanitize_key( (string) $input['type'] ) : '';
		if ( '' !== $type && ! in_array( $type, $types, true ) ) {
			return new \WP_Error( 'cobble_invalid_type', __( 'type must be menu, room or event.', 'cobbleandcandle-core' ), array( 'status' => 400 ) );
		}
		$date = isset( $input['date'] ) ? sanitize_text_field( (string) $input['date'] ) : '';
		if ( '' !== $date && ! cobble_is_valid_date( $date ) ) {
			return new \WP_Error( 'cobble_invalid_date', __( 'Use a real date as YYYY-MM-DD.', 'cobbleandcandle-core' ), array( 'status' => 400 ) );
		}
		$allergens = self::normalise( self::expandNuts( (array) ( $input['exclude_allergens'] ?? array() ) ), cobble_menu_csv_allergens() );
		$diets     = self::normalise( (array) ( $input['diet'] ?? array() ), self::dietWords() );
		if ( is_wp_error( $allergens ) ) {
			return $allergens;
		}
		if ( is_wp_error( $diets ) ) {
			return $diets;
		}
		$amenity_words = array();
		foreach ( cobble_room_amenities() as $key => $label ) {
			$amenity_words[ strtolower( $key ) ]                                = $key;
			$amenity_words[ strtolower( Offerings::plain( $label ) ) ]          = $key;
		}
		$amenities = self::normalise( (array) ( $input['amenities'] ?? array() ), $amenity_words );
		if ( is_wp_error( $amenities ) ) {
			return $amenities;
		}
		$query     = strtolower( sanitize_text_field( (string) ( $input['query'] ?? '' ) ) );
		$max_price = isset( $input['max_price'] ) && is_numeric( $input['max_price'] ) ? (float) $input['max_price'] : null;
		$location  = absint( $input['location_id'] ?? 0 );
		$limit     = min( 25, max( 1, absint( $input['limit'] ?? 10 ) ) );
		$guests    = absint( $input['guests'] ?? 0 );
		$unknown   = ! empty( $input['include_unknown_allergens'] );
		// A filter that only means something for one kind of offering rules the others out: asking for a fireplace must
		// not return soup, and asking for vegan food must not return rooms.
		$dishes_fit = ! $amenities && ! $guests;
		$rooms_fit  = ! $diets && ! $allergens;
		$events_fit = ! $diets && ! $allergens && ! $amenities;
		$notes     = array();
		$results   = array();
		$skipped   = 0;

		if ( $dishes_fit && ( '' === $type || 'menu' === $type ) ) {
			foreach ( Offerings::dishes() as $dish ) {
				if ( $dish['sold_out'] || ! self::servedAt( $dish, $location ) || ! self::textMatches( $query, array( $dish['name'], $dish['description'], $dish['section'], $dish['menu'] ) ) ) {
					continue;
				}
				if ( null !== $max_price && ( null === $dish['price_from'] || $dish['price_from'] > $max_price ) ) {
					continue;
				}
				if ( $diets && ! self::hasDiets( $dish['diet'], $diets ) ) {
					continue;
				}
				if ( $allergens ) {
					// A dish with no allergens ticked has no allergen information. That is not a promise it has none.
					if ( ! $dish['allergen_info'] && ! $unknown ) {
						++$skipped;
						continue;
					}
					if ( array_intersect( $dish['allergens'], $allergens ) ) {
						continue;
					}
				}
				$results[] = $dish;
			}
		}
		if ( $rooms_fit && ( '' === $type || 'room' === $type ) ) {
			foreach ( Offerings::rooms() as $room ) {
				if ( ! self::textMatches( $query, array( $room['name'], $room['description'], $room['beds'] ) ) || ( $location && $room['location_id'] && $room['location_id'] !== $location ) ) {
					continue;
				}
				if ( null !== $max_price && $room['price_night'] > $max_price ) {
					continue;
				}
				if ( ( $amenities && array_diff( $amenities, $room['amenities'] ) ) || $guests > $room['max_guests'] ) {
					continue;
				}
				if ( '' !== $date && array_intersect( array( $date ), cobble_room_full_nights( $room['id'], $date, gmdate( 'Y-m-d', strtotime( $date . ' 12:00:00 UTC +1 day' ) ) ) ) ) {
					continue;
				}
				$room['price_text'] = cobble_money( $room['price_night'] ) . ' ' . __( 'per night', 'cobbleandcandle-core' );
				$results[]          = $room;
			}
		}
		if ( $events_fit && ( '' === $type || 'event' === $type ) ) {
			foreach ( Offerings::events( 100 ) as $event ) {
				if ( ! self::textMatches( $query, array( $event['name'], $event['description'], $event['kind'] ) ) || ( $location && $event['location_id'] && $event['location_id'] !== $location ) ) {
					continue;
				}
				if ( ( '' !== $date && ( $date < $event['date'] || $date > $event['end_date'] ) ) || ( $guests && null !== $event['seats_left'] && $event['seats_left'] < $guests ) ) {
					continue;
				}
				if ( null !== $max_price ) {
					$price = Offerings::amount( $event['price_text'] );
					if ( null === $price && preg_match( '/free/i', $event['price_text'] ) ) {
						$price = 0.0;
					}
					if ( null === $price || $price > $max_price ) {
						continue;
					}
				}
				$results[] = $event;
			}
		}
		if ( $allergens && $skipped ) {
			/* translators: %d: number of dishes left out */
			$notes[] = sprintf( _n( '%d dish was left out because the house has not recorded allergen information for it. That is not the same as allergen-free. Ask the house, or set include_unknown_allergens to true.', '%d dishes were left out because the house has not recorded allergen information for them. That is not the same as allergen-free. Ask the house, or set include_unknown_allergens to true.', $skipped, 'cobbleandcandle-core' ), $skipped );
		}
		if ( $allergens || $diets ) {
			$notes[] = self::allergenNote();
		}
		return array(
			'total'    => count( $results ),
			'returned' => min( $limit, count( $results ) ),
			'results'  => array_slice( $results, 0, $limit ),
			'notes'    => $notes,
		);
	}

	/**
	 * Send a table request for a location.
	 *
	 * @param array<string, mixed>|null $input location_id, date, time, party_size, guest_name, email, phone, dietary_notes.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function requestTable( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$gate  = self::allowWrite();
		if ( is_wp_error( $gate ) ) {
			return $gate;
		}
		$limited = self::throttle( 'table' );
		if ( $limited ) {
			return $limited;
		}

		$choices  = cobble_reservation_choices();
		$location = absint( $input['location_id'] ?? 0 );
		$date     = sanitize_text_field( (string) ( $input['date'] ?? '' ) );
		$time     = sanitize_text_field( (string) ( $input['time'] ?? '' ) );
		$party    = (string) absint( $input['party_size'] ?? 0 );
		$name     = sanitize_text_field( (string) ( $input['guest_name'] ?? '' ) );
		$phone    = sanitize_text_field( (string) ( $input['phone'] ?? '' ) );
		$email    = sanitize_email( (string) ( $input['email'] ?? '' ) );
		$notes    = sanitize_textarea_field( (string) ( $input['dietary_notes'] ?? '' ) );

		$place = Offerings::location( $location );
		if ( ! $place || ! cobble_is_public_location( $location ) ) {
			return self::noLocation();
		}
		if ( ! $place['table_requests'] ) {
			return new \WP_Error(
				'cobble_requests_not_taken_here',
				sprintf(
					/* translators: 1: location name, 2: booking page or phone */
					__( '%1$s does not take table requests this way. Book with: %2$s', 'cobbleandcandle-core' ),
					$place['name'],
					'' !== $place['booking_url'] ? $place['booking_url'] : $place['phone']
				),
				array(
					'status'      => 409,
					'booking_url' => $place['booking_url'],
					'phone'       => $place['phone'],
				)
			);
		}
		if ( cobble_over_limit( array( array( $name, 200 ), array( $phone, 40 ), array( $email, 254 ), array( $notes, 1000 ) ) ) || '' === $name || '' === $phone || ! is_email( $email ) ) {
			return new \WP_Error( 'cobble_invalid_contact', __( 'A guest name, a phone number and a valid email address are needed.', 'cobbleandcandle-core' ), array( 'status' => 400 ) );
		}
		if ( ! in_array( $party, $choices['party'], true ) ) {
			return new \WP_Error(
				'cobble_invalid_party',
				/* translators: %s: largest party size */
				sprintf( __( 'Table requests are for 1 to %s guests. For a larger party ask the guest to call the house or use the private dining inquiry.', 'cobbleandcandle-core' ), end( $choices['party'] ) ),
				array( 'status' => 400, 'phone' => $place['phone'] )
			);
		}
		if ( ! cobble_is_valid_date( $date ) || $date < wp_date( 'Y-m-d' ) || $date > wp_date( 'Y-m-d', strtotime( '+1 year' ) ) || 1 !== preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $time ) ) {
			return new \WP_Error( 'cobble_invalid_datetime', __( 'Send a date from today up to a year ahead as YYYY-MM-DD, and a time as HH:MM (24-hour).', 'cobbleandcandle-core' ), array( 'status' => 400 ) );
		}
		if ( ! cobble_is_bookable( $location, $date, $time ) || ! cobble_slot_is_future( $date, $time ) ) {
			$day = Offerings::day( $location, $date );
			return new \WP_Error(
				'cobble_slot_unavailable',
				$day && $day['closed']
					/* translators: 1: location, 2: date, 3: holiday name or empty */
					? sprintf( __( '%1$s is closed on %2$s. %3$s', 'cobbleandcandle-core' ), $place['name'], $date, (string) $day['holiday'] )
					/* translators: 1: location, 2: time */
					: sprintf( __( '%1$s cannot take a table request for %2$s. Choose one of available_times.', 'cobbleandcandle-core' ), $place['name'], $time ),
				array(
					'status'          => 409,
					'hours'           => $day['hours'] ?? '',
					'available_times' => $day['slots'] ?? array(),
				)
			);
		}

		// A few requests per address a day, as room requests already have: stops one guest (or one bot) filling the house's inbox.
		if ( ! RateLimiter::allow( 'mcp-table-email', strtolower( $email ), 3, DAY_IN_SECONDS ) ) {
			return new \WP_Error( 'cobble_too_many_requests', __( 'This email address has already sent several requests today. The house will answer those first.', 'cobbleandcandle-core' ), array( 'status' => 429 ) );
		}

		$result = cobble_dispatch_table_request(
			array(
				'location' => $location,
				'date'     => $date,
				'time'     => $time,
				'party'    => $party,
				'seating'  => 'any',
				'occasion' => 'none',
				'name'     => $name,
				'phone'    => $phone,
				'email'    => $email,
				'requests' => '' !== $notes ? __( 'Dietary needs and notes', 'cobbleandcandle-core' ) . ': ' . $notes : '',
				'news'     => false,
			),
			'ai'
		);
		if ( ! $result['sent'] && ! $result['stored'] ) {
			return new \WP_Error( 'cobble_request_failed', __( 'The request could not be sent. Ask the guest to call the house.', 'cobbleandcandle-core' ), array( 'status' => 500, 'phone' => $place['phone'] ) );
		}
		return array(
			'reference'   => $result['stored'] ? 'CC-T-' . $result['stored'] : 'CC-T-' . strtoupper( substr( md5( $email . $date . $time ), 0, 6 ) ),
			'status'      => 'pending',
			'location_id' => $location,
			'location'    => $place['name'],
			'date'        => $date,
			'time'        => $time,
			'party_size'  => (int) $party,
			'message'     => __( 'Request received. This is a request, not a confirmed table: the house will confirm by email or phone.', 'cobbleandcandle-core' ),
		);
	}

	/**
	 * Send a room booking request.
	 *
	 * @param array<string, mixed>|null $input room_id, check_in, check_out, guests, guest_name, email, phone, notes.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function requestRoom( $input = null ): array|\WP_Error {
		$input = is_array( $input ) ? $input : array();
		$gate  = self::allowWrite();
		if ( is_wp_error( $gate ) ) {
			return $gate;
		}
		$limited = self::throttle( 'room' );
		if ( $limited ) {
			return $limited;
		}

		$room      = cobble_room( absint( $input['room_id'] ?? 0 ) );
		$check_in  = sanitize_text_field( (string) ( $input['check_in'] ?? '' ) );
		$check_out = sanitize_text_field( (string) ( $input['check_out'] ?? '' ) );
		$guests    = absint( $input['guests'] ?? 0 );
		$name      = sanitize_text_field( (string) ( $input['guest_name'] ?? '' ) );
		$email     = sanitize_email( (string) ( $input['email'] ?? '' ) );
		$phone     = sanitize_text_field( (string) ( $input['phone'] ?? '' ) );
		$notes     = sanitize_textarea_field( (string) ( $input['notes'] ?? '' ) );

		if ( ! $room || 'publish' !== get_post_status( $room['id'] ) || post_password_required( $room['id'] ) ) {
			return new \WP_Error( 'cobble_no_room', __( 'That room was not found. Use get-rooms for the list.', 'cobbleandcandle-core' ), array( 'status' => 404 ) );
		}
		if ( cobble_over_limit( array( array( $name, 200 ), array( $email, 254 ), array( $phone, 40 ), array( $notes, 4000 ) ) ) || '' === $name || ! is_email( $email ) ) {
			return new \WP_Error( 'cobble_invalid_contact', __( 'A guest name and a valid email address are needed.', 'cobbleandcandle-core' ), array( 'status' => 400 ) );
		}
		$problem = self::stayProblem( $room, $check_in, $check_out, $guests );
		if ( $problem ) {
			return $problem;
		}
		if ( cobble_open_requests_for( $email ) >= 2 ) {
			return new \WP_Error( 'cobble_too_many_requests', __( 'This email address already has open requests. The house will answer those first.', 'cobbleandcandle-core' ), array( 'status' => 429 ) );
		}
		/** This filter is documented in includes/rooms.php. */
		if ( cobble_pending_for_room( $room['id'] ) >= (int) apply_filters( 'cobble_room_pending_limit', 10, $room['id'] ) ) {
			return new \WP_Error( 'cobble_too_many_requests', __( 'This room has many unanswered requests. Ask the guest to try again later or call the house.', 'cobbleandcandle-core' ), array( 'status' => 429 ) );
		}

		$created = cobble_create_room_booking(
			$room,
			array(
				'check_in'  => $check_in,
				'check_out' => $check_out,
				'guests'    => $guests,
				'name'      => $name,
				'email'     => $email,
				'phone'     => $phone,
				'message'   => $notes,
				'dinner'    => '',
			),
			'ai'
		);
		if ( is_wp_error( $created ) ) {
			return new \WP_Error( 'cobble_request_failed', __( 'The request could not be saved. Ask the guest to call the house.', 'cobbleandcandle-core' ), array( 'status' => 500 ) );
		}
		$breakdown = array();
		foreach ( cobble_stay_nights( $check_in, $check_out ) as $night ) {
			$breakdown[] = array(
				'night' => $night,
				'price' => (float) cobble_room_night_price( $room, $night ),
			);
		}
		return array(
			'reference'  => 'CC-R-' . $created['id'],
			'status'     => 'pending',
			'room_id'    => $room['id'],
			'room'       => $room['name'],
			'check_in'   => $check_in,
			'check_out'  => $check_out,
			'nights'     => $created['nights'],
			'guests'     => $guests,
			'currency'   => Offerings::currency(),
			'total'      => $created['total'],
			'total_text' => cobble_money( $created['total'] ),
			'breakdown'  => $breakdown,
			'message'    => __( 'Request received. Nothing is charged: the house will confirm the stay by email.', 'cobbleandcandle-core' ),
		);
	}

	/**
	 * Why a stay cannot be requested, as a WP_Error the assistant can act on. Null when it can.
	 *
	 * @param array<string, mixed> $room      Room from cobble_room().
	 * @param string               $check_in  Y-m-d.
	 * @param string               $check_out Y-m-d.
	 * @param int                  $guests    Guests.
	 * @return \WP_Error|null
	 */
	private static function stayProblem( array $room, string $check_in, string $check_out, int $guests ): ?\WP_Error {
		$problem = cobble_stay_problem( $room, $check_in, $check_out, $guests );
		if ( '' === $problem ) {
			return null;
		}
		$data = array( 'status' => 409 );
		if ( 'unavailable' === $problem ) {
			$data['alternatives'] = Offerings::alternativeStays( $room, $check_in, $check_out, $guests, 3 );
		}
		return new \WP_Error( 'cobble_stay_' . $problem, self::stayProblemText( $room, $check_in, $check_out, $guests, $problem ), $data );
	}

	/**
	 * A sentence saying what is wrong with a stay.
	 *
	 * @param array<string, mixed> $room      Room.
	 * @param string               $check_in  Y-m-d.
	 * @param string               $check_out Y-m-d.
	 * @param int                  $guests    Guests.
	 * @param string               $problem   'invalid' or 'unavailable' from cobble_stay_problem().
	 * @return string
	 */
	private static function stayProblemText( array $room, string $check_in, string $check_out, int $guests, string $problem ): string {
		if ( 'unavailable' === $problem ) {
			return __( 'The room is not free on all of those nights.', 'cobbleandcandle-core' );
		}
		$nights = count( cobble_stay_nights( $check_in, $check_out ) );
		if ( ! cobble_is_valid_date( $check_in ) || ! cobble_is_valid_date( $check_out ) || $check_out <= $check_in ) {
			return __( 'Send check_in and check_out as real dates (YYYY-MM-DD), with check-out after check-in.', 'cobbleandcandle-core' );
		}
		if ( $check_in < wp_date( 'Y-m-d' ) ) {
			return __( 'Check-in cannot be in the past.', 'cobbleandcandle-core' );
		}
		if ( $nights < $room['min_nights'] ) {
			/* translators: %d: minimum nights */
			return sprintf( _n( 'The minimum stay is %d night.', 'The minimum stay is %d nights.', $room['min_nights'], 'cobbleandcandle-core' ), $room['min_nights'] );
		}
		if ( $nights > 30 ) {
			return __( 'Stays are limited to 30 nights. For longer stays ask the guest to call the house.', 'cobbleandcandle-core' );
		}
		if ( $guests < 1 || $guests > $room['max_guests'] ) {
			/* translators: %d: maximum guests */
			return sprintf( __( 'This room sleeps up to %d guests.', 'cobbleandcandle-core' ), $room['max_guests'] );
		}
		return __( 'Check-in is too far ahead. Requests open 18 months before arrival.', 'cobbleandcandle-core' );
	}

	/**
	 * Count a write against the visitor's limit and the site's hourly ceiling.
	 *
	 * @param string $bucket 'table' or 'room'.
	 * @return \WP_Error|null Null when allowed.
	 */
	private static function throttle( string $bucket ): ?\WP_Error {
		/**
		 * Requests one visitor (IP and user) may send through the abilities per 10 minutes.
		 *
		 * @param int    $limit  Default 5.
		 * @param string $bucket 'table' or 'room'.
		 */
		$each = (int) apply_filters( 'cobble_mcp_write_limit', 5, $bucket );
		/**
		 * Requests the whole site accepts through the abilities per hour.
		 *
		 * @param int    $limit  Default 30.
		 * @param string $bucket 'table' or 'room'.
		 */
		$site = (int) apply_filters( 'cobble_mcp_write_limit_site', 30, $bucket );
		if ( ! RateLimiter::allow( 'mcp-' . $bucket, RateLimiter::visitor(), $each, 10 * MINUTE_IN_SECONDS )
			|| ! RateLimiter::allow( 'mcp-site-' . $bucket, 'site', $site, HOUR_IN_SECONDS ) ) {
			return new \WP_Error( 'cobble_rate_limited', __( 'Too many requests. Try again in a few minutes, or ask the guest to call the house.', 'cobbleandcandle-core' ), array( 'status' => 429 ) );
		}
		return null;
	}

	/**
	 * Count a read that builds a lot of data (the menu, room quotes, search) against the caller's allowance.
	 *
	 * @return \WP_Error|null Null when allowed.
	 */
	private static function throttleRead(): ?\WP_Error {
		/**
		 * Menu, room and search reads one visitor may make through the abilities per minute.
		 *
		 * @param int $limit Default 60.
		 */
		$limit = (int) apply_filters( 'cobble_mcp_read_limit', 60 );
		if ( ! RateLimiter::allow( 'mcp-read', RateLimiter::visitor(), $limit, MINUTE_IN_SECONDS ) ) {
			return new \WP_Error( 'cobble_rate_limited', __( 'Too many requests. Try again in a minute.', 'cobbleandcandle-core' ), array( 'status' => 429 ) );
		}
		return null;
	}

	/**
	 * A guest who says "no nuts" means tree nuts and peanuts. (The menu CSV reads "nuts" as tree nuts only, which is
	 * right for a spreadsheet and wrong for someone avoiding them.)
	 *
	 * @param array<int, mixed> $words Allergen words from the caller.
	 * @return array<int, mixed>
	 */
	private static function expandNuts( array $words ): array {
		$out = array();
		foreach ( $words as $word ) {
			if ( is_string( $word ) && in_array( strtolower( trim( $word ) ), array( 'nut', 'nuts' ), true ) ) {
				array_push( $out, 'tree nuts', 'peanuts' );
			} else {
				$out[] = $word;
			}
		}
		return $out;
	}

	/**
	 * Words a caller may use for dietary tags: word => stored key.
	 *
	 * @return array<string, string>
	 */
	private static function dietWords(): array {
		return array_merge(
			cobble_menu_csv_diets(),
			array(
				'vegetarian'  => 'v',
				'vegan'       => 'vg',
				'gluten-free' => 'gf',
				'gluten free' => 'gf',
				'glutenfree'  => 'gf',
			)
		);
	}

	/**
	 * Turn a list of words into stored keys, or say which word is unknown.
	 *
	 * @param array<int, mixed>    $values Words.
	 * @param array<string, string> $map    Word => key.
	 * @return array<int, string>|\WP_Error
	 */
	private static function normalise( array $values, array $map ): array|\WP_Error {
		$out = array();
		foreach ( $values as $value ) {
			$word = strtolower( trim( sanitize_text_field( is_scalar( $value ) ? (string) $value : '' ) ) );
			if ( '' === $word ) {
				continue;
			}
			if ( ! isset( $map[ $word ] ) && ! isset( $map[ str_replace( '_', ' ', $word ) ] ) ) {
				return new \WP_Error(
					'cobble_unknown_filter',
					/* translators: 1: the word, 2: the words we know */
					sprintf( __( 'Unknown value "%1$s". Use one of: %2$s.', 'cobbleandcandle-core' ), $word, implode( ', ', array_slice( array_keys( $map ), 0, 30 ) ) ),
					array( 'status' => 400 )
				);
			}
			$out[] = $map[ $word ] ?? $map[ str_replace( '_', ' ', $word ) ];
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Does a dish carry every wanted diet? Vegan counts as vegetarian.
	 *
	 * @param array<int, string> $has  The dish's tags.
	 * @param array<int, string> $want Wanted tags.
	 * @return bool
	 */
	private static function hasDiets( array $has, array $want ): bool {
		foreach ( $want as $tag ) {
			if ( ! in_array( $tag, $has, true ) && ! ( 'v' === $tag && in_array( 'vg', $has, true ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Does free text appear in any of the fields? An empty query matches everything.
	 *
	 * @param string            $query  Lower-case words.
	 * @param array<int, mixed> $fields Strings.
	 * @return bool
	 */
	private static function textMatches( string $query, array $fields ): bool {
		if ( '' === $query ) {
			return true;
		}
		$haystack = strtolower( implode( ' ', array_map( 'strval', $fields ) ) );
		foreach ( preg_split( '/\s+/', $query ) ?: array() as $word ) {
			if ( '' !== $word && ! str_contains( $haystack, $word ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Is a dish served at a location? Dishes with no list are served everywhere.
	 *
	 * @param array<string, mixed> $dish     Dish.
	 * @param int                  $location Location ID, or 0 for any.
	 * @return bool
	 */
	private static function servedAt( array $dish, int $location ): bool {
		return ! $location || ! $dish['location_ids'] || in_array( $location, $dish['location_ids'], true );
	}

	/**
	 * The caution that goes with every dietary answer.
	 *
	 * @return string
	 */
	private static function allergenNote(): string {
		return __( 'Allergen and diet tags are entered by the house. A dish with no allergen information is not necessarily allergen-free. For any allergy, tell the guest to confirm with staff before ordering.', 'cobbleandcandle-core' );
	}

	/**
	 * The error for an unknown or unpublished location.
	 *
	 * @return \WP_Error
	 */
	private static function noLocation(): \WP_Error {
		return new \WP_Error( 'cobble_no_location', __( 'That location was not found. Use get-locations for the list.', 'cobbleandcandle-core' ), array( 'status' => 404 ) );
	}
}
