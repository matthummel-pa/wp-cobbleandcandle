<?php

use App\Providers\ThemeServiceProvider;
use Roots\Acorn\Application;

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

if (! file_exists($composer = __DIR__.'/vendor/autoload.php')) {
    wp_die(wp_kses(__('Error locating autoloader. Please run <code>composer install</code>.', 'cobbleandcandle'), ['code' => []]));
}

require $composer;

/*
|--------------------------------------------------------------------------
| Freemius Licensing
|--------------------------------------------------------------------------
|
| License activation and automatic updates. Loaded before Acorn so the SDK
| hooks in as early as Freemius expects (top of functions.php).
|
*/

require_once __DIR__.'/app/licensing.php';

// Must be called from this file: Freemius detects a theme by finding functions.php in the call stack.
if (cobble_fs()) {
    do_action('cobble_fs_loaded'); // Signal that the SDK was initiated.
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
