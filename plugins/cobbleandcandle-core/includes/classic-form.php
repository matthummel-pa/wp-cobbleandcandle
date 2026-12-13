<?php
/**
 * A plain form instead of the block editor, for post types whose whole content is a handful of fields (a dish: its name,
 * description, price, diet and so on). The fields come from the same list the editor sidebar used
 * (cobble_field_schema()), so the front end and the saved data do not change. The form sits under the title, where the
 * editing area was. The sidebar keeps what is not a field: the menu and section, the photo and the publish box.
 *
 * Which post types use it, and how their fields are grouped, is cobble_classic_form_types().
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The post types that use the plain form, and how each one is laid out.
 *
 * @return array<string, array<string, mixed>>
 */
function cobble_classic_form_types() {
	/**
	 * Post types edited with the plain form instead of the block editor. Return an empty array, or remove an entry, to
	 * give a type back to the block editor.
	 *
	 * Each entry: heading, intro, description (label for the summary box, saved as the excerpt), summary_help, editor (a
	 * label to also show a rich text editor for the post content), groups (a list of [title, [meta keys], note], or
	 * "schema" for one group per panel of the field list), collapsible, trim (drop empty trailing paragraphs) and order
	 * (whether to show the "Order" field).
	 *
	 * @param array<string, array<string, mixed>> $types Post type => layout.
	 */
	return (array) apply_filters(
		'cobble_classic_form_types',
		array(
			'cobble_menu_item' => array(
				'heading'     => __( 'Dish details', 'cobbleandcandle-core' ),
				'intro'       => __( 'Describe the dish and set its price, diet and allergens. Choose its menu and section on the right.', 'cobbleandcandle-core' ),
				'description' => __( 'Description (shown under the dish’s name)', 'cobbleandcandle-core' ),
				'summary_help' => __( 'A line or two: the main ingredients. Short reads best on the menu.', 'cobbleandcandle-core' ),
				'groups'      => array(
					array(
						__( 'Price', 'cobbleandcandle-core' ),
						array( 'cobble_price', 'cobble_variants' ),
						__( 'One price, or several sizes (a glass and a bottle, a starter and a main).', 'cobbleandcandle-core' ),
					),
					array(
						__( 'Diet and allergens', 'cobbleandcandle-core' ),
						array( 'cobble_diet', 'cobble_allergens', 'cobble_calories' ),
						__( 'Guests filter the menu by these. A dish with nothing ticked has no allergen information; it is not marked allergen-free.', 'cobbleandcandle-core' ),
					),
					array(
						__( 'On the menu', 'cobbleandcandle-core' ),
						array( 'cobble_flag', 'cobble_chef_pick', 'cobble_soldout', 'cobble_available_at' ),
						__( 'Highlight the dish, take it off for the day, or serve it at some locations only.', 'cobbleandcandle-core' ),
					),
				),
				'hints'       => array(
					'cobble_price'    => __( 'Write it as you want it shown, for example $24 or 12.50.', 'cobbleandcandle-core' ),
					'cobble_calories' => __( 'Shown only if “Show calories” is on in the Full Menu block.', 'cobbleandcandle-core' ),
					'cobble_flag'     => __( 'A short label on the dish, such as “New” or “House favourite”.', 'cobbleandcandle-core' ),
					'cobble_chef_pick' => __( 'Adds it to the Chef’s picks cards at the top of the menu.', 'cobbleandcandle-core' ),
					'cobble_soldout'  => __( 'Greys the dish out and adds “Sold out today”. Untick it tomorrow.', 'cobbleandcandle-core' ),
					'menu_order'      => __( 'Lower numbers come first. Dishes with the same number are listed by name.', 'cobbleandcandle-core' ),
				),
				'order'       => true,
			),
			'cobble_room'      => array(
				'heading'      => __( 'Room details', 'cobbleandcandle-core' ),
				'intro'        => __( 'Fill in what you have. A detail you leave empty does not show on the room page. Photos, policies and questions help guests decide.', 'cobbleandcandle-core' ),
				'description'  => __( 'Summary (one line shown on room cards and under the room’s name)', 'cobbleandcandle-core' ),
				'summary_help' => __( 'The feel of the room in a sentence or two. The full description goes below.', 'cobbleandcandle-core' ),
				'editor'       => __( 'Description', 'cobbleandcandle-core' ),
				'groups'       => 'schema',
				'collapsible'  => true,
				'trim'         => true,
			),
			'cobble_event'     => array(
				'heading'     => __( 'Event details', 'cobbleandcandle-core' ),
				'intro'       => __( 'Fill in what you have. A detail you leave empty does not show on the event page.', 'cobbleandcandle-core' ),
				'description' => __( 'Summary (one line shown on event cards and in search results)', 'cobbleandcandle-core' ),
				'summary_help' => __( 'One or two sentences. The full description goes below.', 'cobbleandcandle-core' ),
				'editor'      => __( 'Description', 'cobbleandcandle-core' ),
				'groups'      => 'schema', // One card per group in the event field list (cobble_field_schema()).
				'collapsible' => true,
				'trim'        => true,
			),
		)
	);
}

/**
 * The layout for a post type, or null when it keeps the block editor.
 *
 * @param string $post_type Post type.
 * @return array<string, mixed>|null
 */
function cobble_classic_form_layout( $post_type ) {
	$types = cobble_classic_form_types();
	return isset( $types[ $post_type ] ) && is_array( $types[ $post_type ] ) ? $types[ $post_type ] : null;
}

/**
 * Turn the block editor off for those types.
 *
 * @param bool   $use       Whether the post type uses the block editor.
 * @param string $post_type Post type.
 * @return bool
 */
function cobble_classic_form_no_blocks( $use, $post_type ) {
	return cobble_classic_form_layout( (string) $post_type ) ? false : $use;
}
add_filter( 'use_block_editor_for_post_type', 'cobble_classic_form_no_blocks', 10, 2 );

/**
 * These types have no body: take away the empty editing area (the block editor needed it, the plain form does not).
 */
function cobble_classic_form_supports() {
	foreach ( array_keys( cobble_classic_form_types() ) as $post_type ) {
		if ( post_type_exists( $post_type ) ) {
			remove_post_type_support( $post_type, 'editor' );
		}
	}
}
add_action( 'init', 'cobble_classic_form_supports', 20 );

/**
 * Tidy the sidebar: the form replaces the raw custom fields box, the excerpt box and the page attributes box (its Template
 * picker only listed the theme's own templates, and its Order field is in the form).
 *
 * @param string $post_type Post type.
 */
function cobble_classic_form_boxes( $post_type ) {
	if ( ! cobble_classic_form_layout( (string) $post_type ) ) {
		return;
	}
	foreach ( array( 'postcustom', 'postexcerpt', 'pageparentdiv', 'slugdiv', 'postimagediv' ) as $box ) {
		remove_meta_box( $box, $post_type, 'normal' );
		remove_meta_box( $box, $post_type, 'side' );
	}
}
add_action( 'add_meta_boxes', 'cobble_classic_form_boxes', 20 );

/**
 * Show the Menus and Menu sections boxes by default (WordPress keeps nothing hidden for them, but a stray saved setting
 * should not hide the one place a dish is put on a menu).
 *
 * @param string[]  $hidden Box IDs hidden by default.
 * @param WP_Screen $screen Current screen.
 * @return string[]
 */
function cobble_classic_form_visible_boxes( $hidden, $screen ) {
	if ( cobble_classic_form_layout( (string) $screen->post_type ) ) {
		$hidden = array_values( array_diff( $hidden, array( 'postexcerpt' ) ) );
	}
	return $hidden;
}
add_filter( 'default_hidden_meta_boxes', 'cobble_classic_form_visible_boxes', 10, 2 );

/**
 * Hide the Template picker for these types (the block editor offers it too).
 */
function cobble_classic_form_no_templates() {
	foreach ( array_keys( cobble_classic_form_types() ) as $post_type ) {
		add_filter( "theme_{$post_type}_templates", '__return_empty_array' );
	}
}
add_action( 'init', 'cobble_classic_form_no_templates' );

/**
 * The form script and styles, on those screens only.
 *
 * @param string $hook Admin page hook.
 */
function cobble_classic_form_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || ! cobble_classic_form_layout( (string) $screen->post_type ) ) {
		return;
	}
	wp_enqueue_media(); // The photo field opens the media library.
	wp_enqueue_style( 'cobble-classic-form', COBBLE_CORE_URL . 'assets/classic-form.css', array(), COBBLE_CORE_VERSION );
	wp_enqueue_script( 'cobble-classic-form', COBBLE_CORE_URL . 'assets/classic-form.js', array(), COBBLE_CORE_VERSION, true );
	wp_localize_script(
		'cobble-classic-form',
		'cobbleClassicForm',
		array(
			'choose' => __( 'Choose a photo', 'cobbleandcandle-core' ),
			'use'    => __( 'Use this photo', 'cobbleandcandle-core' ),
			'add'    => __( 'Choose photo', 'cobbleandcandle-core' ),
			'change' => __( 'Change photo', 'cobbleandcandle-core' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'cobble_classic_form_assets' );

/**
 * One control: its label and input. $name and $id are already built (repeater rows have an index in them).
 *
 * @param string               $name  Input name.
 * @param string               $id    Input id.
 * @param array<string, mixed> $field Field definition from cobble_field_schema().
 * @param mixed                $value Current value.
 */
function cobble_classic_form_control( $name, $id, array $field, $value ) {
	$type  = (string) $field['type'];
	$label = (string) $field['label'];
	$wide  = in_array( $type, array( 'textarea', 'list', 'checkboxes', 'locations' ), true ) ? ' cobble-cf-field--wide' : '';
	$help  = ! empty( $field['help'] ) ? (string) $field['help'] : '';
	$desc  = $help ? ' aria-describedby="' . esc_attr( $id . '_h' ) . '"' : '';
	?>
	<div class="cobble-cf-field cobble-cf-field--<?php echo esc_attr( $type . $wide ); ?>"<?php echo 'locations' === $type && ! cobble_is_pro() ? ' hidden' : ''; ?>>
		<?php if ( 'boolean' === $type ) : ?>
			<label for="<?php echo esc_attr( $id ); ?>"><input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1"<?php echo $desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr above. ?> <?php checked( ! empty( $value ) ); ?>> <span><?php echo esc_html( $label ); ?></span></label>
		<?php elseif ( 'checkboxes' === $type || 'locations' === $type ) : ?>
			<?php
			$options = 'locations' === $type ? array() : (array) $field['options'];
			if ( 'locations' === $type ) {
				foreach ( cobble_get_locations() as $place ) {
					$options[ (string) $place->ID ] = cobble_plain_title( $place );
				}
			}
			$chosen = array_map( 'strval', (array) $value );
			?>
			<fieldset class="cobble-cf-checks">
				<legend><?php echo esc_html( $label ); ?></legend>
				<?php foreach ( $options as $key => $text ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( $name . '[]' ); ?>" value="<?php echo esc_attr( (string) $key ); ?>" <?php checked( in_array( (string) $key, $chosen, true ) ); ?>> <?php echo esc_html( (string) $text ); ?></label>
				<?php endforeach; ?>
			</fieldset>
		<?php else : ?>
			<?php if ( 'image' === $type ) : ?>
				<span class="cobble-cf-mini-l"><?php echo esc_html( $label ); ?></span>
			<?php else : ?>
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<?php endif; ?>
			<?php if ( 'textarea' === $type ) : ?>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="3" class="large-text"<?php echo $desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr above. ?>><?php echo esc_textarea( (string) $value ); ?></textarea>
			<?php elseif ( 'image' === $type ) : ?>
				<?php $image_id = (int) $value; ?>
				<div class="cobble-cf-mini" data-cobble-photo>
					<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $image_id ); ?>" data-photo-id>
					<span class="cobble-cf-mini-box" data-photo-preview>
						<?php
						if ( $image_id ) {
							echo wp_get_attachment_image( $image_id, 'thumbnail', false, array( 'alt' => '' ) ) ?: wp_get_attachment_image( $image_id, 'full', false, array( 'alt' => '' ) ); // Falls back to the full size when a small size was not made. // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core returns escaped markup.
						}
						?>
					</span>
					<span class="cobble-cf-mini-btns">
						<button type="button" class="button" data-photo-choose><?php echo $image_id ? esc_html__( 'Change photo', 'cobbleandcandle-core' ) : esc_html__( 'Choose photo', 'cobbleandcandle-core' ); ?></button>
						<button type="button" class="button-link button-link-delete" data-photo-remove <?php echo $image_id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove photo', 'cobbleandcandle-core' ); ?></button>
					</span>
					<span data-photo-empty hidden></span>
				</div>
			<?php elseif ( 'location' === $type ) : ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"<?php echo $desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr above. ?>>
					<option value="0"><?php esc_html_e( '— Choose —', 'cobbleandcandle-core' ); ?></option>
					<?php foreach ( cobble_get_locations() as $place ) : ?>
						<option value="<?php echo esc_attr( (string) $place->ID ); ?>" <?php selected( (int) $value, (int) $place->ID ); ?>><?php echo esc_html( cobble_plain_title( $place ) ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php elseif ( 'select' === $type ) : ?>
				<?php $current = '' !== (string) $value ? (string) $value : (string) ( $field['default'] ?? '' ); ?>
				<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>"<?php echo $desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr above. ?>>
					<?php foreach ( (array) $field['options'] as $option => $text ) : ?>
						<option value="<?php echo esc_attr( (string) $option ); ?>" <?php selected( $current, (string) $option ); ?>><?php echo esc_html( (string) $text ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php else : ?>
				<?php
				$input = array(
					'datetime' => 'datetime-local',
					'date'     => 'date',
					'time'     => 'time',
					'number'   => 'number',
					'url'      => 'url',
					'email'    => 'email',
					'tel'      => 'tel',
				)[ $type ] ?? 'text';
				?>
				<input type="<?php echo esc_attr( $input ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( is_scalar( $value ) && 0 !== $value && 0.0 !== $value ? (string) $value : '' ); ?>" class="<?php echo esc_attr( in_array( $input, array( 'text', 'url', 'email', 'tel' ), true ) ? 'large-text' : 'regular-text' ); ?>"<?php echo 'number' === $input ? ' min="0" step="1"' : ''; ?><?php echo $desc; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_attr above. ?>>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( $help ) : ?>
			<p class="description cobble-cf-hint" id="<?php echo esc_attr( $id . '_h' ); ?>"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * A repeater (sizes and prices): its rows, a blank row to copy, and the add button.
 *
 * @param string               $key   Meta key.
 * @param array<string, mixed> $field Field definition.
 * @param mixed                $value Saved rows.
 */
function cobble_classic_form_list( $key, array $field, $value ) {
	$rows  = array_values( array_filter( (array) $value, 'is_array' ) );
	$blank = array_fill_keys( array_keys( $field['fields'] ), '' );
	$row   = static function ( $index, array $values ) use ( $key, $field ) {
		?>
		<fieldset class="cobble-cf-row">
			<legend class="screen-reader-text"><?php echo esc_html( (string) $field['label'] ); ?></legend>
			<?php foreach ( $field['fields'] as $sub => $definition ) : ?>
				<?php cobble_classic_form_control( 'cobble_f[' . $key . '][' . $index . '][' . $sub . ']', 'cobble_f_' . $key . '_' . $index . '_' . $sub, $definition, $values[ $sub ] ?? '' ); ?>
			<?php endforeach; ?>
			<button type="button" class="button-link button-link-delete" data-remove><?php esc_html_e( 'Remove', 'cobbleandcandle-core' ); ?><span class="screen-reader-text"> <?php echo esc_html( (string) $field['label'] ); ?></span></button>
		</fieldset>
		<?php
	};
	?>
	<div class="cobble-cf-field cobble-cf-field--list cobble-cf-field--wide" data-cobble-list data-next="<?php echo esc_attr( (string) count( $rows ) ); ?>">
		<p class="cobble-cf-list-l"><?php echo esc_html( (string) $field['label'] ); ?></p>
		<div data-rows>
			<?php foreach ( $rows as $index => $values ) : ?>
				<?php $row( $index, $values ); ?>
			<?php endforeach; ?>
		</div>
		<template>
			<?php $row( '__i__', $blank ); ?>
		</template>
		<button type="button" class="button" data-add><?php echo esc_html( (string) ( $field['add'] ?? __( 'Add', 'cobbleandcandle-core' ) ) ); ?></button>
	</div>
	<?php
}

/**
 * Whether the current user may see and change a field. Fields marked private (calendar links with secret tokens) are for
 * editors only, the same rule the REST meta uses.
 *
 * @param array<string, mixed> $field Field definition.
 * @return bool
 */
function cobble_classic_form_field_allowed( array $field ) {
	return empty( $field['private'] ) || current_user_can( 'edit_others_posts' );
}

/**
 * Every field of a post type, by meta key (from the editor sidebar's field list).
 *
 * @param string $post_type Post type.
 * @return array<string, array<string, mixed>>
 */
function cobble_classic_form_fields( $post_type ) {
	$fields = array();
	foreach ( (array) ( cobble_field_schema()[ $post_type ] ?? array() ) as $panel ) {
		foreach ( $panel['fields'] as $key => $field ) {
			$fields[ $key ] = $field;
		}
	}
	return $fields;
}

/**
 * The groups of a layout as [title, meta keys, note, open] lists. "schema" turns each panel of the field list into a group.
 *
 * @param array<string, mixed> $layout    Layout.
 * @param WP_Post|null         $post      Post being edited (to open the groups that already have details).
 * @param string               $post_type Post type.
 * @return array<int, array{0: string, 1: array<int, string>, 2: string, 3: bool}>
 */
function cobble_classic_form_groups( array $layout, $post, $post_type ) {
	if ( 'schema' !== $layout['groups'] ) {
		return array_map(
			static function ( $group ) {
				return array( (string) $group[0], (array) $group[1], (string) ( $group[2] ?? '' ), true );
			},
			(array) $layout['groups']
		);
	}
	$out = array();
	foreach ( (array) ( cobble_field_schema()[ $post_type ] ?? array() ) as $position => $panel ) {
		$filled = false;
		foreach ( $panel['fields'] as $key => $field ) {
			$saved = $post ? get_post_meta( $post->ID, $key, true ) : '';
			if ( ! empty( $saved ) && ( empty( $field['default'] ) || $saved !== $field['default'] ) ) {
				$filled = true;
			}
		}
		$out[] = array( (string) $panel['title'], array_keys( $panel['fields'] ), '', $position < 2 || $filled );
	}
	return $out;
}

/**
 * Print the form under the title.
 *
 * @param WP_Post $post Post being edited.
 */
function cobble_classic_form_render( $post ) {
	$layout = $post ? cobble_classic_form_layout( $post->post_type ) : null;
	if ( ! $layout ) {
		return;
	}
	$fields = cobble_classic_form_fields( $post->post_type );
	wp_nonce_field( 'cobble_classic_form_' . $post->post_type, 'cobble_classic_form_nonce' );
	?>
	<div class="cobble-classic-form">
		<h2><?php echo esc_html( (string) $layout['heading'] ); ?></h2>
		<?php if ( ! empty( $layout['intro'] ) ) : ?>
			<p class="description"><?php echo esc_html( (string) $layout['intro'] ); ?></p>
		<?php endif; ?>
		<?php $photo_id = (int) get_post_thumbnail_id( $post ); ?>
		<div class="cobble-cf-sec cobble-cf-top">
			<div class="cobble-cf-photo" data-cobble-photo>
				<p class="cobble-cf-photo-l" id="cobble_photo_l"><?php esc_html_e( 'Photo', 'cobbleandcandle-core' ); ?></p>
				<input type="hidden" name="cobble_photo" value="<?php echo esc_attr( (string) $photo_id ); ?>" data-photo-id>
				<div class="cobble-cf-photo-frame">
				<div class="cobble-cf-photo-box" data-photo-preview>
					<?php
					if ( $photo_id ) {
						echo wp_get_attachment_image( $photo_id, 'medium', false, array( 'alt' => '' ) ) ?: wp_get_attachment_image( $photo_id, 'full', false, array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core returns escaped markup.
					}
					?>
				</div>
				<p class="cobble-cf-photo-empty" data-photo-empty <?php echo $photo_id ? 'hidden' : ''; ?>><?php esc_html_e( 'No photo yet', 'cobbleandcandle-core' ); ?></p>
				</div>
				<p class="cobble-cf-photo-btns">
					<button type="button" class="button" data-photo-choose aria-describedby="cobble_photo_l"><?php echo $photo_id ? esc_html__( 'Change photo', 'cobbleandcandle-core' ) : esc_html__( 'Choose photo', 'cobbleandcandle-core' ); ?></button>
					<button type="button" class="button-link button-link-delete" data-photo-remove <?php echo $photo_id ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove photo', 'cobbleandcandle-core' ); ?></button>
				</p>
			</div>
			<?php if ( ! empty( $layout['description'] ) ) : ?>
				<div class="cobble-cf-desc">
					<label for="excerpt"><?php echo esc_html( (string) $layout['description'] ); ?></label>
					<?php // The field WordPress itself saves as the excerpt (its own excerpt box is removed). ?>
					<textarea id="excerpt" name="excerpt" rows="5" class="large-text" aria-describedby="excerpt_h" data-count><?php echo esc_textarea( (string) $post->post_excerpt ); ?></textarea>
					<p class="description cobble-cf-hint" id="excerpt_h"><?php echo esc_html( (string) ( $layout['summary_help'] ?? '' ) ); ?> <span data-count-out></span></p>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( ! empty( $layout['editor'] ) ) : ?>
			<div class="cobble-cf-sec cobble-cf-editor">
				<label class="cobble-cf-editor-l" for="content"><?php echo esc_html( (string) $layout['editor'] ); ?></label>
				<?php
				// The post's content, written here because the post type's own editor is turned off (it would sit below the form).
				wp_editor(
					(string) $post->post_content,
					'content',
					array(
						'textarea_name' => 'content',
						'media_buttons' => false,
						'teeny'         => true,
						'textarea_rows' => 10,
					)
				);
				?>
			</div>
		<?php endif; ?>
		<?php foreach ( cobble_classic_form_groups( $layout, $post, $post->post_type ) as $group ) : ?>
			<?php
			$title = $group[0];
			$keys  = $group[1];
			$tag   = ! empty( $layout['collapsible'] ) ? 'details' : 'fieldset';
			$head  = ! empty( $layout['collapsible'] ) ? 'summary' : 'legend';
			?>
			<<?php echo esc_html( $tag ); ?> class="cobble-cf-sec cobble-cf-group"<?php echo 'details' === $tag && $group[3] ? ' open' : ''; ?>>
				<<?php echo esc_html( $head ); ?>><?php echo esc_html( (string) $title ); ?></<?php echo esc_html( $head ); ?>>
				<?php if ( '' !== $group[2] ) : ?>
					<p class="description cobble-cf-group-d"><?php echo esc_html( $group[2] ); ?></p>
				<?php endif; ?>
				<div class="cobble-cf-fields">
					<?php foreach ( (array) $keys as $key ) : ?>
						<?php
						if ( ! isset( $fields[ $key ] ) || ! cobble_classic_form_field_allowed( $fields[ $key ] ) ) {
							continue;
						}
						$field = $fields[ $key ];
						if ( ! empty( $layout['hints'][ $key ] ) ) {
							$field['help'] = $layout['hints'][ $key ];
						}
						if ( 'list' === $field['type'] ) {
							cobble_classic_form_list( $key, $field, get_post_meta( $post->ID, $key, true ) );
						} else {
							cobble_classic_form_control( 'cobble_f[' . $key . ']', 'cobble_f_' . $key, $field, get_post_meta( $post->ID, $key, true ) );
						}
						?>
					<?php endforeach; ?>
					<?php $last = cobble_classic_form_groups( $layout, $post, $post->post_type ); ?>
					<?php if ( ! empty( $layout['order'] ) && end( $last )[0] === $title ) : ?>
						<div class="cobble-cf-field">
							<label for="menu_order"><?php esc_html_e( 'Order in its section (1 comes first)', 'cobbleandcandle-core' ); ?></label>
							<input type="number" id="menu_order" name="menu_order" value="<?php echo esc_attr( (string) (int) $post->menu_order ); ?>" step="1" class="regular-text" aria-describedby="menu_order_h">
							<p class="description cobble-cf-hint" id="menu_order_h"><?php echo esc_html( (string) ( $layout['hints']['menu_order'] ?? '' ) ); ?></p>
						</div>
					<?php endif; ?>
				</div>
			</<?php echo esc_html( $tag ); ?>>
		<?php endforeach; ?>
	</div>
	<?php
}
add_action( 'edit_form_after_title', 'cobble_classic_form_render' );

/**
 * A repeater row with nothing filled in is dropped.
 *
 * @param mixed $row Posted row.
 * @return bool
 */
function cobble_classic_form_row_filled( $row ) {
	foreach ( (array) $row as $cell ) {
		if ( ! empty( $cell ) && '' !== trim( (string) $cell ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Save the form into the post's meta, sanitized by the same rules as the editor sidebar.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function cobble_classic_form_save( $post_id, $post ) {
	if ( ! $post || ! cobble_classic_form_layout( $post->post_type ) || ! isset( $_POST['cobble_classic_form_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cobble_classic_form_nonce'] ) ), 'cobble_classic_form_' . $post->post_type ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( isset( $_POST['cobble_photo'] ) ) {
		$photo = absint( wp_unslash( $_POST['cobble_photo'] ) );
		// Only a real image from the media library can be the photo.
		if ( $photo && wp_attachment_is_image( $photo ) && current_user_can( 'read_post', $photo ) ) {
			set_post_thumbnail( $post_id, $photo );
		} elseif ( ! $photo ) {
			delete_post_thumbnail( $post_id );
		}
	}
	// Every value is sanitized per field below by cobble_sanitize_field(); an unticked box or removed row simply is not posted.
	$posted = isset( $_POST['cobble_f'] ) && is_array( $_POST['cobble_f'] ) ? wp_unslash( $_POST['cobble_f'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$layout = cobble_classic_form_layout( $post->post_type );
	$fields = cobble_classic_form_fields( $post->post_type );
	foreach ( cobble_classic_form_groups( $layout, $post, $post->post_type ) as $group ) {
		foreach ( (array) $group[1] as $key ) {
			if ( ! isset( $fields[ $key ] ) || ! cobble_classic_form_field_allowed( $fields[ $key ] ) ) {
				continue;
			}
			$field = $fields[ $key ];
			// Locked: no location checkboxes were drawn, so keep the saved value.
			if ( 'locations' === $field['type'] && ! cobble_is_pro() ) {
				continue;
			}
			$raw   = $posted[ $key ] ?? null;
			if ( 'list' === $field['type'] ) {
				$raw = array_values( array_filter( is_array( $raw ) ? $raw : array(), 'cobble_classic_form_row_filled' ) );
			} elseif ( 'boolean' === $field['type'] ) {
				$raw = ! empty( $raw );
			} elseif ( in_array( $field['type'], array( 'checkboxes', 'locations' ), true ) ) {
				$raw = is_array( $raw ) ? array_values( array_filter( $raw, 'is_scalar' ) ) : array();
			} else {
				$raw = is_scalar( $raw ) ? (string) $raw : '';
			}
			update_post_meta( $post_id, $key, cobble_sanitize_field( $raw, $field ) );
		}
	}
}
add_action( 'save_post', 'cobble_classic_form_save', 10, 2 );

/**
 * The dish list: a photo column, so a menu can be checked at a glance.
 *
 * @param string[] $columns Columns.
 * @return string[]
 */
function cobble_classic_form_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'cb' === $key ) {
			$out['cobble_photo'] = '<span class="screen-reader-text">' . esc_html__( 'Photo', 'cobbleandcandle-core' ) . '</span>';
		}
		if ( 'title' === $key ) {
			$out['cobble_price'] = esc_html__( 'Price', 'cobbleandcandle-core' );
		}
	}
	return $out;
}
add_filter( 'manage_cobble_menu_item_posts_columns', 'cobble_classic_form_columns' );

/**
 * Fill the photo and price columns.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function cobble_classic_form_column( $column, $post_id ) {
	if ( 'cobble_photo' === $column ) {
		$image = get_the_post_thumbnail(
			$post_id,
			array( 56, 56 ),
			array(
				'alt'   => '',
				'class' => 'cobble-cf-thumb',
			)
		);
		echo $image ? wp_kses_post( $image ) : '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__( 'No photo', 'cobbleandcandle-core' ) . '</span>';
	} elseif ( 'cobble_price' === $column ) {
		$price = (string) get_post_meta( $post_id, 'cobble_price', true );
		echo '' !== $price ? esc_html( $price ) : '<span aria-hidden="true">&mdash;</span>';
	}
}
add_action( 'manage_cobble_menu_item_posts_custom_column', 'cobble_classic_form_column', 10, 2 );

/**
 * Keep the photo and price columns narrow.
 *
 * @param string $hook Admin page hook.
 */
function cobble_classic_form_list_css( $hook ) {
	$screen = get_current_screen();
	if ( 'edit.php' === $hook && $screen && 'cobble_menu_item' === $screen->post_type ) {
		wp_add_inline_style( 'list-tables', '.column-cobble_photo{width:64px}.cobble-cf-thumb{width:56px;height:56px;object-fit:cover;border-radius:4px;display:block}.column-cobble_price{width:90px}' );
	}
}
add_action( 'admin_enqueue_scripts', 'cobble_classic_form_list_css' );

/**
 * The classic editor adds an empty paragraph after content that ended in blank lines (every post made with blocks does).
 * Drop trailing empty paragraphs on save for the types that ask for it, so there is no gap under the description.
 *
 * @param array<string, mixed> $data Post data about to be saved.
 * @return array<string, mixed>
 */
function cobble_classic_form_trim_content( $data ) {
	$layout = cobble_classic_form_layout( (string) ( $data['post_type'] ?? '' ) );
	if ( $layout && ! empty( $layout['trim'] ) && ! empty( $data['post_content'] ) ) {
		$data['post_content'] = (string) preg_replace( '/(?:\s*<p>(?:&nbsp;|\s)*<\/p>)+\s*$/', '', (string) $data['post_content'] );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'cobble_classic_form_trim_content' );
