<?php
/**
 * Menu and event queries for themes: menus with sections and items, chef's picks, upcoming events.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Terms of a taxonomy ordered by the cobble_order term meta, then name.
 *
 * @param string               $taxonomy Taxonomy.
 * @param array<string, mixed> $args     Extra get_terms() args.
 * @return array<int, \WP_Term>
 */
function cobble_ordered_terms( $taxonomy, array $args = array() ) {
	$terms = get_terms(
		array_merge(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => true,
			),
			$args
		)
	);
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort(
		$terms,
		static function ( $a, $b ) {
			return array( (int) get_term_meta( $a->term_id, 'cobble_order', true ), $a->name ) <=> array( (int) get_term_meta( $b->term_id, 'cobble_order', true ), $b->name );
		}
	);
	return $terms;
}

/**
 * The allergens a dish can be marked with: key => label. These are the nine major food allergens named by the US FDA.
 * A dish with none ticked simply has no allergen information: it is not a promise that it contains none.
 *
 * @return array<string, string>
 */
function cobble_menu_allergens() {
	/**
	 * Allergens offered on a dish, for example to add the EU's other allergens (celery, mustard, lupin, molluscs, sulphites).
	 *
	 * @param array<string, string> $allergens Key => label. Keys: lowercase a-z, 0-9 and _.
	 */
	return (array) apply_filters(
		'cobble_menu_allergens',
		array(
			'milk'      => __( 'Milk', 'cobbleandcandle-core' ),
			'eggs'      => __( 'Eggs', 'cobbleandcandle-core' ),
			'fish'      => __( 'Fish', 'cobbleandcandle-core' ),
			'shellfish' => __( 'Shellfish', 'cobbleandcandle-core' ),
			'tree_nuts' => __( 'Tree nuts', 'cobbleandcandle-core' ),
			'peanuts'   => __( 'Peanuts', 'cobbleandcandle-core' ),
			'wheat'     => __( 'Wheat', 'cobbleandcandle-core' ),
			'soy'       => __( 'Soy', 'cobbleandcandle-core' ),
			'sesame'    => __( 'Sesame', 'cobbleandcandle-core' ),
		)
	);
}

/**
 * An ordering link for a whole menu (a takeout or catering menu), named after its service ("Order on Toast").
 *
 * @param string $url Link.
 * @return array{url: string, label: string, provider: string}|array{}
 */
function cobble_menu_order_link( $url ) {
	$url = (string) $url;
	if ( '' === $url || ! cobble_is_web_link( $url ) ) {
		return array();
	}
	$provider = cobble_provider_for_url( $url );
	$name     = $provider ? (string) $provider['label'] : '';
	return array(
		'url'      => $url,
		/* translators: %s: ordering provider, such as Toast or DoorDash. */
		'label'    => '' !== $name ? sprintf( __( 'Order on %s', 'cobbleandcandle-core' ), $name ) : __( 'Order online', 'cobbleandcandle-core' ),
		'provider' => $name,
	);
}

/**
 * Display data for one menu item (strings raw; escape on output).
 *
 * @param int|\WP_Post $item Menu item post or ID.
 * @return array<string, mixed>
 */
function cobble_menu_item( $item ) {
	$post = get_post( $item );
	if ( ! $post ) {
		return array();
	}
	return array(
		'id'        => $post->ID,
		'name'      => cobble_plain_title( $post ),
		'desc'      => $post->post_excerpt,
		'price'     => (string) get_post_meta( $post->ID, 'cobble_price', true ),
		'variants'  => (array) get_post_meta( $post->ID, 'cobble_variants', true ),
		'diet'      => (array) get_post_meta( $post->ID, 'cobble_diet', true ),
		'allergens' => array_values( array_intersect( array_keys( cobble_menu_allergens() ), array_map( 'strval', (array) get_post_meta( $post->ID, 'cobble_allergens', true ) ) ) ),
		'calories'  => (int) get_post_meta( $post->ID, 'cobble_calories', true ),
		'soldout'   => (bool) get_post_meta( $post->ID, 'cobble_soldout', true ),
		'flag'      => (string) get_post_meta( $post->ID, 'cobble_flag', true ),
		'image_id'  => (int) get_post_thumbnail_id( $post ),
		'locations' => (array) get_post_meta( $post->ID, 'cobble_available_at', true ),
		'modified'  => (string) $post->post_modified_gmt,
	);
}

/**
 * Items for a menu (and optional section), in menu order.
 *
 * @param int      $menu_id    cobble_menu term ID.
 * @param int|null $section_id cobble_menu_section term ID.
 * @param int      $limit      Max items (-1 for all).
 * @return array<int, array<string, mixed>>
 */
function cobble_menu_items( $menu_id, $section_id = null, $limit = -1 ) {
	$tax = array(
		array(
			'taxonomy' => 'cobble_menu',
			'terms'    => (int) $menu_id,
		),
	);
	if ( $section_id ) {
		$tax[] = array(
			'taxonomy' => 'cobble_menu_section',
			'terms'    => (int) $section_id,
		);
	}
	$posts = get_posts(
		array(
			'post_type'      => 'cobble_menu_item',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
			),
			'tax_query'      => array_merge( array( 'relation' => 'AND' ), $tax ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- small, cached menu lists.
			'no_found_rows'  => true,
		)
	);
	return array_map( 'cobble_menu_item', $posts );
}

/**
 * All menus with their sections and items: [{term, intro, sections: [{term, items}]}].
 *
 * @return array<int, array<string, mixed>>
 */
function cobble_get_menus() {
	$menus    = cobble_ordered_terms( 'cobble_menu' );
	$sections = cobble_ordered_terms( 'cobble_menu_section' );
	if ( ! $menus ) {
		return array();
	}
	// One query for every item (terms and meta primed with it), grouped below: not one query per menu × section.
	$posts  = get_posts(
		array(
			'post_type'      => 'cobble_menu_item',
			'post_status'    => 'publish',
			'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- every dish on every menu, in one query instead of dozens.
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one query for all menus.
				array(
					'taxonomy' => 'cobble_menu',
					'terms'    => wp_list_pluck( $menus, 'term_id' ),
				),
			),
			'no_found_rows'  => true,
		)
	);
	$groups = array();
	foreach ( $posts as $post ) {
		$item      = null;
		$in_menus  = wp_list_pluck( (array) get_the_terms( $post, 'cobble_menu' ), 'term_id' );
		$in_sects  = wp_list_pluck( (array) get_the_terms( $post, 'cobble_menu_section' ), 'term_id' );
		foreach ( $in_menus as $menu_id ) {
			foreach ( $in_sects as $section_id ) {
				$item                                 = $item ? $item : cobble_menu_item( $post );
				$groups[ $menu_id ][ $section_id ][] = $item;
			}
		}
	}
	$out = array();
	foreach ( $menus as $menu ) {
		$menu_sections = array();
		foreach ( $sections as $section ) {
			if ( ! empty( $groups[ $menu->term_id ][ $section->term_id ] ) ) {
				$menu_sections[] = array(
					'term'  => $section,
					'items' => $groups[ $menu->term_id ][ $section->term_id ],
				);
			}
		}
		$modified = '';
		foreach ( $menu_sections as $menu_section ) {
			foreach ( $menu_section['items'] as $menu_item ) {
				$modified = max( $modified, (string) $menu_item['modified'] ); // GMT 'Y-m-d H:i:s' strings sort as dates.
			}
		}
		$out[] = array(
			'term'     => $menu,
			'intro'    => (string) get_term_meta( $menu->term_id, 'cobble_intro', true ),
			'served'   => (string) get_term_meta( $menu->term_id, 'cobble_served', true ),
			'order'    => cobble_menu_order_link( (string) get_term_meta( $menu->term_id, 'cobble_order_url', true ) ),
			'updated'  => $modified,
			'sections' => $menu_sections,
		);
	}
	return $out;
}

/**
 * Menu items flagged as Chef's picks.
 *
 * @param int $limit Max items.
 * @return array<int, array<string, mixed>>
 */
function cobble_chef_picks( $limit = 3 ) {
	$posts = get_posts(
		array(
			'post_type'      => 'cobble_menu_item',
			'post_status'    => 'publish',
			'posts_per_page' => $limit * 3, // Over-fetch: duplicates across menus are dropped below.
			'meta_key'       => 'cobble_chef_pick', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small post type.
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'orderby'        => array(
		'menu_order' => 'ASC',
		'date'       => 'ASC',
		),
			'no_found_rows'  => true,
		)
	);
	$seen  = array();
	$out   = array();
	foreach ( $posts as $post ) {
		$key = strtolower( $post->post_title ); // The same dish can sit on several menus.
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$out[]        = cobble_menu_item( $post );
	}
	return array_slice( $out, 0, $limit );
}

/**
 * Display data for one event.
 *
 * @param int|\WP_Post $event Event post or ID.
 * @return array<string, mixed>
 */
function cobble_event( $event ) {
	$post = get_post( $event );
	if ( ! $post ) {
		return array();
	}
	$start    = (string) get_post_meta( $post->ID, 'cobble_start', true );
	$time     = $start ? date_create_immutable( $start, wp_timezone() ) : false;
	$location = (int) get_post_meta( $post->ID, 'cobble_location', true );
	$booking  = (string) get_post_meta( $post->ID, 'cobble_booking_url', true );
	$rows     = static function ( $key, array $needs ) use ( $post ) {
		// A repeater's rows that have every field in $needs filled in.
		return array_values(
			array_filter(
				(array) get_post_meta( $post->ID, $key, true ),
				static function ( $row ) use ( $needs ) {
					foreach ( $needs as $need ) {
						if ( ! is_array( $row ) || '' === trim( (string) ( $row[ $need ] ?? '' ) ) ) {
							return false;
						}
					}
					return true;
				}
			)
		);
	};
	return array(
		'id'           => $post->ID,
		'title'        => cobble_plain_title( $post ),
		'url'          => get_permalink( $post ),
		'excerpt'      => $post->post_excerpt,
		'image_id'     => (int) get_post_thumbnail_id( $post ),
		'type'         => (string) get_post_meta( $post->ID, 'cobble_type', true ),
		'start'        => $start,
		'iso'          => $time ? $time->format( DATE_ATOM ) : '',
		'weekday'      => $time ? wp_date( 'D', $time->getTimestamp() ) : '',
		'day'          => $time ? wp_date( 'j', $time->getTimestamp() ) : '',
		'month'        => $time ? wp_date( 'M', $time->getTimestamp() ) : '',
		'when'         => $time ? wp_date( 'D j M · g:i a', $time->getTimestamp() ) : '',
		'location'     => $location ? cobble_plain_title( $location ) : '',
		'price'        => (string) get_post_meta( $post->ID, 'cobble_price', true ),
		'availability' => (string) get_post_meta( $post->ID, 'cobble_availability', true ),
		'location_id'  => $location,
		'end'          => (string) get_post_meta( $post->ID, 'cobble_end', true ),
		'booking_url'  => (string) get_post_meta( $post->ID, 'cobble_booking_url', true ),
		'courses'      => array_values( array_filter( (array) get_post_meta( $post->ID, 'cobble_courses', true ), 'is_array' ) ),
		'doors'        => (string) get_post_meta( $post->ID, 'cobble_doors', true ),
		'mode'         => (string) ( get_post_meta( $post->ID, 'cobble_mode', true ) ?: 'in_person' ),
		'online_url'   => (string) get_post_meta( $post->ID, 'cobble_online_url', true ),
		'status'       => (string) ( get_post_meta( $post->ID, 'cobble_status', true ) ?: 'scheduled' ),
		'state'        => function_exists( 'cobble_event_state' ) ? cobble_event_state( $post->ID ) : 'open',
		'tiers'        => $rows( 'cobble_tiers', array( 'name' ) ),
		'sales_end'    => (string) get_post_meta( $post->ID, 'cobble_sales_end', true ),
		'facebook_url' => (string) get_post_meta( $post->ID, 'cobble_facebook_url', true ),
		'signup'       => (bool) get_post_meta( $post->ID, 'cobble_signup', true ),
		'provider'     => function_exists( 'cobble_event_provider' ) ? cobble_event_provider( $booking ) : '',
		'seats_left'   => function_exists( 'cobble_event_seats_left' ) ? cobble_event_seats_left( $post->ID ) : null,
		'host'         => (string) get_post_meta( $post->ID, 'cobble_host', true ),
		'age'          => (string) get_post_meta( $post->ID, 'cobble_age', true ),
		'included'     => array_values( array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $post->ID, 'cobble_included', true ) ) ) ) ),
		'lineup'       => $rows( 'cobble_lineup', array( 'name' ) ),
		'details'      => $rows( 'cobble_details', array( 'label', 'value' ) ),
		'refund'       => (string) get_post_meta( $post->ID, 'cobble_refund', true ),
		'faqs'         => $rows( 'cobble_faqs', array( 'question', 'answer' ) ),
	);
}

/**
 * Upcoming events (start today or later), soonest first.
 *
 * @param int $limit Max events.
 * @return array<int, array<string, mixed>>
 */
function cobble_upcoming_events( $limit = 3 ) {
	$today = wp_date( 'Y-m-d\T00:00' );
	$posts = get_posts(
		array(
			'post_type'      => 'cobble_event',
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
			'meta_key'       => 'cobble_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small post type.
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => 'cobble_start',
					'value'   => $today,
					'compare' => '>=',
				),
			),
			'no_found_rows'  => true,
		)
	);
	return array_map( 'cobble_event', $posts );
}
