@extends('layouts.admin')
@section('title', $banner->exists ? 'Edit banner' : 'Add banner')
@section('back', route('admin.banners.index'))

@section('content')
    <form method="POST" action="{{ $banner->exists ? route('admin.banners.update', $banner) : route('admin.banners.store') }}" enctype="multipart/form-data" class="card grid max-w-4xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
        @csrf
        @if ($banner->exists) @method('PUT') @endif
        <div><label for="position" class="field-label">Where it appears</label><select id="position" name="position" class="field">@foreach (App\Models\Banner::POSITIONS as $value => $label)<option value="{{ $value }}" @selected(old('position', $banner->position) === $value)>{{ $label }}</option>@endforeach</select></div>
        <x-field name="title" label="Title" required :value="$banner->title" maxlength="100" />
        <x-field name="subtitle" label="Subtitle" :value="$banner->subtitle" maxlength="200" class="sm:col-span-2" />
        <x-field name="link" label="Link" :value="$banner->link" placeholder="/category/winter" />
        <x-field name="button_text" label="Button text" :value="$banner->button_text" maxlength="40" />
        <div>@if ($banner->image)<img src="{{ $banner->imageUrl(500) }}" alt="" class="mb-3 aspect-video w-full rounded-xl object-cover">@endif<x-field name="image" label="Image" type="file" :required="! $banner->exists" accept="image/jpeg,image/png,image/webp" hint="Up to 5 MB. Slider: wide, 1920 × 800. Others: portrait 3:4." /></div>
        <x-field name="sort_order" label="Position" type="number" min="0" :value="$banner->sort_order ?? 0" hint="Lower numbers come first." />
        <div class="sm:col-span-2"><x-admin.toggle name="is_active" label="Show on home page" :checked="$banner->is_active" /></div>
        <div class="sm:col-span-2"><button class="btn btn-primary">Save banner</button></div>
    </form>
@endsection
