{{-- Timeline (HANDOFF §3 About): Milestone child blocks as an ordered list. Blocks saved before 1.12.0 have no child
     blocks yet and are drawn from their old "Year | Title | Text" lines until the page is opened in the editor. --}}
@php
  $children = trim($content) !== '';
  // Header text typed on the canvas is stored as HTML; text from before 1.12.0 is printed as stored.
  $canvasText = ! empty($attributes['canvasText']) || $children;
  $head = fn (string $key): string => $canvasText ? \App\plain_text($attributes[$key]) : $attributes[$key];
  $items = $children ? [] : \App\pipe_lines($attributes['items'], 3);
  $hid = wp_unique_id('tl-');
@endphp
@if ($children || $items)
  <section {!! $wrapper !!} aria-labelledby="{{ $hid }}">
    <div class="section section--alt texture">
      <div class="container">
        <x-section-head :eyebrow="$head('eyebrow')" :title="$head('title')" center :id="$hid" />
        <ol class="timeline">
          @if ($children)
            {!! $content !!}
          @endif
          @foreach ($items as [$year, $title, $text])
            <li class="tl-i"><span class="tl-y">{{ $year }}</span><h3 class="h4">{{ $title }}</h3>@if ($text !== '')<p>{{ $text }}</p>@endif</li>
          @endforeach
        </ol>
      </div>
    </div>
  </section>
@endif
