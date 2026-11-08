<?php
/**
 * Sample photos for the demo content import.
 *
 * The photos live in the theme, in resources/sample-images/ (small WebP files; credits.json names the photographer and licence of each).
 * The importer copies one into the Media Library the first time it is used, then reuses it. It only fills places that
 * have no photo yet: a photo you chose is never replaced.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The folder that holds the sample photos: the theme's resources/sample-images/ (the plugin zip stays small), or the plugin's own
 * data/sample-images/ if a site keeps them there.
 *
 * @return string Folder path with a trailing slash, or an empty string when there is none.
 */
function cobble_seed_images_dir() {
	$dirs = array( trailingslashit( get_template_directory() ) . 'resources/sample-images/', COBBLE_CORE_DIR . 'data/sample-images/' );
	/**
	 * Folders to look in for the sample photos (first one that exists wins).
	 *
	 * @param string[] $dirs Folder paths with a trailing slash.
	 */
	foreach ( (array) apply_filters( 'cobble_sample_images_dirs', $dirs ) as $dir ) {
		if ( is_dir( $dir ) ) {
			return $dir;
		}
	}
	return '';
}

/**
 * The credits file: slot => title, author, licence, source, alt.
 *
 * @return array<string, array<string, string>>
 */
function cobble_seed_credits() {
	static $credits = null;
	if ( null === $credits ) {
		$file    = cobble_seed_images_dir() . 'credits.json';
		$decoded = '' !== cobble_seed_images_dir() && is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		$credits = is_array( $decoded ) ? $decoded : array();
	}
	return $credits;
}

/**
 * Get a sample photo in the Media Library (add it the first time), by its name in data/sample-images/.
 *
 * @param string $slot     File name without the extension (for example "oyster").
 * @param string $category Optional gallery category (a name such as "Plates"); only used when the photo is first added.
 * @return int Attachment ID, or 0 when the file is missing or cannot be added.
 */
function cobble_seed_image( $slot, $category = '' ) {
	$slot = sanitize_key( $slot );
	if ( '' === $slot ) {
		return 0;
	}
	$found = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'meta_key'       => '_cobble_sample', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one lookup per photo in a one-off import.
			'meta_value'     => $slot, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	if ( $found ) {
		$id = (int) $found[0];
	} else {
		$id = cobble_seed_add_image( $slot );
	}
	if ( $id ) {
		$map          = (array) get_option( 'cobble_sample_ids', array() );
		$map[ $slot ] = $id;
		update_option( 'cobble_sample_ids', $map, false ); // Read by the theme's home layout, which is a pattern and cannot be filled like a page.
	}
	if ( $id && '' !== $category && taxonomy_exists( 'cobble_gallery' ) ) {
		$term = term_exists( $category, 'cobble_gallery' );
		if ( ! $term ) {
			$term = wp_insert_term( $category, 'cobble_gallery' );
		}
		if ( ! is_wp_error( $term ) ) {
			wp_set_object_terms( $id, (int) ( is_array( $term ) ? $term['term_id'] : $term ), 'cobble_gallery', true );
		}
	}
	return $id;
}

/**
 * Copy one sample file into the uploads folder and register it.
 *
 * @param string $slot Sanitized slot.
 * @return int Attachment ID or 0.
 */
function cobble_seed_add_image( $slot ) {
	$source = cobble_seed_images_dir() . $slot . '.webp';
	if ( '' === cobble_seed_images_dir() || ! is_readable( $source ) ) {
		return 0;
	}
	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$name = wp_unique_filename( $upload['path'], 'sample-' . $slot . '.webp' );
	$path = trailingslashit( $upload['path'] ) . $name;
	if ( ! copy( $source, $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy -- bundled sample file into uploads.
		return 0;
	}
	$credit = cobble_seed_credits()[ $slot ] ?? array();
	$alt    = (string) ( $credit['alt'] ?? '' );
	$notes  = '';
	if ( ! empty( $credit['author'] ) || ! empty( $credit['license'] ) ) {
		/* translators: 1: photographer, 2: licence, 3: source link. */
		$notes = sprintf( __( 'Sample photo. By %1$s, %2$s. Source: %3$s', 'cobbleandcandle-core' ), (string) ( $credit['author'] ?? '' ), (string) ( $credit['license'] ?? '' ), (string) ( $credit['source'] ?? '' ) );
	}
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/webp',
			'post_title'     => '' !== $alt ? $alt : ucfirst( $slot ),
			'post_excerpt'   => $alt, // The caption (the gallery lightbox shows it).
			'post_content'   => $notes,
			'post_status'    => 'inherit',
		),
		$path
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( (int) $id, (array) wp_generate_attachment_metadata( (int) $id, $path ) );
	update_post_meta( (int) $id, '_wp_attachment_image_alt', $alt );
	update_post_meta( (int) $id, '_cobble_sample', $slot );
	return (int) $id;
}

/**
 * Give a post its photo when it has none.
 *
 * @param int    $post_id Post ID.
 * @param string $slot    Sample photo name.
 */
function cobble_seed_thumbnail( $post_id, $slot ) {
	if ( ! $post_id || '' === (string) $slot || has_post_thumbnail( $post_id ) ) {
		return;
	}
	$image = cobble_seed_image( (string) $slot );
	if ( $image ) {
		set_post_thumbnail( $post_id, $image );
	}
}

/**
 * Which sample photo goes in which empty block photo, and the gallery's photos.
 *
 * @param array<int, array<string, string>> $gallery Gallery entries from demo.json: image, category.
 * @return array<string, mixed>
 */
function cobble_seed_block_images( array $gallery ) {
	$ids = array();
	foreach ( $gallery as $entry ) {
		$id = cobble_seed_image( (string) $entry['image'], (string) ( $entry['category'] ?? '' ) );
		if ( $id ) {
			$ids[] = $id;
		}
	}
	update_option( 'cobble_sample_gallery', $ids, false );
	return array(
		'cobbleandcandle/hero'          => cobble_seed_image( 'hero' ),
		'cobbleandcandle/story'         => cobble_seed_image( 'story' ),
		'cobbleandcandle/private-dining' => cobble_seed_image( 'private' ),
		'gallery'                       => $ids,
	);
}

/**
 * Fill empty photos in a list of parsed blocks.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
 * @param array<string, mixed>             $images From cobble_seed_block_images().
 * @param bool                             $changed Set to true when something was filled.
 * @return array<int, array<string, mixed>>
 */
function cobble_seed_fill_block_list( array $blocks, array $images, &$changed, &$stories = 0 ) {
	foreach ( $blocks as $i => $block ) {
		$name = (string) ( $block['blockName'] ?? '' );
		$attr = (array) ( $block['attrs'] ?? array() );
		if ( 'cobbleandcandle/story' === $name && empty( $attr['imageId'] ) ) {
			// Several story blocks on one page get different photos.
			$rotation = array( (int) ( $images[ $name ] ?? 0 ), (int) cobble_seed_image( 'about' ), (int) cobble_seed_image( 'dining' ) );
			$pick     = $rotation[ (int) $stories % 3 ];
			++$stories;
			if ( $pick ) {
				$blocks[ $i ]['attrs']['imageId'] = $pick;
				$changed                          = true;
			}
		} elseif ( isset( $images[ $name ] ) && empty( $attr['imageId'] ) && $images[ $name ] ) {
			$blocks[ $i ]['attrs']['imageId'] = (int) $images[ $name ];
			$changed                          = true;
		}
		if ( in_array( $name, array( 'cobbleandcandle/gallery-grid', 'cobbleandcandle/gallery-mosaic' ), true ) && empty( $attr['imageIds'] ) && ! empty( $images['gallery'] ) ) {
			// The mosaic shows only as many as it has tiles; the grid shows them all.
			$blocks[ $i ]['attrs']['imageIds'] = 'cobbleandcandle/gallery-mosaic' === $name ? array_slice( $images['gallery'], 0, 6 ) : $images['gallery'];
			$changed                           = true;
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$blocks[ $i ]['innerBlocks'] = cobble_seed_fill_block_list( $block['innerBlocks'], $images, $changed, $stories );
		}
	}
	return $blocks;
}

/**
 * Put sample photos into every page that has an empty photo slot (hero, story, private dining, gallery), and give the
 * demo pages a featured image where the page title says what it is about.
 *
 * @param array<int, array<string, string>> $gallery Gallery entries from demo.json.
 * @param array<string, string>             $pages   Page slug => sample photo for its featured image.
 * @return int Number of pages changed.
 */
function cobble_seed_page_images( array $gallery, array $pages ) {
	$images  = cobble_seed_block_images( $gallery );
	$changed = 0;
	// Pages laid out for a different kind of house get matching photos (block name => sample photo).
	$by_page = array(
		'tavern' => array(
			'cobbleandcandle/hero'  => 'bar',
			'cobbleandcandle/story' => 'cellar',
		),
		'bnb'    => array(
			'cobbleandcandle/hero'  => 'room1',
			'cobbleandcandle/story' => 'room3',
		),
	);
	$posts   = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 100,
			'no_found_rows'  => true,
		)
	);
	foreach ( $posts as $post ) {
		// Only the pages the demo describes (by slug); another page of the site is never rewritten.
		if ( ! isset( $pages[ $post->post_name ] ) && ! isset( $by_page[ $post->post_name ] ) ) {
			continue;
		}
		$did = false;
		if ( false !== strpos( $post->post_content, 'wp:cobbleandcandle/' ) ) {
			$for = $images;
			foreach ( $by_page[ $post->post_name ] ?? array() as $block_name => $slot ) {
				$for[ $block_name ] = cobble_seed_image( $slot );
			}
			$blocks = cobble_seed_fill_block_list( parse_blocks( $post->post_content ), $for, $did );
			if ( $did ) {
				wp_update_post(
					wp_slash(
						array(
							'ID'           => $post->ID,
							'post_content' => serialize_blocks( $blocks ),
						)
					)
				);
			}
		}
		if ( isset( $pages[ $post->post_name ] ) && ! has_post_thumbnail( $post->ID ) ) {
			cobble_seed_thumbnail( $post->ID, $pages[ $post->post_name ] );
			$did = true;
		}
		$changed += $did ? 1 : 0;
	}
	return $changed;
}

/**
 * A sample photo that the demo import added (0 when there is none, or it was deleted). The theme's home layout uses
 * this for its photos; a photo you choose in the Site Editor replaces it.
 *
 * @param string $slot Sample photo name, for example "hero".
 * @return int Attachment ID or 0.
 */
function cobble_sample_image_id( $slot ) {
	$map = (array) get_option( 'cobble_sample_ids', array() );
	$id  = (int) ( $map[ sanitize_key( $slot ) ] ?? 0 ); // The cast applies to the option first: with no photos imported yet there is no key.
	return $id && 'attachment' === get_post_type( $id ) ? $id : 0;
}

/**
 * The sample gallery photos the demo import added, in order.
 *
 * @param int $limit How many at most.
 * @return int[]
 */
function cobble_sample_gallery_ids( $limit = 12 ) {
	$ids = array_filter( array_map( 'intval', (array) get_option( 'cobble_sample_gallery', array() ) ), static fn( $id ) => 'attachment' === get_post_type( $id ) );
	return array_slice( array_values( $ids ), 0, max( 1, (int) $limit ) );
}
