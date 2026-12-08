{{-- Menu Teaser: ARIA tabs (Interactivity API) with the first dishes of each menu + a specials board (HANDOFF §3, §8). --}}
@php
  $menus = \App\menus();
  $hid = wp_unique_id('menu-');
  $board = [];
  foreach ($menus as $m) {
      if ($m['term']->slug === $attributes['boardMenu']) {
          $board = \App\menu_preview($m, 3);
      }
  }
  // The tabs: the Core plugin's "cobbleandcandle/menu-teaser" store (blocks/menu-teaser/view.js). These are the server
  // copies of its derived state, so the first tab renders selected and the other panels hidden before any script runs.
  $selected = static function (): bool {
      $c = wp_interactivity_get_context();
      return isset($c['active'], $c['index']) && $c['active'] === $c['index'];
  };
  wp_interactivity_state('cobbleandcandle/menu-teaser', [
      'isSelected' => $selected,
      'tabIndex' => static fn (): int => $selected() ? 0 : -1,
  ]);
@endphp
@if ($menus)
  <section {!! $wrapper !!} aria-labelledby="{{ $hid }}">
    <div class="section section--alt texture">
      <div class="container menu-teaser">
        <div class="mt-main" data-wp-interactive="cobbleandcandle/menu-teaser" {!! wp_interactivity_data_wp_context(['active' => 0]) !!}>
          <header class="sh"><div class="sh-text">
            <p class="eyebrow">{{ $attributes['eyebrow'] }}</p>
            <h2 class="h2" id="{{ $hid }}">{{ $attributes['title'] }}</h2>
            @if ($attributes['intro'] !== '')
              <p class="sh-intro">{{ $attributes['intro'] }}</p>
            @endif
          </div></header>
          <div class="tabs" role="tablist" aria-label="{{ __('Menus', 'cobbleandcandle') }}" data-wp-on--keydown="actions.keys">
            @foreach ($menus as $i => $m)
              <button type="button" role="tab" class="tab" id="{{ $hid }}-t{{ $i }}" aria-controls="{{ $hid }}-p{{ $i }}"
                      {!! wp_interactivity_data_wp_context(['index' => $i]) !!}
                      data-wp-bind--aria-selected="state.isSelected" data-wp-bind--tabindex="state.tabIndex" data-wp-on--click="actions.select">{{ $m['term']->name }}</button>
            @endforeach
          </div>
          @foreach ($menus as $i => $m)
            <div role="tabpanel" class="tabpanel" id="{{ $hid }}-p{{ $i }}" aria-labelledby="{{ $hid }}-t{{ $i }}" tabindex="0" {!! wp_interactivity_data_wp_context(['index' => $i]) !!} data-wp-bind--hidden="!state.isSelected">
              @if ($m['intro'] !== '')
                <p class="tab-intro">{{ $m['intro'] }}</p>
              @endif
              <ul class="mlist">
                @foreach (\App\menu_preview($m, (int) $attributes['rows']) as $item)
                  <x-menu-row :item="$item" />
                @endforeach
              </ul>
            </div>
          @endforeach
          <noscript><style>.tabpanel[hidden]{display:block!important}</style></noscript>
          <div class="cta-row">
            @if ($attributes['menuUrl'] !== '')
              <x-button :href="$attributes['menuUrl']">{{ __('See the full menu', 'cobbleandcandle') }}</x-button>
            @endif
            @if ($attributes['pdfUrl'] !== '')
              <x-button :href="$attributes['pdfUrl']" variant="text" icon="download">{{ __('Printable PDF', 'cobbleandcandle') }}</x-button>
            @endif
          </div>
        </div>
        @includeWhen($board, 'partials.board', ['items' => $board, 'eyebrow' => $attributes['boardEyebrow'], 'title' => $attributes['boardTitle'], 'foot' => $attributes['boardFoot']])
      </div>
    </div>
  </section>
@endif
