@extends('layouts.shop')
@section('title', 'Track order')
@section('description', 'See where your '.setting('store_name').' order is with your order number and mobile number.')

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        <h1 class="text-3xl">Track order</h1>
        <p class="mt-2 text-muted">Enter your order number and the mobile number you used at checkout.</p>
        <form method="POST" action="{{ route('track.show') }}" class="mt-6 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-start">
            @csrf
            <x-field name="number" label="Order number" required placeholder="NS261124ABCDE" :value="$order?->number" />
            <x-field name="phone" label="Mobile number" type="tel" required placeholder="01712345678" />
            <button class="btn btn-primary sm:mt-[26px]">Track</button>
        </form>
        @if ($order)
            <section class="mt-10 space-y-8 border border-line p-5 sm:p-7" aria-label="Order {{ $order->number }}">
                <div><h2 class="text-xl">{{ $order->number }}</h2><p class="text-sm text-muted">Placed {{ $order->created_at->format('j M Y, g:i a') }}</p></div>
                @include('partials.order-steps')
                @include('partials.order-summary')
            </section>
        @endif
    </div>
@endsection
