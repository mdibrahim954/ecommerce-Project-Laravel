@extends('layouts.account')
@section('title', 'Overview')

@section('account')
    <dl class="grid gap-px border border-line bg-line sm:grid-cols-3">
        @foreach ([['Orders', $orderCount, route('account.orders')], ['On the way', $openCount, route('account.orders')], ['Wishlist', $wishlistCount, route('account.wishlist')]] as [$label, $value, $url])
            <a href="{{ $url }}" class="bg-white p-5 hover:bg-lavender"><dt class="text-sm text-muted">{{ $label }}</dt><dd class="mt-1 font-display text-3xl font-bold">{{ $value }}</dd></a>
        @endforeach
    </dl>
    <h2 class="mt-10 mb-4 text-lg">Recent orders</h2>
    @include('account.order-list')
    @if ($address)
        <h2 class="mt-10 mb-3 text-lg">Delivery address</h2>
        <p>{{ $address->name }}, {{ $address->phone }}<br>{{ $address->address }}, {{ $address->area }}, {{ $address->district }}</p>
        <a href="{{ route('account.addresses.edit', $address) }}" class="mt-2 inline-block text-sm text-brand-600 underline">Edit address</a>
    @endif
@endsection
