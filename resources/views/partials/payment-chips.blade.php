{{-- Payment methods as plain-text chips (no card logos). $methods: list of labels; $note: short text; $label: the heading text;
     $tag: p (footer) or h3 (location panel); $labelClass: extra classes on the heading. Prints nothing when there is nothing to show. --}}
@php($labelId = wp_unique_id('pay-l'))
@if (! empty($methods) || ($note ?? '') !== '')
  <div class="pay">
    <{{ $tag ?? 'p' }} class="pay-l {{ $labelClass ?? '' }}" id="{{ $labelId }}">{{ $label }}</{{ $tag ?? 'p' }}>
    @if (! empty($methods))
      <ul class="pay-chips" aria-labelledby="{{ $labelId }}">
        @foreach ($methods as $method)
          <li>{{ $method }}</li>
        @endforeach
      </ul>
    @endif
    @if (($note ?? '') !== '')
      <p class="pay-n">{{ $note }}</p>
    @endif
  </div>
@endif
