@extends('layouts.admin')
@section('title', $product->exists ? $product->name : 'Add product')
@section('back', route($area.'.products.index'))
@if ($product->exists)
    @section('actions')<a href="{{ route('product.show', $product) }}" target="_blank" class="btn btn-outline"><x-icon name="eye" />View in store</a>@endsection
@endif

@php
    foreach (['attribute_rows' => 'attributes', 'variant_rows' => 'variants', 'simple' => 'simple'] as $field => $key) {
        $previous = is_string(old($field)) ? json_decode(old($field), true) : old($field);

        if (is_array($previous)) {
            $editor[$key] = $previous;
        }
    }

    $editor['type'] = old('type', $editor['type']);
    $sharedIds = collect($editor['shared'])->pluck('id')->all();
    $editor['attributes'] = collect($editor['attributes'])->map(fn ($row) => [...$row, 'shared' => in_array($row['id'] ?? null, $sharedIds, true)])->all();
    $chart = collect($product->size_chart)->map(fn ($row) => implode(', ', $row))->implode("\n");
@endphp

@section('content')
    @if ($product->approval !== 'approved')<div class="mb-5 rounded-xl border border-amber-400/50 bg-amber-50 px-4 py-3 text-amber-900 dark:bg-amber-500/15 dark:text-amber-200">{{ $product->approval === 'pending' ? 'This product is waiting for review and is not in the store yet.' : 'This product needs changes: '.$product->approval_note }}</div>@endif
    <form id="product-form" method="POST" action="{{ $product->exists ? route($area.'.products.update', $product) : route($area.'.products.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-6 2xl:grid-cols-[minmax(0,1fr)_360px]" x-data="{ sending: false }" @submit="sending = true">
        @csrf
        @if ($product->exists) @method('PUT') @endif
        <div class="min-w-0 space-y-6">
            <section class="card space-y-4 p-5 sm:p-6" aria-label="Details">
                <h2 class="card-title">Details</h2>
                <x-field name="name" label="Name" required :value="$product->name" maxlength="200" />
                <div class="grid gap-4 sm:grid-cols-2"><x-field name="sku" label="SKU" required :value="$product->sku" maxlength="60" /><x-field name="slug" label="Link name" :value="$product->slug" hint="Made from the name when left empty." /></div>
                <x-field name="short_description" label="Short description" type="textarea" :value="$product->short_description" maxlength="500" style="height:auto" rows="2" />
                <x-field name="description" label="Description" type="textarea" :value="$product->description" style="height:auto" rows="6" />
                <x-field name="fabric" label="Material" :value="$product->fabric" />
                <x-field name="care" label="Care instructions" type="textarea" :value="$product->care" hint="One instruction on each line." style="height:auto" rows="4" />
                <x-field name="size_chart" label="Size chart" type="textarea" :value="$chart" hint="One row on each line, cells split by commas. First line: Size, S, M, L" style="height:auto" rows="5" />
            </section>

            <section class="card p-5 sm:p-6" aria-label="Photos">
                <h2 class="card-title">Photos</h2>
                @if ($product->images->isNotEmpty())
                    <ul class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                        @foreach ($product->images as $image)
                            <li class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800">
                                <img src="{{ $image->url(300) }}" alt="" class="aspect-[3/4] w-full object-cover">
                                <div class="p-2 pb-0"><label class="sr-only" for="alt-{{ $image->id }}">Describe this photo</label><input id="alt-{{ $image->id }}" name="image_alt[{{ $image->id }}]" value="{{ $image->alt }}" maxlength="150" placeholder="Describe the photo" class="field h-9 px-2 text-xs"></div><div class="flex items-center gap-2 p-2"><label class="sr-only" for="order-{{ $image->id }}">Position</label><input id="order-{{ $image->id }}" type="number" min="0" name="image_order[{{ $image->id }}]" value="{{ $image->sort_order }}" class="field h-9 px-2" title="Position"><button type="submit" form="delete-image-{{ $image->id }}" class="icon-btn hover:text-red-600!" aria-label="Remove photo"><x-icon name="trash" class="size-[18px]" /></button></div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <div class="mt-4"><label for="images" class="field-label">Add photos</label><input id="images" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" class="field h-auto file:mr-4 file:rounded-md file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-medium file:text-brand-700"><p class="mt-1.5 text-xs text-gray-500">JPG, PNG or WebP, up to 4 MB each. Portrait 3:4 looks best. The lowest position is the main photo. Descriptions help Google and screen readers.</p></div>
            </section>

            <x-seo-fields :model="$product" />

            @include('admin.products.data')
        </div>

        <div class="space-y-6">
            <section class="card space-y-4 p-5 sm:p-6" aria-label="Category">
                <div><label for="category_id" class="field-label">Category</label><select id="category_id" name="category_id" required class="field"><option value="">Choose</option>@foreach ($categories as $parent)<option value="{{ $parent->id }}" @selected(old('category_id', $product->category_id) == $parent->id)>{{ $parent->name }}</option>@foreach ($parent->children as $child)<option value="{{ $child->id }}" @selected(old('category_id', $product->category_id) == $child->id)>– {{ $child->name }}</option>@endforeach @endforeach</select></div>
            </section>
            <section class="card space-y-4 p-5 sm:p-6" aria-label="Visibility">
                <x-admin.toggle name="is_active" label="Show in store" :checked="$product->is_active" />
                <x-admin.toggle name="is_new" label="New arrival" :checked="$product->is_new" hint="Listed under New in and Just arrived." />
                @if ($area === 'admin')<x-admin.toggle name="is_featured" label="Featured" :checked="$product->is_featured" />@endif
            </section>
            @if ($area === 'admin')
                <section class="card space-y-4 p-5 sm:p-6" aria-label="Seller">
                    <div><label for="vendor_id" class="field-label">Sold by</label><select id="vendor_id" name="vendor_id" class="field"><option value="">{{ setting('store_name') }}</option>@foreach ($vendors as $vendor)<option value="{{ $vendor->id }}" @selected(old('vendor_id', $product->vendor_id) == $vendor->id)>{{ $vendor->name }}</option>@endforeach</select></div>
                    <div><label for="approval" class="field-label">Review</label><select id="approval" name="approval" class="field">@foreach (['approved' => 'Approved', 'pending' => 'In review', 'rejected' => 'Needs changes'] as $value => $label)<option value="{{ $value }}" @selected(old('approval', $product->approval) === $value)>{{ $label }}</option>@endforeach</select></div>
                </section>
            @endif
            <button class="btn btn-primary w-full" :disabled="sending" x-text="sending ? 'Saving…' : 'Save product'">Save product</button>
        </div>
    </form>
    @foreach ($product->images as $image)
        <form id="delete-image-{{ $image->id }}" method="POST" action="{{ route($area.'.products.images.destroy', $image) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
@endsection
