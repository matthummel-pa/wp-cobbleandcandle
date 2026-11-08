<?php

use App\Providers\ThemeServiceProvider;
use Roots\Acorn\Application;

/*
|--------------------------------------------------------------------------
| Install preflight
|--------------------------------------------------------------------------
|
| Check PHP, the required extensions and the vendor folder before anything
| below loads. On a host that cannot run the theme this explains why in
| wp-admin and stops here, instead of a fatal error that takes the site down.
| preflight.php stays parseable by old PHP on purpose; keep it that way.
|
*/

require_once __DIR__.'/preflight.php';

if (! cobbleandcandle_preflight()) {
    return;
}

/*
|--------------------------------------------------------------------------
| Register The Auto Loader
|--------------------------------------------------------------------------
|
| Composer provides a convenient, automatically generated class loader for
| our theme. We will simply require it into the script here so that we
| don't have to worry about manually loading any of our classes later on.
|
*/

require __DIR__.'/vendor/autoload.php';

/*
|--------------------------------------------------------------------------
| Licensing and updates (Freemius)
|--------------------------------------------------------------------------
|
| The paid theme is sold and updated through Freemius (docs/FREEMIUS.md). The SDK is a Composer
| dependency and, per Freemius, the init snippet lives here at the top of functions.php for themes.
| Product 42939. The ID and public key below come from the Freemius Developer Dashboard
| (Product → SDK Integration); the public key ships in every Freemius product. Clearing either value
| makes the init inert again, so a dev checkout can run unlicensed. The array must be passed to
| fs_dynamic_init() literally, not through a variable.
|
*/

const COBBLE_FREEMIUS_ID = '42939';

const COBBLE_FREEMIUS_PUBLIC_KEY = 'pk_773f209ba80bce933bf3a9c0233fa';

if (! function_exists('cobbleandcandle_fs')) {
    /**
     * The Freemius instance, or null until the product is configured above.
     *
     * @return Freemius|null
     */
    function cobbleandcandle_fs()
    {
        global $cobbleandcandle_fs;

        if (COBBLE_FREEMIUS_ID === '' || ! str_starts_with(COBBLE_FREEMIUS_PUBLIC_KEY, 'pk_') || ! function_exists('fs_dynamic_init')) {
            return null;
        }

        if (! isset($cobbleandcandle_fs)) {
            $cobbleandcandle_fs = fs_dynamic_init([
                'id' => COBBLE_FREEMIUS_ID,
                'slug' => 'cobbleandcandle',
                'type' => 'theme',
                'public_key' => COBBLE_FREEMIUS_PUBLIC_KEY,
                'is_premium' => true,
                'is_premium_only' => true,
                'premium_suffix' => 'Pro',
                'has_premium_version' => true,
                'has_addons' => false,
                'has_paid_plans' => true,
                'is_org_compliant' => false, // Sold from matthummel.com, not wp.org: no gatekeeper, no free build.
                'menu' => [
                    // Give Freemius a real settings page (Appearance → Theme licence, registered below).
                    // Without a menu slug, a premium-only theme switches back to the previous theme as
                    // soon as the owner opens any other admin page before activating the license. The
                    // page belongs to the theme, not the Core plugin, so it exists even before Core is
                    // installed; Freemius shows license activation there until the license is active.
                    'slug' => 'cobbleandcandle-licence',
                    'parent' => ['slug' => 'themes.php'],
                    'support' => false, // Support is by email (hello@matthummel.com), not a forum tab.
                ],
            ]);
        }

        return $cobbleandcandle_fs;
    }

    if (cobbleandcandle_fs()) {
        do_action('cobbleandcandle_fs_loaded');
    }
}

/*
|--------------------------------------------------------------------------
| Theme licence page
|--------------------------------------------------------------------------
|
| Appearance → Theme licence. Freemius replaces this page with its license screen until the license is
| active (see 'menu' above), then the page below shows. Registered before Freemius builds its menu
| (it hooks admin_menu at WP_FS__LOWEST_PRIORITY), so Freemius always finds it.
|
*/

add_action('admin_menu', function () {
    if (! function_exists('cobbleandcandle_fs') || ! cobbleandcandle_fs()) {
        return;
    }

    add_theme_page(
        __('Cobble & Candle licence', 'cobbleandcandle'),
        __('Theme licence', 'cobbleandcandle'),
        'manage_options',
        'cobbleandcandle-licence',
        'cobbleandcandle_render_licence_page'
    );
}, 9);

if (! function_exists('cobbleandcandle_render_licence_page')) {
    /**
     * Shown once the license is active: where to go next.
     */
    function cobbleandcandle_render_licence_page(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('Sorry, you are not allowed to access this page.', 'cobbleandcandle'), 403);
        }

        $fs = cobbleandcandle_fs();
        $wizard = menu_page_url('cobble-setup', false); // Empty until the Core plugin is active.
        $account = $fs ? $fs->get_account_url() : '';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Cobble & Candle licence', 'cobbleandcandle'); ?></h1>
            <p><?php esc_html_e('Your licence is active. Updates and support are switched on for this site.', 'cobbleandcandle'); ?></p>
            <p>
                <?php if ($wizard !== '') { ?>
                    <a class="button button-primary" href="<?php echo esc_url($wizard); ?>"><?php esc_html_e('Open Theme Settings', 'cobbleandcandle'); ?></a>
                <?php } ?>
                <?php if ($account !== '') { ?>
                    <a class="button" href="<?php echo esc_url($account); ?>"><?php esc_html_e('Licence and billing', 'cobbleandcandle'); ?></a>
                <?php } ?>
            </p>
        </div>
        <?php
    }
}

/*
|--------------------------------------------------------------------------
| Register The Bootloader
|--------------------------------------------------------------------------
|
| The first thing we will do is schedule a new Acorn application container
| to boot when WordPress is finished loading the theme. The application
| serves as the "glue" for all the components of Laravel and is
| the IoC container for the system binding all of the various parts.
|
*/

Application::configure()
    ->withProviders([
        ThemeServiceProvider::class,
    ])
    ->boot();

/*
|--------------------------------------------------------------------------
| Register Sage Theme Files
|--------------------------------------------------------------------------
|
| Out of the box, Sage ships with categorically named theme files
| containing common functionality and setup to be bootstrapped with your
| theme. Simply add (or remove) files from the array below to change what
| is registered alongside Sage.
|
*/

collect(['setup', 'filters', 'theme', 'kinds', 'locations', 'content', 'pages', 'blocks', 'admin', 'art'])
    ->each(function ($file) {
        if (! locate_template($file = "app/{$file}.php", true, true)) {
            wp_die(wp_kses(
                /* translators: %s is replaced with the relative file path */
                sprintf(__('Error locating <code>%s</code> for inclusion.', 'cobbleandcandle'), esc_html($file)),
                ['code' => []]
            ));
        }
    });
