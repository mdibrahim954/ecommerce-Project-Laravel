@props(['item'])
@php
    $tones = ['sale' => 'text-sale-deep hover:text-sale', 'brand' => 'text-brand-600 hover:text-brand-700', 'accent' => 'text-accent hover:text-brand-700'];
    $tone = $tones[$item->text_color] ?? 'hover:text-brand-600';
    $attributes = $attributes->class([$tone, 'font-semibold' => $item->text_color !== 'default', 'text-brand-600' => $item->isCurrent() && $item->text_color === 'default']);
@endphp
@if ($item->href())
    <a href="{{ $item->href() }}" @if ($item->opens_new_tab) target="_blank" rel="noopener" @endif @if ($item->isCurrent()) aria-current="page" @endif {{ $attributes }}>{{ $slot }}</a>
@else
    <span {{ $attributes }}>{{ $slot }}</span>
@endif
