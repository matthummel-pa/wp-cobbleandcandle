<?php

/**
 * Companion plugin: an admin notice offers to install (from the copy bundled in the theme at
 * plugins/cobbleandcandle-core.zip) or activate Cobble & Candle Core, which holds the locations,
 * menus, events and booking features. The theme still renders without it.
 */

namespace App;

const CORE_PLUGIN = 'cobbleandcandle-core/cobbleandcandle-core.php';

/**
 * Path to the plugin zip bundled with the theme.
 */
function core_plugin_package(): string
{
    return get_template_directory().'/plugins/cobbleandcandle-core.zip'; // Always the parent theme's bundled copy.
}

/**
 * The oldest Core plugin this theme version works with.
 *
 * Updating the theme (Freemius) does not update the plugin, so a site can run a new theme on an old plugin.
 * Raise this whenever theme code starts to need something a released plugin lacks, and bump the plugin's
 * version in the same release. The pack step refuses a zip whose bundled plugin is older than this.
 */
const CORE_MIN_VERSION = '1.1.0';

/**
 * Whether the active Core plugin is older than this theme expects.
 */
function core_plugin_is_outdated(): bool
{
    return defined('COBBLE_CORE_VERSION') && version_compare((string) COBBLE_CORE_VERSION, CORE_MIN_VERSION, '<');
}

/**
 * Notice on admin screens while the plugin is missing or inactive.
 */
add_action('admin_notices', function () {
    if (function_exists('cobble_get_locations') || ! current_user_can('activate_plugins')) {
        return;
    }
    $screen = get_current_screen();
    if ($screen && $screen->is_block_editor()) {
        return;
    }
    // A pre-1.0 Core (cc_ prefix) is active: the theme can't read its data until both are on 1.0.
    if (function_exists('cc_get_locations')) {
        $can = current_user_can('install_plugins') && is_readable(core_plugin_package());
        ?>
        <div class="notice notice-error">
            <p><strong><?php esc_html_e('Cobble & Candle Core needs updating.', 'cobbleandcandle'); ?></strong>
            <?php esc_html_e('This theme version works with Cobble & Candle Core 1.0 or later. Until the plugin is updated, locations, menus, events and rooms will not show.', 'cobbleandcandle'); ?></p>
            <?php if ($can) { ?>
                <p><a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=cobbleandcandle_install_core'), 'cobbleandcandle_install_core')); ?>"><?php esc_html_e('Update Cobble & Candle Core', 'cobbleandcandle'); ?></a></p>
            <?php } else { ?>
                <p><?php esc_html_e('Ask a site administrator to upload the cobbleandcandle-core.zip that came with the theme (Plugins → Add New → Upload → Replace current with uploaded).', 'cobbleandcandle'); ?></p>
            <?php } ?>
        </div>
        <?php
        return;
    }
    $installed = file_exists(WP_PLUGIN_DIR.'/'.CORE_PLUGIN);
    if ($installed) {
        $url = wp_nonce_url(admin_url('plugins.php?action=activate&plugin='.rawurlencode(CORE_PLUGIN)), 'activate-plugin_'.CORE_PLUGIN);
        $label = __('Activate Cobble & Candle Core', 'cobbleandcandle');
    } elseif (current_user_can('install_plugins') && is_readable(core_plugin_package())) {
        $url = wp_nonce_url(admin_url('admin-post.php?action=cobbleandcandle_install_core'), 'cobbleandcandle_install_core');
        $label = __('Install & activate Cobble & Candle Core', 'cobbleandcandle');
    } else {
        $url = '';
        $label = '';
    }
    ?>
    <div class="notice notice-warning">
        <p><strong><?php esc_html_e('Cobble & Candle needs its companion plugin.', 'cobbleandcandle'); ?></strong>
        <?php esc_html_e('Cobble & Candle Core adds locations, opening hours, menus, events and bookings. Until it is active, those pages stay empty.', 'cobbleandcandle'); ?></p>
        <?php if ($url !== '') { ?>
            <p><a class="button button-primary" href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></p>
        <?php } else { ?>
            <p><?php esc_html_e('Ask a site administrator to install the cobbleandcandle-core.zip that came with the theme.', 'cobbleandcandle'); ?></p>
        <?php } ?>
    </div>
    <?php
});

/**
 * Notice while the active Core plugin is older than the theme expects. The theme keeps working (code that needs
 * a newer plugin checks for it), but newer features, such as the webhook, are missing until the plugin is updated.
 */
add_action('admin_notices', function () {
    if (! core_plugin_is_outdated() || ! current_user_can('activate_plugins')) {
        return;
    }
    $screen = get_current_screen();
    if ($screen && $screen->is_block_editor()) {
        return;
    }
    $can = current_user_can('install_plugins') && is_readable(core_plugin_package());
    $message = sprintf(
        /* translators: 1: installed Core plugin version, 2: version this theme expects */
        __('This site has Cobble & Candle Core %1$s, and this version of the theme expects %2$s or later. Until you update it, newer features will not work.', 'cobbleandcandle'),
        (string) COBBLE_CORE_VERSION,
        CORE_MIN_VERSION
    );
    ?>
    <div class="notice notice-warning">
        <p><strong><?php esc_html_e('Cobble & Candle Core needs updating.', 'cobbleandcandle'); ?></strong>
        <?php echo esc_html($message); ?></p>
        <?php if ($can) { ?>
            <p><a class="button button-primary" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=cobbleandcandle_install_core'), 'cobbleandcandle_install_core')); ?>"><?php esc_html_e('Update Cobble & Candle Core', 'cobbleandcandle'); ?></a></p>
        <?php } else { ?>
            <p><?php esc_html_e('Ask a site administrator to upload the cobbleandcandle-core.zip that came with the theme (Plugins → Add New → Upload → Replace current with uploaded).', 'cobbleandcandle'); ?></p>
        <?php } ?>
    </div>
    <?php
});

/**
 * Install the bundled plugin, activate it, and return to the dashboard.
 */
add_action('admin_post_cobbleandcandle_install_core', function () {
    if (! current_user_can('install_plugins') || ! current_user_can('activate_plugins')) {
        wp_die(esc_html__('You are not allowed to install plugins on this site.', 'cobbleandcandle'), 403);
    }
    check_admin_referer('cobbleandcandle_install_core');

    // A pre-1.0 Core, or one older than this theme expects: replace it with the bundled copy.
    $outdated = function_exists('cc_get_locations') || core_plugin_is_outdated();
    if ($outdated || ! file_exists(WP_PLUGIN_DIR.'/'.CORE_PLUGIN)) {
        require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH.'wp-admin/includes/plugin.php';
        if ($outdated && is_plugin_active(CORE_PLUGIN)) {
            // Silent, as WordPress does before it updates a plugin: skip the plugin's deactivation hooks, which would
            // clear its webhook queue and rewrite rules. It is activated again below.
            deactivate_plugins(CORE_PLUGIN, true);
        }
        $upgrader = new \Plugin_Upgrader(new \Automatic_Upgrader_Skin);
        $result = $upgrader->install(core_plugin_package(), ['overwrite_package' => $outdated]);
        if (is_wp_error($result) || ! $result) {
            wp_die(
                esc_html(is_wp_error($result) ? $result->get_error_message() : __('The plugin could not be installed. Upload cobbleandcandle-core.zip from Plugins → Add New → Upload.', 'cobbleandcandle')),
                '',
                ['back_link' => true]
            );
        }
    }

    $activated = activate_plugin(CORE_PLUGIN);
    if (is_wp_error($activated)) {
        wp_die(esc_html($activated->get_error_message()), '', ['back_link' => true]);
    }
    wp_safe_redirect(admin_url('options-general.php?page=cobble-setup')); // Straight into the setup wizard.
    exit;
});
