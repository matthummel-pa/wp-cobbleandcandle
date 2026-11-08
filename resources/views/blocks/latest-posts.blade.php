{{-- Latest from the Journal: the newest posts as cards, with a link to the journal. --}}
@php
  $hid = wp_unique_id('lp-');
  $cards = function_exists('cobble_journal_posts') ? cobble_journal_posts((int) $attributes['count'], (string) $attributes['category']) : [];
  $index = (int) get_option('page_for_posts') ? get_permalink((int) get_option('page_for_posts')) : home_url('/');
@endphp
@if ($cards)
  <div {!! $wrapper !!}>
    <section class="section" aria-labelledby="{{ $hid }}">
      <div class="container">
        <x-section-head :eyebrow="$attributes['eyebrow']" :title="$attributes['title']" :id="$hid" :link="$index" :link-label="__('Read the journal', 'cobbleandcandle')" />
        <div class="grid-3 jgrid">@foreach ($cards as $card)<x-post-card :post="$card" />@endforeach</div>
      </div>
    </section>
  </div>
@elseif (\App\is_editor_preview())
  <div {!! $wrapper !!}><p class="empty">{{ __('Latest from the Journal shows your newest posts. Publish a post to see it here.', 'cobbleandcandle') }}</p></div>
@endif
