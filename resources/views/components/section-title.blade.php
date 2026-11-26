@props(['id' => null])
<div class="mb-6 border-b-2 border-line text-center sm:mb-8">
    <h2 @if ($id) id="{{ $id }}" @endif class="-mb-0.5 inline-block border-b-3 border-accent px-1 pb-3 text-xl sm:text-2xl">{{ $slot }}</h2>
</div>
