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
  $locations = \App\locations();
  $current = \App\current_location();
  $phone = $current['phone'] ?? \App\brand('phone');
  $orderUrl = $orderUrl ?: ($current['order_url'] ?? '');
  $showUtility = $attributes['showUtilityBar'] && ($locations || $phone !== '');
  // Demo tools: the demo bar (style and business-type switchers, "Get this theme"), its pre-paint script and the drawer
  // switchers. They exist only in the demo build. The store zip leaves partials/demo-bar.blade.php out, so the block
  // setting does nothing there and a customer's site never shows a theme advert.
  $demoTools = $attributes['showStyleSwitcher'] && view()->exists('partials.demo-bar');
@endphp
<div {!! $wrapper !!} x-data="siteHeader">
  @if ($demoTools)
    @include('partials.demo-bar')
  @endif
  @if ($locations)
    <script type="application/json" id="cobble-locations">{!! \App\locations_json() !!}</script>
    <script type="application/json" id="cobble-status">{!! \App\status_json() !!}</script>
  @endif
  @if ($demoTools)
    {{-- Demo only: re-apply a visitor's chosen direction (or ?theme=) before the page paints. Remembered per business kind. --}}
    @php($directionsPattern = implode('|', array_map(fn ($d) => preg_quote($d, '/'), array_keys(\App\directions()))))
    {!! wp_get_inline_script_tag("(function(d){try{var k=d.documentElement.dataset.kind?'rm-theme:'+d.documentElement.dataset.kind:'rm-theme';var t=new URLSearchParams(location.search).get('theme')||localStorage.getItem(k);if(/^(".$directionsPattern.")$/.test(t)){d.documentElement.dataset.theme=t;localStorage.setItem(k,t)}var b=d.querySelector('[data-demobar]');if(b&&sessionStorage.getItem('rm-demobar')==='hidden'){b.hidden=true}}catch(e){}})(document);") !!}
  @endif
  @if ($showUtility)
    <div class="util" role="region" aria-label="{{ __('Contact', 'cobbleandcandle') }}">
      <div class="container util-in">
        <div class="util-l">
          @if (count($locations) > 1)
            @include('partials.location-switcher', ['locations' => $locations, 'current' => $current])
          @endif
          @if ($current)
            <span class="util-status"><x-status :status="$current['status']" bind="$store.site.loc.status" /></span>
          @endif
          @if ($phone !== '')
            <a class="util-phone" href="{!! esc_url('tel:'.preg_replace('/[^0-9+]/', '', $phone)) !!}" @if ($current) :href="$store.site.loc.tel" @endif><x-icon name="phone" /><span @if ($current) x-text="$store.site.loc.phone" @endif>{{ $phone }}</span></a>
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
        <button type="button" class="hdr-burger" aria-controls="drawer" aria-expanded="false" :aria-expanded="open.toString()" x-ref="burger" @click="openDrawer()">
          <x-icon name="menu" /><span class="sr">{{ __('Open menu', 'cobbleandcandle') }}</span>
        </button>
      </div>
    </div>
  </header>

  <div class="drawer" id="drawer" hidden :hidden="!open" x-ref="drawer" @keydown.escape.window="closeDrawer()" @keydown="trap($event)">
    <div class="drawer-in" role="dialog" aria-modal="true" aria-label="{{ __('Site menu', 'cobbleandcandle') }}">
      <div class="drawer-top">
        @include('partials.brand')
        <button type="button" class="icon-btn" @click="closeDrawer()"><x-icon name="close" /><span class="sr">{{ __('Close menu', 'cobbleandcandle') }}</span></button>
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
      @if ($demoTools)
        <div class="drawer-theme"><p class="eyebrow">{{ __('Demo', 'cobbleandcandle') }}</p>@include('partials.kind-switcher')@include('partials.theme-switcher')</div>
      @endif
    </div>
  </div>
</div>
