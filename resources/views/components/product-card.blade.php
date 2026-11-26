@props(['product', 'sizes' => false, 'eager' => false])
@php
    $images = $product->images->take(4);
    $isSoldOut = ! $product->isInStock();
    $choices = $sizes && ! $isSoldOut ? $product->cardChoices() : null;
    $swatches = $product->optionGroups()->first(fn ($group) => $group['attribute']->type === 'color' && $group['values']->count() > 1);
@endphp
<article class="group/card relative flex flex-col" x-data="{ image: 0 }">
    <div class="relative">
        <a href="{{ route('product.show', $product) }}" class="relative block aspect-[3/4] overflow-hidden bg-lavender"
            @if ($images->count() > 1) @mousemove="image = Math.min({{ $images->count() - 1 }}, Math.floor(($event.clientX - $el.getBoundingClientRect().left) / $el.offsetWidth * {{ $images->count() }}))" @mouseleave="image = 0" @endif>
            @forelse ($images as $index => $image)
                <img src="{{ $image->url(600) }}" @if ($image->srcset(800)) srcset="{{ $image->srcset(800) }}" sizes="(min-width: 1280px) 340px, (min-width: 768px) 32vw, 48vw" @endif alt="{{ $index === 0 ? ($image->alt ?: $product->name.', '.$product->category->name) : '' }}" @if ($eager && $index === 0) fetchpriority="high" @else loading="lazy" decoding="async" @endif width="600" height="800" @if ($index > 0) x-cloak @endif x-show="image === {{ $index }}" class="absolute inset-0 size-full object-cover" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'">
            @empty
                <img src="{{ asset('images/placeholder.svg') }}" alt="{{ $product->name }}" class="absolute inset-0 size-full object-cover">
            @endforelse
            @if ($isSoldOut)
                <span class="absolute inset-x-0 bottom-0 bg-ink/80 py-2 text-center text-sm font-medium text-white">Sold out</span>
            @endif
        </a>
        @if ($product->isOnSale())
            <span class="ribbon pointer-events-none absolute top-3 left-0 bg-sale-deep py-1 pr-5 pl-2.5 text-xs font-bold text-white">{{ $product->hasPriceRange() ? "Up to " : "" }}{{ $product->discountPercent() }}% off</span>
        @elseif ($product->is_new)
            <span class="pointer-events-none absolute top-3 left-0 bg-brand-600 px-2.5 py-1 text-xs font-bold text-white">New</span>
        @endif
        <button type="button" @click="$store.wishlist.toggle({{ $product->id }}, @js(route('wishlist.toggle', $product)))" :aria-pressed="$store.wishlist.has({{ $product->id }})" aria-label="Save {{ $product->name }} to wishlist"
            class="absolute top-2 right-2 grid size-10 place-items-center rounded-full bg-white/90 text-ink transition-colors hover:text-accent" :class="$store.wishlist.has({{ $product->id }}) && 'text-accent! [&>svg]:fill-current'">
            <x-icon name="heart" />
        </button>
    </div>
    @if ($images->count() > 1)
        <div class="mt-2 flex gap-1" aria-hidden="true">
            @foreach ($images as $index => $image)
                <span class="h-[3px] flex-1 bg-line transition-colors" :class="image === {{ $index }} && 'bg-brand-600!'"></span>
            @endforeach
        </div>
    @endif
    <div class="flex flex-1 flex-col pt-2.5">
        <h3 class="font-sans text-sm leading-snug font-medium sm:text-[15px]"><a href="{{ route('product.show', $product) }}" class="hover:text-brand-600">{{ $product->name }}</a></h3>
        @if ($product->vendor)<p class="mt-0.5 text-xs text-muted">by <a href="{{ route('store.show', $product->vendor) }}" class="hover:text-brand-600 hover:underline">{{ $product->vendor->name }}</a></p>@endif
        <x-price :product="$product" class="mt-1 text-sm sm:text-[15px]" />
        @if ($swatches)
            <ul class="mt-2.5 flex gap-1.5" aria-label="{{ $swatches['attribute']->name }}">
                @foreach ($swatches['values']->take(6) as $value)<li class="size-4 rounded-full border border-black/15" style="background:{{ $value->color_hex ?? '#e5e7eb' }}" title="{{ $value->name }}"><span class="sr-only">{{ $value->name }}</span></li>@endforeach
                @if ($swatches['values']->count() > 6)<li class="text-xs leading-4 text-muted">+{{ $swatches['values']->count() - 6 }}</li>@endif
            </ul>
        @endif
        @if ($choices && $choices['attribute']->type !== 'color')
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($choices['choices'] as $choice)
                    @if (! $choice['in_stock'])
                        <span class="chip border-dashed text-muted/60 line-through hover:border-line hover:text-muted/60" aria-label="{{ $choice['value']->name }}, sold out">{{ $choice['value']->name }}</span>
                    @elseif ($choice['variant_id'])
                        <button type="button" class="chip" @click="$store.cart.add({{ $choice['variant_id'] }})" aria-label="Add {{ $product->name }}, {{ $choice['value']->name }}, to cart">{{ $choice['value']->name }}</button>
                    @else
                        <a class="chip" href="{{ route('product.show', ['product' => $product, $choices['attribute']->slug => $choice['value']->slug]) }}" aria-label="Choose options for {{ $choice['value']->name }}">{{ $choice['value']->name }}</a>
                    @endif
                @endforeach
            </div>
        @elseif ($sizes && ! $isSoldOut && ! $product->isVariable())
            <button type="button" class="chip mt-3 self-start px-3" @click="$store.cart.add({{ $product->variants->first()->id }})" aria-label="Add {{ $product->name }} to cart">Add to cart</button>
        @endif
    </div>
</article>
