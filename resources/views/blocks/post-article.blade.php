{{-- Journal Post (single post): header with byline and reading time, photo with caption, a table of contents, the text,
     review details, tags, share links, a call to action, author, next and previous posts, and more to read. --}}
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
  $body = '';
  $toc = [];
  if ($item && ! $locked) {
      [$body, $toc] = cobble_journal_toc(apply_filters('the_content', $post->post_content));
  }
  $showToc = $attributes['showToc'] && count($toc) >= 3;
  $showNl = $item && ! $locked && $attributes['showNewsletter'] && function_exists('cobble_newsletter_ready') && cobble_newsletter_ready() && cobble_newsletter('show_post');
  $caption = $item && $item['image_id'] ? trim(wp_strip_all_tags((string) wp_get_attachment_caption($item['image_id']))) : '';
  $authorUrl = $item ? get_author_posts_url($item['author_id']) : '';
  $reserve = \App\page_link('/reservations/');
  // Sharing is a Pro feature.
  $showShare = $attributes['showShare'] && \App\is_pro();
@endphp
@if ($item)
  <div {!! $wrapper !!}>
    @if ($attributes['showProgress'] && ! $locked)
      <div class="jprog" aria-hidden="true" data-wp-interactive="cobbleandcandle/post-article" data-wp-init="callbacks.progress"></div>
    @endif
    <article class="jpost">
      <header class="phero jpost-phero">
        <x-media :image-id="$item['image_id']" kind="dish-plate" ratio="r-hero-s" class="phero-m" size="full" eager />
        <div class="container phero-c">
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
          @if ($item['cats'])
            <p class="eyebrow eyebrow--hero">@foreach ($item['cats'] as $cat)<a href="{!! esc_url($cat['url']) !!}">{{ $cat['name'] }}</a>@if (! $loop->last), @endif @endforeach</p>
          @endif
          <h1 class="h1">{{ $item['title'] }}</h1>
          @if (has_excerpt($post) && ! $locked)
            <p class="lede">{{ $item['excerpt'] }}</p>
          @endif
          <p class="jbyline">
            <a class="jby-a" href="{!! esc_url($authorUrl) !!}" rel="author">{!! wp_kses_post(get_avatar($item['author_id'], 44, '', '', ['class' => 'jby-av'])) !!}<span>{{ __('By', 'cobbleandcandle') }} <b>{{ $item['author'] }}</b></span></a>
            <span><time datetime="{{ $item['iso'] }}">{{ $item['date'] }}</time>@if ($item['edited']) <span class="muted">· {{ sprintf(__('Updated %s', 'cobbleandcandle'), $item['modified']) }}</span>@endif</span>
            @unless ($locked)
              <span>{{ sprintf(__('%d min read', 'cobbleandcandle'), $item['read_min']) }}</span>
            @endunless
          </p>
        </div>
      </header>
      <div class="section jpost-main">
      <div class="container jpost-in">
        @if ($caption !== '' && ! $locked)
          <p class="jpost-cap">{{ __('Photo:', 'cobbleandcandle') }} {{ $caption }}</p>
        @endif
        <div class="jpost-body @if (! $locked && ($showToc || $showShare || $showNl)) jpost-body--rail @endif">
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
              {!! $body !!}
              @if ($tags)
                <p class="jtags"><span class="sr">{{ __('Tags:', 'cobbleandcandle') }}</span>@foreach ($tags as $tag)<a class="chip chip--quiet" href="{!! esc_url(get_tag_link($tag)) !!}" rel="tag">#{{ cobble_plain_text($tag->name) }}</a> @endforeach</p>
              @endif
              @if ($showShare)
                <div class="jshare-end">
                  @include('partials.share-links', ['url' => $item['url'], 'title' => wp_strip_all_tags($item['title']), 'text' => wp_strip_all_tags($item['title']), 'trackId' => $item['id'], 'shareLabel' => __('Share this post', 'cobbleandcandle')])
                </div>
              @endif
              @if ($showNl)
                <div class="jnl-end">@include('partials.newsletter-form', ['place' => 'post'])</div>
              @endif
            @endif
          </div>
          @if (! $locked && ($showToc || $showShare || $showNl))
            <aside class="jpost-side" aria-label="{{ __('In this post', 'cobbleandcandle') }}">
              @if ($showToc)
                <nav class="jtoc" aria-labelledby="jtoc-h">
                  <details open>
                    <summary id="jtoc-h">{{ __('In this post', 'cobbleandcandle') }}<x-icon name="chev-down" /></summary>
                    <ol>
                      @foreach ($toc as $heading)
                        <li class="jtoc-{{ $heading['level'] }}"><a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a></li>
                      @endforeach
                    </ol>
                  </details>
                </nav>
              @endif
              @if ($showShare)
                <div class="jshare-rail">
                  @include('partials.share-links', ['url' => $item['url'], 'title' => wp_strip_all_tags($item['title']), 'text' => wp_strip_all_tags($item['title']), 'trackId' => $item['id'], 'shareLabel' => __('Share this post', 'cobbleandcandle')])
                </div>
              @endif
              @if ($showNl)
                <div class="jnl-rail">@include('partials.newsletter-form', ['place' => 'post'])</div>
              @endif
            </aside>
          @endif
        </div>
        @if (! $locked && $attributes['showCta'] && \App\is_pro())
          <aside class="jcta" aria-label="{{ __('Book a table', 'cobbleandcandle') }}">
            <div>
              <p class="eyebrow">{{ $attributes['ctaEyebrow'] }}</p>
              <h2 class="h3">{{ $attributes['ctaTitle'] }}</h2>
              <p class="muted">{{ $attributes['ctaText'] }}</p>
            </div>
            <p class="jcta-b"><a class="btn btn--primary" href="{!! esc_url($reserve) !!}">{{ __('Reserve a table', 'cobbleandcandle') }}</a> <a class="btn btn--outline" href="{!! esc_url(\App\page_link('/menu/')) !!}">{{ __('See the menu', 'cobbleandcandle') }}</a></p>
          </aside>
        @endif
        @if (! $locked && $attributes['showAuthor'] && $bio !== '')
          <section class="jauthor" aria-label="{{ __('About the author', 'cobbleandcandle') }}">
            {!! wp_kses_post(get_avatar($item['author_id'], 72, '', '', ['class' => 'jby-av'])) !!}
            <div><p class="eyebrow">{{ __('Written by', 'cobbleandcandle') }}</p><h2 class="h4"><a href="{!! esc_url($authorUrl) !!}" rel="author">{{ $item['author'] }}</a></h2><p class="muted">{{ cobble_plain_text($bio) }}</p></div>
          </section>
        @endif
        @if (! $locked && ($prev || $next))
          <nav class="jnav" aria-label="{{ __('More posts', 'cobbleandcandle') }}">
            @if ($prev)<a class="jnav-p" href="{!! esc_url(get_permalink($prev)) !!}" rel="prev"><span class="eyebrow">{{ __('Older', 'cobbleandcandle') }}</span><b>{{ cobble_plain_text(get_the_title($prev)) }}</b></a>@else<span></span>@endif
            @if ($next)<a class="jnav-n" href="{!! esc_url(get_permalink($next)) !!}" rel="next"><span class="eyebrow">{{ __('Newer', 'cobbleandcandle') }}</span><b>{{ cobble_plain_text(get_the_title($next)) }}</b></a>@endif
          </nav>
        @endif
      </div>
      </div>
    </article>
    @if (! $locked && $related)
      <section class="section section--alt" aria-labelledby="jp-more">
        <div class="container">
          <x-section-head :eyebrow="__('Keep reading', 'cobbleandcandle')" :title="$item['cats'] ? sprintf(__('More in %s', 'cobbleandcandle'), $item['cats'][0]['name']) : __('More from the journal', 'cobbleandcandle')" id="jp-more" :link="$item['cats'] ? $item['cats'][0]['url'] : $index" :link-label="$item['cats'] ? __('See the whole category', 'cobbleandcandle') : __('All posts', 'cobbleandcandle')" />
          <div class="grid-3 jgrid">@foreach ($related as $card)<x-post-card :post="$card" />@endforeach</div>
        </div>
      </section>
    @endif
  </div>
@elseif (\App\is_editor_preview())
  <div {!! $wrapper !!}><p class="empty">{{ __('Journal Post shows the post being viewed. It is used in the single post template.', 'cobbleandcandle') }}</p></div>
@endif
