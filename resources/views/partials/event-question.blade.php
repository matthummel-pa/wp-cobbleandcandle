{{-- "Ask about this event" form. $event is a cobble_event() array. The Core plugin handles the post (cobble_event_question):
     emailed to the venue and kept in Messages. --}}
@php
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag after redirect.
  $status = isset($_GET['question']) ? sanitize_key(wp_unslash($_GET['question'])) : '';
  $messages = [
      'sent' => __('Thanks, your question is on its way. We will reply by email.', 'cobbleandcandle'),
      'invalid' => __('Please fill in the required fields and try again.', 'cobbleandcandle'),
      'expired' => __('This form had expired. Please send it again.', 'cobbleandcandle'),
      'busy' => __('Too many messages from this connection. Please wait a few minutes or call us.', 'cobbleandcandle'),
      'error' => __('We could not send your question. Please call us instead.', 'cobbleandcandle'),
  ];
  $privacy = get_privacy_policy_url();
  $fid = wp_unique_id('eq-');
@endphp
<section class="ev-sec card ev-form" id="questions" aria-labelledby="{{ $fid }}-h">
  <h2 class="h3" id="{{ $fid }}-h">{{ __('Questions about this event?', 'cobbleandcandle') }}</h2>
  <p class="muted">{{ __('Ask us anything that is not answered above. We will reply by email.', 'cobbleandcandle') }}</p>
  <form class="form" method="post" action="{{ admin_url('admin-post.php') }}" aria-labelledby="{{ $fid }}-h">
    @if (isset($messages[$status]))
      <p class="{{ $status === 'sent' ? 'form-ok' : 'form-error' }}" role="{{ $status === 'sent' ? 'status' : 'alert' }}"><x-icon :name="$status === 'sent' ? 'check' : 'info'" /> {{ $messages[$status] }}</p>
    @endif
    <input type="hidden" name="action" value="cobble_event_question">
    <input type="hidden" name="cobble_event" value="{{ $event['id'] }}">
    {!! wp_nonce_field('cobble_event_question', 'cobble_event_question_nonce', true, false) !!}
    <div class="sr" aria-hidden="true"><label for="{{ $fid }}-web">{{ __('Leave this empty', 'cobbleandcandle') }}</label><input id="{{ $fid }}-web" type="text" name="cobble_website" tabindex="-1" autocomplete="off"></div>
    <div class="form-grid">
      <div class="field"><label for="{{ $fid }}-name">{{ __('Full name', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $fid }}-name" name="cobble_name" type="text" autocomplete="name" required></div>
      <div class="field"><label for="{{ $fid }}-email">{{ __('Email', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $fid }}-email" name="cobble_email" type="email" autocomplete="email" required></div>
      <div class="field field--full"><label for="{{ $fid }}-q">{{ __('Your question', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><textarea id="{{ $fid }}-q" name="cobble_question" rows="4" required></textarea></div>
    </div>
    <label class="check"><input type="checkbox" name="cobble_consent" value="1" required><span>
      @if ($privacy !== '')
        {!! wp_kses(sprintf(__('I agree to the <a href="%s">privacy policy</a>.', 'cobbleandcandle'), esc_url($privacy)), ['a' => ['href' => []]]) !!}
      @else
        {{ __('I agree to my details being used to reply to this question.', 'cobbleandcandle') }}
      @endif
      <span class="req" aria-hidden="true">*</span></span></label>
    <button class="btn btn--primary" type="submit">{{ __('Send question', 'cobbleandcandle') }}</button>
  </form>
</section>
