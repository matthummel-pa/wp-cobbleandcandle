{{-- Hours Strip: tonight / find us / call to book / all houses, for the current location.
     Bound to the Core plugin's "cobbleandcandle/site" Interactivity store: WordPress renders the directives on the server
     with the first location, and the store swaps in the visitor's saved location and keeps tonight's status current. --}}
@php
  $current = \App\current_location();
  $locations = \App\locations();
@endphp
@if ($current)
  <section {!! $wrapper !!} aria-label="{{ __('Hours and location', 'cobbleandcandle') }}" data-wp-interactive="cobbleandcandle/site" data-wp-init="callbacks.boot">
    <div class="strip">
      <div class="container strip-in">
        <div class="strip-c">
          <p class="eyebrow">{{ __('Tonight', 'cobbleandcandle') }}</p>
          <x-status :status="$current['status']" wp="state.loc.status" />
          @if ($attributes['tonightNote'] !== '')
            <p class="muted">{{ $attributes['tonightNote'] }}</p>
          @endif
        </div>
        <div class="strip-c">
          <p class="eyebrow">{{ __('Find us', 'cobbleandcandle') }}</p>
          <p data-wp-text="state.loc.address">{{ $current['address'] }}</p>
          @if ($current['map_url'] !== '')
            <a class="link-arrow" href="{!! esc_url($current['map_url']) !!}" data-wp-bind--href="state.loc.map_url">{{ __('Directions', 'cobbleandcandle') }}<x-icon name="arrow" /></a>
          @endif
        </div>
        <div class="strip-c">
          <p class="eyebrow">{{ __('Call to book', 'cobbleandcandle') }}</p>
          @if ($current['phone'] !== '')
            <p><a class="strip-phone" href="{!! esc_url($current['tel']) !!}" data-wp-bind--href="state.loc.tel" data-wp-text="state.loc.phone">{{ $current['phone'] }}</a></p>
          @endif
          {{-- translators: %s: today's opening hours --}}
          <p class="muted">{!! wp_kses(sprintf(esc_html__('Today %s', 'cobbleandcandle'), '<span data-wp-text="state.loc.today">'.esc_html($current['today']).'</span>'), ['span' => ['data-wp-text' => true]]) !!}</p>
        </div>
        @if (count($locations) > 1)
          <div class="strip-c">
            <p class="eyebrow">{{ sprintf(_n('%s house', '%s houses', count($locations), 'cobbleandcandle'), number_format_i18n(count($locations))) }}</p>
            <p>{{ wp_sprintf('%l', array_column($locations, 'name')) }}</p>
            @if ($attributes['locationsUrl'] !== '')
              <a class="link-arrow" href="{!! esc_url($attributes['locationsUrl']) !!}">{{ __('All locations', 'cobbleandcandle') }}<x-icon name="arrow" /></a>
            @endif
          </div>
        @endif
      </div>
    </div>
  </section>
@endif
