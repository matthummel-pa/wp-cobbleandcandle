{{-- Photo lightbox for the "cobbleandcandle/gallery" Interactivity API store (Gallery Grid, Room Details). Must sit inside
     an element with data-wp-interactive="cobbleandcandle/gallery" and its context. $label, $prev, $next: accessible names. --}}
<dialog class="lb" aria-label="{{ $label }}" data-wp-on--close="actions.closed" data-wp-on--keydown="actions.keys">
  <div class="lb-in">
    <figure class="lb-fig">
      <div class="lb-media"></div>
      <figcaption><span class="lb-cap" data-wp-text="context.caption"></span><span class="lb-count" data-wp-text="context.count"></span></figcaption>
    </figure>
    <button type="button" class="icon-btn lb-close" data-wp-on--click="actions.close"><x-icon name="close" /><span class="sr">{{ __('Close', 'cobbleandcandle') }}</span></button>
    <button type="button" class="icon-btn lb-prev" data-wp-on--click="actions.prev"><x-icon name="chev-left" /><span class="sr">{{ $prev }}</span></button>
    <button type="button" class="icon-btn lb-next" data-wp-on--click="actions.next"><x-icon name="chev-right" /><span class="sr">{{ $next }}</span></button>
  </div>
</dialog>
