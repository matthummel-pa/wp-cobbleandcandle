<?php
/**
 * A public, read-only JSON feed of the menus for ordering apps, kiosks, digital signs and search tools:
 *
 *     GET /wp-json/cobbleandcandle/v1/menus            every menu
 *     GET /wp-json/cobbleandcandle/v1/menus?location=chandlers-wharf   only what that house serves
 *
 * It carries what the menu page already shows to anyone: dishes, prices, sizes, dietary tags, allergens, calories, photos
 * and whether a dish is sold out today. Nothing private, so it needs no login.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * One dish as the feed shows it.
 *
 * @param array<string, mixed> $item  A cobble_menu_item() array.
 * @param array<int, string>   $slugs Location ID => slug.
 * @return array<string, mixed>
 */
function cobble_menu_feed_item( array $item, array $slugs ) {
	$image = $item['image_id'] ? wp_get_attachment_image_url( (int) $item['image_id'], 'medium_large' ) : '';
	$sizes = array();
	foreach ( array_filter( (array) $item['variants'], 'is_array' ) as $variant ) {
		$sizes[] = array(
			'label' => (string) ( $variant['label'] ?? '' ),
			'price' => (string) ( $variant['price'] ?? '' ),
		);
	}
	$where = array();
	foreach ( (array) $item['locations'] as $id ) {
		if ( isset( $slugs[ (int) $id ] ) ) {
			$where[] = $slugs[ (int) $id ];
		}
	}
	/**
	 * One dish in the menu feed.
	 *
	 * @param array<string, mixed> $dish Feed entry.
	 * @param array<string, mixed> $item The dish as the theme sees it.
	 */
	return (array) apply_filters(
		'cobble_menu_feed_item',
		array(
			'id'          => (int) $item['id'],
			'name'        => (string) $item['name'],
			'description' => (string) $item['desc'],
			'price'       => (string) $item['price'],
			'sizes'       => $sizes,
			'diet'        => array_values( array_map( 'strval', (array) $item['diet'] ) ),
			'allergens'   => array_values( (array) $item['allergens'] ),
			'calories'    => $item['calories'] > 0 ? (int) $item['calories'] : null,
			'sold_out'    => (bool) $item['soldout'],
			'flag'        => (string) $item['flag'],
			'image'       => $image ? (string) $image : null,
			'locations'   => $where, // Empty: every location.
		),
		$item
	);
}

/**
 * The feed's data: every menu that has dishes, optionally only what one location serves.
 *
 * Shared by the public JSON feed, llms.txt and the assistant tools (includes/ai.php), so they never disagree.
 *
 * @param string $only Location slug, or '' for every location.
 * @return array<string, mixed>
 */
function cobble_menu_feed_data( $only = '' ) {
	$locations = array();
	foreach ( cobble_get_locations() as $place ) {
		$locations[ (int) $place->ID ] = (string) $place->post_name;
	}
	$only = in_array( $only, $locations, true ) ? $only : '';
	$out  = array();
	$last = '';
	foreach ( cobble_get_menus() as $menu ) {
		$sections = array();
		foreach ( $menu['sections'] as $section ) {
			$dishes = array();
			foreach ( $section['items'] as $item ) {
				$entry = cobble_menu_feed_item( $item, $locations );
				if ( '' !== $only && $entry['locations'] && ! in_array( $only, $entry['locations'], true ) ) {
					continue;
				}
				$dishes[] = $entry;
			}
			if ( $dishes ) {
				$sections[] = array(
					'name'  => html_entity_decode( $section['term']->name, ENT_QUOTES, 'UTF-8' ),
					'slug'  => $section['term']->slug,
					'items' => $dishes,
				);
			}
		}
		if ( ! $sections ) {
			continue;
		}
		$last  = max( $last, (string) $menu['updated'] );
		$out[] = array(
			'name'     => html_entity_decode( $menu['term']->name, ENT_QUOTES, 'UTF-8' ),
			'slug'     => $menu['term']->slug,
			'intro'    => (string) $menu['intro'],
			'served'   => (string) $menu['served'],
			'order'    => $menu['order'] ? $menu['order'] : null,
			'sections' => $sections,
		);
	}
	return array(
		'version'   => 1,
		'site'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'currency'  => (string) apply_filters( 'cobble_currency', 'USD' ),
		'updated'   => $last ? gmdate( DATE_ATOM, strtotime( $last . ' UTC' ) ) : null,
		'location'  => '' !== $only ? $only : null,
		'locations' => array_values( $locations ),
		'allergens' => cobble_menu_allergens(),
		'menus'     => $out,
	);
}

/**
 * The feed.
 *
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response
 */
function cobble_menu_feed( WP_REST_Request $request ) {
	$response = new WP_REST_Response( cobble_menu_feed_data( (string) $request->get_param( 'location' ) ) );
	$response->header( 'Cache-Control', 'public, max-age=300' );
	return $response;
}

/**
 * Register the route.
 */
function cobble_menu_feed_route() {
	register_rest_route(
		'cobbleandcandle/v1',
		'/menus',
		array(
			'methods'             => 'GET',
			'callback'            => 'cobble_menu_feed',
			'permission_callback' => '__return_true', // Public on purpose: it only repeats the public menu page.
			'args'                => array(
				'location' => array(
					'type'              => 'string',
					'sanitize_callback' => 'sanitize_title',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'cobble_menu_feed_route' );
