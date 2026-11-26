@props(['product'])
<p {{ $attributes->merge(['class' => 'flex flex-wrap items-baseline gap-x-2']) }}>
    <span class="font-semibold text-ink">{{ $product->priceLabel() }}</span>
    @if ($product->isOnSale() && ! $product->hasPriceRange() && $product->regular_price > $product->min_price)
        <span class="sr-only">was</span>
        <span class="text-[0.9em] text-muted line-through">{{ money($product->regular_price) }}</span>
    @endif
</p>
