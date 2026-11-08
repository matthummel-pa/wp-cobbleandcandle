{{-- Share links: plain links to each service's own share page (no third-party scripts), copy link, and the device's share
     sheet where there is one. $url, $title and $text describe what is shared; $trackId ties click tracking to it.
     Facebook's sharer address is not part of Facebook's current documentation (its documented dialog needs an app ID), so copy
     link and the device share sheet stay available if it ever stops working. --}}
@php
  $enc = fn (string $v): string => rawurlencode($v);
  $message = trim($text.' '.$url);
  $links = [
      ['facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.$enc($url)],
      ['x', 'X', 'https://x.com/intent/tweet?text='.$enc($text).'&url='.$enc($url)],
      ['whatsapp', 'WhatsApp', 'https://wa.me/?text='.$enc($message)],
      ['email', __('Email', 'cobbleandcandle'), 'mailto:?subject='.$enc($title).'&body='.$enc($message)],
  ];
  $sid = wp_unique_id('share-');
@endphp
<div class="share" x-data="share" data-url="{{ $url }}" data-title="{{ $title }}" data-text="{{ $text }}" data-copied="{{ __('Link copied', 'cobbleandcandle') }}">
  <p class="share-l" id="{{ $sid }}">{{ $label ?? __('Share this event', 'cobbleandcandle') }}</p>
  <ul class="share-list" aria-labelledby="{{ $sid }}">
    @foreach ($links as [$key, $label, $href])
      <li><a class="share-b" href="{!! esc_url($href, ['https', 'mailto']) !!}" @if ($key !== 'email') target="_blank" rel="noopener noreferrer" @endif data-track="{{ ($label ?? '') !== '' ? 'post_share' : 'event_share' }}" data-track-method="{{ $key }}" data-track-event-id="{{ $trackId }}">{{ $label }}@if ($key !== 'email')<span class="sr"> {{ __('(opens in a new tab)', 'cobbleandcandle') }}</span>@endif</a></li>
    @endforeach
    <li><button class="share-b" type="button" @click="copy()" data-track="{{ ($label ?? '') !== '' ? 'post_share' : 'event_share' }}" data-track-method="copy_link" data-track-event-id="{{ $trackId }}"><x-icon name="link" /><span>{{ __('Copy link', 'cobbleandcandle') }}</span></button></li>
    <li hidden :hidden="! canShare"><button class="share-b" type="button" @click="native()" data-track="{{ ($label ?? '') !== '' ? 'post_share' : 'event_share' }}" data-track-method="native" data-track-event-id="{{ $trackId }}"><x-icon name="share" /><span>{{ __('Share…', 'cobbleandcandle') }}</span></button></li>
  </ul>
  <p class="share-s" role="status" x-text="note"></p>
</div>
