<?php
/**
 * Remove the plugin's settings on delete.
 *
 * @package CobbleAndCandleDemoBar
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'cobbleandcandle_demo_bar' );
