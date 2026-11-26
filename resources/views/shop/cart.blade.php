@extends('layouts.shop')
@section('robots', 'noindex, nofollow')
@section('title', 'Cart')

@section('content')
    <div class="shell py-8" x-data="{ code: '' }">
        <h1 class="text-2xl sm:text-3xl">Cart</h1>
        <div x-show="$store.cart.count === 0" x-cloak class="mt-6 grid place-items-center gap-4 bg-lavender px-6 py-20 text-center">
            <x-icon name="cart" class="size-12 text-brand-400" /><p class="text-lg font-medium">Your cart is empty.</p><a href="{{ route('shop') }}" class="btn btn-primary">Browse products</a>
        </div>
        <div x-show="$store.cart.count > 0" class="mt-6 grid gap-10 lg:grid-cols-[1fr_380px]">
            <ul class="divide-y divide-line border-y border-line">
                <template x-for="item in $store.cart.items" :key="item.id">
                    <li class="flex gap-4 py-5 sm:gap-6">
                        <a :href="item.url" class="shrink-0"><img :src="item.image" alt="" class="h-36 w-27 bg-lavender object-cover"></a>
                        <div class="flex min-w-0 flex-1 flex-col gap-1 sm:flex-row sm:gap-6">
                            <div class="flex-1">
                                <a :href="item.url" class="font-medium hover:text-brand-600" x-text="item.name"></a>
                                <p class="text-sm text-muted" x-show="item.options" x-text="item.options"></p>
                                <p class="text-xs text-muted" x-show="item.seller" x-text="`Sold by ${item.seller}`"></p>
                                <p class="mt-1 flex gap-2 text-sm"><span class="font-semibold" x-text="money(item.price)"></span><span x-show="item.regular_price > item.price" class="text-muted line-through" x-text="money(item.regular_price)"></span></p>
                                <p x-show="item.quantity > item.max" class="mt-1 text-sm text-sale-deep" x-text="item.max > 0 ? `Only ${item.max} left. Lower the quantity.` : 'Sold out. Remove it to check out.'"></p>
                                <button type="button" class="mt-2 text-sm text-muted underline hover:text-sale-deep" @click="$store.cart.remove(item)">Remove</button>
                            </div>
                            <div class="mt-auto flex items-center justify-between gap-6 sm:mt-0 sm:flex-col sm:items-end sm:justify-start">
                                @include('partials.shop.quantity')
                                <span class="font-semibold" x-text="money(item.total)"></span>
                            </div>
                        </div>
                    </li>
                </template>
            </ul>
            <aside class="self-start bg-lavender p-6" aria-label="Order summary">
                <h2 class="text-lg">Order summary</h2>
                <form class="mt-4" @submit.prevent="$store.cart.applyCoupon(code)" x-show="! $store.cart.coupon">
                    <label for="coupon" class="field-label">Coupon code</label>
                    <div class="flex gap-2"><input id="coupon" x-model="code" class="field min-h-11 uppercase" autocomplete="off" required><button class="btn btn-dark min-h-11 px-5 py-2">Apply</button></div>
                    <p class="mt-2 text-sm text-sale-deep" x-show="$store.cart.couponError" x-text="$store.cart.couponError" role="alert"></p>
                </form>
                <p class="mt-4 flex items-center justify-between bg-white px-4 py-3 text-sm" x-cloak x-show="$store.cart.coupon"><span>Coupon <strong x-text="$store.cart.coupon"></strong> applied</span><button type="button" class="text-muted underline hover:text-sale-deep" @click="$store.cart.removeCoupon(); code = ''">Remove</button></p>
                <dl class="mt-5 space-y-2.5">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd x-text="money($store.cart.subtotal)"></dd></div>
                    <div class="flex justify-between text-success" x-show="$store.cart.discount > 0"><dt>Discount</dt><dd x-text="'−' + money($store.cart.discount)"></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd x-text="$store.cart.toFreeShipping === 0 ? 'Free' : 'At checkout'"></dd></div>
                    <div class="flex justify-between border-t border-line pt-3 text-lg font-semibold"><dt>Total</dt><dd x-text="money($store.cart.total)"></dd></div>
                </dl>
                <a href="{{ route('checkout') }}" class="btn btn-primary mt-5 w-full">Checkout</a>
                <a href="{{ route('shop') }}" class="mt-3 block text-center text-sm text-muted underline hover:text-brand-600">Continue shopping</a>
            </aside>
        </div>
    </div>
@endsection
