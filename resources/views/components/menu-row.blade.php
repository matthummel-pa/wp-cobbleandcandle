{{-- Menu row (.mrow): name……price with a dotted leader, description, badges, allergens. The photo shows in the Photos view. --}}
@props(['item' => [], 'heading' => null, 'showCalories' => false])
@php
  $tag = $heading ?: 'span';
  $allergens = \App\allergen_labels($item['allergens'] ?? []);
  $soldOut = (bool) ($item['soldout'] ?? false);
  $calories = $showCalories ? (int) ($item['calories'] ?? 0) : 0;
@endphp
<li {{ $attributes->merge(['class' => 'mrow'.($soldOut ? ' is-soldout' : '')]) }} data-diet="{{ implode(' ', $item['diet'] ?? []) }}" data-allergens="{{ implode(' ', $item['allergens'] ?? []) }}" data-search="{{ mb_strtolower(wp_strip_all_tags(($item['name'] ?? '').' '.($item['desc'] ?? ''))) }}">
  @if (($item['image_id'] ?? 0) > 0)
    <x-media :image-id="$item['image_id']" kind="dish-plate" ratio="r-4x3" class="mrow-img" size="medium" />
  @endif
  <div class="mrow-top">
    <{{ $tag }} class="mrow-name">{{ $item['name'] }}</{{ $tag }}>
    @if (($item['flag'] ?? '') !== '')
      <span class="flag">{{ $item['flag'] }}</span>
    @endif
    <span class="leader" aria-hidden="true"></span>
    <x-price :item="$item" />
  </div>
  <div class="mrow-bot">
    @if (($item['desc'] ?? '') !== '')
      <p class="mrow-desc">{{ $item['desc'] }}</p>
    @endif
    <x-diet-badges :diet="$item['diet'] ?? []" />
  </div>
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
</li>
