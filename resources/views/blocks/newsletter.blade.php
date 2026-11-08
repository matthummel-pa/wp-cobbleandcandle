{{-- Newsletter Sign-up block: the form from Settings → Theme Settings → Newsletter, in a band. --}}
@php($ready = function_exists('cobble_newsletter_ready') && cobble_newsletter_ready())
@if ($ready)
  <div {!! $wrapper !!}>
    <section class="section section--alt">
      <div class="container nl-band">
        @include('partials.newsletter-form', ['place' => 'band'])
      </div>
    </section>
  </div>
@elseif (\App\is_editor_preview())
  <div {!! $wrapper !!}><p class="empty">{{ __('Newsletter Sign-up shows your form once you choose where sign-ups go: Settings, Theme Settings, Newsletter.', 'cobbleandcandle') }}</p></div>
@endif
