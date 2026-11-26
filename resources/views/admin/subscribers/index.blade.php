@extends('layouts.admin')
@section('title', 'Subscribers')

@section('content')
    <div class="card overflow-hidden">
        @if ($subscribers->isEmpty())
            <x-admin.empty icon="mail">People who join the newsletter will show here.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table"><thead><tr><th>Email</th><th>Joined</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>@foreach ($subscribers as $subscriber)<tr><td class="text-gray-800 dark:text-white/90">{{ $subscriber->email }}</td><td>{{ $subscriber->created_at->format('j M Y') }}</td><td class="text-right"><x-admin.delete :action="route('admin.subscribers.destroy', $subscriber)" :title="'Remove '.$subscriber->email.'?'" label="Remove" /></td></tr>@endforeach</tbody></table></div>
        @endif
    </div>
    <div class="mt-6">{{ $subscribers->links('partials.pagination') }}</div>
@endsection
