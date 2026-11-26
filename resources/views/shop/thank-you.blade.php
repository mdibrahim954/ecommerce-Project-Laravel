@extends('layouts.shop')
@section('robots', 'noindex, nofollow')
@section('title', 'Order placed')

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        <span class="grid size-14 place-items-center rounded-full bg-success text-white"><x-icon name="check" class="size-8" /></span>
        <h1 class="mt-5 text-3xl">Thank you, {{ $order->customer_name }}</h1>
        <p class="mt-2 text-muted">Your order <strong class="text-ink">{{ $order->number }}</strong> is placed. We will call {{ $order->phone }} to confirm it.</p>
        <div class="mt-8 border border-line p-5 sm:p-7">
            @include('partials.order-summary')
        </div>
        <dl class="mt-6 grid gap-6 bg-lavender p-5 text-sm sm:grid-cols-2 sm:p-7">
            <div><dt class="text-muted">Deliver to</dt><dd class="mt-1">{{ $order->address }}, {{ $order->area }}, {{ $order->district }}</dd></div>
            <div><dt class="text-muted">Payment</dt><dd class="mt-1">{{ $order->payment_method->label() }}@if ($order->transaction_id), {{ $order->transaction_id }}@endif</dd></div>
        </dl>
        <div class="mt-8 flex flex-wrap gap-3">
            @auth<a href="{{ route('account.orders.show', $order) }}" class="btn btn-primary">View order</a>@else<a href="{{ route('track') }}" class="btn btn-primary">Track order</a>@endauth
            <a href="{{ route('shop') }}" class="btn btn-outline">Continue shopping</a>
        </div>
    </div>
@endsection
