<?php
/**
 * Outgoing webhook: tell another system (Zapier, Make, n8n, a CRM, a booking tool) when a guest
 * sends a table request, a private dining inquiry, a message or a room booking request.
 *
 * One URL and one secret in Settings → Theme Settings → Brand. Each event is queued with WP-Cron so the guest
 * never waits, signed with HMAC-SHA256, and tried once more after five minutes if the first try
 * fails. Results land in the Status log (no guest details are logged).
 *
 * Guest details stay out of the cron option, which WordPress loads on every request: the cron event
 * carries only a delivery id, and the payload waits in a day-long transient until it is sent or
 * dropped. The queue is capped, and the address is checked when it is saved and again when a
 * delivery is sent, not while the guest waits.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Transient that holds a queued payload.
 *
 * @param string $id Delivery id.
 * @return string
 */
function cobble_webhook_payload_key( $id ) {
	return 'cobble_wh_' . sanitize_key( $id );
}

/**
 * Whether a webhook address is set. A cheap check with no network or DNS work, safe to run while a guest
 * waits. Whether the address is actually allowed is decided when it is saved and when a delivery is sent.
 *
 * @return bool
 */
function cobble_webhook_configured() {
	return 0 === stripos( cobble_setting( 'webhook_url' ), 'https://' );
}

/**
 * The webhook address, only when it is a usable HTTPS link. Looks the host up, so use it when saving
 * the setting and when sending, not when queueing.
 *
 * @return string Empty when off or not allowed.
 */
function cobble_webhook_url() {
	$url = cobble_setting( 'webhook_url' );
	return cobble_webhook_configured() && wp_http_validate_url( $url ) ? $url : '';
}

/**
 * Check a webhook address typed in Settings.
 *
 * Returns the address to save. A rejected address shows an error to the owner and the previously saved
 * address is kept; only an empty field clears it. An address that has not changed is kept without a new
 * look-up, so a DNS hiccup during an unrelated save cannot switch a working webhook off.
 *
 * @param string $url   The address after esc_url_raw().
 * @param string $typed What the owner typed.
 * @return string
 */
function cobble_webhook_check_address( $url, $typed ) {
	if ( '' === trim( $typed ) ) {
		return '';
	}
	if ( '' !== $url && cobble_setting( 'webhook_url' ) === $url ) {
		return $url;
	}
	if ( 0 !== stripos( $url, 'https://' ) ) {
		$problem = __( 'The webhook address must start with https://, so it was not saved.', 'cobbleandcandle-core' );
	} elseif ( ! wp_http_validate_url( $url ) ) {
		$problem = __( 'The webhook address is not allowed or its host could not be looked up, so it was not saved. Use a public https:// address.', 'cobbleandcandle-core' );
	} else {
		return $url;
	}
	if ( function_exists( 'add_settings_error' ) ) {
		add_settings_error( 'cobbleandcandle_brand', 'cobble_webhook_url', $problem );
	}
	// Keep what worked: a mistyped new address must not switch a working webhook off. Only an empty field clears it.
	return cobble_setting( 'webhook_url' );
}

/**
 * How many deliveries are waiting in WP-Cron.
 *
 * @return int
 */
function cobble_webhook_pending() {
	$cron = _get_cron_array();
	$n    = 0;
	foreach ( is_array( $cron ) ? $cron : array() as $events ) {
		$n += isset( $events['cobble_send_webhook'] ) ? count( $events['cobble_send_webhook'] ) : 0;
	}
	return $n;
}

/**
 * Drop every waiting delivery and its stored payload (plugin deactivation).
 */
function cobble_webhook_clear_queue() {
	$cron = _get_cron_array();
	foreach ( is_array( $cron ) ? $cron : array() as $events ) {
		foreach ( $events['cobble_send_webhook'] ?? array() as $event ) {
			if ( ! empty( $event['args'][0] ) && is_string( $event['args'][0] ) ) {
				delete_transient( cobble_webhook_payload_key( $event['args'][0] ) );
			}
		}
	}
	wp_unschedule_hook( 'cobble_send_webhook' );
}

/**
 * Queue one event.
 *
 * @param string               $event Event name, e.g. reservation.requested.
 * @param array<string, mixed> $data  Event details.
 */
function cobble_webhook_queue( $event, array $data ) {
	if ( ! cobble_is_pro() || ! cobble_webhook_configured() ) {
		return;
	}
	/**
	 * Filter the event details before they are queued. Return an empty array to skip the event.
	 *
	 * @param array<string, mixed> $data  Event details.
	 * @param string               $event Event name.
	 */
	$data = apply_filters( 'cobble_webhook_payload', $data, $event );
	if ( ! $data ) {
		return;
	}
	/**
	 * Filter how many deliveries may wait at once. A form flood or a dead receiver cannot grow the queue past this.
	 *
	 * @param int $max Default 200.
	 */
	if ( cobble_webhook_pending() >= (int) apply_filters( 'cobble_webhook_max_pending', 200 ) ) {
		if ( false === get_transient( 'cobble_wh_full' ) ) {
			set_transient( 'cobble_wh_full', 1, HOUR_IN_SECONDS );
			cobble_log( 'warning', 'webhook', __( 'The webhook queue is full, so new events are skipped until it drains. Check that the receiving address is up and that WP-Cron is running.', 'cobbleandcandle-core' ) );
		}
		return;
	}
	$payload = array(
		'id'         => wp_generate_uuid4(),
		'event'      => $event,
		'created_at' => gmdate( 'c' ),
		'site'       => array(
			'name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'url'  => home_url( '/' ),
		),
		'data'       => $data,
	);
	// The payload waits in a transient; the cron event carries only its id.
	set_transient( cobble_webhook_payload_key( $payload['id'] ), $payload, DAY_IN_SECONDS );
	if ( ! wp_schedule_single_event( time(), 'cobble_send_webhook', array( $payload['id'], 1 ) ) ) {
		// Nothing will ever run this delivery, so do not leave the guest's details waiting for 24 hours.
		delete_transient( cobble_webhook_payload_key( $payload['id'] ) );
		cobble_log( 'error', 'webhook', __( 'A webhook delivery could not be scheduled, so it was not sent.', 'cobbleandcandle-core' ), array( 'event' => $event ) );
		return;
	}
	spawn_cron();
}

/**
 * Deliver one queued event.
 *
 * @param string $id      Delivery id (the cron event's only data; the payload is in a transient).
 * @param int    $attempt 1 or 2.
 */
function cobble_webhook_send( $id, $attempt = 1 ) {
	$key     = cobble_webhook_payload_key( is_string( $id ) ? $id : '' );
	$payload = is_string( $id ) && '' !== $id ? get_transient( $key ) : false;
	if ( ! is_array( $payload ) || empty( $payload['id'] ) ) {
		if ( is_string( $id ) && '' !== $id ) {
			// A queued delivery only runs once (attempt 2 only follows a failure), so a missing payload means it
			// expired or a persistent object cache dropped it. Say so rather than losing a guest request quietly.
			cobble_log( 'warning', 'webhook', __( 'A queued webhook delivery had expired or was cleared from the cache, so it was not sent.', 'cobbleandcandle-core' ), array( 'attempt' => $attempt ) );
		}
		return;
	}
	if ( ! cobble_webhook_configured() ) {
		delete_transient( $key ); // The owner switched the webhook off while this waited.
		return;
	}
	$body   = wp_json_encode( $payload );
	$secret = cobble_setting( 'webhook_secret' );
	if ( '' === $secret || false === $body ) {
		// Never send with an empty key (anyone could compute that signature) or an empty body. Saving the
		// Connections settings makes a secret; there is nothing to retry until the owner does.
		delete_transient( $key );
		cobble_log(
			'error',
			'webhook',
			'' === $secret
				? __( 'The webhook has no secret, so nothing was sent. Save the Connections settings to make one.', 'cobbleandcandle-core' )
				: __( 'The webhook details could not be encoded, so nothing was sent.', 'cobbleandcandle-core' ),
			array(
				'event'   => $payload['event'] ?? '',
				'attempt' => $attempt,
			)
		);
		return;
	}
	$url       = cobble_webhook_url();
	$timestamp = (string) time();
	$headers   = array(
		'Content-Type'        => 'application/json',
		'User-Agent'          => 'CobbleAndCandle/' . COBBLE_CORE_VERSION,
		'X-Cobble-Event'      => (string) ( $payload['event'] ?? '' ),
		'X-Cobble-Delivery'   => (string) $payload['id'],
		'X-Cobble-Timestamp'  => $timestamp,
		'X-Cobble-Signature'  => 'sha256=' . hash_hmac( 'sha256', $timestamp . '.' . $body, $secret ),
	);
	if ( '' === $url ) {
		// Checked here, not while the guest waited, so a failure is logged and retried instead of lost.
		$response = new WP_Error( 'cobble_webhook_url', __( 'The address is not allowed or its host could not be looked up.', 'cobbleandcandle-core' ) );
	} else {
		$response = wp_safe_remote_post(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 0,
				'headers'     => $headers,
				'body'        => $body,
			)
		);
	}
	$code      = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
	$context   = array(
		'event'   => $payload['event'] ?? '',
		'attempt' => $attempt,
		'http'    => $code,
	);
	if ( $code >= 200 && $code < 300 ) {
		delete_transient( $key );
		update_option( 'cobble_webhook_last', array( 'time' => time(), 'ok' => 1, 'event' => (string) ( $payload['event'] ?? '' ) ), false );
		cobble_log( 'info', 'webhook', __( 'Webhook delivered.', 'cobbleandcandle-core' ), $context );
		return;
	}
	$reason = is_wp_error( $response ) ? $response->get_error_message() : __( 'The address answered with an error.', 'cobbleandcandle-core' );
	if ( $attempt < 2 ) {
		wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, 'cobble_send_webhook', array( $payload['id'], 2 ) );
		cobble_log( 'warning', 'webhook', __( 'Webhook failed; trying again in five minutes.', 'cobbleandcandle-core' ) . ' ' . $reason, $context );
		return;
	}
	delete_transient( $key );
	update_option( 'cobble_webhook_last', array( 'time' => time(), 'ok' => 0, 'event' => (string) ( $payload['event'] ?? '' ) ), false );
	cobble_log( 'error', 'webhook', __( 'Webhook failed twice and was dropped.', 'cobbleandcandle-core' ) . ' ' . $reason, $context );
}
add_action( 'cobble_send_webhook', 'cobble_webhook_send', 10, 2 );

/**
 * House details for a payload.
 *
 * @param int $location_id Location ID, or 0.
 * @return array<string, mixed>
 */
function cobble_webhook_location( $location_id ) {
	return array(
		'id'   => (int) $location_id,
		'name' => $location_id ? cobble_plain_title( $location_id ) : '',
	);
}

/**
 * Table request.
 *
 * Skipped when neither the email nor the stored copy worked: the guest is shown an error and will try
 * again, so sending now would pass on the same request twice.
 *
 * @param array<string, mixed> $r      Sanitized request from cobble_reservation_requested.
 * @param bool                 $sent   Whether wp_mail() succeeded.
 * @param bool                 $stored Whether the request was kept under Messages.
 */
function cobble_webhook_on_reservation( $r, $sent = true, $stored = true ) {
	if ( ! $sent && ! $stored ) {
		return;
	}
	cobble_webhook_queue(
		'reservation.requested',
		array(
			'location'  => cobble_webhook_location( (int) $r['location'] ),
			'date'      => $r['date'],
			'time'      => $r['time'],
			'party'     => (int) $r['party'],
			'seating'   => $r['seating_label'],
			'occasion'  => $r['occasion_label'],
			'name'      => $r['name'],
			'phone'     => $r['phone'],
			'email'     => $r['email'],
			'requests'  => $r['requests'],
			'newsletter' => ! empty( $r['news'] ),
		)
	);
}
add_action( 'cobble_reservation_requested', 'cobble_webhook_on_reservation', 10, 3 );

/**
 * Private dining inquiry or contact message that was accepted (emailed or kept). Fires from the form
 * handlers, so it does not depend on the message being stored.
 *
 * @param string $event    inquiry.received | contact.received.
 * @param string $subject  Subject.
 * @param string $body     Plain-text body.
 * @param string $email    Sender email.
 * @param int    $location House ID, or 0.
 */
function cobble_webhook_on_message( $event, $subject, $body, $email, $location ) {
	cobble_webhook_queue(
		$event,
		array(
			'location' => cobble_webhook_location( (int) $location ),
			'subject'  => $subject,
			'email'    => $email,
			'message'  => $body,
		)
	);
}

/**
 * Private dining inquiry.
 *
 * @param string $subject  Subject.
 * @param string $body     Plain-text body.
 * @param string $email    Sender email.
 * @param int    $location House ID, or 0.
 */
function cobble_webhook_on_inquiry( $subject, $body, $email, $location ) {
	cobble_webhook_on_message( 'inquiry.received', $subject, $body, $email, $location );
}
add_action( 'cobble_inquiry_requested', 'cobble_webhook_on_inquiry', 10, 4 );

/**
 * Contact message.
 *
 * @param string $subject  Subject.
 * @param string $body     Plain-text body.
 * @param string $email    Sender email.
 * @param int    $location House ID, or 0.
 */
function cobble_webhook_on_contact( $subject, $body, $email, $location ) {
	cobble_webhook_on_message( 'contact.received', $subject, $body, $email, $location );
}
add_action( 'cobble_contact_requested', 'cobble_webhook_on_contact', 10, 4 );

/**
 * Room booking request.
 *
 * @param int $booking_id Booking post ID.
 */
function cobble_webhook_on_booking( $booking_id ) {
	$meta    = static fn( $key ) => get_post_meta( $booking_id, $key, true );
	$room_id = (int) $meta( 'cobble_room' );
	cobble_webhook_queue(
		'booking.requested',
		array(
			'booking_id' => (int) $booking_id,
			'room'       => array(
				'id'   => $room_id,
				'name' => $room_id ? cobble_plain_title( $room_id ) : '',
			),
			'check_in'   => $meta( 'cobble_check_in' ),
			'check_out'  => $meta( 'cobble_check_out' ),
			'guests'     => (int) $meta( 'cobble_guests' ),
			'name'       => $meta( 'cobble_name' ),
			'email'      => $meta( 'cobble_email' ),
			'phone'      => $meta( 'cobble_phone' ),
			'message'    => $meta( 'cobble_message' ),
			'total'      => (float) $meta( 'cobble_total' ),
		)
	);
}
add_action( 'cobble_room_booking_requested', 'cobble_webhook_on_booking' );
