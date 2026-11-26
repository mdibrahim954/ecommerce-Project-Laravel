@extends('layouts.shop')

@if ($slides->isNotEmpty())
    @section('og_image', $slides->first()->imageUrl(1200))
    @push('head')<link rel="preload" as="image" href="{{ $slides->first()->imageUrl(1920) }}" @if ($slides->first()->srcset()) imagesrcset="{{ $slides->first()->srcset() }}" imagesizes="100vw" @endif fetchpriority="high">@endpush
@endif

@section('content')
    <h1 class="sr-only">{{ setting('store_name') }}: {{ setting('tagline') }}</h1>
    {{-- Slider --}}
    @if ($slides->isNotEmpty())
        <section class="relative overflow-hidden bg-brand-900" x-data="slider({{ $slides->count() }})" @mouseenter="paused = true" @mouseleave="paused = false" @focusin="paused = true" @touchstart.passive="touchX = $event.touches[0].clientX" @touchend.passive="swipe($event.changedTouches[0].clientX)" aria-roledescription="carousel" aria-label="Featured collections">
            <div class="relative h-[68svh] max-h-[720px] min-h-[320px]">
                @foreach ($slides as $index => $slide)
                    <div class="absolute inset-0 transition-opacity duration-700" :class="current === {{ $index }} ? 'opacity-100' : 'pointer-events-none opacity-0'" @class(['opacity-0' => $index > 0]) :inert="current !== {{ $index }}" aria-roledescription="slide">
                        <img src="{{ $slide->imageUrl(1920) }}" @if ($slide->srcset()) srcset="{{ $slide->srcset() }}" sizes="100vw" @endif alt="{{ $slide->title }}" width="1920" height="800" @if ($index > 0) loading="lazy" decoding="async" @else fetchpriority="high" @endif class="size-full object-cover object-[50%_25%]">
                        <div class="absolute inset-0 bg-brand-900/55"></div>
                        <div class="shell absolute inset-0 flex flex-col items-center justify-center py-14 text-center text-white lg:px-24">
                            <h2 class="max-w-4xl text-[clamp(2rem,6.2vw,4.5rem)] leading-[1.05] text-balance font-extrabold tracking-tight">{{ $slide->title }}</h2>
                            @if ($slide->subtitle)<p class="mt-4 max-w-xl text-base text-balance sm:text-lg">{{ $slide->subtitle }}</p>@endif
                            @if ($slide->link)<a href="{{ $slide->link }}" class="btn mt-6 bg-white text-brand-700 hover:bg-brand-100">{{ $slide->button_text ?: 'Shop now' }}</a>@endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($slides->count() > 1)
                <div class="shell absolute inset-x-0 bottom-5 flex justify-center gap-2">
                    @foreach ($slides as $index => $slide)
                        <button type="button" class="grid h-8 w-12 items-center" @click="current = {{ $index }}" aria-label="Show slide {{ $index + 1 }}" :aria-current="current === {{ $index }}"><span class="h-1 bg-white/45" :class="current === {{ $index }} && 'bg-white!'"></span></button>
                    @endforeach
                </div>
                <button type="button" @click="previous" class="absolute top-1/2 left-4 hidden size-12 -translate-y-1/2 place-items-center rounded-full bg-white/85 text-ink hover:bg-white lg:grid" aria-label="Previous slide"><x-icon name="chevron-left" /></button>
                <button type="button" @click="next" class="absolute top-1/2 right-4 hidden size-12 -translate-y-1/2 place-items-center rounded-full bg-white/85 text-ink hover:bg-white lg:grid" aria-label="Next slide"><x-icon name="chevron-right" /></button>
            @endif
        </section>
    @endif

    {{-- Category circles --}}
    @if ($circles->isNotEmpty())
        <section class="shell flex flex-col gap-6 py-10 lg:flex-row lg:items-center lg:gap-12 lg:py-14" aria-labelledby="whats-new">
            <h2 id="whats-new" class="shrink-0 text-2xl leading-tight font-extrabold sm:text-3xl lg:w-36 lg:text-4xl">What’s new</h2>
            <ul class="no-scrollbar -mx-4 flex snap-x gap-5 overflow-x-auto px-4 sm:mx-0 sm:gap-7 sm:px-0">
                @foreach ($circles as $circle)
                    <li class="w-24 shrink-0 snap-start text-center sm:w-30">
                        <a href="{{ route('category.show', $circle) }}" class="group block">
                            <span class="block aspect-square overflow-hidden rounded-full border-2 border-line p-1 transition-colors group-hover:border-accent"><img src="{{ $circle->imageUrl(240) }}" alt="" loading="lazy" decoding="async" width="120" height="120" class="size-full rounded-full object-cover object-top"></span>
                            <span class="mt-2.5 block text-sm font-medium group-hover:text-brand-600">{{ $circle->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Sale --}}
    @if ($saleProducts->isNotEmpty())
        <section class="shell" aria-labelledby="sale-title">
            <x-section-title id="sale-title">Pre-winter sale</x-section-title>
            <div class="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($saleProducts as $product)<x-product-card :product="$product" />@endforeach
            </div>
            <p class="mt-8 text-center"><a href="{{ route('sale') }}" class="btn btn-outline">View all sale items</a></p>
        </section>
    @endif

    {{-- Promo pair: photos step out of their colored plates --}}
    @if ($promos->isNotEmpty())
        <section class="shell mt-16 grid gap-8 md:grid-cols-2 lg:mt-24 lg:gap-14" aria-label="Collections">
            @foreach ($promos as $index => $promo)
                <a href="{{ $promo->link ?: route('shop') }}" class="group relative grid grid-cols-[1.25fr_1fr] items-end">
                    <span @class(['absolute inset-x-0 bottom-0 h-[78%]', 'bg-brand-100' => $index === 0, 'bg-brand-600' => $index === 1])></span>
                    <span class="relative overflow-hidden rounded-t-full pl-5 sm:pl-8"><img src="{{ $promo->imageUrl(800) }}" @if ($promo->srcset(800)) srcset="{{ $promo->srcset(800) }}" sizes="(min-width: 768px) 28vw, 52vw" @endif alt="{{ $promo->title }}" loading="lazy" decoding="async" width="600" height="800" class="aspect-[3/4] w-full rounded-t-full object-cover object-top"></span>
                    <span @class(['relative p-4 sm:p-6 lg:p-8', 'text-white' => $index === 1])>
                        <span class="block font-display text-xl leading-tight font-extrabold sm:text-2xl lg:text-3xl">{{ $promo->title }}</span>
                        @if ($promo->subtitle)<span class="mt-2 block text-sm">{{ $promo->subtitle }}</span>@endif
                        <span class="mt-4 inline-block border-b-2 pb-0.5 text-sm font-semibold group-hover:border-accent">{{ $promo->button_text ?: 'Shop now' }}</span>
                    </span>
                </a>
            @endforeach
        </section>
    @endif

    {{-- New arrivals --}}
    @if ($tabs !== [])
        <section class="shell mt-16 lg:mt-24" x-data="{ tab: 0 }" aria-labelledby="new-title">
            <x-section-title id="new-title">Just arrived</x-section-title>
            <div class="no-scrollbar mb-7 flex justify-start gap-2 overflow-x-auto sm:justify-center" role="tablist">
                @foreach ($tabs as $index => $tab)
                    <button type="button" role="tab" @click="tab = {{ $index }}" :aria-selected="tab === {{ $index }}" class="min-h-10 shrink-0 rounded-full border border-line px-5 text-sm font-medium" :class="tab === {{ $index }} ? 'border-brand-600! bg-brand-600 text-white' : 'hover:border-brand-600'">{{ $tab['category']->name }}</button>
                @endforeach
            </div>
            @foreach ($tabs as $index => $tab)
                <div role="tabpanel" x-show="tab === {{ $index }}" @if ($index > 0) x-cloak @endif>
                    <div class="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 lg:grid-cols-4">
                        @foreach ($tab['products'] as $product)<x-product-card :product="$product" />@endforeach
                    </div>
                    <p class="mt-8 text-center"><a href="{{ route('category.show', $tab['category']) }}" class="btn btn-outline">View all {{ $tab['category']->name }}</a></p>
                </div>
            @endforeach
        </section>
    @endif

    {{-- Trending --}}
    @if ($trending->isNotEmpty())
        <section class="mt-16 bg-lavender py-14 lg:mt-24" aria-labelledby="trending-title">
            <div class="shell">
                <x-section-title id="trending-title">Trending now</x-section-title>
                <div class="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($trending as $product)<x-product-card :product="$product" />@endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Look gallery --}}
    @if ($looks->isNotEmpty())
        <section class="mt-16 lg:mt-24" aria-labelledby="looks-title">
            <div class="shell"><x-section-title id="looks-title">Wear it like this</x-section-title></div>
            <ul class="no-scrollbar flex snap-x scroll-px-4 gap-4 overflow-x-auto px-4 sm:scroll-px-6 sm:px-6 lg:scroll-px-10 lg:gap-6 lg:px-10">
                @foreach ($looks as $look)
                    <li class="w-[58vw] shrink-0 snap-start sm:w-72">
                        <a href="{{ $look->link ?: route('shop') }}" class="group block">
                            <img src="{{ $look->imageUrl(600) }}" alt="{{ $look->title }}" loading="lazy" decoding="async" width="600" height="800" class="aspect-[3/4] w-full rounded-t-full object-cover">
                            <span class="mt-3 block text-center text-sm text-muted">Wearing our <span class="block font-semibold text-ink group-hover:text-brand-600">{{ $look->title }}</span></span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Promises --}}
    <section class="shell mt-16 lg:mt-20" aria-label="Shopping with us">
        <ul class="grid gap-6 border-y border-line py-8 sm:grid-cols-3">
            <li class="flex items-center gap-4 sm:justify-center"><x-icon name="truck" class="size-8 text-brand-600" /><span><strong class="block font-semibold">Free delivery</strong><span class="text-sm text-muted">On orders over {{ money((int) setting('free_shipping_min')) }}</span></span></li>
            <li class="flex items-center gap-4 sm:justify-center"><x-icon name="refresh" class="size-8 text-brand-600" /><span><strong class="block font-semibold">7-day exchange</strong><span class="text-sm text-muted">Unworn, with tags on</span></span></li>
            <li class="flex items-center gap-4 sm:justify-center"><x-icon name="shield" class="size-8 text-brand-600" /><span><strong class="block font-semibold">Pay on delivery</strong><span class="text-sm text-muted">In all 64 districts</span></span></li>
        </ul>
    </section>
@endsection
