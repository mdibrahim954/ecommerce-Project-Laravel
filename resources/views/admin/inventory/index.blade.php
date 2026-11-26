@extends('layouts.admin')
@section('title', 'Stock')
@section('actions')
    <a href="{{ route($area.'.inventory.export', request()->query()) }}" class="btn btn-outline"><x-icon name="arrow-down" />Export CSV</a>
    @if ($area === 'admin')<a href="{{ route('admin.purchases.create') }}" class="btn btn-primary"><x-icon name="plus" />New purchase</a>@endif
@endsection

@section('content')
    <dl class="mb-6 grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach ([['Units in stock', number_format($totals['units']), null], ['Stock value at cost', money($totals['cost']), null], ['Running low', $totals['low'], 'low'], ['Sold out', $totals['out'], 'out']] as [$label, $value, $show])
            <{{ $show ? 'a' : 'div' }} @if ($show) href="{{ route($area.'.inventory.index', ['show' => $show]) }}" @endif class="card block p-5 {{ $show ? 'hover:border-brand-300' : '' }}"><dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold text-gray-800 dark:text-white/90">{{ $value }}</dd></{{ $show ? 'a' : 'div' }}>
        @endforeach
    </dl>

    <div class="card">
        <form class="flex flex-wrap gap-3 p-4 sm:px-6" role="search">
            <label for="q" class="sr-only">Search stock</label><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Product or SKU" class="field sm:max-w-xs">
            <label for="show" class="sr-only">Show</label><select id="show" name="show" class="field w-auto" onchange="this.form.submit()"><option value="">All stock</option>@foreach (['low' => 'Running low', 'out' => 'Sold out', 'idle' => 'Not sold in 60 days'] as $value => $label)<option value="{{ $value }}" @selected(request('show') === $value)>{{ $label }}</option>@endforeach</select>
            @if ($area === 'admin')<label for="vendor" class="sr-only">Seller</label><select id="vendor" name="vendor" class="field w-auto" onchange="this.form.submit()"><option value="">Any seller</option><option value="own" @selected(request('vendor') === 'own')>{{ setting('store_name') }}</option>@foreach ($vendors as $vendor)<option value="{{ $vendor->id }}" @selected(request('vendor') == $vendor->id)>{{ $vendor->name }}</option>@endforeach</select>@endif
            <button class="btn btn-outline">Search</button>
        </form>
        @if ($variants->isEmpty())
            <x-admin.empty icon="package">Nothing matches.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Product</th><th>SKU</th><th>Stock</th><th>Low at</th><th>Cost</th><th>Value</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>@foreach ($variants as $variant)
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/3">
                        <td><a href="{{ route($area.'.products.edit', $variant->product) }}" class="flex items-center gap-3"><img src="{{ $variant->imageUrl(120) }}" alt="" class="size-11 rounded-md object-cover object-top"><span><span class="block font-medium text-gray-800 hover:text-brand-600 dark:text-white/90">{{ $variant->product->name }}</span><span class="text-xs text-gray-500">{{ $variant->optionLabel() }}@if ($area === 'admin' && $variant->product->vendor) <span class="text-brand-600 dark:text-brand-300">{{ $variant->product->vendor->name }}</span>@endif</span></span></a></td>
                        <td class="text-xs">{{ $variant->sku }}</td>
                        <td>@if (! $variant->manage_stock)<x-badge>Not counted</x-badge>@else<x-badge :tone="$variant->stock === 0 ? 'red' : ($variant->isLow() ? 'amber' : 'green')">{{ $variant->stock }}</x-badge>@endif</td>
                        <td>{{ $variant->low_stock_level ?? $level }}</td>
                        <td>{{ $variant->cost === null ? '–' : money($variant->cost) }}</td>
                        <td>{{ $variant->cost === null || ! $variant->manage_stock ? '–' : money($variant->cost * $variant->stock) }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route($area.'.inventory.history', ['variant' => $variant->id]) }}" class="icon-btn" aria-label="History of {{ $variant->sku }}" title="History"><x-icon name="refresh" class="size-[18px]" /></a>
                            <span x-data class="inline-block">
                                <button type="button" class="icon-btn" @click="$refs.dialog.showModal()" aria-label="Change stock of {{ $variant->sku }}" title="Change stock"><x-icon name="edit" class="size-[18px]" /></button>
                                <dialog x-ref="dialog" class="m-auto w-full max-w-md rounded-2xl bg-white p-6 text-left whitespace-normal text-gray-700 backdrop:bg-gray-900/50 dark:bg-gray-900 dark:text-gray-300" @click.self="$refs.dialog.close()">
                                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white/90">{{ $variant->product->name }}</h2><p class="text-gray-500">{{ implode(', ', array_filter([$variant->optionLabel(), $variant->sku])) }}. Now {{ $variant->manage_stock ? $variant->stock : 'not counted' }}.</p>
                                    <form method="POST" action="{{ route($area.'.inventory.adjust', $variant) }}" class="mt-4 space-y-4" x-data="{ mode: 'add', quantity: '' }">
                                        @csrf
                                        <div class="grid grid-cols-3 gap-2" role="group" aria-label="Change">@foreach (['add' => 'Add', 'remove' => 'Take out', 'set' => 'Set count'] as $value => $label)<label class="cursor-pointer rounded-[10px] border border-gray-300 px-2 py-2.5 text-center has-checked:border-brand-600 has-checked:bg-brand-50 has-checked:text-brand-700 dark:border-gray-700 dark:has-checked:bg-brand-500/15"><input type="radio" name="mode" value="{{ $value }}" x-model="mode" class="sr-only">{{ $label }}</label>@endforeach</div>
                                        <label class="block"><span class="field-label" x-text="mode === 'set' ? 'Counted stock' : 'How many'"></span><input type="number" name="quantity" min="0" required x-model="quantity" class="field"><span class="mt-1 block text-xs text-gray-500" x-show="quantity !== ''" x-text="'New stock: ' + (mode === 'set' ? Number(quantity) : Math.max(0, {{ $variant->stock }} + (mode === 'add' ? 1 : -1) * Number(quantity)))"></span></label>
                                        <label class="block"><span class="field-label">Note <span class="font-normal text-muted">(optional)</span></span><input name="note" maxlength="200" class="field" placeholder="Why it changed"></label>
                                        <div class="grid grid-cols-2 gap-3"><label><span class="field-label">Low stock at</span><input type="number" name="low_stock_level" min="0" value="{{ $variant->low_stock_level }}" placeholder="{{ $level }}" class="field"></label><label><span class="field-label">Cost (৳)</span><input type="number" name="cost" min="0" value="{{ $variant->cost }}" class="field"></label></div>
                                        <div class="flex justify-end gap-2"><button type="button" class="btn btn-outline" @click="$refs.dialog.close()">Cancel</button><button class="btn btn-primary">Save stock</button></div>
                                    </form>
                                </dialog>
                            </span>
                        </td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-6">{{ $variants->links('partials.pagination') }}</div>
@endsection
