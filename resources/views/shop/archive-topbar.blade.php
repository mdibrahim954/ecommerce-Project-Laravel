@extends('layouts.shop')
@include('partials.shop.archive-seo')

@section('content')
    <div class="border-b border-line">
        <div class="shell flex flex-wrap items-center gap-x-8 gap-y-2 py-3">
            @include('partials.shop.breadcrumb', ['trail' => array_filter([
                $category?->parent?->name => $category?->parent ? route('category.show', $category->parent) : null,
            ], fn ($url) => $url !== null) + [$title => null]])

            <form method="GET" class="-mx-2 flex flex-1 flex-wrap items-center gap-x-1 max-lg:order-last max-lg:basis-full sm:gap-x-2 lg:justify-center" x-data="{ open: null }" @click.outside="open = null" @keydown.escape="open = null" @change="$el.requestSubmit()">
                @php
                    $menus = [];
                    if ($facets['types']->count() > 1) { $menus['type'] = ['Type', count($filters['types'])]; }
                    foreach ($facets['attributes'] as $facet) { $menus['attr-'.$facet['attribute']->slug] = [$facet['attribute']->name, count($filters['attributes'][$facet['attribute']->slug] ?? [])]; }
                    $menus['price'] = ['Price', (int) ($filters['min'] !== null || $filters['max'] !== null)];
                    $menus['sort'] = ['Sort by', 0];
                @endphp
                @foreach ($menus as $key => [$label, $count])
                    <div class="relative">
                        <button type="button" class="flex min-h-10 items-center gap-1.5 px-2 text-sm font-medium hover:text-brand-600 sm:px-3" @click="open = open === '{{ $key }}' ? null : '{{ $key }}'" :aria-expanded="open === '{{ $key }}'">{{ $label }}@if ($count > 0)<span class="grid size-5 place-items-center rounded-full bg-brand-600 text-[11px] text-white">{{ $count }}</span>@endif<x-icon name="chevron-down" class="size-4" /></button>
                        <div x-show="open === '{{ $key }}'" x-cloak x-transition.opacity.duration.150ms class="absolute top-full left-0 z-30 max-h-80 w-60 max-w-[calc(100vw-2rem)] overflow-y-auto max-sm:fixed max-sm:inset-x-4 max-sm:top-auto max-sm:bottom-20 max-sm:w-auto border border-line bg-white p-4 shadow-xl shadow-brand-900/8">
                            @if (str_starts_with($key, 'attr-'))
                                @php($facet = $facets['attributes']->first(fn ($facet) => 'attr-'.$facet['attribute']->slug === $key))
                                @foreach ($facet['values'] as $value)<label class="flex min-h-9 items-center gap-2.5 text-sm"><input type="checkbox" name="attr[{{ $facet['attribute']->slug }}][]" value="{{ $value->slug }}" @checked(in_array($value->slug, $filters['attributes'][$facet['attribute']->slug] ?? [], true)) class="check">@if ($facet['attribute']->type === 'color' && $value->color_hex)<span class="size-4 shrink-0 rounded-full border border-line" style="background:{{ $value->color_hex }}"></span>@endif{{ $value->name }} <span class="text-muted">({{ $value->total }})</span></label>@endforeach
                            @endif
                            @switch($key)
                                @case('type')
                                    @foreach ($facets['types'] as $type)<label class="flex min-h-9 items-center gap-2.5 text-sm"><input type="checkbox" name="type[]" value="{{ $type->slug }}" @checked(in_array($type->slug, $filters['types'], true)) class="check">{{ $type->name }} <span class="text-muted">({{ $type->products_count }})</span></label>@endforeach
                                    @break
                                @case('price')
                                    <label class="field-label" for="top-min">From</label><input id="top-min" type="number" name="min" min="0" value="{{ $filters['min'] }}" placeholder="৳{{ $facets['min'] }}" class="field mb-3 min-h-10">
                                    <label class="field-label" for="top-max">To</label><input id="top-max" type="number" name="max" min="0" value="{{ $filters['max'] }}" placeholder="৳{{ $facets['max'] }}" class="field min-h-10">
                                    @break
                                @case('sort')
                                    @foreach (App\Services\ProductCatalog::SORTS as $value => $sortLabel)<label class="flex min-h-9 items-center gap-2.5 text-sm"><input type="radio" name="sort" value="{{ $value }}" @checked($filters['sort'] === $value) class="check">{{ $sortLabel }}</label>@endforeach
                                    @break
                            @endswitch
                        </div>
                    </div>
                @endforeach
                <noscript><button class="btn btn-sm btn-primary">Apply</button></noscript>
            </form>
            <p class="ml-auto text-sm text-muted">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
        </div>
    </div>

    <div class="shell pt-6">
        <h1 class="mb-4 text-2xl sm:text-3xl">{{ $title }}</h1>
        @if ($category?->description)<p class="mb-6 max-w-2xl text-muted">{{ $category->description }}</p>@endif
        @if ($category && $category->children->where('is_active', true)->isNotEmpty())
            <ul class="no-scrollbar mb-6 flex gap-2 overflow-x-auto">
                @foreach ($category->children->where('is_active', true) as $child)
                    <li><a href="{{ route('category.show', $child) }}" class="inline-flex min-h-10 items-center rounded-full border border-line px-5 text-sm font-medium whitespace-nowrap hover:border-brand-600 hover:text-brand-600">{{ $child->name }}</a></li>
                @endforeach
            </ul>
        @endif
        @include('partials.shop.active-filters')
        @if ($products->isEmpty())
            @include('partials.shop.no-products')
        @else
            <div class="grid grid-cols-2 gap-x-2 gap-y-8 md:grid-cols-3 lg:grid-cols-4">
                @foreach ($products as $product)<x-product-card :product="$product" :eager="$loop->index < 4" />@endforeach
            </div>
            <div class="mt-12">{{ $products->links('partials.pagination') }}</div>
        @endif
    </div>
@endsection
