<?php

/*
 * Install preflight for Cobble & Candle.
 *
 * Runs from the top of functions.php, before Composer's autoloader and Acorn load. If this host cannot run the
 * theme (PHP too old, a required extension missing, the vendor folder missing), say so in wp-admin instead of
 * fataling the whole site, and undo a fresh activation.
 *
 * Keep this file parseable by old PHP: no scalar or return types, no match, no arrow functions, no nullsafe.
 * A parse error here would be the white screen this file exists to prevent.
 */

if (! function_exists('cobbleandcandle_preflight_problems')) {
    /**
     * What stops the theme from starting on this host. Pure: pass `$env` to test it.
     *
     * Messages are not translated here: functions.php loads before `init`, and translating this early triggers
     * WordPress's "translation loaded too early" notice. Codes are turned into text when the notice is drawn.
     *
     * `$env` takes optional overrides: php_version_id, php_version, loaded (extension names), dir.
     * Returns a list of problems; each has `code` (php, extensions or vendor) and `detail`.
     */
    function cobbleandcandle_preflight_problems($env = [])
    {
        $version_id = isset($env['php_version_id']) ? (int) $env['php_version_id'] : PHP_VERSION_ID;
        $version = isset($env['php_version']) ? (string) $env['php_version'] : PHP_VERSION;
        $dir = isset($env['dir']) ? (string) $env['dir'] : __DIR__;
        $loaded = isset($env['loaded']) ? array_map('strtolower', (array) $env['loaded']) : null;

        $problems = [];

        // Matches "Requires PHP" in style.css and roots/acorn.
        if ($version_id < 80300) {
            $problems[] = ['code' => 'php', 'detail' => $version];
        }

        // Hard requirements of roots/acorn and the illuminate/* packages (json, mbstring, ctype, filter, tokenizer).
        $missing = [];
        foreach (['json', 'mbstring', 'ctype', 'filter', 'tokenizer'] as $extension) {
            $present = $loaded === null ? extension_loaded($extension) : in_array($extension, $loaded, true);
            if (! $present) {
                $missing[] = $extension;
            }
        }
        if ($missing) {
            $problems[] = ['code' => 'extensions', 'detail' => implode(', ', $missing)];
        }

        if (! file_exists($dir.'/vendor/autoload.php')) {
            $problems[] = ['code' => 'vendor', 'detail' => ''];
        }

        return $problems;
    }
}

if (! function_exists('cobbleandcandle_preflight_messages')) {
    /**
     * Plain-language, translated lines for a list of problems. Call after `init`.
     *
     * Takes the list from cobbleandcandle_preflight_problems() and returns plain text lines (not yet escaped).
     */
    function cobbleandcandle_preflight_messages($problems)
    {
        $lines = [];

        foreach ($problems as $problem) {
            switch ($problem['code']) {
                case 'php':
                    $lines[] = sprintf(
                        /* translators: 1: required PHP version, 2: PHP version this site runs */
                        __('Cobble & Candle needs PHP %1$s or newer, and this site runs PHP %2$s. Ask your host to switch the site to PHP 8.3 or newer, then activate the theme again.', 'cobbleandcandle'),
                        '8.3',
                        $problem['detail']
                    );
                    break;

                case 'extensions':
                    $lines[] = sprintf(
                        /* translators: %s: comma-separated PHP extension names */
                        __('These PHP extensions are turned off on this site: %s. They are standard and free; ask your host to enable them.', 'cobbleandcandle'),
                        $problem['detail']
                    );
                    break;

                case 'vendor':
                    $lines[] = __('The theme is missing its libraries (the vendor folder). Install the theme zip from your purchase, not a GitHub "Source code" or "Download ZIP" download.', 'cobbleandcandle');
                    break;
            }
        }

        return $lines;
    }
}

if (! function_exists('cobbleandcandle_preflight_notice')) {
    /**
     * Admin notice explaining why the theme did not start.
     */
    function cobbleandcandle_preflight_notice()
    {
        if (! current_user_can('switch_themes')) {
            return;
        }

        $lines = cobbleandcandle_preflight_messages(cobbleandcandle_preflight_problems());

        if (! $lines) {
            return;
        }

        echo '<div class="notice notice-error"><p><strong>'.esc_html__('Cobble & Candle cannot start on this site.', 'cobbleandcandle').'</strong></p>';
        foreach ($lines as $line) {
            echo '<p>'.esc_html($line).'</p>';
        }
        echo '</div>';
    }
}

if (! function_exists('cobbleandcandle_preflight_revert')) {
    /**
     * A fresh activation on a host that cannot run the theme: switch back and explain on one screen. The theme's
     * admin notice would not help here, because the previous theme is the active one once this returns.
     *
     * `$old_name` is the previous theme's name (or its stylesheet when it is gone); `$old_theme` is its WP_Theme.
     */
    function cobbleandcandle_preflight_revert($old_name, $old_theme = null)
    {
        $lines = cobbleandcandle_preflight_messages(cobbleandcandle_preflight_problems());

        if (! $lines) {
            return;
        }

        // Core fires this on the first request after activation, which is normally the redirect to themes.php. If a
        // cron, REST or AJAX request got there first, leave the theme selected: functions.php stops early and the
        // admin notice explains it on the next wp-admin page, which is better than switching away silently.
        if (! is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }

        $fallback = ($old_theme instanceof WP_Theme && $old_theme->exists()) ? $old_theme->get_stylesheet() : WP_DEFAULT_THEME;

        // The previous theme may be gone and the default theme not installed: use any other installed theme.
        if (! wp_get_theme($fallback)->exists() || $fallback === get_stylesheet()) {
            $fallback = '';
            foreach (array_keys(wp_get_themes()) as $stylesheet) {
                if ($stylesheet !== get_stylesheet()) {
                    $fallback = $stylesheet;
                    break;
                }
            }
        }

        if ($fallback !== '') {
            switch_theme($fallback);
        }

        $html = '<h1>'.esc_html__('Cobble & Candle was not activated', 'cobbleandcandle').'</h1>';
        foreach ($lines as $line) {
            $html .= '<p>'.esc_html($line).'</p>';
        }
        if ($fallback === '') {
            $html .= '<p>'.esc_html__('No other theme is installed to switch back to, so Cobble & Candle is still selected. Fix the items above, or install another theme and activate it.', 'cobbleandcandle').'</p>';
        }

        wp_die(
            wp_kses_post($html),
            esc_html__('Cobble & Candle was not activated', 'cobbleandcandle'),
            [
                'response' => 200,
                'link_url' => esc_url(admin_url('themes.php')),
                'link_text' => esc_html__('Back to Themes', 'cobbleandcandle'),
            ]
        );
    }
}

if (! function_exists('cobbleandcandle_preflight_writable')) {
    /**
     * Whether Acorn's storage tree exists (or can be created) under `$dir` and is writable.
     *
     * `$dir` is the storage root.
     */
    function cobbleandcandle_preflight_writable($dir)
    {
        foreach (['', '/framework/cache/data', '/framework/views', '/framework/sessions', '/logs'] as $sub) {
            if (! is_dir($dir.$sub) && ! wp_mkdir_p($dir.$sub)) {
                return false;
            }
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- WP_Filesystem is not loaded this early; this only probes our cache folder.
        return is_writable($dir.'/framework/views');
    }
}

if (! function_exists('cobbleandcandle_preflight_storage')) {
    /**
     * Acorn compiles Blade views into wp-content/cache/acorn. Some hosts make wp-content read-only, which would
     * surface later as pages that fail to render. When that default is not writable, point Acorn at a folder in
     * uploads through its ACORN_STORAGE_PATH setting. Does nothing when the site already configures a path or the
     * theme has its own storage folder.
     */
    function cobbleandcandle_preflight_storage()
    {
        if (defined('ACORN_STORAGE_PATH') || getenv('ACORN_STORAGE_PATH') !== false || isset($_ENV['ACORN_STORAGE_PATH'])) {
            return;
        }

        if (is_dir(__DIR__.'/storage')) {
            return;
        }

        if (cobbleandcandle_preflight_writable(rtrim(WP_CONTENT_DIR, '/\\').'/cache/acorn')) {
            return;
        }

        // Uploads only. The system temp folder is shared and predictable on multi-tenant hosts, so another account
        // could plant a compiled view there and have this site include it. If uploads is unusable too, leave Acorn's
        // default alone and let the Status page report the unwritable cache.
        $uploads = wp_upload_dir(null, false);
        if (! empty($uploads['error']) || empty($uploads['basedir'])) {
            return;
        }

        $dir = rtrim($uploads['basedir'], '/\\').'/cobbleandcandle-cache';

        if (! cobbleandcandle_preflight_writable($dir)) {
            return;
        }

        // Compiled views, sessions and logs live here and uploads is web-readable. These files stop listing and, on
        // Apache and IIS, direct requests. nginx ignores them, so on nginx this is a best-effort fallback.
        $guards = [
            'index.php' => "<?php\n// Silence is golden.\n",
            '.htaccess' => "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n",
            'web.config' => '<?xml version="1.0"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>',
        ];
        foreach ($guards as $name => $contents) {
            if (! file_exists($dir.'/'.$name)) {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- WP_Filesystem is not loaded this early; writes fixed guard files into our own cache folder.
                file_put_contents($dir.'/'.$name, $contents);
            }
        }

        define('ACORN_STORAGE_PATH', $dir);
    }
}

if (! function_exists('cobbleandcandle_preflight_front')) {
    /**
     * The theme is active but cannot start, and its templates and patterns call functions that were never loaded.
     * A visitor would get WordPress's "critical error" page (HTTP 500). Send a plain 503 instead: it tells search
     * engines the outage is temporary. Site admins see the reasons; visitors see nothing technical.
     */
    function cobbleandcandle_preflight_front()
    {
        $lines = current_user_can('switch_themes') ? cobbleandcandle_preflight_messages(cobbleandcandle_preflight_problems()) : [];

        $html = '<h1>'.esc_html__('This site is temporarily unavailable', 'cobbleandcandle').'</h1>';
        if ($lines) {
            foreach ($lines as $line) {
                $html .= '<p>'.esc_html($line).'</p>';
            }
        } else {
            $html .= '<p>'.esc_html__('Please check back soon.', 'cobbleandcandle').'</p>';
        }

        if (! headers_sent()) {
            header('Retry-After: 3600');
        }

        wp_die(
            wp_kses_post($html),
            esc_html__('Temporarily unavailable', 'cobbleandcandle'),
            ['response' => 503]
        );
    }
}

if (! function_exists('cobbleandcandle_preflight')) {
    /**
     * Entry point, called from functions.php.
     *
     * Returns true when the theme can boot. False means it has queued an explanation and the caller must stop.
     */
    function cobbleandcandle_preflight()
    {
        if (cobbleandcandle_preflight_problems()) {
            add_action('after_switch_theme', 'cobbleandcandle_preflight_revert', 1, 2);
            add_action('admin_notices', 'cobbleandcandle_preflight_notice');
            add_action('network_admin_notices', 'cobbleandcandle_preflight_notice');
            add_action('template_redirect', 'cobbleandcandle_preflight_front', 0);

            return false;
        }

        cobbleandcandle_preflight_storage();

        return true;
    }
}
