<?php
/**
 * Hospitality providers: the booking, ordering, room and ticketing services owners already use.
 *
 * The theme does not need an API key or a partner agreement for any of them. A provider is recognised from the
 * link the owner pastes (its host), which gives the button a proper name ("Order on Toast"), and a booking page
 * is shown in a frame only when the provider allows being framed; otherwise it opens as a link. Anything not in
 * the list still works as a plain link. Add or change providers with the `cobble_providers` filter.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Known providers.
 *
 * kinds: reservations, ordering, delivery, rooms, tickets, events.
 * hosts: a link belongs to a provider when its host is, or ends in, one of these.
 *
 * @return array<string, array{label: string, kinds: array<int, string>, hosts: array<int, string>}>
 */
function cobble_providers() {
	// slug, label, kinds, hosts.
	$rows = array(
		// Table reservations and waitlists.
		array( 'opentable', 'OpenTable', array( 'reservations' ), array( 'opentable.com', 'opentable.ca', 'opentable.co.uk', 'opentable.com.au', 'opentable.de', 'opentable.es', 'opentable.ie', 'opentable.it', 'opentable.jp', 'opentable.nl', 'opentable.se', 'opentable.com.mx', 'opentable.ae', 'opentable.com.sg', 'opentable.com.hk' ) ),
		array( 'resy', 'Resy', array( 'reservations' ), array( 'resy.com' ) ),
		array( 'sevenrooms', 'SevenRooms', array( 'reservations', 'events' ), array( 'sevenrooms.com' ) ),
		array( 'tock', 'Tock', array( 'reservations', 'tickets', 'ordering' ), array( 'exploretock.com' ) ),
		array( 'yelp', 'Yelp', array( 'reservations' ), array( 'yelp.com' ) ),
		array( 'tablein', 'Tablein', array( 'reservations' ), array( 'tablein.com' ) ),
		array( 'quandoo', 'Quandoo', array( 'reservations' ), array( 'quandoo.com', 'quandoo.co.uk', 'quandoo.de', 'quandoo.fr', 'quandoo.it', 'quandoo.es' ) ),
		array( 'thefork', 'TheFork', array( 'reservations' ), array( 'thefork.com', 'thefork.fr', 'thefork.it', 'thefork.es', 'thefork.co.uk', 'thefork.de', 'lafourchette.com' ) ),
		array( 'eatapp', 'Eat App', array( 'reservations' ), array( 'eat.app', 'eatapp.co' ) ),
		array( 'resdiary', 'ResDiary', array( 'reservations' ), array( 'resdiary.com' ) ),
		// Point of sale and online ordering.
		array( 'toast', 'Toast', array( 'ordering', 'reservations' ), array( 'toasttab.com' ) ),
		array( 'square', 'Square', array( 'ordering' ), array( 'square.site', 'squareup.com' ) ),
		array( 'chownow', 'ChowNow', array( 'ordering' ), array( 'chownow.com' ) ),
		array( 'olo', 'Olo', array( 'ordering' ), array( 'olo.com' ) ),
		array( 'slice', 'Slice', array( 'ordering' ), array( 'slicelife.com' ) ),
		array( 'menudrive', 'MenuDrive', array( 'ordering' ), array( 'menudrive.com' ) ),
		array( 'popmenu', 'Popmenu', array( 'ordering' ), array( 'popmenu.com' ) ),
		array( 'clover', 'Clover', array( 'ordering' ), array( 'clover.com' ) ),
		array( 'revel', 'Revel', array( 'ordering' ), array( 'revelup.com' ) ),
		array( 'owner', 'Owner.com', array( 'ordering' ), array( 'owner.com' ) ),
		array( 'menufy', 'Menufy', array( 'ordering' ), array( 'menufy.com' ) ),
		array( 'spoton', 'SpotOn', array( 'ordering' ), array( 'spoton.com' ) ),
		// Delivery marketplaces.
		array( 'doordash', 'DoorDash', array( 'delivery', 'ordering' ), array( 'doordash.com' ) ),
		array( 'ubereats', 'Uber Eats', array( 'delivery', 'ordering' ), array( 'ubereats.com' ) ),
		array( 'grubhub', 'Grubhub', array( 'delivery', 'ordering' ), array( 'grubhub.com' ) ),
		// Hotel, inn and B&B booking engines and channels.
		array( 'cloudbeds', 'Cloudbeds', array( 'rooms' ), array( 'cloudbeds.com' ) ),
		array( 'littlehotelier', 'Little Hotelier', array( 'rooms' ), array( 'littlehotelier.com' ) ),
		array( 'lodgify', 'Lodgify', array( 'rooms' ), array( 'lodgify.com' ) ),
		array( 'beds24', 'Beds24', array( 'rooms' ), array( 'beds24.com' ) ),
		array( 'sirvoy', 'Sirvoy', array( 'rooms' ), array( 'sirvoy.com' ) ),
		array( 'mews', 'Mews', array( 'rooms' ), array( 'mews.com', 'mews.li' ) ),
		array( 'guesty', 'Guesty', array( 'rooms' ), array( 'guesty.com', 'guestybookings.com' ) ),
		array( 'hostaway', 'Hostaway', array( 'rooms' ), array( 'hostaway.com' ) ),
		array( 'airbnb', 'Airbnb', array( 'rooms' ), array( 'airbnb.com', 'airbnb.ca', 'airbnb.co.uk', 'airbnb.com.au' ) ),
		array( 'booking', 'Booking.com', array( 'rooms' ), array( 'booking.com' ) ),
		array( 'vrbo', 'Vrbo', array( 'rooms' ), array( 'vrbo.com' ) ),
		// Tickets and private events.
		array( 'eventbrite', 'Eventbrite', array( 'tickets' ), array( 'eventbrite.com', 'eventbrite.ca', 'eventbrite.co.uk', 'eventbrite.com.au' ) ),
		array( 'tickettailor', 'Ticket Tailor', array( 'tickets' ), array( 'tickettailor.com' ) ),
		array( 'tripleseat', 'Tripleseat', array( 'events' ), array( 'tripleseat.com' ) ),
	);

	$providers = array();
	foreach ( $rows as $row ) {
		$providers[ $row[0] ] = array(
			'label' => $row[1],
			'kinds' => $row[2],
			'hosts' => $row[3],
		);
	}

	/**
	 * Add, remove or rename providers.
	 *
	 * @param array<string, array{label: string, kinds: array<int, string>, hosts: array<int, string>}> $providers Providers by slug.
	 */
	return (array) apply_filters( 'cobble_providers', $providers );
}

/**
 * Which provider a link belongs to, from its host.
 *
 * @param string $url A link the owner pasted.
 * @return array{slug: string, label: string}|null Null when the host is not a known provider.
 */
function cobble_provider_for_url( $url ) {
	$host = strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) );
	if ( '' === $host ) {
		return null;
	}
	foreach ( cobble_providers() as $slug => $provider ) {
		foreach ( (array) $provider['hosts'] as $known ) {
			if ( $host === $known || str_ends_with( $host, '.' . $known ) ) {
				return array(
					'slug'  => (string) $slug,
					'label' => (string) $provider['label'],
				);
			}
		}
	}
	return null;
}

/**
 * Is this a link a visitor can safely be sent to? Only http(s) with a host; no javascript: or data: links.
 *
 * @param string $url Link.
 * @return bool
 */
function cobble_is_web_link( $url ) {
	$parts = wp_parse_url( (string) $url );
	return is_array( $parts ) && ! empty( $parts['host'] ) && isset( $parts['scheme'] ) && in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true );
}

/**
 * Ordering links for a location: the main "Order online" link first, then any extra links
 * (a second ordering system, delivery marketplaces). Each link is named after its provider.
 *
 * @param int $location_id Location post ID.
 * @return array<int, array{url: string, label: string, provider: string}>
 */
function cobble_order_links( $location_id ) {
	$rows   = array( array( 'url' => (string) get_post_meta( $location_id, 'cobble_order_url', true ), 'label' => '' ) );
	$extras = get_post_meta( $location_id, 'cobble_order_links', true );
	foreach ( is_array( $extras ) ? $extras : array() as $row ) {
		if ( is_array( $row ) ) {
			$rows[] = array(
				'url'   => (string) ( $row['url'] ?? '' ),
				'label' => (string) ( $row['label'] ?? '' ),
			);
		}
	}

	$links = array();
	$seen  = array();
	foreach ( $rows as $row ) {
		$url = $row['url'];
		if ( '' === $url || isset( $seen[ $url ] ) || ! cobble_is_web_link( $url ) ) {
			continue;
		}
		$seen[ $url ] = true;
		$provider     = cobble_provider_for_url( $url );
		$name         = $provider ? $provider['label'] : '';
		if ( '' !== $row['label'] ) {
			$label = $row['label'];
		} elseif ( '' !== $name ) {
			/* translators: %s: ordering provider, such as Toast or DoorDash. */
			$label = sprintf( __( 'Order on %s', 'cobbleandcandle-core' ), $name );
		} else {
			$label = __( 'Order online', 'cobbleandcandle-core' );
		}
		$links[] = array(
			'url'      => $url,
			'label'    => $label,
			'provider' => $name,
		);
	}
	return $links;
}

/**
 * Whether a page allows itself to be shown in a frame, from its response headers.
 *
 * @param array<string, string>|\ArrayAccess $headers Lower-cased response headers.
 * @return bool
 */
function cobble_headers_allow_framing( $headers ) {
	$xfo = strtolower( trim( (string) ( $headers['x-frame-options'] ?? '' ) ) );
	if ( '' !== $xfo && ( str_contains( $xfo, 'deny' ) || str_contains( $xfo, 'sameorigin' ) ) ) {
		return false;
	}
	$csp = strtolower( (string) ( $headers['content-security-policy'] ?? '' ) );
	if ( preg_match( '/frame-ancestors\s+([^;]*)/', $csp, $match ) ) {
		$sources = preg_split( '/\s+/', trim( $match[1] ) );
		if ( in_array( "'none'", $sources, true ) ) {
			return false;
		}
		$site = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		foreach ( $sources as $source ) {
			if ( '*' === $source || 'https:' === $source || 'http:' === $source ) {
				return true;
			}
			$bare = (string) preg_replace( '#^https?://#', '', $source );
			if ( $bare === $site || ( str_starts_with( $bare, '*.' ) && str_ends_with( $site, substr( $bare, 1 ) ) ) ) {
				return true;
			}
		}
		return false;
	}
	return true;
}

/**
 * Check a booking page once and remember the answer, so the page can open it in a frame or as a link.
 * Runs from a scheduled event after the link is saved, never while a visitor waits.
 *
 * @param int $post_id Post ID that holds the booking link (a location).
 */
function cobble_check_booking_frame( $post_id ) {
	if ( ! cobble_is_pro() ) {
		return;
	}
	$url = (string) get_post_meta( $post_id, 'cobble_booking_url', true );
	if ( '' === $url || ! cobble_is_web_link( $url ) ) {
		delete_post_meta( $post_id, 'cobble_booking_frame' );
		return;
	}
	$response = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 6,
			'redirection'         => 3,
			'limit_response_size' => 4096,
			'user-agent'          => 'Mozilla/5.0 (compatible; CobbleBookingCheck/1.0; +' . home_url( '/' ) . ')',
		)
	);
	if ( is_wp_error( $response ) ) {
		return; // Unknown: keep what was there. Try again next time the link is saved.
	}
	$raw     = wp_remote_retrieve_headers( $response );
	$headers = array_change_key_case( method_exists( $raw, 'getAll' ) ? $raw->getAll() : (array) $raw, CASE_LOWER );
	foreach ( $headers as $name => $value ) {
		$headers[ $name ] = is_array( $value ) ? implode( '; ', $value ) : (string) $value;
	}
	update_post_meta( $post_id, 'cobble_booking_frame', md5( $url ) . ':' . ( cobble_headers_allow_framing( $headers ) ? 'yes' : 'no' ) );
}
add_action( 'cobble_check_booking_frame', 'cobble_check_booking_frame' );

/**
 * Re-check the booking page when a location's booking link changes.
 *
 * @param int    $meta_id    Meta ID.
 * @param int    $object_id  Post ID.
 * @param string $meta_key   Meta key.
 */
function cobble_schedule_frame_check( $meta_id, $object_id, $meta_key ) {
	if ( 'cobble_booking_url' === $meta_key && ! wp_next_scheduled( 'cobble_check_booking_frame', array( $object_id ) ) ) {
		wp_schedule_single_event( time() + 5, 'cobble_check_booking_frame', array( $object_id ) );
	}
}
add_action( 'added_post_meta', 'cobble_schedule_frame_check', 10, 3 );
add_action( 'updated_post_meta', 'cobble_schedule_frame_check', 10, 3 );

/**
 * May this location's booking page be shown in a frame? Unknown counts as yes: the page always has a link beside it.
 *
 * @param int    $location_id Location post ID.
 * @param string $url         The booking link in use.
 * @return bool
 */
function cobble_booking_is_frameable( $location_id, $url ) {
	$stored = (string) get_post_meta( $location_id, 'cobble_booking_frame', true );
	return md5( (string) $url ) . ':no' !== $stored;
}

/**
 * The name shown for a location's booking system: from the link when it is a known provider, else from the mode.
 *
 * @param string $url  Booking page link.
 * @param string $mode Booking mode (opentable, resy, provider, native, call).
 * @return string Empty when unknown.
 */
function cobble_booking_provider_label( $url, $mode ) {
	$provider = cobble_provider_for_url( $url );
	if ( $provider ) {
		return $provider['label'];
	}
	return array(
		'opentable' => 'OpenTable',
		'resy'      => 'Resy',
	)[ $mode ] ?? '';
}
