{{-- Call to Action Band (.cta-band): heading + buttons typed on the canvas.
     Since Core 1.8.0 the block saves its inner blocks inside a wrapper (so it can carry an anchor); older bands saved
     them bare. Either way only the inner blocks go inside the band, and the anchor goes on the outer element. --}}
@php
  $inner = \App\unwrap_saved_block($content, 'cobbleandcandle/cta-band');
  $anchor = (string) ($attributes['anchor'] ?? '');
  $wrapper = get_block_wrapper_attributes($anchor !== '' ? ['id' => $anchor] : []);
@endphp
<div {!! $wrapper !!}>
  <section class="cta-band texture">
    <div class="container cta-band-in">{!! $inner !!}</div>
  </section>
</div>
