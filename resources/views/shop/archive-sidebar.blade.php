@extends('layouts.shop')
@include('partials.shop.archive-seo')

@section('content')
    <div class="shell pt-6">
        @include('partials.shop.breadcrumb', ['trail' => array_filter([
            $category?->parent?->name => $category?->parent ? route('category.show', $category->parent) : null,
        ], fn ($url) => $url !== null) + [$title => null]])

        @isset($vendor)@include('partials.shop.store-header')@endisset

        <div class="mt-4 flex flex-wrap items-end justify-between gap-x-6 gap-y-2">
            <{{ isset($vendor) ? "h2" : "h1" }} class="text-2xl sm:text-3xl">@if (isset($vendor) && $filters["q"] === "")Products@elseif ($filters['q'] !== '')Results for “{{ $filters['q'] }}”@else{{ $title }}@endif</{{ isset($vendor) ? "h2" : "h1" }}>
            <p class="text-sm text-muted">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
        </div>
        @if ($category?->description)<p class="mt-2 max-w-2xl text-muted">{{ $category->description }}</p>@endif

        <div class="mt-6 grid grid-cols-1 gap-8 lg:grid-cols-[230px_minmax(0,1fr)] lg:gap-8 xl:grid-cols-[250px_minmax(0,1fr)] xl:gap-10">
            <button type="button" class="btn btn-sm btn-outline lg:hidden" @click="$store.ui.filters = true"><x-icon name="filter" />Filter and sort</button>

            <aside :class="$store.ui.filters ? 'fixed inset-0 z-60 overflow-y-auto bg-white p-5' : 'hidden lg:block'" class="hidden lg:block" aria-label="Filters" @keydown.escape.window="$store.ui.filters = false">
                <div class="mb-4 flex items-center justify-between lg:hidden"><h2 class="text-lg">Filter and sort</h2><button type="button" class="grid size-11 place-items-center" @click="$store.ui.filters = false" aria-label="Close filters"><x-icon name="close" /></button></div>
                @include('partials.shop.filter-form')
            </aside>

            <div>
                @include('partials.shop.active-filters')
                @if ($products->isEmpty())
                    @include('partials.shop.no-products')
                @else
                    <div class="grid grid-cols-2 gap-x-3 gap-y-9 sm:gap-x-5 md:grid-cols-3">
                        @foreach ($products as $product)<x-product-card :product="$product" sizes :eager="$loop->index < 3" />@endforeach
                    </div>
                    <div class="mt-12">{{ $products->links('partials.pagination') }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
