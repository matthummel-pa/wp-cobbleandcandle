{{-- Values (HANDOFF §3 About): Value child blocks as cards. Blocks saved before 1.12.0 have no child blocks yet and
     are drawn from their old "icon | Title | Text" lines until the page is opened in the editor. --}}
@php
  $children = trim($content) !== '';
  $items = $children ? [] : \App\pipe_lines($attributes['items'], 3);
  $icons = array_keys(\App\icon_symbols());
  $hid = wp_unique_id('val-');
@endphp
@if ($children || $items)
  <section {!! $wrapper !!} aria-labelledby="{{ $hid }}">
    <div class="section section--alt">
      <div class="container">
        <x-section-head :eyebrow="\App\plain_text($attributes['eyebrow'])" :title="\App\plain_text($attributes['title'])" center :id="$hid" />
        <div class="grid-3 vals">
          @if ($children)
            {!! $content !!}
          @endif
          @foreach ($items as [$icon, $title, $text])
            <div class="val">
              <x-icon :name="in_array($icon, $icons, true) ? $icon : 'star'" class="i i--lg i--accent" />
              <h3 class="h4">{{ $title }}</h3>
              @if ($text !== '')
                <p>{{ $text }}</p>
              @endif
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </section>
@endif
