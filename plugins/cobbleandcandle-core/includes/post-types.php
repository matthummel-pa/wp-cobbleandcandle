<?php
/**
 * Content types: locations, menu items, events; taxonomies: menus and menu sections.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * A post title as plain text. get_the_title() returns texturized HTML ("&#038;", "&#8217;"),
 * which templates that escape on output would encode a second time.
 *
 * @param int|\WP_Post $post Post or ID.
 * @return string
 */
function cobble_plain_title( $post ) {
	return html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Register post types and taxonomies.
 */
function cobble_register_content_types() {
	// Locations, events and the gallery taxonomy are Pro. A locked type is not registered, so its rows stay in the database
	// and are back on unlock (includes/license.php).
	if ( cobble_is_pro() ) {
		register_post_type(
			'cobble_location',
			array(
				'labels'        => array(
					'name'          => __( 'Locations', 'cobbleandcandle-core' ),
					'singular_name' => __( 'Location', 'cobbleandcandle-core' ),
					'add_new_item'  => __( 'Add location', 'cobbleandcandle-core' ),
					'edit_item'     => __( 'Edit location', 'cobbleandcandle-core' ),
					'all_items'     => __( 'All locations', 'cobbleandcandle-core' ),
				),
				'public'        => true,
				'has_archive'   => 'locations',
				'rewrite'       => array(
					'slug'       => 'locations',
					'with_front' => false,
				),
				'menu_icon'     => 'dashicons-location',
				'menu_position' => 21,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'page-attributes', 'revisions' ),
				'show_in_rest'  => true,
			)
		);
	}

	register_post_type(
		'cobble_menu_item',
		array(
			'labels'        => array(
				'name'          => __( 'Menu items', 'cobbleandcandle-core' ),
				'singular_name' => __( 'Menu item', 'cobbleandcandle-core' ),
				'add_new_item'  => __( 'Add menu item', 'cobbleandcandle-core' ),
				'edit_item'     => __( 'Edit menu item', 'cobbleandcandle-core' ),
				'all_items'     => __( 'All menu items', 'cobbleandcandle-core' ),
				'menu_name'     => __( 'Food & drink', 'cobbleandcandle-core' ),
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_menu'  => true,
			'menu_icon'     => 'dashicons-carrot',
			'menu_position' => 22,
			// 'editor' puts dishes in the block editor, where the price, sizes and diet panels live
			// (WordPress falls back to the classic screen without it). The body stays empty and locked:
			// a dish is its title, description (excerpt), photo and those fields.
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'page-attributes', 'revisions' ),
			'template'      => array(
				array(
					'core/paragraph',
					array( 'placeholder' => __( 'Dishes don’t use this space. Write the description under Excerpt and set prices, sizes and diet in “Price & details” (right).', 'cobbleandcandle-core' ) ),
				),
			),
			'template_lock' => 'all',
			'show_in_rest'  => true,
		)
	);

	if ( cobble_is_pro() ) {
		register_post_type(
			'cobble_event',
			array(
				'labels'        => array(
					'name'          => __( 'Events', 'cobbleandcandle-core' ),
					'singular_name' => __( 'Event', 'cobbleandcandle-core' ),
					'add_new_item'  => __( 'Add event', 'cobbleandcandle-core' ),
					'edit_item'     => __( 'Edit event', 'cobbleandcandle-core' ),
					'all_items'     => __( 'All events', 'cobbleandcandle-core' ),
				),
				'public'        => true,
				'has_archive'   => 'events',
				'rewrite'       => array(
					'slug'       => 'events',
					'with_front' => false,
				),
				'menu_icon'     => 'dashicons-calendar-alt',
				'menu_position' => 23,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields', 'revisions' ),
				'show_in_rest'  => true,
			)
		);
	}

	register_taxonomy(
		'cobble_menu',
		'cobble_menu_item',
		array(
			'labels'            => array(
				'name'          => __( 'Menus', 'cobbleandcandle-core' ),
				'singular_name' => __( 'Menu', 'cobbleandcandle-core' ),
				'add_new_item'  => __( 'Add menu (e.g. Dinner, Bar, Wine)', 'cobbleandcandle-core' ),
			),
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
		)
	);

	register_taxonomy(
		'cobble_menu_section',
		'cobble_menu_item',
		array(
			'labels'            => array(
				'name'          => __( 'Menu sections', 'cobbleandcandle-core' ),
				'singular_name' => __( 'Menu section', 'cobbleandcandle-core' ),
				'add_new_item'  => __( 'Add section (e.g. To begin, Mains)', 'cobbleandcandle-core' ),
			),
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
		)
	);

	if ( cobble_is_pro() ) {
		// Gallery filter chips (Rooms, Plates, …) come from this taxonomy on media items.
		register_taxonomy(
			'cobble_gallery',
			'attachment',
			array(
				'labels'                => array(
					'name'          => __( 'Gallery categories', 'cobbleandcandle-core' ),
					'singular_name' => __( 'Gallery category', 'cobbleandcandle-core' ),
					'add_new_item'  => __( 'Add gallery category (e.g. Rooms, Plates)', 'cobbleandcandle-core' ),
				),
				'hierarchical'          => true,
				'public'                => false,
				'show_ui'               => true,
				'show_admin_column'     => true,
				'show_in_rest'          => true,
				'update_count_callback' => '_update_generic_term_count',
			)
		);
	}

	// Sections and menus are ordered by an integer term meta.
	foreach ( array( 'cobble_menu', 'cobble_menu_section' ) as $taxonomy ) {
		register_term_meta(
			$taxonomy,
			'cobble_order',
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'sanitize_callback' => 'absint',
				'show_in_rest'      => true,
			)
		);
	}
	register_term_meta(
		'cobble_menu',
		'cobble_intro',
		array(
			'type'              => 'string',
			'single'            => true,
			'sanitize_callback' => 'sanitize_text_field',
			'show_in_rest'      => true,
		)
	);
	register_term_meta(
		'cobble_menu',
		'cobble_served',
		array(
			'type'              => 'string',
			'single'            => true,
			'sanitize_callback' => 'sanitize_text_field',
			'show_in_rest'      => true,
		)
	);
	register_term_meta(
		'cobble_menu',
		'cobble_order_url',
		array(
			'type'              => 'string',
			'single'            => true,
			'sanitize_callback' => 'esc_url_raw',
			'show_in_rest'      => true,
		)
	);
}
add_action( 'init', 'cobble_register_content_types' );

/**
 * Hide the Template picker on events, locations and rooms.
 *
 * WordPress offers the theme's own templates (archive-cobble_event, single-cobble_location...) in that picker. The theme
 * already uses the right one for each type automatically, so the list only invites a wrong pick, such as an event page
 * drawn with the Locations template. Telling WordPress there are no alternatives removes the picker from the plain event
 * form and the block editor. A post that already has a template chosen keeps it.
 *
 * Filter `cobble_hide_template_picker` (default true) brings the picker back.
 */
function cobble_hide_template_picker() {
	/**
	 * Hide the Template picker on events, locations and rooms.
	 *
	 * @param bool $hide Default true.
	 */
	if ( ! apply_filters( 'cobble_hide_template_picker', true ) ) {
		return;
	}
	foreach ( array( 'cobble_event', 'cobble_location', 'cobble_room' ) as $post_type ) {
		add_filter( "theme_{$post_type}_templates", '__return_empty_array' );
	}
}
add_action( 'init', 'cobble_hide_template_picker' );
