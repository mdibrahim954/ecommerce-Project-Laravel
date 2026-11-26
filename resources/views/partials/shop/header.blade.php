@if (setting('announcement'))
    <div class="bg-brand-600 text-sm text-white">
        <a href="{{ setting('announcement_link') ?: route('shop') }}" class="block px-4 py-2 text-center font-medium hover:underline">{{ setting('announcement') }}</a>
    </div>
@endif

<header class="sticky top-0 z-40 border-b border-line bg-white" x-data="{ open: null, timer: null, show(id) { clearTimeout(this.timer); this.open = id }, hide() { clearTimeout(this.timer); this.timer = setTimeout(() => this.open = null, 120) } }" @keydown.escape.window="open = null">
    <div class="shell relative flex min-h-16 items-center gap-4 xl:min-h-[74px] xl:gap-6">
        <button type="button" class="-ml-2 grid size-11 shrink-0 place-items-center xl:hidden" @click="$store.ui.menu = true" aria-label="Open menu">
            <x-icon name="menu" class="size-6" />
        </button>

        <a href="{{ route('home') }}" class="absolute left-1/2 shrink-0 -translate-x-1/2 xl:static xl:translate-x-0" aria-label="{{ setting('store_name') }} home"><x-logo class="max-[359px]:text-[22px]" /></a>

        <nav aria-label="Main" class="hidden min-w-0 flex-1 xl:block">
            <ul class="flex flex-wrap items-center justify-center gap-x-6 text-[15px] font-medium uppercase 2xl:gap-x-9">
                @foreach ($menu as $item)
                    @continue($item->visibility === 'mobile')
                    @php($children = $item->children->where('visibility', '!=', 'mobile'))
                    <li @class(['relative' => ! $item->isMega()])
                        @if ($children->isNotEmpty()) @mouseenter="show({{ $item->id }})" @mouseleave="hide()" @focusin="show({{ $item->id }})" @focusout="if (! $el.contains($event.relatedTarget)) hide()" @endif>
                        @if ($children->isEmpty())
                            <x-menu-link :item="$item" class="relative block py-6">@include('partials.shop.menu-top-label')</x-menu-link>
                        @else
                            <x-menu-link :item="$item" class="relative block cursor-pointer py-6" ::aria-expanded="open === {{ $item->id }}" aria-haspopup="true" x-on:pointerdown="$el.dataset.touch = $event.pointerType === 'touch' && open !== {{ $item->id }} ? '1' : ''" x-on:click="if ($el.dataset.touch === '1') { $event.preventDefault(); show({{ $item->id }}) }">@include('partials.shop.menu-top-label')</x-menu-link>
                            @if ($item->isMega())
                                <div x-show="open === {{ $item->id }}" x-cloak x-transition.opacity.duration.150ms class="absolute inset-x-0 top-full border-b border-line bg-white normal-case shadow-xl shadow-brand-900/8">
                                    <div class="flex max-h-[calc(100dvh-130px)] flex-wrap gap-x-10 gap-y-8 overflow-y-auto px-10 py-8">
                                        @foreach ($children as $column)
                                            @if ($column->image)
                                                <x-menu-link :item="$column" class="group ml-auto block w-56">
                                                    <img src="{{ $column->imageUrl(480) }}" alt="" loading="lazy" width="224" height="280" class="aspect-[4/5] w-full object-cover object-top">
                                                    <span class="mt-2.5 block font-semibold">@include('partials.shop.menu-label', ['item' => $column])</span>
                                                </x-menu-link>
                                            @else
                                                <div class="min-w-40 flex-1">
                                                    <x-menu-link :item="$column" class="block border-b border-line pb-2.5 font-display font-bold">@include('partials.shop.menu-label', ['item' => $column])</x-menu-link>
                                                    <ul class="mt-2">@foreach ($column->children->where('visibility', '!=', 'mobile') as $link)<li><x-menu-link :item="$link" class="block py-1.5 font-normal">@include('partials.shop.menu-label', ['item' => $link])</x-menu-link></li>@endforeach</ul>
                                                </div>
                                            @endif
                                        @endforeach
                                        @if ($item->image)<img src="{{ $item->imageUrl(480) }}" alt="" loading="lazy" width="224" height="280" class="ml-auto aspect-[4/5] w-56 object-cover object-top">@endif
                                    </div>
                                </div>
                            @else
                                <ul x-show="open === {{ $item->id }}" x-cloak x-transition.opacity.duration.150ms class="absolute top-full left-0 w-60 border border-line bg-white py-3 normal-case shadow-xl shadow-brand-900/8">
                                    @foreach ($children as $child)
                                        @php($grandchildren = $child->children->where('visibility', '!=', 'mobile'))
                                        <li class="group/sub relative" x-data="{ sub: false }" @mouseenter="sub = true" @mouseleave="sub = false" @focusin="sub = true" @focusout="if (! $el.contains($event.relatedTarget)) sub = false">
                                            <x-menu-link :item="$child" class="flex items-center justify-between gap-3 px-5 py-2 font-normal"><span>@include('partials.shop.menu-label', ['item' => $child])</span>@if ($grandchildren->isNotEmpty())<x-icon name="chevron-right" class="size-4" />@endif</x-menu-link>
                                            @if ($grandchildren->isNotEmpty())
                                                <ul x-show="sub" x-cloak class="absolute top-0 left-full w-56 border border-line bg-white py-3 shadow-xl shadow-brand-900/8">
                                                    @foreach ($grandchildren as $grandchild)<li><x-menu-link :item="$grandchild" class="block px-5 py-2 font-normal">@include('partials.shop.menu-label', ['item' => $grandchild])</x-menu-link></li>@endforeach
                                                </ul>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="-mr-2 ml-auto flex shrink-0 items-center xl:ml-0">
            <button type="button" class="grid size-11 place-items-center hover:text-brand-600" @click="$store.ui.search = true" aria-label="Search"><x-icon name="search" class="size-[22px]" /></button>
            <a href="{{ auth()->user()?->isStaff() ? route('admin.dashboard') : route('account.dashboard') }}" class="hidden size-11 place-items-center hover:text-brand-600 sm:grid" aria-label="{{ auth()->check() ? 'My account' : 'Sign in' }}"><x-icon name="user" class="size-[22px]" /></a>
            <a href="{{ route('account.wishlist') }}" class="relative hidden size-11 place-items-center hover:text-brand-600 sm:grid" aria-label="Wishlist">
                <x-icon name="heart" class="size-[22px]" />
                <span x-cloak x-show="$store.wishlist.ids.length" x-text="$store.wishlist.ids.length" class="absolute top-1 right-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-accent px-1 text-[11px] leading-none font-bold text-white"></span>
            </a>
            <button type="button" class="relative grid size-11 place-items-center hover:text-brand-600" @click="$store.ui.cart = true" :aria-label="`Cart, ${$store.cart.count} items`" aria-label="Cart">
                <x-icon name="cart" class="size-[22px]" />
                <span x-text="$store.cart.count" class="absolute top-1 right-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-brand-600 px-1 text-[11px] leading-none font-bold text-white">{{ $cartSummary['count'] }}</span>
            </button>
        </div>
    </div>
</header>
