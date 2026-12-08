{{-- Milestone: one year inside the Timeline block (year, title, text), typed on the canvas. --}}
@php
  $year = \App\plain_text($attributes['year']);
  $title = \App\plain_text($attributes['title']);
  $text = \App\plain_text($attributes['text']);
@endphp
@if ($year !== '' || $title !== '' || $text !== '')
  <li {!! get_block_wrapper_attributes(['class' => 'tl-i']) !!}><span class="tl-y">{{ $year }}</span><h3 class="h4">{{ $title }}</h3>@if ($text !== '')<p>{{ $text }}</p>@endif</li>
@endif
