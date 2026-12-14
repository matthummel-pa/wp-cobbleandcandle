<?php
/**
 * Block picker: the "Blocks" tab of Settings → Theme Settings. The owner chooses which of the theme's blocks
 * appear in the editor's block picker.
 *
 * Hiding a block only removes it from the picker. A block already on a page or in a template keeps rendering
 * and stays editable, and patterns that contain it still insert, so nothing on the live site changes.
 * Blocks that are template-only (they set `supports.inserter` to false in block.json) are not listed.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/** Option that holds the slugs of blocks hidden from the picker. A list of what is OFF, so new blocks start on. */
const COBBLE_BLOCKS_OPTION = 'cobble_blocks_disabled';

/**
 * The blocks an owner can turn on or off: slug => title and description, read from each block.json.
 *
 * @return array<string, array{title: string, description: string}>
 */
function cobble_pickable_blocks() {
	static $blocks = null;
	if ( null !== $blocks ) {
		return $blocks;
	}
	$blocks = array();
	foreach ( cobble_block_dirs() as $slug => $dir ) {
		$json = json_decode( (string) file_get_contents( $dir . '/block.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file in this plugin.
		if ( ! is_array( $json ) || false === ( $json['supports']['inserter'] ?? true ) ) {
			continue;
		}
		$blocks[ $slug ] = array(
			'title'       => (string) ( $json['title'] ?? $slug ),
			'description' => (string) ( $json['description'] ?? '' ),
		);
	}
	ksort( $blocks );
	return $blocks;
}

/**
 * How the blocks are grouped on the tab: key => label and block slugs. The key is stable (it names the tab and the
 * link to it), the label is translated. A block in no group lands under "Other".
 *
 * @return array<string, array{label: string, slugs: array<int, string>}>
 */
function cobble_block_groups() {
	$groups = array(
		'sections'  => array( __( 'Page sections', 'cobbleandcandle-core' ), array( 'hero', 'page-hero', 'story', 'values', 'timeline', 'cta-band', 'reviews', 'private-dining', 'contact' ) ),
		'menus'     => array( __( 'Menus and food', 'cobbleandcandle-core' ), array( 'chef-picks', 'menu-teaser', 'full-menu' ) ),
		'locations' => array( __( 'Locations and hours', 'cobbleandcandle-core' ), array( 'houses', 'hours-strip', 'locations-explorer', 'location-details', 'reservations' ) ),
		'events'    => array( __( 'Events', 'cobbleandcandle-core' ), array( 'events-list', 'events-archive' ) ),
		'rooms'     => array( __( 'Rooms and stays', 'cobbleandcandle-core' ), array( 'rooms-list' ) ),
		'gallery'   => array( __( 'Gallery', 'cobbleandcandle-core' ), array( 'gallery-grid', 'gallery-mosaic' ) ),
		'journal'   => array( __( 'Journal and newsletter', 'cobbleandcandle-core' ), array( 'journal', 'latest-posts', 'press-quotes', 'post-article', 'newsletter' ) ),
		'frame'     => array( __( 'Site frame', 'cobbleandcandle-core' ), array( 'site-header', 'mobile-bar', 'not-found' ) ),
	);
	$placed = array_merge( ...array_map( static fn( $group ) => $group[1], array_values( $groups ) ) );
	$other  = array_values( array_diff( array_keys( cobble_pickable_blocks() ), $placed ) );
	if ( $other ) {
		$groups['other'] = array( __( 'Other', 'cobbleandcandle-core' ), $other );
	}
	$out = array();
	foreach ( $groups as $key => $group ) {
		$out[ $key ] = array(
			'label' => $group[0],
			'slugs' => $group[1],
		);
	}
	return $out;
}

/**
 * Slugs hidden from the block picker, limited to blocks that exist.
 *
 * @return array<int, string>
 */
function cobble_disabled_blocks() {
	$saved = get_option( COBBLE_BLOCKS_OPTION, array() );
	return array_values( array_intersect( is_array( $saved ) ? array_map( 'strval', $saved ) : array(), array_keys( cobble_pickable_blocks() ) ) );
}

/**
 * Hide the owner's chosen blocks from the picker. Only the picker: rendering and editing are untouched.
 *
 * @param array<string, mixed> $metadata A block's block.json, as WordPress registers it.
 * @return array<string, mixed>
 */
function cobble_block_picker_filter( $metadata ) {
	$name = isset( $metadata['name'] ) ? (string) $metadata['name'] : '';
	if ( 0 === strpos( $name, 'cobbleandcandle/' ) && in_array( substr( $name, 16 ), cobble_disabled_blocks(), true ) ) {
		$metadata['supports']             = isset( $metadata['supports'] ) && is_array( $metadata['supports'] ) ? $metadata['supports'] : array();
		$metadata['supports']['inserter'] = false;
	}
	return $metadata;
}
add_filter( 'block_type_metadata', 'cobble_block_picker_filter' );

/**
 * "9 blocks" / "1 block", for the number under a tab's name.
 *
 * @param int $count Number of blocks.
 * @return string
 */
function cobble_block_count_label( $count ) {
	/* translators: %d: number of blocks. */
	return sprintf( _n( '%d block', '%d blocks', $count, 'cobbleandcandle-core' ), $count );
}

/**
 * The WordPress Dashicon shown on a block's card. Dashicons ship with the admin, so no image files are needed.
 * A block with no entry gets a neutral icon.
 *
 * @param string $slug Block slug.
 * @return string Dashicon class, e.g. dashicons-star-filled.
 */
function cobble_block_icon( $slug ) {
	$icons = array(
		'hero'               => 'cover-image',
		'page-hero'          => 'format-image',
		'story'              => 'book',
		'values'             => 'heart',
		'timeline'           => 'backup',
		'cta-band'           => 'megaphone',
		'reviews'            => 'star-filled',
		'private-dining'     => 'groups',
		'contact'            => 'email',
		'chef-picks'         => 'awards',
		'menu-teaser'        => 'food',
		'full-menu'          => 'list-view',
		'houses'             => 'admin-home',
		'hours-strip'        => 'clock',
		'locations-explorer' => 'location-alt',
		'location-details'   => 'location',
		'reservations'       => 'calendar-alt',
		'events-list'        => 'calendar',
		'events-archive'     => 'archive',
		'rooms-list'         => 'building',
		'gallery-grid'       => 'grid-view',
		'gallery-mosaic'     => 'images-alt2',
		'site-header'        => 'welcome-widgets-menus',
		'mobile-bar'         => 'smartphone',
		'not-found'          => 'dismiss',
	);
	return 'dashicons-' . ( $icons[ $slug ] ?? 'screenoptions' );
}

/**
 * Save the tab: the checked blocks stay on, every other one is hidden.
 */
function cobble_blocks_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change this.', 'cobbleandcandle-core' ), 403 );
	}
	check_admin_referer( 'cobble_blocks' );
	$known = array_keys( cobble_pickable_blocks() );
	if ( isset( $_POST['cobble_do'] ) && 'all' === sanitize_key( wp_unslash( $_POST['cobble_do'] ) ) ) {
		$enabled = $known; // "Show all blocks".
	} else {
		$posted  = isset( $_POST['cobble_blocks'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['cobble_blocks'] ) ) : array();
		$enabled = array_values( array_intersect( $known, $posted ) ); // Only real blocks count.
	}
	$disabled = array_values( array_diff( $known, $enabled ) );
	if ( $disabled ) {
		update_option( COBBLE_BLOCKS_OPTION, $disabled );
	} else {
		delete_option( COBBLE_BLOCKS_OPTION );
	}
	// Come back to the tab the owner was on. Only a real group key is accepted.
	$tab      = isset( $_POST['cobble_tab'] ) ? sanitize_key( wp_unslash( $_POST['cobble_tab'] ) ) : '';
	$fragment = in_array( $tab, array_keys( cobble_block_groups() ), true ) ? '#cobble-tab-' . $tab : '';
	wp_safe_redirect( add_query_arg( 'notice', 'blocks-saved', cobble_setup_url( 'blocks' ) ) . $fragment );
	exit;
}
add_action( 'admin_post_cobble_blocks_save', 'cobble_blocks_save' );

/**
 * The "Blocks" tab.
 */
function cobble_render_blocks_tab() {
	$blocks   = cobble_pickable_blocks();
	$disabled = cobble_disabled_blocks();
	$notice   = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- status flag only.
	?>
	<h2><?php esc_html_e( 'Blocks', 'cobbleandcandle-core' ); ?></h2>
	<p><?php esc_html_e( 'These are the blocks that come with the theme. Tick the ones you want in the editor’s block picker. Un-ticked blocks are only hidden from the picker: any you already use keep working, and you can turn them back on any time.', 'cobbleandcandle-core' ); ?></p>
	<p class="cobble-block-summary">
		<?php
		echo esc_html(
			sprintf(
				/* translators: 1: number of blocks in the picker, 2: total blocks. */
				__( '%1$d of %2$d blocks are in the block picker.', 'cobbleandcandle-core' ),
				count( $blocks ) - count( $disabled ),
				count( $blocks )
			)
		);
		?>
	</p>
	<?php if ( 'blocks-saved' === $notice ) : ?>
		<div class="notice notice-success inline"><p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: number of blocks in the picker, 2: total blocks. */
					__( 'Saved. %1$d of %2$d blocks are in the block picker.', 'cobbleandcandle-core' ),
					count( $blocks ) - count( $disabled ),
					count( $blocks )
				)
			);
			?>
		</p></div>
	<?php endif; ?>
	<?php
	$groups = array();
	foreach ( cobble_block_groups() as $key => $group ) {
		$group['slugs'] = array_values( array_filter( $group['slugs'], static fn( $slug ) => isset( $blocks[ $slug ] ) ) );
		if ( $group['slugs'] ) {
			$groups[ $key ] = $group;
		}
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cobble-block-form">
		<input type="hidden" name="action" value="cobble_blocks_save">
		<input type="hidden" name="cobble_tab" value="" class="cobble-block-tab-field">
		<?php wp_nonce_field( 'cobble_blocks' ); ?>

		<?php /* Shown by assets/block-tabs.js. Without JavaScript every section is on the page, so the bar stays hidden. */ ?>
		<div class="cobble-block-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Block sections', 'cobbleandcandle-core' ); ?>" hidden>
			<button type="button" role="tab" class="cobble-block-tab" id="cobble-tab-all" data-tab="all" aria-controls="cobble-block-panel" aria-selected="true">
				<span class="cobble-block-tab-label"><?php esc_html_e( 'All', 'cobbleandcandle-core' ); ?></span>
				<span class="cobble-block-tab-count"><?php echo esc_html( cobble_block_count_label( count( $blocks ) ) ); ?></span>
			</button>
			<?php foreach ( $groups as $key => $group ) : ?>
				<button type="button" role="tab" class="cobble-block-tab" id="cobble-tab-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>" aria-controls="cobble-block-panel" aria-selected="false" tabindex="-1">
					<span class="cobble-block-tab-label"><?php echo esc_html( $group['label'] ); ?></span>
					<span class="cobble-block-tab-count"><?php echo esc_html( cobble_block_count_label( count( $group['slugs'] ) ) ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>

		<div class="cobble-block-panel" id="cobble-block-panel" role="tabpanel" aria-labelledby="cobble-tab-all">
		<?php foreach ( $groups as $key => $group ) : ?>
			<?php
			$heading = $group['label'];
			$slugs   = $group['slugs'];
			$on      = count( array_diff( $slugs, $disabled ) );
			?>
			<fieldset class="cobble-block-group" data-group="<?php echo esc_attr( $key ); ?>">
				<legend>
					<span class="cobble-block-group-title"><?php echo esc_html( $heading ); ?></span>
					<span class="cobble-block-group-count">
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: blocks in the picker in this group, 2: blocks in this group. */
								__( '%1$d of %2$d in the picker', 'cobbleandcandle-core' ),
								$on,
								count( $slugs )
							)
						);
						?>
					</span>
				</legend>
				<div class="cobble-block-grid">
					<?php foreach ( $slugs as $slug ) : ?>
						<?php $id = 'cobble-block-' . $slug; ?>
						<label class="cobble-block-card" for="<?php echo esc_attr( $id ); ?>">
							<input type="checkbox" class="cobble-block-check" id="<?php echo esc_attr( $id ); ?>" name="cobble_blocks[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( ! in_array( $slug, $disabled, true ) ); ?>>
							<span class="cobble-block-icon dashicons <?php echo esc_attr( cobble_block_icon( $slug ) ); ?>" aria-hidden="true"></span>
							<span class="cobble-block-body">
								<span class="cobble-block-title"><?php echo esc_html( $blocks[ $slug ]['title'] ); ?><?php echo cobble_block_is_locked( $slug ) ? ' ' . cobble_pro_badge() : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cobble_pro_badge(). ?></span>
								<?php if ( '' !== $blocks[ $slug ]['description'] ) : ?>
									<span class="cobble-block-desc"><?php echo esc_html( $blocks[ $slug ]['description'] ); ?></span>
								<?php endif; ?>
							</span>
							<span class="cobble-block-state">
								<span class="cobble-block-state-on"><?php esc_html_e( 'In picker', 'cobbleandcandle-core' ); ?></span>
								<span class="cobble-block-state-off"><?php esc_html_e( 'Hidden', 'cobbleandcandle-core' ); ?></span>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endforeach; ?>
		</div>
		<p class="cobble-actions">
			<?php submit_button( __( 'Save blocks', 'cobbleandcandle-core' ), 'primary', 'submit', false ); ?>
			<button type="submit" class="button" name="cobble_do" value="all"><?php esc_html_e( 'Show all blocks', 'cobbleandcandle-core' ); ?></button>
		</p>
	</form>
	<p class="cobble-actions">
		<a class="button" href="<?php echo esc_url( cobble_setup_url( 'done' ) ); ?>"><?php esc_html_e( 'Back to the checklist', 'cobbleandcandle-core' ); ?></a>
	</p>
	<?php
}
