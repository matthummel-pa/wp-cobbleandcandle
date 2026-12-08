<?php
/**
 * Setup wizard, "Pages & menus" step.
 *
 * Shows every page with its state (on your site, a draft, not created yet), lets the owner choose which sections each
 * new page gets and type their own heading, intro and text, and adds the pages to the menus without ever removing or
 * reordering what is already there. A summary of what changed is shown on the next screen.
 *
 * Nothing here deletes or overwrites: a page that already exists is only linked to, and a menu only gets the links it
 * is missing.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * What each page is for, and which kinds of place it suits. An empty list means every kind.
 *
 * @return array<string, array{0: string, 1: array<int, string>}> key => [description, kinds].
 */
function cobble_setup_page_notes() {
	return array(
		'home'         => array( __( 'Your front page. The theme builds it from its home layout, which you edit in the Site Editor.', 'cobbleandcandle-core' ), array() ),
		'menu'         => array( __( 'Your menus, with diet filters and an allergen key.', 'cobbleandcandle-core' ), array() ),
		'reservations' => array( __( 'Guests choose a house and a time.', 'cobbleandcandle-core' ), array() ),
		'gallery'      => array( __( 'A photo gallery with a full-screen viewer.', 'cobbleandcandle-core' ), array() ),
		'story'        => array( __( 'Who you are and how you cook.', 'cobbleandcandle-core' ), array() ),
		'contact'      => array( __( 'A contact form that emails the right house.', 'cobbleandcandle-core' ), array() ),
		'private'      => array( __( 'An inquiry form for private dining and events.', 'cobbleandcandle-core' ), array( 'restaurant', 'bar' ) ),
		'tavern'       => array( __( 'A landing page laid out for a tavern.', 'cobbleandcandle-core' ), array( 'bar' ) ),
		'bnb'          => array( __( 'A landing page laid out for a bed and breakfast.', 'cobbleandcandle-core' ), array( 'rooms' ) ),
	);
}

/**
 * Whether a page is ticked to be created by default, given what the owner runs.
 *
 * @param string             $key   Page key.
 * @param array<int, string> $kinds restaurant, bar, rooms.
 * @return bool
 */
function cobble_setup_page_suggested( $key, array $kinds ) {
	$for = cobble_setup_page_notes()[ $key ][1] ?? array();
	return ! $for || (bool) array_intersect( $for, $kinds );
}

/**
 * Where a page stands.
 *
 * @param string $slug Page slug.
 * @return array{state: string, id: int, edit: string, view: string} state: missing | published | draft | trash | other.
 */
function cobble_setup_page_state( $slug ) {
	$post = get_page_by_path( $slug, OBJECT, 'page' );
	if ( ! $post ) {
		return array(
			'state' => 'missing',
			'id'    => 0,
			'edit'  => '',
			'view'  => '',
		);
	}
	if ( 'trash' === $post->post_status ) {
		return array(
			'state' => 'trash',
			'id'    => 0,
			'edit'  => '',
			'view'  => '',
		);
	}
	$map = array(
		'publish' => 'published',
		'draft'   => 'draft',
	);
	return array(
		'state' => $map[ $post->post_status ] ?? 'other',
		'id'    => (int) $post->ID,
		'edit'  => (string) get_edit_post_link( $post->ID, 'raw' ),
		'view'  => 'publish' === $post->post_status ? (string) get_permalink( $post ) : '',
	);
}

/**
 * Blocks an owner can add to a page on top of its layout: page key => block names (without the namespace).
 * Each one fills itself from the owner's locations, menus, events and rooms, so none needs typing.
 *
 * @return array<string, array<int, string>>
 */
function cobble_setup_page_extras() {
	return array(
		'menu'         => array( 'chef-picks', 'hours-strip', 'events-list' ),
		'reservations' => array( 'hours-strip', 'houses', 'events-list' ),
		'gallery'      => array( 'gallery-mosaic', 'houses', 'hours-strip' ),
		'story'        => array( 'hours-strip', 'chef-picks' ),
		'contact'      => array( 'hours-strip', 'houses', 'reservations' ),
		'private'      => array( 'houses', 'hours-strip', 'events-list' ),
		'tavern'       => array( 'gallery-grid', 'events-list' ),
		'bnb'          => array( 'rooms-list', 'gallery-grid', 'events-list' ),
	);
}

/**
 * The sections a page can have, in order: id, label, description, block markup, and whether it is on by default.
 *
 * Sections come from the page's theme layout (each top-level block of its pattern), then the blocks above. Pages with no
 * layout (Contact, Private dining) start from a few built-in sections. Home has none: the theme draws it.
 *
 * @param string $key Page key.
 * @return array<int, array{id: string, label: string, description: string, markup: string, on: bool}>
 */
function cobble_setup_page_sections( $key ) {
	$pages = cobble_setup_pages();
	if ( 'home' === $key || ! isset( $pages[ $key ] ) ) {
		return array();
	}
	$registry = WP_Block_Type_Registry::get_instance();
	$describe = static function ( $name ) use ( $registry ) {
		$type = $registry->get_registered( $name );
		return array(
			$type && '' !== (string) $type->title ? (string) $type->title : $name,
			$type ? (string) $type->description : '',
		);
	};
	$simple   = static function ( $slug ) {
		return '<!-- wp:cobbleandcandle/' . $slug . ' {"align":"full"} /-->';
	};

	$sections = array();
	$pattern  = $pages[ $key ][2];
	if ( '' !== $pattern ) {
		$i = 0;
		foreach ( parse_blocks( cobble_setup_pattern( $pattern ) ) as $block ) {
			if ( empty( $block['blockName'] ) ) {
				continue;
			}
			list( $label, $desc ) = $describe( $block['blockName'] );
			$sections[]           = array(
				'id'          => 'b' . $i++,
				'label'       => $label,
				'description' => $desc,
				'markup'      => serialize_block( $block ),
				'on'          => true,
			);
		}
	}

	$base = array();
	if ( 'contact' === $key ) {
		$base = array( 'contact' );
	} elseif ( 'private' === $key ) {
		$base = array( 'private-dining' );
	}
	$extra = $base ? array_merge( $base, cobble_setup_page_extras()[ $key ] ?? array() ) : ( cobble_setup_page_extras()[ $key ] ?? array() );
	foreach ( $extra as $slug ) {
		list( $label, $desc ) = $describe( 'cobbleandcandle/' . $slug );
		if ( 'private-dining' === $slug ) {
			$markup = '<!-- wp:cobbleandcandle/private-dining {"align":"full"} -->' . "\n"
				. '<!-- wp:heading {"level":2,"className":"h2"} -->' . "\n" . '<h2 class="wp-block-heading h2">' . esc_html__( 'Private dining and events', 'cobbleandcandle-core' ) . '</h2>' . "\n" . '<!-- /wp:heading -->' . "\n\n"
				. '<!-- wp:paragraph -->' . "\n" . '<p>' . esc_html__( 'Tell us about your evening and we will reply by email.', 'cobbleandcandle-core' ) . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n"
				. '<!-- /wp:cobbleandcandle/private-dining -->';
		} elseif ( 'contact' === $slug && '' !== trim( cobble_setup_pattern( 'cobbleandcandle/section-contact' ) ) ) {
			// The theme's layout gives the form its direct contacts as Contact Method blocks (since 1.12.0).
			$markup = trim( cobble_setup_pattern( 'cobbleandcandle/section-contact' ) );
		} else {
			$markup = $simple( $slug );
		}
		$sections[] = array(
			'id'          => 'x-' . $slug,
			'label'       => $label,
			'description' => $desc,
			'markup'      => $markup,
			'on'          => in_array( $slug, $base, true ),
		);
	}

	// The page header always goes first on the page, so it is listed first too.
	foreach ( $sections as $i => $section ) {
		if ( 'x-page-hero' === $section['id'] ) {
			unset( $sections[ $i ] );
			array_unshift( $sections, $section );
			break;
		}
	}
	$sections = array_values( $sections );

	// Two blocks with the same name get a number, so the owner can tell them apart.
	$seen = array();
	foreach ( $sections as $i => $section ) {
		$seen[ $section['label'] ] = ( $seen[ $section['label'] ] ?? 0 ) + 1;
		if ( $seen[ $section['label'] ] > 1 ) {
			$sections[ $i ]['label'] .= ' ' . $seen[ $section['label'] ];
		}
	}
	return $sections;
}

/**
 * Title, intro and block content for a page from the owner's choices. Null when they made none, so the page
 * is made the usual way.
 *
 * @param string                                            $key  Page key.
 * @param array{0: string, 1: string, 2: string, 3: string} $page Page definition.
 * @param array<string, mixed>                              $opts custom (bool), title, intro, text, sections (ids).
 * @return array{title: string, excerpt: string, content: string}|null
 */
function cobble_setup_page_build( $key, array $page, array $opts ) {
	if ( empty( $opts['custom'] ) ) {
		return null;
	}
	$chosen = array_flip( array_map( 'strval', (array) ( $opts['sections'] ?? array() ) ) );
	$hero   = '';
	$rest   = array();
	foreach ( cobble_setup_page_sections( $key ) as $section ) {
		if ( ! isset( $chosen[ $section['id'] ] ) ) {
			continue;
		}
		if ( 'x-page-hero' === $section['id'] ) {
			$hero = $section['markup'];
		} else {
			$rest[] = $section['markup'];
		}
	}
	// The owner's own text goes straight under the page header (or at the top when there is none). Plain text only.
	$text  = array();
	$paras = preg_split( '/\R{2,}/', trim( (string) ( $opts['text'] ?? '' ) ) );
	foreach ( is_array( $paras ) ? $paras : array() as $para ) {
		$para = trim( $para );
		if ( '' !== $para ) {
			$text[] = '<!-- wp:paragraph -->' . "\n" . '<p>' . nl2br( esc_html( $para ), false ) . '</p>' . "\n" . '<!-- /wp:paragraph -->';
		}
	}
	$title = trim( (string) ( $opts['title'] ?? '' ) );
	$intro = trim( (string) ( $opts['intro'] ?? '' ) );
	return array(
		'title'   => '' !== $title ? $title : $page[0],
		'excerpt' => '' !== $intro ? $intro : $page[3],
		'content' => implode( "\n\n", array_filter( array_merge( array( $hero ), $text, $rest ) ) ),
	);
}

/**
 * Legal pages that already exist and are published, in the order a visitor expects them: the page chosen under Settings →
 * Privacy, then the first page found for each usual address (terms, accessibility statement, cookies, cancellations,
 * allergens). Nothing is made here: the owner writes these pages, this only finds them so the footer can link to them.
 *
 * @return array<int, int> Page ids.
 */
function cobble_setup_legal_pages() {
	$ids     = array();
	$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $privacy && 'publish' === get_post_status( $privacy ) ) {
		$ids[] = $privacy;
	}
	$groups = apply_filters(
		'cobble_legal_page_slugs',
		array(
			array( 'privacy-policy', 'privacy' ),
			array( 'terms-and-conditions', 'terms-of-service', 'terms-of-use', 'terms' ),
			array( 'accessibility-statement', 'accessibility' ),
			array( 'cookie-policy', 'cookies' ),
			array( 'cancellation-policy', 'booking-terms' ),
			array( 'allergens', 'allergen-information', 'allergy-information' ),
		)
	);
	foreach ( (array) $groups as $slugs ) {
		foreach ( (array) $slugs as $slug ) {
			$page = get_page_by_path( sanitize_title( (string) $slug ) );
			if ( $page && 'publish' === $page->post_status && ! in_array( (int) $page->ID, $ids, true ) ) {
				$ids[] = (int) $page->ID;
				break; // One page per kind.
			}
		}
	}
	return $ids;
}

/**
 * Header and footer menus: location => name and links [title, page id, url]. A page that is not wanted or not made
 * (id 0) and a link with no address are dropped.
 *
 * @param array<string, int> $ids   Page key => page id (-1 for "will be created", used for the preview).
 * @param array<int, string> $kinds restaurant, bar, rooms.
 * @return array<string, array{name: string, items: array<int, array{0: string, 1: int, 2: string}>}>
 */
function cobble_setup_menu_plan( array $ids, array $kinds ) {
	$events    = post_type_exists( 'cobble_event' ) ? (string) get_post_type_archive_link( 'cobble_event' ) : '';
	$rooms     = in_array( 'rooms', $kinds, true ) && post_type_exists( 'cobble_room' ) ? (string) get_post_type_archive_link( 'cobble_room' ) : '';
	$locations = post_type_exists( 'cobble_location' ) ? (string) get_post_type_archive_link( 'cobble_location' ) : '';
	$page      = static function ( $key, $title ) use ( $ids ) {
		return array( $title, (int) ( $ids[ $key ] ?? 0 ), '' );
	};
	$link      = static function ( $url, $title ) {
		return array( $title, 0, $url );
	};
	$plan      = array(
		'primary_navigation'   => array(
			'name'  => __( 'Primary', 'cobbleandcandle-core' ),
			'items' => array( $page( 'menu', __( 'Menu', 'cobbleandcandle-core' ) ), $link( $rooms, __( 'Rooms', 'cobbleandcandle-core' ) ), $link( $events, __( 'Events', 'cobbleandcandle-core' ) ), $page( 'gallery', __( 'Gallery', 'cobbleandcandle-core' ) ), $page( 'story', __( 'Story', 'cobbleandcandle-core' ) ) ),
		),
		'secondary_navigation' => array(
			'name'  => __( 'Right', 'cobbleandcandle-core' ),
			'items' => array( $link( $locations, __( 'Locations', 'cobbleandcandle-core' ) ) ),
		),
		'footer_navigation'    => array(
			'name'  => __( 'Footer', 'cobbleandcandle-core' ),
			'items' => array(
				$page( 'menu', __( 'Menu', 'cobbleandcandle-core' ) ),
				$page( 'reservations', __( 'Reservations', 'cobbleandcandle-core' ) ),
				$link( $rooms, __( 'Rooms', 'cobbleandcandle-core' ) ),
				$link( $events, __( 'Events', 'cobbleandcandle-core' ) ),
				$link( $locations, __( 'Locations', 'cobbleandcandle-core' ) ),
				$page( 'gallery', __( 'Gallery', 'cobbleandcandle-core' ) ),
				$page( 'story', __( 'Our story', 'cobbleandcandle-core' ) ),
				$page( 'private', __( 'Private dining', 'cobbleandcandle-core' ) ),
				$page( 'contact', __( 'Contact', 'cobbleandcandle-core' ) ),
			),
		),
		// The bottom bar of the footer, next to the copyright. Each link is a legal page the owner already published.
		'legal_navigation'     => array(
			'name'  => __( 'Legal', 'cobbleandcandle-core' ),
			'items' => array_map( static fn( $id ) => array( (string) get_post_field( 'post_title', $id ), (int) $id, '' ), cobble_setup_legal_pages() /* raw title: the menu escapes it on output */ ),
		),
	);
	foreach ( $plan as $location => $entry ) {
		$plan[ $location ]['items'] = array_values( array_filter( $entry['items'], static fn( $item ) => 0 !== $item[1] || '' !== $item[2] ) );
	}
	return $plan;
}

/**
 * The links a menu does not have yet. A page counts as present by its id or its address, a link by its address.
 *
 * @param int                                           $menu_id Menu (0 for a menu that does not exist yet).
 * @param array<int, array{0: string, 1: int, 2: string}> $items   Links [title, page id, url].
 * @return array<int, array{0: string, 1: int, 2: string}>
 */
function cobble_setup_menu_missing( $menu_id, array $items ) {
	$pages = array();
	$urls  = array();
	foreach ( $menu_id ? (array) wp_get_nav_menu_items( $menu_id ) : array() as $existing ) {
		if ( 'page' === $existing->object ) {
			$pages[] = (int) $existing->object_id;
		}
		$urls[] = untrailingslashit( (string) $existing->url );
	}
	$missing = array();
	foreach ( $items as $item ) {
		list( , $page_id, $url ) = $item;
		if ( $page_id > 0 ) {
			if ( in_array( $page_id, $pages, true ) || in_array( untrailingslashit( (string) get_permalink( $page_id ) ), $urls, true ) ) {
				continue;
			}
		} elseif ( $page_id < 0 ) {
			// Planned but not made yet (the preview): it cannot be in the menu.
			$missing[] = $item;
			continue;
		} elseif ( '' === $url || in_array( untrailingslashit( $url ), $urls, true ) ) {
			continue;
		}
		$missing[] = $item;
	}
	return $missing;
}

/**
 * Add the links a menu is missing. Never removes, reorders or edits what is there, so running it again adds nothing.
 *
 * @param int                                           $menu_id Menu.
 * @param array<int, array{0: string, 1: int, 2: string}> $items   Links [title, page id, url].
 * @return array<int, string> Titles added.
 */
function cobble_setup_menu_add_missing( $menu_id, array $items ) {
	$added = array();
	foreach ( cobble_setup_menu_missing( $menu_id, $items ) as list( $title, $page_id, $url ) ) {
		if ( $page_id > 0 || '' !== $url ) {
			cobble_setup_menu_item( $menu_id, $title, max( 0, $page_id ), $url );
			$added[] = $title;
		}
	}
	return $added;
}

/**
 * For the form: each menu, what is in it now and what would be added.
 *
 * @param array<int, string> $kinds restaurant, bar, rooms.
 * @return array<string, array{name: string, now: array<int, string>, add: array<int, string>}>
 */
function cobble_setup_menu_preview( array $kinds ) {
	$ids = array();
	foreach ( cobble_setup_pages() as $key => $page ) {
		$state       = cobble_setup_page_state( $page[1] );
		// Only a published page is linked: a draft's link would lead visitors to an error.
		$ids[ $key ] = 'published' === $state['state'] ? $state['id'] : ( 0 === $state['id'] && cobble_setup_page_suggested( $key, $kinds ) ? -1 : 0 );
	}
	$registered = get_registered_nav_menus();
	$assigned   = (array) get_nav_menu_locations();
	$out        = array();
	foreach ( cobble_setup_menu_plan( $ids, $kinds ) as $location => $plan ) {
		if ( ! isset( $registered[ $location ] ) ) {
			continue;
		}
		$menu_id = (int) ( $assigned[ $location ] ?? 0 );
		if ( ! $menu_id || ! is_nav_menu( $menu_id ) ) {
			$object  = wp_get_nav_menu_object( $plan['name'] );
			$menu_id = $object ? (int) $object->term_id : 0;
		}
		$out[ $location ] = array(
			'name' => $plan['name'],
			'now'  => $menu_id ? array_map( static fn( $item ) => (string) $item->title, (array) wp_get_nav_menu_items( $menu_id ) ) : array(),
			'add'  => array_map( static fn( $item ) => $item[0], cobble_setup_menu_missing( $menu_id, $plan['items'] ) ),
		);
	}
	return $out;
}

/**
 * Do the step: make the chosen pages, set the front page, add menu links and (if asked) tidy the permalinks.
 *
 * @param array<string, mixed> $args pages (keys), custom (key => options), draft, front, menus (locations), permalinks, kinds.
 * @return array<string, mixed> What changed, for the summary screen.
 */
function cobble_setup_pages_apply( array $args ) {
	$args    = wp_parse_args(
		$args,
		array(
			'pages'      => array(),
			'custom'     => array(),
			'draft'      => false,
			'front'      => false,
			'menus'      => array(),
			'permalinks' => false,
			'kinds'      => array(),
		)
	);
	$summary = array(
		'created'    => array(),
		'kept'       => array(),
		'menus'      => array(),
		'front'      => false,
		'permalinks' => false,
		'draft'      => (bool) $args['draft'],
	);
	$ids     = array();
	foreach ( cobble_setup_pages() as $key => $page ) {
		if ( in_array( $key, (array) $args['pages'], true ) ) {
			$build      = cobble_setup_page_build( $key, $page, (array) ( $args['custom'][ $key ] ?? array() ) );
			$result     = cobble_setup_page( $key, $page, $args['draft'] ? 'draft' : 'publish', $build );
			$ids[ $key ] = $result['id'];
			if ( $result['id'] ) {
				$summary[ $result['created'] ? 'created' : 'kept' ][] = array( get_the_title( $result['id'] ), (string) get_edit_post_link( $result['id'], 'raw' ) );
				if ( $result['created'] && in_array( $key, array( 'tavern', 'bnb' ), true ) ) {
					// Like the demo import: a landing page has its own hero, so no page heading above it.
					update_post_meta( $result['id'], 'cobble_kind', $key );
					update_post_meta( $result['id'], '_wp_page_template', 'page-landing' );
				}
			}
		} else {
			// A page that was already there is still linked in the menus.
			$state = cobble_setup_page_state( $page[1] );
			if ( $state['id'] ) {
				$ids[ $key ] = $state['id'];
			}
		}
	}

	$has_front = 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' );
	// Only a published page can be the front page: visitors would get an error for a draft.
	if ( ! empty( $ids['home'] ) && 'publish' === get_post_status( $ids['home'] ) && $args['front'] && ! $has_front && current_user_can( 'edit_theme_options' ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['home'] );
		$summary['front'] = true;
	}

	if ( $args['menus'] && current_user_can( 'edit_theme_options' ) ) {
		$registered = get_registered_nav_menus();
		// Only published pages are linked. A draft is added to the menus when this step is run again after it is published.
		$linkable = array_filter( $ids, static fn( $id ) => 'publish' === get_post_status( $id ) );
		foreach ( cobble_setup_menu_plan( $linkable, (array) $args['kinds'] ) as $location => $plan ) {
			if ( ! isset( $registered[ $location ] ) || ! in_array( $location, (array) $args['menus'], true ) ) {
				continue;
			}
			if ( 'legal_navigation' === $location && ! $plan['items'] ) {
				continue; // No legal pages yet: do not make an empty menu.
			}
			list( $menu ) = cobble_setup_nav_menu( $plan['name'], $location );
			$added        = $menu ? cobble_setup_menu_add_missing( $menu, $plan['items'] ) : array();
			if ( $added ) {
				$summary['menus'][ $plan['name'] ] = $added;
			}
		}
	}

	if ( $args['permalinks'] && '' === (string) get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		$summary['permalinks'] = true;
	}
	flush_rewrite_rules( false );
	return $summary;
}

/**
 * The "Pages & menus" step.
 *
 * @param array{kinds: array<int, string>} $state Wizard state.
 */
function cobble_render_pages_step( array $state ) {
	$kinds = $state['kinds'];
	$fresh = ( (int) wp_count_posts( 'page' )->publish + (int) wp_count_posts( 'post' )->publish ) <= 2; // Only WordPress's sample page and post.

	// What one click does: exactly what the ticked boxes under "Customize" say, so the two can never disagree.
	$create     = array();
	$have       = array();
	$home_new   = false;
	foreach ( cobble_setup_pages() as $key => $page ) {
		if ( 0 === cobble_setup_page_state( $page[1] )['id'] ) {
			if ( cobble_setup_page_suggested( $key, $kinds ) ) {
				$create[] = $page[0];
				$home_new = $home_new || 'home' === $key;
			}
		} else {
			$have[] = $page[0];
		}
	}
	$menus_add = array_values( array_map( static fn( $menu ) => $menu['name'], array_filter( cobble_setup_menu_preview( $kinds ), static fn( $menu ) => (bool) $menu['add'] ) ) );
	$has_front = 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' );
	$plain     = '' === (string) get_option( 'permalink_structure' );
	$nothing   = ! $create && ! $menus_add && ! ( $plain && $fresh );
	?>
	<h2><?php esc_html_e( 'Pages & menus', 'cobbleandcandle-core' ); ?></h2>
	<?php cobble_setup_form_open( 'pages' ); ?>
	<?php if ( $nothing ) : ?>
		<p><?php esc_html_e( 'Your standard pages and menus are already in place, so there is nothing to create. You can still add other pages under Customize.', 'cobbleandcandle-core' ); ?></p>
	<?php else : ?>
		<p><?php esc_html_e( 'We’ll create the pages your site needs and add them to your menus. You can change any of it later.', 'cobbleandcandle-core' ); ?></p>
		<ul style="list-style:disc;margin-left:22px">
			<?php if ( $create ) : ?>
				<li>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: page names, comma separated. */
							__( 'New pages: %s', 'cobbleandcandle-core' ),
							implode( ', ', $create )
						)
					);
					?>
				</li>
			<?php endif; ?>
			<?php if ( $have ) : ?>
				<li>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: page names, comma separated. */
							__( 'Already on your site, left as they are: %s', 'cobbleandcandle-core' ),
							implode( ', ', $have )
						)
					);
					?>
				</li>
			<?php endif; ?>
			<?php if ( $menus_add ) : ?>
				<li>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: menu names, comma separated. */
							__( 'Missing links added to your menus (%s). Nothing is removed or moved.', 'cobbleandcandle-core' ),
							implode( ', ', $menus_add )
						)
					);
					?>
				</li>
			<?php endif; ?>
			<?php if ( $home_new && ! $has_front ) : ?>
				<li><?php esc_html_e( 'Home becomes your front page.', 'cobbleandcandle-core' ); ?></li>
			<?php endif; ?>
			<?php if ( $plain && $fresh ) : ?>
				<li><?php esc_html_e( 'Your links become clean ones, such as /menu/.', 'cobbleandcandle-core' ); ?></li>
			<?php endif; ?>
		</ul>
	<?php endif; ?>

	<details class="cobble-customize" style="margin:16px 0">
		<summary style="cursor:pointer"><strong><?php esc_html_e( 'Customize pages and menus', 'cobbleandcandle-core' ); ?></strong></summary>
		<p><?php esc_html_e( 'Tick the pages to create. For each new page you can choose which sections it has and type your own heading, intro and text, or leave it as it is and change it later in the editor. Pages you already have are never changed.', 'cobbleandcandle-core' ); ?></p>
	<table class="widefat striped cobble-pages-table" style="max-width:1000px">
		<thead><tr>
			<th scope="col" style="width:70px"><?php esc_html_e( 'Create', 'cobbleandcandle-core' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Page', 'cobbleandcandle-core' ); ?></th>
			<th scope="col" style="width:210px"><?php esc_html_e( 'Now', 'cobbleandcandle-core' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( cobble_setup_pages() as $key => $page ) : ?>
			<?php
			$info     = cobble_setup_page_state( $page[1] );
			$note     = cobble_setup_page_notes()[ $key ][0] ?? '';
			$can_make = 0 === $info['id'];
			$id       = 'cobble-page-' . $key;
			$sections = $can_make ? cobble_setup_page_sections( $key ) : array();
			?>
			<tr>
				<td>
					<?php if ( $can_make ) : ?>
						<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="cobble_pages[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( cobble_setup_page_suggested( $key, $kinds ) ); ?>>
					<?php else : ?>
						<span aria-hidden="true">✓</span>
					<?php endif; ?>
				</td>
				<td>
					<?php if ( $can_make ) : ?>
						<label for="<?php echo esc_attr( $id ); ?>"><strong><?php echo esc_html( $page[0] ); ?></strong></label>
					<?php else : ?>
						<strong><?php echo esc_html( $page[0] ); ?></strong>
					<?php endif; ?>
					<br><span class="description"><?php echo esc_html( $note ); ?></span>
					<?php if ( $can_make && 'home' !== $key ) : ?>
						<details style="margin-top:8px">
							<summary><?php esc_html_e( 'Choose sections and add your text', 'cobbleandcandle-core' ); ?></summary>
							<input type="hidden" name="cobble_page[<?php echo esc_attr( $key ); ?>][custom]" value="1">
							<p>
								<label for="<?php echo esc_attr( $id ); ?>-title"><strong><?php esc_html_e( 'Heading', 'cobbleandcandle-core' ); ?></strong></label><br>
								<input type="text" class="regular-text" id="<?php echo esc_attr( $id ); ?>-title" name="cobble_page[<?php echo esc_attr( $key ); ?>][title]" placeholder="<?php echo esc_attr( $page[0] ); ?>">
							</p>
							<p>
								<label for="<?php echo esc_attr( $id ); ?>-intro"><strong><?php esc_html_e( 'Intro', 'cobbleandcandle-core' ); ?></strong></label><br>
								<textarea class="large-text" rows="2" id="<?php echo esc_attr( $id ); ?>-intro" name="cobble_page[<?php echo esc_attr( $key ); ?>][intro]" placeholder="<?php echo esc_attr( $page[3] ); ?>"></textarea>
							</p>
							<?php if ( $sections ) : ?>
								<fieldset>
									<legend><strong><?php esc_html_e( 'Sections on this page', 'cobbleandcandle-core' ); ?></strong></legend>
									<?php foreach ( $sections as $section ) : ?>
										<p style="margin:4px 0">
											<label>
												<input type="checkbox" name="cobble_page[<?php echo esc_attr( $key ); ?>][sections][]" value="<?php echo esc_attr( $section['id'] ); ?>" <?php checked( $section['on'] ); ?>>
												<?php echo esc_html( $section['label'] ); ?>
											</label>
											<?php if ( '' !== $section['description'] ) : ?>
												<br><span class="description" style="margin-left:24px"><?php echo esc_html( $section['description'] ); ?></span>
											<?php endif; ?>
										</p>
									<?php endforeach; ?>
								</fieldset>
							<?php endif; ?>
							<p>
								<label for="<?php echo esc_attr( $id ); ?>-text"><strong><?php esc_html_e( 'Your own text', 'cobbleandcandle-core' ); ?></strong></label><br>
								<textarea class="large-text" rows="4" id="<?php echo esc_attr( $id ); ?>-text" name="cobble_page[<?php echo esc_attr( $key ); ?>][text]"></textarea><br>
								<span class="description"><?php esc_html_e( 'Plain text. A blank line starts a new paragraph. It goes under the page header.', 'cobbleandcandle-core' ); ?></span>
							</p>
						</details>
					<?php endif; ?>
				</td>
				<td>
					<?php if ( 'published' === $info['state'] ) : ?>
						<?php esc_html_e( 'On your site', 'cobbleandcandle-core' ); ?><br>
						<a href="<?php echo esc_url( $info['edit'] ); ?>"><?php esc_html_e( 'Edit', 'cobbleandcandle-core' ); ?></a> · <a href="<?php echo esc_url( $info['view'] ); ?>"><?php esc_html_e( 'View', 'cobbleandcandle-core' ); ?></a>
					<?php elseif ( 'draft' === $info['state'] || 'other' === $info['state'] ) : ?>
						<?php esc_html_e( 'A draft, kept as it is', 'cobbleandcandle-core' ); ?><br>
						<a href="<?php echo esc_url( $info['edit'] ); ?>"><?php esc_html_e( 'Edit', 'cobbleandcandle-core' ); ?></a>
					<?php elseif ( 'trash' === $info['state'] ) : ?>
						<?php esc_html_e( 'An old copy is in the trash; a new page is made', 'cobbleandcandle-core' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Not created yet', 'cobbleandcandle-core' ); ?>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<fieldset style="margin-top:18px">
		<legend><strong><?php esc_html_e( 'Options', 'cobbleandcandle-core' ); ?></strong></legend>
		<p><label><input type="checkbox" name="cobble_draft" value="1"> <?php esc_html_e( 'Create the new pages as drafts, so I can read them before they go live', 'cobbleandcandle-core' ); ?></label></p>
		<?php if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) : ?>
			<p class="description"><?php esc_html_e( 'Your site already has a front page, so it is kept.', 'cobbleandcandle-core' ); ?></p>
		<?php else : ?>
			<p><label><input type="checkbox" name="cobble_front" value="1" checked> <?php esc_html_e( 'Use Home as the front page (not for drafts)', 'cobbleandcandle-core' ); ?></label></p>
		<?php endif; ?>
		<?php if ( '' === (string) get_option( 'permalink_structure' ) ) : ?>
			<p><label><input type="checkbox" name="cobble_permalinks" value="1" <?php checked( $fresh ); ?>> <?php esc_html_e( 'Use clean links such as /menu/ (Settings → Permalinks → Post name)', 'cobbleandcandle-core' ); ?></label><br>
			<span class="description"><?php echo esc_html( $fresh ? __( 'Your site is new, so this is safe. The theme’s pages work best with clean links.', 'cobbleandcandle-core' ) : __( 'Your site already has content. Old links keep working, but check with whoever manages your site first.', 'cobbleandcandle-core' ) ); ?></span></p>
		<?php endif; ?>
	</fieldset>

	<fieldset style="margin-top:18px">
		<legend><strong><?php esc_html_e( 'Menus', 'cobbleandcandle-core' ); ?></strong></legend>
		<p class="description"><?php esc_html_e( 'Only links that are missing are added. Nothing is removed, renamed or moved, so you can run this again.', 'cobbleandcandle-core' ); ?></p>
		<?php foreach ( cobble_setup_menu_preview( $kinds ) as $location => $menu ) : ?>
			<p>
				<?php if ( $menu['add'] ) : ?>
					<label><input type="checkbox" name="cobble_menus[]" value="<?php echo esc_attr( $location ); ?>" checked> <strong><?php echo esc_html( $menu['name'] ); ?></strong></label>
					<br><span class="description">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: link names, comma separated. */
								__( 'Will add: %s', 'cobbleandcandle-core' ),
								implode( ', ', $menu['add'] )
							)
						);
						?>
					</span>
				<?php else : ?>
					<strong><?php echo esc_html( $menu['name'] ); ?></strong>
					<br><span class="description">
						<?php
						echo esc_html(
							'legal_navigation' === $location && ! $menu['now']
								? __( 'No legal pages found yet. Publish a Privacy policy, Terms or Accessibility statement page, then run this step again. The footer links them next to the copyright.', 'cobbleandcandle-core' )
								: __( 'Has every link already.', 'cobbleandcandle-core' )
						);
						?>
					</span>
				<?php endif; ?>
				<?php if ( $menu['now'] ) : ?>
					<br><span class="description">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: link names, comma separated. */
								__( 'In it now: %s', 'cobbleandcandle-core' ),
								implode( ', ', $menu['now'] )
							)
						);
						?>
					</span>
				<?php endif; ?>
			</p>
		<?php endforeach; ?>
	</fieldset>
	</details>
	<?php cobble_setup_form_close( 'pages', $nothing ? __( 'Continue', 'cobbleandcandle-core' ) : __( 'Create pages and menus', 'cobbleandcandle-core' ) ); ?>
	<?php
}

/**
 * Show, once, what the Pages & menus step did.
 */
function cobble_render_setup_summary() {
	$key     = 'cobble_setup_summary_' . get_current_user_id();
	$summary = get_transient( $key );
	if ( ! is_array( $summary ) ) {
		return;
	}
	delete_transient( $key );
	$link = static function ( $row ) {
		return $row[1] ? '<a href="' . esc_url( $row[1] ) . '">' . esc_html( $row[0] ) . '</a>' : esc_html( $row[0] );
	};
	?>
	<div class="notice notice-success inline">
		<p><strong><?php esc_html_e( 'Pages & menus are done.', 'cobbleandcandle-core' ); ?></strong></p>
		<ul style="list-style:disc;margin-left:20px">
			<?php if ( ! empty( $summary['created'] ) ) : ?>
				<li>
					<?php echo esc_html( ! empty( $summary['draft'] ) ? __( 'Created as drafts:', 'cobbleandcandle-core' ) : __( 'Created:', 'cobbleandcandle-core' ) ); ?>
					<?php echo wp_kses( implode( ', ', array_map( $link, $summary['created'] ) ), array( 'a' => array( 'href' => array() ) ) ); ?>
				</li>
			<?php endif; ?>
			<?php if ( ! empty( $summary['kept'] ) ) : ?>
				<li><?php esc_html_e( 'Already there, left as they were:', 'cobbleandcandle-core' ); ?> <?php echo wp_kses( implode( ', ', array_map( $link, $summary['kept'] ) ), array( 'a' => array( 'href' => array() ) ) ); ?></li>
			<?php endif; ?>
			<?php if ( ! empty( $summary['draft'] ) && ! empty( $summary['created'] ) ) : ?>
				<li><?php esc_html_e( 'Draft pages are not in the menus yet. Publish them, then run this step again to add them.', 'cobbleandcandle-core' ); ?></li>
			<?php endif; ?>
			<?php foreach ( (array) ( $summary['menus'] ?? array() ) as $name => $titles ) : ?>
				<li>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: menu name, 2: links added. */
							__( 'Added to the %1$s menu: %2$s', 'cobbleandcandle-core' ),
							$name,
							implode( ', ', (array) $titles )
						)
					);
					?>
				</li>
			<?php endforeach; ?>
			<?php if ( ! empty( $summary['front'] ) ) : ?>
				<li><?php esc_html_e( 'Home is now your front page.', 'cobbleandcandle-core' ); ?></li>
			<?php endif; ?>
			<?php if ( ! empty( $summary['permalinks'] ) ) : ?>
				<li><?php esc_html_e( 'Links now look like /menu/.', 'cobbleandcandle-core' ); ?></li>
			<?php endif; ?>
			<?php if ( empty( $summary['created'] ) && empty( $summary['kept'] ) && empty( $summary['menus'] ) && empty( $summary['front'] ) && empty( $summary['permalinks'] ) ) : ?>
				<li><?php esc_html_e( 'Nothing needed changing.', 'cobbleandcandle-core' ); ?></li>
			<?php endif; ?>
		</ul>
	</div>
	<?php
}
