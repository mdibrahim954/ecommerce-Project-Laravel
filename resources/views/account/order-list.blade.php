@forelse ($orders as $order)
    <a href="{{ route('account.orders.show', $order) }}" class="mb-3 flex flex-wrap items-center gap-x-6 gap-y-3 border border-line p-4 hover:border-brand-400">
        <span class="flex -space-x-3">@foreach ($order->items->take(3) as $item)<img src="{{ $item->imageUrl() }}" alt="" class="h-16 w-12 border-2 border-white bg-lavender object-cover">@endforeach</span>
        <span class="min-w-0 flex-1"><span class="block font-semibold">{{ $order->number }}</span><span class="text-sm text-muted">{{ $order->created_at->format('j M Y') }}, {{ $order->items->sum('quantity') }} {{ Str::plural('item', $order->items->sum('quantity')) }}</span></span>
        <x-badge :tone="$order->status->tone()">{{ $order->status->label() }}</x-badge>
        <span class="font-semibold">{{ money($order->total) }}</span>
    </a>
@empty
    <div class="grid place-items-center gap-4 bg-lavender px-6 py-16 text-center"><x-icon name="package" class="size-10 text-brand-400" /><p>You have not ordered anything yet.</p><a href="{{ route('shop') }}" class="btn btn-primary">Browse products</a></div>
@endforelse
