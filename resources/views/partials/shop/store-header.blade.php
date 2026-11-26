<div class="mt-4 overflow-hidden border border-line">
    <div class="h-32 bg-brand-600 sm:h-44">@if ($vendor->bannerUrl())<img src="{{ $vendor->bannerUrl() }}" alt="" width="1600" height="400" class="size-full object-cover">@endif</div>
    <div class="flex flex-wrap items-end gap-x-5 gap-y-3 px-4 pb-5 sm:px-6">
        <span class="-mt-10 grid size-20 shrink-0 place-items-center overflow-hidden rounded-full border-4 border-white bg-brand-100 text-xl font-bold text-brand-700 sm:size-24">@if ($vendor->logoUrl())<img src="{{ $vendor->logoUrl() }}" alt="" class="size-full object-cover">@else{{ $vendor->initials() }}@endif</span>
        <div class="min-w-0 flex-1 basis-56 pt-3"><h1 class="text-xl sm:text-2xl">{{ $vendor->name }}</h1><p class="flex flex-wrap items-center gap-x-3 text-sm text-muted">@if ($vendor->reviews_count)<span class="inline-flex items-center gap-1.5"><x-stars :rating="$vendor->rating" />{{ round((float) $vendor->rating, 1) }} from {{ $vendor->reviews_count }} {{ Str::plural('review', $vendor->reviews_count) }}</span>@endif<span class="inline-flex items-center gap-1"><x-icon name="pin" class="size-4" />{{ $vendor->district }}</span><span>Selling since {{ $vendor->approved_at?->format('M Y') }}</span></p></div>
    </div>
    @if ($vendor->description)<p class="max-w-3xl px-4 pb-5 text-sm whitespace-pre-line text-ink/85 sm:px-6">{{ $vendor->description }}</p>@endif
</div>
