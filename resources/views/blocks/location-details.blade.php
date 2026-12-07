{{-- Location Details: the location chosen in the block (locationId), else the location being viewed (single location
     template), else the current one. --}}
@php
  $chosen = (int) ($attributes['locationId'] ?? 0);
  $post = \App\context_post();
  $l = [];
  if (function_exists('cobble_is_visible_location') && cobble_is_visible_location($chosen)) {
      $l = cobble_location($chosen);
  }
  if (! $l) {
      $l = $post && $post->post_type === 'cobble_location' && function_exists('cobble_location') ? cobble_location($post) : \App\current_location();
  }
  $pin = array_search($l['id'] ?? 0, array_column(\App\locations(), 'id'), true);
@endphp
@if ($l)
  <div {!! $wrapper !!}>
    <section class="section">
      <div class="container lpanel">
        @include('partials.location-panel', ['l' => $l, 'pin' => $pin === false ? -1 : $pin, 'heading' => 'h2', 'reserveUrl' => $attributes['reserveUrl'], 'reserveLabel' => $attributes['reserveLabel']])
      </div>
    </section>
  </div>
@endif
