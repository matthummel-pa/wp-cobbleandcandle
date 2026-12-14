{{-- Site Header block: utility bar, split nav with centred crest, Order/Reserve, mobile drawer (HANDOFF §3). --}}
@php
  $reserveUrl = $attributes['reserveUrl'] ?: '';
  $reserveLabel = $attributes['reserveLabel'];
  // A page that declares a business kind (demo pages) gets that kind's primary action: "Book a stay" on the B&B.
  $kind = \App\page_kind();
  if ($kind !== '' && $kind !== 'restaurant' && $reserveUrl !== '') {
    $reserveLabel = \App\kinds()[$kind]['cta'];
    $reserveUrl = \App\page_link(\App\kinds()[$kind]['cta_url']);
  }
  $orderUrl = $attributes['orderUrl'] ?: '';
  // Reservations are a Pro feature: no Reserve button (its page would not exist) on the free edition.
  if (! \App\is_pro()) {
    $reserveUrl = '';
  }
  $locations = \App\locations();
  $current = \App\current_location();
  $phone = $current['phone'] ?? \App\brand('phone');
  $orderUrl = $orderUrl ?: ($current['order_url'] ?? '');
  $showUtility = $attributes['showUtilityBar'] && ($locations || $phone !== '');
@endphp
{{-- The drawer is the Core plugin's "cobbleandcandle/site-header" store (blocks/site-header/view.js). --}}
<div {!! $wrapper !!} data-wp-interactive="cobbleandcandle/site-header" {!! wp_interactivity_data_wp_context(['open' => false]) !!}>
  @if ($showUtility)
    {{-- Location switcher, tonight's status and phone: the Core plugin's "cobbleandcandle/site" Interactivity store. --}}
    <div class="util" role="region" aria-label="{{ __('Contact', 'cobbleandcandle') }}" data-wp-interactive="cobbleandcandle/site" data-wp-init="callbacks.boot">
      <div class="container util-in">
        <div class="util-l">
          @if (count($locations) > 1)
            @include('partials.location-switcher', ['locations' => $locations, 'current' => $current])
          @endif
          @if ($current)
            <span class="util-status"><x-status :status="$current['status']" wp="state.loc.status" /></span>
          @endif
          @if ($phone !== '')
            <a class="util-phone" href="{!! esc_url('tel:'.preg_replace('/[^0-9+]/', '', $phone)) !!}" @if ($current) data-wp-bind--href="state.loc.tel" @endif><x-icon name="phone" /><span @if ($current) data-wp-text="state.loc.phone" @endif>{{ $phone }}</span></a>
          @endif
        </div>
      </div>
    </div>
  @endif

  <header class="hdr" data-hdr>
    <div class="container hdr-in">
      <nav class="nav nav--l" aria-label="{{ __('Primary', 'cobbleandcandle') }}">{!! \App\menu('primary_navigation') !!}</nav>
      @include('partials.brand')
      <div class="hdr-r">
        <nav class="nav nav--r" aria-label="{{ __('Secondary', 'cobbleandcandle') }}">{!! \App\menu('secondary_navigation') !!}</nav>
        @if ($orderUrl !== '')
          <x-button :href="$orderUrl" variant="secondary" size="sm" class="hdr-order">{{ $attributes['orderLabel'] }}</x-button>
        @endif
        @if ($reserveUrl !== '')
          <x-button :href="$reserveUrl" size="sm" class="hdr-reserve">{{ $reserveLabel }}</x-button>
        @endif
        <button type="button" class="hdr-burger" aria-controls="drawer" aria-expanded="false" data-wp-bind--aria-expanded="context.open" data-wp-on--click="actions.openDrawer">
          <x-icon name="menu" /><span class="sr">{{ __('Open menu', 'cobbleandcandle') }}</span>
        </button>
      </div>
    </div>
  </header>

  <div class="drawer" id="drawer" hidden data-wp-bind--hidden="!context.open" data-wp-on-window--keydown="actions.escape" data-wp-on--keydown="actions.trap">
    <div class="drawer-in" role="dialog" aria-modal="true" aria-label="{{ __('Site menu', 'cobbleandcandle') }}">
      <div class="drawer-top">
        @include('partials.brand')
        <button type="button" class="icon-btn" data-wp-on--click="actions.closeDrawer"><x-icon name="close" /><span class="sr">{{ __('Close menu', 'cobbleandcandle') }}</span></button>
      </div>
      <nav aria-label="{{ __('Mobile', 'cobbleandcandle') }}">{!! \App\menu('primary_navigation', 'drawer-nav') !!}{!! \App\menu('secondary_navigation', 'drawer-nav') !!}</nav>
      <div class="drawer-cta">
        @if ($reserveUrl !== '')
          <x-button :href="$reserveUrl" icon="calendar">{{ $reserveLabel }}</x-button>
        @endif
        @if ($orderUrl !== '')
          <x-button :href="$orderUrl" variant="secondary" icon="bag">{{ $attributes['orderLabel'] }}</x-button>
        @endif
      </div>
    </div>
  </div>
</div>
