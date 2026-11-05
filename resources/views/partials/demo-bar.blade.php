{{-- Demo bar: a slim strip above the header with the business-type and style switchers, and under it a second strip that says demo content is included and introduces the creator (Theme Settings → Brand → Demo strip). Only when the Site Header block enables the demo switchers; never on a buyer's site. Hidden for the session with the close button. --}}
@php
  $creatorPhoto = (int) \App\brand('creator_photo');
  $creatorTagline = \App\brand('creator_tagline');
  $creatorUrl = esc_url_raw(\App\brand('creator_button_url'));
  $creatorLabel = \App\brand('creator_button_label') ?: __('Get in touch', 'cobbleandcandle');
@endphp
<div class="demobar" x-data="demoBar" :hidden="hidden" data-demobar>
  <div class="container demobar-in">
    <span class="demobar-brand"><x-icon name="palette" /><strong>{{ __('Cobble & Candle', 'cobbleandcandle') }}</strong> <span class="demobar-tag">{{ __('Theme demo', 'cobbleandcandle') }}</span></span>
    <div class="demobar-sw">
      @include('partials.kind-switcher')
      @include('partials.theme-switcher')
    </div>
    <div class="demobar-r">
      <a class="demobar-cta" href="{!! esc_url(apply_filters('cobbleandcandle/demo_link', 'https://matthummel.com/projects/cobbleandcandle/')) !!}" target="_blank" rel="noopener">{{ __('Get this theme', 'cobbleandcandle') }}<x-icon name="arrow" /></a>
      <button type="button" class="demobar-x" @click="hide()"><x-icon name="close" /><span class="sr">{{ __('Hide the demo bar', 'cobbleandcandle') }}</span></button>
    </div>
  </div>
  <div class="demobar-strip">
    <div class="container demobar-strip-in">
      @if ($creatorPhoto)
        {!! wp_get_attachment_image($creatorPhoto, 'thumbnail', false, ['class' => 'demobar-photo', 'alt' => '', 'loading' => 'lazy', 'width' => 28, 'height' => 28]) !!}
      @endif
      <p class="demobar-note"><strong>{{ __('Demo content included.', 'cobbleandcandle') }}</strong> <span class="demobar-more">{{ __('The dishes, photos and text here are samples you can replace.', 'cobbleandcandle') }}</span></p>
      @if ($creatorTagline !== '')
        <p class="demobar-by">{{ $creatorTagline }}</p>
      @endif
      @if ($creatorUrl !== '')
        <a class="demobar-cta" href="{{ $creatorUrl }}" target="_blank" rel="noopener">{{ $creatorLabel }}<x-icon name="arrow" /><span class="sr">{{ __('(opens in a new tab)', 'cobbleandcandle') }}</span></a>
      @endif
    </div>
  </div>
</div>
