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

// A plugin or wp-config.php can define this first (empty turns Freemius off): the Demo Bar plugin does, so the demo site
// shows no license prompt.
if (! defined('COBBLE_FREEMIUS_ID')) {
    define('COBBLE_FREEMIUS_ID', '42939');
}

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
                // Freemium: one zip, unlicensed installs run the free edition (menu only) and a license unlocks
                // the rest at runtime (cobble_is_pro, below). Not "premium only", so Freemius lets an install
                // run without a paid plan. If the Developer Dashboard snippet differs, the dashboard wins.
                'premium_suffix' => 'Pro',
                'has_premium_version' => true,
                'has_addons' => false,
                'has_paid_plans' => true,
                'is_org_compliant' => false, // Sold from matthummel.com, not wp.org: no gatekeeper (a locked free edition is not eligible).
                'menu' => [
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
| Free edition vs Pro
|--------------------------------------------------------------------------
|
| Only the menu is free. Everything else is Pro and switches on with a license. The Core plugin asks
| cobble_is_pro() (plugins/cobbleandcandle-core/includes/license.php); this answers it from Freemius.
|
| - No Freemius (dev checkout, or the Demo Bar plugin blanking COBBLE_FREEMIUS_ID): everything is on.
| - Freemius active: on only while the install can use premium code (a valid license or trial).
| - COBBLE_EDITION in wp-config.php ('free' or 'pro') forces either state, for local testing.
|
*/

add_filter('cobble_is_pro', function ($pro) {
    if (defined('COBBLE_EDITION') && in_array(COBBLE_EDITION, ['free', 'pro'], true)) {
        return COBBLE_EDITION === 'pro';
    }

    $fs = cobbleandcandle_fs();

    return $fs ? (bool) $fs->can_use_premium_code() : true;
});

add_filter('cobble_upgrade_url', function ($url) {
    $fs = cobbleandcandle_fs();

    return $fs ? $fs->get_upgrade_url() : $url;
});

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
