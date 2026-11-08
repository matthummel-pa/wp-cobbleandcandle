{{-- Full Menu (HANDOFF §3 Menu page): menu tabs, sticky section links with scrollspy, dietary filters
     (AND logic, live count), per-location availability, chef's picks, allergen key, order card. --}}
@php
  $menus = \App\menus();
  $current = \App\current_location();
  $slugs = [];
  foreach (\App\locations() as $l) {
      $slugs[$l['id']] = $l['slug'];
  }
  $locs = fn (array $item): string => implode(' ', array_filter(array_map(fn ($id) => $slugs[(int) $id] ?? '', $item['locations'] ?? [])));
  $picks = (int) $attributes['picks'] > 0 ? \App\chef_picks((int) $attributes['picks']) : [];
  $pdf = $attributes['pdfUrl'] !== '' ? $attributes['pdfUrl'] : (isset($current['id']) ? (string) get_post_meta($current['id'], 'cobble_menu_pdf', true) : '');
  $diets = [
      'v' => [__('Vegetarian', 'cobbleandcandle'), 'leaf'],
      'vg' => [__('Vegan', 'cobbleandcandle'), 'leaf'],
      'gf' => [__('Gluten-free', 'cobbleandcandle'), 'wheat'],
      'spicy' => [__('Spicy', 'cobbleandcandle'), 'chili'],
  ];
  $hid = wp_unique_id('fm-');
  $view = ($attributes['defaultView'] ?? 'list') === 'photos' ? 'photos' : 'list';
  $cols = (int) ($attributes['columns'] ?? 2) === 1 ? 1 : 2;
  $allergenList = \App\allergens();
  $showCal = (bool) ($attributes['showCalories'] ?? false);
  $updatedGmt = '';
  foreach ($menus as $menuForDate) {
      $updatedGmt = max($updatedGmt, (string) ($menuForDate['updated'] ?? ''));
  }
  $updated = $updatedGmt !== '' ? wp_date(get_option('date_format'), strtotime($updatedGmt.' UTC')) : '';
  $orderLinks = $attributes['orderUrl'] !== '' ? [['url' => $attributes['orderUrl'], 'label' => __('Start an order', 'cobbleandcandle')]] : ($current['order_links'] ?? []);
@endphp
@if ($menus)
  <div {!! $wrapper !!}>
    <section class="section section--menu" x-data="menuFilter" data-view="{{ $view }}" aria-label="{{ __('Menus', 'cobbleandcandle') }}"
             data-hidden-one="{{ __('1 dish hidden across the menus', 'cobbleandcandle') }}"
             {{-- translators: %d: number of dishes --}}
             data-hidden-many="{{ __('%d dishes hidden across the menus', 'cobbleandcandle') }}">
      <div class="container">
        <div class="menu-print-head">
          <p class="menu-print-site">{{ \App\site_name() }}</p>
          @if ($current)
            <p class="menu-print-where"><span x-text="$store.site.loc.name">{{ $current['name'] }}</span></p>
          @endif
        </div>
        <div class="menu-tools">
          @if ($current)
            <div class="menu-where">
              <p class="eyebrow">{{ __('Showing the menu at', 'cobbleandcandle') }}</p>
              <p class="h4"><span x-text="$store.site.loc.name">{{ $current['name'] }}</span> <x-status :status="$current['status']" size="sm" bind="$store.site.loc.status" /></p>
              <button type="button" class="btn--link" @click="$dispatch('cobble-open-locations')">{{ __('Change location', 'cobbleandcandle') }}</button>
            </div>
          @endif
          <fieldset class="filters">
            <legend><x-icon name="filter" /> {{ __('Dietary filter', 'cobbleandcandle') }}</legend>
            <div class="fchips">
              @foreach ($diets as $value => [$label, $icon])
                <label class="fchip"><input type="checkbox" value="{{ $value }}" x-model="diets"><span><x-icon :name="$icon" />{{ $label }}</span></label>
              @endforeach
            </div>
            <p class="filter-count" role="status" aria-live="polite" x-text="summary"></p>
          </fieldset>
          <div class="menu-tools-r">
          @if (($attributes['showOrderTop'] ?? true) && $attributes['orderTitle'] !== '')
            <a class="btn btn--primary btn--sm menu-order-top" href="#order" @if ($attributes['orderUrl'] === '') x-show="$store.site.loc.order_links.length" @endif @if (! $orderLinks) hidden @endif><x-icon name="bag" /><span>{{ __('Order online', 'cobbleandcandle') }}</span></a>
          @endif
          @if ($pdf !== '')
            <x-button :href="$pdf" variant="text" icon="download" class="menu-pdf">{{ __('Printable PDF', 'cobbleandcandle') }}</x-button>
          @endif
          </div>
        </div>

        <div class="menu-tools2">
          @if ($attributes['showSearch'] ?? true)
            <div class="menu-search field">
              <label for="{{ $hid }}-q">{{ __('Search the menu', 'cobbleandcandle') }}</label>
              <div class="menu-search-in"><x-icon name="search" /><input id="{{ $hid }}-q" type="search" x-model.debounce.150ms="query" autocomplete="off" placeholder="{{ __('A dish, an ingredient…', 'cobbleandcandle') }}"></div>
            </div>
          @endif
          @if (($attributes['showAllergenFilter'] ?? true) && $allergenList)
            <details class="menu-allergens">
              <summary><x-icon name="filter" /> {{ __('Hide dishes containing…', 'cobbleandcandle') }} <span class="menu-allergens-n" x-show="avoid.length" x-text="avoid.length" hidden></span></summary>
              <div class="fchips">
                @foreach ($allergenList as $key => $label)
                  <label class="fchip"><input type="checkbox" value="{{ $key }}" x-model="avoid"><span>{{ $label }}</span></label>
                @endforeach
              </div>
              <p class="muted">{{ __('Dishes with no allergen details stay on the list. Always tell your server about any allergy.', 'cobbleandcandle') }}</p>
            </details>
          @endif
          <div class="menu-tools2-r">
            @if ($attributes['showViewToggle'] ?? true)
              <div class="fchips" role="group" aria-label="{{ __('Menu layout', 'cobbleandcandle') }}">
                <button type="button" class="fchip-b" aria-pressed="{{ $view === 'list' ? 'true' : 'false' }}" :aria-pressed="(view === 'list').toString()" @click="setView('list')"><x-icon name="list" />{{ __('List', 'cobbleandcandle') }}</button>
                <button type="button" class="fchip-b" aria-pressed="{{ $view === 'photos' ? 'true' : 'false' }}" :aria-pressed="(view === 'photos').toString()" @click="setView('photos')"><x-icon name="grid" />{{ __('Photos', 'cobbleandcandle') }}</button>
              </div>
            @endif
            @if ($attributes['showPrint'] ?? true)
              <button type="button" class="btn btn--secondary btn--sm" @click="print('current')"><x-icon name="print" /><span>{{ __('Print this menu', 'cobbleandcandle') }}</span></button>
              @if (count($menus) > 1)
                <button type="button" class="btn btn--text btn--sm" @click="print('all')"><span>{{ __('Print all menus', 'cobbleandcandle') }}</span></button>
              @endif
            @endif
          </div>
        </div>

        <div x-data="tabs">
          <div class="tabs tabs--lg" role="tablist" aria-label="{{ __('Menus', 'cobbleandcandle') }}" @keydown="keys($event)">
            @foreach ($menus as $i => $m)
              <button type="button" role="tab" class="tab" id="{{ $hid }}-t{{ $i }}" aria-controls="{{ $hid }}-p{{ $i }}"
                      aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? 0 : -1 }}"
                      :aria-selected="(active === {{ $i }}).toString()" :tabindex="active === {{ $i }} ? 0 : -1" @click="select({{ $i }})">{{ $m['term']->name }}</button>
            @endforeach
          </div>

          @foreach ($menus as $i => $m)
            <div role="tabpanel" class="tabpanel menu-panel" id="{{ $hid }}-p{{ $i }}" aria-labelledby="{{ $hid }}-t{{ $i }}" @if ($i > 0) hidden @endif :hidden="active !== {{ $i }}">
              <nav class="catbar" aria-label="{{ sprintf(__('Sections in %s', 'cobbleandcandle'), $m['term']->name) }}" x-data="catbar">
                <ul>
                  @foreach ($m['sections'] as $c => $section)
                    <li><a href="#{{ $hid }}-{{ $i }}-{{ $c }}" @if ($c === 0) aria-current="true" @endif :aria-current="current === '{{ $hid }}-{{ $i }}-{{ $c }}' ? 'true' : null" @click="current = '{{ $hid }}-{{ $i }}-{{ $c }}'">{{ $section['term']->name }}</a></li>
                  @endforeach
                </ul>
              </nav>
              <div class="menu-body" data-view="{{ $view }}" :data-view="view">
                <h2 class="menu-print-title">{{ $m['term']->name }}</h2>
                @if ($m['intro'] !== '')
                  <p class="tab-intro tab-intro--lg">{{ $m['intro'] }}</p>
                @endif
                @if (($m['served'] ?? '') !== '' || ! empty($m['order']))
                  <p class="menu-served">
                    @if (($m['served'] ?? '') !== '')
                      <span><x-icon name="clock" />{{ $m['served'] }}</span>
                    @endif
                    @if (! empty($m['order']))
                      <a class="btn btn--secondary btn--sm menu-order-own" href="{!! esc_url($m['order']['url']) !!}" target="_blank" rel="noopener"><x-icon name="bag" /><span>{{ $m['order']['label'] }}</span></a>
                    @endif
                  </p>
                @endif
                @if ($i === 0 && $picks)
                  <section class="mcat" aria-labelledby="{{ $hid }}-picks">
                    <h2 class="h3 mcat-h" id="{{ $hid }}-picks"><x-icon name="star" class="i i--fill i--accent" /> {{ __('Chef’s picks', 'cobbleandcandle') }}</h2>
                    <div class="grid-3 dish-grid dish-grid--menu">
                      @foreach ($picks as $k => $item)
                        <x-dish-card :item="$item" :art="\App\dish_art($k)" :show-calories="$showCal" data-locs="{{ $locs($item) }}" />
                      @endforeach
                    </div>
                  </section>
                @endif
                @foreach ($m['sections'] as $c => $section)
                  <section class="mcat" id="{{ $hid }}-{{ $i }}-{{ $c }}" aria-labelledby="{{ $hid }}-{{ $i }}-{{ $c }}-h">
                    <h2 class="h3 mcat-h" id="{{ $hid }}-{{ $i }}-{{ $c }}-h">{{ $section['term']->name }}</h2>
                    <ul class="mlist mlist--{{ $cols }}">
                      @foreach ($section['items'] as $item)
                        <x-menu-row :item="$item" heading="h3" :show-calories="$showCal" data-locs="{{ $locs($item) }}" />
                      @endforeach
                    </ul>
                    <p class="mcat-empty" hidden>{{ __('No dishes in this section match your filters.', 'cobbleandcandle') }} <button type="button" class="btn--link" @click="clear()">{{ __('Clear filters', 'cobbleandcandle') }}</button></p>
                  </section>
                @endforeach
              </div>
            </div>
          @endforeach
          <noscript><style>.menu-panel[hidden]{display:block!important}</style></noscript>
        </div>

        <div class="menu-foot" id="allergens">
          <div class="legend">
            <h2 class="h4">{{ __('Key', 'cobbleandcandle') }}</h2>
            <ul>
              @foreach ($diets as $value => [$label])
                <li><x-diet-badges :diet="[$value]" /> {{ $label }}</li>
              @endforeach
            </ul>
          </div>
          @if ($attributes['allergenNote'] !== '')
            <p class="muted">{{ $attributes['allergenNote'] }}</p>
          @endif
          @if ($updated !== '' && ($attributes['showUpdated'] ?? true))
            <p class="muted menu-updated">{{ sprintf(__('Menu updated %s', 'cobbleandcandle'), $updated) }}</p>
          @endif
        </div>

        @if ($attributes['orderTitle'] !== '')
          @php($links = $attributes['orderUrl'] !== '' ? [['url' => $attributes['orderUrl'], 'label' => __('Start an order', 'cobbleandcandle')]] : ($current['order_links'] ?? []))
          <div class="order-card card" id="order" @if ($attributes['orderUrl'] === '') x-show="$store.site.loc.order_links.length" @endif @if (! $links) hidden @endif>
            <div><x-icon name="bag" class="i i--lg i--accent" /></div>
            <div><h2 class="h3">{{ $attributes['orderTitle'] }}</h2><p>{{ $attributes['orderText'] }}</p></div>
            <div class="order-links">
              {{-- Rendered on the server for the first location; the store swaps in the visitor's location in the browser. --}}
              <div @if ($attributes['orderUrl'] === '') x-show="false" @endif>
                @foreach ($links as $link)
                  <a class="btn btn--primary" href="{!! esc_url($link['url']) !!}" target="_blank" rel="noopener"><span>{{ $link['label'] === __('Order online', 'cobbleandcandle') ? __('Start an order', 'cobbleandcandle') : $link['label'] }}</span><x-icon name="arrow" /></a>
                @endforeach
              </div>
              @if ($attributes['orderUrl'] === '')
                <template x-for="link in $store.site.loc.order_links" :key="link.url">
                  <a class="btn btn--primary" :href="link.url" target="_blank" rel="noopener"><span x-text="link.label"></span><x-icon name="arrow" /></a>
                </template>
              @endif
            </div>
          </div>
        @endif
      </div>
    </section>
  </div>
@endif
