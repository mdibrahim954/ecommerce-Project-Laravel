@php($children = $item->children->where('visibility', '!=', 'desktop'))
@if ($children->isEmpty())
    <li><x-menu-link :item="$item" @class(['flex min-h-12 items-center', 'font-medium' => $level === 1])><span>@include('partials.shop.menu-label')</span></x-menu-link></li>
@else
    <li x-data="{ open: false }">
        <div class="flex min-h-12 items-center">
            @if ($item->href())
                <x-menu-link :item="$item" @class(['flex min-h-12 flex-1 items-center', 'font-medium' => $level === 1])><span>@include('partials.shop.menu-label')</span></x-menu-link>
            @else
                <button type="button" class="flex min-h-12 flex-1 items-center text-left font-medium" @click="open = ! open">{{ $item->label }}</button>
            @endif
            <button type="button" class="grid size-12 shrink-0 place-items-center" @click="open = ! open" :aria-expanded="open" aria-expanded="false" aria-label="Show items in {{ $item->label }}"><span class="transition-transform" :class="open && 'rotate-180'"><x-icon name="chevron-down" /></span></button>
        </div>
        <ul x-show="open" x-collapse x-cloak class="mb-2 border-l-2 border-line pl-4">
            @foreach ($children as $child)@include('partials.shop.mobile-menu-item', ['item' => $child, 'level' => $level + 1])@endforeach
        </ul>
    </li>
@endif
