<?php
/**
 * Event extras: "Add to calendar" (.ics) downloads and Event structured data (HANDOFF §10).
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Start and end of an event as site-timezone dates. Without an end, events last three hours.
 *
 * @param int $event_id Event post ID.
 * @return array{0: \DateTimeImmutable, 1: \DateTimeImmutable}|null
 */
function cobble_event_times( $event_id ) {
	$start = date_create_immutable( (string) get_post_meta( $event_id, 'cobble_start', true ), wp_timezone() );
	if ( ! $start || '' === (string) get_post_meta( $event_id, 'cobble_start', true ) ) {
		return null;
	}
	$end_meta = (string) get_post_meta( $event_id, 'cobble_end', true );
	$end      = '' !== $end_meta ? date_create_immutable( $end_meta, wp_timezone() ) : false;
	return array( $start, $end && $end > $start ? $end : $start->modify( '+3 hours' ) );
}

/**
 * Link that downloads an event as an .ics file.
 *
 * @param int $event_id Event post ID.
 * @return string
 */
function cobble_event_ics_url( $event_id ) {
	return add_query_arg( 'cobble_ics', '1', get_permalink( $event_id ) );
}

/**
 * Escape text for an iCalendar property value (RFC 5545 §3.3.11).
 *
 * @param string $text Text.
 * @return string
 */
function cobble_ics_text( $text ) {
	$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
	return str_replace( array( '\\', ';', ',', "\r\n", "\r", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n', '\n' ), $text );
}

/**
 * Serve ?cobble_ics=1 on a single event as a calendar file.
 */
function cobble_serve_event_ics() {
	if ( ! cobble_is_pro() ) {
		return;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only download.
	// cc_ics: calendar links shared before the 1.0 prefix change keep working.
	if ( ( ! isset( $_GET['cobble_ics'] ) && ! isset( $_GET['cc_ics'] ) ) || ! is_singular( 'cobble_event' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only download.
		return;
	}
	$id    = get_queried_object_id();
	$times = cobble_event_times( $id );
	if ( ! $times ) {
		return;
	}
	$utc      = new \DateTimeZone( 'UTC' );
	$location = (int) get_post_meta( $id, 'cobble_location', true );
	$place    = $location && function_exists( 'cobble_location' ) ? cobble_location( $location ) : array();
	$where    = $place ? trim( $place['name'] . ', ' . $place['address'], ', ' ) : '';
	$lines    = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//Cobble & Candle Core//EN',
		'CALSCALE:GREGORIAN',
		'BEGIN:VEVENT',
		'UID:event-' . $id . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
		'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
		'DTSTART:' . $times[0]->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
		'DTEND:' . $times[1]->setTimezone( $utc )->format( 'Ymd\THis\Z' ),
		'SUMMARY:' . cobble_ics_text( get_the_title( $id ) ),
		'DESCRIPTION:' . cobble_ics_text( get_the_excerpt( $id ) . "\n\n" . get_permalink( $id ) ),
		'LOCATION:' . cobble_ics_text( $where ),
		'URL:' . get_permalink( $id ),
		'END:VEVENT',
		'END:VCALENDAR',
	);

	nocache_headers();
	header( 'X-Robots-Tag: noindex' );
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( get_post_field( 'post_name', $id ) ) . '.ics"' );
	echo implode( "\r\n", $lines ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/calendar body, values escaped by cobble_ics_text().
	exit;
}
add_action( 'template_redirect', 'cobble_serve_event_ics' );

/**
 * Schema.org Event for a single event page.
 *
 * @param int $event_id Event post ID.
 * @return array<string, mixed>
 */
function cobble_event_schema( $event_id ) {
	$times = cobble_event_times( $event_id );
	if ( ! $times ) {
		return array();
	}
	$schema = array(
		'@context'            => 'https://schema.org',
		'@type'               => 'Event',
		'name'                => cobble_plain_title( $event_id ),
		'description'         => wp_strip_all_tags( get_the_excerpt( $event_id ) ),
		'url'                 => get_permalink( $event_id ),
		'startDate'           => $times[0]->format( DATE_ATOM ),
		'endDate'             => $times[1]->format( DATE_ATOM ),
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
		'organizer'           => array( '@id' => home_url( '/#organization' ) ),
	);
	$image  = get_the_post_thumbnail_url( $event_id, 'full' );
	if ( $image ) {
		$schema['image'] = array( $image );
	}
	$location = (int) get_post_meta( $event_id, 'cobble_location', true );
	if ( $location ) {
		$schema['location'] = array(
			'@type'   => 'Restaurant',
			'@id'     => get_permalink( $location ) . '#restaurant',
			'name'    => cobble_plain_title( $location ),
			'address' => array_filter(
				array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => (string) get_post_meta( $location, 'cobble_street', true ),
					'addressLocality' => (string) get_post_meta( $location, 'cobble_locality', true ),
					'addressRegion'   => (string) get_post_meta( $location, 'cobble_region', true ),
					'postalCode'      => (string) get_post_meta( $location, 'cobble_postcode', true ),
					'addressCountry'  => (string) get_post_meta( $location, 'cobble_country', true ),
				)
			),
		);
	}
	// Prices are free text ("$145 pp"); structured data needs the number.
	$price_text = (string) get_post_meta( $event_id, 'cobble_price', true );
	$free       = (bool) preg_match( '/\b(free|no cover)\b/i', $price_text );
	if ( $free || preg_match( '/\d+(?:[.,]\d{1,2})?/', $price_text, $price ) ) {
		$booking          = (string) get_post_meta( $event_id, 'cobble_booking_url', true );
		$schema['offers'] = array(
			'@type'         => 'Offer',
			'price'         => $free ? '0' : str_replace( ',', '.', $price[0] ),
			/** ISO 4217 currency for event prices. */
			'priceCurrency' => (string) apply_filters( 'cobble_currency', 'USD' ),
			'url'           => '' !== $booking ? $booking : get_permalink( $event_id ),
			'availability'  => cobble_event_offer_availability( $event_id ),
			'validFrom'     => get_the_date( DATE_ATOM, $event_id ),
		);
	}
	// Status, how people attend, host, the Facebook event and ticket types.
	$status = (string) get_post_meta( $event_id, 'cobble_status', true );
	if ( 'cancelled' === $status ) {
		$schema['eventStatus'] = 'https://schema.org/EventCancelled';
	} elseif ( 'postponed' === $status ) {
		$schema['eventStatus'] = 'https://schema.org/EventPostponed';
	}
	$mode   = (string) get_post_meta( $event_id, 'cobble_mode', true );
	$online = esc_url_raw( (string) get_post_meta( $event_id, 'cobble_online_url', true ) );
	if ( in_array( $mode, array( 'online', 'hybrid' ), true ) ) {
		$schema['eventAttendanceMode'] = 'online' === $mode ? 'https://schema.org/OnlineEventAttendanceMode' : 'https://schema.org/MixedEventAttendanceMode';
		if ( '' !== $online ) {
			$virtual            = array(
				'@type' => 'VirtualLocation',
				'url'   => $online,
			);
			$schema['location'] = 'online' === $mode || empty( $schema['location'] ) ? $virtual : array( $schema['location'], $virtual );
		}
	}
	$host = (string) get_post_meta( $event_id, 'cobble_host', true );
	if ( '' !== $host ) {
		$schema['organizer'] = array(
			'@type' => 'Organization',
			'name'  => $host,
		);
	}
	$facebook = esc_url_raw( (string) get_post_meta( $event_id, 'cobble_facebook_url', true ) );
	if ( '' !== $facebook ) {
		$schema['sameAs'] = $facebook;
	}
	$sales_end = (string) get_post_meta( $event_id, 'cobble_sales_end', true );
	$closes    = '' !== $sales_end ? date_create_immutable( $sales_end, wp_timezone() ) : false;
	$offers    = array();
	foreach ( (array) get_post_meta( $event_id, 'cobble_tiers', true ) as $tier ) {
		$tier    = (array) $tier;
		$name    = trim( (string) ( $tier['name'] ?? '' ) );
		$text    = (string) ( $tier['price'] ?? '' );
		$is_free = (bool) preg_match( '/\b(free|no cover)\b/i', $text );
		if ( '' === $name || ( ! $is_free && ! preg_match( '/\d+(?:[.,]\d{1,2})?/', $text, $tier_price ) ) ) {
			continue;
		}
		$booking  = (string) get_post_meta( $event_id, 'cobble_booking_url', true );
		$offers[] = array_filter(
			array(
				'@type'         => 'Offer',
				'name'          => $name,
				'price'         => $is_free ? '0' : str_replace( ',', '.', $tier_price[0] ),
				'priceCurrency' => (string) apply_filters( 'cobble_currency', 'USD' ),
				'url'           => '' !== $booking ? $booking : get_permalink( $event_id ),
				'availability'  => cobble_event_offer_availability( $event_id ),
				'validThrough'  => $closes ? $closes->format( DATE_ATOM ) : '',
			)
		);
	}
	if ( $offers ) {
		$schema['offers'] = $offers;
	}
	/**
	 * Filter an event's structured data.
	 *
	 * @param array<string, mixed> $schema   Schema.org Event.
	 * @param int                  $event_id Event post ID.
	 */
	return (array) apply_filters( 'cobble_event_schema', $schema, $event_id );
}

/**
 * Map the free-text availability ("Sold out", "Waitlist", "12 seats left") to schema.org.
 *
 * @param string $text Availability text.
 * @return string
 */
function cobble_event_availability( $text ) {
	if ( preg_match( '/sold\s*out|full/i', $text ) ) {
		return 'https://schema.org/SoldOut';
	}
	if ( preg_match( '/wait\s*list|few|left|last/i', $text ) ) {
		return 'https://schema.org/LimitedAvailability';
	}
	return 'https://schema.org/InStock';
}

/**
 * The service a tickets or event link goes to ("Eventbrite", "Facebook"...), or an empty string for any other site.
 *
 * @param string $url Link.
 * @return string
 */
function cobble_event_provider( $url ) {
	$host = (string) preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( (string) $url, PHP_URL_HOST ) ) );
	/**
	 * Services a tickets link can go to: part of the host name => the name shown on the button.
	 *
	 * @param array<string, string> $providers Host fragment => name.
	 */
	$providers = (array) apply_filters(
		'cobble_event_providers',
		array(
			'eventbrite.'      => 'Eventbrite',
			'facebook.com'     => 'Facebook',
			'fb.me'            => 'Facebook',
			'meetup.com'       => 'Meetup',
			'lu.ma'            => 'Luma',
			'ticketmaster.'    => 'Ticketmaster',
			'dice.fm'          => 'DICE',
			'tickettailor.com' => 'Ticket Tailor',
			'humanitix.com'    => 'Humanitix',
			'ticketleap.com'   => 'Ticketleap',
			'universe.com'     => 'Universe',
			'exploretock.com'  => 'Tock',
			'opentable.'       => 'OpenTable',
			'resy.com'         => 'Resy',
			'seetickets.'      => 'See Tickets',
			'etix.com'         => 'Etix',
		)
	);
	foreach ( $providers as $needle => $name ) {
		if ( '' !== $host && false !== strpos( $host, (string) $needle ) ) {
			return (string) $name;
		}
	}
	return '';
}

/**
 * Most guests one sign-up can hold.
 *
 * @return int
 */
function cobble_event_signup_max() {
	/**
	 * Most guests one sign-up on an event page can hold.
	 *
	 * @param int $max Default 10.
	 */
	return max( 1, (int) apply_filters( 'cobble_event_signup_max', 10 ) );
}

/**
 * Guests signed up for an event on its page (the sum of its kept sign-ups, not the sign-ups on another site).
 *
 * @param int $event_id Event post ID.
 * @return int
 */
function cobble_event_signup_total( $event_id ) {
	$event_id = (int) $event_id;
	$cached   = wp_cache_get( 'signups_' . $event_id, 'cobble_events' );
	if ( false !== $cached ) {
		return (int) $cached;
	}
	global $wpdb;
	$sql = "SELECT SUM(CAST(g.meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} g
		INNER JOIN {$wpdb->postmeta} e ON e.post_id = g.post_id AND e.meta_key = 'cobble_event' AND e.meta_value = %s
		INNER JOIN {$wpdb->posts} p ON p.ID = g.post_id AND p.post_type = 'cobble_message' AND p.post_status <> 'trash'
		WHERE g.meta_key = 'cobble_guests'";
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- one prepared sum for this event, cached for the request just below; the table names are $wpdb properties.
	$total = (int) $wpdb->get_var( $wpdb->prepare( $sql, (string) $event_id ) );
	wp_cache_set( 'signups_' . $event_id, $total, 'cobble_events' );
	return $total;
}

/**
 * Seats still free when the event takes sign-ups on its page and has a seat count. Null when that does not apply.
 *
 * @param int $event_id Event post ID.
 * @return int|null
 */
function cobble_event_seats_left( $event_id ) {
	$capacity = (int) get_post_meta( $event_id, 'cobble_capacity', true );
	if ( ! get_post_meta( $event_id, 'cobble_signup', true ) || $capacity < 1 ) {
		return null;
	}
	return max( 0, $capacity - cobble_event_signup_total( $event_id ) );
}

/**
 * Where an event stands: open, sold_out, closed (registration has closed), past, cancelled or postponed.
 *
 * @param int $event_id Event post ID.
 * @return string
 */
function cobble_event_state( $event_id ) {
	$status = (string) get_post_meta( $event_id, 'cobble_status', true );
	if ( in_array( $status, array( 'cancelled', 'postponed' ), true ) ) {
		return $status;
	}
	$now   = new \DateTimeImmutable( 'now', wp_timezone() );
	$times = cobble_event_times( $event_id );
	if ( $times && $times[1] < $now ) {
		return 'past';
	}
	$left = cobble_event_seats_left( $event_id );
	if ( 'https://schema.org/SoldOut' === cobble_event_availability( (string) get_post_meta( $event_id, 'cobble_availability', true ) ) || 0 === $left ) {
		return 'sold_out';
	}
	$sales_end = (string) get_post_meta( $event_id, 'cobble_sales_end', true );
	$closes    = '' !== $sales_end ? date_create_immutable( $sales_end, wp_timezone() ) : false;
	return $closes && $closes < $now ? 'closed' : 'open';
}

/**
 * "Add to Google Calendar" link: opens Google's own pre-filled event form. Only the basic parameters are used (action,
 * text, dates, details, location); Google does not publish a full reference for this link.
 *
 * @param int $event_id Event post ID.
 * @return string Empty when the event has no start time.
 */
function cobble_event_google_calendar_url( $event_id ) {
	$times = cobble_event_times( $event_id );
	if ( ! $times ) {
		return '';
	}
	$utc      = new \DateTimeZone( 'UTC' );
	$location = (int) get_post_meta( $event_id, 'cobble_location', true );
	$place    = $location && function_exists( 'cobble_location' ) ? cobble_location( $location ) : array();
	$where    = $place ? trim( $place['name'] . ', ' . $place['address'], ', ' ) : '';
	$details  = trim( wp_strip_all_tags( get_the_excerpt( $event_id ) ) . "\n\n" . get_permalink( $event_id ) );
	return 'https://calendar.google.com/calendar/render?action=TEMPLATE'
		. '&text=' . rawurlencode( wp_strip_all_tags( cobble_plain_title( $event_id ) ) )
		. '&dates=' . $times[0]->setTimezone( $utc )->format( 'Ymd\THis\Z' ) . '/' . $times[1]->setTimezone( $utc )->format( 'Ymd\THis\Z' )
		. '&details=' . rawurlencode( $details )
		. '&location=' . rawurlencode( $where );
}

/**
 * Who an event's sign-ups and questions go to: the event's location email, else the site admin.
 *
 * @param int $event_id Event post ID.
 * @return string
 */
function cobble_event_recipient( $event_id ) {
	$location = (int) get_post_meta( $event_id, 'cobble_location', true );
	$to       = $location ? sanitize_email( (string) get_post_meta( $location, 'cobble_email', true ) ) : '';
	$to       = '' !== $to ? $to : (string) get_option( 'admin_email' );
	/**
	 * Where an event's sign-ups and questions are emailed.
	 *
	 * @param string $to       Email address.
	 * @param int    $event_id Event post ID.
	 */
	return (string) apply_filters( 'cobble_event_recipient', $to, $event_id );
}

/**
 * Send the visitor back to the event's own page (never to the referrer) with a status flag and an anchor.
 *
 * @param int    $event_id Event post ID.
 * @param string $param    Query argument: signup or question.
 * @param string $status   sent, invalid, expired, busy, closed, full or error.
 * @param string $anchor   Element id.
 */
function cobble_event_form_done( $event_id, $param, $status, $anchor ) {
	$public = $event_id && 'cobble_event' === get_post_type( $event_id ) && 'publish' === get_post_status( $event_id );
	$back   = $public ? get_permalink( $event_id ) : home_url( '/' );
	wp_safe_redirect( add_query_arg( $param, $status, $back ) . '#' . $anchor );
	exit;
}

/**
 * Is this event one a visitor may send a form about? Published, not password-locked.
 *
 * @param int $event_id Event post ID.
 * @return bool
 */
function cobble_event_accepts_forms( $event_id ) {
	return $event_id && 'cobble_event' === get_post_type( $event_id ) && 'publish' === get_post_status( $event_id ) && ! post_password_required( $event_id );
}

/**
 * Handle a sign-up from an event page: it is a request the venue confirms, kept in Messages and emailed.
 */
function cobble_handle_event_signup() {
	$event_id = isset( $_POST['cobble_event'] ) ? absint( $_POST['cobble_event'] ) : 0;
	$done     = static function ( $status ) use ( $event_id ) {
		cobble_event_form_done( $event_id, 'signup', $status, 'signup' );
	};
	if ( ! isset( $_POST['cobble_event_signup_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cobble_event_signup_nonce'] ) ), 'cobble_event_signup' ) ) {
		$done( 'expired' );
	}
	// Honeypot: real visitors never see or fill this field.
	if ( ! empty( $_POST['cobble_website'] ) ) {
		$done( 'sent' );
	}
	if ( cobble_form_rate_limited( 'event_signup' ) ) {
		$done( 'busy' );
	}
	if ( ! cobble_event_accepts_forms( $event_id ) || ! get_post_meta( $event_id, 'cobble_signup', true ) ) {
		$done( 'invalid' );
	}
	if ( 'open' !== cobble_event_state( $event_id ) ) {
		$done( 'closed' );
	}

	$name    = isset( $_POST['cobble_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cobble_name'] ) ) : '';
	$email   = isset( $_POST['cobble_email'] ) ? sanitize_email( wp_unslash( $_POST['cobble_email'] ) ) : '';
	$phone   = isset( $_POST['cobble_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['cobble_phone'] ) ) : '';
	$notes   = isset( $_POST['cobble_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cobble_notes'] ) ) : '';
	$guests  = isset( $_POST['cobble_guests'] ) ? absint( $_POST['cobble_guests'] ) : 0;
	$consent = ! empty( $_POST['cobble_consent'] );
	$valid   = $consent && ! cobble_over_limit( array( array( $name, 200 ), array( $email, 254 ), array( $phone, 40 ), array( $notes, 2000 ) ) )
		&& '' !== $name && is_email( $email ) && $guests >= 1 && $guests <= cobble_event_signup_max();
	if ( ! $valid ) {
		$done( 'invalid' );
	}
	$left = cobble_event_seats_left( $event_id );
	if ( null !== $left && $guests > $left ) {
		$done( 'full' );
	}

	$times    = cobble_event_times( $event_id );
	$location = (int) get_post_meta( $event_id, 'cobble_location', true );
	$title    = cobble_plain_title( $event_id );
	/* translators: 1: event title, 2: sender name */
	$subject = sprintf( __( 'Event sign-up: %1$s from %2$s', 'cobbleandcandle-core' ), $title, $name );
	$body    = implode(
		"\n",
		array(
			__( 'Event', 'cobbleandcandle-core' ) . ': ' . $title,
			__( 'When', 'cobbleandcandle-core' ) . ': ' . ( $times ? wp_date( 'l j F Y, g:i a', $times[0]->getTimestamp() ) : '—' ),
			__( 'Where', 'cobbleandcandle-core' ) . ': ' . ( $location ? cobble_plain_title( $location ) : '—' ),
			__( 'Name', 'cobbleandcandle-core' ) . ': ' . $name,
			__( 'Email', 'cobbleandcandle-core' ) . ': ' . $email,
			__( 'Phone', 'cobbleandcandle-core' ) . ': ' . ( '' !== $phone ? $phone : '—' ),
			__( 'Guests', 'cobbleandcandle-core' ) . ': ' . $guests,
			'',
			'' !== $notes ? $notes : '—',
			'',
			get_permalink( $event_id ),
		)
	);
	$sent    = wp_mail( cobble_event_recipient( $event_id ), $subject, $body, array( 'Reply-To: ' . cobble_mail_name( $name ) . ' <' . $email . '>' ) );
	$stored  = cobble_store_message( 'event_signup', $subject, $body, $email, $location, $sent );
	if ( $stored ) {
		update_post_meta( $stored, 'cobble_event', $event_id );
		update_post_meta( $stored, 'cobble_guests', $guests );
		wp_cache_delete( 'signups_' . $event_id, 'cobble_events' );
	}
	if ( $sent || $stored ) {
		/**
		 * Fires after an event sign-up was accepted (emailed or kept). Values are sanitized plain text, not HTML-escaped.
		 *
		 * @param int    $event_id Event post ID.
		 * @param string $name     Name.
		 * @param string $email    Email.
		 * @param int    $guests   Guests.
		 * @param string $body     Plain-text body.
		 */
		do_action( 'cobble_event_signup_requested', $event_id, $name, $email, $guests, $body );
	}
	$done( $sent || $stored ? 'sent' : 'error' );
}
add_action( 'admin_post_cobble_event_signup', 'cobble_handle_event_signup' );
add_action( 'admin_post_nopriv_cobble_event_signup', 'cobble_handle_event_signup' );

/**
 * Handle a question about an event: emailed to the venue and kept in Messages.
 */
function cobble_handle_event_question() {
	$event_id = isset( $_POST['cobble_event'] ) ? absint( $_POST['cobble_event'] ) : 0;
	$done     = static function ( $status ) use ( $event_id ) {
		cobble_event_form_done( $event_id, 'question', $status, 'questions' );
	};
	if ( ! isset( $_POST['cobble_event_question_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cobble_event_question_nonce'] ) ), 'cobble_event_question' ) ) {
		$done( 'expired' );
	}
	if ( ! empty( $_POST['cobble_website'] ) ) {
		$done( 'sent' );
	}
	if ( cobble_form_rate_limited( 'event_question' ) ) {
		$done( 'busy' );
	}
	if ( ! cobble_event_accepts_forms( $event_id ) ) {
		$done( 'invalid' );
	}

	$name     = isset( $_POST['cobble_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cobble_name'] ) ) : '';
	$email    = isset( $_POST['cobble_email'] ) ? sanitize_email( wp_unslash( $_POST['cobble_email'] ) ) : '';
	$question = isset( $_POST['cobble_question'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cobble_question'] ) ) : '';
	$consent  = ! empty( $_POST['cobble_consent'] );
	$valid    = $consent && ! cobble_over_limit( array( array( $name, 200 ), array( $email, 254 ), array( $question, 4000 ) ) )
		&& '' !== $name && is_email( $email ) && '' !== $question;
	if ( ! $valid ) {
		$done( 'invalid' );
	}

	$location = (int) get_post_meta( $event_id, 'cobble_location', true );
	$title    = cobble_plain_title( $event_id );
	/* translators: 1: event title, 2: sender name */
	$subject = sprintf( __( 'Question about %1$s from %2$s', 'cobbleandcandle-core' ), $title, $name );
	$body    = implode(
		"\n",
		array(
			__( 'Event', 'cobbleandcandle-core' ) . ': ' . $title,
			__( 'Name', 'cobbleandcandle-core' ) . ': ' . $name,
			__( 'Email', 'cobbleandcandle-core' ) . ': ' . $email,
			'',
			$question,
			'',
			get_permalink( $event_id ),
		)
	);
	$sent    = wp_mail( cobble_event_recipient( $event_id ), $subject, $body, array( 'Reply-To: ' . cobble_mail_name( $name ) . ' <' . $email . '>' ) );
	$stored  = cobble_store_message( 'event_question', $subject, $body, $email, $location, $sent );
	if ( $stored ) {
		update_post_meta( $stored, 'cobble_event', $event_id );
	}
	if ( $sent || $stored ) {
		/**
		 * Fires after an event question was accepted (emailed or kept). Values are sanitized plain text, not HTML-escaped.
		 *
		 * @param int    $event_id Event post ID.
		 * @param string $name     Name.
		 * @param string $email    Email.
		 * @param string $body     Plain-text body.
		 */
		do_action( 'cobble_event_question_received', $event_id, $name, $email, $body );
	}
	$done( $sent || $stored ? 'sent' : 'error' );
}
add_action( 'admin_post_cobble_event_question', 'cobble_handle_event_question' );
add_action( 'admin_post_nopriv_cobble_event_question', 'cobble_handle_event_question' );

/**
 * Schema.org availability for an event's offers: sold out when the event really is (seats used up or a sold-out note),
 * otherwise read from the free-text availability note.
 *
 * @param int $event_id Event post ID.
 * @return string
 */
function cobble_event_offer_availability( $event_id ) {
	if ( 'sold_out' === cobble_event_state( $event_id ) ) {
		return 'https://schema.org/SoldOut';
	}
	return cobble_event_availability( (string) get_post_meta( $event_id, 'cobble_availability', true ) );
}

/**
 * Event sign-ups hold seats as soon as they are sent, so allow fewer of them per address than the other forms.
 *
 * @param int    $limit Sends allowed per address in the window.
 * @param string $form  Form name.
 * @return int
 */
function cobble_event_signup_rate_limit( $limit, $form ) {
	return 'event_signup' === $form ? min( (int) $limit, 3 ) : $limit;
}
add_filter( 'cobble_form_rate_limit', 'cobble_event_signup_rate_limit', 10, 2 );

/**
 * A trashed, restored or deleted sign-up changes the seats taken: forget the cached total for its event.
 *
 * @param int $post_id Message ID.
 */
function cobble_event_signup_cache_reset( $post_id ) {
	if ( 'cobble_message' !== get_post_type( $post_id ) ) {
		return;
	}
	$event_id = (int) get_post_meta( $post_id, 'cobble_event', true );
	if ( $event_id ) {
		wp_cache_delete( 'signups_' . $event_id, 'cobble_events' );
	}
}
add_action( 'trashed_post', 'cobble_event_signup_cache_reset' );
add_action( 'untrashed_post', 'cobble_event_signup_cache_reset' );
add_action( 'before_delete_post', 'cobble_event_signup_cache_reset' );
