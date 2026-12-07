{{-- Location switcher: button + listbox (HANDOFF §3, §8). Arrows / Home / End / Enter / Esc.
     Interactivity API, in the Core plugin's "cobbleandcandle/site" store (actions.toggle, listKeys, choose…). Must sit inside
     an element with data-wp-interactive="cobbleandcandle/site" (the Site Header's utility bar). --}}
@php($uid = wp_unique_id('locsw-'))
<div class="locsw" {!! wp_interactivity_data_wp_context(['open' => false]) !!}
     data-wp-on-window--cobble-open-locations="actions.openFromPage" data-wp-on-document--click="actions.clickOutside" data-wp-on--keydown="actions.escape">
  <button type="button" class="locsw-btn" aria-haspopup="listbox" aria-controls="{{ $uid }}" aria-expanded="false"
          data-wp-bind--aria-expanded="context.open" data-wp-on--click="actions.toggle" data-wp-on--keydown="actions.buttonKeys">
    <x-icon name="pin" />
    <span class="locsw-l">{{ __('Location', 'cobbleandcandle') }}</span>
    <b class="locsw-n" data-wp-text="state.loc.name">{{ $current['name'] }}</b>
    <x-icon name="chev-down" class="i locsw-c" />
  </button>
  <ul class="locsw-list" id="{{ $uid }}" role="listbox" aria-label="{{ __('Choose a location', 'cobbleandcandle') }}" hidden
      data-wp-bind--hidden="!context.open" data-wp-on--keydown="actions.listKeys">
    @foreach ($locations as $i => $l)
      <li role="option" id="{{ $uid }}-{{ $i }}" tabindex="-1" aria-selected="{{ $l['slug'] === $current['slug'] ? 'true' : 'false' }}"
          {!! wp_interactivity_data_wp_context(['index' => $i]) !!} data-wp-bind--aria-selected="state.isCurrent.{{ $l['slug'] }}" data-wp-on--click="actions.choose">
        <span class="lo-n">{{ $l['name'] }}</span>
        <x-status :status="$l['status']" :of="$l['slug']" size="sm" />
        <x-icon name="check" class="i lo-check" />
      </li>
    @endforeach
  </ul>
</div>
