<?php
/**
 * Back up, move or reset the Theme Settings: download them as a file, load them on another site (a staging copy, a
 * second location, a rebuild), or put the theme's own settings back to their defaults.
 *
 * Lives under the Brand tab of Settings → Theme Settings. What goes in the file is settings only: the place (name,
 * description, timezone, what you run), the brand fields, the style and clock, and the block picker. Never content
 * (locations, menus, events, rooms, bookings, messages), never images, and never anything secret or outward-facing:
 * the webhook address and secret, service tokens, and the "remove data on uninstall" switch are left out of the file and
 * are not read from one, so a file from someone else cannot send your guests' details to a new address or arm a deletion.
 *
 * Other features add their own part with the `cobble_backup_sections` filter.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

const COBBLE_BACKUP_VERSION  = 1;
const COBBLE_BACKUP_MAX_SIZE = 102400; // 100 KB: a settings file is a few KB.

/**
 * The parts of a backup: key => label, and what to do to export, import and reset it. A part with no reset keeps what
 * it has (the site's name and timezone are never reset).
 *
 * @return array<string, array{label: string, export: callable, import: callable, reset: callable|null}>
 */
function cobble_backup_sections() {
	$sections = array(
		'place'  => array(
			'label'  => __( 'Your place: name, description, timezone, what you run', 'cobbleandcandle-core' ),
			'export' => 'cobble_backup_export_place',
			'import' => 'cobble_backup_import_place',
			'reset'  => null,
		),
		'brand'  => array(
			'label'  => __( 'Brand: brand line, year, search, currency, social profiles', 'cobbleandcandle-core' ),
			'export' => 'cobble_backup_export_brand',
			'import' => 'cobble_backup_import_brand',
			'reset'  => 'cobble_backup_reset_brand',
		),
		'look'   => array(
			'label'  => __( 'Look: style, colours and 12 or 24-hour clock', 'cobbleandcandle-core' ),
			'export' => 'cobble_backup_export_look',
			'import' => 'cobble_backup_import_look',
			'reset'  => 'cobble_backup_reset_look',
		),
		'blocks' => array(
			'label'  => __( 'Blocks: which blocks show in the editor', 'cobbleandcandle-core' ),
			'export' => 'cobble_backup_export_blocks',
			'import' => 'cobble_backup_import_blocks',
			'reset'  => 'cobble_backup_reset_blocks',
		),
	);
	$filtered = apply_filters( 'cobble_backup_sections', $sections );
	return is_array( $filtered ) ? $filtered : $sections;
}

/**
 * A text value from a file: plain text only, cut to a length.
 *
 * @param mixed $value Value.
 * @param int   $max   Longest allowed.
 * @return string
 */
function cobble_backup_text( $value, $max = 200 ) {
	return is_scalar( $value ) ? mb_substr( trim( sanitize_text_field( (string) $value ) ), 0, $max ) : '';
}

/**
 * Brand fields that travel in a file. Images, the webhook, the secret, the retention period and the uninstall switch
 * stay on the site they belong to.
 *
 * @return array<int, string>
 */
function cobble_backup_brand_keys() {
	return array_values( array_diff( array_keys( cobble_settings_fields() ), array( 'logo_id', 'webhook_url', 'webhook_secret', 'message_months', 'remove_data' ) ) );
}

/**
 * Part: place.
 *
 * @return array<string, mixed>
 */
function cobble_backup_export_place() {
	return array(
		'name'        => (string) get_option( 'blogname' ),
		'description' => (string) get_option( 'blogdescription' ),
		'timezone'    => (string) get_option( 'timezone_string' ),
		'kinds'       => cobble_setup_state()['kinds'],
	);
}

/**
 * Part: place.
 *
 * @param array<string, mixed> $data Values from the file.
 * @return array<int, string> What changed.
 */
function cobble_backup_import_place( array $data ) {
	$done = array();
	$name = cobble_backup_text( $data['name'] ?? '' );
	if ( '' !== $name ) {
		update_option( 'blogname', $name );
		$done[] = __( 'name', 'cobbleandcandle-core' );
	}
	if ( isset( $data['description'] ) ) {
		update_option( 'blogdescription', cobble_backup_text( $data['description'] ) );
		$done[] = __( 'description', 'cobbleandcandle-core' );
	}
	$zone = is_scalar( $data['timezone'] ?? null ) ? (string) $data['timezone'] : '';
	if ( '' !== $zone && in_array( $zone, timezone_identifiers_list(), true ) ) {
		update_option( 'timezone_string', $zone );
		$done[] = __( 'timezone', 'cobbleandcandle-core' );
	}
	$kinds = is_array( $data['kinds'] ?? null ) ? array_values( array_intersect( array_map( 'strval', array_filter( $data['kinds'], 'is_scalar' ) ), array( 'restaurant', 'bar', 'rooms' ) ) ) : array();
	if ( $kinds ) {
		cobble_setup_update( array( 'kinds' => $kinds ) );
		$done[] = __( 'what you run', 'cobbleandcandle-core' );
	}
	return $done;
}

/**
 * Part: brand.
 *
 * @return array<string, string>
 */
function cobble_backup_export_brand() {
	$out = array();
	foreach ( cobble_backup_brand_keys() as $key ) {
		$out[ $key ] = cobble_setting( $key );
	}
	return $out;
}

/**
 * Part: brand. Only the travelling fields are read; everything else stays as it is.
 *
 * @param array<string, mixed> $data Values from the file.
 * @return array<int, string> What changed.
 */
function cobble_backup_import_brand( array $data ) {
	$current = get_option( 'cobbleandcandle_brand', array() );
	$merged  = is_array( $current ) ? $current : array();
	$count   = 0;
	foreach ( cobble_backup_brand_keys() as $key ) {
		if ( array_key_exists( $key, $data ) && is_scalar( $data[ $key ] ) ) {
			$merged[ $key ] = (string) $data[ $key ];
			++$count;
		}
	}
	if ( ! $count ) {
		return array();
	}
	update_option( 'cobbleandcandle_brand', cobble_sanitize_settings( $merged ) ); // The same rules as the Brand tab.
	return array( __( 'brand fields (the logo is not in the file: pick it again)', 'cobbleandcandle-core' ) );
}

/**
 * Part: brand. Clears the brand fields and the logo; the webhook, retention period and uninstall switch are kept.
 *
 * @return array<int, string> What changed.
 */
function cobble_backup_reset_brand() {
	$current = get_option( 'cobbleandcandle_brand', array() );
	$current = is_array( $current ) ? $current : array();
	$keep    = array();
	foreach ( array( 'webhook_url', 'webhook_secret', 'message_months', 'remove_data' ) as $key ) {
		if ( isset( $current[ $key ] ) ) {
			$keep[ $key ] = $current[ $key ];
		}
	}
	update_option( 'cobbleandcandle_brand', cobble_sanitize_settings( $keep ) );
	delete_option( 'cobble_ai' ); // The guest chat and AI-assistant requests go back to off.
	return array( __( 'brand fields and logo (the webhook, message retention and uninstall settings were kept)', 'cobbleandcandle-core' ) );
}

/**
 * Part: look.
 *
 * @return array<string, string>
 */
function cobble_backup_export_look() {
	return array(
		'direction' => cobble_setup_current_direction(),
		'clock'     => preg_match( '/[GH]/', (string) get_option( 'time_format' ) ) ? '24' : '12',
		'colors'    => cobble_style_colors(), // The colours chosen for each style (only what differs from the style's own).
	);
}

/**
 * Part: look. Changing the style is a theme change, so it needs that permission; the clock does not.
 *
 * @param array<string, mixed> $data Values from the file.
 * @return array<int, string> What changed.
 */
function cobble_backup_import_look( array $data ) {
	$done      = array();
	$direction = is_scalar( $data['direction'] ?? null ) ? sanitize_key( (string) $data['direction'] ) : '';
	if ( '' !== $direction && array_key_exists( $direction, cobble_setup_directions() ) && current_user_can( 'edit_theme_options' ) ) {
		if ( cobble_setup_current_direction() !== $direction && cobble_setup_apply_direction( $direction ) ) {
			$done[] = __( 'style (colour and font changes made in the Site Editor were replaced)', 'cobbleandcandle-core' );
		}
	}
	// Colours go through the same checks as the Look tab: all of them or none, and nothing too faint to read.
	if ( is_array( $data['colors'] ?? null ) && current_user_can( 'edit_theme_options' ) ) {
		$done[] = array() === cobble_style_colors_save( $data['colors'] )
			? __( 'colours', 'cobbleandcandle-core' )
			: __( 'no colours (some would be too faint to read, so none were applied)', 'cobbleandcandle-core' );
	}
	$clock = is_scalar( $data['clock'] ?? null ) ? (string) $data['clock'] : '';
	$is24  = (bool) preg_match( '/[GH]/', (string) get_option( 'time_format' ) );
	if ( '24' === $clock && ! $is24 ) {
		update_option( 'time_format', 'H:i' );
		$done[] = __( 'clock', 'cobbleandcandle-core' );
	} elseif ( '12' === $clock && $is24 ) {
		update_option( 'time_format', 'g:i a' );
		$done[] = __( 'clock', 'cobbleandcandle-core' );
	}
	return $done;
}

/**
 * Part: look. Back to the default style and the style's own colours. The clock is a site setting and is left alone.
 *
 * @return array<int, string> What changed.
 */
function cobble_backup_reset_look() {
	$lines = array();
	if ( cobble_style_colors() && current_user_can( 'edit_theme_options' ) ) {
		cobble_style_colors_save( array() );
		$lines[] = __( 'colours (every style is back to its own)', 'cobbleandcandle-core' );
	}
	$default = 'lampwright';
	if ( current_user_can( 'edit_theme_options' ) && array_key_exists( $default, cobble_setup_directions() ) && cobble_setup_current_direction() !== $default && cobble_setup_apply_direction( $default ) ) {
		$lines[] = __( 'style (colour and font changes made in the Site Editor were replaced)', 'cobbleandcandle-core' );
	}
	return $lines;
}

/**
 * Part: blocks.
 *
 * @return array{disabled: array<int, string>}
 */
function cobble_backup_export_blocks() {
	return array( 'disabled' => cobble_disabled_blocks() );
}

/**
 * Part: blocks. Only blocks that exist here are kept.
 *
 * @param array<string, mixed> $data Values from the file.
 * @return array<int, string> What changed.
 */
function cobble_backup_import_blocks( array $data ) {
	if ( ! is_array( $data['disabled'] ?? null ) ) {
		return array();
	}
	$disabled = array_values( array_intersect( array_map( 'strval', array_filter( $data['disabled'], 'is_scalar' ) ), array_keys( cobble_pickable_blocks() ) ) );
	if ( $disabled ) {
		update_option( COBBLE_BLOCKS_OPTION, $disabled );
	} else {
		delete_option( COBBLE_BLOCKS_OPTION );
	}
	return array( __( 'blocks', 'cobbleandcandle-core' ) );
}

/**
 * Part: blocks. Everything back on.
 *
 * @return array<int, string> What changed.
 */
function cobble_backup_reset_blocks() {
	delete_option( COBBLE_BLOCKS_OPTION );
	return array( __( 'blocks (all shown again)', 'cobbleandcandle-core' ) );
}

/**
 * The whole file as an array.
 *
 * @return array<string, mixed>
 */
function cobble_backup_build() {
	$sections = array();
	foreach ( cobble_backup_sections() as $key => $section ) {
		$sections[ $key ] = (array) call_user_func( $section['export'] );
	}
	return array(
		'cobble'   => 'settings',
		'version'  => COBBLE_BACKUP_VERSION,
		'theme'    => 'cobbleandcandle',
		'site'     => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
		'exported' => gmdate( 'c' ),
		'sections' => $sections,
	);
}

/**
 * Read a settings file's text. Returns the sections, or an error message.
 *
 * @param string $json File contents.
 * @return array<string, array<string, mixed>>|string
 */
function cobble_backup_parse( $json ) {
	$data = json_decode( (string) $json, true, 8 );
	if ( ! is_array( $data ) || 'settings' !== ( $data['cobble'] ?? null ) || ! is_array( $data['sections'] ?? null ) ) {
		return __( 'That does not look like a settings file from this theme. Nothing was changed.', 'cobbleandcandle-core' );
	}
	$version = isset( $data['version'] ) && is_int( $data['version'] ) ? $data['version'] : 0;
	if ( $version < 1 || $version > COBBLE_BACKUP_VERSION ) {
		return __( 'That file was made by a different version of the theme and can’t be read. Nothing was changed.', 'cobbleandcandle-core' );
	}
	return array_filter( $data['sections'], 'is_array' );
}

/**
 * Apply the chosen parts of a file.
 *
 * @param array<string, array<string, mixed>> $sections File sections.
 * @param array<int, string>                  $chosen   Part keys to apply.
 * @return array<int, string> One line per part that changed something.
 */
function cobble_backup_apply( array $sections, array $chosen ) {
	$lines = array();
	foreach ( cobble_backup_sections() as $key => $section ) {
		if ( ! in_array( $key, $chosen, true ) || ! isset( $sections[ $key ] ) ) {
			continue;
		}
		$done = (array) call_user_func( $section['import'], $sections[ $key ] );
		if ( $done ) {
			/* translators: 1: part name, 2: what was updated. */
			$lines[] = sprintf( __( '%1$s: updated %2$s.', 'cobbleandcandle-core' ), strtok( $section['label'], ':' ), implode( ', ', $done ) );
		}
	}
	return $lines;
}

/**
 * Show the result on the next page load.
 *
 * @param string             $type     success or error.
 * @param array<int, string> $messages Lines.
 */
function cobble_backup_flash( $type, array $messages ) {
	set_transient( 'cobble_backup_result_' . get_current_user_id(), array( 'type' => $type, 'messages' => $messages ), 5 * MINUTE_IN_SECONDS );
	wp_safe_redirect( cobble_setup_url( 'brand' ) . '#cobble-backup' );
	exit;
}

/**
 * Download the settings file.
 */
function cobble_backup_download() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'cobbleandcandle-core' ), 403 );
	}
	check_admin_referer( 'cobble_backup_export' );
	$name = 'cobbleandcandle-settings-' . gmdate( 'Y-m-d' ) . '.json';
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	echo wp_json_encode( cobble_backup_build(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a JSON file download, not a page.
	exit;
}
add_action( 'admin_post_cobble_backup_export', 'cobble_backup_download' );

/**
 * Load a settings file.
 */
function cobble_backup_upload() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'cobbleandcandle-core' ), 403 );
	}
	check_admin_referer( 'cobble_backup_import' );
	$file = isset( $_FILES['cobble_backup_file'] ) && is_array( $_FILES['cobble_backup_file'] ) ? $_FILES['cobble_backup_file'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below; the contents are parsed and every value is cleaned before it is used.
	$tmp  = isset( $file['tmp_name'] ) && is_string( $file['tmp_name'] ) ? $file['tmp_name'] : '';
	$ok   = isset( $file['error'] ) && UPLOAD_ERR_OK === (int) $file['error'] && '' !== $tmp && is_uploaded_file( $tmp );
	if ( ! $ok ) {
		cobble_backup_flash( 'error', array( __( 'No file was uploaded. Choose the .json file you downloaded and try again. Nothing was changed.', 'cobbleandcandle-core' ) ) );
	}
	if ( (int) filesize( $tmp ) > COBBLE_BACKUP_MAX_SIZE ) {
		cobble_backup_flash( 'error', array( __( 'That file is too big to be a settings file. Nothing was changed.', 'cobbleandcandle-core' ) ) );
	}
	$parsed = cobble_backup_parse( (string) file_get_contents( $tmp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the uploaded temporary file, checked above.
	if ( is_string( $parsed ) ) {
		cobble_backup_flash( 'error', array( $parsed ) );
	}
	$chosen = array();
	if ( isset( $_POST['cobble_backup_parts'] ) && is_array( $_POST['cobble_backup_parts'] ) ) {
		foreach ( wp_unslash( $_POST['cobble_backup_parts'] ) as $part ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each one is passed through sanitize_key() on the next line.
			$chosen[] = is_string( $part ) ? sanitize_key( $part ) : '';
		}
	}
	if ( ! $chosen ) {
		cobble_backup_flash( 'error', array( __( 'Tick at least one part to import. Nothing was changed.', 'cobbleandcandle-core' ) ) );
	}
	$lines = cobble_backup_apply( $parsed, $chosen );
	cobble_backup_flash( 'success', $lines ? $lines : array( __( 'The file had nothing new for the parts you ticked.', 'cobbleandcandle-core' ) ) );
}
add_action( 'admin_post_cobble_backup_import', 'cobble_backup_upload' );

/**
 * Reset the theme's own settings to their defaults.
 */
function cobble_backup_reset() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'cobbleandcandle-core' ), 403 );
	}
	check_admin_referer( 'cobble_backup_reset' );
	if ( ! isset( $_POST['cobble_backup_confirm'] ) || '1' !== $_POST['cobble_backup_confirm'] ) {
		cobble_backup_flash( 'error', array( __( 'Tick the box to confirm the reset. Nothing was changed.', 'cobbleandcandle-core' ) ) );
	}
	$lines = array();
	foreach ( cobble_backup_sections() as $section ) {
		if ( is_callable( $section['reset'] ?? null ) ) {
			$lines = array_merge( $lines, array_map( static fn( $line ) => sprintf( /* translators: %s: what was reset. */ __( 'Reset: %s.', 'cobbleandcandle-core' ), $line ), (array) call_user_func( $section['reset'] ) ) );
		}
	}
	cobble_backup_flash( 'success', $lines ? $lines : array( __( 'Everything was already at its defaults.', 'cobbleandcandle-core' ) ) );
}
add_action( 'admin_post_cobble_backup_reset', 'cobble_backup_reset' );

/**
 * The section under the Brand tab.
 */
function cobble_render_backup_section() {
	$result = get_transient( 'cobble_backup_result_' . get_current_user_id() );
	if ( $result ) {
		delete_transient( 'cobble_backup_result_' . get_current_user_id() );
	}
	$action = esc_url( admin_url( 'admin-post.php' ) );
	?>
	<hr>
	<h3 id="cobble-backup"><?php esc_html_e( 'Back up, move or reset', 'cobbleandcandle-core' ); ?></h3>
	<p class="description"><?php esc_html_e( 'Download these settings, load them on another copy of the site, or put the theme’s own settings back to their defaults. Content (locations, menus, events, rooms, bookings, messages) and images are never included, and neither are the webhook, service connections or the uninstall switch.', 'cobbleandcandle-core' ); ?></p>
	<?php if ( is_array( $result ) && ! empty( $result['messages'] ) ) : ?>
		<div class="notice notice-<?php echo 'success' === ( $result['type'] ?? '' ) ? 'success' : 'error'; ?> inline" role="<?php echo 'success' === ( $result['type'] ?? '' ) ? 'status' : 'alert'; ?>">
			<ul style="list-style:disc;margin:8px 0 8px 20px">
				<?php foreach ( $result['messages'] as $line ) : ?>
					<li><?php echo esc_html( (string) $line ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<h4><?php esc_html_e( 'Download', 'cobbleandcandle-core' ); ?></h4>
	<form method="post" action="<?php echo $action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>">
		<input type="hidden" name="action" value="cobble_backup_export">
		<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'cobble_backup_export' ) ); ?>">
		<p><button type="submit" class="button"><?php esc_html_e( 'Download settings (.json)', 'cobbleandcandle-core' ); ?></button></p>
	</form>

	<h4><?php esc_html_e( 'Import', 'cobbleandcandle-core' ); ?></h4>
	<form method="post" action="<?php echo $action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>" enctype="multipart/form-data">
		<input type="hidden" name="action" value="cobble_backup_import">
		<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'cobble_backup_import' ) ); ?>">
		<p><label for="cobble-backup-file"><?php esc_html_e( 'Settings file', 'cobbleandcandle-core' ); ?></label><br>
			<input type="file" id="cobble-backup-file" name="cobble_backup_file" accept=".json,application/json" required></p>
		<fieldset>
			<legend><?php esc_html_e( 'What to load (this replaces the current values for each part you tick)', 'cobbleandcandle-core' ); ?></legend>
			<?php foreach ( cobble_backup_sections() as $key => $section ) : ?>
				<label for="cobble-backup-part-<?php echo esc_attr( $key ); ?>" style="display:block;margin:4px 0"><input type="checkbox" id="cobble-backup-part-<?php echo esc_attr( $key ); ?>" name="cobble_backup_parts[]" value="<?php echo esc_attr( $key ); ?>" checked> <?php echo esc_html( $section['label'] ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<p><button type="submit" class="button"><?php esc_html_e( 'Import settings', 'cobbleandcandle-core' ); ?></button></p>
	</form>

	<h4><?php esc_html_e( 'Reset', 'cobbleandcandle-core' ); ?></h4>
	<form method="post" action="<?php echo $action; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>">
		<input type="hidden" name="action" value="cobble_backup_reset">
		<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'cobble_backup_reset' ) ); ?>">
		<p class="description"><?php esc_html_e( 'Clears the brand fields and logo, goes back to the default style, and shows every block again. Your name, description, timezone, content, connections and the webhook are kept. Download a copy first if you may want these back.', 'cobbleandcandle-core' ); ?></p>
		<p><label for="cobble-backup-confirm"><input type="checkbox" id="cobble-backup-confirm" name="cobble_backup_confirm" value="1" required> <?php esc_html_e( 'Yes, reset the theme settings', 'cobbleandcandle-core' ); ?></label></p>
		<p><button type="submit" class="button"><?php esc_html_e( 'Reset to defaults', 'cobbleandcandle-core' ); ?></button></p>
	</form>
	<?php
}
