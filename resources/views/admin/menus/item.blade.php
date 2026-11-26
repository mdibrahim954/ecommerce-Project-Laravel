@php
    $previous = $index > 0 ? $siblings[$index - 1] : null;
    $next = $siblings[$index + 1] ?? null;
    $isHidden = ! $item->isVisible();
@endphp
<li id="item-{{ $item->id }}" class="scroll-mt-28">
    <div class="rounded-xl border border-gray-200 bg-white transition-shadow target:border-brand-600 dark:border-gray-800 dark:bg-gray-900"
        :class="{ 'opacity-40': dragging === {{ $item->id }}, 'shadow-[inset_0_3px_0_var(--color-brand-600)]': over === {{ $item->id }} && zone === 'before', 'shadow-[inset_0_-3px_0_var(--color-brand-600)]': over === {{ $item->id }} && zone === 'after', 'border-brand-600! bg-brand-50! dark:bg-brand-500/12!': over === {{ $item->id }} && zone === 'inside' }"
        @dragover.prevent="hover($event, {{ $item->id }}, {{ $level < App\Models\MenuItem::MAX_DEPTH ? 'true' : 'false' }})" @dragleave="over = null" @drop.prevent="drop({{ $item->id }})">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 p-2.5">
            <span class="hidden size-9 cursor-grab place-items-center text-gray-400 active:cursor-grabbing md:grid" draggable="true" @dragstart="start($event, {{ $item->id }})" @dragend="stop" aria-hidden="true" title="Drag to move"><x-icon name="grip" /></span>
            @if ($item->image)<img src="{{ $item->imageUrl(120) }}" alt="" class="size-9 rounded-md object-cover">@endif
            <div class="min-w-0 flex-1 basis-40">
                <p class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.menus.edit', $item) }}" @class(['font-medium hover:text-brand-600', 'text-gray-800 dark:text-white/90' => ! $isHidden, 'text-gray-400 line-through' => $isHidden])>{{ $item->label }}</a>
                    @if ($item->isMega())<x-badge tone="brand">Mega menu</x-badge>@elseif ($item->children->isNotEmpty() && $level === 1)<x-badge>Sub menu</x-badge>@endif
                    @if ($item->badge)<x-badge tone="red">{{ $item->badge }}</x-badge>@endif
                    @if ($item->visibility !== 'all')<x-badge>{{ App\Models\MenuItem::VISIBILITIES[$item->visibility] }}</x-badge>@endif
                </p>
                <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ App\Models\MenuItem::TYPES[$item->type] }}@if ($item->href()): {{ Str::after($item->href(), url('/')) ?: '/' }}@endif @if ($item->is_active && $isHidden) (hidden in store because its {{ $item->type }} is hidden)@endif</p>
            </div>
            <div class="ml-auto flex flex-wrap items-center max-sm:[&_.icon-btn]:size-8">
                <button type="button" class="icon-btn disabled:opacity-25" @disabled(! $previous) @click="move({{ $item->id }}, {{ $previous?->id ?? 0 }}, 'before')" aria-label="Move {{ $item->label }} up" title="Move up"><x-icon name="arrow-up" class="size-[18px]" /></button>
                <button type="button" class="icon-btn disabled:opacity-25" @disabled(! $next) @click="move({{ $item->id }}, {{ $next?->id ?? 0 }}, 'after')" aria-label="Move {{ $item->label }} down" title="Move down"><x-icon name="arrow-down" class="size-[18px]" /></button>
                <button type="button" class="icon-btn disabled:opacity-25" @disabled(! $parent) @click="move({{ $item->id }}, {{ $parent?->id ?? 0 }}, 'after')" aria-label="Move {{ $item->label }} out one level" title="Out one level"><x-icon name="chevron-left" class="size-[18px]" /></button>
                <button type="button" class="icon-btn disabled:opacity-25" @disabled(! $previous || $level + $item->loadedHeight() > App\Models\MenuItem::MAX_DEPTH) @click="move({{ $item->id }}, {{ $previous?->id ?? 0 }}, 'inside')" aria-label="Move {{ $item->label }} into {{ $previous?->label }}" title="{{ $previous ? 'Into '.$previous->label : 'In one level' }}"><x-icon name="chevron-right" class="size-[18px]" /></button>
                @if ($level < App\Models\MenuItem::MAX_DEPTH)<a href="{{ route('admin.menus.create', ['parent' => $item->id]) }}" class="icon-btn" aria-label="Add inside {{ $item->label }}" title="Add inside"><x-icon name="plus" class="size-[18px]" /></a>@endif
                <form method="POST" action="{{ route('admin.menus.toggle', $item) }}">@csrf @method('PATCH')<button class="icon-btn" aria-label="{{ $item->is_active ? 'Hide' : 'Show' }} {{ $item->label }}" title="{{ $item->is_active ? 'Hide' : 'Show' }}"><x-icon :name="$item->is_active ? 'eye' : 'eye-off'" class="size-[18px]" /></button></form>
                <a href="{{ route('admin.menus.edit', $item) }}" class="icon-btn" aria-label="Edit {{ $item->label }}" title="Edit"><x-icon name="edit" class="size-[18px]" /></a>
                <x-admin.delete :action="route('admin.menus.destroy', $item)" :title="'Remove '.$item->label.'?'" :message="$item->children->isNotEmpty() ? 'Everything inside it is removed from the menu too. Categories and pages themselves are kept.' : 'It is only removed from the menu.'" label="Remove" />
            </div>
        </div>
    </div>
    @if ($item->children->isNotEmpty())
        <ul class="mt-2 ml-4 space-y-2 border-l-2 border-gray-100 pl-3 sm:ml-6 sm:pl-4 dark:border-gray-800">
            @foreach ($item->children as $childIndex => $child)
                @include('admin.menus.item', ['item' => $child, 'siblings' => $item->children, 'index' => $childIndex, 'parent' => $item, 'level' => $level + 1])
            @endforeach
        </ul>
    @endif
</li>
