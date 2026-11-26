@extends('layouts.shop')
@section('title', $product->name)
@section('meta_title', $product->meta_title ?: '')
@section('description', $product->meta_description ?: $product->short_description)
@section('og_type', 'product')
@section('og_image', $product->imageUrl(1200))

@php
    $groups = $product->optionGroups();
    $imageIndex = $product->images->pluck('id')->flip();
    $variantData = $product->variants->where('is_active', true)->map(fn ($variant) => [
        'id' => $variant->id,
        'sku' => $variant->sku,
        'options' => (object) $variant->optionMap(),
        'stock' => $variant->availableStock(),
        'counted' => $variant->manage_stock,
        'price' => $variant->currentPrice(),
        'regular' => $variant->regularPrice(),
        'image' => $imageIndex[$variant->product_image_id] ?? null,
        'description' => $variant->description,
        'weight' => $variant->weight,
        'is_default' => $variant->is_default,
    ])->values();
    $groupData = $groups->map(fn ($group) => [
        'id' => $group['attribute']->id,
        'slug' => $group['attribute']->slug,
        'name' => $group['attribute']->name,
        'values' => $group['values']->map->only(['id', 'slug', 'name'])->values(),
    ])->values();
    $wanted = $groups->pluck('attribute.slug')->mapWithKeys(fn ($slug) => [$slug => is_string(request()->query($slug)) ? request()->query($slug) : null])->filter();
    $details = $product->visibleDetails();
    $galleryImages = $product->images->isEmpty()
        ? collect([['thumb' => asset('images/placeholder.svg'), 'large' => asset('images/placeholder.svg'), 'srcset' => null, 'alt' => $product->name]])
        : $product->images->values()->map(fn ($image, $index) => ['thumb' => $image->url(200), 'large' => $image->url(1100), 'srcset' => $image->srcset(), 'alt' => $image->alt ?: $product->name.', '.$product->category->name.', photo '.($index + 1)]);
    $parent = $product->category->parent;
    $shareUrl = urlencode(route('product.show', $product));
@endphp

@push('head')
    <meta property="product:price:amount" content="{{ $product->currentPrice() }}">
    <meta property="product:price:currency" content="BDT">
    <meta property="product:availability" content="{{ $product->isInStock() ? 'in stock' : 'out of stock' }}">
    <link rel="preload" as="image" href="{{ $product->imageUrl(1100) }}" @if ($product->images->first()?->srcset()) imagesrcset="{{ $product->images->first()->srcset() }}" imagesizes="(min-width: 1024px) 44vw, (min-width: 768px) 42vw, 100vw" @endif fetchpriority="high">
@endpush
@push('schema'){{ App\Support\Schema::script(App\Support\Schema::product($product, $rating)) }}@endpush

@section('content')
    <div class="bg-lavender">
        <div class="shell flex items-center justify-between gap-4 py-3.5">
            @include('partials.shop.breadcrumb', ['trail' => ($parent ? [$parent->name => route('category.show', $parent)] : []) + [$product->category->name => route('category.show', $product->category), $product->name => null]])
            <div class="hidden items-center sm:flex">
                @if ($previous)<a href="{{ route('product.show', $previous) }}" class="grid size-9 place-items-center hover:text-brand-600" aria-label="Previous: {{ $previous->name }}"><x-icon name="chevron-left" /></a>@endif
                <a href="{{ route('category.show', $product->category) }}" class="grid size-9 place-items-center hover:text-brand-600" aria-label="Back to {{ $product->category->name }}"><x-icon name="grid" class="size-4" /></a>
                @if ($next)<a href="{{ route('product.show', $next) }}" class="grid size-9 place-items-center hover:text-brand-600" aria-label="Next: {{ $next->name }}"><x-icon name="chevron-right" /></a>@endif
            </div>
        </div>
    </div>

    <div x-data="productPage(@js($variantData), @js($galleryImages->values()), @js($groupData), @js((object) $wanted->all()))" @keydown.escape.window="zoom = false">
        <div class="shell grid grid-cols-1 gap-8 py-8 md:grid-cols-2 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:gap-14">
            {{-- Gallery --}}
            <div class="flex flex-col-reverse gap-3 sm:flex-row md:sticky md:top-24 md:self-start">
                <ul class="no-scrollbar flex gap-3 overflow-x-auto sm:w-16 sm:flex-col lg:w-20">
                    @foreach ($galleryImages as $index => $image)
                        <li class="shrink-0"><button type="button" @click="image = {{ $index }}" class="block w-16 border-2 border-transparent lg:w-20" :class="image === {{ $index }} && 'border-brand-600!'" aria-label="Show photo {{ $index + 1 }}"><img src="{{ $image['thumb'] }}" alt="" width="80" height="107" class="aspect-[3/4] w-full bg-lavender object-cover"></button></li>
                    @endforeach
                </ul>
                <div class="relative flex-1 bg-lavender">
                    @foreach ($galleryImages as $index => $image)
                        <img src="{{ $image['large'] }}" @if ($image['srcset']) srcset="{{ $image['srcset'] }}" sizes="(min-width: 1024px) 44vw, (min-width: 768px) 42vw, 100vw" @endif alt="{{ $image['alt'] }}" width="900" height="1200" x-show="image === {{ $index }}" @if ($index > 0) x-cloak loading="lazy" decoding="async" @else fetchpriority="high" @endif class="aspect-[3/4] w-full object-cover" onerror="this.onerror=null;this.src='{{ asset('images/placeholder.svg') }}'">
                    @endforeach
                    @if ($product->isOnSale())<span class="ribbon absolute top-4 left-0 bg-sale-deep py-1.5 pr-6 pl-3 text-sm font-bold text-white">{{ $product->hasPriceRange() ? "Up to " : "" }}{{ $product->discountPercent() }}% off</span>@endif
                    @if ($galleryImages->count() > 1)
                        <button type="button" @click="move(-1)" class="absolute top-1/2 left-3 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white/85 hover:bg-white" aria-label="Previous photo"><x-icon name="chevron-left" /></button>
                        <button type="button" @click="move(1)" class="absolute top-1/2 right-3 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white/85 hover:bg-white" aria-label="Next photo"><x-icon name="chevron-right" /></button>
                    @endif
                    <button type="button" @click="zoom = true" class="absolute right-3 bottom-3 grid size-11 place-items-center rounded-full bg-white hover:text-brand-600" aria-label="Enlarge photo"><x-icon name="expand" /></button>
                </div>
            </div>

            {{-- Details --}}
            <div>
                <h1 class="text-2xl sm:text-3xl">{{ $product->name }}</h1>
                @if ($product->approvedReviews->isNotEmpty())
                    <a href="#product-tabs" @click="tab = 'reviews'" class="mt-2 inline-flex items-center gap-2 text-sm text-muted hover:text-brand-600"><x-stars :rating="$rating" />{{ $rating }} from {{ $product->approvedReviews->count() }} {{ Str::plural('review', $product->approvedReviews->count()) }}</a>
                @endif
                @if ($product->isVariable())
                    <p class="mt-4 flex flex-wrap items-baseline gap-x-3 text-2xl" aria-live="polite"><span class="font-semibold text-ink" x-text="variant ? money(variant.price) : @js($product->priceLabel())">{{ $product->priceLabel() }}</span><span class="text-[0.75em] text-muted line-through" x-cloak x-show="variant && variant.regular > variant.price" x-text="variant ? money(variant.regular) : ''"></span><span class="text-base font-semibold text-sale-deep" x-cloak x-show="variant && variant.regular > variant.price" x-text="variant ? Math.round((1 - variant.price / variant.regular) * 100) + '% off' : ''"></span></p>
                @else
                    <x-price :product="$product" class="mt-4 text-2xl" />
                @endif
                <p class="mt-1 text-sm text-muted">VAT included</p>
                <p class="mt-4 max-w-prose text-ink/85">{{ $product->short_description }}</p>

                <div id="options" class="scroll-mt-28">@include('partials.shop.product-options')</div>
                <p class="mt-5 max-w-prose text-sm text-ink/85" x-cloak x-show="variant?.description" x-text="variant?.description"></p>

                <div class="mt-7 max-w-md space-y-3" x-intersect:enter="showBar = false">
                    <p class="text-sm text-sale-deep" x-cloak x-show="variant?.counted && stock > 0 && stock <= 5">Only <span x-text="stock"></span> left</p>
                    <p class="text-sm text-sale-deep" x-cloak x-show="! variant" role="status">This combination is not available. Choose another option.</p>
                    <div class="flex flex-wrap gap-3">
                        <div class="inline-flex items-center rounded-md border border-line">
                            <button type="button" class="grid h-12 w-11 place-items-center disabled:opacity-35" @click="step(-1)" :disabled="quantity <= 1" aria-label="One less"><x-icon name="minus" class="size-4" /></button>
                            <span class="min-w-8 text-center font-medium" x-text="quantity" aria-live="polite">1</span>
                            <button type="button" class="grid h-12 w-11 place-items-center disabled:opacity-35" @click="step(1)" :disabled="quantity >= limit" aria-label="One more"><x-icon name="plus" class="size-4" /></button>
                        </div>
                        <button type="button" class="btn btn-primary flex-1 basis-40 px-4 max-[359px]:order-last max-[359px]:basis-full" @click="addToCart" :disabled="stock < 1 || $store.cart.busy"><x-icon name="cart" /><span x-text="! variant ? 'Not available' : stock < 1 ? 'Sold out' : 'Add to cart'">Add to cart</span></button>
                        <button type="button" @click="$store.wishlist.toggle({{ $product->id }}, @js(route('wishlist.toggle', $product)))" :aria-pressed="$store.wishlist.has({{ $product->id }})" class="grid size-12 shrink-0 place-items-center rounded-md border border-line hover:border-accent hover:text-accent" :class="$store.wishlist.has({{ $product->id }}) && 'text-accent [&>svg]:fill-current'" aria-label="Save to wishlist"><x-icon name="heart" /></button>
                    </div>
                    <button type="button" class="btn btn-dark w-full" @click="buyNow" :disabled="stock < 1 || $store.cart.busy">Buy it now</button>
                </div>

                <dl class="mt-7 grid max-w-md grid-cols-[auto_1fr] gap-x-4 gap-y-2 border-t border-line pt-5 text-sm">
                    <dt class="text-muted">SKU</dt><dd x-text="variant?.sku ?? @js($product->sku)">{{ $product->sku }}</dd>
                    <dt class="text-muted">Sold by</dt><dd>@if ($product->vendor)<a href="{{ route('store.show', $product->vendor) }}" class="font-medium text-brand-600 underline underline-offset-2">{{ $product->vendor->name }}</a>@else{{ setting('store_name') }}@endif</dd>
                    <dt class="text-muted">Availability</dt><dd class="font-medium" :class="stock > 0 ? 'text-success' : 'text-sale-deep'" x-text="stock > 0 ? 'In stock' : 'Sold out'"></dd>
                    @if ($product->fabric)<dt class="text-muted">Fabric</dt><dd>{{ $product->fabric }}</dd>@endif
                    <dt class="text-muted" x-cloak x-show="variant?.weight">Weight</dt><dd x-cloak x-show="variant?.weight" x-text="variant?.weight ? (variant.weight >= 1000 ? variant.weight / 1000 + ' kg' : variant.weight + ' g') : ''"></dd>
                    <dt class="text-muted">Share</dt>
                    <dd class="flex gap-4">
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook" class="hover:text-brand-600"><x-icon name="facebook" /></a>
                        <a href="https://wa.me/?text={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp" class="hover:text-brand-600"><x-icon name="whatsapp" /></a>
                        <a href="mailto:?subject={{ rawurlencode($product->name) }}&body={{ $shareUrl }}" aria-label="Share by email" class="hover:text-brand-600"><x-icon name="mail" /></a>
                    </dd>
                </dl>
                <ul class="mt-5 max-w-md space-y-2 text-sm">
                    <li class="flex gap-2.5"><x-icon name="truck" class="text-brand-600" />Dhaka in 1–2 days, elsewhere in 3–5 days</li>
                    <li class="flex gap-2.5"><x-icon name="refresh" class="text-brand-600" />Exchange within 7 days of delivery</li>
                </ul>
            </div>
        </div>

        {{-- Tabs --}}
        <div id="product-tabs" class="scroll-mt-20 bg-lavender py-10" x-intersect:enter="showBar = true">
            <div class="mx-auto max-w-5xl px-4 sm:px-6">
                <div class="no-scrollbar flex gap-1 overflow-x-auto sm:justify-center" role="tablist">
                    @foreach (array_filter(['description' => 'Description', 'details' => $details->isNotEmpty() ? 'Additional information' : null, 'size' => $product->size_chart ? 'Size chart' : null, 'care' => $product->care ? 'Care' : null, 'reviews' => 'Reviews ('.$product->approvedReviews->count().')']) as $key => $label)
                        <button type="button" role="tab" @click="tab = '{{ $key }}'" :aria-selected="tab === '{{ $key }}'" class="min-h-11 shrink-0 rounded-full border border-transparent px-6 text-sm font-medium text-muted hover:text-ink" :class="tab === '{{ $key }}' && 'border-ink! text-ink!'">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="mt-8">
                    <div role="tabpanel" x-show="tab === 'description'" class="prose-shop mx-auto">
                        @foreach (preg_split('/\R{2,}/', (string) $product->description) as $paragraph)<p>{{ $paragraph }}</p>@endforeach
                    </div>
                    @if ($details->isNotEmpty())
                        <div role="tabpanel" x-show="tab === 'details'" x-cloak><table class="w-full border border-line bg-white text-sm">@foreach ($details as $name => $values)<tr class="border-b border-line last:border-0"><th class="w-1/3 bg-brand-50 px-4 py-3 text-left font-semibold">{{ $name }}</th><td class="px-4 py-3">{{ $values }}</td></tr>@endforeach</table></div>
                    @endif
                    @if ($product->size_chart)
                        <div role="tabpanel" x-show="tab === 'size'" x-cloak class="overflow-x-auto">
                            <table class="w-full min-w-md border border-line bg-white text-center text-sm">
                                @foreach ($product->size_chart as $rowIndex => $row)
                                    <tr @class(['bg-brand-100 font-semibold' => $rowIndex === 0])>@foreach ($row as $cellIndex => $cell)@if ($rowIndex === 0 || $cellIndex === 0)<th class="border border-line px-4 py-3 font-semibold">{{ $cell }}</th>@else<td class="border border-line px-4 py-3">{{ $cell }}</td>@endif @endforeach</tr>
                                @endforeach
                            </table>
                            <p class="mt-3 text-sm text-muted">All sizes are in inches. Allow half an inch either way.</p>
                        </div>
                    @endif
                    @if ($product->care)
                        <div role="tabpanel" x-show="tab === 'care'" x-cloak class="prose-shop mx-auto"><ul>@foreach (preg_split('/\R/', $product->care) as $line)<li>{{ $line }}</li>@endforeach</ul></div>
                    @endif
                    <div role="tabpanel" x-show="tab === 'reviews'" x-cloak class="grid gap-10 lg:grid-cols-[1.4fr_1fr]">
                        <div>
                            @forelse ($product->approvedReviews->sortByDesc('id') as $review)
                                <article class="border-b border-line py-5 first:pt-0">
                                    <div class="flex items-center justify-between gap-4"><p class="font-semibold">{{ $review->user->name }}</p><x-stars :rating="$review->rating" /></div>
                                    <p class="mt-2">{{ $review->body }}</p>
                                    <p class="mt-1.5 text-sm text-muted">{{ $review->created_at->format('j M Y') }}</p>
                                </article>
                            @empty
                                <p class="text-muted">No reviews yet. Be the first once your order arrives.</p>
                            @endforelse
                        </div>
                        <div class="self-start bg-white p-6">
                            <h2 class="text-lg">Write a review</h2>
                            @auth
                                <form method="POST" action="{{ route('reviews.store', $product) }}" class="mt-4 space-y-4" x-data="{ rating: {{ (int) old('rating', $ownReview?->rating ?? 5) }} }">
                                    @csrf
                                    <fieldset>
                                        <legend class="field-label">Rating</legend>
                                        <div class="flex gap-1">
                                            @for ($star = 1; $star <= 5; $star++)
                                                <label class="cursor-pointer text-amber-500 has-focus-visible:outline-2"><input type="radio" name="rating" value="{{ $star }}" x-model.number="rating" class="sr-only"><span class="sr-only">{{ $star }} stars</span><x-icon name="star" class="size-7" ::class="rating >= {{ $star }} && 'fill-current'" /></label>
                                            @endfor
                                        </div>
                                    </fieldset>
                                    <x-field name="body" label="Your review" type="textarea" required :value="$ownReview?->body" maxlength="1000" />
                                    <button class="btn btn-primary w-full">Send review</button>
                                </form>
                            @else
                                <p class="mt-2 text-sm text-muted">Sign in to review products you have bought.</p>
                                <a href="{{ route('login') }}" class="btn btn-outline mt-4 w-full">Sign in</a>
                            @endauth
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Sticky bar --}}
        <div x-cloak x-show="showBar" x-effect="$store.ui.bar = showBar" x-transition.opacity class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-35 border-t border-line bg-white lg:bottom-0">
            <div class="shell flex items-center gap-4 py-3 lg:justify-center">
                <img src="{{ $product->imageUrl(160) }}" alt="" class="hidden size-12 rounded-full object-cover object-top sm:block">
                <div class="hidden min-w-0 sm:block"><p class="truncate font-medium">{{ $product->name }}</p><p class="text-sm text-muted" x-text="variant ? money(variant.price) : @js($product->priceLabel())"></p></div>
                <p class="min-w-0 flex-1 truncate text-sm lg:max-w-72 lg:flex-none"><span x-text="chosenLabel"></span>@if ($groups->isNotEmpty()) <a href="#options" class="ml-1 text-brand-600 underline">Change</a>@endif</p>
                <button type="button" class="btn btn-primary min-h-11 py-2" @click="addToCart" :disabled="stock < 1 || $store.cart.busy">Add to cart</button>
            </div>
        </div>

        {{-- Zoom --}}
        <div x-cloak x-show="zoom" x-trap.noscroll="zoom" class="fixed inset-0 z-70 grid place-items-center bg-ink/92 p-4" role="dialog" aria-modal="true" aria-label="Enlarged photo" @click.self="zoom = false">
            <img :src="zoom ? images[image].large : ''" alt="{{ $product->name }}" class="max-h-full max-w-full object-contain">
            <button type="button" @click="zoom = false" class="absolute top-4 right-4 grid size-12 place-items-center rounded-full bg-white" aria-label="Close"><x-icon name="close" /></button>
        </div>
    </div>

    @if ($related->isNotEmpty())
        <section class="shell mt-16" aria-labelledby="related-title">
            <x-section-title id="related-title">You may also like</x-section-title>
            <div class="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 md:grid-cols-3 lg:grid-cols-4">@foreach ($related as $item)<x-product-card :product="$item" />@endforeach</div>
        </section>
    @endif

    @if ($errors->has('body') || $errors->has('rating'))
        <div x-init="$store.toast.show(@js($errors->first('body') ?: $errors->first('rating')), 'error')"></div>
    @endif
@endsection
