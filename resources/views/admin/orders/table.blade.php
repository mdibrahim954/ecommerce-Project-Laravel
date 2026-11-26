<table class="table">
    <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th></tr></thead>
    <tbody>
        @foreach ($orders as $order)
            <tr class="hover:bg-gray-50 dark:hover:bg-white/3">
                <td><a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-300">{{ $order->number }}</a><span class="block text-xs whitespace-nowrap text-gray-500">{{ $order->created_at->format('j M Y, g:i a') }}</span></td>
                <td><span class="block text-gray-800 dark:text-white/90">{{ $order->customer_name }}</span><span class="text-xs text-gray-500">{{ $order->phone }}</span></td>
                <td>{{ $order->items_count }}</td>
                <td class="font-medium">{{ money($order->total) }}</td>
                <td><span class="block text-xs whitespace-nowrap">{{ $order->payment_method->label() }}</span><x-badge :tone="$order->payment_status->tone()">{{ $order->payment_status->label() }}</x-badge></td>
                <td><x-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-badge></td>
            </tr>
        @endforeach
    </tbody>
</table>
