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
 * Raise this whenever theme code starts to need something a released plugin lacks, and also when a release is mostly
 * plugin work (features or fixes) that existing sites would otherwise never get, because the theme update does not
 * carry the plugin with it. Bump the plugin's version in the same release. The pack step refuses a zip whose bundled
 * plugin is older than this.
 */
const CORE_MIN_VERSION = '1.12.0';

/**
 * Whether the active Core plugin is older than this theme expects.
 */
function core_plugin_is_outdated(): bool
{
    return defined('COBBLE_CORE_VERSION') && version_compare((string) COBBLE_CORE_VERSION, CORE_MIN_VERSION, '<');
}

/**
 * Install the bundled plugin (replacing an older copy when asked) and activate it.
 *
 * Used by the notice's button and by the automatic install after the theme is activated.
 */
function install_core_plugin(bool $overwrite = false): true|\WP_Error
{
    require_once ABSPATH.'wp-admin/includes/file.php';
    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    require_once ABSPATH.'wp-admin/includes/plugin.php';

    // Keep the activation scope: a network-active Core must come back network-wide, not on this site only.
    $networkWide = is_multisite() && is_plugin_active_for_network(CORE_PLUGIN);
    $wasActive = is_plugin_active(CORE_PLUGIN);

    if ($overwrite || ! file_exists(WP_PLUGIN_DIR.'/'.CORE_PLUGIN)) {
        if ($overwrite && $wasActive) {
            // Silent, as WordPress does before it updates a plugin: skip the plugin's deactivation hooks, which would
            // clear its webhook queue and rewrite rules. It is activated again below.
            deactivate_plugins(CORE_PLUGIN, true);
        }
        $upgrader = new \Plugin_Upgrader(new \Automatic_Upgrader_Skin);
        // The upgrader fires this filter once it has tried to clear the old folder. After that point the copy may be
        // partial, so a failure must not switch it back on.
        $destinationTouched = false;
        $markTouched = static function (mixed $removed) use (&$destinationTouched): mixed {
            $destinationTouched = true;

            return $removed;
        };
        add_filter('upgrader_clear_destination', $markTouched);
        try {
            $result = $upgrader->install(core_plugin_package(), ['overwrite_package' => $overwrite]);
        } finally {
            remove_filter('upgrader_clear_destination', $markTouched);
        }
        if (is_wp_error($result) || ! $result) {
            // A failure before the old files were touched (missing or broken package) must not leave Core switched
            // off. After that, the error tells the owner to upload the zip by hand.
            if ($wasActive && ! $destinationTouched && file_exists(WP_PLUGIN_DIR.'/'.CORE_PLUGIN)) {
                activate_plugin(CORE_PLUGIN, '', $networkWide, true);
            }

            return is_wp_error($result) ? $result : new \WP_Error('cobbleandcandle_core_install', __('The plugin could not be installed. Upload cobbleandcandle-core.zip from Plugins → Add New → Upload.', 'cobbleandcandle'));
        }
    }

    $activated = activate_plugin(CORE_PLUGIN, '', $networkWide);

    return is_wp_error($activated) ? $activated : true;
}

/**
 * Why the theme should not install Core by itself right now, or '' when it can.
 *
 * It never replaces or switches on a plugin that is already there: an old pre-1.0 copy, or one the owner turned
 * off, is left to the notice's button, so the owner chooses. Hosts that ask for FTP details cannot be written to from here, so they also
 * fall back to the notice.
 */
function core_autoinstall_blocker(): string
{
    if (function_exists('cobble_get_locations')) {
        return 'active';
    }
    if (function_exists('cc_get_locations')) {
        return 'legacy';
    }
    // The wizard it lands in needs manage_options too, so a custom role without it waits for an administrator.
    if (! current_user_can('install_plugins') || ! current_user_can('activate_plugins') || ! current_user_can('manage_options')) {
        return 'caps';
    }
    // Installed but switched off: the owner turned it off, so leave it to the notice's Activate button.
    if (file_exists(WP_PLUGIN_DIR.'/'.CORE_PLUGIN)) {
        return 'installed';
    }
    if (! is_readable(core_plugin_package())) {
        return 'package';
    }
    require_once ABSPATH.'wp-admin/includes/file.php';

    return get_filesystem_method() === 'direct' ? '' : 'filesystem';
}

/**
 * Activating the theme queues the install. It runs on the next admin page an administrator opens, not here: this
 * hook can fire on a request with nobody logged in (for example after `wp theme activate`).
 */
add_action('after_switch_theme', function () {
    update_option('cobbleandcandle_autoinstall_core', time(), false);
});

/**
 * Install and activate Core once after the theme is activated, then go straight to the setup wizard.
 * Any failure falls back to the notice below, which shows the reason and keeps its button.
 */
add_action('admin_init', function () {
    $queued = (int) get_option('cobbleandcandle_autoinstall_core', 0);
    $method = strtoupper(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'] ?? '')));
    // Ordinary dashboard pages only: not admin-post.php, downloads, iframes or the block editor.
    $pages = ['index.php', 'themes.php', 'plugins.php', 'options-general.php', 'edit.php'];
    if ($queued === 0 || wp_doing_ajax() || wp_doing_cron() || $method !== 'GET' || ! in_array($GLOBALS['pagenow'] ?? '', $pages, true)) {
        return;
    }
    if ($queued < time() - DAY_IN_SECONDS) {
        delete_option('cobbleandcandle_autoinstall_core'); // Stale: the theme was activated long ago.

        return;
    }
    $blocker = core_autoinstall_blocker();
    if ($blocker === 'caps') {
        return; // Wait for an administrator.
    }
    // Once only: a failure shows the notice, it does not retry on every page. delete_option() is true for just one of
    // two requests that arrive together (two tabs), so only one of them installs.
    if (! delete_option('cobbleandcandle_autoinstall_core') || $blocker !== '') {
        return;
    }
    $result = install_core_plugin();
    if (is_wp_error($result)) {
        set_transient('cobbleandcandle_autoinstall_error', $result->get_error_message(), 5 * MINUTE_IN_SECONDS);

        return;
    }
    delete_transient('cobbleandcandle_autoinstall_error');
    wp_safe_redirect(admin_url('options-general.php?page=cobble-setup'));
    exit;
});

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
    $error = get_transient('cobbleandcandle_autoinstall_error');
    ?>
    <div class="notice notice-warning">
        <p><strong><?php esc_html_e('Cobble & Candle needs its companion plugin.', 'cobbleandcandle'); ?></strong>
        <?php esc_html_e('Cobble & Candle Core adds locations, opening hours, menus, events and bookings. Until it is active, those pages stay empty.', 'cobbleandcandle'); ?></p>
        <?php if (is_string($error) && $error !== '') { ?>
            <p><?php echo esc_html(sprintf(
                /* translators: %s: the reason the automatic install failed. */
                __('It could not be installed automatically (%s). The button below tries again.', 'cobbleandcandle'),
                $error
            )); ?></p>
        <?php } ?>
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
 * The notice's button: install the bundled plugin, activate it, and go to the setup wizard.
 */
add_action('admin_post_cobbleandcandle_install_core', function () {
    if (! current_user_can('install_plugins') || ! current_user_can('activate_plugins')) {
        wp_die(esc_html__('You are not allowed to install plugins on this site.', 'cobbleandcandle'), 403);
    }
    check_admin_referer('cobbleandcandle_install_core');

    // A pre-1.0 Core, or one older than this theme expects: replace it with the bundled copy.
    $outdated = function_exists('cc_get_locations') || core_plugin_is_outdated();
    $result = install_core_plugin($outdated);
    if (is_wp_error($result)) {
        wp_die(esc_html($result->get_error_message()), '', ['back_link' => true]);
    }
    delete_transient('cobbleandcandle_autoinstall_error');
    wp_safe_redirect(admin_url('options-general.php?page=cobble-setup')); // Straight into the setup wizard.
    exit;
});

/**
 * Keep the mobile drawer working on a site that updated the theme but not Core yet. Since 1.10.0 the drawer's script
 * ships with Core (blocks/site-header/view.js), so an older Core leaves the menu button dead on phones until an
 * administrator presses "Update Cobble & Candle Core". Until then this small fallback opens and closes the drawer
 * (button, close button, Esc) on the same markup. It is only printed while Core is outdated.
 */
add_action('wp_enqueue_scripts', function () {
    if (! core_plugin_is_outdated()) {
        return;
    }
    wp_register_script('cobbleandcandle-drawer-fallback', false, [], wp_get_theme()->get('Version'), ['in_footer' => true]);
    wp_enqueue_script('cobbleandcandle-drawer-fallback');
    wp_add_inline_script('cobbleandcandle-drawer-fallback', <<<'JS'
(() => {
  const drawer = document.getElementById('drawer')
  const burger = document.querySelector('.hdr-burger[aria-controls="drawer"]')
  if (!drawer || !burger) return
  const toggle = (open) => {
    drawer.hidden = !open
    burger.setAttribute('aria-expanded', String(open))
    document.body.style.overflow = open ? 'hidden' : ''
    ;(open ? drawer.querySelector('a[href],button') : burger)?.focus()
  }
  burger.addEventListener('click', () => toggle(true))
  drawer.querySelector('.drawer-top button')?.addEventListener('click', () => toggle(false))
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !drawer.hidden) toggle(false) })
  // Tab and Shift+Tab wrap inside the open drawer, as the Core store does.
  drawer.addEventListener('keydown', (e) => {
    if (e.key !== 'Tab' || drawer.hidden) return
    const items = [...drawer.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')]
      .filter((el) => el.offsetParent !== null && !el.closest('[inert]'))
    if (!items.length) return
    const first = items[0]
    const last = items[items.length - 1]
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus() }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus() }
  })
})()
JS);
});
