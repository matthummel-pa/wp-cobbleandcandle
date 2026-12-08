{{-- Events Archive (HANDOFF §3 Events): featured next event, type filter chips, event rows, regulars + board. --}}
@php
  $events = \App\upcoming_events(50);
  $featured = $attributes['showFeatured'] ? ($events[0] ?? null) : null;
  $types = array_values(array_unique(array_filter(array_column($events, 'type'))));
  $regulars = array_filter(array_map('trim', explode("\n", $attributes['regulars'])));
  $board = [];
  foreach (\App\menus() as $m) {
      if ($m['term']->slug === $attributes['boardMenu']) {
          $board = \App\menu_preview($m, 3);
      }
  }
  $hid = wp_unique_id('ev-');
  // The type filter: the Core plugin's "cobbleandcandle/events-archive" store (blocks/events-archive/view.js). Server
  // copies of its derived state, so "All" renders chosen and every row shows before any script runs.
  wp_interactivity_state('cobbleandcandle/events-archive', [
      'isChosen' => static function (): bool {
          $c = wp_interactivity_get_context();
          return ($c['type'] ?? 'all') === ($c['value'] ?? null);
      },
      'isFilteredOut' => static function (): bool {
          $c = wp_interactivity_get_context();
          $type = $c['type'] ?? 'all';
          return $type !== 'all' && $type !== ($c['kind'] ?? '');
      },
  ]);
@endphp
<div {!! $wrapper !!}>
  <section class="section">
    <div class="container">
      @if ($featured)
        <article class="feature feature--compact card">
          <x-media :image-id="$featured['image_id']" kind="table" ratio="r-4x3" class="feature-m" size="medium" />
          <div class="feature-b">
            <p class="eyebrow">{{ $featured['type'] !== '' ? sprintf(__('Next up · %s', 'cobbleandcandle'), $featured['type']) : __('Next up', 'cobbleandcandle') }}</p>
            <h2 class="h2"><a href="{!! esc_url($featured['url']) !!}">{{ $featured['title'] }}</a></h2>
            @if ($featured['excerpt'] !== '')
              <p>{{ $featured['excerpt'] }}</p>
            @endif
            <ul class="meta-list">
              @if ($featured['iso'] !== '')
                <li><x-icon name="calendar" /><time datetime="{{ $featured['iso'] }}">{{ $featured['when'] }}</time></li>
              @endif
              @if ($featured['location'] !== '')
                <li><x-icon name="pin" />{{ $featured['location'] }}</li>
              @endif
              @if (\App\event_badge($featured) !== '')
                <li><x-icon name="users" />{{ \App\event_badge($featured) }}</li>
              @endif
            </ul>
            <div class="cta-row">
              @php($featuredBook = $featured['booking_url'] !== '' && ($featured['state'] ?? 'open') === 'open')
              @if ($featuredBook)
                @php($featuredLabel = $featured['provider'] !== '' ? sprintf(__('Get tickets on %s', 'cobbleandcandle'), $featured['provider']) : __('Book tickets', 'cobbleandcandle'))
                <x-button :href="$featured['booking_url']" icon="ticket" rel="noopener" data-track="event_register_click" :data-track-provider="strtolower($featured['provider'])" :data-track-event-id="$featured['id']" data-track-placement="archive_featured">{{ $featured['price'] !== '' ? sprintf(__('%1$s · %2$s', 'cobbleandcandle'), $featuredLabel, $featured['price']) : $featuredLabel }}</x-button>
              @endif
              <x-button :href="$featured['url']" :variant="$featuredBook ? 'secondary' : 'primary'">{{ __('Details', 'cobbleandcandle') }}</x-button>
            </div>
          </div>
        </article>
      @endif

      <div data-wp-interactive="cobbleandcandle/events-archive" {!! wp_interactivity_data_wp_context(['type' => 'all']) !!}>
        <div class="ev-tools">
          <h2 class="h3" id="{{ $hid }}">{{ $attributes['listTitle'] }}</h2>
          @if (count($types) > 1)
            <div class="fchips" role="group" aria-labelledby="{{ $hid }}">
              <button type="button" class="fchip-b" {!! wp_interactivity_data_wp_context(['value' => 'all']) !!} data-wp-bind--aria-pressed="state.isChosen" data-wp-on--click="actions.choose">{{ __('All', 'cobbleandcandle') }}</button>
              @foreach ($types as $type)
                <button type="button" class="fchip-b" {!! wp_interactivity_data_wp_context(['value' => $type]) !!} data-wp-bind--aria-pressed="state.isChosen" data-wp-on--click="actions.choose">{{ $type }}</button>
              @endforeach
            </div>
          @endif
        </div>
        @if ($events)
          <ol class="evlist">
            @foreach ($events as $event)
              <li class="evrow" {!! wp_interactivity_data_wp_context(['kind' => $event['type']]) !!} data-wp-bind--hidden="state.isFilteredOut">
                @if ($event['day'] !== '')
                  <div class="datebox" aria-hidden="true"><span class="db-w">{{ $event['weekday'] }}</span><span class="db-d">{{ $event['day'] }}</span><span class="db-m">{{ $event['month'] }}</span></div>
                @endif
                <div class="evrow-b">
                  <p class="ev-type">{{ implode(' · ', array_filter([$event['type'], $event['location']])) }}</p>
                  <h3 class="h4"><a href="{!! esc_url($event['url']) !!}">{{ $event['title'] }}</a></h3>
                  @if ($event['excerpt'] !== '')
                    <p class="muted">{{ $event['excerpt'] }}</p>
                  @endif
                </div>
                <div class="evrow-m">
                  @if ($event['iso'] !== '')
                    <span><x-icon name="clock" /><time datetime="{{ $event['iso'] }}">{{ $event['when'] }}</time></span>
                  @endif
                  @if ($event['price'] !== '')
                    <span><b>{{ $event['price'] }}</b></span>
                  @endif
                  @if (\App\event_badge($event) !== '')
                    <span class="chip chip--quiet">{{ \App\event_badge($event) }}</span>
                  @endif
                </div>
                <div class="evrow-a"><a class="btn btn--secondary btn--sm" href="{!! esc_url($event['url']) !!}"><span>{{ __('Details', 'cobbleandcandle') }}</span><span class="sr"> {{ sprintf(__('about %s', 'cobbleandcandle'), $event['title']) }}</span></a></div>
              </li>
            @endforeach
          </ol>
        @else
          <p class="empty"><x-icon name="calendar" /> {{ $attributes['emptyText'] }}</p>
        @endif
      </div>
    </div>
  </section>

  @if ($regulars || $board)
    <section class="section section--alt texture">
      <div class="container split split--board">
        <div>
          <x-section-head :eyebrow="$attributes['regularsEyebrow']" :title="$attributes['regularsTitle']" :intro="$attributes['regularsIntro']" />
          @if ($regulars)
            <ul class="ticks">@foreach ($regulars as $line)<li>{{ $line }}</li>@endforeach</ul>
          @endif
        </div>
        @includeWhen($board, 'partials.board', ['items' => $board, 'eyebrow' => $attributes['boardEyebrow'], 'title' => $attributes['boardTitle'], 'foot' => $attributes['boardFoot']])
      </div>
    </section>
  @endif
</div>
