@if ($orders->isEmpty())
    <x-admin.empty icon="cart">Orders for your products will show here.</x-admin.empty>
@else
    <div class="overflow-x-auto"><table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>You earn</th><th>Status</th></tr></thead><tbody>@foreach ($orders as $part)<tr class="hover:bg-gray-50 dark:hover:bg-white/3"><td><a href="{{ route('vendor.orders.show', $part) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-300">{{ $part->number }}</a><span class="block text-xs text-gray-500">{{ $part->created_at->format('j M Y, g:i a') }}</span></td><td>{{ $part->order->customer_name }}<span class="block text-xs text-gray-500">{{ $part->order->district }}</span></td><td>{{ money($part->subtotal) }}</td><td class="font-medium">{{ money($part->earning) }}</td><td><x-badge :tone="$part->status->tone()">{{ $part->status->label() }}</x-badge></td></tr>@endforeach</tbody></table></div>
@endif
