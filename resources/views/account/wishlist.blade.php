@extends('layouts.account')
@section('title', 'Wishlist')

@section('account')
    @if ($products->isEmpty())
        <div class="grid place-items-center gap-4 bg-lavender px-6 py-16 text-center"><x-icon name="heart" class="size-10 text-brand-400" /><p>Tap the heart on any product to keep it here.</p><a href="{{ route('shop') }}" class="btn btn-primary">Browse products</a></div>
    @else
        <div class="grid grid-cols-2 gap-x-3 gap-y-8 sm:gap-x-5 xl:grid-cols-3">@foreach ($products as $product)<x-product-card :product="$product" sizes />@endforeach</div>
        <div class="mt-10">{{ $products->links('partials.pagination') }}</div>
    @endif
@endsection
