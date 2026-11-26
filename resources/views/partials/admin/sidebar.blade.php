<div x-cloak x-show="sidebar" x-transition.opacity class="fixed inset-0 z-40 bg-gray-900/50 xl:hidden" @click="sidebar = false"></div>
<aside aria-label="Admin" class="fixed inset-y-0 left-0 z-50 flex w-[290px] max-w-[86vw] -translate-x-full flex-col border-r border-gray-200 bg-white px-5 transition-[width,transform] duration-300 xl:sticky xl:top-0 xl:h-screen xl:translate-x-0 dark:border-gray-800 dark:bg-gray-900" :class="{ 'translate-x-0!': sidebar, 'xl:w-[90px]!': collapsed }" @keydown.escape.window="sidebar = false">
    <div class="flex h-[76px] shrink-0 items-center text-gray-900 dark:text-white" :class="collapsed && 'xl:justify-center'">
        <a href="{{ route($homeRoute) }}" :class="collapsed && 'xl:hidden'" aria-label="Panel home"><x-logo /></a>
        <a href="{{ route($homeRoute) }}" class="hidden" :class="collapsed && 'xl:block!'" aria-label="Panel home"><img src="{{ asset('images/favicon.svg') }}" alt="" class="size-8"></a>
        <button type="button" class="icon-btn ml-auto xl:hidden" @click="sidebar = false" aria-label="Close sidebar"><x-icon name="close" /></button>
    </div>
    <nav class="no-scrollbar flex-1 overflow-y-auto pb-6" aria-label="Admin sections">
        @foreach ($navigation as $group => $entries)
            <h2 class="mt-4 mb-3 text-xs text-gray-500 dark:text-gray-400" :class="collapsed && 'xl:text-center'">{{ $group }}</h2>
            <ul class="space-y-1">
                @foreach ($entries as $entry)
                    @if (isset($entry['children']))
                        @php($isOpen = collect($entry['children'])->contains(fn ($child) => request()->routeIs($child['active'])) || request()->routeIs('admin.'.strtolower($entry['label']).'.*'))
                        <li x-data="{ open: @js($isOpen) }">
                            <button type="button" @click="if (collapsed && window.innerWidth >= 1280) { toggle(); open = true } else { open = ! open }" :aria-expanded="open && ! collapsed" aria-controls="nav-{{ Str::slug($entry['label']) }}" @class(['menu-item w-full', 'menu-item-active' => $isOpen]) :class="collapsed && 'xl:justify-center'" title="{{ $entry['label'] }}">
                                <x-icon :name="$entry['icon']" class="size-[22px] shrink-0" /><span :class="collapsed && 'xl:hidden'">{{ $entry['label'] }}</span>
                                <span class="ml-auto flex items-center gap-2" :class="collapsed && 'xl:ml-0'">
                                    @if (($entry['badge'] ?? null) === 'unreadChats')<span x-cloak x-show="$store.chatAlert.unread" x-text="$store.chatAlert.unread" class="rounded-full bg-accent px-2 text-xs leading-5 font-medium text-white" :class="collapsed && 'xl:absolute xl:top-0 xl:right-0'"></span>@elseif (isset($entry['badge']) && $badges[$entry['badge']] > 0)<span class="rounded-full bg-brand-600 px-2 text-xs leading-5 font-medium text-white" :class="collapsed && 'xl:hidden'">{{ $badges[$entry['badge']] }}</span>@endif
                                    <span class="transition-transform" :class="{ 'rotate-180': open, 'xl:hidden': collapsed }"><x-icon name="chevron-down" class="size-4" /></span>
                                </span>
                            </button>
                            <ul id="nav-{{ Str::slug($entry['label']) }}" x-show="open" x-collapse @unless ($isOpen) x-cloak @endunless class="mt-1 space-y-1 pl-9" :class="collapsed && 'xl:hidden'">
                                @foreach ($entry['children'] as $child)
                                    <li><a href="{{ route($child['route']) }}" @if (request()->routeIs($child['active'])) aria-current="page" @endif @class(['menu-item', 'menu-item-active' => request()->routeIs($child['active'])])>{{ $child['label'] }}</a></li>
                                @endforeach
                            </ul>
                        </li>
                    @else
                        @php($badge = isset($entry['badge']) ? $badges[$entry['badge']] : 0)
                        <li><a href="{{ route($entry['route']) }}" @if (request()->routeIs($entry['active'])) aria-current="page" @endif @class(['menu-item', 'menu-item-active' => request()->routeIs($entry['active'])]) :class="collapsed && 'xl:justify-center'" title="{{ $entry['label'] }}">
                            <x-icon :name="$entry['icon']" class="size-[22px] shrink-0" /><span :class="collapsed && 'xl:hidden'">{{ $entry['label'] }}</span>
                            @if ($badge > 0)<span class="ml-auto rounded-full bg-brand-600 px-2 text-xs leading-5 font-medium text-white" :class="collapsed && 'xl:hidden'">{{ $badge }}</span>@endif
                        </a></li>
                    @endif
                @endforeach
            </ul>
        @endforeach
    </nav>
    <div class="border-t border-gray-200 py-4 dark:border-gray-800">
        <a href="{{ route('home') }}" class="menu-item" :class="collapsed && 'xl:justify-center'" title="View store"><x-icon name="external" class="size-[22px]" /><span :class="collapsed && 'xl:hidden'">View store</span></a>
    </div>
</aside>
