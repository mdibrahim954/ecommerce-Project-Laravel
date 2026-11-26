@extends('layouts.admin')
@section('title', 'Reviews')

@section('content')
    <div class="card divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($reviews as $review)
            <article class="flex flex-wrap items-start gap-4 p-5 sm:px-6">
                <img src="{{ $review->product->imageUrl(120) }}" alt="" class="size-14 rounded-md object-cover object-top">
                <div class="min-w-0 flex-1"><p class="flex flex-wrap items-center gap-x-3 gap-y-1"><span class="font-medium text-gray-800 dark:text-white/90">{{ $review->product->name }}</span><x-stars :rating="$review->rating" /><x-badge :tone="$review->is_approved ? 'green' : 'amber'">{{ $review->is_approved ? 'Approved' : 'Waiting' }}</x-badge></p><p class="mt-1">{{ $review->body }}</p><p class="mt-1 text-xs text-gray-500">{{ $review->user->name }}, {{ $review->created_at->format('j M Y') }}</p></div>
                <div class="flex items-center gap-2"><form method="POST" action="{{ route('admin.reviews.update', $review) }}">@csrf @method('PATCH')<input type="hidden" name="is_approved" value="{{ $review->is_approved ? 0 : 1 }}"><button @class(['btn min-h-9 px-4 py-1.5', $review->is_approved ? 'btn-outline' : 'btn-primary'])>{{ $review->is_approved ? 'Hide' : 'Approve' }}</button></form><x-admin.delete :action="route('admin.reviews.destroy', $review)" title="Delete this review?" /></div>
            </article>
        @empty
            <x-admin.empty icon="star">Reviews from delivered orders will show here.</x-admin.empty>
        @endforelse
    </div>
    <div class="mt-6">{{ $reviews->links('partials.pagination') }}</div>
@endsection
