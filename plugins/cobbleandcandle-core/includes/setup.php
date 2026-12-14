<?php
/**
 * Setup wizard (Settings → Theme Settings): five short steps from a fresh install to a working
 * site, with no WP-CLI. Each step saves on its own, so owners can stop and come back. It never
 * deletes or overwrites content: pages, menus and posts that already exist are kept.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wizard URL (optionally at a step).
 *
 * @param string $step Step key.
 * @return string
 */
function cobble_setup_url( $step = '' ) {
	$url = admin_url( 'options-general.php?page=cobble-setup' );
	return '' === $step ? $url : add_query_arg( 'step', $step, $url );
}

/**
 * Steps: key => label.
 *
 * @return array<string, string>
 */
function cobble_setup_steps() {
	return array(
		'brand'      => __( 'Brand', 'cobbleandcandle-core' ),
		'look'       => __( 'Look', 'cobbleandcandle-core' ),
		'fonts'      => __( 'Fonts', 'cobbleandcandle-core' ),
		'content'    => __( 'Content', 'cobbleandcandle-core' ),
		'pages'      => __( 'Pages & menus', 'cobbleandcandle-core' ),
		'done'       => __( 'Checklist', 'cobbleandcandle-core' ),
		'blocks'     => __( 'Blocks', 'cobbleandcandle-core' ),
		'connect'    => __( 'Connect services', 'cobbleandcandle-core' ),
		'newsletter' => __( 'Newsletter', 'cobbleandcandle-core' ),
		'social'     => __( 'Social & sharing', 'cobbleandcandle-core' ),
	);
}

/**
 * The tabs in the menu, in two groups: the steps that take a new site from install to open (they count toward progress and
 * lead one to the next), and the features and services that can be set any time in any order (each just saves).
 *
 * @return array<string, array{0: string, 1: string[]}> Group key => [label, step keys].
 */
function cobble_setup_step_groups() {
	return array(
		'setup' => array( __( 'Set up your site', 'cobbleandcandle-core' ), array( 'brand', 'look', 'fonts', 'content', 'pages', 'done' ) ),
		'more'  => array( __( 'Features and services', 'cobbleandcandle-core' ), array( 'blocks', 'connect', 'newsletter', 'social' ) ),
	);
}

/**
 * Whether a tab is one of the features and services (free order, saves in place) rather than a setup step.
 *
 * @param string $step Step key.
 * @return bool
 */
function cobble_setup_is_feature_tab( $step ) {
	return in_array( $step, cobble_setup_step_groups()['more'][1], true );
}

/**
 * Wizard state: business kinds and finished steps.
 *
 * @return array{kinds: array<int, string>, done: array<int, string>, complete: bool}
 */
function cobble_setup_state() {
	$state = get_option( 'cobble_setup', array() );
	$state = is_array( $state ) ? $state : array();
	return array(
		'kinds'    => array_values( array_intersect( (array) ( $state['kinds'] ?? array( 'restaurant' ) ), array( 'restaurant', 'bar', 'rooms' ) ) ),
		// "Your place" became the Brand tab: progress saved under the old name still counts.
		'done'     => array_values( array_intersect( array_map( static fn( $key ) => 'place' === $key ? 'brand' : $key, (array) ( $state['done'] ?? array() ) ), array_keys( cobble_setup_steps() ) ) ),
		'complete' => ! empty( $state['complete'] ),
	);
}

/**
 * Save part of the wizard state.
 *
 * @param array<string, mixed> $changes Changes.
 */
function cobble_setup_update( array $changes ) {
	update_option( 'cobble_setup', array_merge( cobble_setup_state(), $changes ), false );
}

/**
 * Register the wizard screen.
 */
function cobble_setup_menu() {
	add_options_page( __( 'Theme Settings', 'cobbleandcandle-core' ), __( 'Theme Settings', 'cobbleandcandle-core' ), 'manage_options', 'cobble-setup', 'cobble_render_setup_page' );
}
add_action( 'admin_menu', 'cobble_setup_menu' );

/**
 * Nudge administrators until setup is finished or skipped.
 */
function cobble_setup_notice() {
	// Sites that were set up before the wizard existed (they already have locations) count as done.
	if ( false === get_option( 'cobble_setup', false ) && get_posts( array( 'post_type' => 'cobble_location', 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'any' ) ) ) {
		cobble_setup_update( array( 'complete' => true ) );
		return;
	}
	$screen = get_current_screen();
	if ( ! current_user_can( 'manage_options' ) || cobble_setup_state()['complete'] || ( $screen && ( 'settings_page_cobble-setup' === $screen->id || $screen->is_block_editor() ) ) ) {
		return;
	}
	$skip = wp_nonce_url( admin_url( 'admin-post.php?action=cobble_setup_skip' ), 'cobble_setup_skip' );
	printf(
		'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s</p><p><a class="button button-primary" href="%3$s">%4$s</a> <a class="button-link" href="%5$s">%6$s</a></p></div>',
		esc_html__( 'Welcome to Cobble & Candle.', 'cobbleandcandle-core' ),
		esc_html__( 'A few short steps set up your brand, your first location, your pages and menus, and link the services you use. You can stop at any point.', 'cobbleandcandle-core' ),
		esc_url( cobble_setup_url() ),
		esc_html__( 'Start setup', 'cobbleandcandle-core' ),
		esc_url( $skip ),
		esc_html__( 'I’ll set up by hand', 'cobbleandcandle-core' )
	);
}
add_action( 'admin_notices', 'cobble_setup_notice' );

/**
 * Hide the notice for good.
 */
function cobble_setup_skip() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do that.', 'cobbleandcandle-core' ), 403 );
	}
	check_admin_referer( 'cobble_setup_skip' );
	cobble_setup_update( array( 'complete' => true ) );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
}
add_action( 'admin_post_cobble_setup_skip', 'cobble_setup_skip' );

/**
 * Style directions offered by the active theme: slug => [label, mood, swatches].
 *
 * @return array<string, array{label: string, title: string, sw: array{0: string, 1: string}}>
 */
function cobble_setup_directions() {
	if ( function_exists( 'App\\directions' ) ) {
		return (array) call_user_func( 'App\\directions' );
	}
	return array();
}

/**
 * The active style direction ('' when the theme has none).
 *
 * @return string
 */
function cobble_setup_current_direction() {
	return function_exists( 'App\\direction' ) ? (string) call_user_func( 'App\\direction' ) : '';
}

/**
 * Apply a style direction the way the Site Editor does: write the variation into the user's
 * global styles. Lampwright (the default) clears them.
 *
 * @param string $slug Direction slug.
 * @return bool
 */
function cobble_setup_apply_direction( $slug ) {
	if ( ! array_key_exists( $slug, cobble_setup_directions() ) || ! class_exists( 'WP_Theme_JSON_Resolver' ) ) {
		return false;
	}
	$data = array(
		'version'                     => 3,
		'isGlobalStylesUserThemeJSON' => true,
	);
	$file = get_theme_file_path( 'styles/' . $slug . '.json' );
	if ( is_readable( $file ) ) {
		$json = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- theme file.
		if ( is_array( $json ) ) {
			$data['settings'] = $json['settings'] ?? array();
			$data['styles']   = $json['styles'] ?? array();
		}
	}
	$post_id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
	if ( ! $post_id ) {
		return false;
	}
	$saved = wp_update_post(
		array(
			'ID'           => $post_id,
			'post_content' => wp_slash( (string) wp_json_encode( $data ) ),
		),
		true
	);
	if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
		wp_clean_theme_json_cache();
	}
	return ! is_wp_error( $saved );
}

/**
 * A theme pattern's block markup ('' when the theme doesn't provide it).
 *
 * @param string $slug Pattern slug.
 * @return string
 */
function cobble_setup_pattern( $slug ) {
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $slug );
	return $pattern ? (string) $pattern['content'] : '';
}

/**
 * Pages the wizard can create: key => [title, slug, pattern, excerpt].
 *
 * @return array<string, array{0: string, 1: string, 2: string, 3: string}>
 */
function cobble_setup_pages() {
	$pages = array(
		'home'         => array( __( 'Home', 'cobbleandcandle-core' ), 'home', '', '' ),
		'menu'         => array( __( 'Menu', 'cobbleandcandle-core' ), 'menu', 'cobbleandcandle/page-menu', __( 'Written each morning with the growers on the phone. Filter by diet, or jump to a section.', 'cobbleandcandle-core' ) ),
		'reservations' => array( __( 'Reservations', 'cobbleandcandle-core' ), 'reservations', 'cobbleandcandle/page-reservations', __( 'Choose a house, then a time. For larger groups, ask about private dining.', 'cobbleandcandle-core' ) ),
		'gallery'      => array( __( 'Gallery', 'cobbleandcandle-core' ), 'gallery', 'cobbleandcandle/page-gallery', __( 'Rooms, plates and people. Tap any image to enlarge.', 'cobbleandcandle-core' ) ),
		'story'        => array( __( 'Our story', 'cobbleandcandle-core' ), 'story', 'cobbleandcandle/page-about', __( 'Who we are and how we cook.', 'cobbleandcandle-core' ) ),
		'contact'      => array( __( 'Contact', 'cobbleandcandle-core' ), 'contact', '', __( 'Write to the house you mean, or find its number.', 'cobbleandcandle-core' ) ),
		'private'      => array( __( 'Private dining', 'cobbleandcandle-core' ), 'private-dining', '', __( 'Tell us about your evening and we will reply by email.', 'cobbleandcandle-core' ) ),
		'tavern'       => array( __( 'Tavern', 'cobbleandcandle-core' ), 'tavern', 'cobbleandcandle/home-tavern', __( 'Good ale, long tables and a fire that never goes out.', 'cobbleandcandle-core' ) ),
		'bnb'          => array( __( 'Bed & Breakfast', 'cobbleandcandle-core' ), 'bnb', 'cobbleandcandle/home-bnb', __( 'Sleep above the supper room, wake to the harbour.', 'cobbleandcandle-core' ) ),
	);
	// The free edition builds the front page and the Menu page; every other page is made of Pro blocks.
	return cobble_is_pro() ? $pages : array_intersect_key( $pages, array_flip( array( 'home', 'menu' ) ) );
}

/**
 * Find a page by slug, or create it from the theme pattern (or from the owner's own choices).
 *
 * @param string                                   $key    Page key.
 * @param array{0: string, 1: string, 2: string, 3: string} $page   Page definition.
 * @param string                                   $status publish or draft.
 * @param array{title: string, excerpt: string, content: string}|null $build The owner's title, intro and content, or null for the usual page.
 * @return array{id: int, created: bool}
 */
function cobble_setup_page( $key, array $page, $status = 'publish', $build = null ) {
	list( $title, $slug, $pattern, $excerpt ) = $page;
	$found = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $found && 'trash' !== $found->post_status ) {
		return array(
			'id'      => (int) $found->ID,
			'created' => false,
		);
	}
	$content = '' !== $pattern ? cobble_setup_pattern( $pattern ) : '';
	if ( ! is_array( $build ) && '' === $pattern && 'home' !== $key ) {
		// Contact and Private dining have no theme layout: start from their built-in sections.
		$on    = array_column( array_filter( cobble_setup_page_sections( $key ), static fn( $section ) => $section['on'] ), 'id' );
		$build = cobble_setup_page_build(
			$key,
			$page,
			array(
				'custom'   => true,
				'sections' => $on,
			)
		);
	}
	if ( is_array( $build ) ) {
		list( $title, $excerpt, $content ) = array( $build['title'], $build['excerpt'], $build['content'] );
	}
	$id = wp_insert_post(
		wp_slash(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft' === $status ? 'draft' : 'publish',
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_excerpt' => $excerpt,
				'post_content' => $content,
			)
		),
		true
	);
	return array(
		'id'      => is_wp_error( $id ) ? 0 : (int) $id,
		'created' => ! is_wp_error( $id ),
	);
}

/**
 * Find or create a nav menu and assign it to a theme location. Returns [id, was_empty].
 *
 * @param string $name     Menu name.
 * @param string $location Theme location.
 * @return array{0: int, 1: bool}
 */
function cobble_setup_nav_menu( $name, $location ) {
	$menu = wp_get_nav_menu_object( $name );
	$id   = $menu ? (int) $menu->term_id : wp_create_nav_menu( $name );
	if ( is_wp_error( $id ) || ! $id ) {
		return array( 0, false );
	}
	$id        = (int) $id;
	$locations = (array) get_theme_mod( 'nav_menu_locations', array() );
	$current   = (int) ( $locations[ $location ] ?? 0 );
	// Never replace a menu the owner assigned; fill the location only when empty or pointing at a deleted menu.
	$locations[ $location ] = $current && is_nav_menu( $current ) ? $current : $id;
	set_theme_mod( 'nav_menu_locations', $locations );
	return array( (int) $locations[ $location ], ! wp_get_nav_menu_items( (int) $locations[ $location ] ) );
}

/**
 * Add a link to a nav menu.
 *
 * @param int    $menu_id Menu.
 * @param string $title   Label.
 * @param int    $page_id Page, or 0 for a custom URL.
 * @param string $url     Custom URL.
 */
function cobble_setup_menu_item( $menu_id, $title, $page_id = 0, $url = '' ) {
	if ( ! $page_id && '' === $url ) {
		return;
	}
	wp_update_nav_menu_item(
		$menu_id,
		0,
		$page_id
			? array(
				'menu-item-title'     => $title,
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page_id,
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			)
			: array(
				'menu-item-title'  => $title,
				'menu-item-url'    => $url,
				'menu-item-type'   => 'custom',
				'menu-item-status' => 'publish',
			)
	);
}

/**
 * Save a step, then move on.
 */
function cobble_setup_save() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to run setup.', 'cobbleandcandle-core' ), 403 );
	}
	$step = isset( $_POST['cobble_step'] ) ? sanitize_key( wp_unslash( $_POST['cobble_step'] ) ) : '';
	if ( ! array_key_exists( $step, cobble_setup_steps() ) ) {
		wp_die( esc_html__( 'Unknown setup step.', 'cobbleandcandle-core' ), 400 );
	}
	check_admin_referer( 'cobble_setup_' . $step );
	if ( ! cobble_is_pro() && in_array( $step, cobble_pro_tabs(), true ) ) {
		wp_die( esc_html__( 'This screen is part of the Pro features. Use Unlock all features in Theme Settings first.', 'cobbleandcandle-core' ), 403 );
	}
	$state  = cobble_setup_state();
	$notice = '';
	$stay   = false; // Stay on this step (and say why) instead of moving on.

	if ( 'brand' === $step ) {
		$name = isset( $_POST['cobble_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cobble_name'] ) ) : '';
		if ( '' !== $name ) {
			update_option( 'blogname', $name );
		}
		if ( isset( $_POST['cobble_tagline'] ) ) {
			update_option( 'blogdescription', sanitize_text_field( wp_unslash( $_POST['cobble_tagline'] ) ) );
		}
		$kinds = isset( $_POST['cobble_kinds'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['cobble_kinds'] ) ) : array();
		$kinds = array_values( array_intersect( $kinds, array( 'restaurant', 'bar', 'rooms' ) ) );
		cobble_setup_update( array( 'kinds' => $kinds ? $kinds : array( 'restaurant' ) ) );
		// "Open now" and booking times follow this timezone. Only a real city is saved, so leaving the
		// dropdown on "Select a city" never overwrites a timezone the owner already set.
		$timezone = isset( $_POST['cobble_timezone'] ) ? sanitize_text_field( wp_unslash( $_POST['cobble_timezone'] ) ) : '';
		if ( '' !== $timezone && in_array( $timezone, timezone_identifiers_list(), true ) ) {
			update_option( 'timezone_string', $timezone );
		}
		// The brand fields (logo, brand line, year, search, currency, social, connections, privacy): the same fields and the
		// same rules as the old Settings → Restaurant page. Only when they were sent, so an old form cannot blank them.
		if ( isset( $_POST['cobbleandcandle_brand'] ) && is_array( $_POST['cobbleandcandle_brand'] ) ) { // Anything but a list of fields is ignored, so a broken request cannot blank them.
			$posted = (array) wp_unslash( $_POST['cobbleandcandle_brand'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is sanitized by cobble_sanitize_settings().
			update_option( 'cobbleandcandle_brand', cobble_sanitize_settings( $posted ) );
			/**
			 * After the Brand tab's fields are saved (nonce and capability already checked), for extra settings groups.
			 */
			do_action( 'cobble_setup_brand_saved' );
			// A rejected webhook address keeps the old one: say so here, on the same page, so it is not missed.
			$problems = array_values( array_unique( wp_list_pluck( get_settings_errors( 'cobbleandcandle_brand' ), 'message' ) ) );
			if ( $problems ) {
				set_transient( 'cobble_setup_errors_' . get_current_user_id(), $problems, MINUTE_IN_SECONDS );
				$stay = true;
			}
		}
	} elseif ( 'social' === $step ) {
		if ( isset( $_POST['cobble_social'] ) && is_array( $_POST['cobble_social'] ) ) {
			$posted = (array) wp_unslash( $_POST['cobble_social'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is sanitized by cobble_social_sanitize().
			update_option( 'cobbleandcandle_social', cobble_social_sanitize( $posted ) );
		}
		if ( isset( $_POST['cobbleandcandle_brand'] ) && is_array( $_POST['cobbleandcandle_brand'] ) ) {
			$posted = (array) wp_unslash( $_POST['cobbleandcandle_brand'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is sanitized by cobble_sanitize_settings(), which keeps the settings that were not sent.
			update_option( 'cobbleandcandle_brand', cobble_sanitize_settings( $posted ) );
		}
	} elseif ( 'newsletter' === $step ) {
		if ( isset( $_POST['cobble_newsletter'] ) && is_array( $_POST['cobble_newsletter'] ) ) {
			$posted = (array) wp_unslash( $_POST['cobble_newsletter'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is sanitized by cobble_newsletter_sanitize().
			update_option( 'cobbleandcandle_newsletter', cobble_newsletter_sanitize( $posted ), false );
			if ( 'mailchimp_api' === cobble_newsletter( 'mode' ) && cobble_newsletter_ready() ) {
				set_transient( 'cobble_newsletter_check_' . get_current_user_id(), cobble_newsletter_mailchimp_check(), MINUTE_IN_SECONDS );
				$stay = true; // Stay here to read the connection result.
			}
		}
	} elseif ( 'look' === $step ) {
		$clock = isset( $_POST['cobble_clock'] ) ? sanitize_key( wp_unslash( $_POST['cobble_clock'] ) ) : '';
		$is24  = (bool) preg_match( '/[GH]/', (string) get_option( 'time_format' ) );
		if ( '24' === $clock && ! $is24 ) { // Only when the clock actually changes: a custom format is kept.
			update_option( 'time_format', 'H:i' );
		} elseif ( '12' === $clock && $is24 ) {
			update_option( 'time_format', 'g:i a' );
		}
		$direction = isset( $_POST['cobble_direction'] ) ? sanitize_key( wp_unslash( $_POST['cobble_direction'] ) ) : '';
		if ( '' !== $direction && cobble_setup_current_direction() !== $direction && current_user_can( 'edit_theme_options' ) ) {
			cobble_setup_apply_direction( $direction );
		}
		// Colours for each style: all of them are saved, or none and the reasons are shown.
		$look_problems = array();
		if ( isset( $_POST['cobble_colors'] ) && is_array( $_POST['cobble_colors'] ) && current_user_can( 'edit_theme_options' ) ) { // Anything but a list of styles is ignored.
			$look_problems = cobble_style_colors_save( wp_unslash( $_POST['cobble_colors'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value is cleaned in cobble_style_colors_save().
		}
		// The announcement bar: all of it is saved, or none of it and the reasons are shown.
		if ( cobble_is_pro() && isset( $_POST['cobble_ann'] ) && is_array( $_POST['cobble_ann'] ) && current_user_can( 'edit_theme_options' ) ) { // Anything but a list of fields is ignored.
			$look_problems = array_merge( $look_problems, cobble_announcement_save( wp_unslash( $_POST['cobble_ann'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every field is cleaned in cobble_announcement_save().
		}
		if ( $look_problems ) {
			set_transient( 'cobble_setup_errors_' . get_current_user_id(), $look_problems, MINUTE_IN_SECONDS );
			$stay = true;
		}
	} elseif ( 'content' === $step ) {
		$mode = isset( $_POST['cobble_content'] ) ? sanitize_key( wp_unslash( $_POST['cobble_content'] ) ) : '';
		if ( 'own' === $mode && ! cobble_is_pro() ) {
			$mode = ''; // Locations are Pro.
		}
		if ( 'demo' === $mode ) {
			$result = cobble_import_demo( false );
			$notice = is_wp_error( $result ) ? 'demo-failed' : 'demo';
		} elseif ( 'own' === $mode ) {
			$name = isset( $_POST['cobble_loc_name'] ) ? sanitize_text_field( wp_unslash( $_POST['cobble_loc_name'] ) ) : '';
			if ( '' !== $name ) {
				$fields = array();
				foreach ( array( 'street', 'locality', 'phone' ) as $key ) {
					$fields[ 'cobble_' . $key ] = isset( $_POST[ 'cobble_loc_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'cobble_loc_' . $key ] ) ) : '';
				}
				$fields['cobble_email'] = isset( $_POST['cobble_loc_email'] ) ? sanitize_email( wp_unslash( $_POST['cobble_loc_email'] ) ) : '';
				$existing           = get_posts(
					array(
						'post_type'      => 'cobble_location',
						'title'          => $name,
						'post_status'    => 'any',
						'posts_per_page' => 1,
						'fields'         => 'ids',
					)
				);
				if ( ! $existing ) {
					wp_insert_post(
						wp_slash(
							array(
								'post_type'   => 'cobble_location',
								'post_status' => 'publish',
								'post_title'  => $name,
								'meta_input'  => $fields,
							)
						)
					);
				}
				$notice = 'location';
			}
		}
	} elseif ( 'pages' === $step ) {
		$text   = static fn( $value ) => is_scalar( $value ) ? (string) $value : '';
		$custom = array();
		$rows   = isset( $_POST['cobble_page'] ) ? (array) wp_unslash( $_POST['cobble_page'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nested fields: each one is sanitized individually in the loop below.
		foreach ( $rows as $key => $row ) {
			$row                        = is_array( $row ) ? $row : array();
			$custom[ sanitize_key( $key ) ] = array(
				'custom'   => ! empty( $row['custom'] ),
				'title'    => sanitize_text_field( $text( $row['title'] ?? '' ) ),
				'intro'    => sanitize_textarea_field( $text( $row['intro'] ?? '' ) ),
				'text'     => sanitize_textarea_field( $text( $row['text'] ?? '' ) ),
				'sections' => array_map( 'sanitize_key', (array) ( $row['sections'] ?? array() ) ),
			);
		}
		$summary = cobble_setup_pages_apply(
			array(
				'pages'      => isset( $_POST['cobble_pages'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['cobble_pages'] ) ) : array(),
				'custom'     => $custom,
				'draft'      => ! empty( $_POST['cobble_draft'] ),
				'front'      => ! empty( $_POST['cobble_front'] ),
				'menus'      => isset( $_POST['cobble_menus'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['cobble_menus'] ) ) : array(),
				'permalinks' => ! empty( $_POST['cobble_permalinks'] ),
				'kinds'      => $state['kinds'],
			)
		);
		set_transient( 'cobble_setup_summary_' . get_current_user_id(), $summary, 10 * MINUTE_IN_SECONDS );
	}

	if ( cobble_setup_is_feature_tab( $step ) ) {
		// Features and services are not steps: save, stay on the tab, say so, and leave setup progress alone.
		wp_safe_redirect( add_query_arg( 'notice', '' !== $notice ? $notice : 'saved', cobble_setup_url( $step ) ) );
		exit;
	}
	$keys = array( 'brand', 'look', 'fonts', 'content', 'pages', 'done' );
	$next = $stay ? $step : $keys[ min( count( $keys ) - 1, (int) array_search( $step, $keys, true ) + 1 ) ];
	cobble_setup_update(
		array(
			'done'     => array_values( array_unique( array_merge( cobble_setup_state()['done'], array( $step ) ) ) ),
			'complete' => 'pages' === $step || cobble_setup_state()['complete'],
		)
	);
	wp_safe_redirect( add_query_arg( array_filter( array( 'notice' => $notice ) ), cobble_setup_url( $next ) ) );
	exit;
}
add_action( 'admin_post_cobble_setup_save', 'cobble_setup_save' );

/**
 * Open a step form.
 *
 * @param string $step Step key.
 */
function cobble_setup_form_open( $step ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="cobble_setup_save"><input type="hidden" name="cobble_step" value="' . esc_attr( $step ) . '">';
	wp_nonce_field( 'cobble_setup_' . $step );
}

/**
 * Close a step form with Back / Continue.
 *
 * @param string $step  Step key.
 * @param string $label Continue label.
 */
function cobble_setup_form_close( $step, $label = '' ) {
	if ( cobble_setup_is_feature_tab( $step ) ) {
		echo '<p class="cobble-actions">';
		submit_button( '' !== $label ? $label : __( 'Save changes', 'cobbleandcandle-core' ), 'primary', 'submit', false );
		echo '</p></form>';
		return;
	}
	$keys = array( 'brand', 'look', 'fonts', 'content', 'pages', 'done' );
	$i    = (int) array_search( $step, $keys, true );
	echo '<p class="cobble-actions">';
	submit_button( '' !== $label ? $label : __( 'Save and continue', 'cobbleandcandle-core' ), 'primary', 'submit', false );
	if ( $i > 0 ) {
		echo ' <a class="button" href="' . esc_url( cobble_setup_url( $keys[ $i - 1 ] ) ) . '">' . esc_html__( 'Back', 'cobbleandcandle-core' ) . '</a>';
	}
	echo ' <a class="button-link" href="' . esc_url( cobble_setup_url( $keys[ min( $i + 1, count( $keys ) - 1 ) ] ) ) . '">' . esc_html__( 'Skip this step', 'cobbleandcandle-core' ) . '</a>';
	echo '</p></form>';
}

/**
 * The menu down the left of Theme Settings: how far along setup is, the steps, and help. On the Support tab the guides
 * from the documentation site are listed under Support.
 *
 * @param array<string, string> $steps Steps (key => label).
 * @param array<string, mixed>  $state Wizard state.
 * @param string                $step  Open tab ('support' or a step key).
 * @param string                $topic Open guide on the Support tab ('' for the overview).
 */
function cobble_render_settings_nav( array $steps, array $state, $step, $topic ) {
	$groups = cobble_setup_step_groups();
	$track  = array_values( array_diff( $groups['setup'][1], array( 'done' ) ) ); // The checklist is where setup ends, not a step to finish.
	$total  = count( $track );
	$done   = count( array_intersect( $track, $state['done'] ) );
	?>
	<nav class="cobble-nav" aria-label="<?php esc_attr_e( 'Theme settings', 'cobbleandcandle-core' ); ?>">
		<div class="cobble-nav-progress">
			<p class="cobble-nav-progress-text" id="cobble-nav-progress-text">
				<?php
				/* translators: 1: steps finished, 2: number of steps. */
				echo esc_html( sprintf( __( '%1$d of %2$d setup steps done', 'cobbleandcandle-core' ), $done, $total ) );
				?>
			</p>
			<progress class="cobble-meter" max="<?php echo esc_attr( (string) $total ); ?>" value="<?php echo esc_attr( (string) $done ); ?>" aria-labelledby="cobble-nav-progress-text"></progress>
		</div>
		<?php foreach ( $groups as $group_key => list( $group_label, $group_steps ) ) : ?>
			<?php $n = 0; ?>
			<details class="cobble-nav-group" id="cobble-nav-<?php echo esc_attr( $group_key ); ?>"<?php echo in_array( $step, $group_steps, true ) ? ' open' : ''; ?>>
				<summary>
					<span class="cobble-nav-group-title"><?php echo esc_html( $group_label ); ?></span>
					<?php if ( in_array( $step, $group_steps, true ) ) : ?>
						<span class="cobble-nav-here"><span class="screen-reader-text"><?php esc_html_e( 'Open now:', 'cobbleandcandle-core' ); ?> </span><?php echo esc_html( $steps[ $step ] ); ?></span>
					<?php endif; ?>
				</summary>
				<ol class="cobble-nav-steps" role="list">
					<?php foreach ( $group_steps as $key ) : ?>
						<?php
						++$n;
						$is_step = 'setup' === $group_key && 'done' !== $key;
						$is_done = $is_step && in_array( $key, $state['done'], true );
						$mark    = $is_done ? '&#10003;' : ( 'done' === $key ? '&#9733;' : ( 'setup' === $group_key ? esc_html( (string) $n ) : '&#8226;' ) );
						?>
						<li class="<?php echo esc_attr( trim( ( $is_done ? 'is-done ' : '' ) . ( $key === $step ? 'is-current' : '' ) ) ); ?>">
							<a href="<?php echo esc_url( cobble_setup_url( $key ) ); ?>"<?php echo $key === $step ? ' aria-current="step"' : ''; ?>>
								<span class="cobble-nav-num" aria-hidden="true"><?php echo $mark; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed entities, or an escaped number. ?></span>
								<span class="cobble-nav-label"><?php echo esc_html( $steps[ $key ] ); ?></span>
								<?php if ( ! cobble_is_pro() && in_array( $key, cobble_pro_tabs(), true ) ) : ?>
									<?php echo cobble_pro_badge(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cobble_pro_badge(). ?>
								<?php endif; ?>
								<?php if ( $is_done ) : ?>
									<span class="screen-reader-text"><?php esc_html_e( '(done)', 'cobbleandcandle-core' ); ?></span>
								<?php endif; ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ol>
			</details>
		<?php endforeach; ?>
		<details class="cobble-nav-group" id="cobble-nav-help">
			<summary>
				<span class="cobble-nav-group-title"><?php esc_html_e( 'Support', 'cobbleandcandle-core' ); ?></span>
				<?php if ( 'support' === $step ) : ?>
					<span class="cobble-nav-here" data-cobble-here><span class="screen-reader-text"><?php esc_html_e( 'Open now:', 'cobbleandcandle-core' ); ?> </span><?php echo esc_html( cobble_support_topic_label( $topic ) ); ?></span>
				<?php endif; ?>
			</summary>
			<ul class="cobble-nav-help" role="list">
				<li>
					<a class="cobble-nav-support" href="<?php echo esc_url( cobble_support_topic_url() ); ?>" data-cobble-topic=""<?php echo ( 'support' === $step && '' === $topic ) ? ' aria-current="page"' : ''; ?>>
						<span class="cobble-nav-label"><?php esc_html_e( 'Overview and contact', 'cobbleandcandle-core' ); ?></span>
					</a>
				</li>
			</ul>
			<?php cobble_render_support_topics( $topic, 'support' === $step ); ?>
		</details>
		<p class="cobble-nav-cta">
			<a class="cobble-nav-ticket" href="<?php echo esc_url( cobble_setup_url( 'ticket' ) ); ?>"<?php echo 'ticket' === $step ? ' aria-current="page"' : ''; ?>>
				<span class="cobble-nav-num" aria-hidden="true">+</span>
				<span class="cobble-nav-label"><?php esc_html_e( 'Create a ticket', 'cobbleandcandle-core' ); ?></span>
			</a>
		</p>
	</nav>
	<?php
}

/**
 * The wizard screen.
 */
function cobble_render_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$steps = cobble_setup_steps();
	$state = cobble_setup_state();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- navigation and status flags only.
	$step   = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : 'brand';
	$notice = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';
	// phpcs:enable
	$step  = array( 'place' => 'brand', 'settings' => 'brand' )[ $step ] ?? $step; // Links to the old Your place and More settings tabs.
	// Support is a reference tab beside the steps, not a step: it saves nothing and never counts toward progress.
	$step  = ( in_array( $step, array( 'support', 'ticket' ), true ) || array_key_exists( $step, $steps ) ) ? $step : 'brand';
	$topic = 'support' === $step ? cobble_support_current_topic() : '';
	?>
	<div class="wrap cobble-admin">
		<?php cobble_admin_header( __( 'Theme Settings', 'cobbleandcandle-core' ), __( 'Set up your site in a few steps, then use the features and services whenever you need them. Everything can be changed again later. Nothing you already have is deleted or overwritten.', 'cobbleandcandle-core' ), cobble_setup_url(), false ); ?>
		<div class="cobble-shell">
		<?php cobble_render_settings_nav( $steps, $state, $step, $topic ); ?>
		<div class="cobble-main">
		<?php cobble_render_unlock_banner(); ?>
		<?php cobble_render_setup_summary(); ?>
		<?php
		$problems = get_transient( 'cobble_setup_errors_' . get_current_user_id() );
		if ( is_array( $problems ) && $problems ) :
			delete_transient( 'cobble_setup_errors_' . get_current_user_id() );
			?>
			<div class="notice notice-error inline" role="alert">
				<p><strong><?php esc_html_e( 'Saved, except for this:', 'cobbleandcandle-core' ); ?></strong></p>
				<ul style="list-style:disc;margin-left:20px">
					<?php foreach ( $problems as $problem ) : ?>
						<li><?php echo esc_html( (string) $problem ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		<?php if ( 'saved' === $notice ) : ?>
			<div class="notice notice-success inline" role="status"><p><?php esc_html_e( 'Saved.', 'cobbleandcandle-core' ); ?></p></div>
		<?php elseif ( 'demo' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Demo locations, menus, events and rooms are in. Replace them with your own whenever you like.', 'cobbleandcandle-core' ); ?></p></div>
		<?php elseif ( 'demo-failed' === $notice ) : ?>
			<div class="notice notice-error inline"><p><?php esc_html_e( 'The demo content could not be loaded. Reinstall Cobble & Candle Core and try again.', 'cobbleandcandle-core' ); ?></p></div>
		<?php elseif ( 'location' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Your location is saved. Add its opening hours under Locations.', 'cobbleandcandle-core' ); ?></p></div>
		<?php elseif ( 'docs-refreshed' === $notice ) : ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'The guides are up to date with the documentation site.', 'cobbleandcandle-core' ); ?></p></div>
		<?php elseif ( 'docs-failed' === $notice ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'The documentation site could not be reached, so the guides saved on your site are shown. Try again later.', 'cobbleandcandle-core' ); ?></p></div>
		<?php endif; ?>

		<section class="cobble-card">
		<?php if ( 'brand' === $step ) : ?>
			<h2><?php esc_html_e( 'Your brand', 'cobbleandcandle-core' ); ?></h2>
			<?php cobble_setup_form_open( 'brand' ); ?>
			<h3><?php esc_html_e( 'Your place', 'cobbleandcandle-core' ); ?></h3>
			<table class="form-table" role="presentation">
				<tr><th scope="row"><label for="cobble-name"><?php esc_html_e( 'Name', 'cobbleandcandle-core' ); ?></label></th>
					<td><input type="text" class="regular-text" id="cobble-name" name="cobble_name" value="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" required></td></tr>
				<tr><th scope="row"><label for="cobble-tagline"><?php esc_html_e( 'One-line description', 'cobbleandcandle-core' ); ?></label></th>
					<td><input type="text" class="large-text" id="cobble-tagline" name="cobble_tagline" value="<?php echo esc_attr( get_bloginfo( 'description' ) ); ?>">
					<p class="description"><?php esc_html_e( 'Used in search results and when your site is shared.', 'cobbleandcandle-core' ); ?></p></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'What do you run?', 'cobbleandcandle-core' ); ?></th>
					<td><fieldset><legend class="screen-reader-text"><?php esc_html_e( 'What do you run?', 'cobbleandcandle-core' ); ?></legend>
					<?php
					foreach ( array(
						'restaurant' => __( 'Restaurant', 'cobbleandcandle-core' ),
						'bar'        => __( 'Bar or tavern', 'cobbleandcandle-core' ),
						'rooms'      => __( 'Rooms to stay (B&B or inn)', 'cobbleandcandle-core' ),
					) as $kind => $label ) :
						?>
						<label style="display:block;margin:4px 0"><input type="checkbox" name="cobble_kinds[]" value="<?php echo esc_attr( $kind ); ?>" <?php checked( in_array( $kind, $state['kinds'], true ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
					</fieldset></td></tr>
				<tr><th scope="row"><label for="cobble-timezone"><?php esc_html_e( 'Timezone', 'cobbleandcandle-core' ); ?></label></th>
					<td><select id="cobble-timezone" name="cobble_timezone">
						<?php echo wp_timezone_choice( (string) get_option( 'timezone_string' ), get_user_locale() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_timezone_choice() escapes its own option markup. ?>
					</select>
					<p class="description"><?php esc_html_e( 'Pick the city your place is in, so “Open now” and booking times are right and follow daylight saving.', 'cobbleandcandle-core' ); ?></p></td></tr>
			</table>
			<?php cobble_render_brand_fields(); ?>
			<?php cobble_setup_form_close( 'brand' ); ?>
			<?php cobble_render_backup_section(); ?>

		<?php elseif ( 'look' === $step ) : ?>
			<h2><?php esc_html_e( 'Choose your look', 'cobbleandcandle-core' ); ?></h2>
			<?php cobble_setup_form_open( 'look' ); ?>
			<table class="form-table" role="presentation">
				<?php $directions = cobble_setup_directions(); ?>
				<?php if ( $directions ) : ?>
					<tr><th scope="row"><?php esc_html_e( 'Style', 'cobbleandcandle-core' ); ?></th>
						<td><fieldset class="cobble-styles"><legend class="screen-reader-text"><?php esc_html_e( 'Style', 'cobbleandcandle-core' ); ?></legend>
						<?php foreach ( $directions as $slug => $dir ) : ?>
							<div class="cobble-style-card">
								<label class="cobble-style">
								<input type="radio" name="cobble_direction" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $slug, cobble_setup_current_direction() ); ?>>
								<span class="cobble-style-sw" style="background:linear-gradient(135deg,<?php echo esc_attr( (string) sanitize_hex_color( $dir['sw'][0] ) ); ?> 55%,<?php echo esc_attr( (string) sanitize_hex_color( $dir['sw'][1] ) ); ?> 55%)"></span>
								<strong><?php echo esc_html( $dir['label'] ); ?></strong> <span class="description"><?php echo esc_html( $dir['title'] ); ?></span>
								</label>
								<?php cobble_render_style_colors( $slug, $dir['label'] ); ?>
							</div>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Changing style replaces colour and font changes made in the Site Editor (earlier versions stay in Appearance → Editor → Styles → Revisions). Keep the current style to leave them as they are.', 'cobbleandcandle-core' ); ?></p>
						</fieldset></td></tr>
				<?php endif; ?>
				<?php cobble_render_announcement_rows(); ?>
				<tr><th scope="row"><?php esc_html_e( 'Clock', 'cobbleandcandle-core' ); ?></th>
					<td><fieldset><legend class="screen-reader-text"><?php esc_html_e( 'Clock', 'cobbleandcandle-core' ); ?></legend>
					<?php $is24 = (bool) preg_match( '/[GH]/', (string) get_option( 'time_format' ) ); ?>
					<label><input type="radio" name="cobble_clock" value="12" <?php checked( ! $is24 ); ?>> <?php esc_html_e( '12-hour (7:30 pm)', 'cobbleandcandle-core' ); ?></label>&nbsp;&nbsp;
					<label><input type="radio" name="cobble_clock" value="24" <?php checked( $is24 ); ?>> <?php esc_html_e( '24-hour (19:30)', 'cobbleandcandle-core' ); ?></label>
					</fieldset></td></tr>
			</table>
			<p class="description">
				<?php
				printf(
					/* translators: %s: link to the Brand tab. */
					esc_html__( 'Your logo, brand line, year and currency are on the %s tab.', 'cobbleandcandle-core' ),
					'<a href="' . esc_url( cobble_setup_url( 'brand' ) ) . '">' . esc_html__( 'Brand', 'cobbleandcandle-core' ) . '</a>'
				);
				?>
			</p>
			<?php cobble_setup_form_close( 'look' ); ?>

		<?php elseif ( 'content' === $step ) : ?>
			<?php $has_locations = (bool) get_posts( array( 'post_type' => cobble_is_pro() ? 'cobble_location' : 'cobble_menu_item', 'posts_per_page' => 1, 'fields' => 'ids' ) ); ?>
			<h2><?php esc_html_e( 'Add your content', 'cobbleandcandle-core' ); ?></h2>
			<?php cobble_setup_form_open( 'content' ); ?>
			<fieldset>
				<legend class="screen-reader-text"><?php esc_html_e( 'Content', 'cobbleandcandle-core' ); ?></legend>
				<p><label><input type="radio" name="cobble_content" value="demo" <?php checked( ! $has_locations ); ?>> <strong><?php echo esc_html( cobble_is_pro() ? __( 'Import the demo', 'cobbleandcandle-core' ) : __( 'Import the demo menu', 'cobbleandcandle-core' ) ); ?></strong></label><br>
				<span class="description"><?php echo esc_html( cobble_is_pro() ? __( 'Three locations with hours, four menus, events and four rooms, as on the live demo. Edit or delete them later. Existing posts with the same names are kept.', 'cobbleandcandle-core' ) : __( 'Four menus with their sections and dishes, as on the live demo. Edit or delete them later. Existing dishes with the same names are kept.', 'cobbleandcandle-core' ) ); ?></span></p>
				<?php if ( cobble_is_pro() ) : ?>
					<p><label><input type="radio" name="cobble_content" value="own"> <strong><?php esc_html_e( 'Start with my own location', 'cobbleandcandle-core' ); ?></strong></label></p>
					<table class="form-table" role="presentation">
						<tr><th scope="row"><label for="cobble-loc-name"><?php esc_html_e( 'Location name', 'cobbleandcandle-core' ); ?></label></th><td><input type="text" class="regular-text" id="cobble-loc-name" name="cobble_loc_name"></td></tr>
						<tr><th scope="row"><label for="cobble-loc-street"><?php esc_html_e( 'Street', 'cobbleandcandle-core' ); ?></label></th><td><input type="text" class="regular-text" id="cobble-loc-street" name="cobble_loc_street" autocomplete="street-address"></td></tr>
						<tr><th scope="row"><label for="cobble-loc-locality"><?php esc_html_e( 'Town or area', 'cobbleandcandle-core' ); ?></label></th><td><input type="text" class="regular-text" id="cobble-loc-locality" name="cobble_loc_locality"></td></tr>
						<tr><th scope="row"><label for="cobble-loc-phone"><?php esc_html_e( 'Phone', 'cobbleandcandle-core' ); ?></label></th><td><input type="tel" class="regular-text" id="cobble-loc-phone" name="cobble_loc_phone"></td></tr>
						<tr><th scope="row"><label for="cobble-loc-email"><?php esc_html_e( 'Bookings email', 'cobbleandcandle-core' ); ?></label></th><td><input type="email" class="regular-text" id="cobble-loc-email" name="cobble_loc_email"></td></tr>
					</table>
				<?php endif; ?>
				<p><label><input type="radio" name="cobble_content" value="none" <?php checked( $has_locations ); ?>> <?php esc_html_e( 'I already have my content', 'cobbleandcandle-core' ); ?></label></p>
			</fieldset>
			<p class="description"><?php esc_html_e( 'Got a menu in a spreadsheet? Import it next from Food & drink → Import / export.', 'cobbleandcandle-core' ); ?></p>
			<?php cobble_setup_form_close( 'content' ); ?>

		<?php elseif ( 'pages' === $step ) : ?>
			<?php cobble_render_pages_step( $state ); ?>

		<?php elseif ( 'fonts' === $step ) : ?>
			<?php cobble_render_fonts_step(); ?>

		<?php elseif ( 'blocks' === $step ) : ?>
			<?php cobble_render_blocks_tab(); ?>

		<?php elseif ( ! cobble_is_pro() && in_array( $step, cobble_pro_tabs(), true ) ) : ?>
			<?php cobble_render_locked_panel( $steps[ $step ] ); ?>

		<?php elseif ( 'connect' === $step ) : ?>
			<?php cobble_render_connections_panel(); ?>

		<?php elseif ( 'newsletter' === $step ) : ?>
			<?php cobble_render_newsletter_tab(); ?>

		<?php elseif ( 'social' === $step ) : ?>
			<?php cobble_render_social_tab(); ?>

		<?php elseif ( 'support' === $step ) : ?>
			<?php cobble_render_support_tab( $topic ); ?>

		<?php elseif ( 'ticket' === $step ) : ?>
			<?php cobble_render_ticket_tab(); ?>

		<?php else : ?>
			<?php cobble_render_setup_checklist( $state ); ?>
			<?php cobble_render_where_things_live(); ?>
			<p><a class="button button-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'View your site', 'cobbleandcandle-core' ); ?></a></p>
		<?php endif; ?>
		</section>
		</div>
		</div>
	</div>
	<?php
}

/**
 * A map of the admin: what lives where, so an owner knows which screen to open for each job.
 */
function cobble_render_where_things_live() {
	$rows = array(
		array( __( 'Food & drink', 'cobbleandcandle-core' ), admin_url( 'edit.php?post_type=cobble_menu_item' ), __( 'Dishes, menus and sections, allergens, photos. Import or export a spreadsheet here too.', 'cobbleandcandle-core' ) ),
		array( __( 'Locations', 'cobbleandcandle-core' ), admin_url( 'edit.php?post_type=cobble_location' ), __( 'Each house: address, opening and holiday hours, booking and ordering links, payments.', 'cobbleandcandle-core' ) ),
		array( __( 'Events', 'cobbleandcandle-core' ), admin_url( 'edit.php?post_type=cobble_event' ), __( 'Suppers, tastings and music: tickets, sign-ups, performers, questions.', 'cobbleandcandle-core' ) ),
		array( __( 'Rooms & stays', 'cobbleandcandle-core' ), admin_url( 'edit.php?post_type=cobble_room' ), __( 'Rooms, prices, photos, policies, bookings and calendar sync.', 'cobbleandcandle-core' ) ),
		array( __( 'Posts (the Journal)', 'cobbleandcandle-core' ), admin_url( 'edit.php' ), __( 'News, recipes, press quotes and diner write-ups. Pick the Journal page under Settings → Reading.', 'cobbleandcandle-core' ) ),
		array( __( 'Messages', 'cobbleandcandle-core' ), admin_url( 'edit.php?post_type=cobble_message' ), __( 'Table requests, inquiries, contact messages and event questions, kept even if an email fails.', 'cobbleandcandle-core' ) ),
		array( __( 'Appearance → Editor', 'cobbleandcandle-core' ), admin_url( 'site-editor.php' ), __( 'Header, footer, page layouts and the home page pattern.', 'cobbleandcandle-core' ) ),
		array( __( 'Theme Settings: Newsletter', 'cobbleandcandle-core' ), cobble_setup_url( 'newsletter' ), __( 'Where newsletter sign-ups go (Mailchimp, Constant Contact and others) and the form’s text.', 'cobbleandcandle-core' ) ),
		array( __( 'Theme Settings: Social & sharing', 'cobbleandcandle-core' ), cobble_setup_url( 'social' ), __( 'Share buttons for posts and events, and your profile links.', 'cobbleandcandle-core' ) ),
		array( __( 'Theme Settings: Connect services', 'cobbleandcandle-core' ), cobble_setup_url( 'connect' ), __( 'Eventbrite, and booking and ordering links.', 'cobbleandcandle-core' ) ),
		array( __( 'Tools → Cobble & Candle status', 'cobbleandcandle-core' ), admin_url( 'tools.php?page=cobble-status' ), __( 'A health check, a test email and the system report for support.', 'cobbleandcandle-core' ) ),
	);
	?>
	<h3><?php esc_html_e( 'Where things live', 'cobbleandcandle-core' ); ?></h3>
	<table class="widefat striped cobble-where">
		<thead><tr><th scope="col"><?php esc_html_e( 'Open', 'cobbleandcandle-core' ); ?></th><th scope="col"><?php esc_html_e( 'For', 'cobbleandcandle-core' ); ?></th></tr></thead>
		<tbody>
			<?php foreach ( $rows as list( $label, $url, $text ) ) : ?>
				<tr><th scope="row"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></th><td><?php echo esc_html( $text ); ?></td></tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description"><?php esc_html_e( 'Not sure where to start? Install notes, setup help and how to reach support are under Support in the menu.', 'cobbleandcandle-core' ); ?></p>
	<?php
}
