{{-- Locations Explorer (HANDOFF §3 Locations): house buttons switch the panel and the site-wide location, through the
     Core plugin's "cobbleandcandle/site" Interactivity store. The server marks the current house, so it reads right
     before the store loads. --}}
@php
  $locations = \App\locations();
  $current = \App\current_location();
@endphp
@if ($locations)
  <div {!! $wrapper !!}>
    <section class="section" data-wp-interactive="cobbleandcandle/site" data-wp-init="callbacks.boot">
      <div class="container">
        @if (count($locations) > 1)
          <div class="ltabs" role="group" aria-label="{{ __('Choose a location', 'cobbleandcandle') }}">
            @foreach ($locations as $i => $l)
              <button type="button" class="ltab" aria-pressed="{{ $l['id'] === $current['id'] ? 'true' : 'false' }}"
                      {!! wp_interactivity_data_wp_context(['index' => $i]) !!} data-wp-bind--aria-pressed="state.isCurrent.{{ $l['slug'] }}" data-wp-on--click="actions.pick">
                <span class="ltab-n">{{ $i + 1 }}</span>
                <span><b>{{ $l['name'] }}</b><x-status :status="$l['status']" :of="$l['slug']" size="sm" /></span>
              </button>
            @endforeach
          </div>
        @endif
        @foreach ($locations as $i => $l)
          <div class="lpanel" @if ($l['id'] !== $current['id']) hidden @endif data-wp-bind--hidden="!state.isCurrent.{{ $l['slug'] }}">
            @include('partials.location-panel', ['l' => $l, 'pin' => $i, 'reserveUrl' => $attributes['reserveUrl'], 'reserveLabel' => $attributes['reserveLabel'], 'detailsUrl' => $l['url']])
          </div>
        @endforeach
      </div>
    </section>
  </div>
@endif
