<?php
/**
 * Fonts: pick a heading font and a body font from the Google Fonts library, and serve them from this site.
 *
 * The owner searches the library on the Fonts tab of Settings → Theme Settings and adds a font. This site's server
 * downloads the font files once, from Google's file host, into the uploads folder. After that visitors are served the
 * files from your own site and never contact Google, which keeps it private, fast and inside the performance budget.
 *
 * The WordPress Font Library was not used for the download: its server-side install only records Google's address
 * (the Site Editor's screen downloads the files in the browser instead), and WordPress prints only fonts that the
 * styles use. Here the server does the download, and the fonts are applied through the theme's own font variables
 * (--font-display for headings, --font-sans for body text), so every block and template follows.
 *
 * The library's list comes from WordPress's own Google Fonts collection (the one the Site Editor shows).
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/** Installed fonts: slug => name, stack, category and faces. */
const COBBLE_FONTS_OPTION = 'cobble_fonts';
/** Which installed font is used for headings (display) and body text (sans), and the heading weight. */
const COBBLE_FONT_ROLES_OPTION = 'cobble_font_roles';
/** The project's font budget for one page, in bytes (120 KB). */
const COBBLE_FONTS_BUDGET = 122880;
/** The most fonts kept on a site, and styles per font, so the uploads folder and the page stay light. */
const COBBLE_FONTS_MAX_FAMILIES = 6;
const COBBLE_FONTS_MAX_STYLES   = 6;

/**
 * Whether this site can use the Google Fonts list (WordPress 6.5 or newer).
 *
 * @return bool
 */
function cobble_fonts_supported() {
	return class_exists( 'WP_REST_Font_Collections_Controller' );
}

/**
 * Whether the active theme draws its type from the --font-display and --font-sans variables (Cobble & Candle does).
 *
 * @return bool
 */
function cobble_fonts_theme_ready() {
	return function_exists( 'App\\direction' );
}

/**
 * Where the downloaded fonts are kept.
 *
 * @return array{path: string, url: string}
 */
function cobble_fonts_dir() {
	$uploads = wp_upload_dir( null, false );
	return array(
		'path' => trailingslashit( $uploads['basedir'] ) . 'cobbleandcandle-fonts',
		'url'  => trailingslashit( $uploads['baseurl'] ) . 'cobbleandcandle-fonts',
	);
}

/**
 * Human label for a font weight.
 *
 * @param int $weight 100-900.
 * @return string
 */
function cobble_font_weight_label( $weight ) {
	$names = array(
		100 => __( 'Thin', 'cobbleandcandle-core' ),
		200 => __( 'Extra light', 'cobbleandcandle-core' ),
		300 => __( 'Light', 'cobbleandcandle-core' ),
		400 => __( 'Regular', 'cobbleandcandle-core' ),
		500 => __( 'Medium', 'cobbleandcandle-core' ),
		600 => __( 'Semi bold', 'cobbleandcandle-core' ),
		700 => __( 'Bold', 'cobbleandcandle-core' ),
		800 => __( 'Extra bold', 'cobbleandcandle-core' ),
		900 => __( 'Black', 'cobbleandcandle-core' ),
	);
	return $names[ (int) $weight ] ?? (string) $weight;
}

/**
 * The fallback fonts for a category, used while the file loads and if it ever fails.
 *
 * @param string $category Google Fonts category.
 * @return string
 */
function cobble_font_fallback( $category ) {
	switch ( $category ) {
		case 'serif':
			return 'Georgia, "Times New Roman", serif';
		case 'monospace':
			return 'ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace';
		case 'handwriting':
			return '"Segoe Print", "Bradley Hand", cursive';
		case 'display':
			return 'Georgia, serif';
		default:
			return 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif';
	}
}

/**
 * The whole Google Fonts collection as WordPress serves it. Large, so used only to build the index and to find the
 * file addresses when a font is added.
 *
 * @return array<int, array<string, mixed>>|WP_Error
 */
function cobble_gfonts_collection() {
	if ( get_transient( 'cobble_gfonts_down' ) ) {
		return new WP_Error( 'cobble_fonts_unreachable', __( 'The Google Fonts list could not be loaded. Check that this site can reach the internet and try again in a minute.', 'cobbleandcandle-core' ) );
	}
	if ( ! cobble_fonts_supported() ) {
		return new WP_Error( 'cobble_fonts_unsupported', __( 'This version of WordPress cannot browse Google Fonts. Update WordPress to 6.5 or newer.', 'cobbleandcandle-core' ) );
	}
	wp_raise_memory_limit( 'admin' ); // The whole library is big (tens of MB while it is decoded).
	$response = rest_do_request( new WP_REST_Request( 'GET', '/wp/v2/font-collections/google-fonts' ) );
	$data     = $response->get_data();
	if ( 200 !== $response->get_status() || empty( $data['font_families'] ) || ! is_array( $data['font_families'] ) ) {
		set_transient( 'cobble_gfonts_down', 1, MINUTE_IN_SECONDS );
		return new WP_Error( 'cobble_fonts_unreachable', __( 'The Google Fonts list could not be loaded. Check that this site can reach the internet and try again in a minute.', 'cobbleandcandle-core' ) );
	}
	return $data['font_families'];
}

/**
 * A small searchable index of the library: slug => name, category, styles and a preview image.
 * Styles are "400", "700", "400i" (italic). Cached for 12 hours.
 *
 * @return array<string, array{name: string, cat: string, v: array<int, string>, preview: string}>|WP_Error
 */
function cobble_gfonts_index() {
	$cached = get_transient( 'cobble_gfonts_index' );
	if ( is_array( $cached ) && $cached ) {
		return $cached;
	}
	$families = cobble_gfonts_collection();
	if ( is_wp_error( $families ) ) {
		return $families;
	}
	$index = array();
	foreach ( $families as $entry ) {
		$settings = (array) ( $entry['font_family_settings'] ?? array() );
		$slug     = sanitize_title( (string) ( $settings['slug'] ?? '' ) );
		$name     = sanitize_text_field( (string) ( $settings['name'] ?? '' ) );
		if ( '' === $slug || '' === $name ) {
			continue;
		}
		$styles = array();
		foreach ( (array) ( $settings['fontFace'] ?? array() ) as $face ) {
			$weight = (string) ( $face['fontWeight'] ?? '' );
			if ( preg_match( '/^[1-9]00\z/D', $weight ) ) { // Fixed weights only: one file each.
				$styles[] = $weight . ( 'italic' === ( $face['fontStyle'] ?? '' ) ? 'i' : '' );
			}
		}
		if ( ! $styles ) {
			continue;
		}
		sort( $styles );
		$preview = (string) ( $settings['preview'] ?? '' );
		$index[ $slug ] = array(
			'name'    => $name,
			'cat'     => (string) ( ( (array) ( $entry['categories'] ?? array() ) )[0] ?? '' ),
			'v'       => array_values( array_unique( $styles ) ),
			// Only WordPress's own preview host is ever loaded in the admin.
			'preview' => 's.w.org' === wp_parse_url( $preview, PHP_URL_HOST ) && 0 === strpos( $preview, 'https://' ) ? $preview : '',
		);
	}
	uasort( $index, static fn( $a, $b ) => strcasecmp( $a['name'], $b['name'] ) );
	set_transient( 'cobble_gfonts_index', $index, 12 * HOUR_IN_SECONDS );
	return $index;
}

/**
 * Families to show before the owner has searched: well-liked, readable choices that suit a restaurant or an inn.
 *
 * @return array<int, string> Slugs.
 */
function cobble_gfonts_popular() {
	return array( 'playfair-display', 'cormorant-garamond', 'lora', 'dm-serif-display', 'libre-baskerville', 'merriweather', 'inter', 'montserrat', 'poppins', 'raleway', 'open-sans', 'work-sans' );
}

/**
 * Search the index.
 *
 * @param string $query    Words in the name.
 * @param string $category serif | sans-serif | display | handwriting | monospace | ''.
 * @param int    $page     1-based.
 * @param int    $per_page Results per page.
 * @return array{items: array<string, array>, total: int, pages: int, page: int}|WP_Error
 */
function cobble_gfonts_search( $query, $category, $page, $per_page = 12 ) {
	$index = cobble_gfonts_index();
	if ( is_wp_error( $index ) ) {
		return $index;
	}
	$query = trim( (string) $query );
	if ( '' === $query && '' === $category ) {
		$matches = array();
		foreach ( cobble_gfonts_popular() as $slug ) {
			if ( isset( $index[ $slug ] ) ) {
				$matches[ $slug ] = $index[ $slug ];
			}
		}
	} else {
		$matches = array_filter(
			$index,
			static fn( $font ) => ( '' === $query || false !== stripos( $font['name'], $query ) ) && ( '' === $category || $font['cat'] === $category )
		);
	}
	if ( '' !== $query ) {
		$needle = strtolower( $query );
		$rank   = static function ( $name ) use ( $needle ) {
			$name = strtolower( $name );
			return 0 === strpos( $name, $needle ) ? 0 : ( false !== strpos( $name, ' ' . $needle ) ? 1 : 2 );
		};
		uasort( $matches, static fn( $a, $b ) => ( $rank( $a['name'] ) <=> $rank( $b['name'] ) ) ?: strcasecmp( $a['name'], $b['name'] ) );
	}
	$total = count( $matches );
	$pages = max( 1, (int) ceil( $total / $per_page ) );
	$page  = max( 1, min( $pages, (int) $page ) );
	return array(
		'items' => array_slice( $matches, ( $page - 1 ) * $per_page, $per_page, true ),
		'total' => $total,
		'pages' => $pages,
		'page'  => $page,
	);
}

/**
 * The styles to tick when adding a font: Regular and Bold if the family has them, otherwise its first regular style.
 *
 * @param array<int, string> $styles Styles of a family ("400", "700i").
 * @return array<int, string>
 */
function cobble_gfonts_default_styles( array $styles ) {
	$wanted = array_values( array_intersect( array( '400', '700' ), $styles ) );
	if ( $wanted ) {
		return $wanted;
	}
	$upright = array_values( array_filter( $styles, static fn( $style ) => 'i' !== substr( $style, -1 ) ) );
	return $upright ? array( $upright[0] ) : array( $styles[0] );
}

/**
 * Fonts added to this site.
 *
 * @return array<string, array{name: string, stack: string, cat: string, faces: array<int, array{weight: int, style: string, file: string, bytes: int}>}>
 */
function cobble_fonts_installed() {
	$saved = get_option( COBBLE_FONTS_OPTION, array() );
	$out   = array();
	foreach ( is_array( $saved ) ? $saved : array() as $slug => $font ) {
		if ( ! is_array( $font ) || ! is_array( $font['faces'] ?? null ) || ! preg_match( '/^[a-z0-9-]+\z/D', (string) $slug ) ) {
			continue;
		}
		// Re-checked on every read: these values are printed into the page's CSS, so they are never trusted just
		// because they were clean when saved.
		$name = trim( (string) preg_replace( '/[^A-Za-z0-9 \-]/', '', is_scalar( $font['name'] ?? null ) ? (string) $font['name'] : '' ) );
		if ( '' === $name ) {
			continue;
		}
		$faces = array();
		foreach ( $font['faces'] as $face ) {
			if ( ! is_array( $face ) || ! preg_match( '/^[a-z0-9-]+\.woff2\z/D', is_scalar( $face['file'] ?? null ) ? (string) $face['file'] : '' ) ) {
				continue;
			}
			$faces[] = array(
				'weight' => max( 100, min( 900, (int) ( $face['weight'] ?? 400 ) ) ),
				'style'  => 'italic' === ( $face['style'] ?? '' ) ? 'italic' : 'normal',
				'file'   => (string) $face['file'],
				'bytes'  => max( 0, (int) ( $face['bytes'] ?? 0 ) ),
			);
		}
		if ( ! $faces ) {
			continue;
		}
		$cat = in_array( $font['cat'] ?? '', array( 'serif', 'sans-serif', 'display', 'handwriting', 'monospace' ), true ) ? (string) $font['cat'] : '';
		$out[ (string) $slug ] = array(
			'name'  => $name,
			'cat'   => $cat,
			'stack' => '"' . $name . '", ' . cobble_font_fallback( $cat ),
			'faces' => $faces,
		);
	}
	return $out;
}

/**
 * Download a font from the library into this site.
 *
 * Only addresses that the library itself lists, on Google's font file host over https, are fetched. Each file must be
 * a real WOFF2 and under 600 KB. All files are checked before any is kept, so a failure leaves nothing behind.
 *
 * @param string             $slug   Family slug from the index.
 * @param array<int, string> $styles Styles to add ("400", "700i").
 * @return true|WP_Error
 */
function cobble_fonts_install( $slug, array $styles ) {
	$slug      = sanitize_title( $slug );
	$installed = cobble_fonts_installed();
	if ( ! preg_match( '/^[a-z0-9-]+\z/D', $slug ) ) {
		return new WP_Error( 'cobble_fonts_unknown', __( 'That font is not in the Google Fonts library.', 'cobbleandcandle-core' ) );
	}
	if ( isset( $installed[ $slug ] ) ) {
		return new WP_Error( 'cobble_fonts_have', __( 'That font is already on your site.', 'cobbleandcandle-core' ) );
	}
	if ( count( $installed ) >= COBBLE_FONTS_MAX_FAMILIES ) {
		return new WP_Error( 'cobble_fonts_max', __( 'Your site already has the most fonts it keeps. Remove one first: fewer fonts load faster.', 'cobbleandcandle-core' ) );
	}
	$index = cobble_gfonts_index();
	if ( is_wp_error( $index ) ) {
		return $index;
	}
	if ( ! isset( $index[ $slug ] ) ) {
		return new WP_Error( 'cobble_fonts_unknown', __( 'That font is not in the Google Fonts library.', 'cobbleandcandle-core' ) );
	}
	$styles = array_values( array_unique( array_intersect( array_map( 'strval', $styles ), $index[ $slug ]['v'] ) ) );
	if ( ! $styles ) {
		return new WP_Error( 'cobble_fonts_none', __( 'Choose at least one style to add.', 'cobbleandcandle-core' ) );
	}
	if ( count( $styles ) > COBBLE_FONTS_MAX_STYLES ) {
		return new WP_Error( 'cobble_fonts_many', __( 'Choose fewer styles: each one adds to the page’s weight.', 'cobbleandcandle-core' ) );
	}

	// File addresses come from the library's own list, never from the request.
	$families = cobble_gfonts_collection();
	if ( is_wp_error( $families ) ) {
		return $families;
	}
	$sources = array();
	foreach ( $families as $entry ) {
		$settings = (array) ( $entry['font_family_settings'] ?? array() );
		if ( sanitize_title( (string) ( $settings['slug'] ?? '' ) ) !== $slug ) {
			continue;
		}
		foreach ( (array) ( $settings['fontFace'] ?? array() ) as $face ) {
			$key = (string) ( $face['fontWeight'] ?? '' ) . ( 'italic' === ( $face['fontStyle'] ?? '' ) ? 'i' : '' );
			if ( in_array( $key, $styles, true ) && is_string( $face['src'] ?? null ) ) {
				$sources[ $key ] = $face['src'];
			}
		}
		break;
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	// Cap each download a little over the 600 KB limit and refuse redirects, so a bad answer cannot make this site fetch a
	// large body or follow the request elsewhere. A body over the cap is then thrown away by the size check below.
	$limit = static function ( $args, $url ) {
		if ( 'fonts.gstatic.com' === wp_parse_url( (string) $url, PHP_URL_HOST ) ) {
			$args['limit_response_size'] = 614401;
			$args['redirection']         = 0;
		}
		return $args;
	};
	add_filter( 'http_request_args', $limit, 10, 2 );
	try {
		$temp = array();
		wp_raise_memory_limit( 'admin' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 120 ); // Up to six downloads, each limited to 15 seconds below.
		}
		foreach ( $styles as $style ) {
			$src = $sources[ $style ] ?? '';
			$url = wp_parse_url( $src );
			if ( 'https' !== ( $url['scheme'] ?? '' ) || 'fonts.gstatic.com' !== ( $url['host'] ?? '' ) ) {
				cobble_fonts_discard( $temp );
				return new WP_Error( 'cobble_fonts_source', __( 'That font’s file is not on Google’s font server, so it was not downloaded.', 'cobbleandcandle-core' ) );
			}
			$file = download_url( $src, 15 );
			if ( is_wp_error( $file ) ) {
				cobble_fonts_discard( $temp );
				return new WP_Error( 'cobble_fonts_download', __( 'The font could not be downloaded. Try again in a minute.', 'cobbleandcandle-core' ) );
			}
			$temp[ $style ] = $file;
			$size           = (int) filesize( $file );
			$magic          = (string) file_get_contents( $file, false, null, 0, 4 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the first four bytes of a file just downloaded to a temporary path.
			if ( $size < 1000 || $size > 614400 || 'wOF2' !== $magic ) {
				cobble_fonts_discard( $temp );
				return new WP_Error( 'cobble_fonts_invalid', __( 'The downloaded file was not a usable font, so nothing was added.', 'cobbleandcandle-core' ) );
			}
		}

	} finally {
		remove_filter( 'http_request_args', $limit, 10 );
	}

	$dir = cobble_fonts_dir();
	if ( ! wp_mkdir_p( $dir['path'] ) ) {
		cobble_fonts_discard( $temp );
		return new WP_Error( 'cobble_fonts_dir', __( 'The uploads folder is not writable, so the font could not be saved.', 'cobbleandcandle-core' ) );
	}
	$faces = array();
	foreach ( $temp as $style => $file ) {
		$name   = $slug . '-' . $style . '.woff2';
		$target = trailingslashit( $dir['path'] ) . $name;
		if ( ! copy( $file, $target ) ) {
			wp_delete_file( $target );
			cobble_fonts_discard( $temp );
			foreach ( $faces as $done ) {
				wp_delete_file( trailingslashit( $dir['path'] ) . $done['file'] );
			}
			return new WP_Error( 'cobble_fonts_save', __( 'The font could not be saved to the uploads folder.', 'cobbleandcandle-core' ) );
		}
		chmod( $target, defined( 'FS_CHMOD_FILE' ) ? FS_CHMOD_FILE : 0644 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- the download starts as a private temporary file; this gives the saved font WordPress's normal file mode so the web server can read it.
		$faces[] = array(
			'weight' => (int) $style,
			'style'  => 'i' === substr( $style, -1 ) ? 'italic' : 'normal',
			'file'   => $name,
			'bytes'  => (int) filesize( $target ),
		);
	}
	cobble_fonts_discard( $temp );

	// A font name becomes CSS, so it keeps only letters, digits, spaces and hyphens.
	$clean_name = trim( (string) preg_replace( '/[^A-Za-z0-9 \-]/', '', $index[ $slug ]['name'] ) );
	$installed[ $slug ] = array(
		'name'  => '' !== $clean_name ? $clean_name : $slug,
		'cat'   => $index[ $slug ]['cat'],
		'stack' => '"' . ( '' !== $clean_name ? $clean_name : $slug ) . '", ' . cobble_font_fallback( $index[ $slug ]['cat'] ),
		'faces' => $faces,
	);
	update_option( COBBLE_FONTS_OPTION, $installed, false );
	return true;
}

/**
 * Delete temporary download files.
 *
 * @param array<string, string> $files Paths.
 */
function cobble_fonts_discard( array $files ) {
	foreach ( $files as $file ) {
		wp_delete_file( $file );
	}
}

/**
 * Remove a font and its files, and stop using it.
 *
 * @param string $slug Installed font slug.
 * @return bool
 */
function cobble_fonts_remove( $slug ) {
	$installed = cobble_fonts_installed();
	if ( ! isset( $installed[ $slug ] ) ) {
		return false;
	}
	$dir = cobble_fonts_dir();
	foreach ( $installed[ $slug ]['faces'] as $face ) {
		if ( preg_match( '/^[a-z0-9-]+\.woff2\z/D', (string) $face['file'] ) ) {
			wp_delete_file( trailingslashit( $dir['path'] ) . $face['file'] );
		}
	}
	unset( $installed[ $slug ] );
	update_option( COBBLE_FONTS_OPTION, $installed, false );
	$roles = (array) get_option( COBBLE_FONT_ROLES_OPTION, array() );
	foreach ( array( 'display', 'sans' ) as $role ) {
		if ( ( $roles[ $role ] ?? '' ) === $slug ) {
			$roles[ $role ] = '';
		}
	}
	update_option( COBBLE_FONT_ROLES_OPTION, $roles );
	return true;
}

/**
 * Which fonts are used where, limited to fonts that are installed.
 *
 * @return array{display: string, sans: string, display_weight: int}
 */
function cobble_font_roles() {
	$saved     = (array) get_option( COBBLE_FONT_ROLES_OPTION, array() );
	$installed = cobble_fonts_installed();
	$roles     = array(
		'display'        => '',
		'sans'           => '',
		'display_weight' => 0,
	);
	foreach ( array( 'display', 'sans' ) as $role ) {
		$value          = $saved[ $role ] ?? '';
		$slug           = is_scalar( $value ) ? (string) $value : '';
		$roles[ $role ] = isset( $installed[ $slug ] ) ? $slug : '';
	}
	if ( '' !== $roles['display'] ) {
		$weights = cobble_font_upright_weights( $installed[ $roles['display'] ] );
		$wanted  = (int) ( $saved['display_weight'] ?? 0 );
		// The weight must be one this font really has; otherwise Regular, or the lightest it has.
		$roles['display_weight'] = in_array( $wanted, $weights, true ) ? $wanted : ( in_array( 400, $weights, true ) ? 400 : (int) min( $weights ) );
	}
	return $roles;
}

/**
 * The upright (non-italic) weights an installed font has.
 *
 * @param array<string, mixed> $font Installed font.
 * @return array<int, int>
 */
function cobble_font_upright_weights( array $font ) {
	$weights = array();
	foreach ( (array) $font['faces'] as $face ) {
		if ( 'normal' === $face['style'] ) {
			$weights[] = (int) $face['weight'];
		}
	}
	sort( $weights );
	return $weights ? $weights : array( 400 );
}

/**
 * Total size in bytes of the fonts the page loads (only fonts that are in use).
 *
 * @return int
 */
function cobble_fonts_in_use_bytes() {
	$roles     = cobble_font_roles();
	$installed = cobble_fonts_installed();
	$bytes     = 0;
	foreach ( array_unique( array_filter( array( $roles['display'], $roles['sans'] ) ) ) as $slug ) {
		foreach ( $installed[ $slug ]['faces'] as $face ) {
			$bytes += (int) $face['bytes'];
		}
	}
	return $bytes;
}

/**
 * CSS for the chosen fonts: the @font-face rules and the theme's font variables. Empty when none is chosen.
 * `html:root` is more specific than the theme's [data-theme] blocks, so this wins whichever style is active.
 *
 * @return string
 */
function cobble_fonts_css() {
	$roles     = cobble_font_roles();
	$installed = cobble_fonts_installed();
	if ( '' === $roles['display'] && '' === $roles['sans'] ) {
		return '';
	}
	$dir   = cobble_fonts_dir();
	$faces = '';
	$vars  = '';
	$done  = array();
	foreach ( array(
		'display' => '--font-display',
		'sans'    => '--font-sans',
	) as $role => $variable ) {
		$slug = $roles[ $role ];
		if ( '' === $slug ) {
			continue;
		}
		$font = $installed[ $slug ];
		if ( ! isset( $done[ $slug ] ) ) {
			$done[ $slug ] = true;
			foreach ( $font['faces'] as $face ) {
				$faces .= sprintf(
					'@font-face{font-family:"%1$s";font-style:%2$s;font-weight:%3$d;font-display:swap;src:url("%4$s") format("woff2");}',
					$font['name'],
					'italic' === $face['style'] ? 'italic' : 'normal',
					(int) $face['weight'],
					esc_url_raw( trailingslashit( $dir['url'] ) . $face['file'] )
				);
			}
		}
		$vars .= $variable . ':' . $font['stack'] . ';--wp--preset--font-family--' . $role . ':' . $font['stack'] . ';';
	}
	if ( '' !== $roles['display'] ) {
		$vars .= '--display-weight:' . (int) $roles['display_weight'] . ';';
		$has_italic = false;
		foreach ( $installed[ $roles['display'] ]['faces'] as $face ) {
			$has_italic = $has_italic || 'italic' === $face['style'];
		}
		if ( ! $has_italic ) {
			$vars .= '--em-style:normal;'; // No italic file: do not let the browser slant the letters itself.
		}
	}
	return $faces . 'html:root{' . $vars . '}';
}

/**
 * The files worth preloading: the headline and body fonts in their regular style.
 *
 * @return array<int, string> URLs.
 */
function cobble_fonts_preloads() {
	$roles     = cobble_font_roles();
	$installed = cobble_fonts_installed();
	$dir       = cobble_fonts_dir();
	$urls      = array();
	foreach ( array(
		'display' => $roles['display_weight'],
		'sans'    => 400,
	) as $role => $weight ) {
		if ( '' === $roles[ $role ] ) {
			continue;
		}
		foreach ( $installed[ $roles[ $role ] ]['faces'] as $face ) {
			if ( 'normal' === $face['style'] && (int) $face['weight'] === (int) $weight ) {
				$urls[] = trailingslashit( $dir['url'] ) . $face['file'];
				break;
			}
		}
	}
	return array_values( array_unique( $urls ) );
}

/**
 * Print the chosen fonts on the front end, after the theme's own styles so they win.
 */
function cobble_fonts_print() {
	if ( ! cobble_fonts_theme_ready() ) {
		return;
	}
	$css = cobble_fonts_css();
	if ( '' === $css ) {
		return;
	}
	foreach ( cobble_fonts_preloads() as $url ) {
		printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $url ) );
	}
	echo '<style id="cobble-custom-fonts">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built by cobble_fonts_css() from sanitized names, numbers and escaped URLs.
}
add_action( 'wp_head', 'cobble_fonts_print', 100 );

/**
 * Tell the theme not to preload its own headline font when a different one is chosen.
 *
 * @param bool $skip Whether to skip.
 * @return bool
 */
function cobble_fonts_skip_theme_preload( $skip ) {
	return $skip || ( cobble_fonts_theme_ready() && '' !== cobble_font_roles()['display'] );
}
add_filter( 'cobbleandcandle/skip_font_preload', 'cobble_fonts_skip_theme_preload' );

/**
 * The block editor shows the same fonts as the site.
 *
 * @param array<string, mixed> $settings Editor settings.
 * @return array<string, mixed>
 */
function cobble_fonts_editor( $settings ) {
	if ( cobble_fonts_theme_ready() ) {
		$css = cobble_fonts_css();
		if ( '' !== $css ) {
			$settings['styles'][] = array( 'css' => $css );
		}
	}
	return $settings;
}
add_filter( 'block_editor_settings_all', 'cobble_fonts_editor', 30 );

/**
 * Handle the Fonts tab: save the choice, add a font, remove a font.
 */
function cobble_fonts_handle() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change fonts.', 'cobbleandcandle-core' ), 403 );
	}
	check_admin_referer( 'cobble_fonts' );
	$do     = isset( $_POST['cobble_do'] ) ? sanitize_key( wp_unslash( $_POST['cobble_do'] ) ) : '';
	$notice = 'fonts-error';
	$error  = null;

	if ( 'install' === $do ) {
		$slug   = isset( $_POST['cobble_font'] ) && is_string( $_POST['cobble_font'] ) ? sanitize_title( wp_unslash( $_POST['cobble_font'] ) ) : '';
		$chosen = isset( $_POST['cobble_weights'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['cobble_weights'] ) ) : array();
		$chosen = array_values( array_filter( $chosen, static fn( $weight ) => (bool) preg_match( '/^[1-9]00\z/D', $weight ) ) );
		$styles = $chosen;
		if ( ! empty( $_POST['cobble_italics'] ) ) {
			foreach ( $chosen as $weight ) {
				$styles[] = $weight . 'i'; // Added only if the family has that italic: the installer keeps real styles only.
			}
		}
		$result = cobble_fonts_install( $slug, $styles );
		if ( true === $result ) {
			$notice = 'fonts-added';
		} else {
			$error = $result;
		}
	} elseif ( 'remove' === $do ) {
		$slug   = isset( $_POST['cobble_font'] ) && is_string( $_POST['cobble_font'] ) ? sanitize_key( wp_unslash( $_POST['cobble_font'] ) ) : '';
		$notice = cobble_fonts_remove( $slug ) ? 'fonts-removed' : 'fonts-error';
		$error  = 'fonts-error' === $notice ? new WP_Error( 'cobble_fonts_gone', __( 'That font is not on your site.', 'cobbleandcandle-core' ) ) : null;
	} elseif ( 'roles' === $do || 'reset' === $do ) {
		$installed = cobble_fonts_installed();
		$roles     = array(
			'display'        => '',
			'sans'           => '',
			'display_weight' => 0,
		);
		if ( 'roles' === $do ) {
			foreach ( array( 'display', 'sans' ) as $role ) {
				$slug           = isset( $_POST[ 'cobble_font_' . $role ] ) ? sanitize_key( wp_unslash( $_POST[ 'cobble_font_' . $role ] ) ) : '';
				$roles[ $role ] = isset( $installed[ $slug ] ) ? $slug : '';
			}
			$roles['display_weight'] = isset( $_POST['cobble_display_weight'] ) ? absint( wp_unslash( $_POST['cobble_display_weight'] ) ) : 0;
		}
		update_option( COBBLE_FONT_ROLES_OPTION, $roles );
		$notice = 'fonts-saved';
	}
	if ( is_wp_error( $error ) ) {
		set_transient( 'cobble_fonts_error_' . get_current_user_id(), $error->get_error_message(), MINUTE_IN_SECONDS );
	}
	wp_safe_redirect( add_query_arg( 'notice', $notice, cobble_setup_url( 'fonts' ) ) );
	exit;
}
add_action( 'admin_post_cobble_fonts', 'cobble_fonts_handle' );

/**
 * The nonce field for the Fonts forms. WordPress's wp_nonce_field() gives every copy the same id, which is invalid on a
 * page with several forms, so this prints the same hidden field without one.
 */
function cobble_fonts_nonce() {
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'cobble_fonts' ) ) . '">';
}

/**
 * A form that posts to the Fonts handler.
 *
 * @param string $do      roles | reset | install | remove.
 * @param string $label   Button text.
 * @param string $class   Button class.
 * @param array  $hidden  Extra hidden fields: name => value.
 */
function cobble_fonts_button( $do, $label, $class = 'button', array $hidden = array() ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
		<input type="hidden" name="action" value="cobble_fonts">
		<input type="hidden" name="cobble_do" value="<?php echo esc_attr( $do ); ?>">
		<?php foreach ( $hidden as $name => $value ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<?php endforeach; ?>
		<?php cobble_fonts_nonce(); ?>
		<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
}

/**
 * The Fonts tab.
 */
function cobble_render_fonts_step() {
	$installed = cobble_fonts_installed();
	$roles     = cobble_font_roles();
	$notice    = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- status flag only.
	$error     = get_transient( 'cobble_fonts_error_' . get_current_user_id() );
	if ( false !== $error ) {
		delete_transient( 'cobble_fonts_error_' . get_current_user_id() );
	}
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- search words, a category and a page number: read-only.
	$query    = isset( $_GET['fq'] ) ? sanitize_text_field( wp_unslash( $_GET['fq'] ) ) : '';
	$category = isset( $_GET['fcat'] ) ? sanitize_key( wp_unslash( $_GET['fcat'] ) ) : '';
	$page     = isset( $_GET['fpage'] ) ? absint( wp_unslash( $_GET['fpage'] ) ) : 1;
	// phpcs:enable
	$categories = array(
		'serif'       => __( 'Serif', 'cobbleandcandle-core' ),
		'sans-serif'  => __( 'Sans serif', 'cobbleandcandle-core' ),
		'display'     => __( 'Display', 'cobbleandcandle-core' ),
		'handwriting' => __( 'Handwriting', 'cobbleandcandle-core' ),
		'monospace'   => __( 'Monospace', 'cobbleandcandle-core' ),
	);
	$category   = isset( $categories[ $category ] ) ? $category : '';
	$bytes      = cobble_fonts_in_use_bytes();
	?>
	<h2><?php esc_html_e( 'Fonts', 'cobbleandcandle-core' ); ?></h2>
	<p><?php esc_html_e( 'Choose the fonts for your headings and your text from the Google Fonts library. Each font is downloaded once and then served from your own site, so your visitors never contact Google.', 'cobbleandcandle-core' ); ?></p>

	<?php if ( false !== $error ) : ?>
		<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( (string) $error ); ?></p></div>
	<?php elseif ( 'fonts-added' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Font added. Choose where to use it below.', 'cobbleandcandle-core' ); ?></p></div>
	<?php elseif ( 'fonts-removed' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Font removed.', 'cobbleandcandle-core' ); ?></p></div>
	<?php elseif ( 'fonts-saved' === $notice ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Saved. Reload your site to see the fonts.', 'cobbleandcandle-core' ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! cobble_fonts_theme_ready() ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'Cobble & Candle is not the active theme, so these fonts will not show on your site.', 'cobbleandcandle-core' ); ?></p></div>
	<?php endif; ?>

	<h3><?php esc_html_e( 'Where to use your fonts', 'cobbleandcandle-core' ); ?></h3>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cobble_fonts">
		<input type="hidden" name="cobble_do" value="roles">
		<?php cobble_fonts_nonce(); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="cobble-font-display"><?php esc_html_e( 'Headings', 'cobbleandcandle-core' ); ?></label></th>
				<td>
					<select id="cobble-font-display" name="cobble_font_display">
						<option value=""><?php esc_html_e( 'The theme’s own font', 'cobbleandcandle-core' ); ?></option>
						<?php foreach ( $installed as $slug => $font ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $roles['display'], $slug ); ?>><?php echo esc_html( $font['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ( '' !== $roles['display'] ) : ?>
						<label for="cobble-display-weight" class="screen-reader-text"><?php esc_html_e( 'Heading weight', 'cobbleandcandle-core' ); ?></label>
						<select id="cobble-display-weight" name="cobble_display_weight">
							<?php foreach ( cobble_font_upright_weights( $installed[ $roles['display'] ] ) as $weight ) : ?>
								<option value="<?php echo esc_attr( (string) $weight ); ?>" <?php selected( $roles['display_weight'], $weight ); ?>><?php echo esc_html( cobble_font_weight_label( $weight ) ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Page titles and the big lines on every page.', 'cobbleandcandle-core' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="cobble-font-sans"><?php esc_html_e( 'Text', 'cobbleandcandle-core' ); ?></label></th>
				<td>
					<select id="cobble-font-sans" name="cobble_font_sans">
						<option value=""><?php esc_html_e( 'The theme’s own font', 'cobbleandcandle-core' ); ?></option>
						<?php foreach ( $installed as $slug => $font ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $roles['sans'], $slug ); ?>><?php echo esc_html( $font['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Paragraphs, buttons, menus and forms. Add Regular and Bold so bold text looks right.', 'cobbleandcandle-core' ); ?></p>
				</td>
			</tr>
		</table>
		<p class="cobble-actions">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save fonts', 'cobbleandcandle-core' ); ?></button>
		</p>
	</form>
	<?php if ( '' !== $roles['display'] || '' !== $roles['sans'] ) : ?>
		<p><?php cobble_fonts_button( 'reset', __( 'Go back to the theme’s fonts', 'cobbleandcandle-core' ) ); ?></p>
		<p class="description">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: size in kilobytes, 2: the budget in kilobytes. */
					__( 'Your fonts add %1$d KB to each page. The aim is %2$d KB or less: fewer styles load faster.', 'cobbleandcandle-core' ),
					(int) round( $bytes / 1024 ),
					(int) round( COBBLE_FONTS_BUDGET / 1024 )
				)
			);
			echo $bytes > COBBLE_FONTS_BUDGET ? ' ' . esc_html__( 'That is over the aim, so consider removing a style or a font.', 'cobbleandcandle-core' ) : '';
			?>
		</p>
	<?php endif; ?>

	<h3><?php esc_html_e( 'Fonts on your site', 'cobbleandcandle-core' ); ?></h3>
	<?php if ( ! $installed ) : ?>
		<p class="description"><?php esc_html_e( 'None yet. Add one from the library below.', 'cobbleandcandle-core' ); ?></p>
	<?php else : ?>
		<table class="widefat striped cobble-fonts-table" style="max-width:900px">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Font', 'cobbleandcandle-core' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Styles', 'cobbleandcandle-core' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Used for', 'cobbleandcandle-core' ); ?></th>
				<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'cobbleandcandle-core' ); ?></span></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $installed as $slug => $font ) : ?>
				<?php
				$labels = array();
				$size   = 0;
				foreach ( $font['faces'] as $face ) {
					$labels[] = cobble_font_weight_label( $face['weight'] ) . ( 'italic' === $face['style'] ? ' ' . __( 'italic', 'cobbleandcandle-core' ) : '' );
					$size    += (int) $face['bytes'];
				}
				$uses = array();
				if ( $roles['display'] === $slug ) {
					$uses[] = __( 'Headings', 'cobbleandcandle-core' );
				}
				if ( $roles['sans'] === $slug ) {
					$uses[] = __( 'Text', 'cobbleandcandle-core' );
				}
				?>
				<tr>
					<td><strong><?php echo esc_html( $font['name'] ); ?></strong></td>
					<td>
						<?php echo esc_html( implode( ', ', $labels ) . ' · ' . (int) round( $size / 1024 ) . ' KB' ); ?>
						<?php if ( $size > 102400 ) : ?>
							<br><span class="description"><?php esc_html_e( 'Large: this font alone is over 100 KB. Regular only, or a lighter font, will load faster.', 'cobbleandcandle-core' ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $uses ? implode( ', ', $uses ) : __( 'Not used yet', 'cobbleandcandle-core' ) ); ?></td>
					<td><?php cobble_fonts_button( 'remove', __( 'Remove', 'cobbleandcandle-core' ), 'button', array( 'cobble_font' => $slug ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h3 id="cobble-font-search"><?php esc_html_e( 'Add a font from Google Fonts', 'cobbleandcandle-core' ); ?></h3>
	<form method="get" action="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>" class="cobble-font-search">
		<input type="hidden" name="page" value="cobble-setup">
		<input type="hidden" name="step" value="fonts">
		<p>
			<label for="cobble-font-q"><strong><?php esc_html_e( 'Search by name', 'cobbleandcandle-core' ); ?></strong></label><br>
			<input type="search" id="cobble-font-q" name="fq" class="regular-text" value="<?php echo esc_attr( $query ); ?>" placeholder="<?php esc_attr_e( 'For example Lora or Playfair', 'cobbleandcandle-core' ); ?>">
			<label for="cobble-font-cat" class="screen-reader-text"><?php esc_html_e( 'Style of font', 'cobbleandcandle-core' ); ?></label>
			<select id="cobble-font-cat" name="fcat">
				<option value=""><?php esc_html_e( 'Every kind', 'cobbleandcandle-core' ); ?></option>
				<?php foreach ( $categories as $key => $label ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $category, $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Search', 'cobbleandcandle-core' ); ?></button>
		</p>
	</form>
	<?php
	$results = cobble_gfonts_search( $query, $category, $page );
	if ( is_wp_error( $results ) ) :
		?>
		<div class="notice notice-error inline" role="alert"><p><?php echo esc_html( $results->get_error_message() ); ?></p></div>
		<?php
	else :
		?>
		<p class="description">
			<?php
			if ( '' === $query && '' === $category ) {
				esc_html_e( 'A few popular choices. Search to see all of them.', 'cobbleandcandle-core' );
			} else {
				echo esc_html(
					sprintf(
						/* translators: %d: number of fonts found. */
						_n( '%d font found.', '%d fonts found.', $results['total'], 'cobbleandcandle-core' ),
						$results['total']
					)
				);
			}
			?>
		</p>
		<div class="cobble-font-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px;max-width:1000px">
			<?php foreach ( $results['items'] as $slug => $font ) : ?>
				<?php
				$have     = isset( $installed[ $slug ] );
				$upright  = array_values( array_filter( $font['v'], static fn( $style ) => 'i' !== substr( $style, -1 ) ) );
				$defaults = cobble_gfonts_default_styles( $font['v'] );
				$has_ital = (bool) array_filter( $font['v'], static fn( $style ) => 'i' === substr( $style, -1 ) );
				?>
				<div class="cobble-font-card" style="background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px">
					<?php if ( '' !== $font['preview'] ) : ?>
						<img src="<?php echo esc_url( $font['preview'] ); ?>" alt="<?php echo esc_attr( sprintf( /* translators: %s: font name. */ __( '%s, sample text', 'cobbleandcandle-core' ), $font['name'] ) ); ?>" loading="lazy" style="max-width:100%;height:40px;object-fit:contain;object-position:left">
					<?php endif; ?>
					<p style="margin:6px 0"><strong><?php echo esc_html( $font['name'] ); ?></strong> <span class="description"><?php echo esc_html( $categories[ $font['cat'] ] ?? '' ); ?></span></p>
					<?php if ( $have ) : ?>
						<p class="description"><?php esc_html_e( 'Already on your site.', 'cobbleandcandle-core' ); ?></p>
					<?php else : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="cobble_fonts">
							<input type="hidden" name="cobble_do" value="install">
							<input type="hidden" name="cobble_font" value="<?php echo esc_attr( $slug ); ?>">
							<?php cobble_fonts_nonce(); ?>
							<fieldset>
								<legend class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: font name. */ __( 'Styles of %s to add', 'cobbleandcandle-core' ), $font['name'] ) ); ?></legend>
								<?php foreach ( $upright as $style ) : ?>
									<label style="display:inline-block;margin:0 10px 4px 0">
										<input type="checkbox" name="cobble_weights[]" value="<?php echo esc_attr( $style ); ?>" <?php checked( in_array( $style, $defaults, true ) ); ?>>
										<?php echo esc_html( cobble_font_weight_label( (int) $style ) ); ?>
									</label>
								<?php endforeach; ?>
								<?php if ( $has_ital ) : ?>
									<br><label><input type="checkbox" name="cobble_italics" value="1"> <?php esc_html_e( 'Also add italics', 'cobbleandcandle-core' ); ?></label>
								<?php endif; ?>
							</fieldset>
							<p style="margin:8px 0 0"><button type="submit" class="button button-primary"><?php esc_html_e( 'Add this font', 'cobbleandcandle-core' ); ?></button></p>
						</form>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php if ( $results['pages'] > 1 ) : ?>
			<p class="cobble-actions" style="margin-top:14px">
				<?php
				$base = array(
					'page' => 'cobble-setup',
					'step' => 'fonts',
					'fq'   => $query,
					'fcat' => $category,
				);
				if ( $results['page'] > 1 ) {
					printf( '<a class="button" href="%s#cobble-font-search">%s</a> ', esc_url( add_query_arg( $base + array( 'fpage' => $results['page'] - 1 ), admin_url( 'options-general.php' ) ) ), esc_html__( 'Previous', 'cobbleandcandle-core' ) );
				}
				echo esc_html(
					sprintf(
						/* translators: 1: current page, 2: number of pages. */
						__( 'Page %1$d of %2$d', 'cobbleandcandle-core' ),
						$results['page'],
						$results['pages']
					)
				);
				if ( $results['page'] < $results['pages'] ) {
					printf( ' <a class="button" href="%s#cobble-font-search">%s</a>', esc_url( add_query_arg( $base + array( 'fpage' => $results['page'] + 1 ), admin_url( 'options-general.php' ) ) ), esc_html__( 'Next', 'cobbleandcandle-core' ) );
				}
				?>
			</p>
		<?php endif; ?>
	<?php endif; ?>

	<p class="cobble-actions" style="margin-top:22px">
		<a class="button" href="<?php echo esc_url( cobble_setup_url( 'look' ) ); ?>"><?php esc_html_e( 'Back', 'cobbleandcandle-core' ); ?></a>
		<a class="button" href="<?php echo esc_url( cobble_setup_url( 'content' ) ); ?>"><?php esc_html_e( 'Continue', 'cobbleandcandle-core' ); ?></a>
	</p>
	<?php
}
