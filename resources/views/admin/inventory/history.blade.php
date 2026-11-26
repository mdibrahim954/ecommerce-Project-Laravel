@extends('layouts.admin')
@section('title', 'Stock history')
@section('back', route($area.'.inventory.index'))

@section('content')
    <div class="card">
        <form class="flex flex-wrap gap-3 p-4 sm:px-6" role="search">
            <label for="q" class="sr-only">Search history</label><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Product or SKU" class="field sm:max-w-xs">
            <label for="reason" class="sr-only">Reason</label><select id="reason" name="reason" class="field w-auto" onchange="this.form.submit()"><option value="">Every reason</option>@foreach (App\Enums\StockReason::cases() as $case)<option value="{{ $case->value }}" @selected($reason === $case)>{{ $case->label() }}</option>@endforeach</select>
            <button class="btn btn-outline">Search</button>
            @if (request()->hasAny(['variant', 'q', 'reason']))<a href="{{ route($area.'.inventory.history') }}" class="btn text-gray-500">Clear</a>@endif
        </form>
        @if ($movements->isEmpty())
            <x-admin.empty icon="refresh">Stock changes will be listed here.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Product</th><th>When</th><th>Reason</th><th>Change</th><th>Stock after</th><th>Note</th><th>By</th></tr></thead>
                <tbody>@foreach ($movements as $movement)
                    <tr><td><span class="block font-medium text-gray-800 dark:text-white/90">{{ $movement->variant->product->name }}</span><span class="text-xs text-gray-500">{{ implode(', ', array_filter([$movement->variant->optionLabel(), $movement->variant->sku])) }}</span></td><td class="whitespace-nowrap">{{ $movement->created_at->format('j M Y, g:i a') }}</td><td><x-badge :tone="$movement->reason->tone()">{{ $movement->reason->label() }}</x-badge></td><td @class(['font-semibold', 'text-success' => $movement->change > 0, 'text-sale-deep' => $movement->change < 0])>{{ $movement->change > 0 ? '+' : '−' }}{{ abs($movement->change) }}</td><td>{{ $movement->stock_after }}</td><td>@if ($area === 'admin' && $movement->order && auth()->user()->can('orders'))<a href="{{ route('admin.orders.show', $movement->order) }}" class="text-brand-600 hover:underline dark:text-brand-300">{{ $movement->note }}</a>@elseif ($area === 'admin' && $movement->purchaseOrder)<a href="{{ route('admin.purchases.show', $movement->purchaseOrder) }}" class="text-brand-600 hover:underline dark:text-brand-300">{{ $movement->note }}</a>@else{{ $movement->note }}@endif</td><td>{{ $area === 'vendor' && $movement->user_id !== auth()->id() ? '' : $movement->user?->name }}</td></tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-6">{{ $movements->links('partials.pagination') }}</div>
@endsection
