<section x-data="liveChat(@js([
    'csrf' => csrf_token(),
    'signedIn' => auth()->check(),
    'routes' => ['visit' => route('chat.visit'), 'state' => route('chat.state'), 'messages' => route('chat.messages'), 'typing' => route('chat.typing'), 'close' => route('chat.close'), 'rate' => route('chat.rate')],
]))" x-cloak x-show="enabled" aria-label="Live chat" @keydown.escape="open && hide()">
    {{-- Teaser for a message that arrived while the chat was closed --}}
    <div x-show="teaser && ! open" x-transition class="fixed right-4 bottom-[calc(8.75rem+env(safe-area-inset-bottom))] z-45 w-72 max-w-[calc(100vw-2rem)] rounded-xl border border-line bg-white p-4 shadow-xl lg:right-6 lg:bottom-24" role="status">
        <button type="button" class="absolute top-1.5 right-1.5 grid size-8 place-items-center text-muted hover:text-ink" @click="teaser = null" aria-label="Dismiss"><x-icon name="close" class="size-4" /></button>
        <button type="button" class="block w-full pr-6 text-left" @click="show"><span class="block text-sm font-semibold" x-text="teaser?.name"></span><span class="mt-1 line-clamp-3 text-sm" x-text="teaser?.body || 'Sent you a photo'"></span><span class="mt-2 block text-sm font-semibold text-brand-600">Reply</span></button>
    </div>

    {{-- Launcher --}}
    <button type="button" x-ref="launcher" x-show="! open" @click="show" :class="$store.ui.bar && '-translate-y-19'" class="transition-transform fixed right-4 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-45 flex h-13 items-center gap-2.5 rounded-full bg-brand-600 px-4 font-semibold text-white shadow-lg hover:bg-brand-700 lg:right-6 lg:bottom-6 lg:px-5" aria-label="{{ setting('chat_title') }}">
        <span class="relative"><x-icon name="chat" class="size-6" /><span class="absolute -top-1 -right-1 size-2.5 rounded-full border-2 border-brand-600" :class="online ? 'bg-green-400' : 'bg-gray-300'"></span></span>
        <span class="hidden sm:inline">{{ setting('chat_title') }}</span>
        <span x-show="unread" x-text="unread" class="absolute -top-1.5 -right-1 grid h-5 min-w-5 place-items-center rounded-full bg-sale-deep px-1 text-xs leading-none font-bold text-white"></span>
    </button>

    {{-- Window --}}
    <div x-show="open" x-transition.opacity.duration.150ms role="dialog" aria-label="{{ setting('chat_title') }}" class="fixed inset-0 z-70 flex flex-col bg-white sm:inset-auto sm:right-6 sm:bottom-6 sm:h-[min(620px,calc(100dvh-3rem))] sm:w-[380px] sm:overflow-hidden sm:rounded-2xl sm:border sm:border-line sm:shadow-2xl">
        <header class="flex items-center gap-3 bg-brand-600 px-4 py-3.5 text-white">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-white/15"><x-icon name="chat" /></span>
            <div class="min-w-0 flex-1"><h2 class="truncate text-base" x-text="conversation?.agent ?? @js(setting('chat_title'))"></h2><p class="flex items-center gap-1.5 text-sm"><span class="size-2 rounded-full" :class="online ? 'bg-green-400' : 'bg-gray-300'"></span><span x-text="conversation?.typing ? 'Typing…' : online ? 'Online now' : 'Away, leave a message'"></span></p></div>
            <button type="button" x-show="conversation?.open" @click="end" class="min-h-10 rounded px-2 text-sm hover:bg-white/15">End chat</button>
            <button type="button" @click="hide" class="grid size-10 place-items-center rounded hover:bg-white/15" aria-label="Close chat window"><x-icon name="chevron-down" /></button>
        </header>

        <div x-ref="list" class="flex-1 space-y-3 overflow-y-auto overscroll-contain bg-lavender p-4" role="log" aria-live="polite" aria-label="Messages">
            <p class="mr-auto w-fit max-w-[85%] rounded-2xl rounded-tl-sm bg-white px-3.5 py-2.5 text-sm" x-text="online ? @js(setting('chat_welcome')) : @js(setting('chat_offline'))"></p>
            <template x-for="message in messages" :key="message.id">
                <div>
                    <p x-show="message.sender === 'system'" class="text-center text-xs text-muted" x-text="message.body"></p>
                    <div x-show="message.sender !== 'system'" class="w-fit max-w-[85%]" :class="message.sender === 'visitor' ? 'ml-auto' : 'mr-auto'">
                        <p x-show="message.sender === 'staff'" class="mb-1 text-xs text-muted" x-text="message.name"></p>
                        <a x-show="message.image" :href="message.image" target="_blank" rel="noopener"><img :src="message.image" alt="Photo in chat" loading="lazy" class="max-h-56 rounded-xl"></a>
                        <p x-show="message.body" class="rounded-2xl px-3.5 py-2.5 text-sm wrap-anywhere whitespace-pre-line" :class="message.sender === 'visitor' ? 'rounded-tr-sm bg-brand-600 text-white' : 'rounded-tl-sm bg-white'"><template x-for="(piece, index) in pieces(message.body)" :key="index"><span><a x-show="piece.href" :href="piece.href" target="_blank" rel="noopener nofollow" class="underline" x-text="piece.text"></a><span x-show="! piece.href" x-text="piece.href ? '' : piece.text"></span></span></template></p>
                        <p class="mt-1 text-[11px] text-muted" :class="message.sender === 'visitor' && 'text-right'"><span x-text="time(message.at)"></span><span x-show="message.sender === 'visitor' && message.id <= (conversation?.read_up_to ?? 0)">, seen</span></p>
                    </div>
                </div>
            </template>
            <div x-show="conversation && ! conversation.open" class="rounded-xl bg-white p-4 text-center text-sm">
                <p class="font-semibold" x-text="conversation?.rating ? 'Thank you for your rating' : 'How was this chat?'"></p>
                <div class="mt-2 flex justify-center gap-1 text-amber-500">
                    @for ($star = 1; $star <= 5; $star++)<button type="button" class="grid size-10 place-items-center" @click="rate({{ $star }})" aria-label="{{ $star }} out of 5"><span :class="(conversation?.rating ?? 0) >= {{ $star }} && '[&>svg]:fill-current'"><x-icon name="star" class="size-6" /></span></button>@endfor
                </div>
                <p class="mt-1 text-muted">Write again any time to reopen it.</p>
            </div>
        </div>

        <form @submit.prevent="send" class="border-t border-line p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
            <div x-show="needsDetails" class="mb-3 grid gap-2">
                <label class="sr-only" for="chat-name">Your name</label><input id="chat-name" x-model="details.name" :required="needsDetails" maxlength="100" autocomplete="name" placeholder="Your name" class="field min-h-11 py-2">
                <div class="grid grid-cols-2 gap-2"><div><label class="sr-only" for="chat-phone">Mobile number</label><input id="chat-phone" x-model="details.phone" type="tel" autocomplete="tel" placeholder="Mobile number" class="field min-h-11 px-3 py-2"></div><div><label class="sr-only" for="chat-email">Email</label><input id="chat-email" x-model="details.email" type="email" autocomplete="email" placeholder="Email" class="field min-h-11 px-3 py-2"></div></div>
            </div>
            <p x-show="error" x-text="error" class="mb-2 text-sm text-sale-deep" role="alert"></p>
            <div x-show="preview" class="relative mb-2 w-fit"><img :src="preview" alt="Photo to send" class="h-20 rounded-lg"><button type="button" @click="clearImage" class="absolute -top-2 -right-2 grid size-7 place-items-center rounded-full bg-ink text-white" aria-label="Remove photo"><x-icon name="close" class="size-4" /></button></div>
            <div class="flex items-end gap-2">
                <label class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-md text-muted hover:bg-lavender hover:text-brand-600 has-focus-visible:outline-2"><span class="sr-only">Add a photo</span><x-icon name="image" /><input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pick"></label>
                <label for="chat-draft" class="sr-only">Message</label>
                <textarea id="chat-draft" x-ref="draft" x-model="draft" @input="typing" @keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); send() }" rows="1" maxlength="2000" placeholder="Write a message" class="field max-h-32 min-h-11 field-sizing-content resize-none py-2.5"></textarea>
                <button class="grid size-11 shrink-0 place-items-center rounded-md bg-brand-600 text-white hover:bg-brand-700 disabled:opacity-40" :disabled="sending || (! draft.trim() && ! image)" aria-label="Send"><x-icon name="send" /></button>
            </div>
        </form>
    </div>
</section>
