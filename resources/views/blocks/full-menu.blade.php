{{-- Full Menu (HANDOFF §3 Menu page): menu tabs, sticky section links with scrollspy, dietary filters
     (AND logic, live count), per-location availability, chef's picks, allergen key, order card.
     Interactivity API: the block's own store is "cobbleandcandle/full-menu" (Core plugin, blocks/full-menu/view.js) with its
     state in data-wp-context; the location name, status and order links come from the shared "cobbleandcandle/site" store. --}}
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
  $context = [
      'view' => $view,
      'isList' => $view === 'list',
      'isPhotos' => $view === 'photos',
      'diets' => [],
      'avoid' => [],
      'avoidCount' => 0,
      'noAvoid' => true,
      'query' => '',
      'summary' => '',
      'active' => 0,
      'hiddenOne' => __('1 dish hidden across the menus', 'cobbleandcandle'),
      /* translators: %d: number of dishes */
      'hiddenMany' => __('%d dishes hidden across the menus', 'cobbleandcandle'),
  ];
  // Location-bound parts follow the visitor's location only when the block has no fixed order link of its own.
  $site = 'cobbleandcandle/site::';
@endphp
@if ($menus)
  <div {!! $wrapper !!}>
    <section class="section section--menu" aria-label="{{ __('Menus', 'cobbleandcandle') }}"
             data-wp-interactive="cobbleandcandle/full-menu" {!! wp_interactivity_data_wp_context($context) !!}
             data-wp-init="callbacks.init" data-wp-watch="callbacks.apply">
      {{-- The shared store's boot runs once per page, whichever block gets there first. --}}
      <div class="container" data-wp-init="{{ $site }}callbacks.boot">
        <div class="menu-print-head">
          <p class="menu-print-site">{{ \App\site_name() }}</p>
          @if ($current)
            <p class="menu-print-where"><span data-wp-text="{{ $site }}state.loc.name">{{ $current['name'] }}</span></p>
          @endif
        </div>
        <div class="menu-tools">
          @if ($current)
            <div class="menu-where">
              <p class="eyebrow">{{ __('Showing the menu at', 'cobbleandcandle') }}</p>
              <p class="h4"><span data-wp-text="{{ $site }}state.loc.name">{{ $current['name'] }}</span> <x-status :status="$current['status']" size="sm" :wp="$site.'state.loc.status'" /></p>
              <button type="button" class="btn--link" data-wp-on--click="{{ $site }}actions.openLocations">{{ __('Change location', 'cobbleandcandle') }}</button>
            </div>
          @endif
          <fieldset class="filters">
            <legend><x-icon name="filter" /> {{ __('Dietary filter', 'cobbleandcandle') }}</legend>
            <div class="fchips">
              @foreach ($diets as $value => [$label, $icon])
                <label class="fchip"><input type="checkbox" value="{{ $value }}" data-wp-on--change="actions.toggleDiet"><span><x-icon :name="$icon" />{{ $label }}</span></label>
              @endforeach
            </div>
            <p class="filter-count" role="status" aria-live="polite" data-wp-text="context.summary"></p>
          </fieldset>
          <div class="menu-tools-r">
          @if (($attributes['showOrderTop'] ?? true) && $attributes['orderTitle'] !== '')
            <a class="btn btn--primary btn--sm menu-order-top" href="#order" @if ($attributes['orderUrl'] === '') data-wp-bind--hidden="{{ $site }}state.loc.no_order" @endif @if (! $orderLinks) hidden @endif><x-icon name="bag" /><span>{{ __('Order online', 'cobbleandcandle') }}</span></a>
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
              <div class="menu-search-in"><x-icon name="search" /><input id="{{ $hid }}-q" type="search" data-wp-on--input="actions.search" autocomplete="off" placeholder="{{ __('A dish, an ingredient…', 'cobbleandcandle') }}"></div>
            </div>
          @endif
          @if (($attributes['showAllergenFilter'] ?? true) && $allergenList)
            <details class="menu-allergens">
              <summary><x-icon name="filter" /> {{ __('Hide dishes containing…', 'cobbleandcandle') }} <span class="menu-allergens-n" data-wp-bind--hidden="context.noAvoid" data-wp-text="context.avoidCount" hidden></span></summary>
              <div class="fchips">
                @foreach ($allergenList as $key => $label)
                  <label class="fchip"><input type="checkbox" value="{{ $key }}" data-wp-on--change="actions.toggleAvoid"><span>{{ $label }}</span></label>
                @endforeach
              </div>
              <p class="muted">{{ __('Dishes with no allergen details stay on the list. Always tell your server about any allergy.', 'cobbleandcandle') }}</p>
            </details>
          @endif
          <div class="menu-tools2-r">
            @if ($attributes['showViewToggle'] ?? true)
              <div class="fchips" role="group" aria-label="{{ __('Menu layout', 'cobbleandcandle') }}">
                <button type="button" class="fchip-b" aria-pressed="{{ $view === 'list' ? 'true' : 'false' }}" data-wp-bind--aria-pressed="context.isList" data-wp-on--click="actions.showList"><x-icon name="list" />{{ __('List', 'cobbleandcandle') }}</button>
                <button type="button" class="fchip-b" aria-pressed="{{ $view === 'photos' ? 'true' : 'false' }}" data-wp-bind--aria-pressed="context.isPhotos" data-wp-on--click="actions.showPhotos"><x-icon name="grid" />{{ __('Photos', 'cobbleandcandle') }}</button>
              </div>
            @endif
            @if ($attributes['showPrint'] ?? true)
              <button type="button" class="btn btn--secondary btn--sm" data-wp-on--click="actions.printCurrent"><x-icon name="print" /><span>{{ __('Print this menu', 'cobbleandcandle') }}</span></button>
              @if (count($menus) > 1)
                <button type="button" class="btn btn--text btn--sm" data-wp-on--click="actions.printAll"><span>{{ __('Print all menus', 'cobbleandcandle') }}</span></button>
              @endif
            @endif
          </div>
        </div>

        <div data-wp-watch="callbacks.tabs">
          <div class="tabs tabs--lg" role="tablist" aria-label="{{ __('Menus', 'cobbleandcandle') }}" data-wp-on--keydown="actions.tabKeys">
            @foreach ($menus as $i => $m)
              <button type="button" role="tab" class="tab" id="{{ $hid }}-t{{ $i }}" aria-controls="{{ $hid }}-p{{ $i }}"
                      aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? 0 : -1 }}" data-wp-on--click="actions.selectTab">{{ $m['term']->name }}</button>
            @endforeach
          </div>

          @foreach ($menus as $i => $m)
            <div role="tabpanel" class="tabpanel menu-panel" id="{{ $hid }}-p{{ $i }}" aria-labelledby="{{ $hid }}-t{{ $i }}" @if ($i > 0) hidden @endif>
              <nav class="catbar" aria-label="{{ sprintf(__('Sections in %s', 'cobbleandcandle'), $m['term']->name) }}" data-wp-init="callbacks.scrollspy">
                <ul>
                  @foreach ($m['sections'] as $c => $section)
                    <li><a href="#{{ $hid }}-{{ $i }}-{{ $c }}" @if ($c === 0) aria-current="true" @endif>{{ $section['term']->name }}</a></li>
                  @endforeach
                </ul>
              </nav>
              <div class="menu-body" data-view="{{ $view }}" data-wp-bind--data-view="context.view">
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
                    <p class="mcat-empty" hidden>{{ __('No dishes in this section match your filters.', 'cobbleandcandle') }} <button type="button" class="btn--link" data-wp-on--click="actions.clear">{{ __('Clear filters', 'cobbleandcandle') }}</button></p>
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
          <div class="order-card card" id="order" @if ($attributes['orderUrl'] === '') data-wp-bind--hidden="{{ $site }}state.loc.no_order" @endif @if (! $links) hidden @endif>
            <div><x-icon name="bag" class="i i--lg i--accent" /></div>
            <div><h2 class="h3">{{ $attributes['orderTitle'] }}</h2><p>{{ $attributes['orderText'] }}</p></div>
            <div class="order-links">
              @if ($attributes['orderUrl'] !== '')
                @foreach ($links as $link)
                  <a class="btn btn--primary" href="{!! esc_url($link['url']) !!}" target="_blank" rel="noopener"><span>{{ $link['label'] }}</span><x-icon name="arrow" /></a>
                @endforeach
              @else
                {{-- WordPress renders one link per item on the server (the first location); the store swaps in the visitor's location. --}}
                <template data-wp-each--link="{{ $site }}state.loc.order_links" data-wp-each-key="{{ $site }}context.link.url">
                  {{-- The loop's context is in the store that owns the list, so these paths name it too. --}}
                  <a class="btn btn--primary" data-wp-bind--href="{{ $site }}context.link.url" target="_blank" rel="noopener"><span data-wp-text="{{ $site }}context.link.cta"></span><x-icon name="arrow" /></a>
                </template>
              @endif
            </div>
          </div>
        @endif
      </div>
    </section>
  </div>
@endif
