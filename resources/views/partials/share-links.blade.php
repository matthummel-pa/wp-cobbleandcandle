{{-- Share links: round icon buttons that are plain links to each service's own share page (no third-party scripts), copy
     link, and the device's share sheet where there is one. Which networks show, and whether names show beside the icons, is
     set in Theme Settings → Social & sharing. $url, $title and $text describe what is shared; $trackId ties click tracking
     to it; $shareLabel is a post's own heading.
     Facebook's sharer address is not part of Facebook's current documentation (its documented dialog needs an app ID), so
     copy link and the device share sheet stay available if it ever stops working. Telegram's share address and Threads'
     post intent are in their documentation. --}}
@php
  $enc = fn (string $v): string => rawurlencode($v);
  $message = trim($text.' '.$url);
  $all = [
      'facebook' => ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.$enc($url)],
      'x' => ['X', 'https://x.com/intent/tweet?text='.$enc($text).'&url='.$enc($url)],
      'whatsapp' => ['WhatsApp', 'https://wa.me/?text='.$enc($message)],
      'telegram' => ['Telegram', 'https://t.me/share/url?url='.$enc($url).'&text='.$enc($text)],
      'threads' => ['Threads', 'https://www.threads.com/intent/post?text='.$enc($text).'&url='.$enc($url)],
      'email' => [__('Email', 'cobbleandcandle'), 'mailto:?subject='.$enc($title).'&body='.$enc($message)],
  ];
  $enabled = function_exists('cobble_share_enabled') ? cobble_share_enabled() : ['facebook', 'x', 'whatsapp', 'email'];
  $social = function_exists('cobble_social') ? cobble_social() : ['share_copy' => 1, 'share_native' => 1, 'share_labels' => 0];
  $links = array_intersect_key($all, array_flip($enabled));
  $labels = ! empty($social['share_labels']);
  $sid = wp_unique_id('share-');
  $track = isset($shareLabel) ? 'post_share' : 'event_share'; // Only a post passes its own heading (a loose $label from the page must not leak in).
  // Copy link and the share sheet: the Core plugin's "cobbleandcandle/share" store (js/share.js), loaded only where a row shows.
  $shareContext = ['url' => $url, 'title' => $title, 'text' => $text, 'copied' => __('Link copied', 'cobbleandcandle'), 'note' => ''];
  if (function_exists('wp_enqueue_script_module')) {
    wp_enqueue_script_module('@cobbleandcandle/share');
  }
@endphp
@if ($links || ! empty($social['share_copy']) || ! empty($social['share_native']))
<div class="share" data-wp-interactive="cobbleandcandle/share" {!! wp_interactivity_data_wp_context($shareContext) !!}>
  <p class="share-l" id="{{ $sid }}">{{ $shareLabel ?? __('Share this event', 'cobbleandcandle') }}</p>
  <ul class="share-list" aria-labelledby="{{ $sid }}">
    @foreach ($links as $key => [$name, $href])
      <li><a class="share-b {{ $labels ? '' : 'share-b--icon' }}" href="{!! esc_url($href, ['https', 'mailto']) !!}" @if ($key !== 'email') target="_blank" rel="noopener noreferrer" @endif title="{{ $name }}" data-track="{{ $track }}" data-track-method="{{ $key }}" data-track-event-id="{{ $trackId }}">@if ($key === 'email')<x-icon name="mail" />@else{!! cobble_social_icon_svg($key, 18) !!}@endif<span class="{{ $labels ? '' : 'sr' }}">{{ $name }}</span>@if ($key !== 'email')<span class="sr"> {{ __('(opens in a new tab)', 'cobbleandcandle') }}</span>@endif</a></li>
    @endforeach
    @if (! empty($social['share_copy']))
      <li><button class="share-b {{ $labels ? '' : 'share-b--icon' }}" type="button" data-wp-on--click="actions.copy" title="{{ __('Copy link', 'cobbleandcandle') }}" data-track="{{ $track }}" data-track-method="copy_link" data-track-event-id="{{ $trackId }}"><x-icon name="link" /><span class="{{ $labels ? '' : 'sr' }}">{{ __('Copy link', 'cobbleandcandle') }}</span></button></li>
    @endif
    @if (! empty($social['share_native']))
      <li hidden data-wp-bind--hidden="!state.canShare"><button class="share-b {{ $labels ? '' : 'share-b--icon' }}" type="button" data-wp-on--click="actions.native" title="{{ __('Share…', 'cobbleandcandle') }}" data-track="{{ $track }}" data-track-method="native" data-track-event-id="{{ $trackId }}"><x-icon name="share" /><span class="{{ $labels ? '' : 'sr' }}">{{ __('Share…', 'cobbleandcandle') }}</span></button></li>
    @endif
  </ul>
  <p class="share-s" role="status" data-wp-text="context.note"></p>
</div>
@endif
