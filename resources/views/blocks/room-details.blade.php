{{-- Room Details: breadcrumbs, head, photo, story + amenities + house notes, and a booking card with a
     live availability calendar (free nights only, live total) that sends a booking request.
     Interactivity API: the photo strip uses the Core plugin's shared "cobbleandcandle/gallery" store; the stay picker is
     this block's "cobbleandcandle/room-details" store (view.js), its state in the form's context below. --}}
@php
  $post = \App\context_post();
  $room = $post && $post->post_type === 'cobble_room' && function_exists('cobble_room') ? cobble_room($post) : [];
  $place = ($room['location_id'] ?? 0) && function_exists('cobble_location') ? cobble_location($room['location_id']) : [];
  $notes = array_filter(array_map('trim', explode("\n", $attributes['notes'])));
  // The block's default notes are placeholders: the room's own check-in, breakfast and cancellation details replace them.
  if ($room && ($room['checkin'] !== '' || $room['breakfast'] !== '' || $room['cancellation'] !== '')) {
      $notes = [];
  }
  $related = $room ? array_slice(array_values(array_filter(\App\rooms(), fn ($r) => $r['id'] !== $room['id'])), 0, (int) $attributes['related']) : [];
  $crumbs = \App\crumbs();
  $locked = $room && post_password_required($post);
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag after redirect.
  $status = isset($_GET['booking']) ? sanitize_key(wp_unslash($_GET['booking'])) : '';
  $messages = [
      'sent' => __('Request sent. We’ll confirm your stay by email shortly. Nothing is charged until we confirm.', 'cobbleandcandle'),
      'invalid' => __('Those dates or details don’t work for this room. Please check and try again.', 'cobbleandcandle'),
      'dinner' => __('Please choose a table time for dinner, or untick dinner.', 'cobbleandcandle'),
      'unavailable' => __('Sorry, someone just booked one of those nights. Please choose other dates.', 'cobbleandcandle'),
      'expired' => __('This form had expired. Please send it again.', 'cobbleandcandle'),
      'busy' => __('Too many requests from this connection. Please wait a few minutes or call us.', 'cobbleandcandle'),
      'error' => __('We couldn’t send your request. Please call us instead.', 'cobbleandcandle'),
  ];
  $uid = wp_unique_id('stay-');
  $tomorrow = wp_date('Y-m-d', strtotime('+1 day'));
  // Everything the stay picker's directives read, so the first paint is right before (and without) JavaScript.
  $picker = $room ? [
      'rest' => esc_url_raw(rest_url('cobbleandcandle/v1/rooms/'.$room['id'].'/availability')),
      'currency' => (string) apply_filters('cobble_currency', 'USD'),
      'minNights' => $room['min_nights'],
      'priceNight' => $room['price_night'],
      'priceWeekend' => $room['price_weekend'],
      'windows' => $place && function_exists('cobble_booking_windows') ? cobble_booking_windows($place['id']) : null,
      'today' => wp_date('Y-m-d'),
      'tomorrow' => $tomorrow,
      'ready' => false,
      'offset' => 0,
      'checkIn' => '',
      'checkOut' => '',
      'dinner' => false,
      'dinnerTime' => '',
      'dinnerSlots' => [],
      'noDinnerSlots' => false,
      'needDates' => true,
      'minOut' => $tomorrow,
      'maxOut' => null,
      'months' => [],
      'weekdays' => [],
      'atStart' => true,
      'atEnd' => false,
      'problem' => '',
      'total' => '',
      'nightsLabel' => '',
      'valid' => false,
      'labels' => [
          /* translators: %d: minimum number of nights */
          'min' => sprintf(_n('Minimum stay %d night.', 'Minimum stay %d nights.', $room['min_nights'], 'cobbleandcandle'), $room['min_nights']),
          /* translators: %d: longest stay in nights */
          'max' => sprintf(__('Stays can be up to %d nights. For longer stays, please contact us.', 'cobbleandcandle'), 30),
          'taken' => __('Some of those nights are taken. Please choose other dates.', 'cobbleandcandle'),
          /* translators: %d: number of nights (1) */
          'nights' => __('%d night', 'cobbleandcandle'),
          /* translators: %d: number of nights (2 or more) */
          'nightsPlural' => __('%d nights', 'cobbleandcandle'),
          'free' => __('available', 'cobbleandcandle'),
          'full' => __('booked', 'cobbleandcandle'),
      ],
  ] : [];
@endphp
@if ($room)
  <div {!! $wrapper !!}>
    <section class="section section--first">
      <div class="container">
        <nav class="crumbs" aria-label="{{ __('Breadcrumb', 'cobbleandcandle') }}">
          <ol>
            @foreach ($crumbs as [$label, $url])
              @if ($url !== '')
                <li><a href="{!! esc_url($url) !!}">{{ $label }}</a></li>
              @else
                <li aria-current="page">{{ $label }}</li>
              @endif
            @endforeach
          </ol>
        </nav>
        <header class="ev-head room-head">
          {{-- translators: %s: house (location) name --}}
          <p class="eyebrow">{{ $place ? sprintf(__('Rooms at %s', 'cobbleandcandle'), $place['name']) : __('Rooms & stays', 'cobbleandcandle') }}</p>
          <h1 class="h1 h1--page">{{ $room['name'] }}</h1>
          @if ($room['excerpt'] !== '' && ! $locked)
            <p class="lede">{{ $room['excerpt'] }}</p>
          @endif
          <ul class="room-facts room-facts--lg">
            @if ($room['beds'] !== '')
              <li><x-icon name="bed" />{{ $room['beds'] }}</li>
            @endif
            <li><x-icon name="users" />{{ sprintf(_n('Up to %d guest', 'Up to %d guests', $room['max_guests'], 'cobbleandcandle'), $room['max_guests']) }}</li>
            @if ($room['size'] !== '')
              <li><x-icon name="size" />{{ $room['size'] }}</li>
            @endif
            @if ($room['view'] !== '')
              <li><x-icon name="pin" />{{ $room['view'] }}</li>
            @endif
          </ul>
          @if (! $locked && $room['price_night'] > 0)
            <p class="room-quick">
              {{-- translators: %s: nightly price --}}
              <span class="room-quick-p">{!! wp_kses_post(sprintf(esc_html__('From %s a night', 'cobbleandcandle'), '<b>'.esc_html(cobble_money($room['price_night'])).'</b>')) !!}</span>
              <a class="btn btn--primary" href="#book"><x-icon name="calendar" /><span>{{ __('Check dates', 'cobbleandcandle') }}</span></a>
            </p>
          @endif
        </header>

        @php
          $shots = [];
          if ($room['image_id']) {
              $shots[] = ['id' => $room['image_id'], 'caption' => $room['name']];
          }
          foreach ($room['photos'] as $photo) {
              $shots[] = ['id' => $photo['id'], 'caption' => $photo['caption']];
          }
        @endphp
        @if (count($shots) > 1)
          <div class="rgal" data-wp-interactive="cobbleandcandle/gallery" {!! wp_interactivity_data_wp_context(['filter' => 'all', 'index' => 0, 'caption' => '', 'count' => '']) !!}>
            <ul class="rgal-g rgal-g--{{ min(count($shots), 5) }}">
              @foreach ($shots as $n => $shot)
                <li class="gitem rgal-i{{ $n === 0 ? ' rgal-i--main' : '' }}">
                  @php($full = (string) wp_get_attachment_image_url($shot['id'], 'full'))
                  <a href="{!! esc_url($full) !!}" class="gbtn" data-full="{!! esc_url($full) !!}" data-wp-on--click="actions.open"
                     aria-label="{{ $shot['caption'] !== '' ? sprintf(__('Open photo: %s', 'cobbleandcandle'), $shot['caption']) : __('Open photo', 'cobbleandcandle') }}">
                    <x-media :image-id="$shot['id']" kind="room" ratio="r-fill" size="{{ $n === 0 ? 'large' : 'medium_large' }}" :eager="$n === 0" />
                    @if ($shot['caption'] !== '')
                      <span class="gcap">{{ $shot['caption'] }}</span>
                    @endif
                    @if ($n === min(count($shots), 5) - 1 && count($shots) > 5)
                      <span class="rgal-more"><x-icon name="expand" />{{ sprintf(__('All %d photos', 'cobbleandcandle'), count($shots)) }}</span>
                    @endif
                  </a>
                </li>
              @endforeach
            </ul>
            @include('partials.lightbox', ['label' => __('Photo viewer', 'cobbleandcandle'), 'prev' => __('Previous photo', 'cobbleandcandle'), 'next' => __('Next photo', 'cobbleandcandle')])
          </div>
        @else
          <x-media :image-id="$room['image_id']" kind="room" ratio="r-16x9" class="ev-hero" size="full" eager />
        @endif

        @unless ($locked)
          <dl class="glance">
            @if ($room['checkin'] !== '')
              <div><dt><x-icon name="clock" />{{ __('Check-in', 'cobbleandcandle') }}</dt><dd>{{ $room['checkin'] }}</dd></div>
            @endif
            @if ($room['checkout'] !== '')
              <div><dt><x-icon name="clock" />{{ __('Check-out', 'cobbleandcandle') }}</dt><dd>{{ $room['checkout'] }}</dd></div>
            @endif
            @if ($room['breakfast'] !== '')
              <div><dt><x-icon name="check" />{{ __('Breakfast', 'cobbleandcandle') }}</dt><dd>{{ $room['breakfast'] }}</dd></div>
            @endif
            <div><dt><x-icon name="calendar" />{{ __('Minimum stay', 'cobbleandcandle') }}</dt><dd>{{ sprintf(_n('%d night', '%d nights', $room['min_nights'], 'cobbleandcandle'), $room['min_nights']) }}</dd></div>
          </dl>
        @endunless

        <div class="ev-layout">
          <div class="prose room-body">
            @if ($locked)
              {!! get_the_password_form($post) !!}
            @else
              <nav class="onpage" aria-label="{{ __('On this page', 'cobbleandcandle') }}">
                <a href="#room-about">{{ __('The room', 'cobbleandcandle') }}</a>
                @if ($room['amenities'])<a href="#room-amenities">{{ __('Amenities', 'cobbleandcandle') }}</a>@endif
                @if ($room['rules'] || $room['cancellation'] !== '' || $notes)<a href="#room-policies">{{ __('Policies', 'cobbleandcandle') }}</a>@endif
                @if ($room['nearby'])<a href="#room-nearby">{{ __('Nearby', 'cobbleandcandle') }}</a>@endif
                @if ($room['faqs'])<a href="#room-faq">{{ __('Questions', 'cobbleandcandle') }}</a>@endif
              </nav>
            @endif
            @unless ($locked)
              <section id="room-about" class="room-sec">
                @if (trim($post->post_content) !== '' && ! has_block('cobbleandcandle/room-details', $post))
                  {{-- has_block(): this block inside its own room's content would render itself forever. --}}
                  <h2 class="h3">{{ __('About the room', 'cobbleandcandle') }}</h2>
                  {!! apply_filters('the_content', $post->post_content) !!}
                @endif
                @if ($room['highlights'])
                  <ul class="highlights">@foreach ($room['highlights'] as $item)<li><x-icon name="check" />{{ $item }}</li>@endforeach</ul>
                @endif
                @if ($room['bathroom'] !== '' || $room['beds'] !== '')
                  <dl class="ev-dl room-spec">
                    @if ($room['beds'] !== '')<div><dt>{{ __('Sleeping', 'cobbleandcandle') }}</dt><dd>{{ $room['beds'] }}, {{ sprintf(_n('up to %d guest', 'up to %d guests', $room['max_guests'], 'cobbleandcandle'), $room['max_guests']) }}</dd></div>@endif
                    @if ($room['bathroom'] !== '')<div><dt>{{ __('Bathroom', 'cobbleandcandle') }}</dt><dd>{{ $room['bathroom'] }}</dd></div>@endif
                    @if ($room['view'] !== '')<div><dt>{{ __('View', 'cobbleandcandle') }}</dt><dd>{{ $room['view'] }}</dd></div>@endif
                    @if ($room['size'] !== '')<div><dt>{{ __('Size', 'cobbleandcandle') }}</dt><dd>{{ $room['size'] }}</dd></div>@endif
                  </dl>
                @endif
              </section>
              @if ($room['amenities'])
                <section id="room-amenities" class="room-sec">
                  <h2 class="h3">{{ __('In the room', 'cobbleandcandle') }}</h2>
                  <ul class="ticks amenities">@foreach ($room['amenities'] as $amenity)<li>{{ $amenity }}</li>@endforeach</ul>
                </section>
              @endif
              @if ($room['rules'] || $room['cancellation'] !== '' || $notes)
                <section id="room-policies" class="room-sec">
                  <h2 class="h3">{{ __('Good to know', 'cobbleandcandle') }}</h2>
                  @if ($notes)
                    <ul class="ticks">@foreach ($notes as $note)<li>{{ $note }}</li>@endforeach</ul>
                  @endif
                  @if ($room['rules'])
                    <h3 class="h5 room-sub">{{ __('House rules', 'cobbleandcandle') }}</h3>
                    <ul class="ticks">@foreach ($room['rules'] as $rule)<li>{{ $rule }}</li>@endforeach</ul>
                  @endif
                  @if ($room['cancellation'] !== '')
                    <div class="callout">
                      <h3 class="h5"><x-icon name="info" />{{ __('Cancellation policy', 'cobbleandcandle') }}</h3>
                      <p>{{ $room['cancellation'] }}</p>
                    </div>
                  @endif
                </section>
              @endif
              @if ($room['nearby'])
                <section id="room-nearby" class="room-sec">
                  <h2 class="h3">{{ $place ? sprintf(__('Around %s', 'cobbleandcandle'), $place['name']) : __('Nearby', 'cobbleandcandle') }}</h2>
                  <ul class="nearby">@foreach ($room['nearby'] as $spot)<li><span><x-icon name="pin" />{{ $spot['place'] }}</span>@if (($spot['distance'] ?? '') !== '')<b>{{ $spot['distance'] }}</b>@endif</li>@endforeach</ul>
                </section>
              @endif
              @if ($room['faqs'])
                <section id="room-faq" class="room-sec">
                  <h2 class="h3">{{ __('Questions about this room', 'cobbleandcandle') }}</h2>
                  @foreach ($room['faqs'] as $faq)<details class="faq"><summary><span>{{ $faq['question'] }}</span><x-icon name="chev-down" /></summary><p>{{ $faq['answer'] }}</p></details>@endforeach
                </section>
              @endif
            @endunless
          </div>

          @unless ($locked)
          <aside class="card ticket stay" id="book" aria-labelledby="{{ $uid }}-h">
            <h2 class="h4" id="{{ $uid }}-h">{{ __('Check dates & book', 'cobbleandcandle') }}</h2>
            @if ($room['price_night'] > 0)
              <p class="ticket-price">{{ cobble_money($room['price_night']) }} <small class="muted">{{ __('a night', 'cobbleandcandle') }}</small></p>
              @if ($room['price_weekend'] > 0 && $room['price_weekend'] !== $room['price_night'])
                {{-- translators: %s: weekend nightly price --}}
                <p class="muted stay-weekend">{{ sprintf(__('Friday & Saturday nights %s', 'cobbleandcandle'), cobble_money($room['price_weekend'])) }}</p>
              @endif
            @endif
            @if (isset($messages[$status]))
              <p class="{{ $status === 'sent' ? 'form-ok' : 'form-error' }}" role="{{ $status === 'sent' ? 'status' : 'alert' }}"><x-icon :name="$status === 'sent' ? 'check' : 'info'" /> {{ $messages[$status] }}</p>
            @endif

            <form class="stay-form" method="post" action="{!! esc_url(admin_url('admin-post.php')) !!}"
                  data-wp-interactive="cobbleandcandle/room-details" {!! wp_interactivity_data_wp_context($picker) !!} data-wp-init="callbacks.initPicker">
              <input type="hidden" name="action" value="cobble_room_booking">
              <input type="hidden" name="cobble_room" value="{{ $room['id'] }}">
              {!! wp_nonce_field('cobble_room_booking', 'cobble_room_booking_nonce', true, false) !!}
              <div class="sr" aria-hidden="true"><label for="{{ $uid }}-web">{{ __('Leave this empty', 'cobbleandcandle') }}</label><input id="{{ $uid }}-web" type="text" name="cobble_website" tabindex="-1" autocomplete="off"></div>

              <div class="cal" hidden data-wp-bind--hidden="!context.ready" role="group" aria-label="{{ __('Availability calendar', 'cobbleandcandle') }}">
                <div class="cal-nav">
                  <button type="button" class="cal-btn" data-wp-on--click="actions.prevMonth" data-wp-bind--disabled="context.atStart" aria-label="{{ __('Previous month', 'cobbleandcandle') }}"><x-icon name="chev-left" /></button>
                  <button type="button" class="cal-btn" data-wp-on--click="actions.nextMonth" data-wp-bind--disabled="context.atEnd" aria-label="{{ __('Next month', 'cobbleandcandle') }}"><x-icon name="chev-right" /></button>
                </div>
                <template data-wp-each--month="context.months" data-wp-each-key="context.month.key">
                  <div class="cal-m">
                    <p class="cal-t" data-wp-text="context.month.label"></p>
                    <div class="cal-g">
                      <template data-wp-each--weekday="context.weekdays" data-wp-each-key="context.weekday.key"><span class="cal-w" aria-hidden="true" data-wp-text="context.weekday.label"></span></template>
                      <template data-wp-each--blank="context.month.blanks" data-wp-each-key="context.blank"><span></span></template>
                      <template data-wp-each--day="context.month.days" data-wp-each-key="context.day.iso">
                        <button type="button" class="cal-d" data-wp-class--is-full="context.day.full" data-wp-class--is-past="context.day.past" data-wp-class--is-in="context.day.inStay" data-wp-class--is-end="context.day.end"
                                data-wp-bind--disabled="context.day.disabled" data-wp-bind--aria-pressed="context.day.selected" data-wp-bind--aria-label="context.day.label" data-wp-on--click="actions.pick" data-wp-text="context.day.n"></button>
                      </template>
                    </div>
                  </div>
                </template>
                <p class="cal-key"><span class="cal-k cal-k--free"></span>{{ __('Free', 'cobbleandcandle') }} <span class="cal-k cal-k--full"></span>{{ __('Booked', 'cobbleandcandle') }} <span class="cal-k cal-k--sel"></span>{{ __('Your stay', 'cobbleandcandle') }}</p>
              </div>

              <div class="form-grid">
                <div class="field"><label for="{{ $uid }}-in">{{ __('Check-in', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $uid }}-in" name="cobble_check_in" type="date" min="{{ wp_date('Y-m-d') }}" required data-wp-bind--value="context.checkIn" data-wp-on--change="actions.setCheckIn"></div>
                <div class="field"><label for="{{ $uid }}-out">{{ __('Check-out', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $uid }}-out" name="cobble_check_out" type="date" min="{{ wp_date('Y-m-d', strtotime('+1 day')) }}" required data-wp-bind--value="context.checkOut" data-wp-bind--min="context.minOut" data-wp-bind--max="context.maxOut" data-wp-on--change="actions.setCheckOut"></div>
              </div>
              <p class="hint" aria-live="polite" data-wp-text="context.problem"></p>
              <div class="stay-total" hidden data-wp-bind--hidden="!context.total" aria-live="polite"><span data-wp-text="context.nightsLabel"></span><b data-wp-text="context.total"></b></div>

              <div class="field"><label for="{{ $uid }}-guests">{{ __('Guests', 'cobbleandcandle') }}</label><div class="select"><select id="{{ $uid }}-guests" name="cobble_guests">@for ($n = 1; $n <= $room['max_guests']; $n++)<option value="{{ $n }}" @selected($n === min(2, $room['max_guests']))>{{ sprintf(_n('%d guest', '%d guests', $n, 'cobbleandcandle'), $n) }}</option>@endfor</select><x-icon name="chev-down" /></div></div>
              <div class="field"><label for="{{ $uid }}-name">{{ __('Full name', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $uid }}-name" name="cobble_name" type="text" autocomplete="name" required></div>
              <div class="field"><label for="{{ $uid }}-email">{{ __('Email', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $uid }}-email" name="cobble_email" type="email" autocomplete="email" required></div>
              <div class="field"><label for="{{ $uid }}-tel">{{ __('Phone', 'cobbleandcandle') }} <span class="req" aria-hidden="true">*</span></label><input id="{{ $uid }}-tel" name="cobble_phone" type="tel" autocomplete="tel" required></div>
              @if ($place && function_exists('cobble_booking_windows'))
                <fieldset class="dine">
                  <legend class="sr">{{ __('Dinner on arrival', 'cobbleandcandle') }}</legend>
                  <label class="check"><input type="checkbox" name="cobble_dinner" value="1" data-wp-on--change="actions.toggleDinner"><span>{{ sprintf(__('Add dinner at %s on your first night', 'cobbleandcandle'), $place['name']) }}</span></label>
                  <div class="field" hidden data-wp-bind--hidden="!context.dinner">
                    <label for="{{ $uid }}-dine">{{ __('Table time', 'cobbleandcandle') }}</label>
                    <div class="select"><select id="{{ $uid }}-dine" name="cobble_dinner_time" data-wp-bind--disabled="!context.dinner" data-wp-bind--required="context.dinner" data-wp-on--change="actions.setDinnerTime">
                      <option value="">{{ __('Choose a time', 'cobbleandcandle') }}</option>
                      <template data-wp-each--slot="context.dinnerSlots" data-wp-each-key="context.slot.value"><option data-wp-bind--value="context.slot.value" data-wp-text="context.slot.label"></option></template>
                    </select><x-icon name="chev-down" /></div>
                    <p class="hint" hidden data-wp-bind--hidden="!context.noDinnerSlots">{{ __('The kitchen is closed that night. Ask us about a late supper tray.', 'cobbleandcandle') }}</p>
                    <p class="hint" data-wp-bind--hidden="!context.needDates">{{ __('Pick your dates first.', 'cobbleandcandle') }}</p>
                  </div>
                  <noscript><div class="field"><label for="{{ $uid }}-dine-ns">{{ __('Table time (HH:MM)', 'cobbleandcandle') }}</label><input id="{{ $uid }}-dine-ns" name="cobble_dinner_time" type="time" step="1800"></div></noscript>
                </fieldset>
              @endif
              <div class="field"><label for="{{ $uid }}-msg">{{ __('Arrival time or requests', 'cobbleandcandle') }} <span class="opt">{{ __('(optional)', 'cobbleandcandle') }}</span></label><textarea id="{{ $uid }}-msg" name="cobble_message" rows="3"></textarea></div>
              <button class="btn btn--primary btn--block" type="submit" data-wp-bind--disabled="state.cannotSubmit"><x-icon name="calendar" /><span>{{ __('Request this stay', 'cobbleandcandle') }}</span></button>
              <p class="hint">{{ __('This is a request: we confirm every stay personally. No card needed.', 'cobbleandcandle') }}</p>
            </form>
          </aside>
          @endunless
        </div>
      </div>
    </section>
    @if ($related)
      <section class="section section--alt">
        <div class="container">
          <x-section-head :eyebrow="__('More rooms', 'cobbleandcandle')" :title="__('Other places to rest', 'cobbleandcandle')" :link="get_post_type_archive_link('cobble_room')" :link-label="__('All rooms', 'cobbleandcandle')" />
          <div class="grid-3 room-grid">
            @foreach ($related as $item)
              <x-room-card :room="$item" />
            @endforeach
          </div>
        </div>
      </section>
    @endif
  </div>
@endif
@if (! $room && \App\is_editor_preview())
  <div {!! $wrapper !!}><p class="empty"><x-icon name="bed" /> {{ __('Room Details shows the room being viewed: its photo, amenities and the booking calendar.', 'cobbleandcandle') }}</p></div>
@endif
