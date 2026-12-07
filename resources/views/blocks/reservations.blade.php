{{-- Reservations (HANDOFF §3): location cards, then a booking panel per location's booking mode
     (native request form, OpenTable/Resy widget behind a facade, or call to book), plus a sidebar.
     Interactivity API: which house is shown comes from the Core plugin's shared "cobbleandcandle/site" store ($site
     prefix); the request form and the provider facade are this block's "cobbleandcandle/reservations" store (view.js). --}}
@php
  $locations = \App\locations();
  $current = \App\current_location();
  $choices = function_exists('cobble_reservation_choices') ? cobble_reservation_choices() : null;
  $notes = array_filter(array_map('trim', explode("\n", $attributes['notes'])));
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag after redirect.
  $status = isset($_GET['reservation']) ? sanitize_key(wp_unslash($_GET['reservation'])) : '';
  $messages = [
      'sent' => __('Request sent. The house will confirm your table by email or phone.', 'cobbleandcandle'),
      'invalid' => __('That time isn’t available or a detail is missing. Please check and try again.', 'cobbleandcandle'),
      'expired' => __('This form had expired. Please send it again.', 'cobbleandcandle'),
      'busy' => __('Too many messages from this connection. Please wait a few minutes or call us.', 'cobbleandcandle'),
      'error' => __('We couldn’t send your request. Please call the house instead.', 'cobbleandcandle'),
  ];
  $uid = wp_unique_id('resv-');
  $site = 'cobbleandcandle/site::';
@endphp
@if ($locations)
  <div {!! $wrapper !!}>
    <section class="section" id="book" data-wp-interactive="cobbleandcandle/reservations" data-wp-init="{{ $site }}callbacks.boot">
      <div class="container resv">
        <div class="resv-main">
          <fieldset class="lcards">
            <legend class="eyebrow">{{ __('1 · Choose a house', 'cobbleandcandle') }}</legend>
            <div class="lcards-g">
              @foreach ($locations as $i => $l)
                <button type="button" class="lcard" aria-pressed="{{ $l['id'] === $current['id'] ? 'true' : 'false' }}"
                        {!! wp_interactivity_data_wp_context(['index' => $i], 'cobbleandcandle/site') !!} data-wp-bind--aria-pressed="{{ $site }}state.isCurrent.{{ $l['slug'] }}" data-wp-on--click="{{ $site }}actions.pick">
                  <span class="lcard-n">{{ $l['name'] }}</span>
                  <x-status :status="$l['status']" :of="$l['slug']" size="sm" />
                  <span class="lcard-b">{{ \App\booking_label($l) }}</span>
                  <x-icon name="check" class="i lcard-check" />
                </button>
              @endforeach
            </div>
          </fieldset>

          <div class="card resv-card">
            <p class="eyebrow">{{ __('2 · Find a table', 'cobbleandcandle') }}</p>
            @if (isset($messages[$status]))
              <p class="{{ $status === 'sent' ? 'form-ok' : 'form-error' }}" role="{{ $status === 'sent' ? 'status' : 'alert' }}"><x-icon :name="$status === 'sent' ? 'check' : 'info'" /> {{ $messages[$status] }}</p>
            @endif
            @foreach ($locations as $i => $l)
              @php
                $mode = $l['booking_mode'] ?: 'native';
                if ($mode === 'native' && ! $choices) { $mode = 'call'; }
                // An older Core plugin has no cobble_is_web_link(): skip the check instead of failing the page (the admin is told to update Core).
                if (in_array($mode, ['opentable', 'resy', 'provider'], true) && function_exists('cobble_is_web_link') && ! cobble_is_web_link($l['booking_url'])) { $mode = 'call'; }
                $fid = $uid.'-'.$i;
              @endphp
              <div class="resv-panel" @if ($l['id'] !== $current['id']) hidden @endif data-wp-bind--hidden="{{ $site }}!state.isCurrent.{{ $l['slug'] }}">
                <h2 class="h3 resv-h"><x-icon name="calendar" /> {{ sprintf(__('Book at %s', 'cobbleandcandle'), $l['name']) }}</h2>

                @if ($mode === 'native')
                  <form class="resv-form" method="post" action="{!! esc_url(admin_url('admin-post.php')) !!}" data-wp-init="callbacks.initForm"
                        {!! wp_interactivity_data_wp_context([
                            'windows' => cobble_booking_windows($l['id']),
                            'date' => '',
                            'party' => '2',
                            'time' => '',
                            'slots' => [],
                            'hasSlots' => true,
                            'dayLabel' => '',
                            'submitLabel' => __('Request a table', 'cobbleandcandle'),
                            /* translators: 1: party size, 2: time */
                            'submit' => __('Request a table for %1$s · %2$s', 'cobbleandcandle'),
                            'submitEmpty' => __('Choose a time', 'cobbleandcandle'),
                        ]) !!}>
                    <input type="hidden" name="action" value="cobble_reservation">
                    <input type="hidden" name="cobble_location" value="{{ $l['id'] }}">
                    {!! wp_nonce_field('cobble_reservation', 'cobble_reservation_nonce', true, false) !!}
                    <div class="sr" aria-hidden="true"><label for="{{ $fid }}-web">{{ __('Leave this empty', 'cobbleandcandle') }}</label><input id="{{ $fid }}-web" type="text" name="cobble_website" tabindex="-1" autocomplete="off"></div>
                    <div class="form-grid form-grid--3">
                      <div class="field"><label for="{{ $fid }}-date">{{ __('Date', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $fid }}-date" name="cobble_date" type="date" min="{{ wp_date('Y-m-d') }}" required data-wp-bind--value="context.date" data-wp-on--input="actions.setDate"></div>
                      <div class="field"><label for="{{ $fid }}-party">{{ __('Party size', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><div class="select"><select id="{{ $fid }}-party" name="cobble_party" required data-wp-on--change="actions.setParty">@foreach ($choices['party'] as $n)<option value="{{ $n }}" @selected($n === '2')>{{ sprintf(_n('%s guest', '%s guests', (int) $n, 'cobbleandcandle'), $n) }}</option>@endforeach</select><x-icon name="chev-down" /></div></div>
                      <div class="field"><label for="{{ $fid }}-seat">{{ __('Seating', 'cobbleandcandle') }} <span class="opt">{{ __('(optional)', 'cobbleandcandle') }}</span></label><div class="select"><select id="{{ $fid }}-seat" name="cobble_seating">@foreach ($choices['seating'] as $key => $s)<option value="{{ $key }}">{{ $s }}</option>@endforeach</select><x-icon name="chev-down" /></div></div>
                    </div>
                    <fieldset class="slots">
                      <legend>{{ __('Times', 'cobbleandcandle') }} <span data-wp-text="context.dayLabel"></span></legend>
                      <div class="slot-grid">
                        <template data-wp-each--slot="context.slots" data-wp-each-key="context.slot.value">
                          <label class="slot"><input type="radio" name="cobble_time" required data-wp-bind--value="context.slot.value" data-wp-bind--checked="state.slotChecked" data-wp-on--change="actions.setTime"><span data-wp-text="context.slot.label"></span></label>
                        </template>
                      </div>
                      <p class="hint" hidden data-wp-bind--hidden="context.hasSlots">{{ __('No tables left online for this day. Try another date or call us.', 'cobbleandcandle') }}</p>
                      <noscript><div class="field"><label for="{{ $fid }}-time">{{ __('Time (HH:MM)', 'cobbleandcandle') }}</label><input id="{{ $fid }}-time" name="cobble_time" type="time" step="1800"></div></noscript>
                    </fieldset>
                    <div class="form-grid">
                      <div class="field"><label for="{{ $fid }}-name">{{ __('Full name', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $fid }}-name" name="cobble_name" type="text" autocomplete="name" required></div>
                      <div class="field"><label for="{{ $fid }}-tel">{{ __('Phone', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $fid }}-tel" name="cobble_phone" type="tel" autocomplete="tel" required aria-describedby="{{ $fid }}-tel-h"><p class="hint" id="{{ $fid }}-tel-h">{{ __('Only used if we need to reach you about this booking.', 'cobbleandcandle') }}</p></div>
                      <div class="field"><label for="{{ $fid }}-email">{{ __('Email', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $fid }}-email" name="cobble_email" type="email" autocomplete="email" required></div>
                      <div class="field"><label for="{{ $fid }}-occ">{{ __('Occasion', 'cobbleandcandle') }} <span class="opt">{{ __('(optional)', 'cobbleandcandle') }}</span></label><div class="select"><select id="{{ $fid }}-occ" name="cobble_occasion">@foreach ($choices['occasions'] as $key => $o)<option value="{{ $key }}">{{ $o }}</option>@endforeach</select><x-icon name="chev-down" /></div></div>
                      <div class="field field--full"><label for="{{ $fid }}-req">{{ __('Requests or allergies', 'cobbleandcandle') }} <span class="opt">{{ __('(optional)', 'cobbleandcandle') }}</span></label><textarea id="{{ $fid }}-req" name="cobble_requests" rows="3"></textarea></div>
                    </div>
                    <label class="check"><input type="checkbox" name="cobble_newsletter" value="1"><span>{{ __('Send me the monthly newsletter', 'cobbleandcandle') }}</span></label>
                    <button class="btn btn--primary btn--block" type="submit" data-wp-bind--disabled="state.cannotSubmit"><x-icon name="calendar" /><span data-wp-text="context.submitLabel">{{ __('Request a table', 'cobbleandcandle') }}</span></button>
                    <p class="hint">{{ __('This is a request: the house confirms every table personally.', 'cobbleandcandle') }}</p>
                  </form>

                @elseif ($mode === 'call')
                  <div class="callbook">
                    <x-icon name="phone" class="i i--xl i--accent" />
                    <h3 class="h3">{{ __('Bookings by phone', 'cobbleandcandle') }}</h3>
                    <p>{{ sprintf(__('%s takes every booking by phone so we can seat you well.', 'cobbleandcandle'), $l['name']) }}</p>
                    @if ($l['phone'] !== '')
                      <a class="callbook-n" href="{!! esc_url($l['tel']) !!}">{{ $l['phone'] }}</a>
                    @endif
                    @if ($attributes['callHours'] !== '')
                      <p class="muted">{{ $attributes['callHours'] }}</p>
                    @endif
                    <div class="cta-row cta-row--c">
                      @if ($l['tel'] !== '')
                        <x-button :href="$l['tel']" icon="phone">{{ __('Call now', 'cobbleandcandle') }}</x-button>
                      @endif
                      @if ($l['email'] !== '')
                        <x-button :href="'mailto:'.$l['email']" variant="secondary" icon="mail">{{ __('Email us', 'cobbleandcandle') }}</x-button>
                      @endif
                    </div>
                  </div>

                @else
                  @php($provider = $l['booking_provider'] !== '' ? $l['booking_provider'] : __('our booking partner', 'cobbleandcandle'))
                  @if (! $l['booking_frameable'])
                    {{-- This provider does not allow its booking page inside another site, so guests go to it directly. --}}
                    <div class="embed embed--link">
                      <div class="embed-top"><span class="embed-logo">{{ $provider }}</span></div>
                      <p>{{ sprintf(__('Bookings for %1$s are taken on %2$s.', 'cobbleandcandle'), $l['name'], $provider) }}</p>
                      <x-button :href="$l['booking_url']" icon="calendar" class="btn--block" target="_blank" rel="noopener">{{ sprintf(__('Book on %s', 'cobbleandcandle'), $provider) }}</x-button>
                      @if ($l['phone'] !== '')
                        <p class="embed-note"><x-icon name="phone" /> {{ __('Prefer to call?', 'cobbleandcandle') }} <a href="{!! esc_url($l['tel']) !!}">{{ $l['phone'] }}</a></p>
                      @endif
                    </div>
                  @else
                  {{-- Facade: the provider's widget only loads when asked, keeping the page fast and private. --}}
                  {{-- The iframe has no src until the guest asks (context.src), so nothing loads from the provider before then. --}}
                  <div class="embed" {!! wp_interactivity_data_wp_context(['loaded' => false, 'src' => null, 'url' => esc_url_raw($l['booking_url'])]) !!}>
                    <div class="embed-top"><span class="embed-logo">{{ $provider }}</span><span class="chip chip--quiet" data-wp-bind--hidden="context.loaded">{{ __('Live availability', 'cobbleandcandle') }}</span></div>
                    <iframe class="embed-frame" hidden data-wp-bind--hidden="!context.loaded" data-wp-bind--src="context.src" sandbox="allow-scripts allow-same-origin allow-forms allow-popups" title="{{ sprintf(__('%1$s booking for %2$s', 'cobbleandcandle'), $provider, $l['name']) }}" style="width:100%;min-height:560px;border:0"></iframe>
                    <div data-wp-bind--hidden="context.loaded">
                      <div class="sk sk--w60"></div><div class="sk-row"><div class="sk"></div><div class="sk"></div><div class="sk"></div></div>
                      <x-button icon="calendar" class="btn--block" data-wp-on--click="actions.loadEmbed">{{ __('Check availability', 'cobbleandcandle') }}</x-button>
                    </div>
                    <p class="embed-note"><x-icon name="info" /> {!! wp_kses(sprintf(__('Booking loads from %1$s. Trouble? <a href="%2$s">Book on %1$s</a> or call %3$s.', 'cobbleandcandle'), esc_html($provider), esc_url($l['booking_url']), esc_html($l['phone'])), ['a' => ['href' => []]]) !!}</p>
                  </div>
                  @endif
                @endif
              </div>
            @endforeach
          </div>
        </div>

        <aside class="resv-side">
          @foreach ($locations as $i => $l)
            <div class="resv-side-in" @if ($l['id'] !== $current['id']) hidden @endif data-wp-bind--hidden="{{ $site }}!state.isCurrent.{{ $l['slug'] }}">
              <div class="card">
                <h2 class="h4"><x-icon name="clock" /> {{ sprintf(__('Hours at %s', 'cobbleandcandle'), $l['name']) }}</h2>
                <x-status :status="$l['status']" :of="$l['slug']" />
                <x-hours :rows="$l['hours']" />
              </div>
              @if ($notes)
                <div class="card">
                  <h2 class="h4"><x-icon name="info" /> {{ __('Good to know', 'cobbleandcandle') }}</h2>
                  <ul class="ticks">@foreach ($notes as $note)<li>{{ $note }}</li>@endforeach</ul>
                </div>
              @endif
              <div class="card">
                <h2 class="h4"><x-icon name="pin" /> {{ __('Getting there', 'cobbleandcandle') }}</h2>
                <p>{{ $l['address'] }}</p>
                @php($parking = (string) get_post_meta($l['id'], 'cobble_parking', true))
                @if ($parking !== '')
                  <p class="muted">{{ $parking }}</p>
                @endif
                @if ($l['map_url'] !== '')
                  <a class="link-arrow" href="{!! esc_url($l['map_url']) !!}">{{ __('Directions', 'cobbleandcandle') }}<x-icon name="arrow" /></a>
                @endif
              </div>
            </div>
          @endforeach
          @php($stays = \App\rooms())
          @php($cheapest = $stays ? min(array_map(fn ($r) => $r['price_weekend'] > 0 ? min($r['price_night'], $r['price_weekend']) : $r['price_night'], $stays)) : 0)
          @if ($stays)
            <div class="card stay-x">
              <h2 class="h4"><x-icon name="bed" /> {{ __('Staying the night?', 'cobbleandcandle') }}</h2>
              {{-- translators: %s: lowest nightly room price --}}
              <p>{{ $cheapest > 0 ? sprintf(__('Rooms upstairs from %s a night, breakfast included. Add your dinner table when you book.', 'cobbleandcandle'), cobble_money($cheapest)) : __('Rooms upstairs, breakfast included. Add your dinner table when you book.', 'cobbleandcandle') }}</p>
              <a class="link-arrow" href="{!! esc_url(\App\page_link('/rooms/')) !!}">{{ __('See rooms & dates', 'cobbleandcandle') }}<x-icon name="arrow" /></a>
            </div>
          @endif
        </aside>
      </div>
    </section>
  </div>
@endif
