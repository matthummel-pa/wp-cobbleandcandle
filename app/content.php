<?php

/**
 * Menus, chef's picks, and events from the Cobble & Candle Core plugin. Empty without the plugin.
 */

namespace App;

/**
 * @return list<array<string, mixed>>
 */
function menus(): array
{
    return function_exists('cobble_get_menus') ? cobble_get_menus() : [];
}

/**
 * @return list<array<string, mixed>>
 */
function chef_picks(int $limit = 3): array
{
    return function_exists('cobble_chef_picks') ? cobble_chef_picks($limit) : [];
}

/**
 * @return list<array<string, mixed>>
 */
function upcoming_events(int $limit = 3): array
{
    return function_exists('cobble_upcoming_events') ? cobble_upcoming_events($limit) : [];
}

/**
 * First N items of a menu, across its sections in order.
 *
 * @param  array<string, mixed>  $menu  One entry from menus().
 * @return list<array<string, mixed>>
 */
function menu_preview(array $menu, int $limit = 5): array
{
    $items = [];
    foreach ($menu['sections'] ?? [] as $section) {
        foreach ($section['items'] as $item) {
            $items[] = $item;
        }
    }

    return array_slice($items, 0, $limit);
}

/**
 * Placeholder art for a dish without a photo, varied by position.
 */
function dish_art(int $index): string
{
    return ['dish-plate', 'dish-duck', 'dish-dessert', 'dish-pie', 'dish-board'][$index % 5];
}

/**
 * Text typed into a block's no-formatting text field on the canvas (RichText with no formats), as plain text to escape
 * on output. The editor stores such a field as HTML, so "&" arrives as "&amp;". Use it only for values known to come
 * from the canvas: plain text typed before 1.12.0 ("Use <Enter>") would lose its tag-like parts here, so views print
 * that as it is. The result is unescaped text that may contain "<": always print it with Blade {{ }}, never {!! !!}.
 */
function plain_text(string $value): string
{
    return trim(html_entity_decode(wp_strip_all_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

/**
 * Split "a | b | c" lines (block textarea settings) into rows of exactly $columns trimmed strings.
 *
 * @return list<list<string>>
 */
function pipe_lines(string $text, int $columns): array
{
    $rows = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        if (trim($line) === '') {
            continue;
        }
        $rows[] = array_pad(array_slice(array_map('trim', explode('|', $line, $columns)), 0, $columns), $columns, '');
    }

    return $rows;
}

/**
 * Rooms with a "from" price label for cards.
 *
 * @return list<array<string, mixed>>
 */
function rooms(int $limit = 50): array
{
    if (! function_exists('cobble_get_rooms')) {
        return [];
    }

    return array_map(fn (array $room): array => $room + [
        'from' => $room['price_night'] > 0 ? cobble_money(min(array_filter([$room['price_night'], $room['price_weekend']]))) : '',
    ], array_slice(cobble_get_rooms(), 0, $limit));
}

/**
 * The allergens a dish can be marked with: key => label (empty when the Core plugin is not active).
 *
 * @return array<string, string>
 */
function allergens(): array
{
    return function_exists('cobble_menu_allergens') ? (array) cobble_menu_allergens() : [];
}

/**
 * Labels for a dish's allergen keys, in the list's order.
 *
 * @param  list<string>  $keys  Allergen keys from a cobble_menu_item() array.
 * @return list<string>
 */
function allergen_labels(array $keys): array
{
    return array_values(array_intersect_key(allergens(), array_flip($keys)));
}

/**
 * The short status label for an event on a card or row: Cancelled, Postponed, Sold out, Registration closed, "3 seats left",
 * or the editor's own availability note. Empty when there is nothing to say.
 *
 * @param  array<string, mixed>  $event  A cobble_event() array.
 */
function event_badge(array $event): string
{
    $left = $event['seats_left'] ?? null;

    return match ($event['state'] ?? 'open') {
        'cancelled' => __('Cancelled', 'cobbleandcandle'),
        'postponed' => __('Postponed', 'cobbleandcandle'),
        'sold_out' => __('Sold out', 'cobbleandcandle'),
        'closed' => __('Registration closed', 'cobbleandcandle'),
        'past' => '',
        // translators: %d: number of seats left.
        default => $left !== null ? sprintf(_n('%d seat left', '%d seats left', (int) $left, 'cobbleandcandle'), (int) $left) : (string) ($event['availability'] ?? ''),
    };
}
