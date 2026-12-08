{{-- Contact Method: one direct contact beside the Contact Form. An email address becomes a mailto link. --}}
@php
  $label = \App\plain_text($attributes['label']);
  $value = \App\plain_text($attributes['value']);
  $email = is_email($value);
@endphp
@if ($label !== '' || $value !== '')
  <li {!! get_block_wrapper_attributes() !!}><x-icon :name="$email ? 'mail' : 'info'" /><div>@if ($label !== '')<b>{{ $label }}</b>@endif<p>@if ($email)<a href="mailto:{{ $value }}">{{ $value }}</a>@else{{ $value }}@endif</p></div></li>
@endif
