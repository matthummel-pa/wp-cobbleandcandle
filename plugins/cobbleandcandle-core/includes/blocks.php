<?php
/**
 * Blocks: every blocks/<name>/block.json in this plugin is registered here (block registration is
 * plugin territory). Each is a dynamic block; its markup comes from the active theme through the
 * `cobble_render_block` filter (Cobble & Candle renders them with Blade views). Without a theme that
 * renders them, a data block prints nothing on the front end and a short note in the editor; a content
 * block (one with inner blocks) prints its own inner blocks, so its copy survives a theme switch.
 *
 * Every block has its own React editor (block.json names an editorScript, source in blocks/<name>/),
 * built by @wordpress/scripts into build/<name>/ and registered from there. The generic no-build editor
 * (assets/blocks-editor.js) was retired in 1.11.0, so the plugin needs `npm run build` (the release zips
 * always include it).
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block folders: name => absolute path.
 *
 * @return array<string, string>
 */
function cobble_block_dirs() {
	$dirs  = array();
	$files = glob( COBBLE_CORE_DIR . 'blocks/*/block.json' );
	foreach ( is_array( $files ) ? $files : array() as $file ) {
		$name  = basename( dirname( $file ) );
		$built = COBBLE_CORE_DIR . 'build/' . $name;
		// The build copies every block.json next to its compiled scripts; without a build, the source still registers.
		$dirs[ $name ] = is_readable( $built . '/block.json' ) ? $built : dirname( $file );
	}
	return $dirs;
}

/**
 * Whether a block folder holds a block with its own compiled editor (its block.json names an editorScript
 * and the build has the file).
 *
 * @param string               $dir  Block folder from cobble_block_dirs().
 * @param array<string, mixed> $json Its block.json.
 * @return bool
 */
function cobble_block_has_own_editor( $dir, array $json ) {
	return isset( $json['editorScript'] ) && is_readable( $dir . '/index.asset.php' );
}

/**
 * Register the blocks.
 */
function cobble_register_blocks() {
	foreach ( cobble_block_dirs() as $name => $dir ) {
		register_block_type(
			$dir,
			array(
				'render_callback' => static function ( $attributes, $content, $block ) use ( $name ) {
					// Blocks bound to the shared Interactivity store need its server state before their directives render.
					if ( ! empty( $block->block_type->supports['interactivity'] ) && ! cobble_block_is_locked( $name ) ) {
						cobble_site_interactivity_state();
					}
					return cobble_render_block( $name, (array) $attributes, (string) $content, $block );
				},
			)
		);
	}
}
add_action( 'init', 'cobble_register_blocks' );

/**
 * Whether this request is the block editor's server-side preview. Core already checked edit_post there; public REST
 * content stays clean.
 *
 * @return bool
 */
function cobble_is_block_editor_preview() {
	$route = isset( $GLOBALS['wp']->query_vars['rest_route'] ) ? (string) $GLOBALS['wp']->query_vars['rest_route'] : '';
	return defined( 'REST_REQUEST' ) && REST_REQUEST && str_contains( $route, '/block-renderer/' ) && current_user_can( 'edit_posts' );
}

/**
 * Markup for one block, from the theme.
 *
 * @param string   $name       Block folder name (e.g. hero).
 * @param array    $attributes Attributes.
 * @param string   $content    Inner blocks' HTML.
 * @param WP_Block $block      Block instance.
 * @return string
 */
function cobble_render_block( $name, array $attributes, $content, $block ) {
	// A Pro block on the free edition shows nothing to visitors, and a note in the editor preview (includes/license.php).
	if ( cobble_block_is_locked( $name ) ) {
		return cobble_is_block_editor_preview() ? cobble_locked_block_notice( $name ) : '';
	}
	/**
	 * Render a Cobble & Candle block. Return HTML; return null to fall back to nothing.
	 *
	 * @param string|null $html       Markup.
	 * @param string      $name       Block folder name.
	 * @param array       $attributes Block attributes.
	 * @param string      $content    Inner blocks' HTML.
	 * @param WP_Block    $block      Block instance.
	 */
	$html = apply_filters( 'cobble_render_block', null, $name, $attributes, $content, $block );
	if ( null !== $html ) {
		return (string) $html;
	}
	if ( cobble_is_block_editor_preview() ) {
		return '<p>' . esc_html__( 'This block needs the Cobble & Candle theme to display.', 'cobbleandcandle-core' ) . '</p>';
	}
	// A content block's copy is real inner blocks: keep it on the page under any theme.
	return '' !== trim( $content ) ? $content : '';
}

/**
 * “Cobble & Candle” block category in the inserter.
 *
 * @param array<int, array<string, mixed>> $categories Categories.
 * @return array<int, array<string, mixed>>
 */
function cobble_block_category( $categories ) {
	array_unshift(
		$categories,
		array(
			'slug'  => 'cobbleandcandle',
			'title' => __( 'Cobble & Candle', 'cobbleandcandle-core' ),
			'icon'  => null,
		)
	);
	return $categories;
}
add_filter( 'block_categories_all', 'cobble_block_category' );

/**
 * Block editor translations. Every block has its own React editor (block.json editorScript, built into build/<name>/)
 * since 1.11.0, and WordPress registers those scripts from block.json; point their translations at the plugin's
 * bundled languages/ folder too (block.json registration only looks in wp-content/languages/).
 */
function cobble_enqueue_block_editor() {
	foreach ( cobble_block_dirs() as $dir ) {
		$json = json_decode( (string) file_get_contents( $dir . '/block.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plugin file.
		if ( is_array( $json ) && cobble_block_has_own_editor( $dir, $json ) ) {
			wp_set_script_translations( generate_block_asset_handle( $json['name'], 'editorScript' ), 'cobbleandcandle-core', COBBLE_CORE_DIR . 'languages' );
		}
	}
}
add_action( 'enqueue_block_editor_assets', 'cobble_enqueue_block_editor' );
