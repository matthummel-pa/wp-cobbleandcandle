<?php
/**
 * Connections: link a service the owner already uses and keep this site in step with it.
 *
 * Most services only need a pasted link (see providers.php). A few let an owner create their own access
 * key, and for those the theme can read their data. The first is Eventbrite: paste a private token and the
 * owner's upcoming events appear under Events, each with its Eventbrite link as the booking link.
 *
 * Only services that give an owner their own key belong here. Partner-only services (OpenTable, Resy,
 * Toast and others) stay link-based. A connection is read-only: nothing is ever written to the service.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/** Eventbrite API base. Fixed in code so a stored value can never point the request somewhere else. */
const COBBLE_EVENTBRITE_API = 'https://www.eventbriteapi.com/v3';

/**
 * Services that can be connected with a key.
 *
 * @return array<string, array{label: string, kind: string, help: string}>
 */
function cobble_connectors() {
	$connectors = array(
		'eventbrite' => array(
			'label' => 'Eventbrite',
			'kind'  => 'events',
			'help'  => __( 'Pulls your upcoming events into Events and links each one to its Eventbrite page.', 'cobbleandcandle-core' ),
		),
	);
	/**
	 * Add or remove connectable services. A new one also needs its own connect and sync functions.
	 *
	 * @param array $connectors Connectors keyed by slug.
	 */
	return apply_filters( 'cobble_connectors', $connectors );
}

/**
 * One saved connection.
 *
 * @param string $slug Connector slug.
 * @return array<string, mixed> Empty when not connected.
 */
function cobble_connection( $slug ) {
	$all = get_option( 'cobble_connections', array() );
	$row = is_array( $all ) && isset( $all[ $slug ] ) && is_array( $all[ $slug ] ) ? $all[ $slug ] : array();
	return ! empty( $row['token'] ) ? $row : array();
}

/**
 * Save or remove one connection. The option is not autoloaded, so keys are not read on every request.
 *
 * @param string                    $slug Connector slug.
 * @param array<string, mixed>|null $data Row to save, or null to remove it.
 */
function cobble_connection_save( $slug, $data ) {
	$all = get_option( 'cobble_connections', array() );
	$all = is_array( $all ) ? $all : array();
	if ( null === $data ) {
		unset( $all[ $slug ] );
	} else {
		$all[ $slug ] = $data;
	}
	update_option( 'cobble_connections', $all, false );
}

/**
 * Keep only characters an access token can contain.
 *
 * @param string $token What was typed or pasted.
 * @return string
 */
function cobble_clean_token( $token ) {
	return substr( (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', trim( (string) $token ) ), 0, 128 );
}

/**
 * Ask Eventbrite. GET only, to a fixed host.
 *
 * @param string               $token Private token.
 * @param string               $path  Path under /v3, starting and ending with a slash.
 * @param array<string, mixed> $query Query arguments.
 * @return array<string, mixed>|WP_Error Decoded JSON.
 */
function cobble_eventbrite_request( $token, $path, array $query = array() ) {
	$response = wp_safe_remote_get(
		add_query_arg( $query, COBBLE_EVENTBRITE_API . $path ),
		array(
			'timeout'     => 15,
			'redirection' => 0, // The API does not redirect; never send the token to another host.
			'headers'     => array(
				'Authorization' => 'Bearer ' . $token,
				'Accept'        => 'application/json',
			),
		)
	);
	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'cobble_eventbrite_unreachable', __( 'Eventbrite could not be reached. Try again in a minute.', 'cobbleandcandle-core' ) );
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 401 === $code ) {
		return new WP_Error( 'cobble_eventbrite_auth', __( 'Eventbrite did not accept that token. Copy your private token again from your Eventbrite API keys page.', 'cobbleandcandle-core' ) );
	}
	if ( 403 === $code ) {
		return new WP_Error( 'cobble_eventbrite_forbidden', __( 'That token cannot read events for this organization.', 'cobbleandcandle-core' ) );
	}
	if ( 429 === $code ) {
		return new WP_Error( 'cobble_eventbrite_limit', __( 'Eventbrite asked us to slow down. Try again in a few minutes.', 'cobbleandcandle-core' ) );
	}
	$body = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $code || ! is_array( $body ) ) {
		return new WP_Error( 'cobble_eventbrite_error', __( 'Eventbrite sent an unexpected answer.', 'cobbleandcandle-core' ) );
	}
	return $body;
}

/**
 * Turn one Eventbrite event into the fields we keep. Pure, so it is easy to test.
 *
 * Times are Eventbrite's local time for the event, which is the time guests see on its page.
 *
 * @param array<string, mixed> $event One item from /organizations/{id}/events/.
 * @return array<string, mixed>|null Null when the event cannot be used.
 */
function cobble_eventbrite_map_event( array $event ) {
	$id    = isset( $event['id'] ) ? preg_replace( '/\D/', '', (string) $event['id'] ) : '';
	$title = isset( $event['name']['text'] ) ? sanitize_text_field( (string) $event['name']['text'] ) : '';
	$start = isset( $event['start']['local'] ) ? (string) $event['start']['local'] : '';
	if ( '' === $id || '' === $title || ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $start ) ) {
		return null;
	}
	$end = isset( $event['end']['local'] ) ? (string) $event['end']['local'] : '';
	$url = isset( $event['url'] ) ? esc_url_raw( (string) $event['url'], array( 'https' ) ) : '';
	// The booking link is later fetched by the frame check, so only Eventbrite's own domains are kept.
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	if ( ! preg_match( '/^(?:[a-z0-9-]+\.)*eventbrite\.(?:com|co\.uk|com\.au|ca|de|es|fr|ie|it|nl|at|be|ch|dk|fi|hk|in|pt|se|sg|com\.br|com\.mx|com\.ar|com\.co|co\.nz|cl|pe)$/Di', $host ) ) {
		$url = '';
	}
	return array(
		'id'       => $id,
		'title'    => $title,
		'summary'  => isset( $event['summary'] ) ? sanitize_textarea_field( (string) $event['summary'] ) : '',
		'start'    => $start,
		'end'      => preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $end ) ? $end : '',
		'url'      => $url,
		'capacity' => isset( $event['capacity'] ) ? absint( $event['capacity'] ) : 0,
		'free'     => ! empty( $event['is_free'] ),
		'canceled' => isset( $event['status'] ) && 'canceled' === $event['status'],
	);
}

/**
 * Find the Events entry already made for an Eventbrite event.
 *
 * @param string $eventbrite_id Eventbrite event id.
 * @return int Post ID, or 0.
 */
function cobble_eventbrite_find_post( $eventbrite_id ) {
	$ids = get_posts(
		array(
			'post_type'      => 'cobble_event',
			'post_status'    => array_keys( get_post_stati() ), // Includes the trash, so a trashed event is not brought back.
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => 'cobble_eventbrite_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one indexed lookup per event, a few events at a time.
			'meta_value'     => $eventbrite_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- as above.
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Save one mapped event. New events start as drafts so the owner reviews them before guests see them.
 * Existing ones only refresh what Eventbrite owns (time, link, seats), never the title, text or price the owner edited.
 *
 * @param array<string, mixed> $event Output of cobble_eventbrite_map_event().
 * @return string created|updated|skipped
 */
function cobble_eventbrite_store_event( array $event ) {
	if ( $event['canceled'] ) {
		return 'skipped';
	}
	$post_id = cobble_eventbrite_find_post( $event['id'] );
	$created = 0 === $post_id;
	if ( $created ) {
		$post_id = wp_insert_post(
			array(
				'post_type'    => 'cobble_event',
				'post_status'  => 'draft',
				'post_title'   => $event['title'],
				'post_content' => $event['summary'],
			),
			true
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return 'skipped';
		}
		update_post_meta( $post_id, 'cobble_eventbrite_id', $event['id'] );
		update_post_meta( $post_id, 'cobble_price', $event['free'] ? __( 'Free', 'cobbleandcandle-core' ) : '' );
	}
	update_post_meta( $post_id, 'cobble_start', $event['start'] );
	update_post_meta( $post_id, 'cobble_end', $event['end'] );
	update_post_meta( $post_id, 'cobble_booking_url', $event['url'] );
	if ( $event['capacity'] > 0 ) {
		update_post_meta( $post_id, 'cobble_capacity', $event['capacity'] );
	}
	return $created ? 'created' : 'updated';
}

/**
 * Connect Eventbrite: check the token, find the organization, and read the first events.
 *
 * @param string $token Private token.
 * @return array<string, mixed>|WP_Error The connection row.
 */
function cobble_eventbrite_connect( $token ) {
	$token = cobble_clean_token( $token );
	if ( '' === $token ) {
		return new WP_Error( 'cobble_eventbrite_empty', __( 'Paste your Eventbrite private token first.', 'cobbleandcandle-core' ) );
	}
	$body = cobble_eventbrite_request( $token, '/users/me/organizations/' );
	if ( is_wp_error( $body ) ) {
		return $body;
	}
	$orgs = array();
	foreach ( (array) ( $body['organizations'] ?? array() ) as $org ) {
		if ( is_array( $org ) && ! empty( $org['id'] ) ) {
			$orgs[ preg_replace( '/\D/', '', (string) $org['id'] ) ] = sanitize_text_field( (string) ( $org['name'] ?? '' ) );
		}
	}
	if ( ! $orgs ) {
		return new WP_Error( 'cobble_eventbrite_no_org', __( 'That Eventbrite account has no organization yet. Create one in Eventbrite, then connect again.', 'cobbleandcandle-core' ) );
	}
	$org_id = (string) array_key_first( $orgs );
	return array(
		'token'        => $token,
		'org_id'       => $org_id,
		'org_name'     => $orgs[ $org_id ],
		'orgs'         => $orgs,
		'connected_at' => time(),
		'last_sync'    => 0,
		'last_result'  => '',
	);
}

/**
 * Read upcoming events from Eventbrite and update Events. One run at a time, so a double click or a click
 * during the daily run cannot create duplicate drafts.
 *
 * @return array{created: int, updated: int, skipped: int}|WP_Error
 */
function cobble_eventbrite_sync() {
	if ( get_transient( 'cobble_eb_sync_lock' ) ) {
		return new WP_Error( 'cobble_eventbrite_busy', __( 'A sync is already running. Give it a minute.', 'cobbleandcandle-core' ) );
	}
	set_transient( 'cobble_eb_sync_lock', 1, 5 * MINUTE_IN_SECONDS );
	try {
		return cobble_eventbrite_sync_run();
	} finally {
		delete_transient( 'cobble_eb_sync_lock' );
	}
}

/**
 * The sync itself. Call cobble_eventbrite_sync(), which adds the lock.
 *
 * @return array{created: int, updated: int, skipped: int}|WP_Error
 */
function cobble_eventbrite_sync_run() {
	$row = cobble_connection( 'eventbrite' );
	if ( ! $row ) {
		return new WP_Error( 'cobble_eventbrite_off', __( 'Eventbrite is not connected.', 'cobbleandcandle-core' ) );
	}
	$counts       = array(
		'created' => 0,
		'updated' => 0,
		'skipped' => 0,
	);
	$continuation = '';
	for ( $page = 0; $page < 4; $page++ ) { // At most 200 events per sync.
		$query = array(
			'status'      => 'live,started',
			'time_filter' => 'current_future',
			'order_by'    => 'start_asc',
			'page_size'   => 50,
		);
		if ( '' !== $continuation ) {
			$query['continuation'] = rawurlencode( $continuation );
		}
		$body = cobble_eventbrite_request( (string) $row['token'], '/organizations/' . rawurlencode( (string) $row['org_id'] ) . '/events/', $query );
		if ( is_wp_error( $body ) ) {
			$row['last_result'] = $body->get_error_message();
			cobble_connection_save( 'eventbrite', $row );
			cobble_log( 'error', 'eventbrite', $body->get_error_message() );
			return $body;
		}
		foreach ( (array) ( $body['events'] ?? array() ) as $raw ) {
			$event = is_array( $raw ) ? cobble_eventbrite_map_event( $raw ) : null;
			++$counts[ $event ? cobble_eventbrite_store_event( $event ) : 'skipped' ];
		}
		$continuation = ! empty( $body['pagination']['has_more_items'] ) ? sanitize_text_field( (string) ( $body['pagination']['continuation'] ?? '' ) ) : '';
		if ( '' === $continuation ) {
			break;
		}
	}
	$row['last_sync']   = time();
	$row['last_result'] = sprintf(
		/* translators: 1: new events, 2: updated events. */
		__( '%1$d new (saved as drafts), %2$d updated.', 'cobbleandcandle-core' ),
		$counts['created'],
		$counts['updated']
	);
	cobble_connection_save( 'eventbrite', $row );
	cobble_log( 'info', 'eventbrite', $row['last_result'] );
	return $counts;
}

/**
 * Daily refresh while Eventbrite is connected.
 */
function cobble_connections_cron() {
	if ( ! cobble_is_pro() ) {
		return;
	}
	if ( cobble_connection( 'eventbrite' ) ) {
		cobble_eventbrite_sync();
	}
}
add_action( 'cobble_connections_sync', 'cobble_connections_cron' );

/**
 * Put the daily refresh back if the plugin was deactivated and switched on again while connected.
 */
function cobble_connections_reschedule() {
	if ( ! wp_next_scheduled( 'cobble_connections_sync' ) && cobble_connection( 'eventbrite' ) ) {
		wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'cobble_connections_sync' );
	}
}
add_action( 'admin_init', 'cobble_connections_reschedule' );

/**
 * Handle Connect, Sync now and Disconnect from the setup screen.
 */
function cobble_connection_handle() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change connections.', 'cobbleandcandle-core' ), 403 );
	}
	check_admin_referer( 'cobble_connection' );
	$slug = isset( $_POST['cobble_connector'] ) ? sanitize_key( wp_unslash( $_POST['cobble_connector'] ) ) : '';
	$do   = isset( $_POST['cobble_do'] ) ? sanitize_key( wp_unslash( $_POST['cobble_do'] ) ) : '';
	if ( 'eventbrite' !== $slug || ! array_key_exists( $slug, cobble_connectors() ) ) {
		wp_die( esc_html__( 'Unknown service.', 'cobbleandcandle-core' ), 400 );
	}
	$notice = 'eb-error';

	if ( 'connect' === $do ) {
		$row = cobble_eventbrite_connect( isset( $_POST['cobble_token'] ) ? sanitize_text_field( wp_unslash( $_POST['cobble_token'] ) ) : '' );
		if ( is_wp_error( $row ) ) {
			set_transient( 'cobble_connection_error_' . get_current_user_id(), $row->get_error_message(), 60 );
		} else {
			cobble_connection_save( 'eventbrite', $row );
			if ( ! wp_next_scheduled( 'cobble_connections_sync' ) ) {
				wp_schedule_event( time() + DAY_IN_SECONDS, 'daily', 'cobble_connections_sync' );
			}
			$result = cobble_eventbrite_sync();
			$notice = is_wp_error( $result ) ? 'eb-error' : 'eb-connected';
			if ( is_wp_error( $result ) ) {
				set_transient( 'cobble_connection_error_' . get_current_user_id(), $result->get_error_message(), 60 );
			}
		}
	} elseif ( 'sync' === $do ) {
		$result = cobble_eventbrite_sync();
		$notice = is_wp_error( $result ) ? 'eb-error' : 'eb-synced';
		if ( is_wp_error( $result ) ) {
			set_transient( 'cobble_connection_error_' . get_current_user_id(), $result->get_error_message(), 60 );
		}
	} elseif ( 'disconnect' === $do ) {
		cobble_connection_save( 'eventbrite', null );
		wp_clear_scheduled_hook( 'cobble_connections_sync' );
		$notice = 'eb-disconnected';
	}
	wp_safe_redirect( add_query_arg( 'notice', $notice, cobble_setup_url( 'connect' ) ) );
	exit;
}
add_action( 'admin_post_cobble_connection', 'cobble_connection_handle' );

/**
 * Remove the daily refresh when the plugin is switched off.
 */
function cobble_connections_deactivate() {
	wp_clear_scheduled_hook( 'cobble_connections_sync' );
}
register_deactivation_hook( COBBLE_CORE_FILE, 'cobble_connections_deactivate' );

/**
 * One button that posts to the connection handler.
 *
 * @param string $do    connect|sync|disconnect.
 * @param string $label Button text.
 * @param string $class Button class.
 */
function cobble_connection_button( $do, $label, $class = 'button' ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
		<input type="hidden" name="action" value="cobble_connection">
		<input type="hidden" name="cobble_connector" value="eventbrite">
		<input type="hidden" name="cobble_do" value="<?php echo esc_attr( $do ); ?>">
		<?php wp_nonce_field( 'cobble_connection' ); ?>
		<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

/**
 * The "Connect services" step of the setup screen.
 */
function cobble_render_connections_panel() {
	$row    = cobble_connection( 'eventbrite' );
	$error  = (string) get_transient( 'cobble_connection_error_' . get_current_user_id() );
	$notice = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- status flag only.
	if ( '' !== $error ) {
		delete_transient( 'cobble_connection_error_' . get_current_user_id() );
	}
	?>
	<h2><?php esc_html_e( 'Connect your services', 'cobbleandcandle-core' ); ?></h2>
	<p><?php esc_html_e( 'Link the services you already use. Everything here is optional, and you can come back any time.', 'cobbleandcandle-core' ); ?></p>
	<p class="description">
		<?php
		printf(
			/* translators: 1: link to the Newsletter tab, 2: link to the Brand tab, 3: link to Locations. */
			esc_html__( 'Looking for something else? Email lists (Mailchimp, Constant Contact) are on the %1$s tab. Sending requests to a CRM or Zapier is under Connections on the %2$s tab. Booking and ordering links are set on each location, under %3$s.', 'cobbleandcandle-core' ),
			'<a href="' . esc_url( cobble_setup_url( 'newsletter' ) ) . '">' . esc_html__( 'Newsletter', 'cobbleandcandle-core' ) . '</a>',
			'<a href="' . esc_url( cobble_setup_url( 'brand' ) ) . '">' . esc_html__( 'Brand', 'cobbleandcandle-core' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'edit.php?post_type=cobble_location' ) ) . '">' . esc_html__( 'Locations', 'cobbleandcandle-core' ) . '</a>'
		);
		?>
	</p>

	<?php if ( '' !== $error ) : ?>
		<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( $error ); ?></p></div>
	<?php elseif ( 'eb-connected' === $notice || 'eb-synced' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php echo esc_html( $row ? (string) $row['last_result'] : '' ); ?></p></div>
	<?php elseif ( 'eb-disconnected' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Eventbrite is disconnected. Events you already imported stay.', 'cobbleandcandle-core' ); ?></p></div>
	<?php endif; ?>

	<div class="cobble-card">
		<h3>Eventbrite
			<span class="cobble-state cobble-state--<?php echo $row ? 'ok' : 'warn'; ?>"><?php echo $row ? esc_html__( 'Connected', 'cobbleandcandle-core' ) : esc_html__( 'Not connected', 'cobbleandcandle-core' ); ?></span>
		</h3>
		<p class="description"><?php echo esc_html( cobble_connectors()['eventbrite']['help'] ); ?></p>
		<?php if ( $row ) : ?>
			<p>
				<?php
				printf(
					/* translators: 1: organization name, 2: last four characters of the token. */
					esc_html__( 'Organization: %1$s. Token ending in %2$s.', 'cobbleandcandle-core' ),
					'<strong>' . esc_html( (string) $row['org_name'] ) . '</strong>',
					'<code>' . esc_html( substr( (string) $row['token'], -4 ) ) . '</code>'
				);
				?>
			</p>
			<?php if ( ! empty( $row['last_sync'] ) ) : ?>
				<p class="description">
					<?php
					printf(
						/* translators: 1: time since the last sync, 2: what changed. */
						esc_html__( 'Last checked %1$s ago. %2$s Refreshes daily.', 'cobbleandcandle-core' ),
						esc_html( human_time_diff( (int) $row['last_sync'] ) ),
						esc_html( (string) $row['last_result'] )
					);
					?>
				</p>
			<?php endif; ?>
			<p>
				<?php cobble_connection_button( 'sync', __( 'Sync now', 'cobbleandcandle-core' ), 'button button-primary' ); ?>
				<?php cobble_connection_button( 'disconnect', __( 'Disconnect', 'cobbleandcandle-core' ) ); ?>
				<a class="button-link" href="<?php echo esc_url( admin_url( 'edit.php?post_type=cobble_event' ) ); ?>"><?php esc_html_e( 'Review events', 'cobbleandcandle-core' ); ?></a>
			</p>
			<p class="description"><?php esc_html_e( 'New events arrive as drafts so you can check them before guests see them. After that, only the time, link and seats follow Eventbrite; your title, text and price are never overwritten. Disconnect removes the token from this site; to cancel it completely, also delete it on your Eventbrite API keys page.', 'cobbleandcandle-core' ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="cobble_connection">
				<input type="hidden" name="cobble_connector" value="eventbrite">
				<input type="hidden" name="cobble_do" value="connect">
				<?php wp_nonce_field( 'cobble_connection' ); ?>
				<p>
					<label for="cobble-eventbrite-token"><strong><?php esc_html_e( 'Eventbrite private token', 'cobbleandcandle-core' ); ?></strong></label><br>
					<input type="password" id="cobble-eventbrite-token" name="cobble_token" class="regular-text" autocomplete="off" spellcheck="false" required aria-describedby="cobble-eventbrite-help">
				</p>
				<p id="cobble-eventbrite-help" class="description"><?php esc_html_e( 'In your Eventbrite account, open the API keys page and copy your private token. It is read-only here: this site never changes anything in Eventbrite.', 'cobbleandcandle-core' ); ?></p>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Connect and import events', 'cobbleandcandle-core' ); ?></button></p>
			</form>
		<?php endif; ?>
	</div>

	<div class="cobble-card">
		<h3><?php esc_html_e( 'Booking, ordering and room services', 'cobbleandcandle-core' ); ?></h3>
		<p class="description"><?php esc_html_e( 'OpenTable, Resy, SevenRooms, Tock, Toast, Square, DoorDash, Cloudbeds, Airbnb and the rest connect with the link they give you. Open a location and use Reservations & ordering, or a room for its calendar link.', 'cobbleandcandle-core' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=cobble_location' ) ); ?>"><?php esc_html_e( 'Open locations', 'cobbleandcandle-core' ); ?></a></p>
	</div>

	<p class="cobble-actions"><a class="button button-primary" href="<?php echo esc_url( cobble_setup_url( 'done' ) ); ?>"><?php esc_html_e( 'Continue', 'cobbleandcandle-core' ); ?></a>
		<a class="button" href="<?php echo esc_url( cobble_setup_url( 'blocks' ) ); ?>"><?php esc_html_e( 'Back', 'cobbleandcandle-core' ); ?></a></p>
	<?php
}
