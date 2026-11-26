@extends('layouts.admin')
@section('title', 'Product review')

@section('content')
    <nav class="no-scrollbar mb-4 flex gap-2 overflow-x-auto" aria-label="Review status">@foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Needs changes'] as $value => $label)<a href="{{ route('admin.vendors.products', ['approval' => $value]) }}" @class(['btn min-h-10 py-2', $approval === $value ? 'btn-primary' : 'btn-outline'])>{{ $label }} ({{ $counts[$value] ?? 0 }})</a>@endforeach</nav>
    <div class="card divide-y divide-gray-100 dark:divide-gray-800">
        @forelse ($products as $product)
            <article class="flex flex-wrap items-start gap-4 p-5 sm:px-6" x-data="{ rejecting: false }">
                <img src="{{ $product->imageUrl(160) }}" alt="" class="h-20 w-15 rounded-md object-cover object-top">
                <div class="min-w-0 flex-1 basis-56"><p class="font-medium text-gray-800 dark:text-white/90">{{ $product->name }}</p><p class="text-gray-500">{{ $product->vendor->name }}, {{ $product->category->name }}, {{ $product->priceLabel() }}</p><p class="mt-1 line-clamp-2">{{ $product->short_description }}</p>@if ($product->approval_note)<p class="mt-1 text-sale-deep">{{ $product->approval_note }}</p>@endif</div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline min-h-9 px-4 py-1.5">Open</a>
                    @if ($approval !== 'approved')<form method="POST" action="{{ route('admin.vendors.products.review', $product) }}">@csrf @method('PATCH')<input type="hidden" name="approval" value="approved"><button class="btn btn-primary min-h-9 px-4 py-1.5">Approve</button></form>@endif
                    @if ($approval !== 'rejected')<button type="button" class="btn btn-outline min-h-9 px-4 py-1.5" @click="rejecting = ! rejecting" :aria-expanded="rejecting">Ask for changes</button>@endif
                </div>
                <form x-cloak x-show="rejecting" method="POST" action="{{ route('admin.vendors.products.review', $product) }}" class="flex w-full flex-wrap gap-2">@csrf @method('PATCH')<input type="hidden" name="approval" value="rejected"><label class="sr-only" for="note-{{ $product->id }}">What to change</label><input id="note-{{ $product->id }}" name="approval_note" required maxlength="500" placeholder="What should the seller change?" class="field flex-1 basis-60"><button class="btn btn-primary">Send back</button></form>
            </article>
        @empty
            <x-admin.empty icon="check">Nothing here.</x-admin.empty>
        @endforelse
    </div>
    <div class="mt-6">{{ $products->links('partials.pagination') }}</div>
@endsection
