{{-- Press and Diner Quotes: quote cards from posts in a category. --}}
@php
  $hid = wp_unique_id('pq-');
  $has = function_exists('cobble_journal_posts') && cobble_journal_posts(1, (string) $attributes['category']);
@endphp
@if ($has)
  <div {!! $wrapper !!}>
    <section class="section section--alt" aria-labelledby="{{ $hid }}">
      <div class="container">
        <x-section-head :eyebrow="$attributes['eyebrow']" :title="$attributes['title']" center :id="$hid" />
        @include('partials.press-cards', ['count' => $attributes['count'], 'category' => $attributes['category']])
      </div>
    </section>
  </div>
@elseif (\App\is_editor_preview())
  <div {!! $wrapper !!}><p class="empty">{{ __('Press and Diner Quotes shows posts from one category. Publish a post in it, with a pull quote, to see it here.', 'cobbleandcandle') }}</p></div>
@endif
