@extends('layouts.admin')
@section('title', 'Attributes')

@section('content')
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="card overflow-hidden">
            @if ($attributes->isEmpty())
                <x-admin.empty icon="tag">Add an attribute, such as Size, Color or Material, to use it on products.</x-admin.empty>
            @else
                <div class="overflow-x-auto"><table class="table">
                    <thead><tr><th>Attribute</th><th>Shown as</th><th>Values</th><th>Filter</th><th>Products</th><th><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>@foreach ($attributes as $attribute)<tr><td><a href="{{ route('admin.attributes.edit', $attribute) }}" class="font-medium text-gray-800 hover:text-brand-600 dark:text-white/90">{{ $attribute->name }}</a></td><td>{{ App\Models\ProductAttribute::TYPES[$attribute->type] }}</td><td class="max-w-72"><span class="line-clamp-2">{{ $attribute->values->pluck('name')->implode(', ') ?: 'None yet' }}</span></td><td>{{ $attribute->is_filterable ? 'Yes' : 'No' }}</td><td>{{ $attribute->products_count }}</td><td class="text-right whitespace-nowrap"><a href="{{ route('admin.attributes.edit', $attribute) }}" class="icon-btn" aria-label="Edit {{ $attribute->name }}"><x-icon name="edit" class="size-[18px]" /></a><x-admin.delete :action="route('admin.attributes.destroy', $attribute)" :title="'Delete '.$attribute->name.'?'" message="Its values are deleted too. This cannot be undone." /></td></tr>@endforeach</tbody>
                </table></div>
            @endif
        </div>
        <form method="POST" action="{{ route('admin.attributes.store') }}" class="card space-y-4 p-5 sm:p-6">
            @csrf
            <h2 class="card-title">Add attribute</h2>
            <x-field name="name" label="Name" required maxlength="60" placeholder="Material" />
            <div><label for="type" class="field-label">Show on product page as</label><select id="type" name="type" class="field">@foreach (App\Models\ProductAttribute::TYPES as $value => $label)<option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>@endforeach</select></div>
            <x-field name="values" label="Values" placeholder="Cotton, Silk, Linen" hint="Separate with commas. You can add more later." />
            <x-admin.toggle name="is_filterable" label="Shoppers can filter by this" :checked="true" />
            <button class="btn btn-primary w-full">Add attribute</button>
        </form>
    </div>
@endsection
