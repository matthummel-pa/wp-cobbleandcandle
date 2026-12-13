<?php
/**
 * Setup checklist: the Done tab of Settings → Theme Settings shows what is finished and what is still to do, worked out
 * from the site as it is now (so it stays right when the owner changes something elsewhere), with a link to fix each item.
 *
 * Items are either "needed" (the site is not ready for guests without them) or "extra" (makes it better, never blocks).
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Locations that have no open day at all.
 *
 * @return array<int, \WP_Post>
 */
function cobble_checklist_locations_without_hours() {
	$missing = array();
	foreach ( cobble_get_locations() as $location ) {
		$week = get_post_meta( $location->ID, 'cobble_hours', true );
		$open = false;
		foreach ( is_array( $week ) ? $week : array() as $row ) {
			$open = $open || null !== cobble_day_window( $row );
		}
		if ( ! $open ) {
			$missing[] = $location;
		}
	}
	return $missing;
}

/**
 * The items, in order.
 *
 * @param array{kinds: array<int, string>} $state Wizard state.
 * @return array<int, array{key: string, group: string, label: string, done: bool, hint: string, url: string}>
 */
function cobble_setup_checklist( array $state ) {
	$kinds     = $state['kinds'];
	$locations = cobble_get_locations();
	$items     = array();
	$pro       = cobble_is_pro();
	$add       = static function ( $key, $group, $label, $done, $hint, $url ) use ( &$items ) {
		$items[] = array(
			'key'   => $key,
			'group' => $group,
			'label' => $label,
			'done'  => (bool) $done,
			'hint'  => $hint,
			'url'   => $url,
		);
	};

	$add( 'identity', 'needed', __( 'Your name and a one-line description', 'cobbleandcandle-core' ), '' !== trim( (string) get_option( 'blogname' ) ) && '' !== trim( (string) get_option( 'blogdescription' ) ), __( 'Shown in search results and when your site is shared.', 'cobbleandcandle-core' ), cobble_setup_url( 'brand' ) );
	$add( 'timezone', 'needed', __( 'Your timezone', 'cobbleandcandle-core' ), '' !== (string) get_option( 'timezone_string' ), __( 'So “Open now” and booking times are right, including daylight saving.', 'cobbleandcandle-core' ), cobble_setup_url( 'brand' ) );
	// Locations and hours are Pro: on the free edition the checklist leaves them out.
	if ( $pro ) {
		$add( 'location', 'needed', __( 'At least one location', 'cobbleandcandle-core' ), (bool) $locations, __( 'Your address, phone and how guests book.', 'cobbleandcandle-core' ), admin_url( $locations ? 'edit.php?post_type=cobble_location' : 'post-new.php?post_type=cobble_location' ) );

		$no_hours = cobble_checklist_locations_without_hours();
		$add(
			'hours',
			'needed',
			__( 'Opening hours for every location', 'cobbleandcandle-core' ),
			$locations && ! $no_hours,
			$locations
				? ( $no_hours ? sprintf( /* translators: %s: location names. */ __( 'Missing for: %s.', 'cobbleandcandle-core' ), implode( ', ', array_map( static fn( $post ) => cobble_plain_title( $post ), $no_hours ) ) ) : __( 'Every location has them.', 'cobbleandcandle-core' ) )
				: __( 'Add a location first.', 'cobbleandcandle-core' ),
			$no_hours ? (string) get_edit_post_link( $no_hours[0]->ID, 'raw' ) : admin_url( 'edit.php?post_type=cobble_location' )
		);
	}

	$menu_items = (int) wp_count_posts( 'cobble_menu_item' )->publish;
	$add( 'menu', 'needed', __( 'Your menu', 'cobbleandcandle-core' ), $menu_items > 0, $menu_items ? sprintf( /* translators: %d: number of dishes. */ _n( '%d dish added.', '%d dishes added.', $menu_items, 'cobbleandcandle-core' ), $menu_items ) : __( 'Add dishes one by one, or import a spreadsheet.', 'cobbleandcandle-core' ), admin_url( $menu_items ? 'edit.php?post_type=cobble_menu_item' : 'edit.php?post_type=cobble_menu_item&page=cobble-menu-import' ) );

	if ( in_array( 'rooms', $kinds, true ) && post_type_exists( 'cobble_room' ) ) {
		$rooms = (int) wp_count_posts( 'cobble_room' )->publish;
		$add( 'rooms', 'needed', __( 'Your rooms', 'cobbleandcandle-core' ), $rooms > 0, __( 'Prices, photos and calendar links.', 'cobbleandcandle-core' ), admin_url( 'edit.php?post_type=cobble_room' ) );
	}

	$front = 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) && 'publish' === get_post_status( (int) get_option( 'page_on_front' ) );
	$pages = cobble_setup_pages();
	$have  = static fn( $key ) => isset( $pages[ $key ] ) && 'published' === cobble_setup_page_state( $pages[ $key ][1] )['state'];
	$add( 'pages', 'needed', $pro ? __( 'A front page, a Menu page and a Reservations page', 'cobbleandcandle-core' ) : __( 'A front page and a Menu page', 'cobbleandcandle-core' ), $front && $have( 'menu' ) && ( ! $pro || $have( 'reservations' ) ), __( 'The setup creates them in one click.', 'cobbleandcandle-core' ), cobble_setup_url( 'pages' ) );

	if ( isset( get_registered_nav_menus()['primary_navigation'] ) ) {
		$menu_id = (int) ( get_nav_menu_locations()['primary_navigation'] ?? 0 );
		$add( 'navigation', 'needed', __( 'A main menu in the header', 'cobbleandcandle-core' ), $menu_id && is_nav_menu( $menu_id ) && wp_get_nav_menu_items( $menu_id ), __( 'So visitors can find your pages.', 'cobbleandcandle-core' ), cobble_setup_url( 'pages' ) );
	}

	$add( 'permalinks', 'needed', __( 'Clean links such as /menu/', 'cobbleandcandle-core' ), '' !== (string) get_option( 'permalink_structure' ), __( 'Settings → Permalinks → Post name.', 'cobbleandcandle-core' ), admin_url( 'options-permalink.php' ) );

	$problems = array_filter( cobble_status_checks(), static fn( $check ) => 'fail' === $check[1] );
	$add( 'health', 'needed', __( 'The site health check shows no problems', 'cobbleandcandle-core' ), ! $problems, $problems ? sprintf( /* translators: %d: number of problems. */ _n( '%d problem to fix.', '%d problems to fix.', count( $problems ), 'cobbleandcandle-core' ), count( $problems ) ) : __( 'All clear.', 'cobbleandcandle-core' ), admin_url( 'tools.php?page=cobble-status' ) );

	$logo = (int) cobble_setting( 'logo_id' ) || (int) get_theme_mod( 'custom_logo' );
	$add( 'logo', 'extra', __( 'Your logo', 'cobbleandcandle-core' ), $logo, __( 'Without one, the header uses your first initial.', 'cobbleandcandle-core' ), cobble_setup_url( 'brand' ) );

	if ( $pro ) {
		$reachable = (bool) $locations;
		foreach ( $locations as $location ) {
			$data      = cobble_location( $location );
			$reachable = $reachable && ( '' !== $data['phone'] || '' !== $data['booking_url'] || '' !== $data['booking_mode'] );
		}
		$add( 'booking', 'extra', __( 'A way to book or call at every location', 'cobbleandcandle-core' ), $reachable, __( 'A phone number, a booking link or the booking form.', 'cobbleandcandle-core' ), admin_url( 'edit.php?post_type=cobble_location' ) );

		if ( array_intersect( array( 'restaurant', 'bar' ), $kinds ) ) {
			$add( 'search', 'extra', __( 'Cuisine and price range', 'cobbleandcandle-core' ), '' !== cobble_setting( 'cuisine' ) && '' !== cobble_setting( 'price_range' ), __( 'Helps Google show your place in the right searches.', 'cobbleandcandle-core' ), cobble_setup_url( 'brand' ) );
		}
		$add( 'social', 'extra', __( 'A social profile', 'cobbleandcandle-core' ), (bool) cobble_social_profiles(), __( 'Linked in your footer and in search results.', 'cobbleandcandle-core' ), cobble_setup_url( 'social' ) );
	}
	$posts = (int) wp_count_posts( 'post' )->publish;
	$add( 'journal', 'extra', __( 'A first journal post', 'cobbleandcandle-core' ), $posts > 0, __( 'News and stories keep your site fresh. Choose the Journal page under Settings → Reading → Posts page.', 'cobbleandcandle-core' ), admin_url( 'post-new.php' ) );
	if ( $pro ) {
		$add( 'newsletter', 'extra', __( 'A newsletter sign-up', 'cobbleandcandle-core' ), function_exists( 'cobble_newsletter_ready' ) && cobble_newsletter_ready(), __( 'Collect addresses for Mailchimp, Constant Contact or any service.', 'cobbleandcandle-core' ), cobble_setup_url( 'newsletter' ) );
	}
	$add( 'https', 'extra', __( 'Your site uses https://', 'cobbleandcandle-core' ), 'https' === wp_parse_url( home_url(), PHP_URL_SCHEME ), __( 'Needs a certificate from your host.', 'cobbleandcandle-core' ), admin_url( 'options-general.php' ) );

	return $items;
}

/**
 * The Done tab's checklist.
 *
 * @param array{kinds: array<int, string>} $state Wizard state.
 */
function cobble_render_setup_checklist( array $state ) {
	$items  = cobble_setup_checklist( $state );
	$needed = array_values( array_filter( $items, static fn( $item ) => 'needed' === $item['group'] ) );
	$extra  = array_values( array_filter( $items, static fn( $item ) => 'extra' === $item['group'] ) );
	$done   = count( array_filter( $needed, static fn( $item ) => $item['done'] ) );
	$ready  = $done === count( $needed );
	$groups = array(
		array( __( 'Needed before you go live', 'cobbleandcandle-core' ), $needed ),
		array( __( 'Worth doing', 'cobbleandcandle-core' ), $extra ),
	);
	?>
	<h2><?php echo esc_html( $ready ? __( 'You’re open', 'cobbleandcandle-core' ) : __( 'Almost open', 'cobbleandcandle-core' ) ); ?></h2>
	<p>
		<?php
		echo esc_html(
			$ready
				? __( 'Everything needed is in place. The ones under “Worth doing” make your site better.', 'cobbleandcandle-core' )
				: sprintf(
					/* translators: 1: number done, 2: number needed. */
					__( '%1$d of %2$d things done. Finish the rest to be ready for guests.', 'cobbleandcandle-core' ),
					$done,
					count( $needed )
				)
		);
		?>
	</p>
	<p><progress max="<?php echo esc_attr( (string) count( $needed ) ); ?>" value="<?php echo esc_attr( (string) $done ); ?>" aria-label="<?php esc_attr_e( 'Setup progress', 'cobbleandcandle-core' ); ?>" style="width:100%;max-width:420px"></progress></p>
	<?php foreach ( $groups as list( $heading, $list ) ) : ?>
		<?php
		if ( ! $list ) {
			continue;
		}
		?>
		<h3><?php echo esc_html( $heading ); ?></h3>
		<ul class="cobble-checklist" style="list-style:none;margin:0 0 18px;padding:0;max-width:760px">
			<?php foreach ( $list as $item ) : ?>
				<li class="<?php echo $item['done'] ? 'is-done' : 'is-todo'; ?>" style="display:flex;gap:10px;align-items:baseline;flex-wrap:wrap;padding:8px 0;border-bottom:1px solid #e6dccb">
					<strong style="min-width:56px"><?php echo $item['done'] ? '✓ ' . esc_html__( 'Done', 'cobbleandcandle-core' ) : '○ ' . esc_html__( 'To do', 'cobbleandcandle-core' ); ?></strong>
					<span style="flex:1 1 220px">
						<?php echo esc_html( $item['label'] ); ?>
						<?php if ( '' !== $item['hint'] ) : ?>
							<br><span class="description"><?php echo esc_html( $item['hint'] ); ?></span>
						<?php endif; ?>
					</span>
					<?php if ( ! $item['done'] ) : ?>
						<a class="button" href="<?php echo esc_url( $item['url'] ); ?>"><?php esc_html_e( 'Fix this', 'cobbleandcandle-core' ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endforeach; ?>
	<?php
}
