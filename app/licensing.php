<?php

/**
 * Freemius licensing: license activation, automatic updates and the account screen.
 *
 * The SDK is a Composer dependency (freemius/wordpress-sdk), so it ships inside the built zip's vendor/
 * folder. Settings mirror the Freemius dashboard (store 21514, product 42939). The theme is sold
 * premium-only through matthummel.com, so it is not wp.org compliant and has no free build.
 *
 * Kept in the theme on purpose: Cobble & Candle Core stays free of licensing code so content
 * never depends on a license. When a license expires the theme keeps working; only updates and
 * support stop (Freemius plan setting "Keep features, only block updates and support").
 *
 * Local testing needs these in wp-config.php (never commit the secret key):
 *   define('WP_FS__DEV_MODE', true);
 *   define('WP_FS__SKIP_EMAIL_ACTIVATION', true);
 *   define('WP_FS__cobbleandcandle_SECRET_KEY', '...'); // Freemius → SDK Integration.
 */
if (! function_exists('cobble_fs')) {
    /**
     * The theme's Freemius instance, created on first call.
     *
     * @return Freemius|null Null when the SDK is missing (e.g. `composer install` not run).
     */
    function cobble_fs()
    {
        global $cobble_fs;

        if (isset($cobble_fs)) {
            return $cobble_fs;
        }

        $sdk = get_template_directory().'/vendor/freemius/wordpress-sdk/start.php';
        if (! is_readable($sdk)) {
            return null; // Theme still renders; licensing and updates are just unavailable.
        }

        require_once $sdk;

        $cobble_fs = fs_dynamic_init([
            'id' => '42939',
            'slug' => 'cobbleandcandle', // Must match the theme folder and the Freemius product slug.
            'type' => 'theme',
            'public_key' => 'pk_773f209ba80bce933bf3a9c0233fa', // Public by design; the secret key never ships.
            'is_premium' => true,
            'is_premium_only' => true,
            'premium_suffix' => 'Pro',
            'has_premium_version' => true,
            'has_addons' => false,
            'has_paid_plans' => true,
            'is_org_compliant' => false, // Not on wp.org: no gatekeeper, no free build.
            'menu' => [
                'support' => false, // Support is by email (hello@matthummel.com), not a wp.org forum.
            ],
        ]);

        return $cobble_fs;
    }
}

// cobble_fs() is first called from functions.php, not here: Freemius walks the call stack and only
// recognises a theme when the caller is the theme's functions.php (include/require frames are skipped).
