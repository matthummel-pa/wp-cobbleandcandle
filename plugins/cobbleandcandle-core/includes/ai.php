<?php
/**
 * AI search and assistants.
 *
 * Three things, all read-only and all built from the same live data as the menu page and the search listing:
 *
 *  1. /llms.txt and /llms-full.txt: a plain-text summary of the venue (places, hours, menus, rooms, events) for AI
 *     search and assistants, rebuilt when content changes. /llms-menu.txt, /llms-rooms.txt and /llms-events.txt
 *     carry one subject each.
 *  2. A robots.txt policy for the published AI crawlers: allow all of them, allow only the ones that fetch pages to answer a
 *     question (not the ones that collect training data), or leave robots.txt alone.
 *  3. WordPress Abilities (WordPress 6.9 and newer): hours, menu, events, rooms and room availability as tools an AI
 *     assistant can call, for example through the MCP Adapter plugin. Nothing in this file can book, change or delete
 *     anything; the search and request tools are added by src/MCP.
 *
 * The switches live under Settings → Theme Settings → Brand → AI search & assistants. Everything is on by default; none of it
 * sends data anywhere, it only answers requests.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether an on/off AI setting is on (it is, unless the owner turned it off).
 *
 * @param string $key ai_llms | ai_abilities.
 * @return bool
 */
function cobble_ai_enabled( $key ) {
	return cobble_is_pro() && 'off' !== cobble_setting( $key, 'on' );
}

/**
 * The crawler policy: allow | search | off.
 *
 * @return string
 */
function cobble_ai_crawler_policy() {
	if ( ! cobble_is_pro() ) {
		return 'off';
	}

	$policy = cobble_setting( 'ai_crawlers', 'allow' );
	return in_array( $policy, array( 'allow', 'search', 'off' ), true ) ? $policy : 'allow';
}

/**
 * The AI crawlers the robots.txt policy names, by what they do. These are the user-agent names the companies publish;
 * filter `cobble_ai_bots` to add or remove one without waiting for a plugin update.
 *
 * - search: fetch a page to answer a question or show a result (they carry a visitor's request).
 * - training: collect pages to train or ground models in bulk.
 *
 * @return array{search: array<int, string>, training: array<int, string>}
 */
function cobble_ai_bots() {
	$bots = array(
		'search'   => array( 'OAI-SearchBot', 'ChatGPT-User', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User' ),
		'training' => array( 'GPTBot', 'ClaudeBot', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'meta-externalagent', 'Bytespider' ),
	);
	/**
	 * The AI crawlers named in robots.txt.
	 *
	 * @param array{search: array<int, string>, training: array<int, string>} $bots User-agent names.
	 */
	$bots = (array) apply_filters( 'cobble_ai_bots', $bots );
	return array(
		'search'   => array_values( array_filter( array_map( 'cobble_ai_agent_name', (array) ( $bots['search'] ?? array() ) ) ) ),
		'training' => array_values( array_filter( array_map( 'cobble_ai_agent_name', (array) ( $bots['training'] ?? array() ) ) ) ),
	);
}

/**
 * A user-agent token with anything that could break a robots.txt line removed.
 *
 * @param mixed $name Name.
 * @return string
 */
function cobble_ai_agent_name( $name ) {
	return is_scalar( $name ) ? (string) preg_replace( '/[^A-Za-z0-9._-]/', '', (string) $name ) : '';
}

/**
 * Append the AI crawler groups to robots.txt (WordPress's virtual file; a real robots.txt on the server wins and is left alone).
 *
 * A named group replaces the `*` group for that crawler, so every group repeats the admin rules.
 *
 * @param string $output Current robots.txt.
 * @param bool   $public Whether the site asks search engines to index it.
 * @return string
 */
function cobble_ai_robots_txt( $output, $public ) {
	$policy = cobble_ai_crawler_policy();
	if ( ! $public || 'off' === $policy ) {
		return $output;
	}
	$bots   = cobble_ai_bots();
	$groups = array();
	$agents = static function ( array $names ) {
		return implode( "\n", array_map( static fn( $name ) => 'User-agent: ' . $name, $names ) );
	};
	$allow  = "Disallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nAllow: /";
	$block  = 'Disallow: /';
	if ( $bots['search'] ) {
		$groups[] = $agents( $bots['search'] ) . "\n" . $allow;
	}
	if ( $bots['training'] ) {
		$groups[] = $agents( $bots['training'] ) . "\n" . ( 'allow' === $policy ? $allow : $block );
	}
	if ( ! $groups ) {
		return $output;
	}
	return rtrim( (string) $output ) . "\n\n# AI search and assistants (Cobble & Candle: Theme Settings → Brand)\n" . implode( "\n\n", $groups ) . "\n";
}
add_filter( 'robots_txt', 'cobble_ai_robots_txt', 20, 2 );

/**
 * Plain text for llms.txt and the assistant tools: tags stripped, entities decoded, whitespace collapsed.
 *
 * @param mixed $text Text.
 * @return string
 */
function cobble_ai_line( $text ) {
	if ( ! is_scalar( $text ) ) {
		return '';
	}
	$text = wp_strip_all_tags( html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' ) );
	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * A Markdown link.
 *
 * @param string $label Link text.
 * @param string $url   Address.
 * @return string
 */
function cobble_ai_link( $label, $url ) {
	$label = str_replace( array( '[', ']' ), array( '(', ')' ), cobble_ai_line( $label ) );
	return '' === $url ? $label : '[' . $label . '](' . esc_url_raw( $url ) . ')';
}

/**
 * A dish's or room's price as text: a plain number gets the currency symbol, anything else (“Market price”) stays as written.
 *
 * @param mixed $price Price.
 * @return string
 */
function cobble_ai_price( $price ) {
	$price = cobble_ai_line( $price );
	return is_numeric( $price ) ? cobble_ai_line( cobble_money( (float) $price ) ) : $price;
}

/**
 * Whether a post may be quoted to a machine: password-protected content is for invited guests only.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function cobble_ai_is_open( $post_id ) {
	return '' === (string) get_post_field( 'post_password', (int) $post_id );
}

/**
 * Every published location, ready to read.
 *
 * @return array<int, array<string, mixed>>
 */
function cobble_ai_venues() {
	$out = array();
	foreach ( cobble_get_locations() as $post ) {
		$l = cobble_ai_is_open( $post->ID ) ? cobble_location( $post ) : array();
		if ( ! $l ) {
			continue;
		}
		$full  = \CobbleAndCandle\Core\Data\Offerings::location( $post );
		$hours = array();
		foreach ( $l['hours'] as list( $days, $time ) ) {
			$hours[] = array(
				'days'  => cobble_ai_line( $days ),
				'hours' => cobble_ai_line( $time ),
			);
		}
		$order = array();
		foreach ( (array) $l['order_links'] as $link ) {
			$order[] = array(
				'service' => cobble_ai_line( $link['label'] ?? '' ),
				'url'     => (string) ( $link['url'] ?? '' ),
			);
		}
		$out[] = array(
			'slug'          => (string) $l['slug'],
			'name'          => cobble_ai_line( $l['name'] ),
			'url'           => (string) $l['url'],
			'address'       => cobble_ai_line( $l['address'] ),
			'phone'         => cobble_ai_line( $l['phone'] ),
			'email'         => cobble_ai_line( $l['email'] ),
			'map_url'       => (string) $l['map_url'],
			'hours'         => $hours,
			'holidays'      => $full['holidays'] ?? array(),
			'open_now'      => cobble_ai_line( $l['status']['text'] ?? '' ),
			'today'         => cobble_ai_line( $l['today'] ),
			'reservations'  => array(
				'mode' => (string) $l['booking_mode'],
				'url'  => cobble_is_web_link( (string) $l['booking_url'] ) ? (string) $l['booking_url'] : '',
			),
			'order'         => $order,
			'payments'      => array_values( array_map( 'cobble_ai_line', (array) $l['payments'] ) ),
			'payments_note' => cobble_ai_line( $l['payments_note'] ),
		);
	}
	return $out;
}

/**
 * Upcoming events, ready to read.
 *
 * @param int $limit Max events.
 * @return array<int, array<string, mixed>>
 */
function cobble_ai_events( $limit = 20 ) {
	$out = array();
	foreach ( cobble_upcoming_events( max( 1, min( 50, (int) $limit ) ) ) as $event ) {
		if ( 'cancelled' === $event['status'] || ! cobble_ai_is_open( $event['id'] ) ) {
			continue;
		}
		$out[] = array(
			'title'        => cobble_ai_line( $event['title'] ),
			'status'       => (string) $event['status'],
			'url'          => (string) $event['url'],
			'starts'       => (string) $event['iso'],
			'when'         => cobble_ai_line( $event['when'] ),
			'location'     => $event['location_id'] && ! cobble_ai_is_public( $event['location_id'] ) ? '' : cobble_ai_line( $event['location'] ),
			'summary'      => cobble_ai_line( $event['excerpt'] ),
			'price'        => cobble_ai_price( $event['price'] ),
			'availability' => cobble_ai_line( $event['availability'] ),
			'booking_url'  => cobble_is_web_link( (string) $event['booking_url'] ) ? (string) $event['booking_url'] : '',
		);
	}
	return $out;
}

/**
 * Published rooms, ready to read.
 *
 * @return array<int, array<string, mixed>>
 */
function cobble_ai_rooms() {
	$out = array();
	foreach ( cobble_get_rooms() as $room ) {
		$out[] = array(
			'id'            => (int) $room['id'],
			'name'          => cobble_ai_line( $room['name'] ),
			'url'           => (string) $room['url'],
			'summary'       => cobble_ai_line( $room['excerpt'] ),
			'price_night'   => $room['price_night'] > 0 ? cobble_ai_price( $room['price_night'] ) : '',
			'price_weekend' => $room['price_weekend'] > 0 ? cobble_ai_price( $room['price_weekend'] ) : '',
			'min_nights'    => (int) $room['min_nights'],
			'max_guests'    => (int) $room['max_guests'],
			'beds'          => cobble_ai_line( $room['beds'] ),
			'amenities'     => array_values( array_map( 'cobble_ai_line', (array) $room['amenities'] ) ),
			'check_in'      => cobble_ai_line( $room['checkin'] ),
			'check_out'     => cobble_ai_line( $room['checkout'] ),
			'breakfast'     => cobble_ai_line( $room['breakfast'] ),
			'cancellation'  => cobble_ai_line( $room['cancellation'] ),
		);
	}
	return $out;
}

/**
 * May the public be told about this location? Published and not password-protected.
 *
 * @param int $post_id Location post ID.
 * @return bool
 */
function cobble_ai_is_public( $post_id ) {
	return 'publish' === get_post_status( $post_id ) && cobble_ai_is_open( $post_id );
}

/**
 * Is a dish kept from the public: protected itself, or served only at locations that are protected or unpublished?
 *
 * @param int $post_id Dish post ID.
 * @return bool
 */
function cobble_ai_dish_hidden( $post_id ) {
	if ( ! cobble_ai_is_open( $post_id ) ) {
		return true;
	}
	$places = array_filter( array_map( 'absint', (array) get_post_meta( $post_id, 'cobble_available_at', true ) ), 'get_post_status' );
	return $places && ! array_filter( $places, 'cobble_ai_is_public' );
}

/**
 * The menu feed's data with only what the public may see: no password-protected dishes or locations, and no dishes served
 * only at a protected or unpublished location.
 *
 * @param string $only Location slug, or '' for every location.
 * @return array<string, mixed>
 */
function cobble_ai_menu_data( $only = '' ) {
	$hidden = array();
	foreach ( cobble_get_locations() as $place ) {
		if ( ! cobble_ai_is_open( $place->ID ) ) {
			$hidden[] = (string) $place->post_name;
		}
	}
	$data  = cobble_menu_feed_data( $only );
	$menus = array();
	foreach ( in_array( $only, $hidden, true ) ? array() : $data['menus'] as $menu ) {
		$sections = array();
		foreach ( $menu['sections'] as $section ) {
			$items = array();
			foreach ( $section['items'] as $dish ) {
				if ( cobble_ai_dish_hidden( $dish['id'] ) ) {
					continue;
				}
				$dish['locations'] = array_values( array_diff( (array) $dish['locations'], $hidden ) );
				$items[]           = $dish;
			}
			if ( $items ) {
				$section['items'] = $items;
				$sections[]       = $section;
			}
		}
		if ( $sections ) {
			$menu['sections'] = $sections;
			$menus[]          = $menu;
		}
	}
	$data['menus']     = $menus;
	$data['locations'] = array_values( array_diff( (array) $data['locations'], $hidden ) );
	return $data;
}

/**
 * The menus, filtered: what one location serves, a diet tag, without an allergen, or one menu.
 *
 * @param array<string, string> $args location | diet | exclude_allergen | menu (all optional slugs/keys).
 * @return array<string, mixed> The menu feed's data (see includes/menu-feed.php), narrowed.
 */
function cobble_ai_menu( array $args = array() ) {
	$data     = cobble_ai_menu_data( sanitize_title( $args['location'] ?? '' ) );
	$asked    = cobble_ai_line( $args['diet'] ?? '' );
	$diet     = cobble_ai_diet_code( $asked );
	$allergen = sanitize_key( $args['exclude_allergen'] ?? '' );
	$menu     = sanitize_title( $args['menu'] ?? '' );
	$labels   = cobble_ai_diet_labels();
	$menus    = array();
	foreach ( $data['menus'] as $one ) {
		if ( '' !== $menu && $one['slug'] !== $menu ) {
			continue;
		}
		$sections = array();
		foreach ( $one['sections'] as $section ) {
			$items = array();
			foreach ( $section['items'] as $dish ) {
				// A diet nobody uses (or a typo) matches nothing, rather than quietly returning every dish.
				// A vegan dish is vegetarian too.
				$tags = (array) $dish['diet'];
				if ( in_array( 'vg', $tags, true ) ) {
					$tags[] = 'v';
				}
				if ( '' !== $asked && ( '' === $diet || ! in_array( $diet, $tags, true ) ) ) {
					continue;
				}
				if ( '' !== $allergen && in_array( $allergen, (array) $dish['allergens'], true ) ) {
					continue;
				}
				$dish['diet_codes'] = array_values( (array) $dish['diet'] );
				$dish['diet']       = array_values( array_map( static fn( $code ) => $labels[ $code ] ?? (string) $code, $dish['diet_codes'] ) );
				$items[]            = $dish;
			}
			if ( $items ) {
				$section['items'] = $items;
				$sections[]       = $section;
			}
		}
		if ( $sections ) {
			$one['sections'] = $sections;
			$menus[]         = $one;
		}
	}
	$data['menus'] = $menus;
	$data['diets'] = $labels;
	return $data;
}

/**
 * The note printed above the dish list wherever allergens or diet tags are shown by a machine.
 *
 * @return string
 */
function cobble_ai_allergen_note() {
	return __( 'Allergen and diet tags come from the kitchen’s own list and a missing tag is not a promise that a dish is free of it. Ask the venue before ordering if an allergy is serious.', 'cobbleandcandle-core' );
}

/**
 * Diet tags as the kitchen sets them: code => label. The codes are what a dish stores (the Dietary boxes in the dish form), so
 * this list has to match includes/fields.php; filter `cobble_ai_diet_labels` if a site adds its own.
 *
 * @return array<string, string>
 */
function cobble_ai_diet_labels() {
	return (array) apply_filters(
		'cobble_ai_diet_labels',
		array(
			'v'     => __( 'Vegetarian', 'cobbleandcandle-core' ),
			'vg'    => __( 'Vegan', 'cobbleandcandle-core' ),
			'gf'    => __( 'Gluten-free', 'cobbleandcandle-core' ),
			'spicy' => __( 'Spicy', 'cobbleandcandle-core' ),
		)
	);
}

/**
 * The diet code for what an assistant asked for: a code (vg), a label (Vegan) or a loose spelling (gluten free).
 *
 * @param string $wanted Request.
 * @return string Code, or '' when it is not a diet this menu uses.
 */
function cobble_ai_diet_code( $wanted ) {
	$loose = static fn( $text ) => (string) preg_replace( '/[^a-z]/', '', strtolower( cobble_ai_line( $text ) ) );
	$wants = $loose( $wanted );
	if ( '' === $wants ) {
		return '';
	}
	foreach ( cobble_ai_diet_labels() as $code => $label ) {
		if ( $wants === $loose( (string) $code ) || $wants === $loose( $label ) ) {
			return (string) $code;
		}
	}
	return '';
}

/**
 * The text files served: file name => which text.
 *
 * @return array<string, string>
 */
function cobble_ai_llms_files() {
	return array(
		'llms.txt'        => 'index',
		'llms-full.txt'   => 'full',
		'llms-menu.txt'   => 'menu',
		'llms-rooms.txt'  => 'rooms',
		'llms-events.txt' => 'events',
	);
}

/**
 * The title, the one-line summary and the time zone note every file starts with.
 *
 * @param array<int, array<string, mixed>> $venues Locations from cobble_ai_venues().
 * @param string                           $about  What a one-subject file covers, or ''.
 * @return array<int, string>
 */
function cobble_ai_llms_header( array $venues, $about = '' ) {
	$name    = cobble_ai_line( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
	$cuisine = cobble_ai_line( cobble_setting( 'cuisine' ) );
	$tagline = cobble_ai_line( cobble_setting( 'tagline', get_bloginfo( 'description' ) ) );
	$places  = array_values( array_filter( array_map( static fn( $v ) => $v['name'], $venues ) ) );

	$summary = array();
	if ( '' !== $tagline ) {
		$summary[] = rtrim( $tagline, '.' ) . '.';
	}
	if ( '' !== $cuisine ) {
		/* translators: %s: cuisine, e.g. "Modern British, Seafood" */
		$summary[] = sprintf( __( 'Cuisine: %s.', 'cobbleandcandle-core' ), $cuisine );
	}
	if ( $places ) {
		/* translators: %s: comma-separated place names */
		$summary[] = sprintf( __( 'Places: %s.', 'cobbleandcandle-core' ), implode( ', ', $places ) );
	}

	return array(
		'# ' . $name . ( '' !== $about ? ': ' . $about : '' ),
		'',
		'> ' . ( $summary ? implode( ' ', $summary ) : $name ),
		'',
		/* translators: 1: time zone, 2: date */
		sprintf( __( 'Opening hours and times are in the %1$s time zone. Generated from the live site on %2$s.', 'cobbleandcandle-core' ), wp_timezone_string(), wp_date( 'Y-m-d' ) ),
		'',
	);
}

/**
 * Locations with weekly and holiday hours, how to book and how to pay.
 *
 * @param array<int, array<string, mixed>> $venues Locations from cobble_ai_venues().
 * @return array<int, string>
 */
function cobble_ai_llms_venue_lines( array $venues ) {
	if ( ! $venues ) {
		return array();
	}
	$lines = array( '## ' . __( 'Locations and opening hours', 'cobbleandcandle-core' ), '' );
	foreach ( $venues as $v ) {
		$lines[] = '### ' . cobble_ai_link( $v['name'], $v['url'] );
		if ( '' !== $v['address'] ) {
			$lines[] = '- ' . __( 'Address', 'cobbleandcandle-core' ) . ': ' . $v['address'];
		}
		if ( '' !== $v['phone'] ) {
			$lines[] = '- ' . __( 'Phone', 'cobbleandcandle-core' ) . ': ' . $v['phone'];
		}
		if ( '' !== $v['email'] ) {
			$lines[] = '- ' . __( 'Email', 'cobbleandcandle-core' ) . ': ' . $v['email'];
		}
		if ( $v['hours'] ) {
			$lines[] = '- ' . __( 'Hours', 'cobbleandcandle-core' ) . ': ' . implode( '; ', array_map( static fn( $h ) => $h['days'] . ' ' . $h['hours'], $v['hours'] ) );
		}
		if ( $v['holidays'] ) {
			$lines[] = '- ' . __( 'Holiday and special hours (these override the weekly hours)', 'cobbleandcandle-core' ) . ':';
			foreach ( $v['holidays'] as $day ) {
				$lines[] = '  - ' . cobble_ai_line( $day['date'] ) . ( '' !== $day['label'] ? ' (' . cobble_ai_line( $day['label'] ) . ')' : '' ) . ': ' . cobble_ai_line( $day['hours'] );
			}
		}
		if ( '' !== $v['reservations']['url'] ) {
			$lines[] = '- ' . __( 'Reserve a table', 'cobbleandcandle-core' ) . ': ' . $v['reservations']['url'];
		} elseif ( 'native' === $v['reservations']['mode'] ) {
			$lines[] = '- ' . __( 'Reserve a table', 'cobbleandcandle-core' ) . ': ' . cobble_ai_link( __( 'request form on the location page', 'cobbleandcandle-core' ), $v['url'] );
		} elseif ( 'call' === $v['reservations']['mode'] ) {
			$lines[] = '- ' . __( 'Reserve a table', 'cobbleandcandle-core' ) . ': ' . __( 'by phone only', 'cobbleandcandle-core' );
		}
		foreach ( $v['order'] as $link ) {
			$lines[] = '- ' . $link['service'] . ': ' . $link['url']; // The label already reads "Order on Toast" or "Order online".
		}
		if ( $v['payments'] ) {
			$lines[] = '- ' . __( 'Payments accepted', 'cobbleandcandle-core' ) . ': ' . implode( ', ', $v['payments'] ) . ( '' !== $v['payments_note'] ? ' (' . $v['payments_note'] . ')' : '' );
		}
		$lines[] = '';
	}
	return $lines;
}

/**
 * The menus; in full, every dish.
 *
 * @param array<int, array<string, mixed>> $venues Locations, to name where a dish is served.
 * @param bool                             $full   Whether to list the dishes.
 * @return array<int, string>
 */
function cobble_ai_llms_menu_lines( array $venues, $full ) {
	$feed = cobble_ai_menu_data();
	if ( ! $feed['menus'] ) {
		return array();
	}
	$places = array_column( $venues, 'name', 'slug' );
	$page   = function_exists( 'cobble_menu_page_id' ) ? (int) cobble_menu_page_id() : 0;
	$lines  = array( '## ' . __( 'Menus', 'cobbleandcandle-core' ), '', cobble_ai_allergen_note(), '' );
	foreach ( $feed['menus'] as $menu ) {
		$count = 0;
		foreach ( $menu['sections'] as $section ) {
			$count += count( $section['items'] );
		}
		/* translators: %d: number of dishes */
		$detail  = sprintf( _n( '%d dish', '%d dishes', $count, 'cobbleandcandle-core' ), $count );
		$detail .= '' !== $menu['served'] ? ', ' . cobble_ai_line( $menu['served'] ) : '';
		$detail .= '' !== $menu['intro'] ? '. ' . cobble_ai_line( $menu['intro'] ) : '';
		$lines[] = '- ' . cobble_ai_link( $menu['name'], $page ? get_permalink( $page ) : '' ) . ': ' . $detail;
		if ( ! $full ) {
			continue;
		}
		foreach ( $menu['sections'] as $section ) {
			$lines[] = '  - ' . cobble_ai_line( $section['name'] );
			foreach ( $section['items'] as $dish ) {
				$bits = array();
				if ( '' !== $dish['price'] ) {
					$bits[] = cobble_ai_price( $dish['price'] );
				}
				foreach ( $dish['sizes'] as $size ) {
					$bits[] = cobble_ai_line( $size['label'] ) . ' ' . cobble_ai_price( $size['price'] );
				}
				if ( $dish['diet'] ) {
					$bits[] = implode( ', ', array_map( static fn( $code ) => cobble_ai_line( cobble_ai_diet_labels()[ $code ] ?? $code ), $dish['diet'] ) );
				}
				if ( $dish['allergens'] ) {
					/* translators: %s: comma-separated allergens */
					$bits[] = sprintf( __( 'contains %s', 'cobbleandcandle-core' ), implode( ', ', array_map( static fn( $key ) => $feed['allergens'][ $key ] ?? $key, $dish['allergens'] ) ) );
				} else {
					// Said out loud so that a reader never takes silence for "free of allergens".
					$bits[] = __( 'allergens not recorded', 'cobbleandcandle-core' );
				}
				$only = array_values( array_intersect_key( $places, array_flip( (array) $dish['locations'] ) ) );
				if ( $only ) {
					/* translators: %s: comma-separated place names */
					$bits[] = sprintf( __( 'only at %s', 'cobbleandcandle-core' ), implode( ', ', $only ) );
				}
				if ( $dish['sold_out'] ) {
					$bits[] = __( 'sold out today', 'cobbleandcandle-core' );
				}
				$lines[] = '    - ' . cobble_ai_line( $dish['name'] ) . ' (' . implode( '; ', $bits ) . ')' . ( '' !== $dish['description'] ? ': ' . cobble_ai_line( $dish['description'] ) : '' );
			}
		}
	}
	$lines[] = '';
	return $lines;
}

/**
 * The rooms; in full, with beds, times, policies and amenities.
 *
 * @param bool $full Full detail.
 * @return array<int, string>
 */
function cobble_ai_llms_room_lines( $full ) {
	$rooms = cobble_ai_rooms();
	if ( ! $rooms ) {
		return array();
	}
	$lines = array( '## ' . __( 'Rooms', 'cobbleandcandle-core' ), '' );
	if ( $full ) {
		$lines[] = __( 'Stays are requested on each room page and confirmed by the venue. Which nights are free is not listed here.', 'cobbleandcandle-core' );
		$lines[] = '';
	}
	foreach ( $rooms as $room ) {
		$bits = array();
		/* translators: %d: number of guests */
		$bits[] = sprintf( _n( 'sleeps %d', 'sleeps %d', $room['max_guests'], 'cobbleandcandle-core' ), $room['max_guests'] );
		if ( '' !== $room['price_night'] ) {
			/* translators: %s: price per night */
			$bits[] = sprintf( __( 'from %s a night', 'cobbleandcandle-core' ), $room['price_night'] );
		}
		if ( '' !== $room['price_weekend'] && $room['price_weekend'] !== $room['price_night'] ) {
			/* translators: %s: price per night */
			$bits[] = sprintf( __( '%s on Friday and Saturday nights', 'cobbleandcandle-core' ), $room['price_weekend'] );
		}
		/* translators: %d: minimum number of nights */
		$bits[] = sprintf( _n( 'minimum %d night', 'minimum %d nights', $room['min_nights'], 'cobbleandcandle-core' ), $room['min_nights'] );
		if ( $full ) {
			if ( '' !== $room['check_in'] ) {
				/* translators: %s: time */
				$bits[] = sprintf( __( 'check-in %s', 'cobbleandcandle-core' ), $room['check_in'] );
			}
			if ( '' !== $room['check_out'] ) {
				/* translators: %s: time */
				$bits[] = sprintf( __( 'check-out %s', 'cobbleandcandle-core' ), $room['check_out'] );
			}
			foreach ( array( 'beds', 'breakfast', 'cancellation' ) as $key ) {
				if ( '' !== $room[ $key ] ) {
					$bits[] = $room[ $key ];
				}
			}
			if ( $room['amenities'] ) {
				$bits[] = implode( ', ', $room['amenities'] );
			}
		}
		$lines[] = '- ' . cobble_ai_link( $room['name'], $room['url'] ) . ': ' . implode( '; ', $bits ) . ( $full && '' !== $room['summary'] ? '. ' . $room['summary'] : '' );
	}
	$lines[] = '';
	return $lines;
}

/**
 * Upcoming events; in full, with their summaries.
 *
 * @param bool $full Full detail.
 * @return array<int, string>
 */
function cobble_ai_llms_event_lines( $full ) {
	$events = cobble_ai_events( 20 );
	if ( ! $events ) {
		return array();
	}
	$lines = array( '## ' . __( 'Upcoming events', 'cobbleandcandle-core' ), '' );
	foreach ( $events as $event ) {
		$bits    = array_filter( array( 'postponed' === $event['status'] ? __( 'postponed', 'cobbleandcandle-core' ) : '', $event['when'], $event['location'], $event['price'], $event['availability'] ) );
		$lines[] = '- ' . cobble_ai_link( $event['title'], $event['url'] ) . ( $bits ? ': ' . implode( ', ', $bits ) : '' ) . ( $full && '' !== $event['summary'] ? '. ' . $event['summary'] : '' );
	}
	$lines[] = '';
	return $lines;
}

/**
 * The latest journal posts.
 *
 * @return array<int, string>
 */
function cobble_ai_llms_journal_lines() {
	$journal = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 5,
			'has_password'   => false,
			'no_found_rows'  => true,
		)
	);
	if ( ! $journal ) {
		return array();
	}
	$lines = array( '## ' . __( 'Journal', 'cobbleandcandle-core' ), '' );
	foreach ( $journal as $post ) {
		$lines[] = '- ' . cobble_ai_link( cobble_plain_title( $post ), (string) get_permalink( $post ) ) . ': ' . wp_date( 'Y-m-d', get_post_timestamp( $post ) );
	}
	$lines[] = '';
	return $lines;
}

/**
 * Where else the same facts are: the JSON endpoints, the other text files and, when the owner allows them, the request tools.
 *
 * @param bool               $full      True in llms-full.txt, which does not point at the other text files.
 * @param array<int, string> $subjects  One-subject files that have something to list.
 * @param bool               $has_rooms Whether there are rooms.
 * @return array<int, string>
 */
function cobble_ai_llms_data_lines( $full, array $subjects, $has_rooms ) {
	$lines = array( '## ' . __( 'Data for apps and assistants', 'cobbleandcandle-core' ), '' );
	if ( ! $full ) {
		$about = array(
			'llms-menu.txt'   => __( 'The menu on its own, every dish', 'cobbleandcandle-core' ),
			'llms-rooms.txt'  => __( 'Rooms on their own, in full', 'cobbleandcandle-core' ),
			'llms-events.txt' => __( 'Upcoming events on their own, in full', 'cobbleandcandle-core' ),
		);
		$lines[] = '- ' . cobble_ai_link( __( 'The same, with every dish, room and event in full', 'cobbleandcandle-core' ), home_url( '/llms-full.txt' ) );
		foreach ( $subjects as $file ) {
			$lines[] = '- ' . cobble_ai_link( $about[ $file ], home_url( '/' . $file ) );
		}
	}
	$lines[] = '- ' . __( 'Menus as JSON (prices, diet tags, allergens, sold out today)', 'cobbleandcandle-core' ) . ': ' . rest_url( 'cobbleandcandle/v1/menus' );
	if ( $has_rooms ) {
		$lines[] = '- ' . __( 'Room availability as JSON (full nights and prices; add ?from=YYYY-MM-DD&to=YYYY-MM-DD)', 'cobbleandcandle-core' ) . ': ' . rest_url( 'cobbleandcandle/v1/rooms/{room_id}/availability' );
	}
	if ( function_exists( 'wp_register_ability' ) && cobble_ai_enabled( 'ai_abilities' ) && \CobbleAndCandle\Core\AI\Settings::mcpWritesEnabled() ) {
		$lines[] = '- ' . __( 'Assistants connected through the WordPress MCP Adapter can send table and room requests with the tools cobble-candle/request-table and cobble-candle/request-room. The venue confirms each request.', 'cobbleandcandle-core' );
	}
	$lines[] = '';
	return $lines;
}

/**
 * Build one text.
 *
 * The format follows https://llmstxt.org: a title, a one-line summary, then sections of links. It reads the same live data as the
 * site and carries nothing that is not public.
 *
 * @param string $which index (llms.txt) | full | menu | rooms | events | concierge (the full facts with the menu last).
 * @return string Markdown; '' when a one-subject file has nothing to list.
 */
function cobble_ai_build_llms( $which = 'index' ) {
	$venues = cobble_ai_venues();

	if ( 'menu' === $which || 'rooms' === $which || 'events' === $which ) {
		if ( 'menu' === $which ) {
			$about = __( 'Menu', 'cobbleandcandle-core' );
			$body  = cobble_ai_llms_menu_lines( $venues, true );
		} elseif ( 'rooms' === $which ) {
			$about = __( 'Rooms', 'cobbleandcandle-core' );
			$body  = cobble_ai_llms_room_lines( true );
		} else {
			$about = __( 'Events', 'cobbleandcandle-core' );
			$body  = cobble_ai_llms_event_lines( true );
		}
		return $body ? implode( "\n", array_merge( cobble_ai_llms_header( $venues, $about ), $body ) ) : '';
	}

	$full   = 'index' !== $which;
	$menu   = cobble_ai_llms_menu_lines( $venues, $full );
	$rooms  = cobble_ai_llms_room_lines( $full );
	$events = cobble_ai_llms_event_lines( $full );
	$lines  = array_merge( cobble_ai_llms_header( $venues ), cobble_ai_llms_venue_lines( $venues ) );

	if ( 'concierge' === $which ) {
		// The menu goes last: when the facts have to be cut to fit a prompt, dishes are lost before rooms and events.
		$lines = array_merge( $lines, $rooms, $events, cobble_ai_llms_journal_lines(), $menu );
	} else {
		$subjects = array_keys(
			array_filter(
				array(
					'llms-menu.txt'   => (bool) $menu,
					'llms-rooms.txt'  => (bool) $rooms,
					'llms-events.txt' => (bool) $events,
				)
			)
		);
		$lines    = array_merge( $lines, $menu, $rooms, $events, cobble_ai_llms_journal_lines(), cobble_ai_llms_data_lines( $full, $subjects, (bool) $rooms ) );
	}

	/**
	 * The finished llms.txt / llms-full.txt, for adding a section of your own (a policy note, a dress code, a press kit link).
	 *
	 * @param string $text Markdown.
	 * @param bool   $full True for llms-full.txt (and the guest chat's facts, which are built the same way).
	 */
	return (string) apply_filters( 'cobble_llms_txt', implode( "\n", $lines ), $full );
}

/**
 * The cache name of a text.
 *
 * @param string $which As for cobble_ai_build_llms().
 * @return string
 */
function cobble_ai_llms_key( $which ) {
	return 'index' === $which ? 'cobble_llms' : 'cobble_llms_' . $which;
}

/**
 * Cached text (an hour, and cleared whenever content or settings change).
 *
 * @param string $which As for cobble_ai_build_llms().
 * @return string
 */
function cobble_ai_llms( $which = 'index' ) {
	$key  = cobble_ai_llms_key( $which );
	$text = get_transient( $key );
	if ( ! is_string( $text ) ) {
		// These are public texts in the site's language, even when the person whose visit rebuilds them uses another.
		$switched = switch_to_locale( get_locale() );
		$text     = cobble_ai_build_llms( $which );
		if ( $switched ) {
			restore_previous_locale();
		}
		set_transient( $key, $text, HOUR_IN_SECONDS );
	}
	return $text;
}

/**
 * Forget every cached text.
 */
function cobble_ai_flush() {
	foreach ( array( 'index', 'full', 'menu', 'rooms', 'events', 'concierge' ) as $which ) {
		delete_transient( cobble_ai_llms_key( $which ) );
	}
}
add_action( 'save_post', 'cobble_ai_flush' );
add_action( 'deleted_post', 'cobble_ai_flush' );
add_action( 'created_term', 'cobble_ai_flush' );
add_action( 'edited_term', 'cobble_ai_flush' );
add_action( 'delete_term', 'cobble_ai_flush' );
foreach ( array( 'cobbleandcandle_brand', 'cobble_ai', 'blogname', 'blogdescription', 'blog_public', 'timezone_string', 'gmt_offset', 'home', 'permalink_structure', 'WPLANG' ) as $cobble_ai_option ) {
	add_action( 'add_option_' . $cobble_ai_option, 'cobble_ai_flush' );
	add_action( 'update_option_' . $cobble_ai_option, 'cobble_ai_flush' );
}
unset( $cobble_ai_option );

/**
 * Forget the texts once, at the end of the request: one save can touch many fields.
 */
function cobble_ai_flush_later() {
	add_action( 'shutdown', 'cobble_ai_flush' );
}
add_action( 'set_object_terms', 'cobble_ai_flush_later' );

/**
 * This plugin's own fields changed (the block editor, the importer and the sold-out switch write them after, or without,
 * saving the post).
 *
 * @param mixed  $meta_id   Meta ID or IDs.
 * @param int    $object_id Post or term ID.
 * @param string $meta_key  Meta key.
 */
function cobble_ai_flush_on_meta( $meta_id, $object_id, $meta_key ) {
	if ( 0 === strpos( (string) $meta_key, 'cobble_' ) ) {
		cobble_ai_flush_later();
	}
}
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta', 'added_term_meta', 'updated_term_meta', 'deleted_term_meta' ) as $cobble_ai_hook ) {
	add_action( $cobble_ai_hook, 'cobble_ai_flush_on_meta', 10, 3 );
}
unset( $cobble_ai_hook );

/**
 * Answer /llms.txt and the files beside it. A real file with that name on the server is served by the web server before
 * WordPress runs, so an owner who wants to write their own only has to upload one.
 *
 * @param \WP $wp WordPress environment.
 */
function cobble_ai_serve_llms( $wp ) {
	if ( ! cobble_ai_enabled( 'ai_llms' ) || ! get_option( 'blog_public' ) ) {
		return;
	}
	$files = cobble_ai_llms_files();
	$path  = trim( (string) ( $wp->request ?? '' ), '/' );
	if ( ! isset( $files[ $path ] ) ) {
		// Plain permalinks leave $wp->request empty: read the path from the request line instead.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only compared with fixed names, never printed.
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = trim( '/' !== $home && 0 === strpos( $uri, $home ) ? substr( $uri, strlen( $home ) ) : $uri, '/' );
		if ( ! isset( $files[ $path ] ) ) {
			return;
		}
	}
	$text = cobble_ai_llms( $files[ $path ] );
	if ( '' === $text ) {
		return; // Nothing to list: WordPress answers 404.
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'get';
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Cache-Control: public, max-age=3600' );
	if ( 'head' !== $method ) {
		echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text; every value went through cobble_ai_line() (tags stripped).
	}
	exit;
}
add_action( 'parse_request', 'cobble_ai_serve_llms' );

/* ------------------------------------------------------------------------------------------------------------------
 * Assistant tools: the WordPress Abilities API (WordPress 6.9 and newer).
 * ---------------------------------------------------------------------------------------------------------------- */

/**
 * The abilities: name => registration arguments. The ones defined here are read-only, answer from public data and need no
 * login, like the pages they describe. `cobble_ai_abilities` adds the search and request tools (src/MCP).
 *
 * @return array<string, array<string, mixed>>
 */
function cobble_ai_abilities() {
	$meta = array(
		'show_in_rest' => true, // Reachable over the Abilities REST routes.
		'public'       => true, // High-level "available to clients" flag, read by the MCP Adapter.
		'annotations'  => array(
			'readonly'    => true,
			'destructive' => false,
			'idempotent'  => true,
		),
		'mcp'          => array(
			'public' => true,
			'type'   => 'tool',
		),
	);
	$slug = array(
		'type'        => 'string',
		'description' => 'A location slug from get-venue-info. Leave empty for every location.',
	);

	$abilities = array(
		'cobbleandcandle/get-venue-info'          => array(
			'label'               => __( 'Get venue information', 'cobbleandcandle-core' ),
			'description'         => __( 'Returns each location’s address, phone, email, weekly opening hours, upcoming holiday hours, whether it is open right now, how to reserve a table, ordering links and accepted payments. Use it to answer “where are you”, “are you open” and “how do I book”.', 'cobbleandcandle-core' ),
			'category'            => 'cobbleandcandle',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(), // No input is fine: core uses this when the caller sends none.
				'properties'           => array( 'location' => $slug ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'name'      => array( 'type' => 'string' ),
					'cuisine'   => array( 'type' => 'string' ),
					'timezone'  => array( 'type' => 'string' ),
					'locations' => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => 'cobble_ai_ability_venue',
			'permission_callback' => '__return_true', // Public on purpose, read-only: address, phone, email, hours and booking links already shown on the location pages.
			'meta'                => $meta,
		),
		'cobbleandcandle/get-menu'                => array(
			'label'               => __( 'Get the menu', 'cobbleandcandle-core' ),
			'description'         => __( 'Returns the menus with sections, dishes, prices, sizes, diet tags, allergens, calories and whether a dish is sold out today. Can be narrowed to one location, one diet tag (for example vegan), a menu, or dishes without an allergen.', 'cobbleandcandle-core' ),
			'category'            => 'cobbleandcandle',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => array(
					'location'         => $slug,
					'menu'             => array(
						'type'        => 'string',
						'description' => 'A menu slug, for example dinner. Leave empty for every menu.',
					),
					'diet'             => array(
						'type'        => 'string',
						'description' => 'Only dishes with this diet tag: vegetarian, vegan, gluten-free or spicy (or the codes v, vg, gf, spicy). Anything else returns no dishes.',
					),
					'exclude_allergen' => array(
						'type'        => 'string',
						'description' => 'Leave out dishes that contain this allergen key, for example milk, eggs, peanuts or tree_nuts.',
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'currency' => array( 'type' => 'string' ),
					'updated'  => array( 'type' => array( 'string', 'null' ) ),
					'menus'    => array( 'type' => 'array' ),
				),
			),
			'execute_callback'    => 'cobble_ai_ability_menu',
			'permission_callback' => '__return_true', // Public on purpose, read-only: the published menus, prices, diet tags and allergens.
			'meta'                => $meta,
		),
		'cobbleandcandle/get-events'              => array(
			'label'               => __( 'Get upcoming events', 'cobbleandcandle-core' ),
			'description'         => __( 'Returns upcoming events with date, place, price, availability and the page or ticket link.', 'cobbleandcandle-core' ),
			'category'            => 'cobbleandcandle',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'properties'           => array(
					'limit' => array(
						'type'        => 'integer',
						'minimum'     => 1,
						'maximum'     => 50,
						'default'     => 10,
						'description' => 'How many events to return, soonest first.',
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array( 'events' => array( 'type' => 'array' ) ),
			),
			'execute_callback'    => 'cobble_ai_ability_events',
			'permission_callback' => '__return_true', // Public on purpose, read-only: published upcoming events with date, place, price and link.
			'meta'                => $meta,
		),
		'cobbleandcandle/get-rooms'               => array(
			'label'               => __( 'Get rooms to stay', 'cobbleandcandle-core' ),
			'description'         => __( 'Returns the rooms with nightly and weekend prices, minimum stay, how many guests they sleep, beds, amenities, check-in and check-out times and the cancellation policy. Use the room id with check-room-availability.', 'cobbleandcandle-core' ),
			'category'            => 'cobbleandcandle',
			'input_schema'        => array(
				'type'                 => 'object',
				'default'              => array(),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array( 'rooms' => array( 'type' => 'array' ) ),
			),
			'execute_callback'    => 'cobble_ai_ability_rooms',
			'permission_callback' => '__return_true', // Public on purpose, read-only: published rooms with prices, capacity, amenities and policies.
			'meta'                => $meta,
		),
		'cobbleandcandle/check-room-availability' => array(
			'label'               => __( 'Check a room is free', 'cobbleandcandle-core' ),
			'description'         => __( 'Checks whether a room is free for a stay and returns the nights, the total price and, if it is not bookable, why. This does not book anything: a guest sends a booking request on the room page and the owner confirms it.', 'cobbleandcandle-core' ),
			'category'            => 'cobbleandcandle',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'room_id'   => array(
						'type'        => 'integer',
						'description' => 'A room id from get-rooms.',
					),
					'check_in'  => array(
						'type'        => 'string',
						'description' => 'Arrival date, YYYY-MM-DD.',
					),
					'check_out' => array(
						'type'        => 'string',
						'description' => 'Departure date, YYYY-MM-DD.',
					),
					'guests'    => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 2,
					),
				),
				'required'             => array( 'room_id', 'check_in', 'check_out' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'available' => array( 'type' => 'boolean' ),
					'reason'    => array( 'type' => 'string' ),
					'nights'    => array( 'type' => 'integer' ),
					'total'     => array( 'type' => 'string' ),
					'room_url'  => array( 'type' => 'string' ),
				),
			),
			'execute_callback'    => 'cobble_ai_ability_availability',
			'permission_callback' => '__return_true', // Public on purpose, read-only: free or full nights and the price for a published room; books nothing and returns no guest data.
			'meta'                => $meta,
		),
	);
	/**
	 * The assistant tools: ability name => wp_register_ability() arguments.
	 *
	 * @param array<string, array<string, mixed>> $abilities Abilities.
	 */
	return (array) apply_filters( 'cobble_ai_abilities', $abilities );
}

/**
 * Ability: venue information.
 *
 * @param mixed $input Input.
 * @return array<string, mixed>
 */
function cobble_ai_ability_venue( $input = null ) {
	$input  = is_array( $input ) ? $input : array();
	$wanted = sanitize_title( $input['location'] ?? '' );
	$venues = array_values( array_filter( cobble_ai_venues(), static fn( $v ) => '' === $wanted || $v['slug'] === $wanted ) );
	return array(
		'name'      => cobble_ai_line( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
		'cuisine'   => cobble_ai_line( cobble_setting( 'cuisine' ) ),
		'timezone'  => wp_timezone_string(),
		'locations' => $venues,
	);
}

/**
 * Ability: menu.
 *
 * @param mixed $input Input.
 * @return array<string, mixed>
 */
function cobble_ai_ability_menu( $input = null ) {
	$input = is_array( $input ) ? $input : array();
	$menu  = cobble_ai_menu(
		array(
			'location'         => (string) ( $input['location'] ?? '' ),
			'menu'             => (string) ( $input['menu'] ?? '' ),
			'diet'             => (string) ( $input['diet'] ?? '' ),
			'exclude_allergen' => (string) ( $input['exclude_allergen'] ?? '' ),
		)
	);
	$menu['note'] = cobble_ai_allergen_note();
	return $menu;
}

/**
 * Ability: upcoming events.
 *
 * @param mixed $input Input.
 * @return array<string, mixed>
 */
function cobble_ai_ability_events( $input = null ) {
	$input = is_array( $input ) ? $input : array();
	return array( 'events' => cobble_ai_events( isset( $input['limit'] ) ? (int) $input['limit'] : 10 ) );
}

/**
 * Ability: rooms.
 *
 * @return array<string, mixed>
 */
function cobble_ai_ability_rooms() {
	return array( 'rooms' => cobble_ai_rooms() );
}

/**
 * Ability: is a room free for a stay.
 *
 * @param mixed $input Input.
 * @return array<string, mixed>|\WP_Error
 */
function cobble_ai_ability_availability( $input = null ) {
	$input = is_array( $input ) ? $input : array();
	$room  = cobble_room( absint( $input['room_id'] ?? 0 ) );
	if ( ! $room || 'publish' !== get_post_status( $room['id'] ) || post_password_required( $room['id'] ) ) {
		return new WP_Error( 'cobble_no_room', __( 'Room not found.', 'cobbleandcandle-core' ), array( 'status' => 404 ) );
	}
	$in     = sanitize_text_field( (string) ( $input['check_in'] ?? '' ) );
	$out    = sanitize_text_field( (string) ( $input['check_out'] ?? '' ) );
	$guests = max( 1, absint( $input['guests'] ?? 2 ) );
	if ( ! cobble_is_valid_date( $in ) || ! cobble_is_valid_date( $out ) || $out <= $in ) {
		return new WP_Error( 'cobble_bad_dates', __( 'Use YYYY-MM-DD dates, with the departure after the arrival.', 'cobbleandcandle-core' ), array( 'status' => 400 ) );
	}
	$problem = cobble_stay_problem( $room, $in, $out, $guests );
	$reasons = array(
		'invalid'     => sprintf(
			/* translators: 1: minimum nights, 2: maximum guests */
			__( 'Not bookable as asked: stays start today or later, last at least %1$d night(s) and at most 30, and the room sleeps up to %2$d.', 'cobbleandcandle-core' ),
			$room['min_nights'],
			$room['max_guests']
		),
		'unavailable' => __( 'The room is full on at least one of those nights.', 'cobbleandcandle-core' ),
	);
	$nights  = count( cobble_stay_nights( $in, $out ) );
	return array(
		'available' => '' === $problem,
		'reason'    => $reasons[ $problem ] ?? '',
		'nights'    => $nights,
		'total'     => '' === $problem ? cobble_ai_line( cobble_money( cobble_stay_total( $room, $in, $out ) ) ) : '',
		'room_url'  => (string) $room['url'],
		'next_step' => __( 'Send a booking request on the room page; the owner confirms it.', 'cobbleandcandle-core' ),
	);
}

/**
 * Register the ability category.
 */
function cobble_ai_register_ability_category() {
	if ( ! function_exists( 'wp_register_ability_category' ) || ! cobble_ai_enabled( 'ai_abilities' ) ) {
		return;
	}
	wp_register_ability_category(
		'cobbleandcandle',
		array(
			'label'       => __( 'Restaurant, menu and stays', 'cobbleandcandle-core' ),
			'description' => __( 'This venue: opening hours, menus, events and rooms, and requests the owner confirms.', 'cobbleandcandle-core' ),
		)
	);
}
add_action( 'wp_abilities_api_categories_init', 'cobble_ai_register_ability_category' );

/**
 * Register the abilities.
 */
function cobble_ai_register_abilities() {
	if ( ! function_exists( 'wp_register_ability' ) || ! cobble_ai_enabled( 'ai_abilities' ) ) {
		return;
	}
	foreach ( cobble_ai_abilities() as $name => $args ) {
		wp_register_ability( $name, $args );
	}
}
add_action( 'wp_abilities_api_init', 'cobble_ai_register_abilities' );

/**
 * Status rows for Settings → Theme Settings → Status.
 *
 * @return array<int, array{0: string, 1: string, 2: string}>
 */
function cobble_ai_status_checks() {
	$checks = array();

	if ( ! cobble_ai_enabled( 'ai_llms' ) ) {
		$checks[] = array( __( 'llms.txt', 'cobbleandcandle-core' ), 'info', __( 'Turned off under Theme Settings → Brand → AI search & assistants.', 'cobbleandcandle-core' ) );
	} elseif ( ! get_option( 'blog_public' ) ) {
		$checks[] = array( __( 'llms.txt', 'cobbleandcandle-core' ), 'warn', __( 'Not served: Settings → Reading asks search engines not to index this site.', 'cobbleandcandle-core' ) );
	} elseif ( file_exists( ABSPATH . 'llms.txt' ) ) {
		$checks[] = array( __( 'llms.txt', 'cobbleandcandle-core' ), 'info', __( 'A llms.txt file on the server is being served instead of the generated one.', 'cobbleandcandle-core' ) );
	} else {
		$checks[] = array( __( 'llms.txt', 'cobbleandcandle-core' ), 'ok', home_url( '/llms.txt' ) );
	}

	$policy = cobble_ai_crawler_policy();
	if ( ! get_option( 'blog_public' ) || 'off' === $policy ) {
		$checks[] = array( __( 'AI crawlers', 'cobbleandcandle-core' ), 'info', __( 'robots.txt is left alone.', 'cobbleandcandle-core' ) );
	} elseif ( file_exists( ABSPATH . 'robots.txt' ) ) {
		$checks[] = array( __( 'AI crawlers', 'cobbleandcandle-core' ), 'warn', __( 'A real robots.txt file on the server overrides WordPress’s, so the AI crawler rules are not added. Delete the file, or add the rules to it by hand.', 'cobbleandcandle-core' ) );
	} else {
		$checks[] = array(
			__( 'AI crawlers', 'cobbleandcandle-core' ),
			'ok',
			'allow' === $policy
				? __( 'robots.txt welcomes AI search and assistant crawlers and AI training crawlers.', 'cobbleandcandle-core' )
				: __( 'robots.txt welcomes AI search and assistant crawlers and turns AI training crawlers away.', 'cobbleandcandle-core' ),
		);
	}

	if ( ! cobble_ai_enabled( 'ai_abilities' ) ) {
		$checks[] = array( __( 'Assistant tools', 'cobbleandcandle-core' ), 'info', __( 'Turned off under Theme Settings → Brand → AI search & assistants.', 'cobbleandcandle-core' ) );
	} elseif ( ! function_exists( 'wp_register_ability' ) ) {
		$checks[] = array( __( 'Assistant tools', 'cobbleandcandle-core' ), 'info', __( 'They need WordPress 6.9 or newer. Everything else on this list works without them.', 'cobbleandcandle-core' ) );
	} else {
		$tools = count( cobble_ai_abilities() );
		if ( ! \CobbleAndCandle\Core\AI\Settings::mcpWritesEnabled() ) {
			$tools -= count( array_intersect( array( 'cobble-candle/request-table', 'cobble-candle/request-room' ), array_keys( cobble_ai_abilities() ) ) );
		}
		/* translators: %d: number of tools */
		$checks[] = array( __( 'Assistant tools', 'cobbleandcandle-core' ), 'ok', sprintf( _n( '%d tool is available to AI assistants.', '%d tools are available to AI assistants.', $tools, 'cobbleandcandle-core' ), $tools ) );
	}

	return $checks;
}
