{{-- Dish card (.dish): 4:5 photo, flag, name, description, badges, price, allergens. --}}
@props(['item' => [], 'art' => 'dish-plate', 'heading' => 'h3', 'showCalories' => false])
@php
  $allergens = \App\allergen_labels($item['allergens'] ?? []);
  $soldOut = (bool) ($item['soldout'] ?? false);
  $calories = $showCalories ? (int) ($item['calories'] ?? 0) : 0;
@endphp
<article {{ $attributes->merge(['class' => 'dish'.($soldOut ? ' is-soldout' : '')]) }} data-diet="{{ implode(' ', $item['diet'] ?? []) }}" data-allergens="{{ implode(' ', $item['allergens'] ?? []) }}" data-search="{{ mb_strtolower(wp_strip_all_tags(($item['name'] ?? '').' '.($item['desc'] ?? ''))) }}">
  <x-media :image-id="$item['image_id'] ?? 0" :kind="$art" ratio="r-4x5" class="dish-m" size="medium_large" />
  @if (($item['flag'] ?? '') !== '')
    <span class="flag flag--over">{{ $item['flag'] }}</span>
  @endif
  <div class="dish-b">
    <{{ $heading }} class="dish-n">{{ $item['name'] }}</{{ $heading }}>
    @if (($item['desc'] ?? '') !== '')
      <p class="dish-d">{{ $item['desc'] }}</p>
    @endif
    @if ($soldOut || $allergens || $calories > 0)
      <p class="mrow-meta">
        @if ($soldOut)
          <span class="mrow-out">{{ __('Sold out today', 'cobbleandcandle') }}</span>
        @endif
        @if ($allergens)
          {{-- translators: %s: allergens in lowercase, comma separated. --}}
          <span class="mrow-allergens">{{ sprintf(__('Contains %s', 'cobbleandcandle'), implode(', ', array_map('mb_strtolower', $allergens))) }}</span>
        @endif
        @if ($calories > 0)
          {{-- translators: %d: calories. --}}
          <span class="mrow-cal">{{ sprintf(__('%d cal', 'cobbleandcandle'), $calories) }}</span>
        @endif
      </p>
    @endif
    <div class="dish-f"><x-diet-badges :diet="$item['diet'] ?? []" /><x-price :item="$item" /></div>
  </div>
</article>
