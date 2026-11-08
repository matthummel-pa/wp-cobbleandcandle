{{-- Journal Post (single post): header with byline and reading time, photo, text, press or review details, tags, share,
     author, next and previous posts, and more to read. --}}
@php
  $post = \App\context_post();
  $item = $post && $post->post_type === 'post' && function_exists('cobble_journal_post') ? cobble_journal_post($post) : [];
  $locked = $item && post_password_required($post);
  $tags = $item ? get_the_tags($post->ID) : [];
  $related = $item && $attributes['showRelated'] ? cobble_journal_posts(3, $item['cats'] ? $item['cats'][0]['slug'] : '', $item['id']) : [];
  $prev = $item && $attributes['showNav'] ? get_previous_post() : null;
  $next = $item && $attributes['showNav'] ? get_next_post() : null;
  $index = (int) get_option('page_for_posts') ? get_permalink((int) get_option('page_for_posts')) : home_url('/');
  $crumbs = \App\crumbs();
  $bio = $item ? (string) get_the_author_meta('description', $item['author_id']) : '';
@endphp
@if ($item)
  <div {!! $wrapper !!}>
    <article class="section section--first jpost">
      <div class="container jpost-in">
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
        <header class="jpost-h">
          @if ($item['cats'])
            <p class="eyebrow">@foreach ($item['cats'] as $cat)<a href="{!! esc_url($cat['url']) !!}">{{ $cat['name'] }}</a>@if (! $loop->last), @endif @endforeach</p>
          @endif
          <h1 class="h1 h1--page">{{ $item['title'] }}</h1>
          @if (has_excerpt($post) && ! $locked)
            <p class="lede">{{ $item['excerpt'] }}</p>
          @endif
          <p class="jbyline">
            <span class="jby-a">{!! wp_kses_post(get_avatar($item['author_id'], 44, '', '', ['class' => 'jby-av'])) !!}<span>{{ __('By', 'cobbleandcandle') }} <b>{{ $item['author'] }}</b></span></span>
            <span><time datetime="{{ $item['iso'] }}">{{ $item['date'] }}</time>@if ($item['edited']) <span class="muted">· {{ sprintf(__('Updated %s', 'cobbleandcandle'), $item['modified']) }}</span>@endif</span>
            <span>{{ sprintf(__('%d min read', 'cobbleandcandle'), $item['read_min']) }}</span>
          </p>
        </header>
        @if ($item['image_id'])
          <x-media :image-id="$item['image_id']" kind="dish-plate" ratio="r-16x9" class="jpost-hero" size="full" eager />
        @endif
        <div class="jpost-body">
          <div class="prose jpost-text">
            @if ($locked)
              {!! get_the_password_form($post) !!}
            @else
              @if ($item['quote'] !== '' || $item['source'] !== '')
                <aside class="jreview">
                  @if ($item['rating'] > 0)
                    <p class="pq-stars"><span aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<x-icon name="star" class="{{ $i <= round($item['rating']) ? 'i is-on' : 'i' }}" />@endfor</span><span class="sr">{{ sprintf(__('Rated %s out of 5', 'cobbleandcandle'), rtrim(rtrim(number_format($item['rating'], 1), '0'), '.')) }}</span></p>
                  @endif
                  @if ($item['quote'] !== '')<blockquote><p>{{ $item['quote'] }}</p></blockquote>@endif
                  @if ($item['source'] !== '')<p class="jreview-s">{{ $item['source'] }}@if ($item['link'] !== '') · <a href="{!! esc_url($item['link']) !!}" rel="noopener">{{ __('Read the full review', 'cobbleandcandle') }}</a>@endif</p>@endif
                </aside>
              @endif
              {!! apply_filters('the_content', $post->post_content) !!}
              @if ($tags)
                <p class="jtags">@foreach ($tags as $tag)<a class="chip chip--quiet" href="{!! esc_url(get_tag_link($tag)) !!}">#{{ cobble_plain_text($tag->name) }}</a> @endforeach</p>
              @endif
            @endif
          </div>
          @if (! $locked && $attributes['showShare'])
            <aside class="jpost-side" aria-label="{{ __('Share this post', 'cobbleandcandle') }}">
              @include('partials.share-links', ['url' => $item['url'], 'title' => wp_strip_all_tags($item['title']), 'text' => wp_strip_all_tags($item['title']), 'trackId' => $item['id'], 'shareLabel' => __('Share this post', 'cobbleandcandle')])
            </aside>
          @endif
        </div>
        @if (! $locked && $attributes['showAuthor'] && $bio !== '')
          <section class="jauthor" aria-label="{{ __('About the author', 'cobbleandcandle') }}">
            {!! wp_kses_post(get_avatar($item['author_id'], 72, '', '', ['class' => 'jby-av'])) !!}
            <div><p class="eyebrow">{{ __('Written by', 'cobbleandcandle') }}</p><h2 class="h4">{{ $item['author'] }}</h2><p class="muted">{{ cobble_plain_text($bio) }}</p></div>
          </section>
        @endif
        @if (! $locked && ($prev || $next))
          <nav class="jnav" aria-label="{{ __('More posts', 'cobbleandcandle') }}">
            @if ($prev)<a class="jnav-p" href="{!! esc_url(get_permalink($prev)) !!}"><span class="eyebrow">{{ __('Older', 'cobbleandcandle') }}</span><b>{{ cobble_plain_text(get_the_title($prev)) }}</b></a>@else<span></span>@endif
            @if ($next)<a class="jnav-n" href="{!! esc_url(get_permalink($next)) !!}"><span class="eyebrow">{{ __('Newer', 'cobbleandcandle') }}</span><b>{{ cobble_plain_text(get_the_title($next)) }}</b></a>@endif
          </nav>
        @endif
      </div>
    </article>
    @if (! $locked && $related)
      <section class="section section--alt" aria-labelledby="jp-more">
        <div class="container">
          <x-section-head :eyebrow="__('Keep reading', 'cobbleandcandle')" :title="__('More from the journal', 'cobbleandcandle')" id="jp-more" :link="$index" :link-label="__('All posts', 'cobbleandcandle')" />
          <div class="grid-3 jgrid">@foreach ($related as $card)<x-post-card :post="$card" />@endforeach</div>
        </div>
      </section>
    @endif
  </div>
@elseif (\App\is_editor_preview())
  <div {!! $wrapper !!}><p class="empty">{{ __('Journal Post shows the post being viewed. It is used in the single post template.', 'cobbleandcandle') }}</p></div>
@endif
