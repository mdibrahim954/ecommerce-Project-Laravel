@extends('layouts.admin')
@section('title', 'Categories')
@section('actions')<a href="{{ route('admin.categories.create') }}" class="btn btn-primary"><x-icon name="plus" />Add category</a>@endsection

@section('content')
    <div class="card overflow-hidden">
        @if ($categories->isEmpty())
            <x-admin.empty icon="layers">Add your first category to start listing products.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>Category</th><th>Products</th><th>Archive layout</th><th>Home circle</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($categories as $parent)
                        @foreach ([$parent, ...$parent->children] as $category)
                            <tr>
                                <td><span @class(['flex items-center gap-3', 'pl-8' => $category->parent_id])><img src="{{ $category->imageUrl(120) }}" alt="" class="size-10 rounded-full object-cover object-top"><span @class(['text-gray-800 dark:text-white/90', 'font-semibold' => ! $category->parent_id])>{{ $category->name }}</span></span></td>
                                <td>{{ $category->products_count }}</td>
                                <td>{{ $category->layout === 'topbar' ? 'Top filters' : 'Sidebar filters' }}</td>
                                <td>{{ $category->is_featured ? 'Yes' : 'No' }}</td>
                                <td><x-badge :tone="$category->is_active ? 'green' : 'gray'">{{ $category->is_active ? 'Active' : 'Hidden' }}</x-badge></td>
                                <td class="text-right whitespace-nowrap"><a href="{{ route('admin.categories.edit', $category) }}" class="icon-btn" aria-label="Edit {{ $category->name }}"><x-icon name="edit" class="size-[18px]" /></a><x-admin.delete :action="route('admin.categories.destroy', $category)" :title="'Delete '.$category->name.'?'" message="Its sub-categories move to the top level. This cannot be undone." /></td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
@endsection
