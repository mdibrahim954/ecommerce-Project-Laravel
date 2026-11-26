@extends('layouts.admin')
@section('title', 'Store settings')

@section('content')
    <form method="POST" action="{{ route('vendor.store.update') }}" enctype="multipart/form-data" class="card grid max-w-4xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
        @csrf @method('PUT')
        @include('partials.vendor-fields')
        <div>@if ($vendor->logoUrl())<img src="{{ $vendor->logoUrl() }}" alt="" class="mb-3 size-20 rounded-full object-cover">@endif<x-field name="logo" label="Logo" type="file" accept="image/jpeg,image/png,image/webp" hint="Square, up to 2 MB." /></div>
        <div>@if ($vendor->bannerUrl())<img src="{{ $vendor->bannerUrl(600) }}" alt="" class="mb-3 h-20 w-full rounded-xl object-cover">@endif<x-field name="banner" label="Banner" type="file" accept="image/jpeg,image/png,image/webp" hint="Wide, 1920 × 400, up to 4 MB." /></div>
        <div class="sm:col-span-2"><button class="btn btn-primary">Save store</button></div>
    </form>
@endsection
