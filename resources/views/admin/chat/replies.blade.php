@extends('layouts.admin')
@section('title', 'Quick replies')

@section('content')
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <div class="card divide-y divide-gray-100 dark:divide-gray-800">
            @forelse ($replies as $reply)
                <div class="p-5 sm:px-6" x-data="{ editing: false }">
                    <div x-show="! editing" class="flex items-start gap-4"><div class="min-w-0 flex-1"><p class="font-medium text-brand-600 dark:text-brand-300">/{{ $reply->shortcut }}</p><p class="mt-1 whitespace-pre-line">{{ $reply->body }}</p></div><div class="flex"><button type="button" class="icon-btn" @click="editing = true" aria-label="Edit /{{ $reply->shortcut }}"><x-icon name="edit" class="size-[18px]" /></button><x-admin.delete :action="route('admin.chat.replies.destroy', $reply)" :title="'Remove /'.$reply->shortcut.'?'" label="Remove" /></div></div>
                    <form x-cloak x-show="editing" method="POST" action="{{ route('admin.chat.replies.update', $reply) }}" class="space-y-3">@csrf @method('PUT')<label class="block"><span class="field-label">Shortcut</span><input name="shortcut" value="{{ $reply->shortcut }}" required maxlength="30" class="field"></label><label class="block"><span class="field-label">Reply</span><textarea name="body" required rows="3" maxlength="2000" class="field h-auto!">{{ $reply->body }}</textarea></label><div class="flex gap-2"><button class="btn btn-primary min-h-9 py-1">Save quick reply</button><button type="button" class="btn btn-outline min-h-9 py-1" @click="editing = false">Cancel</button></div></form>
                </div>
            @empty
                <x-admin.empty icon="chat">Save answers you send often, then type / in a chat to use them.</x-admin.empty>
            @endforelse
        </div>
        <form method="POST" action="{{ route('admin.chat.replies.store') }}" class="card space-y-4 p-5 sm:p-6">
            @csrf
            <h2 class="card-title">Add quick reply</h2>
            <x-field name="shortcut" label="Shortcut" required maxlength="30" placeholder="delivery" hint="Type / and this word in a chat." />
            <x-field name="body" label="Reply" type="textarea" required maxlength="2000" style="height:auto" rows="5" hint="{name} is replaced with the visitor's name." />
            <button class="btn btn-primary w-full">Add quick reply</button>
        </form>
    </div>
@endsection
