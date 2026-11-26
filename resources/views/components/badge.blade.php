@props(['tone' => 'gray'])
@php
    $tones = [
        'gray' => 'bg-gray-100 text-gray-700 dark:bg-white/8 dark:text-gray-300',
        'amber' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
        'brand' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
        'blue' => 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-400',
        'green' => 'bg-green-50 text-green-700 dark:bg-green-500/15 dark:text-green-400',
        'red' => 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-400',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex h-6 items-center rounded-lg px-2.5 text-xs font-medium whitespace-nowrap '.$tones[$tone]]) }}>{{ $slot }}</span>
