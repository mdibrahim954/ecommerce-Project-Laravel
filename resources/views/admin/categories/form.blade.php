@extends('layouts.admin')
@section('title', $category->exists ? 'Edit '.$category->name : 'Add category')
@section('back', route('admin.categories.index'))

@section('content')
    <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="card grid max-w-4xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <x-field name="name" label="Name" required :value="$category->name" />
        <x-field name="slug" label="Link name" :value="$category->slug" hint="Made from the name when left empty." />
        <div><label for="parent_id" class="field-label">Parent</label><select id="parent_id" name="parent_id" class="field"><option value="">None, top level</option>@foreach ($parents as $parent)<option value="{{ $parent->id }}" @selected(old('parent_id', $category->parent_id) == $parent->id)>{{ $parent->name }}</option>@endforeach</select></div>
        <div><label for="layout" class="field-label">Archive layout</label><select id="layout" name="layout" class="field">@foreach (['sidebar' => 'Sidebar filters, 3 columns', 'topbar' => 'Top filters, 4 columns'] as $value => $label)<option value="{{ $value }}" @selected(old('layout', $category->layout) === $value)>{{ $label }}</option>@endforeach</select></div>
        <x-field name="description" label="Description" type="textarea" :value="$category->description" class="sm:col-span-2" style="height:auto" rows="3" />
        <div>@if ($category->image)<img src="{{ $category->imageUrl(200) }}" alt="" class="mb-3 size-24 rounded-full object-cover object-top">@endif<x-field name="image" label="Image" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, up to 4 MB." /></div>
        <x-field name="sort_order" label="Position" type="number" min="0" :value="$category->sort_order ?? 0" hint="Lower numbers come first." />
        <div class="flex flex-wrap gap-8 sm:col-span-2"><x-admin.toggle name="is_active" label="Show in store" :checked="$category->is_active" /><x-admin.toggle name="is_featured" label="Circle on home page" :checked="$category->is_featured" /></div>
        <div class="sm:col-span-2"><x-seo-fields :model="$category" /></div>
        <div class="sm:col-span-2"><button class="btn btn-primary">Save category</button></div>
    </form>
@endsection
