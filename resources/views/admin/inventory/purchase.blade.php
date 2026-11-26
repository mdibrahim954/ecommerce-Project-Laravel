@extends('layouts.admin')
@section('title', 'Purchase '.$purchase->number)
@section('back', route('admin.purchases.index'))
@section('actions')
    @if ($purchase->status === 'ordered')<a href="{{ route('admin.purchases.edit', $purchase) }}" class="btn btn-outline"><x-icon name="edit" />Edit</a>@endif
    @if ($purchase->isOpen())<form method="POST" action="{{ route('admin.purchases.cancel', $purchase) }}">@csrf<button class="btn btn-outline">{{ $purchase->status === 'partial' ? 'Close without the rest' : 'Cancel purchase' }}</button></form>@endif
@endsection

@section('content')
    <div class="card mb-6 grid gap-5 p-5 sm:grid-cols-4 sm:p-6"><div><p class="text-xs text-gray-500">Supplier</p><p class="font-medium text-gray-800 dark:text-white/90">{{ $purchase->supplier->name }}</p></div><div><p class="text-xs text-gray-500">Status</p><x-badge :tone="$purchase->tone()">{{ App\Models\PurchaseOrder::STATUSES[$purchase->status] }}</x-badge></div><div><p class="text-xs text-gray-500">Total</p><p class="font-medium">{{ money($purchase->total()) }}</p></div><div><p class="text-xs text-gray-500">Created</p><p>{{ $purchase->created_at->format('j M Y') }}@if ($purchase->user), {{ $purchase->user->name }}@endif</p></div>@if ($purchase->note)<p class="sm:col-span-4">{{ $purchase->note }}</p>@endif</div>
    <form method="POST" action="{{ route('admin.purchases.receive', $purchase) }}" class="card overflow-hidden">
        @csrf
        <h2 class="card-title p-5 sm:px-6">Items</h2>
        <div class="overflow-x-auto"><table class="table"><thead><tr><th>Product</th><th>Ordered</th><th>Received</th><th>Unit cost</th><th>Total</th>@if ($purchase->isOpen())<th>Arrived now</th>@endif</tr></thead><tbody>@foreach ($purchase->items as $item)<tr><td><span class="block font-medium text-gray-800 dark:text-white/90">{{ $item->name }}</span><span class="text-xs text-gray-500">{{ $item->sku }}</span></td><td>{{ $item->quantity }}</td><td>{{ $item->received }}</td><td>{{ money($item->unit_cost) }}</td><td>{{ money($item->quantity * $item->unit_cost) }}</td>@if ($purchase->isOpen())<td><input type="number" name="received[{{ $item->id }}]" min="0" max="{{ $item->outstanding() }}" value="{{ old('received.'.$item->id, $item->outstanding()) }}" aria-label="Arrived now, {{ $item->sku }}" class="field h-10 w-24" @disabled($item->outstanding() === 0)></td>@endif</tr>@endforeach</tbody></table></div>
        @if ($purchase->isOpen())<div class="border-t border-gray-100 p-5 sm:px-6 dark:border-gray-800"><button class="btn btn-primary"><x-icon name="check" />Add to stock</button><p class="mt-2 text-xs text-gray-500">Stock goes up and the average cost is updated.</p></div>@endif
    </form>
@endsection
