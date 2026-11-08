<?php
/**
 * Menu details on the menu's own edit screen (Food & drink → Menus): intro, when it is served, and an ordering link for
 * that menu alone (a takeout or catering menu can order somewhere else than the restaurant does).
 *
 * @package CobbleAndCandleCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * The menu fields: meta key => [label, type, help].
 *
 * @return array<string, array{0: string, 1: string, 2: string}>
 */
function cobble_menu_term_fields() {
	return array(
		'cobble_intro'     => array( __( 'Intro', 'cobbleandcandle-core' ), 'text', __( 'One line under the menu’s name on the menu page.', 'cobbleandcandle-core' ) ),
		'cobble_served'    => array( __( 'Served', 'cobbleandcandle-core' ), 'text', __( 'When it is available, for example “Brunch · Sat and Sun, 10 am to 2 pm”. Shown under the menu’s name.', 'cobbleandcandle-core' ) ),
		'cobble_order_url' => array( __( 'Order this menu online', 'cobbleandcandle-core' ), 'url', __( 'Optional. A link for ordering from this menu only (Toast, ChowNow, DoorDash, ezCater and so on). Leave empty to use each location’s ordering links.', 'cobbleandcandle-core' ) ),
	);
}

/**
 * Fields on the "Add menu" form.
 */
function cobble_menu_term_add_fields() {
	wp_nonce_field( 'cobble_menu_term', 'cobble_menu_term_nonce' );
	foreach ( cobble_menu_term_fields() as $key => list( $label, $type, $help ) ) {
		?>
		<div class="form-field">
			<label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label>
			<input type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>" value="">
			<p><?php echo esc_html( $help ); ?></p>
		</div>
		<?php
	}
}
add_action( 'cobble_menu_add_form_fields', 'cobble_menu_term_add_fields' );

/**
 * Fields on the "Edit menu" form.
 *
 * @param WP_Term $term Menu being edited.
 */
function cobble_menu_term_edit_fields( $term ) {
	wp_nonce_field( 'cobble_menu_term', 'cobble_menu_term_nonce' );
	foreach ( cobble_menu_term_fields() as $key => list( $label, $type, $help ) ) {
		?>
		<tr class="form-field">
			<th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<input type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $key ); ?>" id="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( (string) get_term_meta( $term->term_id, $key, true ) ); ?>" class="large-text">
				<p class="description"><?php echo esc_html( $help ); ?></p>
			</td>
		</tr>
		<?php
	}
}
add_action( 'cobble_menu_edit_form_fields', 'cobble_menu_term_edit_fields' );

/**
 * Save the menu fields.
 *
 * @param int $term_id Menu term ID.
 */
function cobble_menu_term_save( $term_id ) {
	if ( ! isset( $_POST['cobble_menu_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cobble_menu_term_nonce'] ) ), 'cobble_menu_term' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}
	foreach ( cobble_menu_term_fields() as $key => list( , $type ) ) {
		$value = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized just below by type.
		$value = is_scalar( $value ) ? (string) $value : '';
		$value = 'url' === $type ? esc_url_raw( $value ) : sanitize_text_field( $value );
		if ( 'url' === $type && '' !== $value && ! cobble_is_web_link( $value ) ) {
			$value = ''; // Only http(s) links.
		}
		update_term_meta( $term_id, $key, $value );
	}
}
add_action( 'created_cobble_menu', 'cobble_menu_term_save' );
add_action( 'edited_cobble_menu', 'cobble_menu_term_save' );
