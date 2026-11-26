@extends('layouts.admin')
@section('title', 'Messages')

@section('content')
    <div class="card overflow-hidden">
        @if ($messages->isEmpty())
            <x-admin.empty icon="mail">Messages from the contact page will show here.</x-admin.empty>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">@foreach ($messages as $message)<li><a href="{{ route('admin.messages.show', $message) }}" class="flex flex-wrap items-center gap-x-5 gap-y-1 px-5 py-4 hover:bg-gray-50 sm:px-6 dark:hover:bg-white/3">@unless ($message->read_at)<span class="size-2.5 rounded-full bg-accent"><span class="sr-only">Unread</span></span>@endunless<span @class(['w-44', 'font-semibold text-gray-800 dark:text-white/90' => ! $message->read_at])>{{ $message->name }}</span><span class="min-w-0 flex-1 truncate">{{ $message->subject }}</span>@if ($message->replied_at)<x-badge tone="green">Replied</x-badge>@endif<span class="text-xs text-gray-500">{{ $message->created_at->diffForHumans() }}</span></a></li>@endforeach</ul>
        @endif
    </div>
    <div class="mt-6">{{ $messages->links('partials.pagination') }}</div>
@endsection
