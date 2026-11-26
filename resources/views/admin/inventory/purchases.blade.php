@extends('layouts.admin')
@section('title', 'Purchases')
@section('actions')<a href="{{ route('admin.purchases.create') }}" class="btn btn-primary"><x-icon name="plus" />New purchase</a>@endsection

@section('content')
    <nav class="no-scrollbar mb-4 flex gap-2 overflow-x-auto" aria-label="Status"><a href="{{ route('admin.purchases.index') }}" @class(['btn min-h-10 py-2', $status === null ? 'btn-primary' : 'btn-outline'])>All</a>@foreach (App\Models\PurchaseOrder::STATUSES as $value => $label)<a href="{{ route('admin.purchases.index', ['status' => $value]) }}" @class(['btn min-h-10 py-2', $status === $value ? 'btn-primary' : 'btn-outline'])>{{ $label }}</a>@endforeach</nav>
    <div class="card overflow-hidden">
        @if ($purchases->isEmpty())
            <x-admin.empty icon="truck">Record a purchase to bring new stock in.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Purchase</th><th>Supplier</th><th>Items</th><th>Received</th><th>Total</th><th>Expected</th><th>Status</th></tr></thead><tbody>@foreach ($purchases as $purchase)<tr class="hover:bg-gray-50 dark:hover:bg-white/3"><td><a href="{{ route('admin.purchases.show', $purchase) }}" class="font-medium text-brand-600 hover:underline dark:text-brand-300">{{ $purchase->number }}</a><span class="block text-xs text-gray-500">{{ $purchase->created_at->format('j M Y') }}</span></td><td>{{ $purchase->supplier->name }}</td><td>{{ $purchase->items->sum('quantity') }}</td><td>{{ $purchase->items->sum('received') }}</td><td class="font-medium">{{ money($purchase->total()) }}</td><td>{{ $purchase->expected_on?->format('j M Y') ?? '–' }}</td><td><x-badge :tone="$purchase->tone()">{{ App\Models\PurchaseOrder::STATUSES[$purchase->status] }}</x-badge></td></tr>@endforeach</tbody></table></div>
        @endif
    </div>
    <div class="mt-6">{{ $purchases->links('partials.pagination') }}</div>
@endsection
