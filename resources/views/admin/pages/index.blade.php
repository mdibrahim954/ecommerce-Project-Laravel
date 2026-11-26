@extends('layouts.admin')
@section('title', 'Pages')
@section('actions')<a href="{{ route('admin.pages.create') }}" class="btn btn-primary"><x-icon name="plus" />Add page</a>@endsection

@section('content')
    <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="table">
        <thead><tr><th>Title</th><th>Footer column</th><th>Updated</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>@foreach ($pages as $page)<tr><td><a href="{{ route('admin.pages.edit', $page) }}" class="font-medium text-gray-800 hover:text-brand-600 dark:text-white/90">{{ $page->title }}</a><span class="block text-xs text-gray-500">/page/{{ $page->slug }}</span></td><td>{{ $page->footer_group ? ucfirst($page->footer_group) : 'Not in footer' }}</td><td>{{ $page->updated_at->format('j M Y') }}</td><td><x-badge :tone="$page->is_active ? 'green' : 'gray'">{{ $page->is_active ? 'Active' : 'Hidden' }}</x-badge></td><td class="text-right whitespace-nowrap"><a href="{{ route('page.show', $page) }}" target="_blank" class="icon-btn" aria-label="View {{ $page->title }}"><x-icon name="eye" class="size-[18px]" /></a><a href="{{ route('admin.pages.edit', $page) }}" class="icon-btn" aria-label="Edit {{ $page->title }}"><x-icon name="edit" class="size-[18px]" /></a><x-admin.delete :action="route('admin.pages.destroy', $page)" :title="'Delete '.$page->title.'?'" /></td></tr>@endforeach</tbody>
    </table></div></div>
@endsection
