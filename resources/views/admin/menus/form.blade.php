@extends('layouts.admin')
@section('title', $item->exists ? 'Edit '.$item->label : 'Add menu item')
@section('back', route('admin.menus.index'))

@php
    $pick = fn (string $key, mixed $fallback = null) => old($key, $item->{$key} ?? $fallback);
@endphp

@section('content')
    <form method="POST" action="{{ $item->exists ? route('admin.menus.update', $item) : route('admin.menus.store') }}" enctype="multipart/form-data" class="grid items-start grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_360px]" x-data="{ type: @js($pick('type', 'custom')), parent: @js((string) $pick('parent_id', '')), layout: @js($pick('layout', 'dropdown')) }">
        @csrf
        @if ($item->exists) @method('PUT') @endif
        <div class="space-y-6">
            <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-label="Link">
                <h2 class="card-title sm:col-span-2">Link</h2>
                <x-field name="label" label="Text" required :value="$item->label" maxlength="60" />
                <div><label for="type" class="field-label">Opens</label><select id="type" name="type" x-model="type" class="field">@foreach (App\Models\MenuItem::TYPES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                <div class="sm:col-span-2" x-show="type === 'category'">
                    <label for="category_id" class="field-label">Category</label>
                    <select id="category_id" name="category_id" class="field" :disabled="type !== 'category'"><option value="">Choose</option>@foreach ($categories as $parent)<option value="{{ $parent->id }}" @selected($pick('category_id') == $parent->id)>{{ $parent->name }}</option>@foreach ($parent->children as $child)<option value="{{ $child->id }}" @selected($pick('category_id') == $child->id)>– {{ $child->name }}</option>@endforeach @endforeach</select>
                </div>
                <div class="sm:col-span-2" x-show="type === 'page'">
                    <label for="page_id" class="field-label">Page</label>
                    <select id="page_id" name="page_id" class="field" :disabled="type !== 'page'"><option value="">Choose</option>@foreach ($pages as $page)<option value="{{ $page->id }}" @selected($pick('page_id') == $page->id)>{{ $page->title }}</option>@endforeach</select>
                </div>
                <div class="sm:col-span-2" x-show="type === 'custom'">
                    <label for="url" class="field-label">Link</label>
                    <input id="url" name="url" value="{{ $pick('url') }}" list="store-links" placeholder="/sale" maxlength="255" class="field" :disabled="type !== 'custom'">
                    <datalist id="store-links"><option value="/">Home</option><option value="/shop">All products</option><option value="/new-in">New in</option><option value="/sale">Sale</option><option value="/contact">Contact</option><option value="/track-order">Track order</option></datalist>
                    <p class="mt-1.5 text-xs text-gray-500">Start with / for a page on this site, or https:// for another site.</p>
                </div>
                <div class="sm:col-span-2" x-show="type !== 'heading'"><x-admin.toggle name="opens_new_tab" label="Open in a new tab" :checked="$item->opens_new_tab" /></div>
            </section>

            <section class="card grid gap-5 p-5 sm:grid-cols-2 sm:p-6" aria-label="Look">
                <h2 class="card-title sm:col-span-2">Look</h2>
                <x-field name="badge" label="Badge" :value="$item->badge" maxlength="20" placeholder="New" />
                <div><label for="badge_color" class="field-label">Badge color</label><select id="badge_color" name="badge_color" class="field">@foreach (App\Models\MenuItem::BADGE_COLORS as $value => $label)<option value="{{ $value }}" @selected($pick('badge_color', 'sale') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="text_color" class="field-label">Text color</label><select id="text_color" name="text_color" class="field">@foreach (App\Models\MenuItem::TEXT_COLORS as $value => $label)<option value="{{ $value }}" @selected($pick('text_color', 'default') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div><label for="visibility" class="field-label">Show on</label><select id="visibility" name="visibility" class="field">@foreach (App\Models\MenuItem::VISIBILITIES as $value => $label)<option value="{{ $value }}" @selected($pick('visibility', 'all') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div class="sm:col-span-2">
                    @if ($item->image)<img src="{{ $item->imageUrl(300) }}" alt="" class="mb-3 h-40 rounded-xl object-cover"><label class="mb-3 flex items-center gap-2.5"><input type="checkbox" name="remove_image" value="1" class="check">Remove this photo</label>@endif
                    <x-field name="image" label="Photo" type="file" accept="image/jpeg,image/png,image/webp" hint="Shown inside a mega menu as a picture tile. JPG, PNG or WebP, up to 4 MB." />
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card space-y-5 p-5 sm:p-6" aria-label="Place in the menu">
                <h2 class="card-title">Place in the menu</h2>
                <div>
                    <label for="parent_id" class="field-label">Inside</label>
                    <select id="parent_id" name="parent_id" x-model="parent" class="field"><option value="">Top level</option>@foreach ($parents as $option)<option value="{{ $option->id }}">{{ $option->parent_id ? '– ' : '' }}{{ $option->label }}</option>@endforeach</select>
                    @error('parent_id')<p class="mt-1.5 text-sm text-sale-deep">{{ $message }}</p>@enderror
                </div>
                <fieldset x-show="parent === ''">
                    <legend class="field-label">Items inside open as</legend>
                    @foreach (['dropdown' => ['Sub menu', 'A short list under the item'], 'mega' => ['Mega menu', 'A wide panel with columns and photos']] as $value => [$label, $hint])
                        <label class="mt-2 flex cursor-pointer gap-3 rounded-xl border border-gray-200 p-4 has-checked:border-brand-600 has-checked:bg-brand-50 dark:border-gray-800 dark:has-checked:bg-brand-500/12"><input type="radio" name="layout" value="{{ $value }}" x-model="layout" class="check mt-0.5"><span><span class="block font-medium text-gray-800 dark:text-white/90">{{ $label }}</span><span class="text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</span></span></label>
                    @endforeach
                </fieldset>
                <x-admin.toggle name="is_active" label="Show in menu" :checked="$item->is_active" />
                <button class="btn btn-primary w-full">{{ $item->exists ? 'Save menu item' : 'Add to menu' }}</button>
            </section>
            @if ($item->exists && $depth < App\Models\MenuItem::MAX_DEPTH)
                <section class="card p-5 sm:p-6" aria-label="Items inside">
                    <h2 class="card-title">Inside {{ $item->label }}</h2>
                    <ul class="mt-3 divide-y divide-gray-100 dark:divide-gray-800">@forelse ($item->children as $child)<li><a href="{{ route('admin.menus.edit', $child) }}" class="flex min-h-11 items-center justify-between hover:text-brand-600">{{ $child->label }}<x-icon name="chevron-right" class="size-4" /></a></li>@empty<li class="py-2 text-gray-500">Nothing yet.</li>@endforelse</ul>
                    <a href="{{ route('admin.menus.create', ['parent' => $item->id]) }}" class="btn btn-outline mt-3 w-full"><x-icon name="plus" />Add inside</a>
                </section>
            @endif
        </div>
    </form>
@endsection
