<header class="sticky top-0 z-30 border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
    <div class="flex h-[76px] items-center gap-3 px-4 md:px-6">
        <button type="button" @click="toggle" class="grid size-11 shrink-0 place-items-center rounded-[10px] border border-gray-200 text-gray-500 hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-white/5" aria-label="Toggle sidebar"><x-icon name="menu" /></button>
        @can('orders')<form action="{{ route('admin.orders.index') }}" class="relative hidden w-full max-w-[430px] md:block" role="search">
            <x-icon name="search" class="absolute top-3 left-4 text-gray-400" />
            <label for="admin-search" class="sr-only">Search orders</label>
            <input id="admin-search" type="search" name="q" placeholder="Search order number, name or phone" class="field pl-12">
        </form>@endcan
        <div class="ml-auto flex items-center gap-2.5">
            <button type="button" @click="$store.theme.toggle()" class="grid size-11 place-items-center rounded-full border border-gray-200 text-gray-500 hover:bg-gray-50 dark:border-gray-800 dark:text-gray-400 dark:hover:bg-white/5" aria-label="Switch light and dark theme"><x-icon name="moon" class="dark:hidden" /><x-icon name="sun" class="hidden dark:block" /></button>
            @can('chat')<a href="{{ route('admin.chat.index') }}" class="relative grid size-11 place-items-center rounded-full border border-gray-200 text-gray-500 hover:bg-gray-50 dark:border-gray-800 dark:text-gray-400 dark:hover:bg-white/5" :aria-label="`Live chat, ${$store.chatAlert.unread} unread`" aria-label="Live chat"><x-icon name="chat" /><span x-cloak x-show="$store.chatAlert.unread" x-text="$store.chatAlert.unread" class="absolute -top-1 -right-1 grid h-5 min-w-5 place-items-center rounded-full bg-accent px-1 text-xs font-bold text-white"></span></a>@endcan
            @can('messages')<a href="{{ route('admin.messages.index') }}" class="relative grid size-11 place-items-center rounded-full border border-gray-200 text-gray-500 hover:bg-gray-50 dark:border-gray-800 dark:text-gray-400 dark:hover:bg-white/5" aria-label="Messages, {{ $badges['unreadMessages'] }} unread"><x-icon name="bell" />@if ($badges['unreadMessages'] > 0)<span class="absolute top-0.5 right-0.5 size-2.5 rounded-full border-2 border-white bg-accent dark:border-gray-900"></span>@endif</a>@endcan
            <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                <button type="button" @click="open = ! open" :aria-expanded="open" class="flex items-center gap-2.5 rounded-full text-left">
                    @if (auth()->user()->avatar)<img src="{{ App\Support\Media::url(auth()->user()->avatar) }}" alt="" class="size-11 rounded-full object-cover">@else<span class="grid size-11 place-items-center rounded-full bg-brand-100 font-semibold text-brand-700">{{ auth()->user()->initials() }}</span>@endif
                    <span class="hidden font-medium whitespace-nowrap lg:block">{{ auth()->user()->name }}</span><x-icon name="chevron-down" class="hidden size-4 lg:block" />
                </button>
                <div x-cloak x-show="open" x-transition.opacity.duration.150ms class="absolute right-0 mt-3 w-64 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
                    <p class="flex items-center justify-between gap-2 px-3 font-medium text-gray-800 dark:text-white/90">{{ auth()->user()->name }}@if ($isVendorPanel)<x-badge tone="brand">Seller</x-badge>@else<x-badge :tone="auth()->user()->role->tone()">{{ auth()->user()->role->label() }}</x-badge>@endif</p><p class="truncate px-3 text-xs text-gray-500">{{ auth()->user()->email }}</p>
                    <div class="mt-3 border-t border-gray-200 pt-2 dark:border-gray-800">
                        <a href="{{ route($isVendorPanel ? 'account.profile' : 'admin.profile.edit') }}" class="menu-item"><x-icon name="user" />Profile</a>
                        @can('settings')<a href="{{ route('admin.settings.edit') }}" class="menu-item"><x-icon name="settings" />Settings</a>@endcan
                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="menu-item w-full"><x-icon name="logout" />Sign out</button></form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>
