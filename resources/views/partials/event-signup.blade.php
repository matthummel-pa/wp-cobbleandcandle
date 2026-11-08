{{-- Sign-up form for an event that takes sign-ups on its page. $event is a cobble_event() array. The Core plugin handles the
     post (cobble_event_signup): it is a request the venue confirms, kept in Messages and emailed, with no payment taken here. --}}
@php
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag after redirect.
  $status = isset($_GET['signup']) ? sanitize_key(wp_unslash($_GET['signup'])) : '';
  $messages = [
      'sent' => __('Thanks, you are on the list. We will email you to confirm your spot.', 'cobbleandcandle'),
      'invalid' => __('Please fill in the required fields and try again.', 'cobbleandcandle'),
      'expired' => __('This form had expired. Please send it again.', 'cobbleandcandle'),
      'busy' => __('Too many sign-ups from this connection. Please wait a few minutes or call us.', 'cobbleandcandle'),
      'closed' => __('Sign-ups for this event have closed.', 'cobbleandcandle'),
      'full' => __('Sorry, there are not that many seats left. Try fewer guests, or ask us about a waitlist below.', 'cobbleandcandle'),
      'error' => __('We could not send your sign-up. Please call us instead.', 'cobbleandcandle'),
  ];
  $max = function_exists('cobble_event_signup_max') ? cobble_event_signup_max() : 10;
  $max = $event['seats_left'] !== null ? max(1, min($max, (int) $event['seats_left'])) : $max;
  $privacy = get_privacy_policy_url();
  $fid = wp_unique_id('su-');
@endphp
<section class="ev-sec card ev-form" id="signup" aria-labelledby="{{ $fid }}-h">
  <h2 class="h3" id="{{ $fid }}-h">{{ __('Save your spot', 'cobbleandcandle') }}</h2>
  <p class="muted">{{ __('Tell us who is coming. We will email you to confirm. Nothing is charged here.', 'cobbleandcandle') }}</p>
  <form class="form" method="post" action="{{ admin_url('admin-post.php') }}" aria-labelledby="{{ $fid }}-h">
    @if (isset($messages[$status]))
      <p class="{{ $status === 'sent' ? 'form-ok' : 'form-error' }}" role="{{ $status === 'sent' ? 'status' : 'alert' }}"><x-icon :name="$status === 'sent' ? 'check' : 'info'" /> {{ $messages[$status] }}</p>
    @endif
    <input type="hidden" name="action" value="cobble_event_signup">
    <input type="hidden" name="cobble_event" value="{{ $event['id'] }}">
    {!! wp_nonce_field('cobble_event_signup', 'cobble_event_signup_nonce', true, false) !!}
    <div class="sr" aria-hidden="true"><label for="{{ $fid }}-web">{{ __('Leave this empty', 'cobbleandcandle') }}</label><input id="{{ $fid }}-web" type="text" name="cobble_website" tabindex="-1" autocomplete="off"></div>
    <div class="form-grid">
      <div class="field"><label for="{{ $fid }}-name">{{ __('Full name', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $fid }}-name" name="cobble_name" type="text" autocomplete="name" required></div>
      <div class="field"><label for="{{ $fid }}-email">{{ __('Email', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $fid }}-email" name="cobble_email" type="email" autocomplete="email" required></div>
      <div class="field"><label for="{{ $fid }}-tel">{{ __('Phone', 'cobbleandcandle') }} <span class="opt">{{ __('(optional)', 'cobbleandcandle') }}</span></label><input id="{{ $fid }}-tel" name="cobble_phone" type="tel" autocomplete="tel"></div>
      <div class="field"><label for="{{ $fid }}-guests">{{ __('Guests', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><div class="select"><select id="{{ $fid }}-guests" name="cobble_guests" required>@for ($n = 1; $n <= $max; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select><x-icon name="chev-down" /></div></div>
      <div class="field field--full"><label for="{{ $fid }}-notes">{{ __('Dietary needs or access requirements', 'cobbleandcandle') }} <span class="opt">{{ __('(optional)', 'cobbleandcandle') }}</span></label><textarea id="{{ $fid }}-notes" name="cobble_notes" rows="3"></textarea></div>
    </div>
    <label class="check"><input type="checkbox" name="cobble_consent" value="1" required><span>
      @if ($privacy !== '')
        {!! wp_kses(sprintf(__('I agree to the <a href="%s">privacy policy</a>.', 'cobbleandcandle'), esc_url($privacy)), ['a' => ['href' => []]]) !!}
      @else
        {{ __('I agree to my details being used to confirm my sign-up.', 'cobbleandcandle') }}
      @endif
      <span class="req" aria-hidden="true">*</span></span></label>
    <button class="btn btn--primary" type="submit">{{ __('Save my spot', 'cobbleandcandle') }}</button>
  </form>
</section>
