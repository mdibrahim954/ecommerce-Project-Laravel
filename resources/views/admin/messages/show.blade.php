@extends('layouts.admin')
@section('title', $message->subject)
@section('back', route('admin.messages.index'))

@section('content')
    <div class="max-w-3xl space-y-6">
        <article class="card p-5 sm:p-6">
            <p class="font-medium text-gray-800 dark:text-white/90">{{ $message->name }}</p>
            <p class="text-gray-500">{{ $message->email }}@if ($message->phone), {{ $message->phone }}@endif, {{ $message->created_at->format('j M Y, g:i a') }}</p>
            <p class="mt-5 text-base leading-relaxed whitespace-pre-line">{{ $message->message }}</p>
            <div class="mt-6 flex items-center gap-2 border-t border-gray-200 pt-4 dark:border-gray-800"><span class="flex-1 text-gray-500">Delete this message</span><x-admin.delete :action="route('admin.messages.destroy', $message)" title="Delete this message?" /></div>
        </article>
        @if ($message->reply)
            <section class="card border-brand-200! p-5 sm:p-6" aria-label="Reply"><h2 class="card-title">Your reply</h2><p class="text-gray-500">{{ $message->replier?->name ?? 'A former colleague' }}, {{ $message->replied_at->format('j M Y, g:i a') }}</p><p class="mt-4 whitespace-pre-line">{{ $message->reply }}</p></section>
        @endif
        <form method="POST" action="{{ route('admin.messages.reply', $message) }}" class="card space-y-4 p-5 sm:p-6">
            @csrf
            <h2 class="card-title">{{ $message->reply ? 'Reply again' : 'Reply' }}</h2>
            <x-field name="reply" label="Message" type="textarea" required maxlength="5000" style="height:auto" rows="7" hint="Sent by email to {{ $message->email }}." />
            <button class="btn btn-primary"><x-icon name="send" />Send reply</button>
        </form>
    </div>
@endsection
