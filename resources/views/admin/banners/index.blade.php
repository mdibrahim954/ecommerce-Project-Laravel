@extends('layouts.admin')
@section('title', 'Banners')
@section('actions')<a href="{{ route('admin.banners.create') }}" class="btn btn-primary"><x-icon name="plus" />Add banner</a>@endsection

@section('content')
    @foreach (App\Models\Banner::POSITIONS as $position => $label)
        <section class="mb-8" aria-label="{{ $label }}">
            <h2 class="card-title mb-4">{{ $label }}</h2>
            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($banners->get($position, []) as $banner)
                    <article class="card overflow-hidden"><img src="{{ $banner->imageUrl(600) }}" alt="" class="aspect-video w-full object-cover object-[50%_25%]"><div class="flex items-center gap-2 p-4"><div class="min-w-0 flex-1"><h3 class="truncate font-medium text-gray-800 dark:text-white/90">{{ $banner->title }}</h3><p class="truncate text-xs text-gray-500">{{ $banner->link ?: 'No link' }}</p></div>@unless ($banner->is_active)<x-badge>Hidden</x-badge>@endunless<a href="{{ route('admin.banners.edit', $banner) }}" class="icon-btn" aria-label="Edit {{ $banner->title }}"><x-icon name="edit" class="size-[18px]" /></a><x-admin.delete :action="route('admin.banners.destroy', $banner)" :title="'Delete '.$banner->title.'?'" /></div></article>
                @empty
                    <p class="text-gray-500">Nothing here. This part of the home page stays hidden until you add a banner.</p>
                @endforelse
            </div>
        </section>
    @endforeach
@endsection
