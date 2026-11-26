@extends('layouts.admin')
@section('title', $purchase->exists ? 'Edit '.$purchase->number : 'New purchase')
@section('back', $purchase->exists ? route('admin.purchases.show', $purchase) : route('admin.purchases.index'))

@php
    $kept = old('rows');
    $kept = is_string($kept) ? json_decode($kept, true) : $kept;
@endphp

@section('content')
    @if ($suppliers->isEmpty())
        <div class="card"><x-admin.empty icon="truck">Add a supplier first. <a href="{{ route('admin.suppliers.index') }}" class="text-brand-600 underline dark:text-brand-300">Open suppliers</a></x-admin.empty></div>
    @else
        <form method="POST" action="{{ $purchase->exists ? route('admin.purchases.update', $purchase) : route('admin.purchases.store') }}" class="space-y-6" x-data="purchaseForm(@js(is_array($kept) ? $kept : $rows), @js(route('admin.inventory.find')))">
            @csrf
            @if ($purchase->exists) @method('PUT') @endif
            <input type="hidden" name="rows" :value="JSON.stringify(rows)">
            <section class="card grid gap-5 p-5 sm:grid-cols-3 sm:p-6" aria-label="Details">
                <div><label for="supplier_id" class="field-label">Supplier</label><select id="supplier_id" name="supplier_id" required class="field"><option value="">Choose</option>@foreach ($suppliers as $supplier)<option value="{{ $supplier->id }}" @selected(old('supplier_id', $purchase->supplier_id) == $supplier->id)>{{ $supplier->name }}</option>@endforeach</select></div>
                <x-field name="expected_on" label="Expected" type="date" :value="$purchase->expected_on?->format('Y-m-d')" />
                <x-field name="note" label="Note" :value="$purchase->note" maxlength="500" />
            </section>
            <section class="card p-5 sm:p-6" aria-label="Products">
                <h2 class="card-title">Products</h2>
                <div class="relative mt-4 max-w-xl" @click.outside="results = []"><label for="find" class="sr-only">Find a product</label><input id="find" type="search" x-model="query" @input.debounce.300ms="find" @keydown.enter.prevent="results.length && add(results[0])" placeholder="Search by product or SKU" autocomplete="off" class="field">
                    <ul x-cloak x-show="results.length" class="absolute inset-x-0 top-full z-10 mt-1 max-h-72 overflow-y-auto rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-800 dark:bg-gray-900"><template x-for="result in results" :key="result.id"><li><button type="button" class="flex w-full justify-between gap-4 px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-white/5" @click="add(result)"><span><span class="block font-medium" x-text="result.name"></span><span class="text-xs text-gray-500" x-text="result.sku"></span></span><span class="text-xs whitespace-nowrap text-gray-500" x-text="result.stock + ' in stock'"></span></button></li></template></ul>
                </div>
                <p x-show="rows.length === 0" class="mt-4 rounded-xl bg-gray-50 p-6 text-center text-gray-500 dark:bg-white/3">Search above to add products.</p>
                <ul class="mt-4 space-y-3"><template x-for="(row, index) in rows" :key="row.variant_id"><li class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 p-3 dark:border-gray-800"><div class="min-w-0 flex-1 basis-56"><p class="font-medium text-gray-800 dark:text-white/90" x-text="row.name"></p><p class="text-xs text-gray-500" x-text="row.sku"></p></div><label class="w-24"><span class="field-label">Quantity</span><input type="number" min="1" required x-model.number="row.quantity" class="field h-10"></label><label class="w-28"><span class="field-label">Unit cost (৳)</span><input type="number" min="0" required x-model.number="row.unit_cost" class="field h-10"></label><p class="w-24 pb-2.5 text-right font-medium" x-text="taka((row.quantity || 0) * (row.unit_cost || 0))"></p><button type="button" class="icon-btn mb-0.5 hover:text-red-600!" @click="rows.splice(index, 1)" aria-label="Remove"><x-icon name="trash" class="size-[18px]" /></button></li></template></ul>
                <p class="mt-4 text-right text-lg font-semibold text-gray-800 dark:text-white/90">Total <span x-text="taka(total)"></span></p>
            </section>
            <button class="btn btn-primary" :disabled="rows.length === 0">{{ $purchase->exists ? 'Save purchase' : 'Create purchase' }}</button>
        </form>
    @endif
@endsection
