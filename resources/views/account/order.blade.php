@extends('layouts.account')
@section('title', $order->number)

@section('actions')
    @if ($order->canBeCancelledByCustomer())
        <div x-data="{ asking: false }" class="flex flex-wrap items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline" x-show="! asking" @click="asking = true">Cancel order</button>
            <form method="POST" action="{{ route('account.orders.cancel', $order) }}" x-show="asking" x-cloak class="flex flex-wrap items-center gap-2">@csrf<span class="text-sm">This cannot be undone.</span><button class="btn btn-sm bg-sale-deep text-white hover:bg-red-700">Cancel this order</button><button type="button" class="btn btn-sm btn-outline" @click="asking = false">Keep order</button></form>
        </div>
    @endif
@endsection

@section('account')
    @error('order')<p class="mb-5 border-l-4 border-sale bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
    <p class="-mt-4 mb-8 text-sm text-muted">Placed {{ $order->created_at->format('j M Y, g:i a') }}</p>
    @include('partials.order-steps')
    <div class="mt-8 grid gap-8 xl:grid-cols-[1fr_300px]">
        <div class="border border-line p-5">@include('partials.order-summary')</div>
        <div class="space-y-6 self-start bg-lavender p-5 text-sm">
            <div><h2 class="text-base">Deliver to</h2><p class="mt-1">{{ $order->customer_name }}<br>{{ $order->phone }}<br>{{ $order->address }}, {{ $order->area }}, {{ $order->district }}</p></div>
            <div><h2 class="text-base">Payment</h2><p class="mt-1 flex items-center gap-2">{{ $order->payment_method->label() }} <x-badge :tone="$order->payment_status->tone()">{{ $order->payment_status->label() }}</x-badge></p></div>
            @if ($order->vendorOrders->whereNotNull('tracking_number')->isNotEmpty())<div><h2 class="text-base">Tracking</h2><ul class="mt-1 space-y-1">@foreach ($order->vendorOrders->whereNotNull('tracking_number') as $part)<li>{{ $part->vendor->name }}: {{ $part->courier }} {{ $part->tracking_number }}</li>@endforeach</ul></div>@endif
            <div><h2 class="text-base">Updates</h2><ul class="mt-1 space-y-2">@foreach ($order->histories as $history)<li><span class="font-medium">{{ $history->status->label() }}</span> <span class="text-muted">{{ $history->created_at->format('j M, g:i a') }}</span></li>@endforeach</ul></div>
        </div>
    </div>
@endsection
