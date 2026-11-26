@props(['value'])
@if ($value !== null)
    <x-badge :tone="$value >= 0 ? 'green' : 'red'" class="gap-1 text-sm"><x-icon :name="$value >= 0 ? 'arrow-up' : 'arrow-down'" class="size-3.5" />{{ abs($value) }}%<span class="sr-only">{{ $value >= 0 ? 'up' : 'down' }} on last month</span></x-badge>
@endif
