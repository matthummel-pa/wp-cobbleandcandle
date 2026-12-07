{{-- Gallery Grid (HANDOFF §3 Gallery): category chips, a dense grid (wide/tall tiles by photo shape),
     and a <dialog> lightbox with arrows, Esc and focus return. Placeholder art until photos are chosen. --}}
@php
  $ids = array_values(array_filter(array_map('intval', (array) $attributes['imageIds'])));
  $items = [];
  $cats = [];
  foreach ($ids as $id) {
      $meta = wp_get_attachment_metadata($id) ?: [];
      $w = (int) ($meta['width'] ?? 0);
      $h = (int) ($meta['height'] ?? 0);
      $terms = get_the_terms($id, 'cobble_gallery');
      $term = $terms && ! is_wp_error($terms) ? $terms[0] : null;
      if ($term) {
          $cats[$term->slug] = $term->name;
      }
      $items[] = [
          'id' => $id,
          'art' => '',
          'cat' => $term ? $term->slug : '',
          'caption' => wp_get_attachment_caption($id) ?: (string) get_post_meta($id, '_wp_attachment_image_alt', true),
          'shape' => $w && $h ? ($w > $h * 1.3 ? 'g-w' : ($h > $w * 1.2 ? 'g-t' : '')) : '',
          'full' => (string) wp_get_attachment_image_url($id, 'full'),
      ];
  }
  if (! $items) {
      // Demo tiles from the mockups until photos are chosen.
      $cats = ['rooms' => __('Rooms', 'cobbleandcandle'), 'plates' => __('Plates', 'cobbleandcandle'), 'cellar' => __('Cellar & bar', 'cobbleandcandle'), 'outside' => __('Outside', 'cobbleandcandle')];
      foreach ([
          ['room', 'rooms', __('The front room at dusk', 'cobbleandcandle'), 'g-w'], ['dish-plate', 'plates', __('Signature plate', 'cobbleandcandle'), ''],
          ['cellar', 'cellar', __('The vaulted cellar', 'cobbleandcandle'), 'g-t'], ['dish-dessert', 'plates', __('Pudding course', 'cobbleandcandle'), ''],
          ['facade', 'outside', __('Our front door', 'cobbleandcandle'), 'g-t'], ['bar', 'cellar', __('The back bar', 'cobbleandcandle'), 'g-w'],
          ['dish-pie', 'plates', __('From the oven', 'cobbleandcandle'), ''], ['hearth', 'rooms', __('The hearth, lit nightly', 'cobbleandcandle'), ''],
          ['table', 'rooms', __('Long table for a private supper', 'cobbleandcandle'), 'g-w'], ['dish-board', 'plates', __('Cheese from the cave', 'cobbleandcandle'), 'g-t'],
          ['chef', 'rooms', __('The pass', 'cobbleandcandle'), 'g-t'], ['dish-duck', 'plates', __('Dry-aged duck', 'cobbleandcandle'), 'g-w'],
      ] as [$art, $cat, $caption, $shape]) {
          $items[] = ['id' => 0, 'art' => $art, 'cat' => $cat, 'caption' => $caption, 'shape' => $shape, 'full' => ''];
      }
  }
@endphp
<div {!! $wrapper !!}>
  {{-- Interactivity API store "cobbleandcandle/gallery" (Core plugin, js/gallery.js): the filter state lives in this
       gallery's context; the chips and tiles are plain elements the store toggles, so they work as links without JS. --}}
  <section class="section" data-wp-interactive="cobbleandcandle/gallery" {!! wp_interactivity_data_wp_context(['filter' => 'all', 'index' => 0, 'caption' => '', 'count' => '']) !!}
           @if (count($cats) > 1) data-wp-watch="callbacks.applyFilter" @endif>
    <div class="container">
      @if (count($cats) > 1)
        <div class="fchips gal-chips" role="group" aria-label="{{ __('Filter gallery', 'cobbleandcandle') }}">
          <button type="button" class="fchip-b" aria-pressed="true" data-cat="all" data-wp-on--click="actions.filter">{{ __('All', 'cobbleandcandle') }}</button>
          @foreach ($cats as $slug => $name)
            <button type="button" class="fchip-b" aria-pressed="false" data-cat="{{ $slug }}" data-wp-on--click="actions.filter">{{ $name }}</button>
          @endforeach
        </div>
      @endif
      <ul class="ggrid">
        @foreach ($items as $item)
          <li class="gitem {{ $item['shape'] }}" data-cat="{{ $item['cat'] }}">
            {{-- Photos are real links to the full image (crawlable, and they work without JS); the lightbox takes over on click. --}}
            @php($tag = $item['full'] !== '' ? 'a' : 'button')
            <{{ $tag }} @if ($tag === 'a') href="{!! esc_url($item['full']) !!}" @else type="button" @endif class="gbtn" data-full="{!! esc_url($item['full']) !!}" data-wp-on--click="actions.open"
                    aria-label="{{ $item['caption'] !== '' ? sprintf(__('Open image: %s', 'cobbleandcandle'), $item['caption']) : __('Open image', 'cobbleandcandle') }}">
              <x-media :image-id="$item['id']" :kind="$item['art'] ?: 'room'" ratio="r-fill" size="medium_large" />
              @if ($item['caption'] !== '')
                <span class="gcap">{{ $item['caption'] }}</span>
              @endif
              <span class="gzoom"><x-icon name="expand" /></span>
            </{{ $tag }}>
          </li>
        @endforeach
      </ul>
    </div>
    @include('partials.lightbox', ['label' => __('Image viewer', 'cobbleandcandle'), 'prev' => __('Previous image', 'cobbleandcandle'), 'next' => __('Next image', 'cobbleandcandle')])
  </section>
</div>
