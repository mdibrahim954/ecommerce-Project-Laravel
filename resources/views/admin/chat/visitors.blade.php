@extends('layouts.admin')
@section('title', 'Live visitors')
@section('actions')<a href="{{ route('admin.chat.index') }}" class="btn btn-outline"><x-icon name="chat" />Open inbox</a>@endsection

@section('content')
    <div x-data="chatVisitors(@js(route('admin.chat.visitors')))">
        <p class="mb-4"><span class="mr-2 inline-block size-2.5 rounded-full bg-green-500"></span><strong x-text="visitors.length"></strong> on the site right now. The list refreshes on its own.</p>
        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <template x-for="visitor in visitors" :key="visitor.id">
                <li class="card flex flex-col p-5">
                    <p class="flex flex-wrap items-center gap-2"><span class="font-semibold text-gray-800 dark:text-white/90" x-text="visitor.name"></span><span x-show="visitor.is_customer"><x-badge tone="brand">Customer</x-badge></span><span x-show="visitor.blocked"><x-badge tone="red">Blocked</x-badge></span></p>
                    <a :href="visitor.url" target="_blank" class="mt-2 line-clamp-2 hover:text-brand-600" x-text="visitor.page"></a>
                    <p class="mt-1 text-xs text-gray-500"><span x-text="visitor.device"></span>, <span x-text="visitor.page_views"></span> pages viewed</p>
                    <p class="text-xs text-gray-500"><span x-text="visitor.referrer ? 'From ' + visitor.referrer : 'Came directly'"></span>, first seen <span x-text="ago(visitor.since)"></span></p>
                    <div class="mt-auto flex gap-2 pt-4">
                        <button type="button" class="btn btn-primary min-h-9 px-4 py-1" x-show="! visitor.blocked && writingTo !== visitor.id" @click="writingTo = visitor.id; body = ''">Start chat</button>
                        <a x-show="visitor.conversation && writingTo !== visitor.id" :href="`{{ url('/admin/chat') }}/${visitor.conversation}`" class="btn btn-outline min-h-9 px-4 py-1">Open chat</a>
                    </div>
                    <form x-show="writingTo === visitor.id" method="POST" :action="`{{ url('/admin/chat/visitors') }}/${visitor.id}`" class="mt-2 space-y-2">@csrf<label class="sr-only" :for="`write-${visitor.id}`">Message</label><textarea :id="`write-${visitor.id}`" name="body" x-model="body" :required="writingTo === visitor.id" rows="3" maxlength="2000" placeholder="Hello! Can I help you find something?" class="field h-auto!"></textarea><div class="flex gap-2"><button class="btn btn-primary min-h-9 py-1">Send</button><button type="button" class="btn btn-outline min-h-9 py-1" @click="writingTo = null">Cancel</button></div></form>
                </li>
            </template>
        </ul>
        <div x-cloak x-show="loaded && visitors.length === 0" class="card"><x-admin.empty icon="users">Nobody is browsing the store at this moment.</x-admin.empty></div>
    </div>
@endsection
