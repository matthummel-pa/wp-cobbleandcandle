{{-- Quote cards (.pq) from journal posts: the pull quote, stars, who said it and a link to the post. Stars are decorative. --}}
@php($cards = array_values(array_filter(cobble_journal_posts((int) $count, (string) $category), fn ($p) => $p['quote'] !== '' || $p['title'] !== '')))
@if ($cards)
  <ul class="pq-grid">
    @foreach ($cards as $card)
      <li class="pq">
        @if ($card['rating'] > 0)
          <p class="pq-stars"><span aria-hidden="true">@for ($i = 1; $i <= 5; $i++)<x-icon name="star" class="{{ $i <= round($card['rating']) ? 'i is-on' : 'i' }}" />@endfor</span><span class="sr">{{ sprintf(__('Rated %s out of 5', 'cobbleandcandle'), rtrim(rtrim(number_format($card['rating'], 1), '0'), '.')) }}</span></p>
        @endif
        <blockquote><p>{{ $card['quote'] !== '' ? $card['quote'] : $card['title'] }}</p></blockquote>
        <p class="pq-s">
          <b>{{ $card['source'] !== '' ? $card['source'] : $card['author'] }}</b>
          <a class="link-arrow" href="{!! esc_url($card['link'] !== '' ? $card['link'] : $card['url']) !!}">{{ $card['link'] !== '' ? __('Read the review', 'cobbleandcandle') : __('Read the post', 'cobbleandcandle') }}<x-icon name="arrow" /><span class="sr"> {{ $card['title'] }}</span></a>
        </p>
      </li>
    @endforeach
  </ul>
@endif
