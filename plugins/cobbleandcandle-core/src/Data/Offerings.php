<?php
/**
 * The house's facts as plain arrays: locations and hours, menu dishes, rooms and events. The search and request
 * abilities, the AI helpers and the concierge read from here. It only reads what the existing includes/ functions
 * already provide; it stores nothing.
 *
 * Strings are raw plain text (no HTML). Escape when printing in a page.
 *
 * @package CobbleAndCandleCore
 */

declare( strict_types=1 );

namespace CobbleAndCandle\Core\Data;

defined( 'ABSPATH' ) || exit;

/**
 * Normalised public data.
 */
final class Offerings {

	/**
	 * Is this post open to everyone (no password)? A password-protected location, dish or event is for invited guests, so
	 * it is never listed in the feeds, the abilities or the concierge, just as rooms are not listed.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function isOpen( int $post_id ): bool {
		return '' === (string) get_post_field( 'post_password', $post_id );
	}

	/**
	 * Diet keys on a dish and what they mean.
	 *
	 * @return array<string, string>
	 */
	public static function dietLabels(): array {
		return cobble_ai_diet_labels();
	}

	/**
	 * Text as one clean line (no tags, entities or runs of whitespace).
	 *
	 * @param mixed $text Anything printable.
	 * @return string
	 */
	public static function plain( $text ): string {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * The first number in a price such as "$9", "Glass 12.50" or "12,50", or null.
	 *
	 * @param string $text Price text.
	 * @return float|null
	 */
	public static function amount( string $text ): ?float {
		if ( ! preg_match( '/\d[\d.,]*/', str_replace( "\xC2\xA0", '', $text ), $m ) ) {
			return null;
		}
		$number = rtrim( $m[0], '.,' );
		if ( str_contains( $number, ',' ) && str_contains( $number, '.' ) ) {
			// "1,234.50" or "1.234,50": the last separator is the decimal point.
			$decimal = strrpos( $number, ',' ) > strrpos( $number, '.' ) ? ',' : '.';
			$group   = ',' === $decimal ? '.' : ',';
			$number  = str_replace( $decimal, '.', str_replace( $group, '', $number ) );
		} elseif ( str_contains( $number, ',' ) ) {
			// "12,50" is twelve and a half; "1,234" is a thousand and more.
			$number = 1 === preg_match( '/,\d{2}$/', $number ) ? str_replace( ',', '.', $number ) : str_replace( ',', '', $number );
		}
		return is_numeric( $number ) ? (float) $number : null;
	}

	/**
	 * Currency code for prices.
	 *
	 * @return string
	 */
	public static function currency(): string {
		return (string) apply_filters( 'cobble_currency', 'USD' );
	}

	/**
	 * Today in the site's timezone (Y-m-d).
	 *
	 * @return string
	 */
	public static function today(): string {
		return wp_date( 'Y-m-d' );
	}

	/**
	 * One day's opening window as "17:30-23:00", "17:30-01:00 (next day)" or "closed". 24-hour times, so no am/pm guessing.
	 *
	 * @param array<string, mixed>|null $row Day row: open, close, closed.
	 * @return string
	 */
	public static function windowText( ?array $row ): string {
		$window = cobble_day_window( $row );
		if ( ! $window ) {
			return __( 'closed', 'cobbleandcandle-core' );
		}
		return cobble_minutes_to_time( $window[0] ) . '-' . cobble_minutes_to_time( $window[1] ) . ( $window[1] > 1440 ? ' ' . __( '(next day)', 'cobbleandcandle-core' ) : '' );
	}

	/**
	 * Published locations.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function locations(): array {
		$out = array();
		foreach ( cobble_get_locations() as $post ) {
			$location = self::location( $post );
			if ( $location ) { // Empty for a password-protected location.
				$out[] = $location;
			}
		}
		return $out;
	}

	/**
	 * The ID of the published location with this slug, or 0.
	 *
	 * @param string $slug Location slug.
	 * @return int
	 */
	public static function locationId( string $slug ): int {
		foreach ( cobble_get_locations() as $post ) {
			if ( $post->post_name === $slug && self::isOpen( $post->ID ) ) {
				return $post->ID;
			}
		}
		return 0;
	}

	/**
	 * One location. Empty when it is not a published location.
	 *
	 * @param int|\WP_Post $location Post or ID.
	 * @return array<string, mixed>
	 */
	public static function location( $location ): array {
		$data = cobble_location( $location );
		if ( ! $data || 'publish' !== get_post_status( $data['id'] ) || ! self::isOpen( (int) $data['id'] ) ) {
			return array();
		}
		$days = array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' );
		$rows = (array) get_post_meta( $data['id'], 'cobble_hours', true );
		$week = array();
		foreach ( $days as $i => $day ) {
			$week[] = array(
				'day'   => $day,
				'hours' => self::windowText( is_array( $rows[ $i ] ?? null ) ? $rows[ $i ] : null ),
			);
		}
		$mode = (string) ( $data['booking_mode'] ?: 'native' );
		$pays = array();
		foreach ( (array) $data['payments'] as $method ) {
			$pays[] = self::plain( is_array( $method ) ? ( $method['label'] ?? '' ) : $method );
		}
		return array(
			'id'               => (int) $data['id'],
			'slug'             => (string) get_post_field( 'post_name', (int) $data['id'] ),
			'name'             => (string) $data['name'],
			'url'              => (string) $data['url'],
			'address'          => self::plain( $data['address'] ),
			'phone'            => self::plain( $data['phone'] ),
			// The location's email is where requests are sent, often a staff inbox: it is not published here.
			'status'           => self::plain( $data['status']['text'] ?? '' ),
			'weekly_hours'     => $week,
			'holidays'         => self::holidays( (int) $data['id'], 120 ),
			'booking_mode'     => $mode,
			'booking_url'      => (string) $data['booking_url'],
			'booking_provider' => self::plain( $data['booking_provider'] ),
			'table_requests'   => 'native' === $mode,
			'order_url'        => (string) $data['order_url'],
			'payments'         => array_values( array_filter( $pays ) ),
			'timezone'         => wp_timezone_string(),
		);
	}

	/**
	 * Holiday rows from today on, soonest first.
	 *
	 * @param int $location_id Location post ID.
	 * @param int $days        How far ahead.
	 * @return array<int, array{date: string, label: string, hours: string}>
	 */
	public static function holidays( int $location_id, int $days ): array {
		$from = self::today();
		$to   = wp_date( 'Y-m-d', strtotime( '+' . $days . ' days' ) );
		$out  = array();
		foreach ( (array) get_post_meta( $location_id, 'cobble_holiday_hours', true ) as $row ) {
			if ( ! is_array( $row ) || empty( $row['date'] ) || $row['date'] < $from || $row['date'] > $to ) {
				continue;
			}
			$out[ (string) $row['date'] ] = array(
				'date'  => (string) $row['date'],
				'label' => self::plain( $row['label'] ?? '' ),
				'hours' => self::windowText( $row ),
			);
		}
		ksort( $out );
		return array_values( $out );
	}

	/**
	 * Hours for one date at one location, holiday overrides included, with the table-request windows.
	 *
	 * @param int    $location_id Location post ID.
	 * @param string $date        Y-m-d.
	 * @return array<string, mixed> Empty when the date is not valid.
	 */
	public static function day( int $location_id, string $date ): array {
		$day = cobble_is_valid_date( $date ) ? date_create_immutable( $date, wp_timezone() ) : false;
		if ( ! $day ) {
			return array();
		}
		$row     = cobble_hours_row_for_date( $location_id, $day );
		$label   = '';
		foreach ( (array) get_post_meta( $location_id, 'cobble_holiday_hours', true ) as $holiday ) {
			if ( is_array( $holiday ) && ( $holiday['date'] ?? '' ) === $date ) {
				$label = self::plain( $holiday['label'] ?? '' );
			}
		}
		$windows = cobble_booking_windows( $location_id );
		$slot    = array_key_exists( $date, $windows['holidays'] ) ? $windows['holidays'][ $date ] : $windows['week'][ (int) $day->format( 'N' ) - 1 ];
		return array(
			'date'          => $date,
			'weekday'       => $day->format( 'l' ),
			'closed'        => null === cobble_day_window( $row ),
			'hours'         => self::windowText( $row ),
			'holiday'       => $label,
			'first_seating' => $slot ? cobble_minutes_to_time( $slot[0] ) : '',
			'last_seating'  => $slot ? cobble_minutes_to_time( $slot[1] ) : '',
			'slots'         => self::slots( $location_id, $date ),
		);
	}

	/**
	 * Times a table can be requested for on a date (what the booking form offers), 24-hour.
	 *
	 * @param int    $location_id Location post ID.
	 * @param string $date        Y-m-d.
	 * @return array<int, string>
	 */
	public static function slots( int $location_id, string $date ): array {
		$day = cobble_is_valid_date( $date ) ? date_create_immutable( $date, wp_timezone() ) : false;
		if ( ! $day ) {
			return array();
		}
		$windows = cobble_booking_windows( $location_id );
		$slot    = array_key_exists( $date, $windows['holidays'] ) ? $windows['holidays'][ $date ] : $windows['week'][ (int) $day->format( 'N' ) - 1 ];
		if ( ! $slot ) {
			return array();
		}
		$out = array();
		for ( $m = $slot[0]; $m <= $slot[1] && count( $out ) < 48; $m += max( 1, $windows['step'] ) ) {
			$time = cobble_minutes_to_time( $m );
			if ( cobble_slot_is_future( $date, $time ) ) {
				$out[] = $time;
			}
		}
		return $out;
	}

	/**
	 * Menus with their dishes.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function menus(): array {
		$page = function_exists( 'cobble_menu_page_id' ) ? cobble_menu_page_id() : 0;
		$url  = $page ? (string) get_permalink( $page ) : '';
		$out  = array();
		foreach ( cobble_get_menus() as $menu ) {
			$sections = array();
			foreach ( $menu['sections'] as $section ) {
				$items = array();
				foreach ( $section['items'] as $item ) {
					if ( ! cobble_ai_dish_hidden( (int) $item['id'] ) ) {
						$items[] = self::dish( $item, (string) $menu['term']->name, (string) $section['term']->name, $url );
					}
				}
				$sections[] = array(
					'name'  => self::plain( $section['term']->name ),
					'items' => $items,
				);
			}
			$out[] = array(
				'name'      => self::plain( $menu['term']->name ),
				'intro'     => self::plain( $menu['intro'] ),
				'served'    => self::plain( $menu['served'] ),
				'order_url' => (string) ( $menu['order']['url'] ?? '' ),
				'updated'   => (string) $menu['updated'],
				'sections'  => $sections,
			);
		}
		return $out;
	}

	/**
	 * Every dish in one flat list.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function dishes(): array {
		$out = array();
		foreach ( self::menus() as $menu ) {
			foreach ( $menu['sections'] as $section ) {
				foreach ( $section['items'] as $item ) {
					$out[] = $item;
				}
			}
		}
		return $out;
	}

	/**
	 * One dish, normalised.
	 *
	 * @param array<string, mixed> $item    From cobble_menu_item().
	 * @param string               $menu    Menu name.
	 * @param string               $section Section name.
	 * @param string               $url     Page that shows the menu.
	 * @return array<string, mixed>
	 */
	private static function dish( array $item, string $menu, string $section, string $url ): array {
		$diets     = array_values( array_intersect( array_keys( self::dietLabels() ), array_map( 'strval', (array) $item['diet'] ) ) );
		$allergens = cobble_menu_allergens();
		$variants  = array();
		$prices    = array();
		$from      = self::amount( (string) $item['price'] );
		if ( null !== $from ) {
			$prices[] = $from;
		}
		foreach ( (array) $item['variants'] as $variant ) {
			if ( is_array( $variant ) && '' !== trim( (string) ( $variant['label'] ?? '' ) ) ) {
				$variants[] = array(
					'label' => self::plain( $variant['label'] ),
					'price' => self::plain( $variant['price'] ?? '' ),
				);
				$amount     = self::amount( (string) ( $variant['price'] ?? '' ) );
				if ( null !== $amount ) {
					$prices[] = $amount;
				}
			}
		}
		$places = array();
		foreach ( array_filter( array_map( 'absint', (array) $item['locations'] ) ) as $id ) {
			if ( cobble_ai_is_public( $id ) ) {
				$places[ $id ] = cobble_plain_title( $id );
			}
		}
		return array(
			'type'           => 'menu',
			'id'             => (int) $item['id'],
			'name'           => (string) $item['name'],
			'description'    => self::plain( $item['desc'] ),
			'menu'           => self::plain( $menu ),
			'section'        => self::plain( $section ),
			'price_text'     => self::plain( $item['price'] ),
			'price_from'     => $prices ? min( $prices ) : null,
			'variants'       => $variants,
			'diet'           => $diets,
			'diet_labels'    => array_values( array_intersect_key( self::dietLabels(), array_flip( $diets ) ) ),
			'allergens'      => array_values( (array) $item['allergens'] ),
			'allergen_labels' => array_values( array_map( static fn( $key ) => self::plain( $allergens[ $key ] ?? $key ), (array) $item['allergens'] ) ),
			'allergen_info'  => (bool) $item['allergens'],
			'calories'       => (int) $item['calories'],
			'sold_out'       => (bool) $item['soldout'],
			'flag'           => self::plain( $item['flag'] ),
			'chef_pick'      => (bool) get_post_meta( (int) $item['id'], 'cobble_chef_pick', true ),
			'location_ids'   => array_keys( $places ),
			'location_names' => array_values( $places ),
			'url'            => $url,
		);
	}

	/**
	 * Published rooms.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function rooms(): array {
		if ( ! function_exists( 'cobble_get_rooms' ) ) {
			return array();
		}
		$amenities = cobble_room_amenities();
		$out       = array();
		foreach ( cobble_get_rooms() as $room ) {
			$keys   = array_values( array_intersect( array_keys( $amenities ), array_map( 'strval', (array) get_post_meta( $room['id'], 'cobble_amenities', true ) ) ) );
			$out[] = array(
				'type'            => 'room',
				'id'              => (int) $room['id'],
				'name'            => (string) $room['name'],
				'url'             => (string) $room['url'],
				'description'     => self::plain( $room['excerpt'] ),
				'price_night'     => (float) $room['price_night'],
				'price_weekend'   => (float) $room['price_weekend'],
				'currency'        => self::currency(),
				'min_nights'      => (int) $room['min_nights'],
				'max_guests'      => (int) $room['max_guests'],
				'units'           => (int) $room['units'],
				'beds'            => self::plain( $room['beds'] ),
				'size'            => self::plain( $room['size'] ),
				'amenities'       => $keys,
				'amenity_labels'  => array_map( static fn( $key ) => self::plain( $amenities[ $key ] ), $keys ),
				'check_in_time'   => self::plain( $room['checkin'] ),
				'check_out_time'  => self::plain( $room['checkout'] ),
				'breakfast'       => self::plain( $room['breakfast'] ),
				'cancellation'    => self::plain( $room['cancellation'] ),
				'house_rules'     => array_map( array( self::class, 'plain' ), (array) $room['rules'] ),
				'highlights'      => array_map( array( self::class, 'plain' ), (array) $room['highlights'] ),
				'location_id'     => (int) $room['location_id'],
				'location_name'   => $room['location_id'] && cobble_ai_is_public( (int) $room['location_id'] ) ? cobble_plain_title( (int) $room['location_id'] ) : '',
			);
		}
		return $out;
	}

	/**
	 * cobble_stay_problem(), leaving one booking out of the count. A pending or confirmed booking holds its own nights,
	 * so checking it without this says its own guest cannot have the room.
	 *
	 * @param array<string, mixed> $room      Room from cobble_room().
	 * @param string               $check_in  Y-m-d.
	 * @param string               $check_out Y-m-d.
	 * @param int                  $guests    Guests.
	 * @param int                  $exclude   Booking ID to leave out, or 0.
	 * @return string '' | invalid | unavailable
	 */
	public static function stayProblem( array $room, string $check_in, string $check_out, int $guests, int $exclude = 0 ): string {
		$problem = cobble_stay_problem( $room, $check_in, $check_out, $guests );
		if ( 'unavailable' === $problem && $exclude && '' === cobble_booking_conflict( $room['id'], $check_in, $check_out, $exclude ) ) {
			return '';
		}
		return $problem;
	}

	/**
	 * Nearby stays of the same length that are free, closest to the wanted dates first (two weeks either side).
	 *
	 * @param array<string, mixed> $room      Room from cobble_room().
	 * @param string               $check_in  Wanted check-in, Y-m-d.
	 * @param string               $check_out Wanted check-out, Y-m-d.
	 * @param int                  $guests    Guests.
	 * @param int                  $max       How many to find.
	 * @param int                  $exclude   Booking ID whose own nights count as free, or 0.
	 * @return array<int, array{check_in: string, check_out: string, nights: int, total: float}>
	 */
	public static function alternativeStays( array $room, string $check_in, string $check_out, int $guests, int $max = 3, int $exclude = 0 ): array {
		$nights = count( cobble_stay_nights( $check_in, $check_out ) );
		if ( $nights < 1 || ! cobble_is_valid_date( $check_in ) ) {
			return array();
		}
		$out = array();
		for ( $shift = 1; $shift <= 14 && count( $out ) < $max; $shift++ ) {
			foreach ( array( $shift, -$shift ) as $offset ) {
				$start = gmdate( 'Y-m-d', strtotime( $check_in . ' 12:00:00 UTC ' . sprintf( '%+d days', $offset ) ) );
				$end   = gmdate( 'Y-m-d', strtotime( $start . ' 12:00:00 UTC +' . $nights . ' days' ) );
				if ( $start < self::today() || '' !== self::stayProblem( $room, $start, $end, $guests, $exclude ) ) {
					continue;
				}
				$out[] = array(
					'check_in'  => $start,
					'check_out' => $end,
					'nights'    => $nights,
					'total'     => (float) cobble_stay_total( $room, $start, $end ),
				);
				if ( count( $out ) >= $max ) {
					break 2;
				}
			}
		}
		return $out;
	}

	/**
	 * Upcoming events, soonest first.
	 *
	 * @param int $limit How many.
	 * @return array<int, array<string, mixed>>
	 */
	public static function events( int $limit = 50 ): array {
		if ( ! function_exists( 'cobble_upcoming_events' ) ) {
			return array();
		}
		$out = array();
		foreach ( cobble_upcoming_events( max( 1, $limit ) ) as $event ) {
			if ( 'cancelled' === $event['status'] || ! self::isOpen( (int) $event['id'] ) ) {
				continue;
			}
			$out[] = array(
				'type'          => 'event',
				'id'            => (int) $event['id'],
				'name'          => (string) $event['title'],
				'url'           => (string) $event['url'],
				'description'   => self::plain( $event['excerpt'] ),
				'start'         => (string) $event['start'],
				'end'           => (string) $event['end'],
				'date'          => substr( (string) $event['start'], 0, 10 ),
				'end_date'      => substr( (string) ( $event['end'] ?: $event['start'] ), 0, 10 ),
				'price_text'    => self::plain( $event['price'] ),
				'location_id'   => (int) $event['location_id'],
				'location_name' => $event['location_id'] && ! cobble_ai_is_public( (int) $event['location_id'] ) ? '' : (string) $event['location'],
				'status'        => (string) $event['status'],
				'state'         => (string) $event['state'],
				'seats_left'    => null === $event['seats_left'] ? null : (int) $event['seats_left'],
				'signup'        => (bool) $event['signup'],
				'booking_url'   => (string) $event['booking_url'],
				'host'          => self::plain( $event['host'] ),
				'age'           => self::plain( $event['age'] ),
				'doors'         => self::plain( $event['doors'] ),
				'kind'          => self::plain( $event['type'] ),
			);
		}
		return $out;
	}
}
