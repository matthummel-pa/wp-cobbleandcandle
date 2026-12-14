<?php
/**
 * Block Bindings: the "cobbleandcandle/location" source, which reads one field of a location (cobble_location meta).
 *
 * Any bindable attribute can use it: a core Paragraph or Button anywhere, and, since WordPress 6.9 lets custom blocks
 * opt in (block_bindings_supported_attributes_{$block_type}), the Location Details block's own reserve button.
 *
 *     "metadata": { "bindings": { "reserveUrl": { "source": "cobbleandcandle/location", "args": { "key": "booking_url" } } } }
 *
 * Which location: `args.location` (a post ID), else the block's own locationId attribute, else the location being
 * viewed (the single location template, through the postId context), else the current location.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

const COBBLE_BINDINGS_SOURCE = 'cobbleandcandle/location';

/**
 * The fields the source can return: key => [label, kind]. Kind 'url' values are URLs; 'text' values are plain text.
 *
 * @return array<string, array{0: string, 1: string}>
 */
function cobble_binding_fields() {
	return array(
		'name'          => array( __( 'Name', 'cobbleandcandle-core' ), 'text' ),
		'address'       => array( __( 'Address', 'cobbleandcandle-core' ), 'text' ),
		'phone'         => array( __( 'Phone', 'cobbleandcandle-core' ), 'text' ),
		'tel'           => array( __( 'Phone link', 'cobbleandcandle-core' ), 'url' ),
		'email'         => array( __( 'Email', 'cobbleandcandle-core' ), 'text' ),
		'today'         => array( __( 'Today’s hours', 'cobbleandcandle-core' ), 'text' ),
		'map_url'       => array( __( 'Directions link', 'cobbleandcandle-core' ), 'url' ),
		'booking_url'   => array( __( 'Booking page link', 'cobbleandcandle-core' ), 'url' ),
		'order_url'     => array( __( 'Order online link', 'cobbleandcandle-core' ), 'url' ),
		'url'           => array( __( 'Location page link', 'cobbleandcandle-core' ), 'url' ),
		'parking'       => array( __( 'Parking', 'cobbleandcandle-core' ), 'text' ),
		'transit'       => array( __( 'Transit', 'cobbleandcandle-core' ), 'text' ),
		'accessibility' => array( __( 'Access', 'cobbleandcandle-core' ), 'text' ),
	);
}

/**
 * Register the source.
 */
function cobble_register_block_bindings() {
	if ( ! function_exists( 'register_block_bindings_source' ) ) {
		return;
	}
	register_block_bindings_source(
		COBBLE_BINDINGS_SOURCE,
		array(
			'label'              => __( 'Cobble & Candle location', 'cobbleandcandle-core' ),
			'get_value_callback' => 'cobble_location_binding_value',
			'uses_context'       => array( 'postId', 'postType' ),
		)
	);
}
add_action( 'init', 'cobble_register_block_bindings' );

/**
 * Location Details: its reserve button's link and label can be bound (WordPress 6.9+).
 *
 * @param string[] $attributes Attribute names that accept bindings.
 * @return string[]
 */
function cobble_location_details_bindable( $attributes ) {
	return array_values( array_unique( array_merge( (array) $attributes, array( 'reserveUrl', 'reserveLabel' ) ) ) );
}
add_filter( 'block_bindings_supported_attributes_cobbleandcandle/location-details', 'cobble_location_details_bindable' );

/**
 * Whether a post ID is a location anyone may see: published (cobble_is_public_location()) and not password-protected.
 * Bindings and the Location Details picker use it so a chosen ID never reveals a draft, private or protected location.
 *
 * @param int $id Post ID.
 * @return bool
 */
function cobble_is_visible_location( $id ) {
	$id = (int) $id;
	return cobble_is_pro() && $id > 0 && cobble_is_public_location( $id ) && ! post_password_required( $id );
}

/**
 * The location a binding reads from, as a published cobble_location post ID (0 when there is none).
 *
 * @param array<string, mixed> $source_args    Binding args.
 * @param WP_Block             $block_instance The block being rendered.
 * @return int
 */
function cobble_binding_location_id( array $source_args, $block_instance ) {
	$candidates = array(
		(int) ( $source_args['location'] ?? 0 ),
		(int) ( $block_instance->attributes['locationId'] ?? 0 ),
	);
	if ( 'cobble_location' === ( $block_instance->context['postType'] ?? '' ) ) {
		$candidates[] = (int) ( $block_instance->context['postId'] ?? 0 );
	}
	foreach ( $candidates as $id ) {
		if ( cobble_is_visible_location( $id ) ) {
			return $id;
		}
	}
	$current = cobble_current_location();
	return (int) ( $current['id'] ?? 0 );
}

/**
 * Value for one bound attribute.
 *
 * @param array<string, mixed> $source_args    Binding args: key (a cobble_binding_fields() key), optional location.
 * @param WP_Block             $block_instance The block being rendered.
 * @param string               $attribute_name The bound attribute.
 * @return string|null Null leaves the attribute as saved.
 */
function cobble_location_binding_value( array $source_args, $block_instance, $attribute_name ) {
	$key    = sanitize_key( (string) ( $source_args['key'] ?? '' ) );
	$fields = cobble_binding_fields();
	if ( ! isset( $fields[ $key ] ) ) {
		return null;
	}
	$id = cobble_binding_location_id( $source_args, $block_instance );
	if ( ! $id ) {
		return null;
	}
	$l     = cobble_location( $id );
	$notes = array(
		'parking'       => 'cobble_parking',
		'transit'       => 'cobble_transit',
		'accessibility' => 'cobble_accessibility',
	);
	$value = isset( $notes[ $key ] ) ? (string) get_post_meta( $id, $notes[ $key ], true ) : (string) ( $l[ $key ] ?? '' );
	if ( '' === $value ) {
		return null;
	}
	if ( 'url' === $fields[ $key ][1] ) {
		return esc_url_raw( $value, array( 'http', 'https', 'tel', 'mailto' ) );
	}
	// Plain text only goes into text attributes, never into a link or image source.
	if ( ! in_array( $attribute_name, array( 'content', 'text', 'alt', 'title', 'caption', 'reserveLabel' ), true ) ) {
		return null;
	}
	// Rich-text attributes (a Paragraph's content) are HTML: escape plain text before it goes in.
	return in_array( $attribute_name, array( 'content', 'text', 'caption' ), true ) ? esc_html( $value ) : $value;
}
