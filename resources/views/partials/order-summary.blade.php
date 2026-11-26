<ul class="divide-y divide-line">
    @foreach ($order->items as $item)
        <li class="flex gap-4 py-4">
            <img src="{{ $item->imageUrl() }}" alt="" class="h-24 w-18 bg-lavender object-cover">
            <div class="min-w-0 flex-1">
                <p class="font-medium">{{ $item->product_name }}</p>
                @if ($item->optionLabel())<p class="text-sm text-muted">{{ $item->optionLabel() }}</p>@endif
                @if ($item->vendor_id && $item->relationLoaded('vendor'))<p class="text-sm text-muted">Sold by {{ $item->vendor->name }}</p>@endif
                <p class="text-sm text-muted">{{ money($item->price) }} × {{ $item->quantity }}</p>
            </div>
            <p class="font-semibold">{{ money($item->total) }}</p>
        </li>
    @endforeach
</ul>
<dl class="space-y-2 border-t border-line pt-4">
    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ money($order->subtotal) }}</dd></div>
    @if ($order->discount > 0)<div class="flex justify-between text-success"><dt>Discount ({{ $order->coupon_code }})</dt><dd>−{{ money($order->discount) }}</dd></div>@endif
    <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd>{{ $order->shipping === 0 ? 'Free' : money($order->shipping) }}</dd></div>
    <div class="flex justify-between border-t border-line pt-3 text-lg font-semibold"><dt>Total</dt><dd>{{ money($order->total) }}</dd></div>
</dl>
