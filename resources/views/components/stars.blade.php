@props(['rating' => 0])
<span {{ $attributes->merge(['class' => 'inline-flex gap-0.5 text-amber-500']) }} role="img" aria-label="{{ $rating }} out of 5">
    @for ($star = 1; $star <= 5; $star++)
        <x-icon name="star" :fill="$star <= round($rating) ? 'currentColor' : 'none'" class="size-4" />
    @endfor
</span>
