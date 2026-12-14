<?php

/**
 * Block-theme runtime: style direction, front-end assets, icon sprite, brand settings.
 *
 * The three style directions (HANDOFF §2) are Site Editor style variations
 * (styles/*.json). Each sets `settings.custom.direction`; PHP prints it as
 * `<html data-theme="…">`, which switches the token blocks in tokens.css.
 */

namespace App;

use Illuminate\Support\Facades\Vite;

/**
 * Style directions: slug => label, mood, swatches, display font file to preload.
 *
 * @return array<string, array{label: string, title: string, sw: array{0: string, 1: string}, font: string}>
 */
function directions(): array
{
    return [
        'lampwright' => ['label' => 'Lampwright', 'title' => __('Candlelit Old Town', 'cobbleandcandle'), 'sw' => ['#15110D', '#C79A55'], 'surfaces' => ['#15110D', '#15110D', '#0F0C09'], 'font' => 'BodoniModa-400-normal.woff2'],
        'ember-arch' => ['label' => 'Ember & Arch', 'title' => __('Brick & Ember', 'cobbleandcandle'), 'sw' => ['#1F1410', '#E2692A'], 'surfaces' => ['#1F1410', '#1F1410', '#170F0C'], 'font' => 'EBGaramond-500-normal.woff2'],
        'ashlar-iron' => ['label' => 'Ashlar & Iron', 'title' => __('Limestone & Iron', 'cobbleandcandle'), 'sw' => ['#EFE6D6', '#7A2A2E'], 'surfaces' => ['#EFE6D6', '#231C17', '#231C17'], 'font' => 'Marcellus-400-normal.woff2'],
        'daylight' => ['label' => 'Daylight', 'title' => __('Café & Brunch', 'cobbleandcandle'), 'sw' => ['#FBF7F0', '#B14E25'], 'surfaces' => ['#FBF7F0', '#F6EFE3', '#2B2622'], 'font' => 'Outfit-var.woff2'],
    ];
}

/**
 * Active style direction from the Site Editor style variation.
 */
function direction(): string
{
    // A demo page can declare its own look (meta cobble_direction) or follow its kind's pairing.
    $kind = page_kind();
    $direction = $kind === '' ? '' : (string) get_post_meta((int) get_queried_object_id(), 'cobble_direction', true);
    if ($direction === '' && $kind !== '') {
        $direction = kinds()[$kind]['direction'];
    }
    if ($direction === '') {
        $direction = (string) (wp_get_global_settings(['custom', 'direction']) ?: 'lampwright');
    }

    return array_key_exists($direction, directions()) ? $direction : 'lampwright';
}

/**
 * A style's colour tokens as written in tokens.css (name without the leading dashes => #RRGGBB), so the plugin's
 * colour pickers start from the real values instead of a copy that could drift. Lampwright is the base; every other
 * style overrides some of it. Only plain hex values are returned (computed colours such as color-mix() are skipped).
 *
 * @return array<string, string>
 */
function direction_tokens(string $direction): array
{
    static $cache = [];
    if (! array_key_exists($direction, directions())) {
        return [];
    }
    if (isset($cache[$direction])) {
        return $cache[$direction];
    }

    $css = (string) file_get_contents(get_theme_file_path('resources/css/tokens.css')); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
    $read = static function (string $pattern) use ($css): array {
        $found = [];
        if (preg_match_all($pattern, $css, $blocks)) {
            foreach ($blocks[1] as $block) {
                if (preg_match_all('/--([a-z0-9-]+)\s*:\s*(#[0-9A-Fa-f]{6})\s*;/', $block, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $pair) {
                        $found[$pair[1]] = strtoupper($pair[2]);
                    }
                }
            }
        }

        return $found;
    };

    // Lampwright: the default values in @theme, then its own block. Other styles replace what they define.
    $tokens = $read('/@theme static \{(.*?)
\}/s') + [];
    $tokens = array_merge($tokens, $read('/:root, \[data-theme="lampwright"\]\s*\{(.*?)
\}/s'));
    if ($direction !== 'lampwright') {
        $tokens = array_merge($tokens, $read('/\[data-theme="'.preg_quote($direction, '/').'"\]\s*\{(.*?)
\}/s'));
    }

    return $cache[$direction] = $tokens;
}

/**
 * Brand settings (logo, brand line, est. year, cuisine, price range) from Settings → Theme Settings → Brand
 * (Core plugin). Empty by default; filter `cobbleandcandle/brand` to override.
 */
function brand(string $key, string $default = ''): string
{
    static $brand = null;
    if ($brand === null) {
        $saved = get_option('cobbleandcandle_brand', []);
        $brand = (array) apply_filters('cobbleandcandle/brand', is_array($saved) ? $saved : []);
    }
    $value = (string) ($brand[$key] ?? '');

    return $value !== '' ? $value : $default;
}

/**
 * The footer's legal links: the Legal Links menu (wp_nav_menu output, escaped by core). With no menu, a single link to the
 * Privacy Policy page chosen under Settings → Privacy, when it is published. Empty when there is nothing to link.
 */
function legal_menu(): string
{
    $menu = menu('legal_navigation');
    if ($menu !== '') {
        return $menu;
    }
    $url = get_privacy_policy_url();
    if ($url === '') {
        return '';
    }
    $title = get_the_title((int) get_option('wp_page_for_privacy_policy')) ?: __('Privacy policy', 'cobbleandcandle');

    return '<ul><li><a href="'.esc_url($url).'">'.esc_html($title).'</a></li></ul>';
}

/**
 * The payment methods the business takes (Settings → Theme Settings → Brand → Payments): label by method, and a short
 * note. Empty when the Core plugin is not active.
 *
 * @return array{methods: array<string, string>, note: string}
 */
function payments(): array
{
    if (! is_pro() || ! function_exists('cobble_payments_accepted')) {
        return ['methods' => [], 'note' => ''];
    }
    $accepted = (array) cobble_payments_accepted();

    return ['methods' => (array) ($accepted['methods'] ?? []), 'note' => (string) ($accepted['note'] ?? '')];
}

/**
 * Whether the Pro features are unlocked: the Core plugin's answer (it asks this theme's licence, see functions.php),
 * and true when the plugin is not there, so the theme alone never hides anything.
 */
function is_pro(): bool
{
    return ! function_exists('cobble_is_pro') || cobble_is_pro();
}

/**
 * The logo attachment: Settings → Theme Settings → Brand, else the core Site Logo (custom-logo).
 */
function logo_id(): int
{
    return (int) brand('logo_id') ?: (int) get_theme_mod('custom_logo');
}

/**
 * Print the active direction on <html> (front end). Server-rendered, so no flash without JS.
 */
add_filter('language_attributes', function (string $output): string {
    if (is_admin()) {
        return $output;
    }

    $location = current_location();

    return $output.' data-theme="'.esc_attr(direction()).'"'.($location ? ' data-loc="'.esc_attr($location['slug']).'"' : '');
});

/**
 * Front-end assets, enqueued so child themes and optimisation plugins can manage them.
 *
 * @link https://developer.wordpress.org/themes/core-concepts/including-assets/
 */
add_action('wp_enqueue_scripts', function () {
    if (Vite::isRunningHot()) {
        return; // The dev server's tags are printed in wp_head below.
    }
    // File names are content-hashed by Vite; the version is for tooling that expects one.
    $version = wp_get_theme(get_template())->get('Version');
    wp_enqueue_style('cobbleandcandle', Vite::asset('resources/css/app.css'), [], $version);
    wp_enqueue_script('cobbleandcandle', Vite::asset('resources/js/app.js'), [], $version, ['strategy' => 'defer', 'in_footer' => false]);
});

/**
 * Preload the active style's display font; print Vite dev-server tags while developing.
 */
add_action('wp_head', function () {
    // The Core plugin skips this when the owner has chosen their own headline font (Theme Settings → Fonts),
    // so the browser does not fetch a font the page no longer uses.
    if (! apply_filters('cobbleandcandle/skip_font_preload', false)) {
        $font = directions()[direction()]['font'];
        printf(
            '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>'."\n",
            esc_url(Vite::asset('resources/fonts/'.$font))
        );
    }
    if (Vite::isRunningHot()) {
        echo Vite::withEntryPoints(['resources/css/app.css', 'resources/js/app.js'])->toHtml(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Vite dev-server tags (local only).
    }
}, 7);

/**
 * Inline SVG icon sprite, once per page (used by <x-icon>).
 */
add_action('wp_body_open', function () {
    echo view('partials.icon-sprite')->render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG from the theme.
});

/**
 * Block editor: apply the active direction's tokens to the editor canvas, so previews match
 * the front end. Re-scopes that direction's [data-theme] block from tokens.css to :root.
 */
add_filter('block_editor_settings_all', function (array $settings): array {
    $direction = direction();
    if ($direction === 'lampwright') {
        return $settings; // Lampwright is already the :root default.
    }

    $css = (string) file_get_contents(get_theme_file_path('resources/css/tokens.css')); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
    if (preg_match('/\\[data-theme="'.preg_quote($direction, '/').'"\\]\\s*\\{(.*?)\\n\\}/s', $css, $m)) {
        $settings['styles'][] = ['css' => ':root{'.$m[1].'}'];
    }

    return $settings;
}, 20);

/**
 * Icon SVG paths by name, read once from the sprite partial (used for inline icons in editor previews).
 *
 * @return array<string, string>
 */
function icon_symbols(): array
{
    static $symbols = null;
    if ($symbols === null) {
        $symbols = [];
        $sprite = (string) file_get_contents(get_theme_file_path('resources/views/partials/icon-sprite.blade.php')); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
        preg_match_all('/<symbol id="i-([a-z0-9-]+)" viewBox="0 0 24 24">(.*?)<\/symbol>/s', $sprite, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $symbols[$match[1]] = $match[2];
        }
    }

    return $symbols;
}

/**
 * Whether markup is being rendered for a block editor preview (REST block renderer).
 */
function is_editor_preview(): bool
{
    return defined('REST_REQUEST') && REST_REQUEST;
}

/**
 * Render a nav menu location as a bare <ul> (no container), or nothing when unassigned.
 */
function menu(string $location, string $class = ''): string
{
    if (! has_nav_menu($location)) {
        return '';
    }

    return (string) wp_nav_menu([
        'theme_location' => $location,
        'container' => false,
        'menu_class' => $class,
        'items_wrap' => '<ul class="%2$s">%3$s</ul>',
        'depth' => 1,
        'fallback_cb' => false,
        'echo' => false,
    ]);
}

/**
 * Site name as plain text. WordPress stores blogname HTML-escaped ("&amp;"); Blade escapes on output.
 */
function site_name(): string
{
    return wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
}
