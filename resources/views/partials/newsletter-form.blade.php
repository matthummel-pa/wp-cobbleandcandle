{{-- Newsletter sign-up (.nl): heading, text and the form, a pasted form, or a link, depending on Settings → Theme Settings →
     Newsletter. $place is where it is shown (post, journal, band). Our own forms send without reloading when JavaScript
     is on and fall back to a normal form post. --}}
@php
  $nl = function_exists('cobble_newsletter_view') ? cobble_newsletter_view() : null;
  $first = empty($GLOBALS['cobble_newsletter_shown']); // The anchor id and the result message belong to the first form on a page.
  $GLOBALS['cobble_newsletter_shown'] = true;
  $uid = wp_unique_id('nl-');
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only result flag after a redirect.
  $status = $first && isset($_GET['newsletter']) ? sanitize_key(wp_unslash($_GET['newsletter'])) : '';
  $messages = [
      'ok' => $nl && $nl['mode'] === 'mailchimp_api' && $nl['double_opt_in'] ? $nl['success_confirm'] : ($nl['success'] ?? ''),
      'invalid' => __('Please enter a valid email address.', 'cobbleandcandle'),
      'consent' => __('Please tick the box to agree.', 'cobbleandcandle'),
      'expired' => __('This form had expired. Please reload the page and try again.', 'cobbleandcandle'),
      'busy' => __('Too many sign-ups from this connection. Please wait a few minutes.', 'cobbleandcandle'),
      'error' => $nl['error'] ?? '',
  ];
  $own = $nl && $nl['own'];
  $names = $own ? ['email' => 'cobble_email', 'first' => 'cobble_first', 'last' => 'cobble_last'] : ['email' => $nl['form_email_field'] ?? 'EMAIL', 'first' => $nl['form_first_field'] ?? 'FNAME', 'last' => $nl['form_last_field'] ?? 'LNAME'];
@endphp
@if ($nl && $nl['ready'] && $nl['mode'] !== 'off')
  <div class="nl nl--{{ $place }}" @if ($first) id="newsletter" @endif x-data="newsletter" data-own="{{ $own ? '1' : '0' }}" data-sending="{{ __('Sending…', 'cobbleandcandle') }}" aria-labelledby="{{ $uid }}-h" role="group">
    <h2 class="h4 nl-h" id="{{ $uid }}-h">{{ $nl['heading'] }}</h2>
    @if ($nl['intro'] !== '')
      <p class="nl-intro">{{ $nl['intro'] }}</p>
    @endif
    @if ($nl['mode'] === 'embed')
      <div class="nl-embed">{!! $nl['embed_code'] !!}</div>
    @elseif ($nl['mode'] === 'link')
      <p><a class="btn btn--primary nl-link" href="{!! esc_url($nl['link_url']) !!}" target="_blank" rel="noopener noreferrer">{{ $nl['link_label'] }}<span class="sr"> {{ __('(opens in a new tab)', 'cobbleandcandle') }}</span></a></p>
    @else
      <p class="nl-status {{ $status === 'ok' ? 'is-ok' : 'is-bad' }}" role="status" aria-live="polite" x-ref="status" @if ($status === '' || ! isset($messages[$status])) hidden @endif>{{ $messages[$status] ?? '' }}</p>
      <form class="nl-form" method="post" action="{!! esc_url($nl['action']) !!}" @if (! $own && $nl['form_new_tab']) target="_blank" rel="noopener" @endif @submit="submit($event)">
        @if ($own)
          <input type="hidden" name="action" value="cobble_newsletter">
          {!! wp_nonce_field('cobble_newsletter', 'cobble_newsletter_nonce', true, false) !!}
          <div class="sr" aria-hidden="true"><label for="{{ $uid }}-web">{{ __('Leave this empty', 'cobbleandcandle') }}</label><input id="{{ $uid }}-web" type="text" name="cobble_website" tabindex="-1" autocomplete="off"></div>
        @else
          @foreach ($nl['hidden'] as $hname => $hvalue)
            <input type="hidden" name="{{ $hname }}" value="{{ $hvalue }}">
          @endforeach
          @if ($nl['form_trap_field'] !== '')
            <div class="sr" aria-hidden="true"><label for="{{ $uid }}-trap">{{ __('Leave this empty', 'cobbleandcandle') }}</label><input id="{{ $uid }}-trap" type="text" name="{{ $nl['form_trap_field'] }}" tabindex="-1" autocomplete="off" value=""></div>
          @endif
        @endif
        @if ($nl['show_first'])
          <div class="field"><label for="{{ $uid }}-first">{{ $nl['first_label'] }}</label><input id="{{ $uid }}-first" name="{{ $names['first'] }}" type="text" autocomplete="given-name"></div>
        @endif
        @if ($nl['show_last'])
          <div class="field"><label for="{{ $uid }}-last">{{ $nl['last_label'] }}</label><input id="{{ $uid }}-last" name="{{ $names['last'] }}" type="text" autocomplete="family-name"></div>
        @endif
        <div class="field"><label for="{{ $uid }}-email">{{ $nl['email_label'] }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $uid }}-email" name="{{ $names['email'] }}" type="email" autocomplete="email" placeholder="{{ $nl['email_hint'] }}" required></div>
        @if ($nl['show_consent'])
          <label class="check nl-consent"><input type="checkbox" @if ($own) name="cobble_consent" value="1" @endif required><span>{{ $nl['consent_text'] }}</span></label>
        @endif
        <button class="btn btn--primary nl-btn" type="submit" x-ref="button"><x-icon name="mail" /><span>{{ $nl['button'] }}</span></button>
      </form>
    @endif
  </div>
@endif
