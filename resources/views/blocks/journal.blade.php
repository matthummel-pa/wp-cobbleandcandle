{{-- Journal (blog index): header, search, category chips, sort, a featured post, the grid, press and diner quotes, subscribe
     and page numbers. On the posts page and archives it lists the page's own posts (so paging, categories and search work);
     elsewhere it shows the newest posts. --}}
@php
  $main = is_home() || is_category() || is_tag() || is_author() || is_search() || is_date();
  if ($main) {
      global $wp_query;
      $posts = (array) $wp_query->posts;
      $pages = (int) $wp_query->max_num_pages;
      $paged = max(1, (int) get_query_var('paged'));
  } else {
      $posts = get_posts(['post_type' => 'post', 'posts_per_page' => max(1, (int) $attributes['perPage']), 'ignore_sticky_posts' => true, 'has_password' => false, 'no_found_rows' => true]);
      $pages = 1;
      $paged = 1;
  }
  $cards = array_values(array_filter(array_map('cobble_journal_post', array_filter($posts, fn ($p) => $p instanceof \WP_Post && $p->post_type === 'post'))));
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only sort choice in the address.
  $oldest = isset($_GET['sort']) && sanitize_key(wp_unslash($_GET['sort'])) === 'oldest';
  $filtered = is_category() || is_tag() || is_author() || is_search() || is_date() || $oldest;
  $feature = ($attributes['showFeatured'] && ! $filtered && $paged === 1 && $cards) ? array_shift($cards) : null;
  $index = (int) get_option('page_for_posts') ? get_permalink((int) get_option('page_for_posts')) : home_url('/');
  $cats = get_categories(['hide_empty' => true, 'exclude' => [(int) get_option('default_category')]]);
  $current = is_category() ? (int) get_queried_object_id() : 0;
  $hid = wp_unique_id('jr-');
  $here = $main ? remove_query_arg(['sort', 'paged'], get_pagenum_link(1)) : $index;
  if (is_search()) {
      /* translators: %s: the words searched for */
      $title = sprintf(__('Search: %s', 'cobbleandcandle'), cobble_plain_text(get_search_query(false)));
      $eyebrow = __('Journal search', 'cobbleandcandle');
      $intro = '';
  } elseif (is_category() || is_tag() || is_author() || is_date()) {
      $title = cobble_plain_text(get_the_archive_title());
      $eyebrow = __('The Journal', 'cobbleandcandle');
      $intro = cobble_plain_text(get_the_archive_description());
  } else {
      $title = $attributes['title'];
      $eyebrow = $attributes['eyebrow'];
      $intro = $attributes['intro'];
  }
  $links = $pages > 1 ? paginate_links(['type' => 'array', 'current' => $paged, 'total' => $pages, 'prev_text' => __('Newer', 'cobbleandcandle'), 'next_text' => __('Older', 'cobbleandcandle')]) : [];
  $crumbs = \App\crumbs();
@endphp
<div {!! $wrapper !!}>
{{-- Chips, sort, search and page numbers swap the posts in place: the Core plugin's "cobbleandcandle/journal" store
     (blocks/journal/view.js). --}}
<div data-wp-interactive="cobbleandcandle/journal" {!! wp_interactivity_data_wp_context(['statusOne' => __('%d post', 'cobbleandcandle'), 'statusOther' => __('%d posts', 'cobbleandcandle')]) !!} data-wp-init="callbacks.init" data-wp-on--click="actions.link" data-wp-on--submit="actions.search">
  <p class="sr" role="status" data-j="status"></p>
  <section class="section section--first jr-head">
    <div class="container">
      <div class="jfade" data-j="head">
      @if (count($crumbs) > 1)
        <nav class="crumbs" aria-label="{{ __('Breadcrumb', 'cobbleandcandle') }}">
          <ol>
            @foreach ($crumbs as [$label, $url])
              @if ($url !== '')
                <li><a href="{!! esc_url($url) !!}">{{ cobble_plain_text($label) }}</a></li>
              @else
                <li aria-current="page">{{ cobble_plain_text($label) }}</li>
              @endif
            @endforeach
          </ol>
        </nav>
      @endif
      <p class="eyebrow">{{ $eyebrow }}</p>
      <h1 class="h1 h1--page">{{ $title }}</h1>
      @if ($intro !== '')
        <p class="lede">{{ $intro }}</p>
      @endif
      </div>
    </div>
  </section>

  <section class="section jr-list" aria-labelledby="{{ $hid }}-posts">
    <div class="container">
      <h2 class="sr" id="{{ $hid }}-posts" tabindex="-1" data-j="posts-heading">{{ __('Posts', 'cobbleandcandle') }}</h2>
      <div class="jfade" data-j="feature">
      @if ($feature)
        <article class="jfeat">
          <a class="jfeat-m" href="{!! esc_url($feature['url']) !!}" tabindex="-1" aria-hidden="true"><x-media :image-id="$feature['image_id']" kind="dish-plate" ratio="r-16x9" size="large" eager /></a>
          <div class="jfeat-b">
            <p class="eyebrow">{{ $feature['sticky'] ? __('Featured', 'cobbleandcandle') : __('Latest', 'cobbleandcandle') }}@if ($feature['cats']) · {{ $feature['cats'][0]['name'] }}@endif</p>
            <h2 class="h2 jfeat-t"><a href="{!! esc_url($feature['url']) !!}">{{ $feature['title'] }}</a></h2>
            <p class="jfeat-e">{{ $feature['excerpt'] }}</p>
            <p class="jcard-f"><time datetime="{{ $feature['iso'] }}">{{ $feature['date'] }}</time><span aria-hidden="true">·</span>{{ sprintf(__('%d min read', 'cobbleandcandle'), $feature['read_min']) }}<span aria-hidden="true">·</span>{{ $feature['author'] }}</p>
            <p><a class="btn btn--primary" href="{!! esc_url($feature['url']) !!}">{{ __('Read the post', 'cobbleandcandle') }}<span class="sr"> {{ $feature['title'] }}</span></a></p>
          </div>
        </article>
      @endif
      </div>
      <div class="jbar">
        @if ($attributes['showSearch'])
          <form class="jsearch" role="search" method="get" action="{!! esc_url(home_url('/')) !!}">
            <label class="sr" for="{{ $hid }}-s">{{ __('Search the journal', 'cobbleandcandle') }}</label>
            <x-icon name="search" />
            <input id="{{ $hid }}-s" type="search" name="s" value="{{ cobble_plain_text(get_search_query(false)) }}" placeholder="{{ __('Search the journal', 'cobbleandcandle') }}">
            <input type="hidden" name="post_type" value="post">
            <button class="btn btn--primary" type="submit">{{ __('Search', 'cobbleandcandle') }}</button>
          </form>
        @endif
        <div data-j="sort">
        @if ($attributes['showSort'] && ! is_search())
          <p class="jsort" role="group" aria-label="{{ __('Sort posts', 'cobbleandcandle') }}">
            <a href="{!! esc_url($here) !!}" @if (! $oldest) aria-current="true" @endif>{{ __('Newest', 'cobbleandcandle') }}</a>
            <a href="{!! esc_url(add_query_arg('sort', 'oldest', $here)) !!}" @if ($oldest) aria-current="true" @endif>{{ __('Oldest', 'cobbleandcandle') }}</a>
          </p>
        @endif
        </div>
      </div>
      @if ($attributes['showCategories'] && $cats)
        <nav class="fchips jcats" data-j="chips" aria-label="{{ __('Journal categories', 'cobbleandcandle') }}">
          <a class="fchip-b" href="{!! esc_url($index) !!}" @if (! $current && ! is_search() && ! is_tag()) aria-current="page" @endif>{{ __('All', 'cobbleandcandle') }}</a>
          @foreach ($cats as $cat)
            <a class="fchip-b" href="{!! esc_url(get_category_link($cat)) !!}" @if ($current === $cat->term_id) aria-current="page" @endif>{{ cobble_plain_text($cat->name) }} <span class="jcount">{{ $cat->count }}</span></a>
          @endforeach
        </nav>
      @endif
      <div class="jfade" data-j="grid">
      @if ($cards)
        <div class="grid-3 jgrid">@foreach ($cards as $card)<x-post-card :post="$card" />@endforeach</div>
      @elseif (! $feature)
        <p class="empty">{{ is_search() ? __('Nothing in the journal matches that search. Try fewer words, or pick a category.', 'cobbleandcandle') : __('Nothing has been posted here yet. Check back soon.', 'cobbleandcandle') }}</p>
      @endif
      @if ($links)
        <nav class="jpages" aria-label="{{ __('Journal pages', 'cobbleandcandle') }}">{!! wp_kses_post(implode('', $links)) !!}</nav>
      @endif
      </div>
    </div>
  </section>

  <div class="jfade" data-j="extras">
  @if ($attributes['showPress'] && $main && ! $filtered && $paged === 1 && function_exists('cobble_journal_posts'))
    @if (cobble_journal_posts(1, 'press'))
      <section class="section section--alt" aria-labelledby="{{ $hid }}-press">
        <div class="container">
          <x-section-head :eyebrow="__('In the press', 'cobbleandcandle')" :title="__('What the papers say', 'cobbleandcandle')" center :id="$hid.'-press'" />
          @include('partials.press-cards', ['count' => 3, 'category' => 'press'])
        </div>
      </section>
    @endif
    @if (cobble_journal_posts(1, 'diner-writeups'))
      <section class="section" aria-labelledby="{{ $hid }}-diners">
        <div class="container">
          <x-section-head :eyebrow="__('From our tables', 'cobbleandcandle')" :title="__('Diner write-ups', 'cobbleandcandle')" center :id="$hid.'-diners'" />
          @include('partials.press-cards', ['count' => 3, 'category' => 'diner-writeups'])
        </div>
      </section>
    @endif
  @endif
  </div>
</div>{{-- End of the journal store's region: the subscribe band (and any pasted newsletter embed) stays outside it. --}}

  @if ($attributes['showSubscribe'])
    @php($nlOn = function_exists('cobble_newsletter_ready') && cobble_newsletter_ready() && cobble_newsletter('show_journal'))
    <section class="section section--alt jsub">
      <div class="container jsub-in">
        @if ($nlOn)
          <div class="jsub-nl">@include('partials.newsletter-form', ['place' => 'journal'])</div>
        @endif
        <div @if ($nlOn) class="jsub-rss" @endif>
          <p class="eyebrow">{{ __('Follow along', 'cobbleandcandle') }}</p>
          <h2 class="h3">{{ __('Never miss a post', 'cobbleandcandle') }}</h2>
          <p class="muted">{{ \App\is_pro() ? __('Add the journal to your feed reader, or book a table and see the news in person.', 'cobbleandcandle') : __('Add the journal to your feed reader.', 'cobbleandcandle') }}</p>
        </div>
        <p class="jsub-b"><a class="btn btn--outline" href="{!! esc_url(get_bloginfo('rss2_url')) !!}"><x-icon name="link" /><span>{{ __('Subscribe by RSS', 'cobbleandcandle') }}</span></a>
          @if (\App\is_pro())
            <a class="btn btn--primary" href="{!! esc_url(\App\page_link('/reservations/')) !!}">{{ __('Reserve a table', 'cobbleandcandle') }}</a>
          @endif
        </p>
      </div>
    </section>
  @endif
</div>
