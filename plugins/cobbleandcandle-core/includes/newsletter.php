<?php
/**
 * Newsletter sign-ups: one form (shown in a post's sidebar, on the Journal and anywhere with the Newsletter block) that can
 * send addresses to Mailchimp with an API key, post to any service's own form address, show a form pasted from Mailchimp or
 * Constant Contact, link to a hosted sign-up page, or keep the list on this site. The text and fields are editable in
 * Settings → Theme Settings → Newsletter.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The ways a sign-up can be handled: key => [label, short description].
 *
 * @return array<string, array{0: string, 1: string}>
 */
function cobble_newsletter_modes() {
	return array(
		'off'           => array( __( 'Off', 'cobbleandcandle-core' ), __( 'No newsletter form is shown.', 'cobbleandcandle-core' ) ),
		'mailchimp_api' => array( __( 'Mailchimp: connect with an API key', 'cobbleandcandle-core' ), __( 'Our form adds people straight to your Mailchimp audience. Nothing to paste.', 'cobbleandcandle-core' ) ),
		'form_post'     => array( __( 'Any service: send our form to its form address', 'cobbleandcandle-core' ), __( 'For Mailchimp’s embedded form address, Brevo, MailerLite, Kit, Buttondown and most others. Our form, their address.', 'cobbleandcandle-core' ) ),
		'embed'         => array( __( 'Paste a form made in Mailchimp or Constant Contact', 'cobbleandcandle-core' ), __( 'Paste the form code the service gives you. It shows as it is on the service’s design.', 'cobbleandcandle-core' ) ),
		'link'          => array( __( 'Link to a sign-up page', 'cobbleandcandle-core' ), __( 'A button that opens your hosted sign-up page (Constant Contact, Mailchimp, any service).', 'cobbleandcandle-core' ) ),
		'local'         => array( __( 'Keep the list on this site', 'cobbleandcandle-core' ), __( 'Collect addresses here and download them as a CSV file to import wherever you send email from.', 'cobbleandcandle-core' ) ),
	);
}

/**
 * Default settings.
 *
 * @return array<string, mixed>
 */
function cobble_newsletter_defaults() {
	return array(
		'mode'             => 'off',
		'heading'          => __( 'Join our newsletter', 'cobbleandcandle-core' ),
		'intro'            => __( 'News from the kitchen, seasonal menus and invitations to events. A few emails a year, never spam.', 'cobbleandcandle-core' ),
		'button'           => __( 'Subscribe', 'cobbleandcandle-core' ),
		'success'          => __( 'Thank you! You are on the list.', 'cobbleandcandle-core' ),
		'success_confirm'  => __( 'Thank you! Check your inbox to confirm your address.', 'cobbleandcandle-core' ),
		'error'            => __( 'We could not sign you up just now. Please try again in a moment.', 'cobbleandcandle-core' ),
		'email_label'      => __( 'Email address', 'cobbleandcandle-core' ),
		'email_hint'       => 'you@example.com',
		'show_first'       => 0,
		'first_label'      => __( 'First name', 'cobbleandcandle-core' ),
		'show_last'        => 0,
		'last_label'       => __( 'Last name', 'cobbleandcandle-core' ),
		'show_consent'     => 1,
		'consent_text'     => __( 'I agree to receive emails. I can unsubscribe at any time.', 'cobbleandcandle-core' ),
		'double_opt_in'    => 1,
		'mailchimp_key'    => '',
		'mailchimp_list'   => '',
		'mailchimp_tag'    => '',
		'form_action'      => '',
		'form_email_field' => 'EMAIL',
		'form_first_field' => 'FNAME',
		'form_last_field'  => 'LNAME',
		'form_hidden'      => '',
		'form_trap_field'  => '',
		'form_new_tab'     => 1,
		'embed_code'       => '',
		'link_url'         => '',
		'link_label'       => __( 'Sign up for our newsletter', 'cobbleandcandle-core' ),
		'keep_copy'        => 0,
		'show_post'        => 1,
		'show_journal'     => 1,
	);
}

/**
 * Newsletter settings (saved values over the defaults), or one of them.
 *
 * @param string $key Optional setting name.
 * @return mixed
 */
function cobble_newsletter( $key = '' ) {
	$all = array_merge( cobble_newsletter_defaults(), array_filter( (array) get_option( 'cobbleandcandle_newsletter', array() ), static fn( $v ) => null !== $v ) );
	return '' === $key ? $all : ( $all[ $key ] ?? null );
}

/**
 * Whether the form should be shown anywhere (a mode is chosen and it has what it needs).
 *
 * @return bool
 */
function cobble_newsletter_ready() {
	if ( ! cobble_is_pro() ) {
		return false;
	}

	$s = cobble_newsletter();
	switch ( $s['mode'] ) {
		case 'mailchimp_api':
			return '' !== $s['mailchimp_key'] && '' !== $s['mailchimp_list'];
		case 'form_post':
			return '' !== $s['form_action'];
		case 'embed':
			return '' !== trim( (string) $s['embed_code'] );
		case 'link':
			return '' !== $s['link_url'];
		case 'local':
			return true;
	}
	return false;
}

/**
 * A field name (as typed into another service's form): letters, numbers, underscore, dash and square brackets.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function cobble_newsletter_field_name( $value ) {
	return substr( (string) preg_replace( '/[^A-Za-z0-9_\[\]\-]/', '', (string) $value ), 0, 80 );
}

/**
 * Clean the newsletter settings. A blank API key keeps the saved one; the pasted form code is kept only from people who
 * may post unfiltered HTML (it can contain scripts).
 *
 * @param array<string, mixed> $in Posted settings.
 * @return array<string, mixed>
 */
function cobble_newsletter_sanitize( array $in ) {
	$old      = (array) get_option( 'cobbleandcandle_newsletter', array() );
	$defaults = cobble_newsletter_defaults();
	$text     = static fn( $k ) => isset( $in[ $k ] ) ? sanitize_text_field( (string) $in[ $k ] ) : (string) ( $old[ $k ] ?? $defaults[ $k ] );
	$flag     = static fn( $k ) => ! empty( $in[ $k ] ) ? 1 : 0;
	$url      = static function ( $k ) use ( $in, $old ) {
		$value = isset( $in[ $k ] ) ? esc_url_raw( trim( (string) $in[ $k ] ), array( 'https' ) ) : (string) ( $old[ $k ] ?? '' );
		return $value;
	};
	$mode = isset( $in['mode'] ) && array_key_exists( (string) $in['mode'], cobble_newsletter_modes() ) ? (string) $in['mode'] : 'off';

	$key = (string) ( $old['mailchimp_key'] ?? '' );
	if ( ! empty( $in['mailchimp_key_remove'] ) ) {
		$key = '';
	} elseif ( isset( $in['mailchimp_key'] ) && '' !== trim( (string) $in['mailchimp_key'] ) ) {
		$key = (string) preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $in['mailchimp_key'] );
	}

	$hidden = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) ( $in['form_hidden'] ?? ( $old['form_hidden'] ?? '' ) ) ) as $line ) {
		if ( false !== strpos( $line, '=' ) ) {
			list( $name, $value ) = array_map( 'trim', explode( '=', $line, 2 ) );
			$name                 = cobble_newsletter_field_name( $name );
			if ( '' !== $name ) {
				$hidden[] = $name . '=' . sanitize_text_field( $value );
			}
		}
	}

	$embed = (string) ( $old['embed_code'] ?? '' );
	if ( isset( $in['embed_code'] ) && current_user_can( 'unfiltered_html' ) ) {
		$embed = trim( (string) $in['embed_code'] );
	}

	return array(
		'mode'             => $mode,
		'heading'          => $text( 'heading' ),
		'intro'            => isset( $in['intro'] ) ? sanitize_textarea_field( (string) $in['intro'] ) : (string) ( $old['intro'] ?? $defaults['intro'] ),
		'button'           => $text( 'button' ),
		'success'          => $text( 'success' ),
		'success_confirm'  => $text( 'success_confirm' ),
		'error'            => $text( 'error' ),
		'email_label'      => $text( 'email_label' ),
		'email_hint'       => $text( 'email_hint' ),
		'show_first'       => $flag( 'show_first' ),
		'first_label'      => $text( 'first_label' ),
		'show_last'        => $flag( 'show_last' ),
		'last_label'       => $text( 'last_label' ),
		'show_consent'     => $flag( 'show_consent' ),
		'consent_text'     => $text( 'consent_text' ),
		'double_opt_in'    => $flag( 'double_opt_in' ),
		'mailchimp_key'    => $key,
		'mailchimp_list'   => (string) preg_replace( '/[^A-Za-z0-9]/', '', (string) ( $in['mailchimp_list'] ?? ( $old['mailchimp_list'] ?? '' ) ) ),
		'mailchimp_tag'    => $text( 'mailchimp_tag' ),
		'form_action'      => $url( 'form_action' ),
		'form_email_field' => cobble_newsletter_field_name( $in['form_email_field'] ?? 'EMAIL' ) ?: 'EMAIL',
		'form_first_field' => cobble_newsletter_field_name( $in['form_first_field'] ?? 'FNAME' ) ?: 'FNAME',
		'form_last_field'  => cobble_newsletter_field_name( $in['form_last_field'] ?? 'LNAME' ) ?: 'LNAME',
		'form_hidden'      => implode( "\n", $hidden ),
		'form_trap_field'  => cobble_newsletter_field_name( $in['form_trap_field'] ?? ( $old['form_trap_field'] ?? '' ) ),
		'form_new_tab'     => $flag( 'form_new_tab' ),
		'embed_code'       => $embed,
		'link_url'         => $url( 'link_url' ),
		'link_label'       => $text( 'link_label' ),
		'keep_copy'        => $flag( 'keep_copy' ),
		'show_post'        => $flag( 'show_post' ),
		'show_journal'     => $flag( 'show_journal' ),
	);
}

/**
 * The Mailchimp API address for a key (the key ends with its server, such as "-us19").
 *
 * @param string $key API key.
 * @return string Base address with a trailing slash.
 */
function cobble_newsletter_mailchimp_base( $key ) {
	$dc = false !== strpos( $key, '-' ) ? strtolower( (string) substr( strrchr( $key, '-' ), 1 ) ) : '';
	$dc = (string) preg_replace( '/[^a-z0-9]/', '', $dc );
	return 'https://' . ( '' !== $dc ? $dc . '.' : '' ) . 'api.mailchimp.com/3.0/';
}

/**
 * Call the Mailchimp Marketing API (HTTP Basic: any user name, the API key as the password).
 *
 * @param string               $method GET or PUT.
 * @param string               $path   Path after /3.0/.
 * @param array<string, mixed> $body   JSON body for PUT.
 * @return array{code: int, body: array<string, mixed>}|WP_Error
 */
function cobble_newsletter_mailchimp( $method, $path, array $body = array() ) {
	$key  = (string) cobble_newsletter( 'mailchimp_key' );
	$args = array(
		'method'  => $method,
		'timeout' => 10,
		'headers' => array(
			'Authorization' => 'Basic ' . base64_encode( 'cobble:' . $key ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic header.
			'Content-Type'  => 'application/json',
		),
	);
	if ( $body ) {
		$args['body'] = wp_json_encode( $body );
	}
	$response = wp_remote_request( cobble_newsletter_mailchimp_base( $key ) . ltrim( $path, '/' ), $args );
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	return array(
		'code' => (int) wp_remote_retrieve_response_code( $response ),
		'body' => is_array( $decoded ) ? $decoded : array(),
	);
}

/**
 * Check the saved Mailchimp key and audience: the audience's name, or an error message.
 *
 * @return array{ok: bool, message: string}
 */
function cobble_newsletter_mailchimp_check() {
	$list = (string) cobble_newsletter( 'mailchimp_list' );
	$res  = cobble_newsletter_mailchimp( 'GET', 'lists/' . rawurlencode( $list ) . '?fields=name,stats.member_count' );
	if ( is_wp_error( $res ) ) {
		return array(
			'ok'      => false,
			'message' => __( 'Mailchimp could not be reached: ', 'cobbleandcandle-core' ) . $res->get_error_message(),
		);
	}
	if ( 200 === $res['code'] && ! empty( $res['body']['name'] ) ) {
		return array(
			'ok'      => true,
			/* translators: %s: Mailchimp audience name. */
			'message' => sprintf( __( 'Connected to the Mailchimp audience “%s”.', 'cobbleandcandle-core' ), (string) $res['body']['name'] ),
		);
	}
	$detail = (string) ( $res['body']['detail'] ?? ( $res['body']['title'] ?? '' ) );
	return array(
		'ok'      => false,
		/* translators: 1: HTTP status, 2: Mailchimp's message. */
		'message' => sprintf( __( 'Mailchimp said no (%1$d). %2$s Check the API key and the audience ID.', 'cobbleandcandle-core' ), $res['code'], $detail ),
	);
}

/**
 * Keep a subscriber on this site (the "keep the list here" mode, or a copy next to a service).
 *
 * @param string $email Email.
 * @param string $first First name.
 * @param string $last  Last name.
 * @return bool Whether it is stored (an address already on the list counts).
 */
function cobble_newsletter_store( $email, $first, $last ) {
	$list = (array) get_option( 'cobble_newsletter_subscribers', array() );
	$key  = strtolower( $email );
	if ( isset( $list[ $key ] ) ) {
		return true;
	}
	if ( count( $list ) >= 20000 ) {
		return false; // A list this long belongs in an email service.
	}
	$list[ $key ] = array(
		'email' => $email,
		'first' => $first,
		'last'  => $last,
		'time'  => time(),
	);
	update_option( 'cobble_newsletter_subscribers', $list, false );
	return true;
}

/**
 * Add an address to the list: to Mailchimp (API mode) or to the list kept on this site (local mode). The other ways of
 * collecting sign-ups happen in the visitor's browser, so there is nothing to do for them here.
 *
 * @param string $email Email.
 * @param string $first First name.
 * @param string $last  Last name.
 * @return bool Whether the address was added.
 */
function cobble_newsletter_subscribe( $email, $first = '', $last = '' ) {
	$s = cobble_newsletter();
	if ( ! cobble_newsletter_ready() || ! in_array( $s['mode'], array( 'mailchimp_api', 'local' ), true ) || ! is_email( $email ) ) {
		return false;
	}
	$ok = false;
	if ( 'mailchimp_api' === $s['mode'] ) {
		$merge = array_filter(
			array(
				'FNAME' => $s['show_first'] ? $first : '',
				'LNAME' => $s['show_last'] ? $last : '',
			)
		);
		$body  = array(
			'email_address' => $email,
			'status_if_new' => $s['double_opt_in'] ? 'pending' : 'subscribed',
		);
		if ( $merge ) {
			$body['merge_fields'] = $merge;
		}
		if ( '' !== $s['mailchimp_tag'] ) {
			$body['tags'] = array( $s['mailchimp_tag'] );
		}
		$res = cobble_newsletter_mailchimp( 'PUT', 'lists/' . rawurlencode( (string) $s['mailchimp_list'] ) . '/members/' . md5( strtolower( $email ) ), $body );
		$ok  = ! is_wp_error( $res ) && 200 === $res['code'];
	} else {
		$ok = cobble_newsletter_store( $email, $first, $last );
	}
	if ( $ok && $s['keep_copy'] && 'local' !== $s['mode'] ) {
		cobble_newsletter_store( $email, $first, $last );
	}
	return $ok;
}

/**
 * Handle a sign-up from our own form.
 */
function cobble_newsletter_handle() {
	$ajax = isset( $_SERVER['HTTP_X_REQUESTED_WITH'] ) && 'fetch' === sanitize_key( wp_unslash( $_SERVER['HTTP_X_REQUESTED_WITH'] ) );
	$back = isset( $_POST['_wp_http_referer'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['_wp_http_referer'] ) ), home_url( '/' ) ) : home_url( '/' );
	$s    = cobble_newsletter();
	$done = static function ( $status, $message = '' ) use ( $ajax, $back ) {
		if ( $ajax ) {
			wp_send_json(
				array(
					'status'  => $status,
					'message' => $message,
				),
				'ok' === $status ? 200 : 400
			);
		}
		wp_safe_redirect( add_query_arg( 'newsletter', $status, $back ) . '#newsletter' );
		exit;
	};

	if ( ! isset( $_POST['cobble_newsletter_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cobble_newsletter_nonce'] ) ), 'cobble_newsletter' ) ) {
		$done( 'expired', __( 'This form had expired. Please reload the page and try again.', 'cobbleandcandle-core' ) );
	}
	if ( ! empty( $_POST['cobble_website'] ) ) {
		$done( 'ok', (string) $s['success'] ); // A bot filled the hidden field: pretend it worked.
	}
	if ( cobble_form_rate_limited( 'newsletter' ) ) {
		$done( 'busy', __( 'Too many sign-ups from this connection. Please wait a few minutes.', 'cobbleandcandle-core' ) );
	}
	$email = isset( $_POST['cobble_email'] ) ? sanitize_email( wp_unslash( $_POST['cobble_email'] ) ) : '';
	$first = isset( $_POST['cobble_first'] ) ? sanitize_text_field( wp_unslash( $_POST['cobble_first'] ) ) : '';
	$last  = isset( $_POST['cobble_last'] ) ? sanitize_text_field( wp_unslash( $_POST['cobble_last'] ) ) : '';
	if ( ! is_email( $email ) || cobble_over_limit( array( array( $email, 254 ), array( $first, 100 ), array( $last, 100 ) ) ) ) {
		$done( 'invalid', __( 'Please enter a valid email address.', 'cobbleandcandle-core' ) );
	}
	if ( $s['show_consent'] && empty( $_POST['cobble_consent'] ) ) {
		$done( 'consent', __( 'Please tick the box to agree.', 'cobbleandcandle-core' ) );
	}
	if ( ! cobble_newsletter_ready() || ! in_array( $s['mode'], array( 'mailchimp_api', 'local' ), true ) ) {
		$done( 'error', (string) $s['error'] );
	}

	$ok = cobble_newsletter_subscribe( $email, $first, $last );
	if ( ! $ok ) {
		$done( 'error', (string) $s['error'] );
	}
	$done( 'ok', ( 'mailchimp_api' === $s['mode'] && $s['double_opt_in'] ) ? (string) $s['success_confirm'] : (string) $s['success'] );
}
add_action( 'admin_post_nopriv_cobble_newsletter', 'cobble_newsletter_handle' );
add_action( 'admin_post_cobble_newsletter', 'cobble_newsletter_handle' );

/**
 * Download the list kept on this site as CSV.
 */
function cobble_newsletter_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to export subscribers.', 'cobbleandcandle-core' ), 403 );
	}
	check_admin_referer( 'cobble_newsletter_export' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="newsletter-subscribers-' . gmdate( 'Y-m-d' ) . '.csv"' );
	$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- streaming a download.
	fputcsv( $out, array( 'Email', 'First name', 'Last name', 'Signed up' ), ',', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
	foreach ( (array) get_option( 'cobble_newsletter_subscribers', array() ) as $row ) {
		fputcsv( $out, array( cobble_csv_cell( $row['email'] ?? '' ), cobble_csv_cell( $row['first'] ?? '' ), cobble_csv_cell( $row['last'] ?? '' ), gmdate( 'Y-m-d H:i', (int) ( $row['time'] ?? 0 ) ) ), ',', '"', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fputcsv
	}
	fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	exit;
}
add_action( 'admin_post_cobble_newsletter_export', 'cobble_newsletter_export' );

/**
 * Privacy tools: include and erase a person's entry in the list kept on this site.
 *
 * @param array<string, mixed> $exporters Exporters.
 * @return array<string, mixed>
 */
function cobble_newsletter_register_privacy( $exporters ) {
	$exporters['cobble-newsletter'] = array(
		'exporter_friendly_name' => __( 'Newsletter list', 'cobbleandcandle-core' ),
		'callback'               => static function ( $email ) {
			$row  = ( (array) get_option( 'cobble_newsletter_subscribers', array() ) )[ strtolower( (string) $email ) ] ?? null;
			$data = array();
			if ( $row ) {
				$data[] = array(
					'group_id'    => 'cobble-newsletter',
					'group_label' => __( 'Newsletter list', 'cobbleandcandle-core' ),
					'item_id'     => 'newsletter-' . md5( (string) $email ),
					'data'        => array(
						array(
							'name'  => __( 'Email', 'cobbleandcandle-core' ),
							'value' => $row['email'],
						),
						array(
							'name'  => __( 'Signed up', 'cobbleandcandle-core' ),
							'value' => gmdate( 'Y-m-d H:i', (int) $row['time'] ),
						),
					),
				);
			}
			return array(
				'data' => $data,
				'done' => true,
			);
		},
	);
	return $exporters;
}
add_filter( 'wp_privacy_personal_data_exporters', 'cobble_newsletter_register_privacy' );

/**
 * Erase a person from the list kept on this site.
 *
 * @param array<string, mixed> $erasers Erasers.
 * @return array<string, mixed>
 */
function cobble_newsletter_register_eraser( $erasers ) {
	$erasers['cobble-newsletter'] = array(
		'eraser_friendly_name' => __( 'Newsletter list', 'cobbleandcandle-core' ),
		'callback'             => static function ( $email ) {
			$list    = (array) get_option( 'cobble_newsletter_subscribers', array() );
			$key     = strtolower( (string) $email );
			$removed = isset( $list[ $key ] );
			if ( $removed ) {
				unset( $list[ $key ] );
				update_option( 'cobble_newsletter_subscribers', $list, false );
			}
			return array(
				'items_removed'  => $removed,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		},
	);
	return $erasers;
}
add_filter( 'wp_privacy_personal_data_erasers', 'cobble_newsletter_register_eraser' );

/**
 * What the form template needs: settings without secrets, plus the action address and nonce.
 *
 * @return array<string, mixed>
 */
function cobble_newsletter_view() {
	$s    = cobble_newsletter();
	$view = array_diff_key( $s, array_flip( array( 'mailchimp_key', 'mailchimp_list', 'mailchimp_tag' ) ) );
	$view['ready']   = cobble_newsletter_ready();
	$view['own']     = in_array( $s['mode'], array( 'mailchimp_api', 'local' ), true );
	$view['action']  = $view['own'] ? admin_url( 'admin-post.php' ) : (string) $s['form_action'];
	$hidden          = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $s['form_hidden'] ) as $line ) {
		if ( false !== strpos( $line, '=' ) ) {
			list( $name, $value ) = explode( '=', $line, 2 );
			$hidden[ $name ]      = $value;
		}
	}
	$view['hidden'] = $hidden;
	return $view;
}

/**
 * The Newsletter tab of Theme Settings (rendered inside its own form).
 */
function cobble_render_newsletter_tab() {
	$s      = cobble_newsletter();
	$modes  = cobble_newsletter_modes();
	$notice = get_transient( 'cobble_newsletter_check_' . get_current_user_id() );
	$count  = count( (array) get_option( 'cobble_newsletter_subscribers', array() ) );
	if ( $notice ) {
		delete_transient( 'cobble_newsletter_check_' . get_current_user_id() );
	}
	$field = static function ( $key, $label, $type = 'text', $help = '', $extra = '' ) use ( $s ) {
		printf(
			'<tr><th scope="row"><label for="nl-%1$s">%2$s</label></th><td><input type="%3$s" class="regular-text" id="nl-%1$s" name="cobble_newsletter[%1$s]" value="%4$s" %5$s>%6$s</td></tr>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( (string) $s[ $key ] ),
			$extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed attributes from this file.
			'' !== $help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
		);
	};
	$check = static function ( $key, $label, $help = '' ) use ( $s ) {
		printf(
			'<label class="cobble-nl-check"><input type="checkbox" name="cobble_newsletter[%1$s]" value="1" %2$s> %3$s</label>%4$s',
			esc_attr( $key ),
			checked( ! empty( $s[ $key ] ), true, false ),
			esc_html( $label ),
			'' !== $help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
		);
	};
	?>
	<h2><?php esc_html_e( 'Newsletter sign-ups', 'cobbleandcandle-core' ); ?></h2>
	<p><?php esc_html_e( 'Show a sign-up form in your journal posts and anywhere you add the Newsletter block, and send the addresses to the service you use for email.', 'cobbleandcandle-core' ); ?></p>
	<?php if ( is_array( $notice ) ) : ?>
		<div class="notice notice-<?php echo ! empty( $notice['ok'] ) ? 'success' : 'error'; ?> inline" role="status"><p><?php echo esc_html( (string) $notice['message'] ); ?></p></div>
	<?php endif; ?>
	<?php cobble_setup_form_open( 'newsletter' ); ?>
	<div class="cobble-card cobble-nl">
		<h3><?php esc_html_e( '1. Where should sign-ups go?', 'cobbleandcandle-core' ); ?></h3>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Where sign-ups go', 'cobbleandcandle-core' ); ?></legend>
			<?php foreach ( $modes as $key => $mode ) : ?>
				<p><label><input type="radio" name="cobble_newsletter[mode]" value="<?php echo esc_attr( $key ); ?>" data-nl-mode <?php checked( $s['mode'], $key ); ?>> <strong><?php echo esc_html( $mode[0] ); ?></strong></label><br><span class="description"><?php echo esc_html( $mode[1] ); ?></span></p>
			<?php endforeach; ?>
		</fieldset>
	</div>

	<div class="cobble-card cobble-nl" data-nl-panel="mailchimp_api">
		<h3><?php esc_html_e( 'Mailchimp connection', 'cobbleandcandle-core' ); ?></h3>
		<ol>
			<li><?php esc_html_e( 'In Mailchimp, open your profile menu, then Extras, then API keys, and create a key. Paste it below (it ends with a dash and a code such as -us19).', 'cobbleandcandle-core' ); ?></li>
			<li><?php esc_html_e( 'Open Audience, then Settings, then Audience name and defaults. Copy the Audience ID and paste it below.', 'cobbleandcandle-core' ); ?></li>
			<li><?php esc_html_e( 'Save. This page then checks the connection and tells you the audience name.', 'cobbleandcandle-core' ); ?></li>
		</ol>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="nl-mailchimp_key"><?php esc_html_e( 'API key', 'cobbleandcandle-core' ); ?></label></th><td>
				<input type="password" class="regular-text" id="nl-mailchimp_key" name="cobble_newsletter[mailchimp_key]" value="" autocomplete="off" placeholder="<?php echo '' !== $s['mailchimp_key'] ? esc_attr( '•••••••• ' . substr( (string) $s['mailchimp_key'], -6 ) . ' ' . __( '(saved)', 'cobbleandcandle-core' ) ) : ''; ?>">
				<?php if ( '' !== $s['mailchimp_key'] ) : ?>
					<p><label><input type="checkbox" name="cobble_newsletter[mailchimp_key_remove]" value="1"> <?php esc_html_e( 'Remove the saved key', 'cobbleandcandle-core' ); ?></label></p>
				<?php endif; ?>
				<p class="description"><?php esc_html_e( 'Kept on this site only, and used only to add people to your audience. Leave empty to keep the saved key.', 'cobbleandcandle-core' ); ?></p>
			</td></tr>
			<?php $field( 'mailchimp_list', __( 'Audience ID', 'cobbleandcandle-core' ), 'text', __( 'About ten letters and numbers.', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'mailchimp_tag', __( 'Tag new subscribers (optional)', 'cobbleandcandle-core' ), 'text', __( 'For example “Website”, so you can find people who joined here.', 'cobbleandcandle-core' ) ); ?>
		</table>
		<?php $check( 'double_opt_in', __( 'Ask people to confirm by email first (recommended)', 'cobbleandcandle-core' ), __( 'Mailchimp emails them a link. Some countries require this.', 'cobbleandcandle-core' ) ); ?>
		<p><?php $check( 'keep_copy', __( 'Also keep a copy of each address on this site', 'cobbleandcandle-core' ) ); ?></p>
	</div>

	<div class="cobble-card cobble-nl" data-nl-panel="form_post">
		<h3><?php esc_html_e( 'The service’s form address', 'cobbleandcandle-core' ); ?></h3>
		<p><?php esc_html_e( 'Every email service gives you a sign-up form made of an address (the form’s “action”) and field names. Copy them from the form code your service shows you, and this site’s form will send people there.', 'cobbleandcandle-core' ); ?></p>
		<ul style="list-style:disc;margin-left:20px">
			<li><strong>Mailchimp:</strong> <?php esc_html_e( 'Audience, Signup forms, Embedded forms. In the code, copy the address after action=" (it contains list-manage.com). Email is EMAIL, first name FNAME, last name LNAME. Copy the hidden field named like b_… into “spam-trap field” below.', 'cobbleandcandle-core' ); ?></li>
			<li><strong>Brevo, MailerLite, Kit (ConvertKit), Buttondown:</strong> <?php esc_html_e( 'Open the service’s “embedded form” or “HTML form” option and copy the form action address and the name of the email field.', 'cobbleandcandle-core' ); ?></li>
		</ul>
		<table class="form-table" role="presentation">
			<?php $field( 'form_action', __( 'Form address (action)', 'cobbleandcandle-core' ), 'url', __( 'Must start with https://', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'form_email_field', __( 'Email field name', 'cobbleandcandle-core' ), 'text', __( 'Mailchimp: EMAIL. Brevo: EMAIL. MailerLite: fields[email]. Kit: email_address.', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'form_first_field', __( 'First name field name', 'cobbleandcandle-core' ), 'text', __( 'Only used when the first name box is on. Mailchimp: FNAME.', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'form_last_field', __( 'Last name field name', 'cobbleandcandle-core' ), 'text', __( 'Only used when the last name box is on. Mailchimp: LNAME.', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'form_trap_field', __( 'Spam-trap field name (optional)', 'cobbleandcandle-core' ), 'text', __( 'Mailchimp’s hidden field that starts with b_. It is added empty and hidden from people.', 'cobbleandcandle-core' ) ); ?>
			<tr><th scope="row"><label for="nl-form_hidden"><?php esc_html_e( 'Other hidden fields', 'cobbleandcandle-core' ); ?></label></th><td>
				<textarea id="nl-form_hidden" class="large-text code" rows="3" name="cobble_newsletter[form_hidden]" placeholder="u=abc123&#10;id=def456"><?php echo esc_textarea( (string) $s['form_hidden'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'One name=value per line, for the hidden fields in your service’s form code (Mailchimp has u and id).', 'cobbleandcandle-core' ); ?></p>
			</td></tr>
		</table>
		<?php $check( 'form_new_tab', __( 'Open the service’s confirmation page in a new tab', 'cobbleandcandle-core' ), __( 'People then stay on your page.', 'cobbleandcandle-core' ) ); ?>
	</div>

	<div class="cobble-card cobble-nl" data-nl-panel="embed">
		<h3><?php esc_html_e( 'Form code from Mailchimp or Constant Contact', 'cobbleandcandle-core' ); ?></h3>
		<ul style="list-style:disc;margin-left:20px">
			<li><strong>Mailchimp:</strong> <?php esc_html_e( 'Audience, Signup forms, Embedded forms, choose a style, copy the code.', 'cobbleandcandle-core' ); ?></li>
			<li><strong>Constant Contact:</strong> <?php esc_html_e( 'Contacts, Sign-up forms, create or open a form, Publish or Share, then choose the embed code and copy it.', 'cobbleandcandle-core' ); ?></li>
		</ul>
		<?php if ( current_user_can( 'unfiltered_html' ) ) : ?>
			<p><label for="nl-embed_code"><strong><?php esc_html_e( 'Paste the code here', 'cobbleandcandle-core' ); ?></strong></label></p>
			<textarea id="nl-embed_code" class="large-text code" rows="8" name="cobble_newsletter[embed_code]" spellcheck="false"><?php echo esc_textarea( (string) $s['embed_code'] ); ?></textarea>
			<p class="description"><?php esc_html_e( 'The service’s own form, with its own design and fields: the text and fields settings below do not apply to it. Only paste code from a service you trust. It can run scripts on your site.', 'cobbleandcandle-core' ); ?></p>
		<?php else : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'Only administrators who may post unfiltered HTML can paste form code (it can contain scripts). Ask the site owner, or use the form address or sign-up page link options instead.', 'cobbleandcandle-core' ); ?></p></div>
		<?php endif; ?>
	</div>

	<div class="cobble-card cobble-nl" data-nl-panel="link">
		<h3><?php esc_html_e( 'Sign-up page link', 'cobbleandcandle-core' ); ?></h3>
		<p><?php esc_html_e( 'Most services give you a page where people can join: in Constant Contact, open the sign-up form and copy its share link; in Mailchimp, use the audience’s hosted sign-up form link.', 'cobbleandcandle-core' ); ?></p>
		<table class="form-table" role="presentation">
			<?php $field( 'link_url', __( 'Sign-up page address', 'cobbleandcandle-core' ), 'url', __( 'Must start with https://', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'link_label', __( 'Button label', 'cobbleandcandle-core' ) ); ?>
		</table>
	</div>

	<div class="cobble-card cobble-nl" data-nl-panel="local">
		<h3><?php esc_html_e( 'The list on this site', 'cobbleandcandle-core' ); ?></h3>
		<p>
			<?php
			/* translators: %d: number of subscribers. */
			echo esc_html( sprintf( _n( '%d address collected so far.', '%d addresses collected so far.', $count, 'cobbleandcandle-core' ), $count ) );
			?>
			<?php if ( $count ) : ?>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cobble_newsletter_export' ), 'cobble_newsletter_export' ) ); ?>"><?php esc_html_e( 'Download as CSV', 'cobbleandcandle-core' ); ?></a>
			<?php endif; ?>
		</p>
		<p class="description"><?php esc_html_e( 'Import the file into Mailchimp, Constant Contact or whatever you send email from, and only email people who agreed. Addresses can be exported or erased with WordPress’s privacy tools.', 'cobbleandcandle-core' ); ?></p>
	</div>

	<div class="cobble-card cobble-nl" data-nl-panel="own">
		<h3><?php esc_html_e( '2. The form’s text', 'cobbleandcandle-core' ); ?></h3>
		<table class="form-table" role="presentation">
			<?php $field( 'heading', __( 'Heading', 'cobbleandcandle-core' ) ); ?>
			<tr><th scope="row"><label for="nl-intro"><?php esc_html_e( 'Short text', 'cobbleandcandle-core' ); ?></label></th><td><textarea id="nl-intro" class="large-text" rows="3" name="cobble_newsletter[intro]"><?php echo esc_textarea( (string) $s['intro'] ); ?></textarea></td></tr>
			<?php $field( 'button', __( 'Button label', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'success', __( 'Thank-you message', 'cobbleandcandle-core' ), 'text', __( 'Shown after a successful sign-up.', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'success_confirm', __( 'Thank-you message when they must confirm', 'cobbleandcandle-core' ), 'text', __( 'Shown when Mailchimp emails them a confirmation link.', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'error', __( 'Problem message', 'cobbleandcandle-core' ) ); ?>
		</table>
		<h3><?php esc_html_e( '3. The form’s fields', 'cobbleandcandle-core' ); ?></h3>
		<table class="form-table" role="presentation">
			<?php $field( 'email_label', __( 'Email field label', 'cobbleandcandle-core' ) ); ?>
			<?php $field( 'email_hint', __( 'Email field example', 'cobbleandcandle-core' ), 'text', __( 'The grey text inside the box.', 'cobbleandcandle-core' ) ); ?>
			<tr><th scope="row"><?php esc_html_e( 'First name', 'cobbleandcandle-core' ); ?></th><td><?php $check( 'show_first', __( 'Ask for a first name', 'cobbleandcandle-core' ) ); ?></td></tr>
			<?php $field( 'first_label', __( 'First name label', 'cobbleandcandle-core' ) ); ?>
			<tr><th scope="row"><?php esc_html_e( 'Last name', 'cobbleandcandle-core' ); ?></th><td><?php $check( 'show_last', __( 'Ask for a last name', 'cobbleandcandle-core' ) ); ?></td></tr>
			<?php $field( 'last_label', __( 'Last name label', 'cobbleandcandle-core' ) ); ?>
			<tr><th scope="row"><?php esc_html_e( 'Agreement box', 'cobbleandcandle-core' ); ?></th><td><?php $check( 'show_consent', __( 'Show a box people tick to agree (required)', 'cobbleandcandle-core' ) ); ?></td></tr>
			<?php $field( 'consent_text', __( 'Agreement text', 'cobbleandcandle-core' ), 'text', __( 'You can mention your privacy policy here.', 'cobbleandcandle-core' ) ); ?>
		</table>
	</div>

	<div class="cobble-card cobble-nl">
		<h3><?php esc_html_e( '4. Where to show it', 'cobbleandcandle-core' ); ?></h3>
		<p><?php $check( 'show_post', __( 'In the sidebar of every journal post', 'cobbleandcandle-core' ) ); ?></p>
		<p><?php $check( 'show_journal', __( 'On the Journal page', 'cobbleandcandle-core' ) ); ?></p>
		<p class="description"><?php esc_html_e( 'To put it somewhere else (a page, the footer), add the Newsletter block there.', 'cobbleandcandle-core' ); ?></p>
	</div>
	<?php cobble_setup_form_close( 'newsletter' ); ?>
	<?php
}

/**
 * Show only the panels for the chosen way of collecting sign-ups.
 *
 * @param string $hook Admin page hook.
 */
function cobble_newsletter_admin_assets( $hook ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading which tab is open.
	if ( 'settings_page_cobble-setup' !== $hook || ! isset( $_GET['step'] ) || 'newsletter' !== sanitize_key( wp_unslash( $_GET['step'] ) ) ) {
		return;
	}
	wp_enqueue_script( 'cobble-newsletter-admin', COBBLE_CORE_URL . 'assets/newsletter-admin.js', array(), COBBLE_CORE_VERSION, true );
	wp_add_inline_style( 'common', '.cobble-nl[data-nl-panel]{display:none}.cobble-nl[data-nl-panel].is-on{display:block}.cobble-nl-check{display:block;margin:4px 0}.cobble-nl .form-table input.regular-text{width:min(100%,46em)}' );
}
add_action( 'admin_enqueue_scripts', 'cobble_newsletter_admin_assets' );
