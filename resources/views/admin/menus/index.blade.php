@extends('layouts.admin')
@section('title', 'Header menu')
@section('actions')
    <a href="{{ route('home') }}" target="_blank" class="btn btn-outline"><x-icon name="external" />See in store</a>
    <a href="{{ route('admin.menus.create') }}" class="btn btn-primary"><x-icon name="plus" />Add menu item</a>
@endsection

@section('content')
    <div class="grid items-start grid-cols-1 gap-6 xl:grid-cols-[320px_minmax(0,1fr)]">
        <aside class="space-y-4" aria-label="Quick add">
            <form method="POST" action="{{ route('admin.menus.store-many') }}" class="card" x-data="{ open: 'categories' }">
                @csrf
                <h2 class="card-title p-5 pb-3">Quick add</h2>
                @foreach (['categories' => 'Categories', 'pages' => 'Pages'] as $key => $label)
                    <div class="border-t border-gray-200 dark:border-gray-800">
                        <button type="button" class="flex min-h-12 w-full items-center justify-between px-5 font-medium" @click="open = open === '{{ $key }}' ? null : '{{ $key }}'" :aria-expanded="open === '{{ $key }}'">{{ $label }}<span class="transition-transform" :class="open === '{{ $key }}' && 'rotate-180'"><x-icon name="chevron-down" class="size-4" /></span></button>
                        <div x-show="open === '{{ $key }}'" x-collapse @if ($key !== 'categories') x-cloak @endif>
                            <div class="max-h-72 space-y-1 overflow-y-auto px-5 pb-4">
                                @if ($key === 'categories')
                                    @foreach ($categories as $parent)
                                        <label class="flex min-h-9 items-center gap-2.5"><input type="checkbox" name="categories[]" value="{{ $parent->id }}" class="check">{{ $parent->name }}</label>
                                        @foreach ($parent->children as $child)<label class="flex min-h-9 items-center gap-2.5 pl-6"><input type="checkbox" name="categories[]" value="{{ $child->id }}" class="check">{{ $child->name }}</label>@endforeach
                                    @endforeach
                                @else
                                    @foreach ($pages as $page)<label class="flex min-h-9 items-center gap-2.5"><input type="checkbox" name="pages[]" value="{{ $page->id }}" class="check">{{ $page->title }}</label>@endforeach
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
                <div class="space-y-4 border-t border-gray-200 p-5 dark:border-gray-800">
                    <label class="flex items-start gap-2.5"><input type="checkbox" name="with_children" value="1" class="check mt-0.5"><span>Also add sub-categories as a sub menu</span></label>
                    <button class="btn btn-primary w-full">Add to menu</button>
                </div>
            </form>
            <div class="card space-y-2 p-5 text-gray-500 dark:text-gray-400">
                <h2 class="font-medium text-gray-800 dark:text-white/90">How the menu works</h2>
                <p><strong>Sub menu:</strong> add items inside a top item.</p>
                <p><strong>Mega menu:</strong> edit a top item and choose “Mega menu”. Each item inside becomes a column, and the items inside that become its links. An item with a photo becomes a picture tile.</p>
                <p>Drag the handle to reorder, or use the arrows.</p>
            </div>
        </aside>

        <section class="card p-4 sm:p-6" aria-label="Menu items" x-data="menuTree(@js(url('/admin/menus')))">
            @if ($items->isEmpty())
                <x-admin.empty icon="menu">The header menu is empty. Add an item to start.</x-admin.empty>
            @else
                <ul class="space-y-2">
                    @foreach ($items as $index => $item)
                        @include('admin.menus.item', ['item' => $item, 'siblings' => $items, 'index' => $index, 'parent' => null, 'grandparent' => null, 'level' => 1])
                    @endforeach
                </ul>
            @endif
            <form x-ref="place" method="POST" class="hidden">@csrf @method('PATCH')<input type="hidden" name="target_id" x-ref="target"><input type="hidden" name="position" x-ref="position"></form>
        </section>
    </div>
@endsection
