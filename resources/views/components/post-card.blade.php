{{-- Journal post card (.jcard): photo, categories, title, excerpt, date and reading time. --}}
@props(['post' => [], 'heading' => 'h3'])
<article class="jcard">
  <a class="jcard-m" href="{!! esc_url($post['url']) !!}" tabindex="-1" aria-hidden="true">
    <x-media :image-id="$post['image_id']" kind="dish-plate" ratio="r-4x3" size="medium_large" />
  </a>
  <div class="jcard-b">
    @if ($post['cats'])
      <p class="jcard-c">@foreach (array_slice($post['cats'], 0, 2) as $cat)<a href="{!! esc_url($cat['url']) !!}">{{ $cat['name'] }}</a>@endforeach</p>
    @endif
    <{{ $heading }} class="jcard-t"><a href="{!! esc_url($post['url']) !!}">{{ $post['title'] }}</a></{{ $heading }}>
    @if ($post['excerpt'] !== '')
      <p class="jcard-e">{{ $post['excerpt'] }}</p>
    @endif
    <p class="jcard-f"><time datetime="{{ $post['iso'] }}">{{ $post['date'] }}</time><span aria-hidden="true">·</span>{{ sprintf(_n('%d min read', '%d min read', $post['read_min'], 'cobbleandcandle'), $post['read_min']) }}</p>
  </div>
</article>
