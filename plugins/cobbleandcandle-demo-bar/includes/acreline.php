<?php
/**
 * Acreline link on the Cobble & Candle demo bar.
 *
 * @package CobbleAndCandleDemoBar
 */

defined( 'ABSPATH' ) || exit;

/**
 * Name, line, and product URL for the Acreline button.
 *
 * @return array{url: string, name: string, line: string}
 */
function cbdb_acreline() {
	return array(
		'url'  => 'https://matthummel.com/product/acreline/',
		'name' => __( 'Acreline WP Theme', 'cobbleandcandle-demo-bar' ),
		'line' => __( 'A WordPress theme for real estate agents and small teams.', 'cobbleandcandle-demo-bar' ),
	);
}

/**
 * Print the button. Called from the demo bar markup.
 */
function cbdb_acreline_button() {
	$acre = cbdb_acreline();
	?>
	<a class="demobar-cta demobar-cta-quiet" href="<?php echo esc_url( $acre['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $acre['name'] ); ?><?php echo cbdb_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG from cbdb_icon. ?><span class="sr"> <?php echo esc_html( $acre['line'] ); ?> <?php esc_html_e( '(opens in a new tab)', 'cobbleandcandle-demo-bar' ); ?></span></a>
	<?php
}

/**
 * One sentence under the bar, next to the sample-content note.
 */
function cbdb_acreline_line() {
	$acre = cbdb_acreline();
	?>
	<p class="demobar-by"><strong><?php echo esc_html( $acre['name'] ); ?>.</strong> <span class="demobar-more"><?php echo esc_html( $acre['line'] ); ?></span></p>
	<?php
}
