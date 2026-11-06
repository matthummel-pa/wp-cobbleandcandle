<?php
/**
 * Guides for the Support tab, read from the public documentation repository.
 *
 * The topic list comes from the repository's README (its guide table), plus any other top-level guide file it finds, so
 * a new or renamed guide appears without a plugin update. Each guide is fetched when an administrator first opens it,
 * turned into safe HTML here (the Markdown is never trusted: raw HTML is escaped and the result is filtered), and kept
 * for a few hours. If GitHub cannot be reached, the last good copy is shown, or the built-in help if there is none.
 *
 * Nothing runs in the background and nothing is sent about the site: each request is a plain GET for a public file.
 * Turn it off with `add_filter( 'cobble_support_remote_docs', '__return_false' )` or define COBBLE_DISABLE_REMOTE_DOCS.
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is reading the guides from the repository switched on?
 *
 * @return bool
 */
function cobble_docs_enabled() {
	if ( defined( 'COBBLE_DISABLE_REMOTE_DOCS' ) && COBBLE_DISABLE_REMOTE_DOCS ) {
		return false;
	}
	return (bool) apply_filters( 'cobble_support_remote_docs', true );
}

/**
 * The repository the guides live in, as "owner/name".
 *
 * @return string
 */
function cobble_docs_repo() {
	$repo = (string) apply_filters( 'cobble_support_docs_repo', 'matthummel-pa/wp-cobbleandcandle-docs' );
	return ( preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) && false === strpos( $repo, '..' ) ) ? $repo : 'matthummel-pa/wp-cobbleandcandle-docs';
}

/**
 * The branch to read.
 *
 * @return string
 */
function cobble_docs_branch() {
	$branch = (string) apply_filters( 'cobble_support_docs_branch', 'main' );
	return ( preg_match( '#^[A-Za-z0-9_./-]+$#', $branch ) && false === strpos( $branch, '..' ) ) ? $branch : 'main';
}

/**
 * How long a fetched guide counts as fresh, in seconds (at least five minutes).
 *
 * @return int
 */
function cobble_docs_ttl() {
	return max( 5 * MINUTE_IN_SECONDS, (int) apply_filters( 'cobble_support_docs_ttl', 6 * HOUR_IN_SECONDS ) );
}

/**
 * The public page of the repository, for "view on GitHub" links.
 *
 * @param string $file Optional file name inside the repository.
 * @return string
 */
function cobble_docs_web_url( $file = '' ) {
	$base = 'https://github.com/' . cobble_docs_repo();
	return '' === $file ? $base : $base . '/blob/' . cobble_docs_branch() . '/' . rawurlencode( $file );
}

/**
 * Download a text file. Returns the body, or a WP_Error that says why not.
 *
 * @param string $url       Address (callers pass https addresses on a fixed host).
 * @param int    $max_bytes Largest body accepted.
 * @param bool   $backoff   Whether this request takes part in the back-off. The optional file-list request does not: it
 *                          uses GitHub's API, which has a low anonymous limit, and its failure must not block the guides.
 * @return string|\WP_Error
 */
function cobble_docs_http( $url, $max_bytes = 120000, $backoff = true ) {
	// After a failed request, do not try again for ten minutes: a host that blocks outside requests, or a GitHub outage,
	// must not make every Support tab load wait for a timeout. "Check for a newer version" clears this.
	if ( $backoff && get_transient( 'cobble_docs_backoff' ) ) {
		return new WP_Error( 'cobble_docs_backoff', 'Recently failed' );
	}
	$response = wp_remote_get(
		$url,
		array(
			'timeout'             => 4,
			'redirection'         => 0,
			'reject_unsafe_urls'  => true,
			'limit_response_size' => $max_bytes + 1,
			'user-agent'          => 'CobbleAndCandleCore/' . COBBLE_CORE_VERSION,
			'headers'             => array( 'Accept' => 'text/plain, application/json' ),
		)
	);
	if ( is_wp_error( $response ) ) {
		if ( $backoff ) {
			set_transient( 'cobble_docs_backoff', 1, 10 * MINUTE_IN_SECONDS );
		}
		return $response;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code ) {
		if ( $backoff ) {
			set_transient( 'cobble_docs_backoff', 1, 10 * MINUTE_IN_SECONDS );
		}
		return new WP_Error( 'cobble_docs_http', sprintf( 'HTTP %d', $code ) );
	}
	if ( $backoff ) {
		delete_transient( 'cobble_docs_backoff' );
	}
	$body = (string) wp_remote_retrieve_body( $response );
	if ( strlen( $body ) > $max_bytes ) {
		return new WP_Error( 'cobble_docs_size', 'Too large' );
	}
	return $body;
}

/**
 * The saved guide list: { time, topics }. A small option of its own (not autoloaded) so that reading the list never
 * loads the text of any guide.
 *
 * @return array<string, mixed>
 */
function cobble_docs_index_saved() {
	$saved = get_option( 'cobble_docs_index', array() );
	return is_array( $saved ) ? $saved : array();
}

/**
 * Save the guide list.
 *
 * @param array<string, mixed> $index { time, topics }.
 */
function cobble_docs_index_save( array $index ) {
	update_option( 'cobble_docs_index', $index, false );
}

/**
 * One saved guide: { time, title, html }. Each guide is its own option (not autoloaded), so fetching one rewrites only
 * that one and a large guide cannot make a shared value too big for an object cache.
 *
 * @param string $slug Topic slug.
 * @return array<string, mixed>
 */
function cobble_docs_page_saved( $slug ) {
	$saved = get_option( 'cobble_docs_page_' . sanitize_key( $slug ), array() );
	return is_array( $saved ) ? $saved : array();
}

/**
 * Save one guide.
 *
 * @param string               $slug Topic slug.
 * @param array<string, mixed> $page { time, title, html }.
 */
function cobble_docs_page_save( $slug, array $page ) {
	update_option( 'cobble_docs_page_' . sanitize_key( $slug ), $page, false );
}

/**
 * Forget every saved guide (the list is kept) so each is fetched again as it is opened.
 */
function cobble_docs_pages_forget() {
	$known = cobble_docs_index_saved();
	foreach ( array_keys( is_array( $known['topics'] ?? null ) ? $known['topics'] : array() ) as $slug ) {
		delete_option( 'cobble_docs_page_' . sanitize_key( $slug ) );
	}
	delete_option( 'cobble_docs_store' ); // The single combined option 1.4.0 to 1.4.2 used.
}

/**
 * A guide's address inside the Support tab.
 *
 * @param string $slug Topic slug, or '' for the overview.
 * @return string
 */
function cobble_support_topic_url( $slug = '' ) {
	$url = function_exists( 'cobble_setup_url' ) ? cobble_setup_url( 'support' ) : admin_url( 'options-general.php?page=cobble-setup&step=support' );
	return '' === $slug ? $url : add_query_arg( 'topic', $slug, $url );
}

/**
 * Read the guide table of the repository's README into topics.
 *
 * @param string $readme README text.
 * @return array<string, array{title: string, summary: string}> Slug => topic, in README order.
 */
function cobble_docs_parse_index( $readme ) {
	$topics = array();
	foreach ( explode( "\n", str_replace( "\r", '', (string) $readme ) ) as $line ) {
		if ( strlen( $line ) > 600 || ! preg_match( '/^\|\s*\[([^\]]{1,80})\]\(([a-z0-9-]{1,60})\.md\)\s*\|\s*(.*?)\s*\|\s*$/', $line, $m ) ) {
			continue;
		}
		$slug = $m[2];
		if ( in_array( $slug, array( 'readme', 'support' ), true ) || isset( $topics[ $slug ] ) ) {
			continue; // The Support overview is built in; the README is this index.
		}
		$topics[ $slug ] = array(
			'title'   => wp_strip_all_tags( $m[1] ),
			'summary' => wp_strip_all_tags( preg_replace( '/\[([^\]]*)\]\([^)]*\)/', '$1', $m[3] ) ),
		);
	}
	return $topics;
}

/**
 * Guide files in the repository that the README table does not list (so a new guide still shows up).
 *
 * @return array<int, string>|null Slugs, or null when the file list could not be read (GitHub's anonymous limit is 60 an hour per address).
 */
function cobble_docs_unlisted_files() {
	$body = cobble_docs_http( 'https://api.github.com/repos/' . cobble_docs_repo() . '/git/trees/' . rawurlencode( cobble_docs_branch() ), 200000, false );
	if ( is_wp_error( $body ) ) {
		return null;
	}
	$tree  = json_decode( $body, true );
	$slugs = array();
	foreach ( is_array( $tree['tree'] ?? null ) ? $tree['tree'] : array() as $node ) {
		if ( 'blob' === ( $node['type'] ?? '' ) && preg_match( '/^([a-z0-9-]{1,60})\.md$/', (string) ( $node['path'] ?? '' ), $m ) ) {
			$slugs[] = $m[1];
		}
	}
	return $slugs;
}

/**
 * The guide list as last saved, without any request (for menus on other tabs, which must never wait on GitHub).
 *
 * @return array<string, array{title: string, summary: string}>
 */
function cobble_docs_saved_topics() {
	if ( ! cobble_docs_enabled() ) {
		return array();
	}
	$saved = cobble_docs_index_saved();
	return ( isset( $saved['topics'] ) && is_array( $saved['topics'] ) ) ? $saved['topics'] : array();
}

/**
 * The topics, newest known list. Refreshes when the saved list is older than the TTL (or when forced); if GitHub cannot
 * be reached the saved list is returned and marked stale.
 *
 * @param bool $force Fetch again now.
 * @return array{topics: array<string, array{title: string, summary: string}>, time: int, stale: bool}
 */
function cobble_docs_index( $force = false ) {
	$saved = cobble_docs_index_saved();
	$have  = isset( $saved['topics'] ) && is_array( $saved['topics'] ) && $saved['topics'];
	$time  = (int) ( $saved['time'] ?? 0 );

	if ( ! cobble_docs_enabled() ) {
		return array(
			'topics' => array(),
			'time'   => 0,
			'stale'  => false,
		);
	}
	if ( $have && ! $force && ( time() - $time ) < cobble_docs_ttl() ) {
		return array(
			'topics' => $saved['topics'],
			'time'   => $time,
			'stale'  => false,
		);
	}

	$readme = cobble_docs_http( 'https://raw.githubusercontent.com/' . cobble_docs_repo() . '/' . cobble_docs_branch() . '/README.md' );
	$topics = is_wp_error( $readme ) ? array() : cobble_docs_parse_index( $readme );
	if ( ! $topics ) {
		// Could not read it (offline, or the README changed shape): keep what we had.
		return array(
			'topics' => $have ? $saved['topics'] : array(),
			'time'   => $time,
			'stale'  => true,
		);
	}
	$extra = cobble_docs_unlisted_files();
	if ( null === $extra ) {
		// The file list could not be read: keep the extra guides we already knew about instead of dropping them.
		foreach ( $have ? $saved['topics'] : array() as $slug => $known ) {
			if ( ! isset( $topics[ $slug ] ) ) {
				$topics[ $slug ] = $known;
			}
		}
	} else {
		foreach ( $extra as $slug ) {
			if ( ! isset( $topics[ $slug ] ) && ! in_array( $slug, array( 'readme', 'support' ), true ) ) {
				$topics[ $slug ] = array(
					'title'   => ucwords( str_replace( '-', ' ', $slug ) ),
					'summary' => '',
				);
			}
		}
	}
	$topics = array_slice( $topics, 0, 40, true );

	// A guide that is no longer listed is not kept.
	foreach ( array_diff( array_keys( $have ? $saved['topics'] : array() ), array_keys( $topics ) ) as $gone ) {
		delete_option( 'cobble_docs_page_' . sanitize_key( $gone ) );
	}
	cobble_docs_index_save(
		array(
			'time'   => time(),
			'topics' => $topics,
		)
	);
	return array(
		'topics' => $topics,
		'time'   => time(),
		'stale'  => false,
	);
}

/**
 * One guide, as safe HTML. Fetches it when the saved copy is missing or older than the TTL.
 *
 * @param string $slug  Topic slug (must be in the index).
 * @param bool   $force Fetch again now.
 * @return array{title: string, html: string, time: int, stale: bool, file: string}|\WP_Error
 */
function cobble_docs_page( $slug, $force = false ) {
	$slug   = sanitize_key( $slug );
	$index  = cobble_docs_index();
	$topics = $index['topics'];
	if ( ! cobble_docs_enabled() ) {
		return new WP_Error( 'cobble_docs_off', __( 'Guides from the documentation site are turned off on this site.', 'cobbleandcandle-core' ) );
	}
	// Only files the index lists can be fetched: the slug never becomes a path of its own.
	if ( '' === $slug || ! isset( $topics[ $slug ] ) ) {
		return new WP_Error( 'cobble_docs_unknown', __( 'That guide was not found.', 'cobbleandcandle-core' ) );
	}

	$saved = cobble_docs_page_saved( $slug );
	$have  = isset( $saved['html'] ) && is_string( $saved['html'] ) && '' !== $saved['html'];
	$time  = (int) ( $saved['time'] ?? 0 );
	$file  = $slug . '.md';

	if ( $have && ! $force && ( time() - $time ) < cobble_docs_ttl() ) {
		return array(
			'title' => (string) ( $saved['title'] ?? $topics[ $slug ]['title'] ),
			'html'  => cobble_docs_localize( cobble_docs_kses( $saved['html'] ) ),
			'time'  => $time,
			'stale' => false,
			'file'  => $file,
		);
	}

	$markdown = cobble_docs_http( 'https://raw.githubusercontent.com/' . cobble_docs_repo() . '/' . cobble_docs_branch() . '/' . $file );
	$rendered = is_wp_error( $markdown ) ? null : cobble_docs_markdown( $markdown );
	if ( null !== $rendered && ( '' === trim( wp_strip_all_tags( $rendered['html'] ) ) || strlen( $rendered['html'] ) > 250000 ) ) {
		$markdown = new WP_Error( 'cobble_docs_render', 'The guide could not be converted' );
	}
	if ( is_wp_error( $markdown ) ) {
		if ( $have ) {
			return array(
				'title' => (string) ( $saved['title'] ?? $topics[ $slug ]['title'] ),
				'html'  => cobble_docs_localize( cobble_docs_kses( $saved['html'] ) ),
				'time'  => $time,
				'stale' => true,
				'file'  => $file,
			);
		}
		return new WP_Error( 'cobble_docs_fetch', __( 'The guide could not be loaded right now. Check your connection and try again.', 'cobbleandcandle-core' ) );
	}

	$title = '' !== $rendered['title'] ? $rendered['title'] : $topics[ $slug ]['title'];

	cobble_docs_page_save(
		$slug,
		array(
			'time'  => time(),
			'title' => $title,
			'html'  => $rendered['html'],
		)
	);

	return array(
		'title' => $title,
		'html'  => cobble_docs_localize( $rendered['html'] ),
		'time'  => time(),
		'stale' => false,
		'file'  => $file,
	);
}

/**
 * The HTML a guide may contain after conversion. Anything else is removed.
 *
 * @return array<string, array<string, bool>>
 */
function cobble_docs_allowed_html() {
	$heading = array(
		'id'    => true,
		'class' => true,
	);
	return array(
		'h2'         => $heading,
		'h3'         => $heading,
		'h4'         => $heading,
		'h5'         => $heading,
		'h6'         => $heading,
		'p'          => array( 'class' => true ),
		'ul'         => array( 'class' => true ),
		'ol'         => array(
			'class' => true,
			'start' => true,
		),
		'li'         => array( 'class' => true ),
		'a'          => array(
			'href'              => true,
			'class'             => true,
			'rel'               => true,
			'target'            => true,
			'data-cobble-topic' => true,
		),
		'strong'     => array(),
		'em'         => array(),
		'code'       => array(),
		'pre'        => array(
			'class'    => true,
			'tabindex' => true,
		),
		'blockquote' => array(),
		'hr'         => array(),
		'br'         => array(),
		'div'        => array(
			'class'    => true,
			'tabindex' => true,
		),
		'table'      => array( 'class' => true ),
		'thead'      => array(),
		'tbody'      => array(),
		'tr'         => array(),
		'th'         => array( 'scope' => true ),
		'td'         => array(),
		'span'       => array(
			'class'           => true,
			'aria-hidden'     => true,
			'data-cobble-i18n' => true,
		),
	);
}

/**
 * Filter converted HTML down to the allowed tags, attributes and link types.
 *
 * @param string $html HTML.
 * @return string
 */
function cobble_docs_kses( $html ) {
	return wp_kses( (string) $html, cobble_docs_allowed_html(), array( 'http', 'https', 'mailto' ) );
}

/**
 * Fill the language-neutral markers a saved guide holds ("opens in a new tab", "Done:", "To do:") with words in the
 * language of whoever is looking. They are not baked in when a guide is converted because the saved copy is shared by
 * every administrator, and each may use a different language.
 *
 * @param string $html Filtered guide HTML.
 * @return string
 */
function cobble_docs_localize( $html ) {
	$words = array(
		'new-tab' => ' ' . __( '(opens in a new tab)', 'cobbleandcandle-core' ),
		'done'    => __( 'Done:', 'cobbleandcandle-core' ) . ' ',
		'todo'    => __( 'To do:', 'cobbleandcandle-core' ) . ' ',
	);
	foreach ( $words as $key => $text ) {
		$html = str_replace( '<span class="screen-reader-text" data-cobble-i18n="' . $key . '"></span>', '<span class="screen-reader-text">' . esc_html( $text ) . '</span>', (string) $html );
	}
	return $html;
}

/**
 * A heading's anchor, like GitHub's: lower case, punctuation dropped, spaces to hyphens.
 *
 * @param string $text Heading text.
 * @return string
 */
function cobble_docs_anchor( $text ) {
	$text = strtolower( trim( preg_replace( '/[*_`]/', '', wp_strip_all_tags( (string) $text ) ) ) );
	$text = preg_replace( '/[^\p{L}\p{N}\s_-]/u', '', $text );
	$text = trim( preg_replace( '/\s/u', '-', $text ), '-' );
	return $text;
}

/**
 * Turn a link target from a guide into a safe anchor tag, or plain text if it is not a kind we allow.
 *
 * @param string $text Already-escaped link text (may hold inline markup).
 * @param string $url  Link target from the Markdown.
 * @return string
 */
function cobble_docs_link( $text, $url ) {
	$url = trim( html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ) );

	// A heading on the same page.
	if ( preg_match( '/^#([^\s]{1,120})$/', $url, $m ) ) {
		return '<a href="#docs-' . esc_attr( cobble_docs_anchor( $m[1] ) ) . '" class="cobble-docs-anchor">' . $text . '</a>';
	}

	// Another guide ("menus.md", "./menus.md#csv-import"): stays inside the Support tab.
	if ( preg_match( '#^(?:\./)?([a-z0-9-]{1,60})\.md(?:\#([^\s]{1,120}))?$#i', $url, $m ) ) {
		$slug = strtolower( $m[1] );
		$slug = in_array( $slug, array( 'readme', 'support' ), true ) ? '' : $slug;
		$href = cobble_support_topic_url( $slug ) . ( isset( $m[2] ) && '' !== $m[2] ? '#docs-' . cobble_docs_anchor( $m[2] ) : '' );
		return '<a href="' . esc_url( $href ) . '" class="cobble-docs-internal" data-cobble-topic="' . esc_attr( $slug ) . '">' . $text . '</a>';
	}

	// Another website.
	if ( preg_match( '#^https?://[^\s<>"\']+$#i', $url ) ) {
		$host = preg_replace( '/^www\./i', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
		return '<a href="' . esc_url( $url ) . '" class="cobble-docs-external" rel="noopener noreferrer" target="_blank">' . $text
			. ( '' !== $host ? ' <span class="cobble-docs-host">(' . esc_html( $host ) . ')</span>' : '' )
			. '<span class="screen-reader-text" data-cobble-i18n="new-tab"></span></a>'; // Filled in with the viewer's language by cobble_docs_localize().
	}

	if ( preg_match( '/^mailto:[^\s<>"\']+$/i', $url ) ) {
		return '<a href="' . esc_url( $url, array( 'mailto' ) ) . '">' . $text . '</a>';
	}

	return $text; // Anything else (javascript:, data:, odd relative paths) is shown as text, not a link.
}

/**
 * Bold and italic on text that has already been escaped.
 *
 * @param string $text Escaped text.
 * @return string
 */
function cobble_docs_emphasis( $text ) {
	foreach ( array(
		'/\*\*(?=\S)(.+?)(?<=\S)\*\*/s'                          => '<strong>$1</strong>',
		'/(?<![\w])__(?=\S)(.+?)(?<=\S)__(?![\w])/s'              => '<strong>$1</strong>',
		'/(?<![\w*])\*(?=[^\s*])(.+?)(?<=[^\s*])\*(?![\w*])/s'   => '<em>$1</em>',
		'/(?<![\w_])_(?=[^\s_])(.+?)(?<=[^\s_])_(?![\w_])/s'      => '<em>$1</em>',
	) as $pattern => $replacement ) {
		$done = preg_replace( $pattern, $replacement, $text );
		$text = null === $done ? $text : $done; // A pattern that gives up (null) leaves the text as it was.
	}
	return $text;
}

/**
 * Inline Markdown (code, links, bold, italic) to HTML. The text is escaped first, so raw HTML in a guide shows as text.
 *
 * @param string $text Markdown text of one paragraph, cell or list item.
 * @return string
 */
function cobble_docs_inline( $text ) {
	if ( strlen( (string) $text ) > 6000 ) {
		return esc_html( str_replace( "\x01", '', (string) $text ) ); // Too long to format safely: plain text.
	}
	$stash = array();
	$hold  = static function ( $html ) use ( &$stash ) {
		$stash[] = $html;
		return "\x01" . ( count( $stash ) - 1 ) . "\x01";
	};

	// The held-piece marker is a control character: remove any that arrive in the text so none can be forged.
	$text = str_replace( "\x01", '', (string) $text );

	// Code spans first: nothing inside them is formatted.
	$text = preg_replace_callback(
		'/(`+)(.+?)\1/s',
		static fn( $m ) => $hold( '<code>' . esc_html( trim( $m[2] ) ) . '</code>' ),
		$text
	);
	$text = esc_html( $text );

	// Images are not loaded from the repository: show the description as plain text.
	$text = preg_replace( '/!\[([^\]]*)\]\([^)]*\)/', '$1', $text );

	// Links. The finished anchor is held back so bold/italic never touches its address.
	$text = preg_replace_callback(
		'/\[([^\]]{1,300})\]\(\s*((?:[^()\s]|\([^()\s]*\)){1,300})(?:\s+(?:&quot;|&#039;).*?(?:&quot;|&#039;))?\s*\)/',
		static fn( $m ) => $hold( cobble_docs_link( cobble_docs_emphasis( $m[1] ), $m[2] ) ),
		$text
	);

	// <https://example.com> written out as an automatic link.
	$text = preg_replace_callback(
		'/&lt;(https?:\/\/[^\s&]+)&gt;/',
		static fn( $m ) => $hold( cobble_docs_link( esc_html( $m[1] ), $m[1] ) ),
		$text
	);

	$text = cobble_docs_emphasis( $text );

	// Put the held pieces back (a link's text may itself hold a code span).
	for ( $i = 0; $i < 3 && false !== strpos( $text, "\x01" ); $i++ ) {
		$text = preg_replace_callback(
			'/\x01(\d+)\x01/',
			static fn( $m ) => $stash[ (int) $m[1] ] ?? '',
			$text
		);
	}
	return $text;
}

/**
 * Is this line the start of a block that ends a paragraph?
 *
 * @param string $line Line.
 * @return bool
 */
function cobble_docs_starts_block( $line ) {
	return (bool) preg_match( '/^(\s{0,3}#{1,6}\s|\s{0,3}(```|~~~)|\s{0,3}>\s?|\s{0,3}([-*+]|\d+[.)])\s+|\s{0,3}([-*_])(\s*\4){2,}\s*$)/', $line );
}

/**
 * Build nested lists from flat items.
 *
 * @param array<int, array{indent: int, ordered: bool, text: string}> $items Items.
 * @param int                                                        $i     Position (by reference).
 * @param int                                                        $base  Indent of this level.
 * @return string
 */
function cobble_docs_build_list( array $items, &$i, $base ) {
	$ordered = $items[ $i ]['ordered'];
	$tag     = $ordered ? 'ol' : 'ul';
	$out     = '<' . $tag . ' class="cobble-docs-list">';
	$count   = count( $items );
	while ( $i < $count && $items[ $i ]['indent'] >= $base ) {
		// A deeper item belongs to the item before it; a different kind of list at the same level starts a new list.
		if ( $items[ $i ]['indent'] > $base || $items[ $i ]['ordered'] !== $ordered ) {
			break;
		}
		$text = $items[ $i ]['text'];
		$task = '';
		if ( preg_match( '/^\[( |x|X)\]\s+(.*)$/s', $text, $m ) ) {
			$done = ' ' !== $m[1];
			$task = '<span aria-hidden="true" class="cobble-docs-box">' . ( $done ? '&#9745;' : '&#9744;' ) . '</span><span class="screen-reader-text" data-cobble-i18n="' . ( $done ? 'done' : 'todo' ) . '"></span>';
			$text = $m[2];
		}
		++$i;
		$child = '';
		if ( $i < $count && $items[ $i ]['indent'] > $base ) {
			$child = cobble_docs_build_list( $items, $i, $items[ $i ]['indent'] );
		}
		$out .= '<li' . ( '' !== $task ? ' class="cobble-docs-task"' : '' ) . '>' . $task . cobble_docs_inline( $text ) . $child . '</li>';
	}
	return $out . '</' . $tag . '>';
}

/**
 * Convert a guide from Markdown to safe HTML. Handles what the guides use: headings, paragraphs, lists (nested, with task
 * boxes), tables, code blocks, quotes, rules and inline formatting. The first heading is returned as the title.
 *
 * @param string $markdown Markdown.
 * @param int    $depth    How many quotes deep this call is (internal; nesting stops at six).
 * @return array{title: string, html: string}
 */
function cobble_docs_markdown( $markdown, $depth = 0 ) {
	if ( $depth > 6 ) {
		return array(
			'title' => '',
			'html'  => '<p>' . esc_html( mb_substr( (string) $markdown, 0, 2000 ) ) . '</p>',
		); // Quotes inside quotes inside quotes: stop here.
	}
	$markdown = str_replace( array( "\r\n", "\r" ), "\n", (string) $markdown );
	$stripped = preg_replace( '/<!--.*?-->/s', '', $markdown );
	$markdown = null === $stripped ? $markdown : $stripped;
	$lines    = array_map( static fn( $line ) => strlen( $line ) > 2000 ? mb_substr( $line, 0, 2000 ) : $line, explode( "\n", $markdown ) );
	$count    = count( $lines );
	$html     = '';
	$title    = '';
	$used     = array();
	$i        = 0;

	while ( $i < $count ) {
		$line = $lines[ $i ];

		if ( '' === trim( $line ) ) {
			++$i;
			continue;
		}

		// Fenced code.
		if ( preg_match( '/^\s{0,3}(```|~~~)/', $line, $m ) ) {
			$fence = $m[1];
			$code  = array();
			for ( ++$i; $i < $count && ! preg_match( '/^\s{0,3}' . preg_quote( $fence, '/' ) . '/', $lines[ $i ] ); $i++ ) {
				$code[] = $lines[ $i ];
			}
			++$i;
			$html .= '<pre class="cobble-docs-code" tabindex="0"><code>' . esc_html( implode( "\n", $code ) ) . '</code></pre>';
			continue;
		}

		// Heading. The first level-one heading is the title; the rest sit one level down so the page keeps one h1.
		if ( preg_match( '/^\s{0,3}(#{1,6})\s+(.*?)\s*#*\s*$/', $line, $m ) ) {
			++$i;
			$level = strlen( $m[1] );
			if ( 1 === $level && '' === $title ) {
				$title = trim( wp_strip_all_tags( preg_replace( '/[*_`]/', '', $m[2] ) ) );
				continue;
			}
			$tag    = 'h' . min( 6, max( 3, $level + 1 ) );
			$anchor = cobble_docs_anchor( $m[2] );
			$anchor = '' !== $anchor ? $anchor : 'section';
			$base   = $anchor;
			$n      = 1;
			while ( isset( $used[ $anchor ] ) ) {
				$anchor = $base . '-' . $n++;
			}
			$used[ $anchor ] = true;
			$html           .= '<' . $tag . ' id="docs-' . esc_attr( $anchor ) . '">' . cobble_docs_inline( $m[2] ) . '</' . $tag . '>';
			continue;
		}

		// Rule.
		if ( preg_match( '/^\s{0,3}([-*_])(\s*\1){2,}\s*$/', $line ) ) {
			++$i;
			$html .= '<hr>';
			continue;
		}

		// Table: a row of cells, then a separator row of dashes.
		if ( false !== strpos( $line, '|' ) && $i + 1 < $count && preg_match( '/^\s*\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)*\|?\s*$/', $lines[ $i + 1 ] ) && false !== strpos( $lines[ $i + 1 ], '-' ) ) {
			$split = static function ( $row ) {
				$row   = trim( trim( $row ), '|' );
				$cells = preg_split( '/(?<!\\\\)\|/', $row );
				return array_map( static fn( $c ) => trim( str_replace( '\|', '|', $c ) ), $cells );
			};
			$head  = $split( $line );
			$i    += 2;
			$rows  = '';
			while ( $i < $count && '' !== trim( $lines[ $i ] ) && false !== strpos( $lines[ $i ], '|' ) ) {
				$rows .= '<tr>' . implode( '', array_map( static fn( $c ) => '<td>' . cobble_docs_inline( $c ) . '</td>', $split( $lines[ $i ] ) ) ) . '</tr>';
				++$i;
			}
			$html .= '<div class="cobble-docs-table" tabindex="0"><table><thead><tr>'
				. implode( '', array_map( static fn( $c ) => '<th scope="col">' . cobble_docs_inline( $c ) . '</th>', $head ) )
				. '</tr></thead><tbody>' . $rows . '</tbody></table></div>';
			continue;
		}

		// Quote.
		if ( preg_match( '/^\s{0,3}>\s?/', $line ) ) {
			$quote = array();
			while ( $i < $count && preg_match( '/^\s{0,3}>\s?(.*)$/', $lines[ $i ], $m ) ) {
				$quote[] = $m[1];
				++$i;
			}
			$inner = cobble_docs_markdown( implode( "\n", $quote ), $depth + 1 );
			$html .= '<blockquote>' . $inner['html'] . '</blockquote>';
			continue;
		}

		// List.
		if ( preg_match( '/^(\s*)([-*+]|\d+[.)])\s+(.*)$/', $line ) ) {
			$items = array();
			while ( $i < $count ) {
				if ( preg_match( '/^(\s*)([-*+]|\d+[.)])\s+(.*)$/', $lines[ $i ], $m ) ) {
					$items[] = array(
						'indent'  => min( 6, (int) floor( strlen( str_replace( "\t", '    ', $m[1] ) ) / 2 ) ),
						'ordered' => (bool) preg_match( '/^\d/', $m[2] ),
						'text'    => $m[3],
					);
					++$i;
				} elseif ( $items && preg_match( '/^\s{2,}\S/', $lines[ $i ] ) ) {
					$items[ count( $items ) - 1 ]['text'] .= ' ' . trim( $lines[ $i ] ); // A wrapped line of the same item.
					++$i;
				} elseif ( '' === trim( $lines[ $i ] ) && $i + 1 < $count && preg_match( '/^\s*([-*+]|\d+[.)])\s+/', $lines[ $i + 1 ] ) ) {
					++$i; // A blank line between items of the same list.
				} else {
					break;
				}
			}
			$pos   = 0;
			$base  = $items[0]['indent'];
			$html .= cobble_docs_build_list( $items, $pos, $base );
			while ( $pos < count( $items ) ) { // Items indented less than the first one.
				$html .= cobble_docs_build_list( $items, $pos, $items[ $pos ]['indent'] );
			}
			continue;
		}

		// Paragraph.
		$para = array( trim( $line ) );
		for ( ++$i; $i < $count && '' !== trim( $lines[ $i ] ) && ! cobble_docs_starts_block( $lines[ $i ] ); $i++ ) {
			$para[] = trim( $lines[ $i ] );
		}
		$html .= '<p>' . cobble_docs_inline( implode( ' ', $para ) ) . '</p>';
	}

	return array(
		'title' => $title,
		'html'  => cobble_docs_kses( $html ),
	);
}
