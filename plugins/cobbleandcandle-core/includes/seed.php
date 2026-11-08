<?php
/**
 * Demo content importer (setup wizard and `wp cobbleandcandle seed`): loads the demo locations, menus and events from data/demo.json.
 *
 * Safe to re-run: existing posts (matched by title) are skipped unless --update is passed.
 * Never deletes anything.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seed demo content.
 *
 * ## OPTIONS
 *
 * [--update]
 * : Update fields on posts that already exist instead of skipping them.
 *
 * ## EXAMPLES
 *
 *     wp cobbleandcandle seed
 *     wp cobbleandcandle seed --update
 *
 * @param array<int, string>    $args       Positional args.
 * @param array<string, string> $assoc_args Flags.
 */
function cobble_cli_seed( $args, $assoc_args ) {
	$result = cobble_import_demo( ! empty( $assoc_args['update'] ) );
	if ( is_wp_error( $result ) ) {
		WP_CLI::error( $result->get_error_message() );
	}
	foreach ( cobble_seed_warn() as $warning ) {
		WP_CLI::warning( $warning );
	}
	WP_CLI::success( sprintf( 'Demo content: %d created, %d updated, %d skipped.', $result['created'], $result['updated'], $result['skipped'] ) );
}

/**
 * Collect (or read back) importer warnings.
 *
 * @param string|null $message Warning to add.
 * @return array<int, string>
 */
function cobble_seed_warn( $message = null ) {
	static $warnings = array();
	if ( null !== $message ) {
		$warnings[] = $message;
		cobble_log( 'warning', 'import', $message );
	}
	return $warnings;
}

/**
 * Import the demo locations, menus, events and rooms from data/demo.json. Used by
 * `wp cobbleandcandle seed` and the setup wizard. Never deletes anything.
 *
 * @param bool $update Update posts that already exist instead of skipping them.
 * @return array{created: int, updated: int, skipped: int}|WP_Error
 */
function cobble_import_demo( $update = false ) {
	$data   = json_decode( (string) file_get_contents( COBBLE_CORE_DIR . 'data/demo.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
	if ( ! is_array( $data ) ) {
		return new WP_Error( 'cobble_demo_missing', __( 'The demo data file (data/demo.json) is missing or invalid.', 'cobbleandcandle-core' ) );
	}

	$counts       = array(
		'created' => 0,
		'updated' => 0,
		'skipped' => 0,
	);
	$location_ids = array();

	foreach ( $data['locations'] as $order => $loc ) {
		$location_id = cobble_seed_post(
			'cobble_location',
			$loc['name'],
			array( 'menu_order' => $order ),
			array(
				'cobble_street'        => $loc['street'],
				'cobble_locality'      => $loc['locality'],
				'cobble_phone'         => $loc['phone'],
				'cobble_email'         => $loc['email'],
				'cobble_hours'         => $loc['hours'],
				'cobble_holiday_hours' => $loc['holiday_hours'],
				'cobble_parking'       => $loc['parking'],
				'cobble_transit'       => $loc['transit'],
				'cobble_accessibility' => $loc['accessibility'],
				'cobble_booking_mode'  => $loc['booking_mode'],
				'cobble_price_range'   => $loc['price_range'],
			),
			$update,
			$counts
		);
		cobble_seed_thumbnail( $location_id, $loc['image'] ?? '' );
		$location_ids[] = $location_id;
	}

	foreach ( $data['menus'] as $menu_order => $menu ) {
		$menu_term = cobble_seed_term( 'cobble_menu', $menu['name'], sanitize_title( $menu['name'] ), $menu_order, $menu['intro'] );
		foreach ( $menu['sections'] as $section_order => $section ) {
			$section_term = cobble_seed_term( 'cobble_menu_section', $section['name'], sanitize_title( $menu['name'] . '-' . $section['name'] ), $section_order );
			foreach ( $section['items'] as $item_order => $item ) {
				// Optional fields: only the ones this dish defines.
				$dish_extra = array();
				foreach ( array( 'allergens', 'calories' ) as $field ) {
					if ( isset( $item[ $field ] ) ) {
						$dish_extra[ 'cobble_' . $field ] = $item[ $field ];
					}
				}
				$id = cobble_seed_post(
					'cobble_menu_item',
					$item['name'],
					array(
						'post_excerpt' => $item['desc'],
						'menu_order'   => $item_order,
					),
					array(
						'cobble_price'     => $item['price'],
						'cobble_variants'  => $item['variants'],
						'cobble_diet'      => $item['diet'],
						'cobble_flag'      => $item['flag'],
						'cobble_chef_pick' => $item['chef_pick'],
					) + $dish_extra,
					$update,
					$counts,
					// Same dish can appear on several menus: match on title + menu + section.
					array( $menu_term, $section_term )
				);
				if ( $id ) {
					cobble_seed_thumbnail( $id, $item['image'] ?? '' );
					wp_set_object_terms( $id, $menu_term, 'cobble_menu', true );
					wp_set_object_terms( $id, $section_term, 'cobble_menu_section', true );
				}
			}
		}
	}

	foreach ( $data['events'] as $event ) {
		// Optional detail fields: only the ones this event defines, so a re-seed never blanks what an owner has added.
		$extra = array();
		foreach ( array( 'doors', 'host', 'age', 'included', 'refund', 'details', 'lineup', 'faqs', 'tiers', 'capacity', 'signup', 'booking_url', 'mode', 'status' ) as $field ) {
			if ( isset( $event[ $field ] ) ) {
				$extra[ 'cobble_' . $field ] = $event[ $field ];
			}
		}
		// A performer's photo is a sample photo name in demo.json; store the Media Library ID.
		if ( ! empty( $extra['cobble_lineup'] ) ) {
			foreach ( $extra['cobble_lineup'] as $i => $who ) {
				$extra['cobble_lineup'][ $i ]['image'] = ! empty( $who['image'] ) ? cobble_seed_image( (string) $who['image'] ) : 0;
			}
		}
		// Dates: "start_in_days" + "time" keeps the demo in the future whenever it is imported; "start" is a fixed date.
		$start = (string) ( $event['start'] ?? '' );
		if ( isset( $event['start_in_days'] ) || isset( $event['next_on'] ) ) {
			$day = new DateTimeImmutable( 'today', wp_timezone() );
			if ( isset( $event['next_on'] ) ) {
				// "next_on": "12-24" is the next 24 December, this year or next.
				$day = new DateTimeImmutable( $day->format( 'Y' ) . '-' . $event['next_on'], wp_timezone() );
				if ( $day < new DateTimeImmutable( 'today', wp_timezone() ) ) {
					$day = $day->modify( '+1 year' );
				}
			} else {
				$day = $day->modify( '+' . (int) $event['start_in_days'] . ' days' );
			}
			$when = $day->setTime( (int) substr( (string) ( $event['time'] ?? '19:00' ), 0, 2 ), (int) substr( (string) ( $event['time'] ?? '19:00' ), 3, 2 ) );
			$start = $when->format( 'Y-m-d\TH:i' );
			if ( isset( $event['hours'] ) ) {
				$extra['cobble_end'] = $when->modify( '+' . (int) $event['hours'] . ' hours' )->format( 'Y-m-d\TH:i' );
			}
			$extra['cobble_sales_end'] = $when->modify( '-1 day' )->format( 'Y-m-d\TH:i' );
		}
		$content = '';
		foreach ( (array) ( $event['content'] ?? array() ) as $paragraph ) {
			$content .= "<!-- wp:paragraph -->\n<p>" . esc_html( $paragraph ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
		$event_id = cobble_seed_post(
			'cobble_event',
			$event['title'],
			array(
				'post_excerpt' => $event['excerpt'],
				'post_content' => $content,
			),
			array(
				'cobble_start'        => $start,
				'cobble_location'     => $location_ids[ $event['location'] ] ?? 0,
				'cobble_type'         => $event['type'],
				'cobble_price'        => $event['price'],
				'cobble_availability' => $event['availability'],
				'cobble_courses'      => $event['courses'] ?? array(),
			) + $extra,
			$update,
			$counts
		);
		cobble_seed_thumbnail( $event_id, $event['image'] ?? '' );
	}

	foreach ( (array) ( $data['rooms'] ?? array() ) as $order => $room ) {
		$content = '';
		foreach ( (array) ( $room['content'] ?? array() ) as $paragraph ) {
			$content .= "<!-- wp:paragraph -->\n<p>" . esc_html( $paragraph ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
		// Optional detail fields: only the ones this room defines.
		$room_extra = array();
		foreach ( array( 'checkin', 'checkout', 'bathroom', 'view', 'highlights', 'breakfast', 'house_rules', 'cancellation', 'nearby', 'faqs' ) as $field ) {
			if ( isset( $room[ $field ] ) ) {
				$room_extra[ 'cobble_' . $field ] = is_array( $room[ $field ] ) && array_is_list( $room[ $field ] ) && is_string( $room[ $field ][0] ?? null ) ? implode( "\n", $room[ $field ] ) : $room[ $field ];
			}
		}
		if ( ! empty( $room['photos'] ) ) {
			$room_extra['cobble_photos'] = array();
			foreach ( $room['photos'] as $photo ) {
				$room_extra['cobble_photos'][] = array(
					'image'   => cobble_seed_image( (string) $photo['image'] ),
					'caption' => (string) ( $photo['caption'] ?? '' ),
				);
			}
		}
		$room_id = cobble_seed_post(
			'cobble_room',
			$room['title'],
			array(
				'post_excerpt' => $room['excerpt'],
				'post_content' => $content,
				'menu_order'   => $order,
			),
			array(
				'cobble_price_night'   => $room['price_night'],
				'cobble_price_weekend' => $room['price_weekend'],
				'cobble_min_nights'    => $room['min_nights'],
				'cobble_max_guests'    => $room['max_guests'],
				'cobble_units'         => $room['units'],
				'cobble_beds'          => $room['beds'],
				'cobble_size'          => $room['size'],
				'cobble_amenities'     => $room['amenities'],
				'cobble_location'      => $location_ids[ $room['location'] ] ?? 0,
			) + $room_extra,
			$update,
			$counts
		);
		cobble_seed_thumbnail( $room_id, $room['image'] ?? '' );
	}

	// Demo brand details, only on a site that has none yet.
	if ( ! get_option( 'cobbleandcandle_brand' ) ) {
		update_option(
			'cobbleandcandle_brand',
			array(
				'tagline'     => 'Dining rooms',
				'est'         => '1888',
				'cuisine'     => 'Modern European',
				'price_range' => '$$$',
				'currency'    => 'USD',
			)
		);
	}

	cobble_import_demo_journal( (array) ( $data['posts'] ?? array() ), $update, $counts );
	cobble_import_demo_pages( $counts );

	// Sample photos for every page that has an empty photo slot (hero, story, private dining, gallery) and the page headers.
	cobble_seed_page_images( (array) ( $data['gallery'] ?? array() ), (array) ( $data['pages'] ?? array() ) );

	return $counts;
}

/**
 * The Tavern and B&B demo home pages (from the theme's patterns), the front page marked as the
 * Restaurant one, and the Site Header's demo switchers turned on so the three can be compared.
 * Pages are matched by slug and never overwritten; the header override is only created when the
 * site has none.
 *
 * @param array<string, int> $counts Running counts.
 */
function cobble_import_demo_pages( array &$counts ) {
	$pages = array(
		'tavern' => array( __( 'Tavern', 'cobbleandcandle-core' ), 'tavern', 'cobbleandcandle/home-tavern', __( 'Good ale, long tables and a fire that never goes out.', 'cobbleandcandle-core' ) ),
		'bnb'    => array( __( 'Bed & Breakfast', 'cobbleandcandle-core' ), 'bnb', 'cobbleandcandle/home-bnb', __( 'Sleep above the supper room, wake to the harbour.', 'cobbleandcandle-core' ) ),
	);
	foreach ( $pages as $kind => $page ) {
		if ( '' === cobble_setup_pattern( $page[2] ) ) {
			continue; // Another theme is active; its pages would be empty.
		}
		$result = cobble_setup_page( $kind, $page );
		if ( $result['id'] ) {
			update_post_meta( $result['id'], 'cobble_kind', $kind );
			if ( $result['created'] ) {
				update_post_meta( $result['id'], '_wp_page_template', 'page-landing' ); // Like the front page: no page heading above the hero.
			}
			++$counts[ $result['created'] ? 'created' : 'skipped' ];
		}
	}
	$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	if ( $front && ! get_post_meta( $front, 'cobble_kind', true ) ) {
		update_post_meta( $front, 'cobble_kind', 'restaurant' );
	}

	// Demo switchers in the header (a Site Editor override of parts/header.html). Turn off in the block's settings.
	$theme = get_stylesheet();
	$found = get_posts(
		array(
			'post_type'      => 'wp_template_part',
			'name'           => 'header',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one-time import.
				array(
					'taxonomy' => 'wp_theme',
					'field'    => 'name',
					'terms'    => $theme,
				),
			),
		)
	);
	// A Site Editor change: needs edit_theme_options (WP-CLI runs as the site owner).
	$may_edit_theme = ( defined( 'WP_CLI' ) && WP_CLI ) || current_user_can( 'edit_theme_options' );
	if ( ! $found && $may_edit_theme && 'cobbleandcandle' === get_template() ) {
		$id = wp_insert_post(
			array(
				'post_type'    => 'wp_template_part',
				'post_status'  => 'publish',
				'post_name'    => 'header',
				'post_title'   => __( 'Header', 'cobbleandcandle-core' ),
				'post_content' => '<!-- wp:cobbleandcandle/site-header {"showStyleSwitcher":true} /-->',
			),
			true
		);
		if ( ! is_wp_error( $id ) ) {
			wp_set_object_terms( $id, $theme, 'wp_theme' );
			wp_set_object_terms( $id, 'header', 'wp_template_part_area' );
		}
	}
}

/**
 * Create (or update) one post with meta, matched by title.
 *
 * @param string               $post_type Post type.
 * @param string               $title     Title.
 * @param array<string, mixed> $postarr   Extra post fields.
 * @param array<string, mixed> $meta      Meta to save.
 * @param bool                 $update    Update existing posts.
 * @param array<string, int>   $counts    Running counts.
 * @param array<int, int>      $term_ids  Optional terms the match must also have (menu items).
 * @return int Post ID.
 */
function cobble_seed_post( $post_type, $title, array $postarr, array $meta, $update, array &$counts, array $term_ids = array() ) {
	$existing = 0;
	$query    = array(
		'post_type'      => $post_type,
		'post_status'    => 'any',
		'title'          => $title,
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	if ( $term_ids ) {
		$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one-off CLI seed.
			'relation' => 'AND',
			array(
		'taxonomy' => 'cobble_menu',
		'terms'    => $term_ids[0],
		),
			array(
		'taxonomy' => 'cobble_menu_section',
		'terms'    => $term_ids[1],
		),
		);
	}
	$found = get_posts( $query );
	if ( $found ) {
		$existing = (int) $found[0];
		if ( ! $update ) {
			++$counts['skipped'];
			return $existing;
		}
	}

	$id = wp_insert_post(
		wp_slash(
			array_merge(
			array(
				'ID'          => $existing,
				'post_type'   => $post_type,
				'post_title'  => $title,
				'post_status' => 'publish',
			),
			$postarr
			)
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		cobble_seed_warn( $title . ': ' . $id->get_error_message() );
		return 0;
	}
	foreach ( $meta as $key => $value ) {
		update_post_meta( $id, $key, $value );
	}
	++$counts[ $existing ? 'updated' : 'created' ];
	return (int) $id;
}

/**
 * Get or create a term with an order (and optional intro) meta.
 *
 * @param string $taxonomy Taxonomy.
 * @param string $name     Term name.
 * @param string $slug     Term slug.
 * @param int    $order    Sort order.
 * @param string $intro    Optional intro (menus).
 * @return int Term ID.
 */
function cobble_seed_term( $taxonomy, $name, $slug, $order, $intro = '' ) {
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( $term ) {
		$id = (int) $term->term_id;
	} else {
		$created = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
		if ( is_wp_error( $created ) ) {
			cobble_seed_warn( $name . ': ' . $created->get_error_message() );
			return 0;
		}
		$id = (int) $created['term_id'];
	}
	if ( $id ) {
		update_term_meta( $id, 'cobble_order', (int) $order );
		if ( '' !== $intro ) {
			update_term_meta( $id, 'cobble_intro', $intro );
		}
	}
	return $id;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'cobbleandcandle seed', 'cobble_cli_seed' );
}

/**
 * Turn a demo post's simple body list into block markup: strings are paragraphs; h2, list and quote are headings,
 * bullet lists and pull quotes.
 *
 * @param array<int, mixed> $body Body items.
 * @return string
 */
function cobble_seed_post_blocks( array $body ) {
	$out = '';
	foreach ( $body as $item ) {
		if ( is_string( $item ) ) {
			$out .= "<!-- wp:paragraph -->
<p>" . esc_html( $item ) . "</p>
<!-- /wp:paragraph -->

";
		} elseif ( isset( $item['h2'] ) ) {
			$out .= "<!-- wp:heading -->
<h2 class=\"wp-block-heading\">" . esc_html( $item['h2'] ) . "</h2>
<!-- /wp:heading -->

";
		} elseif ( isset( $item['list'] ) ) {
			$out .= "<!-- wp:list -->
<ul class=\"wp-block-list\">";
			foreach ( $item['list'] as $li ) {
				$out .= "<!-- wp:list-item --><li>" . esc_html( $li ) . "</li><!-- /wp:list-item -->";
			}
			$out .= "</ul>
<!-- /wp:list -->

";
		} elseif ( isset( $item['quote'] ) ) {
			$out .= "<!-- wp:quote {\"className\":\"pull\"} -->
<blockquote class=\"wp-block-quote pull\"><!-- wp:paragraph -->
<p>" . esc_html( $item['quote'] ) . "</p>
<!-- /wp:paragraph --><cite>" . esc_html( $item['cite'] ?? '' ) . "</cite></blockquote>
<!-- /wp:quote -->

";
		}
	}
	return $out;
}

/**
 * The journal: categories, sample posts with photos, tags, press and diner write-up details, the Journal page set as the
 * posts page (only when the site has none), and the Story page's new sections (added only if it has none of them).
 *
 * @param array<int, array<string, mixed>> $posts  Demo posts.
 * @param bool                             $update Update posts that already exist.
 * @param array<string, int>               $counts Running counts.
 */
function cobble_import_demo_journal( array $posts, $update, array &$counts ) {
	if ( ! $posts || ! function_exists( 'cobble_journal_categories' ) ) {
		return;
	}
	$cat_ids = array();
	foreach ( cobble_journal_categories() as $slug => $name ) {
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( ! $term ) {
			$made = wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
			$cat_ids[ $slug ] = is_wp_error( $made ) ? 0 : (int) $made['term_id'];
		} else {
			$cat_ids[ $slug ] = (int) $term->term_id;
		}
	}
	$admins = get_users(
		array(
			'role'   => 'administrator',
			'number' => 1,
			'fields' => 'ID',
		)
	);
	$author = $admins ? (int) $admins[0] : 1;
	foreach ( $posts as $post ) {
		$date = gmdate( 'Y-m-d H:i:s', time() - (int) ( $post['days_ago'] ?? 0 ) * DAY_IN_SECONDS - 3600 * 5 );
		$meta = array();
		foreach ( array( 'source' => 'cobble_press_source', 'quote' => 'cobble_press_quote', 'rating' => 'cobble_press_rating', 'link' => 'cobble_press_url' ) as $key => $meta_key ) {
			if ( isset( $post[ $key ] ) ) {
				$meta[ $meta_key ] = $post[ $key ];
			}
		}
		$id = cobble_seed_post(
			'post',
			$post['title'],
			array(
				'post_excerpt'  => $post['excerpt'],
				'post_content'  => cobble_seed_post_blocks( (array) $post['content'] ),
				'post_date_gmt' => $date,
				'post_date'     => get_date_from_gmt( $date ),
				'post_author'   => $author,
				'post_category' => array_values( array_filter( array_map( static fn( $slug ) => $cat_ids[ $slug ] ?? 0, (array) $post['categories'] ) ) ),
				'tags_input'    => (array) ( $post['tags'] ?? array() ),
			),
			$meta,
			$update,
			$counts
		);
		if ( $id ) {
			cobble_seed_thumbnail( $id, $post['image'] ?? '' );
			if ( ! empty( $post['sticky'] ) ) {
				stick_post( $id );
			}
		}
	}

	// WordPress's own untouched \"Hello world!\" post would sit among the sample posts: move it to the trash (recoverable).
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello && 'publish' === $hello->post_status && $hello->post_date === $hello->post_modified && 1 === (int) $hello->post_author ) {
		wp_trash_post( $hello->ID );
	}

	// The Journal page, used as the posts page when the site does not have one and shows a static front page.
	if ( 'page' === get_option( 'show_on_front' ) && ! (int) get_option( 'page_for_posts' ) ) {
		$page = get_page_by_path( 'journal', OBJECT, 'page' );
		$page_id = $page ? (int) $page->ID : (int) wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Journal', 'cobbleandcandle-core' ),
				'post_name'    => 'journal',
				'post_content' => '',
			)
		);
		if ( $page_id ) {
			update_option( 'page_for_posts', $page_id );
		}
	}

	// The Story page: press quotes, diner write-ups and the latest posts before its call to action.
	$story = get_page_by_path( 'story', OBJECT, 'page' );
	if ( $story && false === strpos( $story->post_content, 'cobbleandcandle/latest-posts' ) && false === strpos( $story->post_content, 'cobbleandcandle/press-quotes' ) ) {
		$extra   = '<!-- wp:cobbleandcandle/press-quotes {"align":"full"} /-->' . "

";
		$extra  .= '<!-- wp:cobbleandcandle/press-quotes {"align":"full","eyebrow":"From our tables","title":"Diner write-ups","category":"diner-writeups"} /-->' . "

";
		$extra  .= '<!-- wp:cobbleandcandle/latest-posts {"align":"full"} /-->' . "

";
		$content = (string) $story->post_content;
		$cta     = strrpos( $content, '<!-- wp:cobbleandcandle/cta-band' );
		$content = false !== $cta ? substr( $content, 0, $cta ) . $extra . substr( $content, $cta ) : rtrim( $content ) . "

" . $extra;
		wp_update_post(
			wp_slash(
				array(
					'ID'           => $story->ID,
					'post_content' => $content,
				)
			)
		);
	}
}
