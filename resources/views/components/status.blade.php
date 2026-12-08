{{-- Open-now status (HANDOFF §9): server-rendered first paint; the browser recomputes it so cached pages stay current. `of` = location slug.
     `wp` = an Interactivity API path to a status object (e.g. "cobbleandcandle/site::state.loc.status"). --}}
@props(['status' => [], 'size' => null, 'wp' => null, 'of' => null])
<span {{ $attributes->merge(['class' => 'status'.($size ? ' status--'.$size : '')]) }} data-state="{{ $status['state'] ?? 'off' }}" @if ($of) data-status-of="{{ $of }}" @endif @if ($wp) data-wp-bind--data-state="{{ $wp }}.state" @endif>
  <span class="dot" aria-hidden="true"></span>
  <span class="status-t" @if ($wp) data-wp-text="{{ $wp }}.text" @endif>{{ $status['text'] ?? '' }}</span>
</span>
