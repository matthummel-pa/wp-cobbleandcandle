<?php
/**
 * Interactivity API: the shared "cobbleandcandle/site" store (current location and open-now status).
 *
 * build/site-store.js (source: js/site-store.js) is registered as the script module "@cobbleandcandle/site". Blocks
 * that bind to it list that id in their block.json viewScriptModule, so WordPress loads it only on pages that need it.
 * Their markup carries data-wp-* directives; WordPress renders those on the server with the state set here, so the first
 * paint is complete without JavaScript.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

const COBBLE_SITE_STORE = 'cobbleandcandle/site';

/**
 * Register the shared store module. Runs before the blocks register (init, 10) so their block.json can name it.
 */
function cobble_register_site_store() {
	$asset_file = COBBLE_CORE_DIR . 'build/site-store.asset.php';
	if ( ! function_exists( 'wp_register_script_module' ) || ! is_readable( $asset_file ) ) {
		return; // No build (a source checkout before `npm run build`): the server-rendered markup still shows.
	}
	$asset = require $asset_file;
	wp_register_script_module(
		'@cobbleandcandle/site',
		COBBLE_CORE_URL . 'build/site-store.js',
		$asset['dependencies'] ?? array( '@wordpress/interactivity' ),
		$asset['version'] ?? COBBLE_CORE_VERSION
	);
}
add_action( 'init', 'cobble_register_site_store', 5 );

/**
 * One location as the store holds it: only what the directives and the open-now clock read.
 *
 * @param array<string, mixed> $l A location from cobble_location().
 * @return array<string, mixed>
 */
function cobble_site_store_location( array $l ) {
	$order_links = array();
	foreach ( (array) ( $l['order_links'] ?? array() ) as $link ) {
		$label         = (string) $link['label'];
		$order_links[] = array(
			'url'   => (string) $link['url'],
			'label' => $label,
			// The generic label reads better as a call to action on the order card.
			'cta'   => __( 'Order online', 'cobbleandcandle-core' ) === $label ? __( 'Start an order', 'cobbleandcandle-core' ) : $label,
		);
	}
	return array(
		'slug'        => (string) $l['slug'],
		'name'        => (string) $l['name'],
		'address'     => (string) $l['address'],
		'today'       => (string) $l['today'],
		'phone'       => (string) $l['phone'],
		'tel'         => (string) $l['tel'],
		'map_url'     => (string) $l['map_url'],
		'order_url'   => (string) $l['order_url'],
		'order_links' => $order_links,
		'no_order'    => ! $order_links, // A plain boolean, so directives need no negation.
		'status'      => $l['status'],
		'windows'     => cobble_status_windows( (int) $l['id'] ),
	);
}

/**
 * Fill the shared store's server state, once per request. Called before an interactive block renders.
 */
function cobble_site_interactivity_state() {
	static $done = false;
	if ( $done || ! function_exists( 'wp_interactivity_state' ) ) {
		return;
	}
	$done      = true;
	$locations = array_values( array_filter( array_map( 'cobble_location', cobble_get_locations() ) ) );
	$current   = cobble_current_location();
	$index     = 0;
	foreach ( $locations as $i => $l ) {
		if ( ( $current['id'] ?? 0 ) === $l['id'] ) {
			$index = $i;
		}
	}
	$store      = array_map( 'cobble_site_store_location', $locations );
	$is_current = array();
	foreach ( $store as $i => $l ) {
		$is_current[ $l['slug'] ] = $i === $index;
	}

	wp_interactivity_state(
		COBBLE_SITE_STORE,
		array(
			'locations' => $store,
			'current'   => $index,
			// Kept in step with `current` by the store's sync(), so directives read a plain path on the server and in the browser.
			'loc'       => $store[ $index ] ?? array(
				'slug'        => '',
				'name'        => '',
				'address'     => '',
				'today'       => '',
				'phone'       => '',
				'tel'         => '',
				'map_url'     => '',
				'order_links' => array(),
				'no_order'    => true,
				'status'      => array(
					'state' => 'off',
					'text'  => '',
				),
			),
			'isCurrent' => (object) $is_current,
			'tz'        => wp_timezone_string(),
			'labels'    => cobble_status_labels(),
		)
	);
}
