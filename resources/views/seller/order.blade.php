@extends('layouts.admin')
@section('title', 'Order '.$vendorOrder->number)
@section('back', route('vendor.orders.index'))

@section('content')
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <section class="card overflow-hidden" aria-label="Items">
            <div class="flex items-center gap-3 p-5 sm:px-6"><h2 class="card-title">Items to send</h2><x-badge :tone="$vendorOrder->status->tone()">{{ $vendorOrder->status->label() }}</x-badge></div>
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Product</th><th>SKU</th><th>Price</th><th>Quantity</th><th>Total</th></tr></thead><tbody>@foreach ($vendorOrder->items as $item)<tr><td><span class="flex items-center gap-3"><img src="{{ $item->imageUrl(120) }}" alt="" class="size-12 rounded-md object-cover object-top"><span><span class="block font-medium text-gray-800 dark:text-white/90">{{ $item->product_name }}</span><span class="text-xs text-gray-500">{{ $item->optionLabel() }}</span></span></span></td><td class="text-xs">{{ $item->sku }}</td><td>{{ money($item->price) }}</td><td>{{ $item->quantity }}</td><td>{{ money($item->total) }}</td></tr>@endforeach</tbody></table></div>
            <dl class="ml-auto max-w-xs space-y-2 p-5 sm:px-6"><div class="flex justify-between"><dt>Items total</dt><dd>{{ money($vendorOrder->subtotal) }}</dd></div><div class="flex justify-between"><dt>Commission</dt><dd>−{{ money($vendorOrder->commission) }}</dd></div><div class="flex justify-between border-t border-gray-200 pt-2 text-lg font-semibold text-gray-800 dark:border-gray-800 dark:text-white/90"><dt>You earn</dt><dd>{{ money($vendorOrder->earning) }}</dd></div></dl>
        </section>
        <div class="space-y-6">
            @if ($vendorOrder->canBeUpdatedByVendor())
                <form method="POST" action="{{ route('vendor.orders.update', $vendorOrder) }}" class="card space-y-4 p-5 sm:p-6">
                    @csrf @method('PATCH')
                    <h2 class="card-title">Update</h2>
                    <div><label for="status" class="field-label">Status</label><select id="status" name="status" class="field"><option value="processing" @selected($vendorOrder->status->value !== 'processing')>Preparing</option><option value="shipped" @selected($vendorOrder->status->value === 'processing')>Shipped</option></select></div>
                    <x-field name="courier" label="Courier" :value="$vendorOrder->courier" maxlength="60" placeholder="Pathao, Steadfast" />
                    <x-field name="tracking_number" label="Tracking number" :value="$vendorOrder->tracking_number" maxlength="60" />
                    <button class="btn btn-primary w-full">Update order</button>
                </form>
            @elseif ($vendorOrder->tracking_number)<p class="card p-5">Sent with {{ $vendorOrder->courier }} {{ $vendorOrder->tracking_number }}</p>@endif
            <section class="card p-5 sm:p-6" aria-label="Deliver to"><h2 class="card-title">Deliver to</h2><p class="mt-3">{{ $vendorOrder->order->customer_name }}<br>{{ $vendorOrder->order->phone }}<br>{{ $vendorOrder->order->address }}, {{ $vendorOrder->order->area }}, {{ $vendorOrder->order->district }}</p>@if ($vendorOrder->order->note)<p class="mt-3"><span class="block text-xs text-gray-500">Customer note</span>{{ $vendorOrder->order->note }}</p>@endif<p class="mt-3 text-xs text-gray-500">{{ $vendorOrder->settled_at ? 'Paid into your balance on '.$vendorOrder->settled_at->format('j M Y').'.' : 'Your earning is added to your balance once the order is delivered.' }}</p></section>
        </div>
    </div>
@endsection
