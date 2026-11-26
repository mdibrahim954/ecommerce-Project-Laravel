@extends('layouts.admin')
@section('title', 'Products')
@section('actions')<a href="{{ route($area.'.products.create') }}" class="btn btn-primary"><x-icon name="plus" />Add product</a>@endsection

@section('content')
    <div class="card overflow-hidden">
        <form class="flex flex-wrap gap-3 p-4 sm:px-6" role="search">
            <label for="q" class="sr-only">Search products</label><input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Name or SKU" class="field max-w-xs">
            <label for="category" class="sr-only">Category</label><select id="category" name="category" class="field w-auto" onchange="this.form.submit()"><option value="">All categories</option>@foreach ($categories as $parent)<option value="{{ $parent->id }}" @selected(request('category') == $parent->id)>{{ $parent->name }}</option>@foreach ($parent->children as $child)<option value="{{ $child->id }}" @selected(request('category') == $child->id)>– {{ $child->name }}</option>@endforeach @endforeach</select>
            <label for="status" class="sr-only">Status</label><select id="status" name="status" class="field w-auto" onchange="this.form.submit()"><option value="">Any status</option>@foreach (['active' => 'Active', 'hidden' => 'Hidden', 'sale' => 'On sale'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
            @if ($area === 'admin')<label for="vendor" class="sr-only">Seller</label><select id="vendor" name="vendor" class="field w-auto" onchange="this.form.submit()"><option value="">Any seller</option><option value="own" @selected(request('vendor') === 'own')>{{ setting('store_name') }}</option>@foreach ($vendors as $vendor)<option value="{{ $vendor->id }}" @selected(request('vendor') == $vendor->id)>{{ $vendor->name }}</option>@endforeach</select>@endif
            <label for="type" class="sr-only">Type</label><select id="type" name="type" class="field w-auto" onchange="this.form.submit()"><option value="">Any type</option>@foreach (App\Models\Product::TYPES as $value => $label)<option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>@endforeach</select>
            <button class="btn btn-outline">Search</button>
        </form>
        @if ($products->isEmpty())
            <x-admin.empty>No products match.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Sold</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>@foreach ($products as $product)
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/3">
                        <td><a href="{{ route($area.'.products.edit', $product) }}" class="flex items-center gap-3"><img src="{{ $product->imageUrl(120) }}" alt="" class="size-12 rounded-md object-cover object-top"><span><span class="block font-medium text-gray-800 hover:text-brand-600 dark:text-white/90">{{ $product->name }}</span><span class="text-xs text-gray-500">{{ $product->sku }}@if ($area === 'admin' && $product->vendor), {{ $product->vendor->name }}@endif</span></span></a></td>
                        <td>{{ $product->category->name }}</td>
                        <td><span class="font-medium whitespace-nowrap">{{ $product->priceLabel() }}</span>@if ($product->isOnSale())<span class="block text-xs text-sale-deep">{{ $product->discountPercent() }}% off</span>@endif</td>
                        <td>@if (! $product->isInStock())<x-badge tone="red">Sold out</x-badge>@elseif ($product->variants->contains(fn ($variant) => $variant->is_active && ! $variant->manage_stock))In stock@else{{ $product->variants->where('is_active', true)->sum('stock') }}@endif @if ($product->isVariable())<span class="block text-xs text-gray-500">{{ $product->variants->count() }} variations</span>@endif</td>
                        <td>{{ $product->sold_count }}</td>
                        <td>@if ($product->approval !== 'approved')<x-badge :tone="$product->approval === 'pending' ? 'amber' : 'red'">{{ $product->approval === 'pending' ? 'In review' : 'Needs changes' }}</x-badge>@else<x-badge :tone="$product->is_active ? 'green' : 'gray'">{{ $product->is_active ? 'Active' : 'Hidden' }}</x-badge>@endif</td>
                        <td class="text-right whitespace-nowrap"><a href="{{ route('product.show', $product) }}" target="_blank" class="icon-btn" aria-label="View {{ $product->name }} in store" title="View in store"><x-icon name="eye" class="size-[18px]" /></a><a href="{{ route($area.'.products.edit', $product) }}" class="icon-btn" aria-label="Edit {{ $product->name }}" title="Edit"><x-icon name="edit" class="size-[18px]" /></a><x-admin.delete :action="route($area.'.products.destroy', $product)" :title="'Delete '.$product->name.'?'" message="It disappears from the store. Past orders keep their details." /></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-6">{{ $products->links('partials.pagination') }}</div>
@endsection
