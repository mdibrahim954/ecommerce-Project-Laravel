@extends('layouts.admin')
@section('title', $page->exists ? 'Edit '.$page->title : 'Add page')
@section('back', route('admin.pages.index'))

@section('content')
    <form method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="card grid max-w-4xl gap-5 p-5 sm:grid-cols-2 sm:p-6">
        @csrf
        @if ($page->exists) @method('PUT') @endif
        <x-field name="title" label="Title" required :value="$page->title" />
        <x-field name="slug" label="Link name" :value="$page->slug" hint="Made from the title when left empty." />
        <x-field name="body" label="Content" type="textarea" required :value="$page->body" class="sm:col-span-2" style="height:auto" rows="16" hint="Markdown works here: ## for a heading, - for a list, [text](link) for a link." />
        <div><label for="footer_group" class="field-label">Footer column</label><select id="footer_group" name="footer_group" class="field"><option value="">Not in footer</option>@foreach (['information' => 'Information', 'more' => 'More'] as $value => $label)<option value="{{ $value }}" @selected(old('footer_group', $page->footer_group) === $value)>{{ $label }}</option>@endforeach</select></div>
        <x-field name="sort_order" label="Position" type="number" min="0" :value="$page->sort_order ?? 0" />
        <div class="sm:col-span-2"><x-admin.toggle name="is_active" label="Show in store" :checked="$page->is_active" /></div>
        <div class="sm:col-span-2"><x-seo-fields :model="$page" /></div>
        <div class="sm:col-span-2"><button class="btn btn-primary">Save page</button></div>
    </form>
@endsection
