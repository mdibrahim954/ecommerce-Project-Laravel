@extends('layouts.admin')
@section('title', 'Reviews')

@section('content')
    <div class="card divide-y divide-gray-100 dark:divide-gray-800">@forelse ($reviews as $review)<article class="flex items-start gap-4 p-5 sm:px-6"><img src="{{ $review->product->imageUrl(120) }}" alt="" class="size-14 rounded-md object-cover object-top"><div class="min-w-0"><p class="flex flex-wrap items-center gap-x-3"><span class="font-medium text-gray-800 dark:text-white/90">{{ $review->product->name }}</span><x-stars :rating="$review->rating" /></p><p class="mt-1">{{ $review->body }}</p><p class="mt-1 text-xs text-gray-500">{{ $review->user->name }}, {{ $review->created_at->format('j M Y') }}</p></div></article>@empty<x-admin.empty icon="star">Reviews of your products will show here.</x-admin.empty>@endforelse</div>
    <div class="mt-6">{{ $reviews->links('partials.pagination') }}</div>
@endsection
