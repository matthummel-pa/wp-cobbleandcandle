{{-- Value: one promise inside the Values block (icon, title, text), typed on the canvas. --}}
@php
  $icons = array_keys(\App\icon_symbols());
  $title = \App\plain_text($attributes['title']);
  $text = \App\plain_text($attributes['text']);
@endphp
@if ($title !== '' || $text !== '')
  <div {!! get_block_wrapper_attributes(['class' => 'val']) !!}>
    <x-icon :name="in_array($attributes['icon'], $icons, true) ? $attributes['icon'] : 'star'" class="i i--lg i--accent" />
    @if ($title !== '')
      <h3 class="h4">{{ $title }}</h3>
    @endif
    @if ($text !== '')
      <p>{{ $text }}</p>
    @endif
  </div>
@endif
