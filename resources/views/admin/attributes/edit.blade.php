@extends('layouts.admin')
@section('title', $attribute->name)
@section('back', route('admin.attributes.index'))

@section('content')
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <section class="card" aria-label="Values">
            <h2 class="card-title p-5 sm:px-6">Values</h2>
            @foreach ($errors->value->all() as $message)<p class="px-5 pb-3 text-sm text-sale-deep sm:px-6" role="alert">{{ $message }}</p>@endforeach
            <ul class="divide-y divide-gray-100 border-t border-gray-100 dark:divide-gray-800 dark:border-gray-800">
                @forelse ($attribute->values as $value)
                    <li class="flex flex-wrap items-center gap-3 px-5 py-3 sm:px-6">
                        <form method="POST" action="{{ route('admin.attributes.values.update', $value) }}" enctype="multipart/form-data" class="flex flex-1 flex-wrap items-center gap-3">
                            @csrf @method('PUT')
                            @if ($attribute->type === 'image' && $value->imageUrl())<img src="{{ $value->imageUrl() }}" alt="" class="size-11 rounded-lg object-cover">@endif
                            @if ($attribute->type === 'color')<input type="color" name="color_hex" value="{{ $value->color_hex ?? '#e5e7eb' }}" aria-label="Color of {{ $value->name }}" class="h-11 w-12 rounded-[10px] border border-gray-300 bg-white p-1">@endif
                            <input name="name" value="{{ $value->name }}" required maxlength="60" aria-label="Name" class="field w-auto flex-1 basis-36">
                            <input type="number" name="sort_order" value="{{ $value->sort_order }}" min="0" aria-label="Position of {{ $value->name }}" title="Position" class="field w-20 px-3">
                            @if ($attribute->type === 'image')<input type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-label="Picture for {{ $value->name }}" class="field h-auto w-52 p-2 text-xs">@endif
                            <button class="btn btn-outline min-h-10 px-4 py-2">Save</button>
                        </form>
                        <span class="w-24 text-xs text-gray-500">{{ $value->variants_count }} {{ Str::plural('variation', $value->variants_count) }}</span>
                        <x-admin.delete :action="route('admin.attributes.values.destroy', $value)" :title="'Delete '.$value->name.'?'" />
                    </li>
                @empty
                    <li><x-admin.empty icon="tag">Add the first value below.</x-admin.empty></li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('admin.attributes.values.store', $attribute) }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3 border-t border-gray-200 bg-gray-50 p-5 sm:px-6 dark:border-gray-800 dark:bg-white/3">
                @csrf
                @if ($attribute->type === 'color')<label><span class="field-label">Color</span><input type="color" name="color_hex" value="#6c3ce9" class="h-11 w-14 rounded-[10px] border border-gray-300 bg-white p-1"></label>@endif
                <label class="flex-1 basis-40"><span class="field-label">New value</span><input name="name" required maxlength="60" class="field"></label>
                @if ($attribute->type === 'image')<label><span class="field-label">Picture</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="field h-auto p-2 text-xs"></label>@endif
                <button class="btn btn-primary">Add value</button>
            </form>
        </section>
        <form method="POST" action="{{ route('admin.attributes.update', $attribute) }}" class="card space-y-4 p-5 sm:p-6">
            @csrf @method('PUT')
            <h2 class="card-title">Attribute</h2>
            <x-field name="name" label="Name" required maxlength="60" :value="$attribute->name" />
            <div><label for="type" class="field-label">Show on product page as</label><select id="type" name="type" class="field">@foreach (App\Models\ProductAttribute::TYPES as $value => $label)<option value="{{ $value }}" @selected(old('type', $attribute->type) === $value)>{{ $label }}</option>@endforeach</select></div>
            <x-field name="sort_order" label="Position in filters" type="number" min="0" :value="$attribute->sort_order" />
            <x-admin.toggle name="is_filterable" label="Shoppers can filter by this" :checked="$attribute->is_filterable" />
            <button class="btn btn-primary w-full">Save attribute</button>
        </form>
    </div>
@endsection
