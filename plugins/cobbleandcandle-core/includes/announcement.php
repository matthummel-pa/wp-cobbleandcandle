<?php
/**
 * Announcement bar: one short message above the header, for holiday hours, a special or a closure.
 *
 * Set on the Look tab of Settings → Theme Settings. It can have a link, a start and end date (the site's timezone),
 * and visitors can dismiss it; a new message shows again for everyone. Leave the message empty to turn it off.
 *
 * Stored in the `cobble_announcement` option: message, link, label, start (Y-m-d), end (Y-m-d), dismissible ('1' or '').
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

const COBBLE_ANNOUNCEMENT_OPTION = 'cobble_announcement';

/**
 * A link the bar may use: a web address, a site path such as /menu/, a phone number or an email link. '' for anything else.
 *
 * @param mixed $raw Typed value.
 * @return string
 */
function cobble_announcement_link( $raw ) {
	if ( ! is_scalar( $raw ) ) {
		return '';
	}
	$raw = trim( (string) $raw );
	if ( '' === $raw ) {
		return '';
	}
	if ( '/' === $raw[0] && ( 1 === strlen( $raw ) || '/' !== $raw[1] ) && ! preg_match( '/[\x00-\x20\\\\]/', $raw ) ) {
		return home_url( $raw );
	}
	if ( preg_match( '/^(tel|mailto):/i', $raw ) ) {
		return esc_url_raw( $raw, array( 'tel', 'mailto' ) );
	}
	return cobble_is_web_link( $raw ) ? esc_url_raw( $raw, array( 'http', 'https' ) ) : '';
}

/**
 * A real calendar date as Y-m-d, or ''.
 *
 * @param mixed $raw Typed value.
 * @return string
 */
function cobble_announcement_date( $raw ) {
	if ( ! is_scalar( $raw ) ) {
		return '';
	}
	$date = \DateTimeImmutable::createFromFormat( '!Y-m-d', trim( (string) $raw ), wp_timezone() );
	$ok   = $date && $date->format( 'Y-m-d' ) === trim( (string) $raw );
	return $ok ? $date->format( 'Y-m-d' ) : '';
}

/**
 * The announcement, cleaned again on every read.
 *
 * @return array{message: string, link: string, label: string, start: string, end: string, dismissible: string}
 */
function cobble_announcement() {
	$saved = get_option( COBBLE_ANNOUNCEMENT_OPTION, array() );
	$saved = is_array( $saved ) ? $saved : array();
	$text  = static fn( $key, $max ) => mb_substr( trim( sanitize_text_field( is_scalar( $saved[ $key ] ?? null ) ? (string) $saved[ $key ] : '' ) ), 0, $max );
	return array(
		'message'     => $text( 'message', 160 ),
		'link'        => cobble_announcement_link( $saved['link'] ?? '' ),
		'label'       => $text( 'label', 30 ),
		'start'       => cobble_announcement_date( $saved['start'] ?? '' ),
		'end'         => cobble_announcement_date( $saved['end'] ?? '' ),
		'dismissible' => isset( $saved['dismissible'] ) && is_scalar( $saved['dismissible'] ) && '1' !== (string) $saved['dismissible'] ? '' : '1', // On unless it was turned off.
	);
}

/**
 * Where the announcement stands: off (no message), scheduled, live or expired.
 *
 * @param array{message: string, start: string, end: string}|null $announcement Defaults to the saved one.
 * @param \DateTimeImmutable|null                                  $now          Defaults to the current time.
 * @return string
 */
function cobble_announcement_status( $announcement = null, $now = null ) {
	$announcement = $announcement ? $announcement : cobble_announcement();
	$now          = $now ? $now : new \DateTimeImmutable( 'now', wp_timezone() );
	if ( '' === $announcement['message'] ) {
		return 'off';
	}
	if ( '' !== $announcement['start'] && $now < new \DateTimeImmutable( $announcement['start'] . ' 00:00:00', wp_timezone() ) ) {
		return 'scheduled';
	}
	if ( '' !== $announcement['end'] && $now > new \DateTimeImmutable( $announcement['end'] . ' 23:59:59', wp_timezone() ) ) {
		return 'expired';
	}
	return 'live';
}

/**
 * Save the announcement from the Look tab. Returns problems to show (empty when saved).
 *
 * @param mixed $posted Submitted fields.
 * @return array<int, string>
 */
function cobble_announcement_save( $posted ) {
	$posted = is_array( $posted ) ? $posted : array();
	$field  = static fn( $key ) => is_scalar( $posted[ $key ] ?? null ) ? trim( (string) $posted[ $key ] ) : '';
	$errors = array();

	$link = '' === $field( 'link' ) ? '' : cobble_announcement_link( $field( 'link' ) );
	if ( '' !== $field( 'link' ) && '' === $link ) {
		$errors[] = __( 'The announcement link was not saved: use a web address (https://…), a page on this site (/menu/), a phone number (tel:…) or an email link (mailto:…).', 'cobbleandcandle-core' );
	}
	$start = cobble_announcement_date( $field( 'start' ) );
	$end   = cobble_announcement_date( $field( 'end' ) );
	if ( ( '' !== $field( 'start' ) && '' === $start ) || ( '' !== $field( 'end' ) && '' === $end ) ) {
		$errors[] = __( 'The announcement dates were not saved: they need to be real dates.', 'cobbleandcandle-core' );
	}
	if ( '' !== $start && '' !== $end && $end < $start ) {
		$errors[] = __( 'The announcement dates were not saved: the end date is before the start date.', 'cobbleandcandle-core' );
	}
	if ( $errors ) {
		return $errors; // Nothing changes until the form is right, so a half-saved message never goes live.
	}

	update_option(
		COBBLE_ANNOUNCEMENT_OPTION,
		array(
			'message'     => mb_substr( sanitize_text_field( $field( 'message' ) ), 0, 160 ),
			'link'        => $link,
			'label'       => mb_substr( sanitize_text_field( $field( 'label' ) ), 0, 30 ),
			'start'       => $start,
			'end'         => $end,
			'dismissible' => '1' === $field( 'dismissible' ) ? '1' : '0',
		),
		false
	);
	return array();
}

/**
 * The bar, above the header, while it is live.
 */
function cobble_announcement_print() {
	if ( ! cobble_is_pro() || is_admin() || is_feed() || is_embed() || wp_doing_ajax() ) {
		return;
	}
	$a = cobble_announcement();
	if ( 'live' !== cobble_announcement_status( $a ) ) {
		return;
	}
	$id    = substr( md5( $a['message'] . '|' . $a['link'] . '|' . $a['label'] ), 0, 12 ); // A new message gets a new id, so it shows again for visitors who dismissed the old one.
	$until = '' !== $a['end'] ? ( new \DateTimeImmutable( $a['end'] . ' 23:59:59', wp_timezone() ) )->getTimestamp() : 0; // A cached page hides the bar itself once it has ended.
	$label = '' !== $a['label'] ? $a['label'] : __( 'Learn more', 'cobbleandcandle-core' );
	$class = 'cobble-ann' . ( '1' === $a['dismissible'] ? '' : ' cobble-ann--fixed' );
	?>
	<style id="cobble-ann-css">
		.cobble-ann{position:relative;display:flex;justify-content:center;align-items:center;gap:6px 14px;flex-wrap:wrap;padding:10px 56px;background:var(--color-accent,#C79A55);color:var(--color-accent-contrast,#17120B);font-size:.9rem;line-height:1.4;text-align:center}
		.cobble-ann[hidden]{display:none}
		.cobble-ann--fixed{padding-inline:16px}
		.cobble-ann p{margin:0}
		.cobble-ann a{color:inherit;font-weight:700;text-decoration:underline;text-underline-offset:3px}
		.cobble-ann a:focus-visible,.cobble-ann button:focus-visible{outline:2px solid currentColor;outline-offset:2px}
		.cobble-ann-x{position:absolute;inset-block-start:50%;inset-inline-end:6px;transform:translateY(-50%);width:44px;height:44px;border:0;background:transparent;color:inherit;font-size:1.6rem;line-height:1;cursor:pointer}
	</style>
	<div class="<?php echo esc_attr( $class ); ?>" data-ann="<?php echo esc_attr( $id ); ?>"<?php echo $until ? ' data-until="' . esc_attr( (string) $until ) . '"' : ''; ?>>
		<p><?php echo esc_html( $a['message'] ); ?></p>
		<?php if ( '' !== $a['link'] ) : ?>
			<a href="<?php echo esc_url( $a['link'], array( 'http', 'https', 'tel', 'mailto' ) ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endif; ?>
		<?php if ( '1' === $a['dismissible'] ) : ?>
			<button type="button" class="cobble-ann-x" aria-label="<?php esc_attr_e( 'Dismiss announcement', 'cobbleandcandle-core' ); ?>"><span aria-hidden="true">&times;</span></button>
		<?php endif; ?>
	</div>
	<?php
	wp_print_inline_script_tag(
		"(function(){var e=document.querySelector('.cobble-ann');if(!e)return;var u=+e.getAttribute('data-until');if(u&&Date.now()/1000>u){e.hidden=true;return}var k='cobble-ann-'+e.getAttribute('data-ann');try{if(localStorage.getItem(k)){e.hidden=true;return}}catch(x){}var b=e.querySelector('.cobble-ann-x');if(b)b.addEventListener('click',function(){e.hidden=true;try{localStorage.setItem(k,'1')}catch(x){}})})();"
	);
}
add_action( 'wp_body_open', 'cobble_announcement_print', 5 );

/**
 * The Announcement bar rows for the Look tab.
 */
function cobble_render_announcement_rows() {
	if ( ! cobble_is_pro() ) {
		?>
		<tr>
			<th scope="row"><?php esc_html_e( 'Announcement bar', 'cobbleandcandle-core' ); ?> <?php echo cobble_pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cobble_pro_badge(). ?></th>
			<td><p class="description"><?php esc_html_e( 'A message bar above the header for holiday hours or a closure. Part of the Pro features. Your saved message is kept.', 'cobbleandcandle-core' ); ?></p></td>
		</tr>
		<?php
		return;
	}
	$a      = cobble_announcement();
	$status = cobble_announcement_status( $a );
	$labels = array(
		'off'       => __( 'Off: add a message to turn it on.', 'cobbleandcandle-core' ),
		'scheduled' => __( 'Scheduled: not showing yet.', 'cobbleandcandle-core' ),
		'live'      => __( 'Showing on your site now.', 'cobbleandcandle-core' ),
		'expired'   => __( 'Ended: the end date has passed, so it is hidden.', 'cobbleandcandle-core' ),
	);
	?>
	<tr>
		<th scope="row"><label for="cobble-ann-message"><?php esc_html_e( 'Announcement bar', 'cobbleandcandle-core' ); ?></label></th>
		<td>
			<input type="text" class="large-text" id="cobble-ann-message" name="cobble_ann[message]" value="<?php echo esc_attr( $a['message'] ); ?>" maxlength="160" aria-describedby="cobble-ann-help cobble-ann-status">
			<p class="description" id="cobble-ann-help"><?php esc_html_e( 'One short line above the header, such as “Open until 9 pm on Thanksgiving Eve” or “Closed Monday for a private event”. Leave empty for no bar.', 'cobbleandcandle-core' ); ?></p>
			<p id="cobble-ann-status"><strong><?php echo esc_html( $labels[ $status ] ); ?></strong></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="cobble-ann-link"><?php esc_html_e( 'Announcement link', 'cobbleandcandle-core' ); ?></label></th>
		<td>
			<input type="text" id="cobble-ann-link" name="cobble_ann[link]" value="<?php echo esc_attr( $a['link'] ); ?>" class="regular-text" placeholder="/menu/" autocomplete="off">
			<label for="cobble-ann-label" class="screen-reader-text"><?php esc_html_e( 'Link text', 'cobbleandcandle-core' ); ?></label>
			<input type="text" id="cobble-ann-label" name="cobble_ann[label]" value="<?php echo esc_attr( $a['label'] ); ?>" maxlength="30" size="16" placeholder="<?php esc_attr_e( 'Learn more', 'cobbleandcandle-core' ); ?>">
			<p class="description"><?php esc_html_e( 'Optional. A web address, a page on this site (/menu/), a phone number (tel:+17175550100) or an email link. The second box is the link text.', 'cobbleandcandle-core' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="cobble-ann-start"><?php esc_html_e( 'Show from', 'cobbleandcandle-core' ); ?></label></th>
		<td>
			<input type="date" id="cobble-ann-start" name="cobble_ann[start]" value="<?php echo esc_attr( $a['start'] ); ?>">
			<label for="cobble-ann-end"><?php esc_html_e( 'until', 'cobbleandcandle-core' ); ?></label>
			<input type="date" id="cobble-ann-end" name="cobble_ann[end]" value="<?php echo esc_attr( $a['end'] ); ?>">
			<p class="description"><?php esc_html_e( 'Optional. Both days are included, in your site’s timezone. Leave both empty to show it until you remove the message.', 'cobbleandcandle-core' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Visitors can close it', 'cobbleandcandle-core' ); ?></th>
		<td>
			<label for="cobble-ann-dismissible"><input type="checkbox" id="cobble-ann-dismissible" name="cobble_ann[dismissible]" value="1" <?php checked( '1', $a['dismissible'] ); ?>> <?php esc_html_e( 'Show a close button. It stays closed for that visitor until the message changes.', 'cobbleandcandle-core' ); ?></label>
		</td>
	</tr>
	<?php
}
