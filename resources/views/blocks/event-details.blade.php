{{-- Event Details (HANDOFF §3 single event): breadcrumbs, a head with the key facts and a small photo, the story, what is
     included, performers, the menu, details, FAQ and a question form, a booking card (tickets link, sign-up, calendar,
     share), more events. The Core plugin prints the Event JSON-LD, serves the .ics download and handles the forms. --}}
@php
  $post = \App\context_post();
  $event = $post && $post->post_type === 'cobble_event' && function_exists('cobble_event') ? cobble_event($post) : [];
  $place = ($event['location_id'] ?? 0) && function_exists('cobble_location') ? cobble_location($event['location_id']) : [];
  $notes = array_filter(array_map('trim', explode("\n", $attributes['notes'])));
  $related = $event ? array_slice(array_values(array_filter(\App\upcoming_events((int) $attributes['related'] + 1), fn ($e) => $e['id'] !== $event['id'])), 0, (int) $attributes['related']) : [];
  $reserve = $place ? add_query_arg('loc', $place['slug'], \App\page_link('/reservations/')) : '';
  $crumbs = \App\crumbs();
  $locked = $event && post_password_required($post);
  $state = $event['state'] ?? 'open';
  $open = $state === 'open';
  $showPrice = ! in_array($state, ['past', 'cancelled'], true); // A price on a finished or cancelled event only confuses.
  $times = $event && function_exists('cobble_event_times') ? cobble_event_times($event['id']) : null;
  // Show an end time only when the editor set one (the plugin assumes three hours for calendars).
  $endText = '';
  if ($times && ($event['end'] ?? '') !== '') {
      $endText = $times[0]->format('Y-m-d') === $times[1]->format('Y-m-d') ? wp_date('g:i a', $times[1]->getTimestamp()) : wp_date('D j M · g:i a', $times[1]->getTimestamp());
  }
  $banners = [
      'cancelled' => __('This event has been cancelled.', 'cobbleandcandle'),
      'postponed' => __('This event has been postponed. Ask us for the new date.', 'cobbleandcandle'),
      'past' => __('This event has already taken place.', 'cobbleandcandle'),
      'sold_out' => __('This event is sold out.', 'cobbleandcandle'),
      'closed' => __('Registration for this event has closed.', 'cobbleandcandle'),
  ];
  $takesSignups = $event && $event['signup'] && $event['booking_url'] === '';
  $registerLabel = $event && $event['provider'] !== '' ? sprintf(__('Get tickets on %s', 'cobbleandcandle'), $event['provider']) : __('Book tickets', 'cobbleandcandle');
  $modeLabels = ['online' => __('Online event', 'cobbleandcandle'), 'hybrid' => __('In person and online', 'cobbleandcandle')];
  $calendarOk = $event && $event['iso'] !== '' && ! in_array($state, ['past', 'cancelled', 'postponed'], true);
  $shareText = $event ? trim($event['title'].($event['when'] !== '' ? ' · '.$event['when'] : '')) : '';
  $seats = $event['seats_left'] ?? null;
@endphp
@if ($event)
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
        <header class="ev-head2">
          <div class="ev-head2-t">
            <p class="eyebrow">{{ implode(' · ', array_filter([$event['type'], $event['location']])) }}</p>
            <h1 class="h1 h1--page">{{ $event['title'] }}</h1>
            @if ($event['excerpt'] !== '')
              <p class="lede">{{ $event['excerpt'] }}</p>
            @endif
            @if (isset($banners[$state]))
              <p class="ev-banner ev-banner--{{ $state }}"><x-icon name="info" /><span>{{ $banners[$state] }}@if ($state === 'past') <a href="{!! esc_url(get_post_type_archive_link('cobble_event')) !!}">{{ __('See what is on next', 'cobbleandcandle') }}</a>@endif</span></p>
            @endif
            <ul class="ev-facts">
              @if ($event['iso'] !== '')
                <li><x-icon name="calendar" /><span><time datetime="{{ $event['iso'] }}">{{ $event['when'] }}</time>@if ($endText !== '') – {{ $endText }}@endif</span></li>
              @endif
              @if ($event['doors'] !== '')
                <li><x-icon name="clock" /><span>{{ sprintf(__('Doors open %s', 'cobbleandcandle'), $event['doors']) }}</span></li>
              @endif
              @if ($place)
                <li><x-icon name="pin" /><span><a href="{!! esc_url($place['url']) !!}">{{ $place['name'] }}</a>@if ($place['address'] !== '')<br><small class="muted">{{ $place['address'] }}</small>@endif</span></li>
              @endif
              @if (isset($modeLabels[$event['mode']]))
                <li><x-icon name="globe" /><span>{{ $modeLabels[$event['mode']] }}@if ($event['online_url'] !== '' && $open) · <a href="{!! esc_url($event['online_url']) !!}" rel="noopener">{{ __('Event page', 'cobbleandcandle') }}</a>@endif</span></li>
              @endif
              @if ($event['age'] !== '')
                <li><x-icon name="users" /><span>{{ $event['age'] }}</span></li>
              @endif
              @if ($event['host'] !== '')
                <li><x-icon name="info" /><span>{{ sprintf(__('Hosted by %s', 'cobbleandcandle'), $event['host']) }}</span></li>
              @endif
            </ul>
          </div>
          <x-media :image-id="$event['image_id']" kind="table" ratio="r-4x3" class="ev-pic" size="medium" eager />
        </header>
        <div class="ev-layout">
          <div class="ev-main prose">
            @if ($locked)
              {!! get_the_password_form($post) !!}
            @elseif (trim($post->post_content) !== '' && ! has_block('cobbleandcandle/event-details', $post))
              {{-- has_block(): this block inside its own event's content would render itself forever. --}}
              <h2 class="h3">{{ __('About this event', 'cobbleandcandle') }}</h2>
              {!! apply_filters('the_content', $post->post_content) !!}
            @endif
            @if (! $locked)
              @if ($event['included'])
                <h2 class="h3">{{ __('What is included', 'cobbleandcandle') }}</h2>
                <ul class="ticks">@foreach ($event['included'] as $item)<li>{{ $item }}</li>@endforeach</ul>
              @endif
              @if ($event['lineup'])
                <h2 class="h3">{{ __('Performers and guests', 'cobbleandcandle') }}</h2>
                <ul class="lineup">
                  @foreach ($event['lineup'] as $who)
                    <li>
                      @if (! empty($who['image']) && ($photo = wp_get_attachment_image((int) $who['image'], 'thumbnail', false, ['alt' => '', 'loading' => 'lazy', 'class' => 'lineup-photo'])))
                        {!! $photo !!}
                      @endif
                      <span class="lineup-text"><b>{{ $who['name'] }}</b>@if (($who['note'] ?? '') !== '')<span class="muted">{{ $who['note'] }}</span>@endif</span>
                    </li>
                  @endforeach
                </ul>
              @endif
              @if ($event['courses'])
                <h2 class="h3">{{ __('The menu', 'cobbleandcandle') }}</h2>
                <ol class="courses">
                  @foreach ($event['courses'] as $course)
                    <li>{{ $course['name'] ?? '' }}@if (($course['note'] ?? '') !== '') <small class="muted">{{ $course['note'] }}</small>@endif</li>
                  @endforeach
                </ol>
              @endif
              @if ($event['details'])
                <h2 class="h3">{{ __('Details', 'cobbleandcandle') }}</h2>
                <dl class="ev-dl">@foreach ($event['details'] as $row)<div><dt>{{ $row['label'] }}</dt><dd>{{ $row['value'] }}</dd></div>@endforeach</dl>
              @endif
              @if ($notes || $event['refund'] !== '')
                <h2 class="h3">{{ __('Good to know', 'cobbleandcandle') }}</h2>
                @if ($notes)
                  <ul class="ticks">@foreach ($notes as $note)<li>{{ $note }}</li>@endforeach</ul>
                @endif
                @if ($event['refund'] !== '')
                  <p class="ev-refund"><b>{{ __('Refunds and changes:', 'cobbleandcandle') }}</b> {{ $event['refund'] }}</p>
                @endif
              @endif
            @endif
          </div>
          <aside class="card ticket" aria-labelledby="{{ $event['id'] }}-tk">
            <h2 class="h4" id="{{ $event['id'] }}-tk">{{ $open ? __('Book this event', 'cobbleandcandle') : __('Tickets', 'cobbleandcandle') }}</h2>
            @if ($showPrice && $event['tiers'])
              <ul class="tiers">
                @foreach ($event['tiers'] as $tier)
                  <li><span><b>{{ $tier['name'] }}</b>@if (($tier['note'] ?? '') !== '')<small class="muted">{{ $tier['note'] }}</small>@endif</span>@if (($tier['price'] ?? '') !== '')<span class="tier-p">{{ $tier['price'] }}</span>@endif</li>
                @endforeach
              </ul>
            @elseif ($showPrice && $event['price'] !== '')
              <p class="ticket-price">{{ $event['price'] }}</p>
            @endif
            <ul class="meta-list">
              @if ($seats !== null && $open)
                <li><x-icon name="users" />{{ sprintf(_n('%d seat left', '%d seats left', (int) $seats, 'cobbleandcandle'), (int) $seats) }}</li>
              @elseif ($event['availability'] !== '' && $open)
                <li><x-icon name="users" />{{ $event['availability'] }}</li>
              @endif
              @if ($event['sales_end'] !== '' && $open && ($closes = date_create_immutable($event['sales_end'], wp_timezone())))
                <li><x-icon name="clock" />{{ sprintf(__('Registration closes %s', 'cobbleandcandle'), wp_date('D j M · g:i a', $closes->getTimestamp())) }}</li>
              @endif
            </ul>
            @if (isset($banners[$state]) && ! $open && $state !== 'past')
              <p class="ev-note">{{ $banners[$state] }}</p>
            @endif
            @if ($open)
              @if ($event['booking_url'] !== '')
                <x-button :href="$event['booking_url']" icon="ticket" size="block" rel="noopener" data-track="event_register_click" :data-track-provider="strtolower($event['provider'])" :data-track-event-id="$event['id']" data-track-placement="ticket_card">{{ $registerLabel }}</x-button>
              @elseif ($takesSignups && ! $locked)
                <x-button href="#signup" icon="ticket" size="block" data-track="event_signup_click" :data-track-event-id="$event['id']" data-track-placement="ticket_card">{{ __('Save your spot', 'cobbleandcandle') }}</x-button>
              @elseif ($place && $place['tel'] !== '')
                <x-button :href="$place['tel']" icon="phone" size="block" data-track="location_call" :data-track-location-slug="$place['slug']" data-track-placement="event_card">{{ sprintf(__('Call %s to book', 'cobbleandcandle'), $place['name']) }}</x-button>
              @elseif ($reserve !== '')
                <x-button :href="$reserve" icon="calendar" size="block">{{ __('Reserve a table', 'cobbleandcandle') }}</x-button>
              @endif
            @elseif ($state === 'past')
              <x-button :href="get_post_type_archive_link('cobble_event')" icon="calendar" size="block" variant="secondary">{{ __('See upcoming events', 'cobbleandcandle') }}</x-button>
            @endif
            @if ($event['facebook_url'] !== '' && $state !== 'cancelled')
              <x-button :href="$event['facebook_url']" variant="text" icon="fb" rel="noopener" data-track="event_facebook_click" :data-track-event-id="$event['id']" data-track-placement="ticket_card">{{ __('View the Facebook event', 'cobbleandcandle') }}</x-button>
            @endif
            @if ($calendarOk && function_exists('cobble_event_ics_url'))
              <div class="cal-links">
                <p class="cal-l">{{ __('Add to calendar', 'cobbleandcandle') }}</p>
                <ul>
                  <li><a href="{!! esc_url(cobble_event_google_calendar_url($event['id'])) !!}" target="_blank" rel="noopener noreferrer" data-track="event_calendar_add" data-track-method="google" data-track-event-id="{{ $event['id'] }}">{{ __('Google Calendar', 'cobbleandcandle') }}<span class="sr"> {{ __('(opens in a new tab)', 'cobbleandcandle') }}</span></a></li>
                  <li><a href="{!! esc_url(cobble_event_ics_url($event['id'])) !!}" rel="nofollow" download data-track="event_calendar_add" data-track-method="ics" data-track-event-id="{{ $event['id'] }}">{{ __('Apple or Outlook (.ics)', 'cobbleandcandle') }}</a></li>
                </ul>
              </div>
            @endif
            @include('partials.share-links', ['url' => $event['url'], 'title' => $event['title'], 'text' => $shareText, 'trackId' => $event['id']])
          </aside>
        </div>
        @if (! $locked && $event['faqs'])
          <section class="ev-sec ev-faq" aria-labelledby="{{ $event['id'] }}-faq">
            <h2 class="h3" id="{{ $event['id'] }}-faq">{{ __('Frequently asked questions', 'cobbleandcandle') }}</h2>
            @foreach ($event['faqs'] as $faq)
              <details class="faq"><summary><span>{{ $faq['question'] }}</span><x-icon name="chev-down" /></summary><p>{{ $faq['answer'] }}</p></details>
            @endforeach
          </section>
        @endif
        @if (! $locked && $open && $takesSignups)
          @include('partials.event-signup', ['event' => $event])
        @endif
        @if (! $locked && $state !== 'past')
          @include('partials.event-question', ['event' => $event])
        @endif
      </div>
    </section>
    @if ($related)
      <section class="section section--alt">
        <div class="container">
          <x-section-head :eyebrow="__('More events', 'cobbleandcandle')" :title="__('You might also like', 'cobbleandcandle')" :link="get_post_type_archive_link('cobble_event')" :link-label="__('All events', 'cobbleandcandle')" />
          <div class="grid-3">
            @foreach ($related as $item)
              <x-event-card :event="$item" />
            @endforeach
          </div>
        </div>
      </section>
    @endif
  </div>
@endif
@if (! $event && \App\is_editor_preview())
  <div {!! $wrapper !!}><p class="empty"><x-icon name="calendar" /> {{ __('Event Details shows the event being viewed: its photo, story, details, FAQ and booking card.', 'cobbleandcandle') }}</p></div>
@endif
