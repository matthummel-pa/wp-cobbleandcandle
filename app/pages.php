<?php

/**
 * Inner-page helpers: the post a block is rendering for, breadcrumbs, and page-hero defaults.
 */

namespace App;

/**
 * The post being viewed. On the front end that's the queried object; in the editor's server
 * preview (REST block renderer with ?post_id=) it's the global post.
 */
function context_post(): ?\WP_Post
{
    $object = get_queried_object();
    if ($object instanceof \WP_Post) {
        return $object;
    }

    return is_editor_preview() ? get_post() : null;
}

/**
 * A post title as plain text for Blade's {{ }} (get_the_title() returns texturized HTML entities).
 */
function plain_title(int|\WP_Post $post): string
{
    return html_entity_decode(get_the_title($post), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Breadcrumb trail: Home → (archive or parent pages) → current. The last item has no URL.
 *
 * @return list<array{0: string, 1: string}> [label, url]
 */
function crumbs(): array
{
    $trail = [[__('Home', 'cobbleandcandle'), home_url('/')]];
    $post = context_post();

    if ($post && $post->post_type === 'post') {
        $index = (int) get_option('page_for_posts');
        if ($index) {
            $trail[] = [plain_title($index), (string) get_permalink($index)];
        }
        $cats = array_values(array_filter((array) get_the_category($post->ID), fn ($c) => $c->slug !== 'uncategorized'));
        if ($cats) {
            $trail[] = [html_entity_decode($cats[0]->name, ENT_QUOTES, 'UTF-8'), (string) get_category_link($cats[0])];
        }
        $trail[] = [plain_title($post), ''];
    } elseif ($post) {
        $type = get_post_type_object($post->post_type);
        if ($type && $type->has_archive) {
            $trail[] = [$type->labels->name, (string) get_post_type_archive_link($post->post_type)];
        }
        foreach (array_reverse(get_post_ancestors($post)) as $ancestor) {
            $trail[] = [plain_title($ancestor), (string) get_permalink($ancestor)];
        }
        $trail[] = [plain_title($post), ''];
    } elseif (is_post_type_archive()) {
        $trail[] = [post_type_archive_title('', false), ''];
    } elseif (is_search()) {
        $trail[] = [__('Search', 'cobbleandcandle'), ''];
    } elseif (is_404()) {
        $trail[] = [__('Page not found', 'cobbleandcandle'), ''];
    } elseif (is_archive()) {
        $trail[] = [wp_strip_all_tags(get_the_archive_title()), ''];
    }

    return $trail;
}

/**
 * Default page-hero eyebrow for the theme's own archives and single locations.
 */
function hero_eyebrow(): string
{
    return match (true) {
        is_post_type_archive('cobble_location') => __('Locations & contact', 'cobbleandcandle'),
        is_post_type_archive('cobble_event') => __('Events & specials', 'cobbleandcandle'),
        is_post_type_archive('cobble_room') => __('Rooms & stays', 'cobbleandcandle'),
        is_singular('cobble_location') => __('Our houses', 'cobbleandcandle'),
        default => '',
    };
}

/**
 * True the first time it is called on a request. The page header (H1 and breadcrumb) may appear once: the page
 * templates render one, so a copy saved inside a page's own content (older wizard pages) is skipped, not repeated.
 */
function claim_page_hero(): bool
{
    static $claimed = false;
    if ($claimed) {
        return false;
    }
    $claimed = true;

    return true;
}

/**
 * Page-hero text and image: block attributes win, then the post (title, excerpt, featured image),
 * then the archive (title, description).
 *
 * @param  array<string, mixed>  $attributes  Block attributes.
 * @return array{title: string, lede: string, image_id: int, eyebrow: string}
 */
function page_hero(array $attributes): array
{
    $post = context_post();
    $title = (string) ($attributes['title'] ?? '');
    $lede = (string) ($attributes['lede'] ?? '');
    $image = (int) ($attributes['imageId'] ?? 0);

    if ($post) {
        $title = $title !== '' ? $title : plain_title($post);
        $lede = $lede !== '' ? $lede : (has_excerpt($post) ? get_the_excerpt($post) : '');
        $image = $image ?: (int) get_post_thumbnail_id($post);
    } elseif (is_post_type_archive('cobble_location')) {
        $title = $title !== '' ? $title : __('Find us', 'cobbleandcandle');
        $lede = $lede !== '' ? $lede : __('Each house has its own hours, menu and booking.', 'cobbleandcandle');
    } elseif (is_post_type_archive('cobble_event')) {
        $title = $title !== '' ? $title : __('What’s on', 'cobbleandcandle');
        $lede = $lede !== '' ? $lede : __('Seasonal suppers, live music and holiday nights across our houses.', 'cobbleandcandle');
    } elseif (is_post_type_archive('cobble_room')) {
        $title = $title !== '' ? $title : __('Stay the night', 'cobbleandcandle');
        $lede = $lede !== '' ? $lede : __('Rooms upstairs from the bar: supper, a proper bed and breakfast in the morning.', 'cobbleandcandle');
    } elseif (is_archive()) {
        $title = $title !== '' ? $title : wp_strip_all_tags(is_post_type_archive() ? post_type_archive_title('', false) : get_the_archive_title());
        $lede = $lede !== '' ? $lede : wp_strip_all_tags(get_the_archive_description());
    }

    return ['title' => $title !== '' ? $title : __('Page title', 'cobbleandcandle'), 'lede' => $lede, 'image_id' => $image, 'eyebrow' => (string) ($attributes['eyebrow'] ?? '') ?: hero_eyebrow()];
}

/**
 * Share the visible breadcrumb trail with the Core plugin's BreadcrumbList structured data.
 */
add_filter('cobble_breadcrumb_trail', fn (): array => crumbs());
