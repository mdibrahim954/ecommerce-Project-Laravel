@extends('layouts.admin')
@section('title', 'Live chat')
@section('actions')
    <a href="{{ route('admin.chat.visitors') }}" class="btn btn-outline"><x-icon name="eye" /><span x-data><span x-text="$store.chatAlert.online"></span> on the site</span></a>
@endsection

@section('content')
    <div x-data="chatInbox(@js(['base' => url('/admin/chat'), 'selected' => $selected, 'away' => $isAway, 'replies' => $replies]))" class="card grid h-[calc(100dvh-190px)] min-h-[480px] overflow-hidden md:grid-cols-[290px_minmax(0,1fr)] 2xl:grid-cols-[330px_minmax(0,1fr)_300px]">
        {{-- List --}}
        <section class="flex min-h-0 flex-col border-r border-gray-200 max-md:col-span-full dark:border-gray-800" :class="pane !== 'list' && 'max-md:hidden'" aria-label="Chats">
            <div class="space-y-3 border-b border-gray-200 p-4 dark:border-gray-800">
                <button type="button" @click="setAway(! away)" class="flex min-h-10 w-full items-center gap-2.5 rounded-[10px] border border-gray-200 px-3 text-left dark:border-gray-800" :aria-pressed="! away"><span class="size-2.5 rounded-full" :class="away ? 'bg-gray-400' : 'bg-green-500'"></span><span class="flex-1 font-medium" x-text="away ? 'Away' : 'Available'"></span><span class="text-xs text-brand-600 dark:text-brand-300" x-text="away ? 'Go available' : 'Set away'"></span></button>
                <div><label for="chat-search" class="sr-only">Search chats</label><input id="chat-search" type="search" x-model="query" @input.debounce.400ms="poll" placeholder="Name, email or phone" class="field h-10"></div>
                <div class="no-scrollbar flex gap-1 overflow-x-auto" role="group" aria-label="Show">
                    @foreach (['open' => 'Open', 'mine' => 'Mine', 'unassigned' => 'New', 'closed' => 'Closed'] as $key => $label)
                        <button type="button" @click="filter = '{{ $key }}'" :aria-pressed="filter === '{{ $key }}'" class="min-h-9 shrink-0 rounded-lg px-2.5 text-xs font-medium" :class="filter === '{{ $key }}' ? 'bg-brand-600 text-white' : 'hover:bg-gray-100 dark:hover:bg-white/5'">{{ $label }} (<span x-text="counts.{{ $key }}"></span>)</button>
                    @endforeach
                </div>
            </div>
            <ul class="min-h-0 flex-1 divide-y divide-gray-100 overflow-y-auto dark:divide-gray-800">
                <template x-for="chat in list" :key="chat.id">
                    <li><button type="button" @click="select(chat.id)" class="flex w-full items-start gap-3 px-4 py-3 text-left hover:bg-gray-50 dark:hover:bg-white/3" :class="current === chat.id && 'bg-brand-50! dark:bg-brand-500/12!'" :aria-current="current === chat.id">
                        <span class="relative grid size-10 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-semibold text-brand-700"><span x-text="initials(chat.name)"></span><span x-show="chat.online" class="absolute right-0 bottom-0 size-2.5 rounded-full border-2 border-white bg-green-500 dark:border-gray-900"></span></span>
                        <span class="min-w-0 flex-1"><span class="flex items-baseline justify-between gap-2"><span class="truncate font-medium text-gray-800 dark:text-white/90" x-text="chat.name"></span><span class="shrink-0 text-xs text-gray-500" x-text="ago(chat.at)"></span></span><span class="flex items-center justify-between gap-2"><span class="truncate text-xs" :class="chat.unread ? 'font-medium text-gray-800 dark:text-white/90' : 'text-gray-500'" x-text="chat.typing ? 'Typing…' : chat.preview"></span><span x-show="chat.unread" x-text="chat.unread" class="grid h-5 min-w-5 place-items-center rounded-full bg-accent px-1 text-xs font-bold text-white"></span></span><span class="text-xs text-gray-400" x-text="chat.agent ?? 'Nobody yet'"></span></span>
                    </button></li>
                </template>
                <li x-show="! loading && list.length === 0" class="p-8 text-center text-gray-500">No chats here.</li>
            </ul>
        </section>

        {{-- Thread --}}
        <section class="flex min-h-0 min-w-0 flex-col max-md:col-span-full" :class="pane !== 'thread' && 'max-md:hidden'" aria-label="Conversation">
            <div x-show="! current" class="m-auto p-8 text-center text-gray-500"><x-icon name="chat" class="mx-auto size-12 text-brand-300" /><p class="mt-3">Choose a chat to read and reply.</p><p x-show="$store.chatAlert.permission === 'default'" class="mt-4"><button type="button" class="btn btn-outline" @click="$store.chatAlert.allow()"><x-icon name="bell" />Turn on desktop alerts</button></p></div>
            <template x-if="current">
                <div class="flex min-h-0 flex-1 flex-col">
                    <header class="flex flex-wrap items-center gap-2 border-b border-gray-200 p-3 sm:px-4 dark:border-gray-800">
                        <button type="button" class="icon-btn md:hidden" @click="pane = 'list'" aria-label="Back to chats"><x-icon name="chevron-left" /></button>
                        <div class="min-w-0 flex-1 basis-32"><p class="truncate font-semibold text-gray-800 dark:text-white/90" x-text="thread?.name ?? 'Loading…'"></p><p class="truncate text-xs text-gray-500" x-text="! thread ? '' : thread.typing ? 'Typing…' : thread.visitor.online ? 'On the site' + (thread.visitor.page ? ': ' + thread.visitor.page : '') : 'Not on the site now'"></p></div>
                        <label for="assign" class="sr-only">Assigned to</label>
                        <select id="assign" class="field h-9 w-auto max-w-40 px-2 py-1 sm:text-xs" :value="thread?.assigned_to ?? ''" @change="change({ assigned_to: $event.target.value || null })"><option value="">Nobody yet</option>@foreach ($agents as $agent)<option value="{{ $agent->id }}">{{ $agent->name }}</option>@endforeach</select>
                        <button type="button" class="btn btn-outline min-h-9 px-3 py-1" x-show="thread?.open" @click="change({ status: 'closed' })">Close chat</button>
                        <button type="button" class="btn btn-outline min-h-9 px-3 py-1" x-show="thread && ! thread.open" @click="change({ status: 'open' })">Reopen</button>
                        <button type="button" class="icon-btn 2xl:hidden" @click="pane = pane === 'info' ? 'thread' : 'info'" aria-label="Visitor details"><x-icon name="user" /></button>
                    </header>

                    <div id="chat-thread" class="min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-contain bg-gray-50 p-4 dark:bg-gray-950" role="log" aria-live="polite" aria-label="Messages">
                        <template x-for="message in messages" :key="message.id">
                            <div>
                                <p x-show="message.sender === 'system'" class="text-center text-xs text-gray-500" x-text="message.body + ', ' + time(message.at)"></p>
                                <div x-show="message.sender === 'note'" class="mx-auto max-w-md rounded-xl border border-amber-300 bg-amber-50 px-4 py-2.5 text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200"><p class="text-xs font-medium" x-text="'Note by ' + message.name + ', only staff see this'"></p><p class="mt-0.5 wrap-anywhere whitespace-pre-line" x-text="message.body"></p></div>
                                <div x-show="message.sender === 'visitor' || message.sender === 'staff'" class="w-fit max-w-[85%] sm:max-w-[70%]" :class="message.sender === 'staff' ? 'ml-auto' : 'mr-auto'">
                                    <a x-show="message.image" :href="message.image" target="_blank"><img :src="message.image" alt="Photo in chat" loading="lazy" class="max-h-64 rounded-xl"></a>
                                    <p x-show="message.body" class="rounded-2xl px-4 py-2.5 wrap-anywhere whitespace-pre-line" :class="message.sender === 'staff' ? 'rounded-tr-sm bg-brand-600 text-white' : 'rounded-tl-sm bg-white text-gray-800 dark:bg-gray-800 dark:text-white/90'"><template x-for="(piece, index) in pieces(message.body)" :key="index"><span><a x-show="piece.href" :href="piece.href" target="_blank" rel="noopener noreferrer" class="underline" x-text="piece.text"></a><span x-show="! piece.href" x-text="piece.href ? '' : piece.text"></span></span></template></p>
                                    <p class="mt-1 text-xs text-gray-500" :class="message.sender === 'staff' && 'text-right'"><span x-text="(message.sender === 'staff' ? message.name + ', ' : '') + time(message.at)"></span><span x-show="message.sender === 'staff' && message.id <= (thread?.read_up_to ?? 0)">, seen</span></p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <form @submit.prevent="send" class="relative border-t border-gray-200 p-3 sm:p-4 dark:border-gray-800" :class="isNote && 'bg-amber-50 dark:bg-amber-500/10'">
                        <ul x-show="suggestions.length" class="absolute inset-x-3 bottom-full max-h-64 overflow-y-auto rounded-t-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-800 dark:bg-gray-900" aria-label="Quick replies">
                            <template x-for="reply in suggestions" :key="reply.shortcut"><li><button type="button" @click="use(reply)" class="block w-full px-4 py-2.5 text-left hover:bg-gray-50 dark:hover:bg-white/5"><span class="font-medium text-brand-600 dark:text-brand-300" x-text="'/' + reply.shortcut"></span><span class="block truncate text-xs text-gray-500" x-text="reply.body"></span></button></li></template>
                        </ul>
                        <div class="mb-2 flex gap-1" role="group" aria-label="Message type"><button type="button" class="min-h-8 rounded-lg px-3 text-xs font-medium" :class="! isNote ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/12 dark:text-brand-300' : 'text-gray-500'" @click="isNote = false" :aria-pressed="! isNote">Reply</button><button type="button" class="min-h-8 rounded-lg px-3 text-xs font-medium" :class="isNote ? 'bg-amber-200 text-amber-900' : 'text-gray-500'" @click="isNote = true" :aria-pressed="isNote">Private note</button></div>
                        <p x-show="error" x-text="error" class="mb-2 text-sm text-red-600" role="alert"></p>
                        <div x-show="preview && ! isNote" class="relative mb-2 w-fit"><img :src="preview" alt="Photo to send" class="h-20 rounded-lg"><button type="button" @click="clearImage" class="absolute -top-2 -right-2 grid size-7 place-items-center rounded-full bg-gray-900 text-white" aria-label="Remove photo"><x-icon name="close" class="size-4" /></button></div>
                        <div class="flex items-end gap-2">
                            <label x-show="! isNote" class="icon-btn size-11! shrink-0 cursor-pointer has-focus-visible:outline-2"><span class="sr-only">Add a photo</span><x-icon name="image" /><input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick"></label>
                            <label for="reply" class="sr-only">Message</label>
                            <textarea id="reply" x-model="draft" @input="typing" @keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); enter() }" rows="1" maxlength="4000" :placeholder="isNote ? 'Write a note for your team' : 'Write a reply, or / for quick replies'" class="field h-auto! max-h-40 min-h-11 field-sizing-content resize-none"></textarea>
                            <button class="btn btn-primary px-4" :disabled="sending || (! draft.trim() && ! image)"><x-icon name="send" /><span class="max-sm:sr-only" x-text="isNote ? 'Save note' : 'Send'">Send</span></button>
                        </div>
                    </form>
                </div>
            </template>
        </section>

        {{-- Details --}}
        <aside class="min-h-0 space-y-6 overflow-y-auto border-l border-gray-200 bg-white p-5 max-2xl:hidden dark:border-gray-800 dark:bg-gray-900" :class="pane === 'info' && 'max-2xl:fixed! max-2xl:inset-y-0 max-2xl:right-0 max-2xl:z-50 max-2xl:block! max-2xl:w-[320px] max-2xl:max-w-[88vw] max-2xl:shadow-theme-lg'" aria-label="Visitor details" @keydown.escape.window="if (pane === 'info') pane = 'thread'">
            <button type="button" class="icon-btn float-right 2xl:hidden" @click="pane = 'thread'" aria-label="Close details"><x-icon name="close" /></button>
            <template x-if="thread">
                <div class="space-y-6">
                    <div>
                        <span class="grid size-14 place-items-center rounded-full bg-brand-100 font-semibold text-brand-700" x-text="initials(thread.name)"></span>
                        <div x-show="! editing" class="mt-3"><p class="font-semibold text-gray-800 dark:text-white/90" x-text="thread.name"></p><p class="wrap-anywhere" x-text="thread.email ?? 'No email'"></p><p x-text="thread.phone ?? 'No phone'"></p><button type="button" class="mt-1 text-brand-600 hover:underline dark:text-brand-300" @click="editing = true">Edit details</button></div>
                        <form x-show="editing" class="mt-3 space-y-3" @submit.prevent="change({ name: thread.name, email: thread.email || null, phone: thread.phone || null })"><label class="block"><span class="field-label">Name</span><input x-model="thread.name" required maxlength="100" class="field"></label><label class="block"><span class="field-label">Email</span><input type="email" x-model="thread.email" class="field"></label><label class="block"><span class="field-label">Phone</span><input x-model="thread.phone" maxlength="20" class="field"></label><div class="flex gap-2"><button class="btn btn-primary min-h-9 py-1">Save details</button><button type="button" class="btn btn-outline min-h-9 py-1" @click="editing = false; poll()">Cancel</button></div></form>
                    </div>
                    <div x-show="thread.customer"><h2 class="font-semibold text-gray-800 dark:text-white/90">Customer</h2><p><span x-text="thread.customer?.orders"></span> orders. <a x-show="thread.customer?.url" :href="thread.customer?.url" class="text-brand-600 hover:underline dark:text-brand-300">Open profile</a></p>
                        <ul class="mt-2 space-y-2"><template x-for="order in thread.customer?.recent ?? []" :key="order.number"><li><a :href="order.url" class="flex justify-between gap-2 rounded-lg border border-gray-200 px-3 py-2 hover:border-brand-300 dark:border-gray-800"><span><span class="block text-xs font-medium" x-text="order.number"></span><span class="text-xs text-gray-500" x-text="order.status"></span></span><span class="font-medium" x-text="order.total"></span></a></li></template></ul>
                    </div>
                    <div><h2 class="font-semibold text-gray-800 dark:text-white/90">Visit</h2><dl class="mt-2 space-y-2"><div><dt class="text-xs text-gray-500">Page</dt><dd><a :href="thread.visitor.url" target="_blank" class="wrap-anywhere hover:text-brand-600" x-text="thread.visitor.page ?? 'Unknown'"></a></dd></div><div><dt class="text-xs text-gray-500">Device</dt><dd x-text="thread.visitor.device"></dd></div><div><dt class="text-xs text-gray-500">Came from</dt><dd x-text="thread.visitor.referrer || 'Direct'"></dd></div><div><dt class="text-xs text-gray-500">Pages viewed</dt><dd x-text="thread.visitor.page_views"></dd></div><div><dt class="text-xs text-gray-500">IP address</dt><dd x-text="thread.visitor.ip"></dd></div><div x-show="thread.rating"><dt class="text-xs text-gray-500">Rating</dt><dd x-text="thread.rating + ' out of 5'"></dd></div></dl></div>
                    <div class="flex flex-wrap items-center gap-2 border-t border-gray-200 pt-4 dark:border-gray-800">
                        <button type="button" class="btn btn-outline min-h-9 px-3 py-1" @click="change({ blocked: ! thread.visitor.blocked }, '/block')" x-text="thread.visitor.blocked ? 'Unblock visitor' : 'Block visitor'"></button>
                        @if ($canDelete)
                            <button type="button" class="btn btn-outline min-h-9 px-3 py-1 text-red-600!" @click="document.getElementById('delete-chat').showModal()">Delete chat</button>
                            <dialog id="delete-chat" class="m-auto w-full max-w-sm rounded-2xl bg-white p-6 text-gray-700 backdrop:bg-gray-900/50 dark:bg-gray-900 dark:text-gray-300"><h2 class="text-lg font-semibold">Delete this chat?</h2><p class="mt-2">All its messages and photos are deleted. This cannot be undone.</p><form method="POST" :action="`{{ url('/admin/chat') }}/${thread.id}`" class="mt-6 flex justify-end gap-2">@csrf @method('DELETE')<button type="button" class="btn btn-outline" @click="document.getElementById('delete-chat').close()">Cancel</button><button class="btn btn-danger">Delete</button></form></dialog>
                        @endif
                    </div>
                </div>
            </template>
        </aside>
    </div>
@endsection
