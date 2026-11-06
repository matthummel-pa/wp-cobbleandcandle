<?php
/**
 * Support tickets: the "Create a ticket" tab of Settings → Theme Settings.
 *
 * A ticket is a small form (who, what kind of problem, how urgent, what happened). Sending it does two things: it saves
 * the ticket on this site (so the owner has a reference number and a list of what was sent, and a failed email can be
 * sent again), and it emails the support address with the owner as Reply-To, so support answers by simply replying.
 *
 * Only administrators can open the tab. Every action checks a nonce and the capability, input is trimmed and checked
 * against fixed lists, nothing from the form reaches an email header unfiltered, and sending is rate limited. Tickets hold
 * a name, an email address and a message, so they are removed on uninstall only when "Remove data on uninstall" is on,
 * the same as Messages.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the private post type that stores tickets (no screens of its own: the tab lists them).
 */
function cobble_register_ticket_type() {
	register_post_type(
		'cobble_ticket',
		array(
			'labels'              => array(
				'name'          => __( 'Support tickets', 'cobbleandcandle-core' ),
				'singular_name' => __( 'Support ticket', 'cobbleandcandle-core' ),
			),
			'public'              => false,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'can_export'          => false, // Names, emails and messages: not part of Tools → Export.
			'exclude_from_search' => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array( 'title' ),
			'delete_with_user'    => false,
			'capability_type'     => 'post',
		)
	);
}
add_action( 'init', 'cobble_register_ticket_type' );

/**
 * What kind of ticket it is.
 *
 * @return array<string, string> Key => label.
 */
function cobble_ticket_categories() {
	return array(
		'question' => __( 'A question about how something works', 'cobbleandcandle-core' ),
		'bug'      => __( 'Something isn’t working', 'cobbleandcandle-core' ),
		'install'  => __( 'Installing or updating', 'cobbleandcandle-core' ),
		'licence'  => __( 'My licence or account', 'cobbleandcandle-core' ),
		'feature'  => __( 'An idea or feature request', 'cobbleandcandle-core' ),
		'other'    => __( 'Something else', 'cobbleandcandle-core' ),
	);
}

/**
 * How urgent it is.
 *
 * @return array<string, string> Key => label.
 */
function cobble_ticket_priorities() {
	return array(
		'low'    => __( 'Low: when you get a chance', 'cobbleandcandle-core' ),
		'normal' => __( 'Normal', 'cobbleandcandle-core' ),
		'high'   => __( 'High: it is getting in the way of my business', 'cobbleandcandle-core' ),
		'urgent' => __( 'Urgent: my site is down or guests cannot book', 'cobbleandcandle-core' ),
	);
}

/**
 * A short reference the owner and support can quote, such as CC-261106-7K2F.
 *
 * @return string
 */
function cobble_ticket_new_reference() {
	do {
		$reference = 'CC-' . gmdate( 'ymd' ) . '-' . strtoupper( substr( str_replace( array( '0', 'O', '1', 'I', 'L' ), '', strtoupper( md5( wp_generate_uuid4() ) ) ), 0, 4 ) );
		$taken     = get_posts(
			array(
				'post_type'   => 'cobble_ticket',
				'post_status' => 'any',
				'meta_key'    => 'cobble_ticket_ref', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one lookup of a handful of tickets.
				'meta_value'  => $reference, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
	} while ( $taken || strlen( $reference ) < 14 );
	return $reference;
}

/**
 * Remove line breaks and angle brackets from a value that will sit in an email header or subject.
 *
 * @param string $value Text.
 * @return string
 */
function cobble_ticket_header_safe( $value ) {
	return trim( preg_replace( '/[\r\n\t<>"]+/', ' ', wp_strip_all_tags( (string) $value ) ) );
}

/**
 * A form value as a string. An array (or anything else odd) sent in its place becomes an empty string, never an error.
 * The callers clean the value up for what it will be used for.
 *
 * @param string $key Field name.
 * @return string
 */
function cobble_ticket_input( $key ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the handler that calls this has checked the nonce, and every caller sanitizes the result for its own use.
	return ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) ? wp_unslash( $_POST[ $key ] ) : '';
}

/**
 * Plain text from a form: valid UTF-8, no control characters, line endings normalised, cut to a length. Unlike
 * sanitize_text_field() it keeps < and >, so an error message such as "Uncaught Error in <file>" survives. It is only
 * ever printed escaped or put in a plain-text email, never as HTML.
 *
 * @param string $value     Text.
 * @param int    $max       Longest allowed, in characters.
 * @param bool   $multiline Keep line breaks (a message) or fold them into spaces (a subject).
 * @return string
 */
function cobble_ticket_plain( $value, $max, $multiline = false ) {
	$value = wp_check_invalid_utf8( (string) $value );
	$value = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value );
	$value = str_replace( array( "\r\n", "\r" ), "\n", $value );
	if ( ! $multiline ) {
		$value = (string) preg_replace( '/\s+/', ' ', $value );
	}
	return mb_substr( trim( $value ), 0, $max );
}

/**
 * The subject as typed. It lives in post meta because WordPress may rewrite a post's title (on a multisite network, or
 * with DISALLOW_UNFILTERED_HTML) in ways that mangle plain text such as "&" and "<".
 *
 * @param \WP_Post $ticket Ticket.
 * @return string
 */
function cobble_ticket_subject( $ticket ) {
	$subject = (string) get_post_meta( $ticket->ID, 'cobble_ticket_subject', true );
	return '' !== $subject ? $subject : $ticket->post_title;
}

/**
 * The message as typed (post meta, for the same reason as the subject).
 *
 * @param \WP_Post $ticket Ticket.
 * @return string
 */
function cobble_ticket_message( $ticket ) {
	$message = (string) get_post_meta( $ticket->ID, 'cobble_ticket_message', true );
	return '' !== $message ? $message : $ticket->post_content;
}

/**
 * Take the send lock, so two requests at the same moment cannot both pass the rate limit and both send.
 * add_option() fails when the option exists, which makes it a lock that works without an object cache.
 *
 * @return bool Whether this request holds the lock.
 */
function cobble_ticket_lock() {
	if ( add_option( 'cobble_ticket_lock', (string) time(), '', 'no' ) ) {
		return true;
	}
	if ( time() - (int) get_option( 'cobble_ticket_lock', 0 ) > 30 ) { // A request that died while holding it.
		update_option( 'cobble_ticket_lock', (string) time(), false );
		return true;
	}
	return false;
}

/**
 * Release the send lock.
 */
function cobble_ticket_unlock() {
	delete_option( 'cobble_ticket_lock' );
}

/**
 * Send one plain-text email. Some SMTP plugins force HTML mail for every message; that would collapse the line breaks
 * of a ticket, so plain text is asked for again here.
 *
 * @param string        $to      Recipient.
 * @param string        $subject Subject (already free of line breaks).
 * @param string        $body    Body.
 * @param array<string> $headers Headers.
 * @return bool
 */
function cobble_ticket_mail( $to, $subject, $body, array $headers ) {
	$plain = static fn() => 'text/plain';
	add_filter( 'wp_mail_content_type', $plain, 99 );
	$sent = (bool) wp_mail( $to, $subject, $body, $headers );
	remove_filter( 'wp_mail_content_type', $plain, 99 );
	return $sent;
}

/**
 * The send times in a transient, newest hour only.
 *
 * @param string $key Transient name.
 * @return array<int, int>
 */
function cobble_ticket_stamps( $key ) {
	$stamps = get_transient( $key );
	return is_array( $stamps ) ? array_values( array_filter( array_map( 'intval', $stamps ), static fn( $time ) => $time > time() - HOUR_IN_SECONDS ) ) : array();
}

/**
 * Have too many tickets been sent? One every 15 seconds and five an hour per person, and ten an hour from the whole
 * site (every administrator shares that; on a network each site counts for itself).
 *
 * @param int $user_id User.
 * @return string '' when fine, otherwise 'wait' or 'hour'.
 */
function cobble_ticket_throttled( $user_id ) {
	$mine = cobble_ticket_stamps( 'cobble_ticket_rate_' . (int) $user_id );
	$all  = cobble_ticket_stamps( 'cobble_ticket_rate_all' );
	if ( ( $mine && ( time() - max( $mine ) ) < 15 ) || ( $all && ( time() - max( $all ) ) < 5 ) ) {
		return 'wait';
	}
	return ( count( $mine ) >= 5 || count( $all ) >= 10 ) ? 'hour' : '';
}

/**
 * Note that a ticket was just sent.
 *
 * @param int $user_id User.
 */
function cobble_ticket_note_sent( $user_id ) {
	foreach ( array( 'cobble_ticket_rate_' . (int) $user_id, 'cobble_ticket_rate_all' ) as $key ) {
		$stamps   = cobble_ticket_stamps( $key );
		$stamps[] = time();
		set_transient( $key, $stamps, HOUR_IN_SECONDS );
	}
}

/**
 * The plain-text email for a ticket.
 *
 * @param \WP_Post $ticket         Ticket.
 * @param bool     $include_report Add the system report.
 * @return string
 */
function cobble_ticket_email_body( $ticket, $include_report ) {
	global $wp_version;
	// Support reads English whatever language this site or this administrator uses (labels and report).
	$switched = function_exists( 'switch_to_locale' ) && switch_to_locale( 'en_US' );
	$cats  = cobble_ticket_categories();
	$pris  = cobble_ticket_priorities();
	$cat   = (string) get_post_meta( $ticket->ID, 'cobble_ticket_category', true );
	$pri   = (string) get_post_meta( $ticket->ID, 'cobble_ticket_priority', true );
	$page  = (string) get_post_meta( $ticket->ID, 'cobble_ticket_page', true );
	$lines = array(
		'Ticket:   ' . get_post_meta( $ticket->ID, 'cobble_ticket_ref', true ),
		'Priority: ' . ( $pris[ $pri ] ?? $pri ),
		'Type:     ' . ( $cats[ $cat ] ?? $cat ),
		'From:     ' . get_post_meta( $ticket->ID, 'cobble_ticket_name', true ) . ' <' . get_post_meta( $ticket->ID, 'cobble_ticket_email', true ) . '>',
		'Site:     ' . home_url(),
		'Theme:    ' . wp_specialchars_decode( wp_get_theme( get_template() )->get( 'Name' ), ENT_QUOTES ) . ' ' . wp_get_theme( get_template() )->get( 'Version' ) . ' · Core ' . COBBLE_CORE_VERSION,
		'Server:   WordPress ' . $wp_version . ' · PHP ' . PHP_VERSION,
	);
	if ( '' !== $page ) {
		$lines[] = 'Page:     ' . $page;
	}
	$lines[] = 'Sent:     ' . gmdate( 'Y-m-d H:i' ) . ' UTC';
	$lines[] = '';
	$lines[] = 'Subject: ' . cobble_ticket_subject( $ticket );
	$lines[] = '';
	$lines[] = cobble_ticket_message( $ticket );
	if ( $include_report && function_exists( 'cobble_status_report' ) ) {
		$lines[] = '';
		$lines[] = '----- System report -----';
		$lines[] = cobble_status_report();
	}
	$lines[] = '';
	$lines[] = '-- Sent from Settings → Theme Settings → Create a ticket. Reply to this email to answer.';
	if ( $switched ) {
		restore_previous_locale();
	}
	return implode( "\n", $lines );
}

/**
 * Email a saved ticket to support (and, if asked, a copy to the sender). Records whether it went.
 *
 * @param int $ticket_id Post ID.
 * @return bool Whether the email to support was handed to the mailer.
 */
function cobble_ticket_send( $ticket_id ) {
	$ticket = get_post( (int) $ticket_id );
	if ( ! $ticket || 'cobble_ticket' !== $ticket->post_type ) {
		return false;
	}
	$ref     = (string) get_post_meta( $ticket->ID, 'cobble_ticket_ref', true );
	$name    = cobble_ticket_header_safe( (string) get_post_meta( $ticket->ID, 'cobble_ticket_name', true ) );
	$email   = trim( (string) get_post_meta( $ticket->ID, 'cobble_ticket_email', true ) );
	$email   = is_email( $email ) ? $email : ''; // Valid exactly as saved: nothing is repaired on the way into a header.
	$report  = (bool) get_post_meta( $ticket->ID, 'cobble_ticket_report', true );
	$copy    = (bool) get_post_meta( $ticket->ID, 'cobble_ticket_copy', true );
	$subject = sprintf( '[Cobble & Candle %1$s] %2$s', $ref, cobble_ticket_header_safe( cobble_ticket_subject( $ticket ) ) );
	$body    = cobble_ticket_email_body( $ticket, $report );
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	if ( is_email( $email ) ) {
		$headers[] = 'Reply-To: ' . ( '' !== $name ? '"' . $name . '" ' : '' ) . '<' . $email . '>'; // The name has no quotes, brackets or line breaks (cobble_ticket_header_safe).
	}

	$sent = cobble_ticket_mail( cobble_support_email(), $subject, $body, $headers );
	update_post_meta( $ticket->ID, 'cobble_ticket_status', $sent ? 'sent' : 'failed' );
	update_post_meta( $ticket->ID, 'cobble_ticket_tried', time() );

	// The copy goes to the address on the sender's own WordPress account, never to an address typed in the form.
	$author  = get_userdata( (int) $ticket->post_author );
	$copy_to = ( $author && is_email( $author->user_email ) ) ? $author->user_email : '';
	if ( $sent && $copy && '' !== $copy_to && ! get_post_meta( $ticket->ID, 'cobble_ticket_copied', true ) ) {
		$confirm = sprintf(
			/* translators: 1: sender name, 2: ticket reference, 3: support email address, 4: ticket subject, 5: ticket message. */
			__( "Hello %1\$s,\n\nWe received your support ticket %2\$s. Replies come from %3\$s. Here is what you sent:\n\n%4\$s\n\n%5\$s\n", 'cobbleandcandle-core' ),
			$name,
			$ref,
			cobble_support_email(),
			cobble_ticket_subject( $ticket ),
			cobble_ticket_message( $ticket )
		);
		/* translators: %s: ticket reference. */
		$confirm_subject = sprintf( __( '[Cobble & Candle %s] We received your ticket', 'cobbleandcandle-core' ), $ref );
		if ( cobble_ticket_mail( $copy_to, $confirm_subject, $confirm, array( 'Content-Type: text/plain; charset=UTF-8' ) ) ) {
			update_post_meta( $ticket->ID, 'cobble_ticket_copied', 1 );
		}
	}
	if ( ! $sent && function_exists( 'cobble_log' ) ) {
		cobble_log( 'warning', 'ticket', sprintf( 'Ticket %s was saved but the email to support could not be sent.', $ref ) );
	}
	return $sent;
}

/**
 * Back to the ticket tab.
 *
 * @param string               $notice Notice key.
 * @param array<string,string> $extra  More query arguments.
 */
function cobble_ticket_redirect( $notice, array $extra = array() ) {
	wp_safe_redirect( add_query_arg( array_merge( array( 'notice' => $notice ), $extra ), cobble_setup_url( 'ticket' ) ) . '#cobble-ticket-top' );
	exit;
}

/**
 * Handle the form.
 */
function cobble_ticket_submit() {
	check_admin_referer( 'cobble_ticket_submit' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'cobbleandcandle-core' ), '', array( 'response' => 403 ) );
	}
	$user_id = get_current_user_id();

	$cats = cobble_ticket_categories();
	$pris = cobble_ticket_priorities();
	// The address must be valid as typed. sanitize_email() alone would glue a mangled value into a different address.
	$email = trim( sanitize_text_field( cobble_ticket_input( 'cobble_ticket_email' ) ) );
	$email = is_email( $email ) ? sanitize_email( $email ) : '';
	$page  = esc_url_raw( cobble_ticket_input( 'cobble_ticket_page' ), array( 'http', 'https' ) );
	$cat   = sanitize_key( cobble_ticket_input( 'cobble_ticket_category' ) );
	$pri   = sanitize_key( cobble_ticket_input( 'cobble_ticket_priority' ) );
	$data  = array(
		'name'     => mb_substr( cobble_ticket_header_safe( cobble_ticket_plain( cobble_ticket_input( 'cobble_ticket_name' ), 80 ) ), 0, 80 ),
		'email'    => $email,
		'subject'  => cobble_ticket_plain( cobble_ticket_input( 'cobble_ticket_subject' ), 150 ),
		'category' => isset( $cats[ $cat ] ) ? $cat : 'question',
		'priority' => isset( $pris[ $pri ] ) ? $pri : 'normal',
		'page'     => mb_substr( $page, 0, 300 ),
		'message'  => cobble_ticket_plain( cobble_ticket_input( 'cobble_ticket_message' ), 5000, true ),
		'report'   => '' !== cobble_ticket_input( 'cobble_ticket_report' ),
		'copy'     => '' !== cobble_ticket_input( 'cobble_ticket_copy' ),
	);

	$problems = array();
	if ( '' === $data['name'] ) {
		$problems['name'] = __( 'Please enter your name.', 'cobbleandcandle-core' );
	}
	if ( ! is_email( $data['email'] ) ) {
		$problems['email'] = __( 'Please enter an email address we can reply to.', 'cobbleandcandle-core' );
	}
	if ( '' === $data['subject'] ) {
		$problems['subject'] = __( 'Please add a short subject.', 'cobbleandcandle-core' );
	}
	if ( mb_strlen( $data['message'] ) < 15 ) {
		$problems['message'] = __( 'Please tell us a little more: what you did, what you expected and what happened.', 'cobbleandcandle-core' );
	}
	if ( $problems ) {
		set_transient( 'cobble_ticket_draft_' . $user_id, array( 'data' => $data, 'problems' => $problems ), 10 * MINUTE_IN_SECONDS );
		cobble_ticket_redirect( 'ticket-invalid' );
	}

	$limit = cobble_ticket_throttled( $user_id );
	if ( '' !== $limit ) {
		set_transient( 'cobble_ticket_draft_' . $user_id, array( 'data' => $data, 'problems' => array() ), 10 * MINUTE_IN_SECONDS );
		cobble_ticket_redirect( 'wait' === $limit ? 'ticket-wait' : 'ticket-hour' );
	}
	if ( ! cobble_ticket_lock() ) { // Another request is sending right now.
		set_transient( 'cobble_ticket_draft_' . $user_id, array( 'data' => $data, 'problems' => array() ), 10 * MINUTE_IN_SECONDS );
		cobble_ticket_redirect( 'ticket-wait' );
	}

	$ticket_id = wp_insert_post(
		array(
			'post_type'    => 'cobble_ticket',
			'post_status'  => 'private',
			'post_title'   => wp_slash( wp_strip_all_tags( $data['subject'] ) ), // A tidy label with no markup; the exact subject is in meta. wp_insert_post() expects slashed data.
			'post_content' => '', // The message is kept in post meta below: WordPress can rewrite post content (kses) for some users.
			'post_author'  => $user_id,
		),
		true
	);
	if ( is_wp_error( $ticket_id ) || ! $ticket_id ) {
		cobble_ticket_unlock();
		set_transient( 'cobble_ticket_draft_' . $user_id, array( 'data' => $data, 'problems' => array() ), 10 * MINUTE_IN_SECONDS );
		cobble_ticket_redirect( 'ticket-error' );
	}
	$ref = cobble_ticket_new_reference();
	foreach ( array(
		'cobble_ticket_ref'      => $ref,
		'cobble_ticket_subject'  => $data['subject'],
		'cobble_ticket_message'  => $data['message'],
		'cobble_ticket_name'     => $data['name'],
		'cobble_ticket_email'    => $data['email'],
		'cobble_ticket_category' => $data['category'],
		'cobble_ticket_priority' => $data['priority'],
		'cobble_ticket_page'     => $data['page'],
		'cobble_ticket_report'   => $data['report'] ? 1 : 0,
		'cobble_ticket_copy'     => $data['copy'] ? 1 : 0,
		'cobble_ticket_status'   => 'failed',
	) as $key => $value ) {
		update_post_meta( $ticket_id, $key, wp_slash( $value ) ); // Meta values are slashed too: a backslash would be lost.
	}
	cobble_ticket_note_sent( $user_id );
	delete_transient( 'cobble_ticket_draft_' . $user_id );

	$sent = cobble_ticket_send( $ticket_id );
	cobble_ticket_unlock();
	cobble_ticket_redirect( $sent ? 'ticket-sent' : 'ticket-failed', array( 'ticket' => $ref ) );
}
add_action( 'admin_post_cobble_ticket_submit', 'cobble_ticket_submit' );

/**
 * Send a ticket again (when the first email could not be sent).
 */
function cobble_ticket_resend() {
	$ticket_id = isset( $_GET['ticket_id'] ) ? absint( $_GET['ticket_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the nonce is checked on the next line.
	check_admin_referer( 'cobble_ticket_resend_' . $ticket_id );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'cobbleandcandle-core' ), '', array( 'response' => 403 ) );
	}
	$ticket = get_post( $ticket_id );
	if ( ! $ticket || 'cobble_ticket' !== $ticket->post_type ) {
		cobble_ticket_redirect( 'ticket-error' );
	}
	$ref = (string) get_post_meta( $ticket_id, 'cobble_ticket_ref', true );
	if ( 'sent' === get_post_meta( $ticket_id, 'cobble_ticket_status', true ) ) {
		cobble_ticket_redirect( 'ticket-sent', array( 'ticket' => $ref ) ); // Already went: nothing to send again.
	}
	$limit = cobble_ticket_throttled( get_current_user_id() );
	if ( '' !== $limit ) {
		cobble_ticket_redirect( 'wait' === $limit ? 'ticket-wait' : 'ticket-hour' );
	}
	if ( ! cobble_ticket_lock() ) {
		cobble_ticket_redirect( 'ticket-wait' );
	}
	cobble_ticket_note_sent( get_current_user_id() );
	$sent = cobble_ticket_send( $ticket_id );
	cobble_ticket_unlock();
	cobble_ticket_redirect( $sent ? 'ticket-sent' : 'ticket-failed', array( 'ticket' => $ref ) );
}
add_action( 'admin_post_cobble_ticket_resend', 'cobble_ticket_resend' );

/**
 * Remove a ticket from this site's list (it does not unsend anything).
 */
function cobble_ticket_delete() {
	$ticket_id = isset( $_GET['ticket_id'] ) ? absint( $_GET['ticket_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the nonce is checked on the next line.
	check_admin_referer( 'cobble_ticket_delete_' . $ticket_id );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'cobbleandcandle-core' ), '', array( 'response' => 403 ) );
	}
	$ticket = get_post( $ticket_id );
	if ( $ticket && 'cobble_ticket' === $ticket->post_type ) {
		wp_delete_post( $ticket_id, true );
	}
	cobble_ticket_redirect( 'ticket-removed' );
}
add_action( 'admin_post_cobble_ticket_delete', 'cobble_ticket_delete' );

/**
 * The messages shown after sending or failing.
 *
 * @param string $notice Notice key from the address.
 * @param string $ref    Ticket reference from the address.
 * @return string HTML ('' when the notice is not a ticket one).
 */
function cobble_ticket_notice_html( $notice, $ref ) {
	$ref = preg_match( '/^CC-\d{6}-[A-Z0-9]{4}$/', $ref ) ? $ref : '';
	switch ( $notice ) {
		case 'ticket-sent':
			return '<div class="notice notice-success inline" role="status"><p><strong>' . esc_html( sprintf( /* translators: %s: ticket reference. */ __( 'Ticket %s is on its way.', 'cobbleandcandle-core' ), $ref ) ) . '</strong> '
				. esc_html( sprintf( /* translators: %s: support email address. */ __( 'It was emailed to %s. Replies come to the address you gave us. Quote the ticket number if you write again.', 'cobbleandcandle-core' ), cobble_support_email() ) ) . '</p></div>';
		case 'ticket-failed':
			return '<div class="notice notice-warning inline" role="alert"><p><strong>' . esc_html( sprintf( /* translators: %s: ticket reference. */ __( 'Ticket %s is saved, but the email could not be sent from this site.', 'cobbleandcandle-core' ), $ref ) ) . '</strong> '
				. esc_html__( 'This usually means the site has no working email setup. Use Send again in the list below once it is fixed (an SMTP plugin such as WP Mail SMTP does it), or email us yourself with the link there.', 'cobbleandcandle-core' ) . '</p></div>';
		case 'ticket-wait':
			return '<div class="notice notice-warning inline" role="alert"><p>' . esc_html__( 'Please wait a few seconds before sending another ticket.', 'cobbleandcandle-core' ) . '</p></div>';
		case 'ticket-hour':
			return '<div class="notice notice-warning inline" role="alert"><p>' . esc_html__( 'You have reached the hourly limit for tickets from this site. Please wait a while, or reply to the email from your last ticket to add details.', 'cobbleandcandle-core' ) . '</p></div>';
		case 'ticket-error':
			return '<div class="notice notice-error inline" role="alert"><p>' . esc_html__( 'The ticket could not be saved. Please try again.', 'cobbleandcandle-core' ) . '</p></div>';
		case 'ticket-removed':
			return '<div class="notice notice-success inline" role="status"><p>' . esc_html__( 'The ticket was removed from this list.', 'cobbleandcandle-core' ) . '</p></div>';
	}
	return '';
}

/**
 * The "Create a ticket" tab.
 */
function cobble_render_ticket_tab() {
	$user_id = get_current_user_id();
	$user    = wp_get_current_user();
	$cats    = cobble_ticket_categories();
	$pris    = cobble_ticket_priorities();
	$email   = cobble_support_email();

	// What was typed before a problem, or the defaults.
	$draft    = get_transient( 'cobble_ticket_draft_' . $user_id );
	$problems = array();
	$v        = array(
		'name'     => $user->display_name,
		'email'    => $user->user_email,
		'subject'  => '',
		'category' => 'question',
		'priority' => 'normal',
		'page'     => '',
		'message'  => '',
		'report'   => true,
		'copy'     => true,
	);
	if ( is_array( $draft ) && is_array( $draft['data'] ?? null ) ) {
		$v        = array_merge( $v, $draft['data'] );
		$problems = is_array( $draft['problems'] ?? null ) ? $draft['problems'] : array();
		delete_transient( 'cobble_ticket_draft_' . $user_id );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- showing the result of a redirect, nothing is changed.
	$notice = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';
	$ref    = isset( $_GET['ticket'] ) ? sanitize_text_field( wp_unslash( $_GET['ticket'] ) ) : '';
	// phpcs:enable

	$tickets = get_posts(
		array(
			'post_type'   => 'cobble_ticket',
			'post_status' => 'any',
			'numberposts' => 10,
			'orderby'     => 'date',
			'order'       => 'DESC',
		)
	);
	?>
	<div class="cobble-ticket" id="cobble-ticket-top">
		<h2 class="cobble-support-title"><?php esc_html_e( 'Create a ticket', 'cobbleandcandle-core' ); ?></h2>
		<p class="cobble-docs-lede">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: support email address. */
					__( 'Stuck, or want something changed? Tell us here and the ticket is emailed to %s. We reply to the email address you give below.', 'cobbleandcandle-core' ),
					$email
				)
			);
			?>
		</p>

		<?php
		$notice_html = cobble_ticket_notice_html( $notice, $ref );
		// Attributes for a field that has a problem: marked invalid and described by its own message, plus its help text.
		$field_attrs = static function ( $key, $has_help = false ) use ( $problems ) {
			$ids = array();
			if ( $has_help ) {
				$ids[] = 'cobble-ticket-' . $key . '-help';
			}
			if ( isset( $problems[ $key ] ) ) {
				$ids[] = 'cobble-ticket-' . $key . '-error';
			}
			return ( isset( $problems[ $key ] ) ? ' aria-invalid="true"' : '' ) . ( $ids ? ' aria-describedby="' . esc_attr( implode( ' ', $ids ) ) . '"' : '' );
		};
		$field_error = static function ( $key ) use ( $problems ) {
			return isset( $problems[ $key ] ) ? '<p class="cobble-field-error" id="cobble-ticket-' . esc_attr( $key ) . '-error"><strong>' . esc_html( (string) $problems[ $key ] ) . '</strong></p>' : '';
		};
		?>
		<?php if ( '' !== $notice_html || $problems ) : ?>
			<div class="cobble-ticket-alert" id="cobble-ticket-notice" tabindex="-1">
				<?php echo $notice_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped text in cobble_ticket_notice_html(). ?>
				<?php if ( $problems ) : ?>
					<div class="notice notice-error inline">
						<p><strong><?php esc_html_e( 'The ticket was not sent yet:', 'cobbleandcandle-core' ); ?></strong></p>
						<ul class="cobble-docs-list">
							<?php foreach ( $problems as $field => $problem ) : ?>
								<li>
									<?php if ( is_string( $field ) ) : ?>
										<a href="#cobble-ticket-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( (string) $problem ); ?></a>
									<?php else : ?>
										<?php echo esc_html( (string) $problem ); ?>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<p class="description"><?php esc_html_e( 'Quick fixes first: the Support tab has a short checklist, and Tools → Cobble & Candle status finds most problems by itself. Please do not put passwords or guest details in a ticket.', 'cobbleandcandle-core' ); ?></p>

		<p class="description"><span class="cobble-req" aria-hidden="true">*</span> <?php esc_html_e( 'marks a required field.', 'cobbleandcandle-core' ); ?></p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cobble-ticket-form">
			<input type="hidden" name="action" value="cobble_ticket_submit">
			<?php wp_nonce_field( 'cobble_ticket_submit' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="cobble-ticket-name"><?php esc_html_e( 'Your name', 'cobbleandcandle-core' ); ?> <span class="cobble-req" aria-hidden="true">*</span></label></th>
					<td><input type="text" class="regular-text" id="cobble-ticket-name" name="cobble_ticket_name" value="<?php echo esc_attr( (string) $v['name'] ); ?>" maxlength="80" autocomplete="name" required<?php echo $field_attrs( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed ids and escaped text above. ?>><?php echo $field_error( 'name' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed ids and escaped text above. ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="cobble-ticket-email"><?php esc_html_e( 'Your email', 'cobbleandcandle-core' ); ?> <span class="cobble-req" aria-hidden="true">*</span></label></th>
					<td><input type="email" class="regular-text" id="cobble-ticket-email" name="cobble_ticket_email" value="<?php echo esc_attr( (string) $v['email'] ); ?>" autocomplete="email" required<?php echo $field_attrs( 'email', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed ids and escaped text above. ?>>
						<p class="description" id="cobble-ticket-email-help"><?php esc_html_e( 'Where we send our reply.', 'cobbleandcandle-core' ); ?></p><?php echo $field_error( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed ids and escaped text above. ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="cobble-ticket-category"><?php esc_html_e( 'What is it about?', 'cobbleandcandle-core' ); ?></label></th>
					<td><select id="cobble-ticket-category" name="cobble_ticket_category">
						<?php foreach ( $cats as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $v['category'], $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select></td>
				</tr>
				<tr>
					<th scope="row"><label for="cobble-ticket-priority"><?php esc_html_e( 'How urgent is it?', 'cobbleandcandle-core' ); ?></label></th>
					<td><select id="cobble-ticket-priority" name="cobble_ticket_priority">
						<?php foreach ( $pris as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $v['priority'], $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select></td>
				</tr>
				<tr>
					<th scope="row"><label for="cobble-ticket-subject"><?php esc_html_e( 'Subject', 'cobbleandcandle-core' ); ?> <span class="cobble-req" aria-hidden="true">*</span></label></th>
					<td><input type="text" class="large-text" id="cobble-ticket-subject" name="cobble_ticket_subject" value="<?php echo esc_attr( (string) $v['subject'] ); ?>" maxlength="150" required<?php echo $field_attrs( 'subject', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed ids and escaped text above. ?>>
						<p class="description" id="cobble-ticket-subject-help"><?php esc_html_e( 'A few words, such as “Menu import skips my desserts”.', 'cobbleandcandle-core' ); ?></p><?php echo $field_error( 'subject' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed ids and escaped text above. ?></td>
				</tr>
				<tr>
					<th scope="row"><label for="cobble-ticket-page"><?php esc_html_e( 'Page address', 'cobbleandcandle-core' ); ?></label></th>
					<td><input type="url" class="large-text" id="cobble-ticket-page" name="cobble_ticket_page" value="<?php echo esc_attr( (string) $v['page'] ); ?>" maxlength="300" placeholder="https://" aria-describedby="cobble-ticket-page-help">
						<p class="description" id="cobble-ticket-page-help"><?php esc_html_e( 'Optional. The page where it happens, if there is one.', 'cobbleandcandle-core' ); ?></p></td>
				</tr>
				<tr>
					<th scope="row"><label for="cobble-ticket-message"><?php esc_html_e( 'What happened?', 'cobbleandcandle-core' ); ?> <span class="cobble-req" aria-hidden="true">*</span></label></th>
					<td><textarea id="cobble-ticket-message" name="cobble_ticket_message" class="large-text" rows="9" maxlength="5000" required<?php echo $field_attrs( 'message', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed ids and escaped text above. ?>><?php echo esc_textarea( (string) $v['message'] ); ?></textarea>
						<p class="description" id="cobble-ticket-message-help"><?php esc_html_e( 'What you did, what you expected, and what you saw instead. The browser or device helps if it is about how something looks.', 'cobbleandcandle-core' ); ?></p><?php echo $field_error( 'message' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from fixed ids and escaped text above. ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Send with the ticket', 'cobbleandcandle-core' ); ?></th>
					<td><fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Send with the ticket', 'cobbleandcandle-core' ); ?></legend>
						<label class="cobble-check"><input type="checkbox" name="cobble_ticket_report" value="1" <?php checked( ! empty( $v['report'] ) ); ?>> <?php esc_html_e( 'The system report (versions, settings and the checks from the status page; never passwords, email addresses or guest details). It helps us find the cause faster.', 'cobbleandcandle-core' ); ?></label>
						<label class="cobble-check"><input type="checkbox" name="cobble_ticket_copy" value="1" <?php checked( ! empty( $v['copy'] ) ); ?>> <?php echo esc_html( sprintf( /* translators: %s: the email address on the sender's WordPress account. */ __( 'Email me a copy of this ticket (to %s, the address on your WordPress account).', 'cobbleandcandle-core' ), $user->user_email ) ); ?></label>
						<details class="cobble-ticket-preview">
							<summary><?php esc_html_e( 'See exactly what the system report contains', 'cobbleandcandle-core' ); ?></summary>
							<label class="screen-reader-text" for="cobble-ticket-report-preview"><?php esc_html_e( 'System report that will be sent', 'cobbleandcandle-core' ); ?></label>
							<textarea id="cobble-ticket-report-preview" class="large-text code" rows="10" readonly><?php echo esc_textarea( function_exists( 'cobble_status_report' ) ? cobble_status_report() : '' ); ?></textarea>
						</details>
					</fieldset></td>
				</tr>
			</table>
			<p class="cobble-actions">
				<?php submit_button( __( 'Send ticket', 'cobbleandcandle-core' ), 'primary', 'submit', false ); ?>
				<span class="description"><?php esc_html_e( 'Sent by email from this site. A copy is kept in the list below.', 'cobbleandcandle-core' ); ?></span>
			</p>
		</form>

		<h3><?php esc_html_e( 'Tickets from this site', 'cobbleandcandle-core' ); ?></h3>
		<?php if ( ! $tickets ) : ?>
			<p class="description"><?php esc_html_e( 'Nothing sent yet. Tickets you send will be listed here with their reference numbers.', 'cobbleandcandle-core' ); ?></p>
		<?php else : ?>
			<div class="cobble-docs-table">
				<table>
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Ticket', 'cobbleandcandle-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Subject', 'cobbleandcandle-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Created', 'cobbleandcandle-core' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'cobbleandcandle-core' ); ?></th>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'cobbleandcandle-core' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $tickets as $ticket ) : ?>
							<?php
							$t_ref    = (string) get_post_meta( $ticket->ID, 'cobble_ticket_ref', true );
							$t_status = (string) get_post_meta( $ticket->ID, 'cobble_ticket_status', true );
							$t_pri    = (string) get_post_meta( $ticket->ID, 'cobble_ticket_priority', true );
							$resend   = wp_nonce_url( admin_url( 'admin-post.php?action=cobble_ticket_resend&ticket_id=' . $ticket->ID ), 'cobble_ticket_resend_' . $ticket->ID );
							$remove   = wp_nonce_url( admin_url( 'admin-post.php?action=cobble_ticket_delete&ticket_id=' . $ticket->ID ), 'cobble_ticket_delete_' . $ticket->ID );
							$mailto   = 'mailto:' . $email . '?subject=' . rawurlencode( '[Cobble & Candle ' . $t_ref . '] ' . cobble_ticket_header_safe( cobble_ticket_subject( $ticket ) ) ) . '&body=' . rawurlencode( mb_substr( cobble_ticket_message( $ticket ), 0, 1200 ) );
							?>
							<tr>
								<td><code><?php echo esc_html( $t_ref ); ?></code><?php echo in_array( $t_pri, array( 'high', 'urgent' ), true ) ? ' <span class="cobble-pill is-' . esc_attr( $t_pri ) . '">' . esc_html( 'urgent' === $t_pri ? __( 'Urgent', 'cobbleandcandle-core' ) : __( 'High', 'cobbleandcandle-core' ) ) . '</span>' : ''; ?></td>
								<td><?php echo esc_html( cobble_ticket_subject( $ticket ) ); ?></td>
								<td><?php echo esc_html( sprintf( /* translators: %s: how long ago. */ __( '%s ago', 'cobbleandcandle-core' ), human_time_diff( (int) get_post_time( 'U', true, $ticket ) ) ) ); ?></td>
								<td>
									<?php if ( 'sent' === $t_status ) : ?>
										<span class="cobble-pill is-ok"><?php esc_html_e( 'Emailed', 'cobbleandcandle-core' ); ?></span>
									<?php else : ?>
										<span class="cobble-pill is-bad"><?php esc_html_e( 'Not sent', 'cobbleandcandle-core' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="cobble-ticket-actions">
									<ul class="cobble-row-actions">
										<?php if ( 'sent' !== $t_status ) : ?>
											<li><a href="<?php echo esc_url( $resend ); ?>"><?php esc_html_e( 'Send again', 'cobbleandcandle-core' ); ?><span class="screen-reader-text"> <?php echo esc_html( $t_ref ); ?></span></a></li>
											<li><a href="<?php echo esc_url( $mailto ); ?>"><?php esc_html_e( 'Email it yourself', 'cobbleandcandle-core' ); ?><span class="screen-reader-text"> <?php echo esc_html( $t_ref ); ?></span></a></li>
										<?php endif; ?>
										<li><a href="<?php echo esc_url( $remove ); ?>"><?php esc_html_e( 'Remove', 'cobbleandcandle-core' ); ?><span class="screen-reader-text"> <?php echo esc_html( $t_ref ); ?></span></a></li>
									</ul>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<p class="description"><?php esc_html_e( 'Removing a ticket only takes it off this list. It does not unsend the email.', 'cobbleandcandle-core' ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Move focus to the result box (or the list of problems) when the ticket tab opens with one, so a screen reader reads
 * it and a keyboard user starts there. A server-rendered role="alert" alone is not announced reliably.
 *
 * @param string $hook Current admin page hook.
 */
function cobble_ticket_enqueue( $hook ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab is open, nothing is changed.
	if ( 'settings_page_cobble-setup' !== $hook || ! isset( $_GET['step'] ) || 'ticket' !== sanitize_key( wp_unslash( $_GET['step'] ) ) ) {
		return;
	}
	wp_register_script( 'cobble-ticket', false, array(), COBBLE_CORE_VERSION, true );
	wp_enqueue_script( 'cobble-ticket' );
	wp_add_inline_script( 'cobble-ticket', "( function () { var box = document.getElementById( 'cobble-ticket-notice' ); if ( box ) { box.focus(); } }() );" );
}
add_action( 'admin_enqueue_scripts', 'cobble_ticket_enqueue' );

/**
 * Daily: delete tickets older than the retention setting, the same one Messages use (Settings → Theme Settings →
 * Brand → Keep guest messages and support tickets for; 0 keeps them forever). Runs on the existing daily event.
 */
function cobble_prune_tickets() {
	$months = (int) cobble_setting( 'message_months', '12' );
	if ( $months < 1 ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'      => 'cobble_ticket',
			'post_status'    => array_keys( get_post_stati() ),
			'posts_per_page' => 100,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'date_query'     => array( array( 'before' => $months . ' months ago' ) ),
		)
	);
	foreach ( $ids as $id ) {
		if ( 'cobble_ticket' === get_post_type( $id ) ) {
			wp_delete_post( $id, true );
		}
	}
}
add_action( 'cobble_prune_messages', 'cobble_prune_tickets' );

/**
 * Ticket IDs for a sender email.
 *
 * @param string $email Email address.
 * @param int    $page  1-based page of 100.
 * @return array<int, int>
 */
function cobble_tickets_for_email( $email, $page = 1 ) {
	return get_posts(
		array(
			'post_type'      => 'cobble_ticket',
			'post_status'    => array_keys( get_post_stati() ),
			'posts_per_page' => 100,
			'paged'          => max( 1, (int) $page ),
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- privacy requests are rare.
				array(
					'key'   => 'cobble_ticket_email',
					'value' => sanitize_email( $email ),
				),
			),
		)
	);
}

add_filter(
	'wp_privacy_personal_data_exporters',
	static function ( $exporters ) {
		$exporters['cobbleandcandle-tickets'] = array(
			'exporter_friendly_name' => __( 'Support tickets', 'cobbleandcandle-core' ),
			'callback'               => static function ( $email, $page = 1 ) {
				$data = array();
				$ids  = cobble_tickets_for_email( $email, $page );
				foreach ( $ids as $id ) {
					$ticket = get_post( $id );
					$data[] = array(
						'group_id'    => 'cobble-tickets',
						'group_label' => __( 'Support tickets', 'cobbleandcandle-core' ),
						'item_id'     => 'cobble-ticket-' . $id,
						'data'        => array(
							array(
								'name'  => __( 'Reference', 'cobbleandcandle-core' ),
								'value' => (string) get_post_meta( $id, 'cobble_ticket_ref', true ),
							),
							array(
								'name'  => __( 'Name', 'cobbleandcandle-core' ),
								'value' => (string) get_post_meta( $id, 'cobble_ticket_name', true ),
							),
							array(
								'name'  => __( 'Subject', 'cobbleandcandle-core' ),
								'value' => $ticket ? cobble_ticket_subject( $ticket ) : '',
							),
							array(
								'name'  => __( 'Message', 'cobbleandcandle-core' ),
								'value' => $ticket ? cobble_ticket_message( $ticket ) : '',
							),
							array(
								'name'  => __( 'Created', 'cobbleandcandle-core' ),
								'value' => get_the_date( 'Y-m-d H:i', $id ),
							),
						),
					);
				}
				return array(
					'data' => $data,
					'done' => count( $ids ) < 100,
				);
			},
		);
		return $exporters;
	}
);

add_filter(
	'wp_privacy_personal_data_erasers',
	static function ( $erasers ) {
		$erasers['cobbleandcandle-tickets'] = array(
			'eraser_friendly_name' => __( 'Support tickets', 'cobbleandcandle-core' ),
			'callback'             => static function ( $email ) {
				$ids = cobble_tickets_for_email( $email ); // Always page 1: erased rows drop out of the next query.
				foreach ( $ids as $id ) {
					wp_delete_post( $id, true ); // A ticket is all personal data: erase it whole.
				}
				return array(
					'items_removed'  => (bool) $ids,
					'items_retained' => false,
					'messages'       => array(),
					'done'           => count( $ids ) < 100,
				);
			},
		);
		return $erasers;
	}
);
