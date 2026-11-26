{{-- Mobile menu --}}
<div x-cloak x-show="$store.ui.menu" x-trap.noscroll="$store.ui.menu" @keydown.escape.window="$store.ui.menu = false" class="fixed inset-0 z-60 xl:hidden" role="dialog" aria-modal="true" aria-label="Menu">
    <div class="absolute inset-0 bg-ink/50" x-transition.opacity x-show="$store.ui.menu" @click="$store.ui.menu = false"></div>
    <div x-show="$store.ui.menu" x-transition:enter="transition-transform duration-250" x-transition:enter-start="-translate-x-full" x-transition:leave="transition-transform duration-200" x-transition:leave-end="-translate-x-full" class="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col overflow-y-auto bg-white">
        <div class="flex h-16 items-center justify-between border-b border-line px-4">
            <x-logo />
            <button type="button" class="grid size-11 place-items-center" @click="$store.ui.menu = false" aria-label="Close menu"><x-icon name="close" /></button>
        </div>
        <nav class="flex-1 px-4 py-2 text-base" aria-label="Mobile">
            <ul class="divide-y divide-line">
                @foreach ($menu->where('visibility', '!=', 'desktop') as $item)@include('partials.shop.mobile-menu-item', ['item' => $item, 'level' => 1])@endforeach
            </ul>
        </nav>
        <div class="grid grid-cols-2 gap-3 border-t border-line p-4 pb-[calc(1rem+env(safe-area-inset-bottom))]">
            @auth
                <a href="{{ route('account.dashboard') }}" class="btn btn-sm btn-primary">My account</a>
                <a href="{{ route('track') }}" class="btn btn-sm btn-outline">Track order</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-sm btn-primary">Sign in</a>
                <a href="{{ route('register') }}" class="btn btn-sm btn-outline">Register</a>
            @endauth
        </div>
    </div>
</div>

{{-- Search --}}
<div x-cloak x-show="$store.ui.search" x-trap.noscroll="$store.ui.search" @keydown.escape.window="$store.ui.search = false" class="fixed inset-0 z-60" role="dialog" aria-modal="true" aria-label="Search">
    <div class="absolute inset-0 bg-ink/50" @click="$store.ui.search = false"></div>
    <div class="relative max-h-full overflow-y-auto bg-white" x-data="searchBox">
        <div class="shell py-5 lg:py-8">
            <form action="{{ route('search') }}" class="mx-auto flex max-w-3xl items-center gap-3 border-b-2 border-ink focus-within:border-brand-600">
                <x-icon name="search" class="size-6" />
                <label for="site-search" class="sr-only">Search products</label>
                <input id="site-search" type="search" name="q" x-model="query" @input.debounce.300ms="suggest" placeholder="Search kurti, saree, jacket" autocomplete="off" class="min-h-14 min-w-0 flex-1 text-lg focus:outline-none">
                <button type="button" class="grid size-11 place-items-center" @click="$store.ui.search = false" aria-label="Close search"><x-icon name="close" /></button>
            </form>
            <div class="mx-auto max-w-3xl" aria-live="polite">
                <p x-show="searched && ! loading && results.length === 0" class="py-6 text-muted">Nothing matches “<span x-text="searched"></span>”. Try a product type, like shirt or saree.</p>
                <ul class="grid gap-x-6 sm:grid-cols-2" x-show="results.length">
                    <template x-for="result in results" :key="result.url">
                        <li><a :href="result.url" class="flex items-center gap-4 border-b border-line py-3 hover:text-brand-600">
                            <img :src="result.image" alt="" class="h-20 w-15 bg-lavender object-cover">
                            <span><span class="block font-medium" x-text="result.name"></span><span class="text-sm text-muted" x-text="result.category"></span><span class="block text-sm font-semibold text-ink" x-text="result.price"></span></span>
                        </a></li>
                    </template>
                </ul>
                <a x-show="results.length" :href="`{{ route('search') }}?q=${encodeURIComponent(query)}`" class="btn btn-sm btn-outline mt-5">See all results</a>
            </div>
        </div>
    </div>
</div>

{{-- Cart drawer --}}
<div x-cloak x-show="$store.ui.cart" x-trap.noscroll="$store.ui.cart" @keydown.escape.window="$store.ui.cart = false" class="fixed inset-0 z-60" role="dialog" aria-modal="true" aria-label="Cart">
    <div class="absolute inset-0 bg-ink/50" x-show="$store.ui.cart" x-transition.opacity @click="$store.ui.cart = false"></div>
    <div x-show="$store.ui.cart" x-transition:enter="transition-transform duration-250" x-transition:enter-start="translate-x-full" x-transition:leave="transition-transform duration-200" x-transition:leave-end="translate-x-full" class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white">
        <div class="flex h-16 items-center justify-between border-b border-line px-5">
            <h2 class="text-lg">Cart <span class="font-sans font-normal text-muted" x-text="`(${$store.cart.count})`"></span></h2>
            <button type="button" class="-mr-3 grid size-11 place-items-center" @click="$store.ui.cart = false" aria-label="Close cart"><x-icon name="close" /></button>
        </div>
        <template x-if="$store.cart.count === 0">
            <div class="grid flex-1 place-content-center gap-4 p-8 text-center">
                <x-icon name="cart" class="mx-auto size-12 text-brand-300" />
                <p class="text-muted">Your cart is empty.</p>
                <a href="{{ route('shop') }}" class="btn btn-primary">Browse products</a>
            </div>
        </template>
        <template x-if="$store.cart.count > 0">
            <div class="flex min-h-0 flex-1 flex-col">
                <div class="bg-lavender px-5 py-3 text-sm" x-show="$store.cart.free_shipping_min">
                    <p x-show="$store.cart.toFreeShipping > 0">Add <strong x-text="money($store.cart.toFreeShipping)"></strong> more for free delivery</p>
                    <p x-show="$store.cart.toFreeShipping === 0" class="font-medium text-success">Your order ships free</p>
                    <div class="mt-2 h-1.5 bg-line"><div class="h-full bg-brand-600 transition-[width]" :style="`width:${$store.cart.freeShippingProgress}%`"></div></div>
                </div>
                <ul class="flex-1 divide-y divide-line overflow-y-auto px-5">
                    <template x-for="item in $store.cart.items" :key="item.id">
                        <li class="flex gap-4 py-4">
                            <a :href="item.url"><img :src="item.image" alt="" class="h-28 w-21 bg-lavender object-cover"></a>
                            <div class="flex min-w-0 flex-1 flex-col">
                                <a :href="item.url" class="font-medium hover:text-brand-600" x-text="item.name"></a>
                                <span class="text-sm text-muted" x-show="item.options" x-text="item.options"></span>
                                <span class="text-xs text-muted" x-show="item.seller" x-text="`Sold by ${item.seller}`"></span>
                                <span class="text-sm font-semibold" x-text="money(item.price)"></span>
                                <div class="mt-auto flex items-center justify-between pt-2">
                                    @include('partials.shop.quantity')
                                    <button type="button" class="grid size-10 place-items-center text-muted hover:text-sale-deep" @click="$store.cart.remove(item)" :aria-label="`Remove ${item.name}`"><x-icon name="trash" /></button>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>
                <div class="border-t border-line p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]">
                    <p class="flex justify-between text-base font-semibold"><span>Subtotal</span><span x-text="money($store.cart.subtotal)"></span></p>
                    <p class="mt-1 text-sm text-muted">Delivery is calculated at checkout.</p>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <a href="{{ route('cart') }}" class="btn btn-outline">View cart</a>
                        <a href="{{ route('checkout') }}" class="btn btn-primary">Checkout</a>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>

{{-- Toasts --}}
<div class="pointer-events-none fixed inset-x-4 bottom-20 z-70 flex flex-col items-center gap-2 lg:bottom-6" role="status" aria-live="polite">
    <template x-for="toast in $store.toast.items" :key="toast.id">
        <div class="pointer-events-auto flex items-center gap-3 rounded-md px-4 py-3 text-sm font-medium text-white shadow-lg" :class="toast.tone === 'error' ? 'bg-sale-deep' : 'bg-ink'">
            <span x-text="toast.message"></span>
            <button type="button" @click="$store.toast.dismiss(toast.id)" aria-label="Dismiss"><x-icon name="close" class="size-4" /></button>
        </div>
    </template>
</div>

{{-- Mobile bottom bar --}}
<nav class="fixed inset-x-0 bottom-0 z-40 grid h-[calc(4rem+env(safe-area-inset-bottom))] grid-cols-4 border-t pb-[env(safe-area-inset-bottom)] border-line bg-white text-xs font-medium lg:hidden" aria-label="Quick links">
    <a href="{{ route('shop') }}" class="flex flex-col items-center justify-center gap-1"><x-icon name="grid" />Shop</a>
    <button type="button" class="flex flex-col items-center justify-center gap-1" @click="$store.ui.cart = true">
        <span class="relative"><x-icon name="cart" /><span x-text="$store.cart.count" class="absolute -top-2 -right-2.5 grid h-4 min-w-4 place-items-center rounded-full bg-brand-600 px-1 text-[10px] leading-none font-bold text-white">{{ $cartSummary['count'] }}</span></span>Cart
    </button>
    <a href="{{ route('account.dashboard') }}" class="flex flex-col items-center justify-center gap-1"><x-icon name="user" />Account</a>
    <button type="button" class="flex flex-col items-center justify-center gap-1" @click="$store.ui.search = true"><x-icon name="search" />Search</button>
</nav>

@if (setting('whatsapp'))
    <a href="https://wa.me/{{ setting('whatsapp') }}" target="_blank" rel="noopener noreferrer" class="fixed left-4 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-30 grid size-13 place-items-center rounded-full bg-success text-white shadow-lg hover:bg-green-700 lg:bottom-6 lg:left-6" :class="$store.ui.bar && '-translate-y-19'" aria-label="Chat on WhatsApp"><x-icon name="whatsapp" class="size-7" /></a>
@endif
