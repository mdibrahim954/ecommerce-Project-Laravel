@extends('layouts.shop')
@section('title', 'Stores')
@section('description', 'Shop from independent sellers on '.setting('store_name').', with one cart and cash on delivery across Bangladesh.')

@section('content')
    <div class="shell py-8">
        @include('partials.shop.breadcrumb', ['trail' => ['Stores' => null]])
        <h1 class="mt-4 text-2xl sm:text-3xl">Stores</h1>
        @if ($vendors->isEmpty())
            <div class="mt-6 grid place-items-center gap-4 bg-lavender px-6 py-20 text-center"><x-icon name="home" class="size-10 text-brand-400" /><p>No stores are open yet.</p><a href="{{ route('sell') }}" class="btn btn-primary">Open the first one</a></div>
        @else
            <ul class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach ($vendors as $vendor)<li><a href="{{ route('store.show', $vendor) }}" class="group block h-full overflow-hidden border border-line hover:border-brand-400"><span class="block h-28 bg-brand-100">@if ($vendor->bannerUrl())<img src="{{ $vendor->bannerUrl(800) }}" alt="" loading="lazy" class="size-full object-cover">@endif</span><span class="flex items-end gap-4 px-5 pb-5"><span class="-mt-8 grid size-16 shrink-0 place-items-center overflow-hidden rounded-full border-4 border-white bg-brand-600 font-bold text-white">@if ($vendor->logoUrl())<img src="{{ $vendor->logoUrl() }}" alt="" class="size-full object-cover">@else{{ $vendor->initials() }}@endif</span><span class="min-w-0 pt-3"><span class="block truncate font-semibold group-hover:text-brand-600">{{ $vendor->name }}</span><span class="text-sm text-muted">{{ $vendor->products_count }} {{ Str::plural('product', $vendor->products_count) }}, {{ $vendor->district }}</span></span></span></a></li>@endforeach</ul>
            <div class="mt-10">{{ $vendors->links('partials.pagination') }}</div>
        @endif
    </div>
@endsection
