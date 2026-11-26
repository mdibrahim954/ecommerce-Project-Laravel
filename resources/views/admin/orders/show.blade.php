@extends('layouts.admin')
@section('title', 'Order '.$order->number)
@section('back', route('admin.orders.index'))
@section('actions')<a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" class="btn btn-outline"><x-icon name="print" />Invoice</a>@endsection

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="space-y-6">
            <section class="card overflow-hidden" aria-label="Items">
                <div class="flex flex-wrap items-center gap-3 p-5 sm:px-6"><h2 class="card-title">Items</h2><x-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-badge><x-badge :tone="$order->payment_status->tone()">{{ $order->payment_status->label() }}</x-badge><span class="ml-auto text-gray-500">{{ $order->created_at->format('j M Y, g:i a') }}</span></div>
                <div class="overflow-x-auto"><table class="table">
                    <thead><tr><th>Product</th><th>SKU</th><th>Price</th><th>Quantity</th><th class="text-right!">Total</th></tr></thead>
                    <tbody>@foreach ($order->items as $item)<tr><td><span class="flex items-center gap-3"><img src="{{ $item->imageUrl(120) }}" alt="" class="size-12 rounded-md object-cover object-top"><span>@if ($item->product && auth()->user()->can('products'))<a href="{{ route('admin.products.edit', $item->product) }}" class="font-medium text-gray-800 hover:text-brand-600 dark:text-white/90">{{ $item->product_name }}</a>@else<span class="font-medium">{{ $item->product_name }}</span>@endif<span class="block text-xs text-gray-500">{{ $item->optionLabel() }}@if ($item->vendor) <span class="text-brand-600 dark:text-brand-300">{{ $item->optionLabel() ? ', ' : '' }}sold by {{ $item->vendor->name }}</span>@endif</span></span></span></td><td class="text-xs">{{ $item->sku }}</td><td>{{ money($item->price) }}</td><td>{{ $item->quantity }}</td><td class="text-right font-medium">{{ money($item->total) }}</td></tr>@endforeach</tbody>
                </table></div>
                <dl class="ml-auto max-w-xs space-y-2 p-5 sm:px-6">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
                    @if ($order->discount > 0)<div class="flex justify-between"><dt>Discount ({{ $order->coupon_code }})</dt><dd>−{{ money($order->discount) }}</dd></div>@endif
                    <div class="flex justify-between"><dt>Delivery</dt><dd>{{ $order->shipping === 0 ? 'Free' : money($order->shipping) }}</dd></div>
                    <div class="flex justify-between border-t border-gray-200 pt-2 text-lg font-semibold text-gray-800 dark:border-gray-800 dark:text-white/90"><dt>Total</dt><dd>{{ money($order->total) }}</dd></div>
                </dl>
            </section>
            @if ($order->vendorOrders->isNotEmpty())
                <section class="card overflow-hidden" aria-label="Sellers"><h2 class="card-title p-5 sm:px-6">Sellers in this order</h2><div class="overflow-x-auto"><table class="table">
                    <thead><tr><th>Seller</th><th>Items total</th><th>Commission</th><th>Seller earns</th><th>Tracking</th><th>Status</th></tr></thead>
                    <tbody>@foreach ($order->vendorOrders as $part)<tr><td>@can('vendors')<a href="{{ route('admin.vendors.show', $part->vendor) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-300">{{ $part->vendor->name }}</a>@else{{ $part->vendor->name }}@endcan<span class="block text-xs text-gray-500">{{ $part->number }}</span></td><td>{{ money($part->subtotal) }}</td><td>{{ money($part->commission) }}</td><td class="font-medium">{{ money($part->earning) }}</td><td>{{ trim($part->courier.' '.$part->tracking_number) ?: '–' }}</td><td><x-badge :tone="$part->status->tone()">{{ $part->status->label() }}</x-badge></td></tr>@endforeach</tbody>
                </table></div></section>
            @endif
            <section class="card p-5 sm:p-6" aria-label="History">
                <h2 class="card-title">History</h2>
                <ol class="mt-4 space-y-4 border-l-2 border-gray-200 pl-5 dark:border-gray-800">
                    @foreach ($order->histories as $history)<li class="relative"><span class="absolute top-1.5 -left-[27px] size-3 rounded-full bg-brand-600"></span><p class="font-medium text-gray-800 dark:text-white/90">{{ $history->status->label() }}</p>@if ($history->note)<p>{{ $history->note }}</p>@endif<p class="text-xs text-gray-500">{{ $history->created_at->format('j M Y, g:i a') }}@if ($history->user), {{ $history->user->name }}@endif</p></li>@endforeach
                </ol>
            </section>
        </div>
        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="card space-y-4 p-5 sm:p-6">
                @csrf @method('PATCH')
                <h2 class="card-title">Update order</h2>
                <div><label for="status" class="field-label">Status</label><select id="status" name="status" class="field">@foreach (App\Enums\OrderStatus::cases() as $case)<option value="{{ $case->value }}" @selected(old('status', $order->status->value) === $case->value)>{{ $case->label() }}</option>@endforeach</select><p class="mt-1.5 text-xs text-gray-500">Cancelled and returned orders go back into stock. Delivered cash orders are marked paid.</p></div>
                <div><label for="payment_status" class="field-label">Payment</label><select id="payment_status" name="payment_status" class="field">@foreach (App\Enums\PaymentStatus::cases() as $case)<option value="{{ $case->value }}" @selected(old('payment_status', $order->payment_status->value) === $case->value)>{{ $case->label() }}</option>@endforeach</select></div>
                <x-field name="note" label="Note" maxlength="255" hint="Shown in the history with the new status." />
                <button class="btn btn-primary w-full">Update order</button>
            </form>
            <section class="card space-y-4 p-5 sm:p-6" aria-label="Customer">
                <h2 class="card-title">Customer</h2>
                <p><span class="block font-medium text-gray-800 dark:text-white/90">@if ($order->user && ! $order->user->isStaff() && auth()->user()->can('users'))<a href="{{ route('admin.customers.show', $order->user) }}" class="hover:text-brand-600">{{ $order->customer_name }}</a>@else{{ $order->customer_name }}@endif</span><a href="tel:{{ $order->phone }}" class="hover:text-brand-600">{{ $order->phone }}</a>@if ($order->email)<br>{{ $order->email }}@endif</p>
                <p><span class="block text-xs text-gray-500">Deliver to</span>{{ $order->address }}, {{ $order->area }}, {{ $order->district }}</p>
                <p><span class="block text-xs text-gray-500">Payment method</span>{{ $order->payment_method->label() }}@if ($order->transaction_id)<br>Transaction {{ $order->transaction_id }}@endif</p>
                @if ($order->note)<p><span class="block text-xs text-gray-500">Customer note</span>{{ $order->note }}</p>@endif
            </section>
        </div>
    </div>
@endsection
