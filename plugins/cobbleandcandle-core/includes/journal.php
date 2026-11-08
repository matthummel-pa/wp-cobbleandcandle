<?php
/**
 * The Journal: the business blog (WordPress posts). Categories and tags, a featured post, reading time, press and
 * diner write-up details (source, rating, pull quote), BlogPosting structured data and an optional "oldest first" sort.
 *
 * The posts are ordinary WordPress posts, so the block editor, scheduling, comments, RSS and revisions all work.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The categories a restaurant's journal starts with: slug => name.
 *
 * @return array<string, string>
 */
function cobble_journal_categories() {
	/**
	 * Categories the demo import (and the Journal page) suggest.
	 *
	 * @param array<string, string> $categories Slug => name.
	 */
	return (array) apply_filters(
		'cobble_journal_categories',
		array(
			'news'            => __( 'News', 'cobbleandcandle-core' ),
			'menu-seasons'    => __( 'Menu and seasons', 'cobbleandcandle-core' ),
			'behind-the-pass' => __( 'Behind the pass', 'cobbleandcandle-core' ),
			'events'          => __( 'Events', 'cobbleandcandle-core' ),
			'recipes'         => __( 'Recipes', 'cobbleandcandle-core' ),
			'press'           => __( 'In the press', 'cobbleandcandle-core' ),
			'diner-writeups'  => __( 'Diner write-ups', 'cobbleandcandle-core' ),
		)
	);
}

/**
 * Text from WordPress (titles, term names, excerpts) as plain characters: tags removed and entities such as &amp; turned back
 * into the character, so Blade's own escaping does not show them as code.
 *
 * @param string $text Text.
 * @return string
 */
function cobble_plain_text( $text ) {
	return trim( html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' ) );
}

/**
 * Minutes to read some content (about 220 words a minute), at least 1.
 *
 * @param string $content Post content.
 * @return int
 */
function cobble_journal_reading_time( $content ) {
	$words = str_word_count( wp_strip_all_tags( strip_shortcodes( (string) $content ) ) );
	return max( 1, (int) ceil( $words / 220 ) );
}

/**
 * One post as data for the journal's cards and article.
 *
 * @param int|\WP_Post $post Post or ID.
 * @return array<string, mixed>
 */
function cobble_journal_post( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'post' !== $post->post_type ) {
		return array();
	}
	$cats = array();
	foreach ( (array) get_the_category( $post->ID ) as $term ) {
		if ( 'uncategorized' !== $term->slug ) {
			$cats[] = array(
				'name' => cobble_plain_text( $term->name ),
				'slug' => $term->slug,
				'url'  => get_category_link( $term ),
			);
		}
	}
	$rating = (float) get_post_meta( $post->ID, 'cobble_press_rating', true );
	$locked = post_password_required( $post ); // A protected post shows no text from itself in lists or data.
	return array(
		'id'        => $post->ID,
		'title'     => cobble_plain_text( get_the_title( $post ) ),
		'url'       => get_permalink( $post ),
		'excerpt'   => $locked ? '' : cobble_plain_text( has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 28 ) ),
		'date'      => get_the_date( '', $post ),
		'iso'       => get_the_date( DATE_ATOM, $post ),
		'modified'  => get_the_modified_date( '', $post ),
		'edited'    => get_post_modified_time( 'U', true, $post ) - get_post_time( 'U', true, $post ) > DAY_IN_SECONDS,
		'image_id'  => (int) get_post_thumbnail_id( $post ),
		'cats'      => $cats,
		'read_min'  => cobble_journal_reading_time( $post->post_content ),
		'author'    => cobble_plain_text( get_the_author_meta( 'display_name', (int) $post->post_author ) ),
		'author_id' => (int) $post->post_author,
		'sticky'    => is_sticky( $post->ID ),
		'source'    => $locked ? '' : cobble_plain_text( get_post_meta( $post->ID, 'cobble_press_source', true ) ),
		'quote'     => $locked ? '' : cobble_plain_text( get_post_meta( $post->ID, 'cobble_press_quote', true ) ),
		'rating'    => max( 0, min( 5, $rating ) ),
		'link'      => $locked ? '' : (string) get_post_meta( $post->ID, 'cobble_press_url', true ),
	);
}

/**
 * Latest posts as cards.
 *
 * @param int    $limit    How many.
 * @param string $category Category slug to limit to (empty = all).
 * @param int    $exclude  A post ID to leave out.
 * @return array<int, array<string, mixed>>
 */
function cobble_journal_posts( $limit = 3, $category = '', $exclude = 0 ) {
	$args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'has_password'        => false,
		'posts_per_page'      => max( 1, (int) $limit ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( '' !== $category ) {
		$args['category_name'] = $category;
	}
	if ( $exclude ) {
		$args['post__not_in'] = array( (int) $exclude );
	}
	return array_values( array_filter( array_map( 'cobble_journal_post', get_posts( $args ) ) ) );
}

/**
 * "Oldest first" on the journal: ?sort=oldest on the posts page and archives.
 *
 * @param WP_Query $query Query.
 */
function cobble_journal_sort( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! ( $query->is_home() || $query->is_category() || $query->is_tag() || $query->is_author() || $query->is_date() || $query->is_search() ) ) {
		return;
	}
	// The site's search page is the Journal's, so it searches posts (the page lists and counts posts only).
	if ( $query->is_search() ) {
		$query->set( 'post_type', 'post' );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only sort choice in the address.
	if ( isset( $_GET['sort'] ) && 'oldest' === sanitize_key( wp_unslash( $_GET['sort'] ) ) ) {
		$query->set( 'order', 'ASC' );
		$query->set( 'ignore_sticky_posts', true );
	}
}
add_action( 'pre_get_posts', 'cobble_journal_sort' );

/**
 * Give the h2 and h3 headings of rendered post content anchor ids and list them for a table of contents.
 *
 * @param string $html Rendered post content.
 * @return array{0: string, 1: array<int, array{id: string, text: string, level: int}>} The content with ids, and the headings.
 */
function cobble_journal_toc( $html ) {
	$toc  = array();
	$used = array();
	$html = (string) preg_replace_callback(
		'#<h([23])([^>]*)>(.*?)</h\1>#is',
		static function ( $m ) use ( &$toc, &$used ) {
			$text = cobble_plain_text( $m[3] );
			if ( '' === $text ) {
				return $m[0];
			}
			$attrs = $m[2];
			if ( preg_match( '/\sid=("|\')([^"\']+)\1/i', $attrs, $found ) ) {
				$id = $found[2];
			} else {
				$base = sanitize_title( $text );
				$base = '' !== $base ? $base : 'section';
				$id   = $base;
				$n    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n++;
				}
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}
			$used[ $id ] = true;
			$toc[]       = array(
				'id'    => $id,
				'text'  => $text,
				'level' => (int) $m[1],
			);
			return '<h' . $m[1] . $attrs . '>' . $m[3] . '</h' . $m[1] . '>';
		},
		(string) $html
	);
	return array( $html, $toc );
}

/**
 * The search title and description an owner typed for a post (empty when none).
 *
 * @param int    $post_id Post ID.
 * @param string $which   title | description.
 * @return string
 */
function cobble_journal_seo_text( $post_id, $which ) {
	return trim( (string) get_post_meta( $post_id, 'cobble_seo_' . $which, true ) );
}

/**
 * Use the owner's search title for a post (only when no SEO plugin runs, since those have their own).
 *
 * @param string $title Document title.
 * @return string
 */
function cobble_journal_document_title( $title ) {
	if ( is_singular( 'post' ) && ! post_password_required() && function_exists( 'cobble_seo_plugin_active' ) && ! cobble_seo_plugin_active() ) {
		$custom = cobble_journal_seo_text( get_queried_object_id(), 'title' );
		if ( '' !== $custom ) {
			return $custom . ' – ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		}
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'cobble_journal_document_title' );

/**
 * Article tags for sharing and search (published and updated time, section, tags, author) and a few more
 * Open Graph and Twitter details for a post. Skipped when an SEO plugin runs.
 */
function cobble_journal_article_meta() {
	if ( is_admin() || is_feed() || ! is_singular( 'post' ) || post_password_required() || ( function_exists( 'cobble_seo_plugin_active' ) && cobble_seo_plugin_active() ) ) {
		return;
	}
	$post = cobble_journal_post( get_queried_object_id() );
	if ( ! $post ) {
		return;
	}
	$meta = array(
		'article:published_time' => $post['iso'],
		'article:modified_time'  => get_the_modified_date( DATE_ATOM, $post['id'] ),
		'article:author'         => get_author_posts_url( $post['author_id'] ),
	);
	if ( $post['cats'] ) {
		$meta['article:section'] = $post['cats'][0]['name'];
	}
	foreach ( $meta as $property => $content ) {
		printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
	}
	foreach ( (array) get_the_tags( $post['id'] ) as $tag ) {
		if ( $tag instanceof WP_Term ) {
			printf( '<meta property="article:tag" content="%s">' . "\n", esc_attr( cobble_plain_text( $tag->name ) ) );
		}
	}
	if ( $post['image_id'] ) {
		$image = wp_get_attachment_image_src( $post['image_id'], 'large' );
		if ( $image ) {
			printf( '<meta property="og:image:width" content="%d">' . "\n" . '<meta property="og:image:height" content="%d">' . "\n", (int) $image[1], (int) $image[2] );
			printf( '<meta property="og:image:alt" content="%s">' . "\n", esc_attr( cobble_plain_text( get_post_meta( $post['image_id'], '_wp_attachment_image_alt', true ) ) ?: $post['title'] ) );
		}
	}
	printf( '<meta name="twitter:title" content="%s">' . "\n", esc_attr( $post['title'] ) );
	printf( '<meta name="twitter:description" content="%s">' . "\n", esc_attr( function_exists( 'cobble_meta_description' ) ? cobble_meta_description() : $post['excerpt'] ) );
}
add_action( 'wp_head', 'cobble_journal_article_meta', 6 );

/**
 * BlogPosting structured data for one post.
 *
 * @param int $post_id Post ID.
 * @return array<string, mixed>
 */
function cobble_schema_post( $post_id ) {
	$post = cobble_journal_post( $post_id );
	if ( ! $post ) {
		return array();
	}
	$object = get_post( $post_id );
	$images = array();
	if ( $post['image_id'] && ! post_password_required( $object ) ) {
		foreach ( array( 'full', 'large' ) as $size ) {
			$url = wp_get_attachment_image_url( $post['image_id'], $size );
			if ( $url ) {
				$images[] = $url;
			}
		}
	}
	$tags = array();
	foreach ( (array) get_the_tags( $post_id ) as $tag ) {
		if ( $tag instanceof WP_Term ) {
			$tags[] = cobble_plain_text( $tag->name );
		}
	}
	$custom = cobble_journal_seo_text( $post_id, 'description' );
	$node   = array(
		'@type'            => 'BlogPosting',
		'@id'              => $post['url'] . '#article',
		'headline'         => mb_substr( wp_strip_all_tags( $post['title'] ), 0, 110 ),
		'url'              => $post['url'],
		'datePublished'    => $post['iso'],
		'dateModified'     => get_the_modified_date( DATE_ATOM, $post_id ),
		'description'      => wp_strip_all_tags( '' !== $custom ? $custom : $post['excerpt'] ),
		'inLanguage'       => get_bloginfo( 'language' ),
		'wordCount'        => str_word_count( wp_strip_all_tags( strip_shortcodes( (string) $object->post_content ) ) ),
		'timeRequired'     => 'PT' . (int) $post['read_min'] . 'M',
		'isPartOf'         => array( '@id' => home_url( '/#website' ) ),
		'publisher'        => array( '@id' => home_url( '/#organization' ) ),
		'author'           => array(
			'@type' => 'Person',
			'name'  => $post['author'],
			'url'   => get_author_posts_url( $post['author_id'] ),
		),
		'mainEntityOfPage' => array(
			'@type' => 'WebPage',
			'@id'   => $post['url'],
		),
	);
	if ( post_password_required( $object ) ) {
		unset( $node['description'], $node['wordCount'], $node['timeRequired'] );
	}
	if ( $images ) {
		$node['image'] = $images;
	}
	if ( $post['cats'] ) {
		$node['articleSection'] = $post['cats'][0]['name'];
	}
	if ( $tags ) {
		$node['keywords'] = implode( ', ', $tags );
	}
	return $node;
}
