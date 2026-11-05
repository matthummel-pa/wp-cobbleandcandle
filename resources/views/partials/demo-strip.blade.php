{{-- Demo strip: says demo content is included and introduces the creator (Theme Settings → Brand → Demo strip). Included by partials/demo-bar.blade.php with @includeIf, and left out of the store zip by .github/scripts/pack-theme.sh, so a bought theme never has it. --}}
@php
  $creatorPhoto = (int) \App\brand('creator_photo');
  $creatorTagline = \App\brand('creator_tagline');
  $creatorUrl = esc_url_raw(\App\brand('creator_button_url'));
  $creatorLabel = \App\brand('creator_button_label') ?: __('Get in touch', 'cobbleandcandle');
@endphp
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
