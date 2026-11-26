@extends('layouts.shop')
@section('robots', 'noindex, nofollow')
@section('title', 'Checkout')

@php
    $default = $addresses->first();
    $start = fn (string $key, ?string $fallback = null) => old($key, $fallback ?? '');
@endphp

@section('content')
    <div class="shell py-8" x-data="checkout(@js([
        'amount' => $summary['total'],
        'freeFrom' => (int) setting('free_shipping_min'),
        'insideRate' => (int) setting('shipping_inside'),
        'outsideRate' => (int) setting('shipping_outside'),
        'insideDistrict' => setting('inside_district'),
        'method' => old('payment_method', 'cod'),
        'customer_name' => $start('customer_name', $default?->name ?? $user?->name),
        'phone' => $start('phone', $default?->phone ?? $user?->phone),
        'district' => $start('district', $default?->district ?? 'Dhaka'),
        'area' => $start('area', $default?->area),
        'address' => $start('address', $default?->address),
    ]))">
        <h1 class="text-2xl sm:text-3xl">Checkout</h1>
        @guest
            <p class="mt-2 text-muted">Have an account? <a href="{{ route('login') }}" class="font-medium text-brand-600 underline">Sign in</a> to use your saved address. You can also order as a guest.</p>
        @endguest

        @if ($errors->any())
            <div class="mt-5 border-l-4 border-sale bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                @if ($errors->has('cart')){{ $errors->first('cart') }} <a href="{{ route('cart') }}" class="underline">Open cart</a>@else Check the highlighted fields and try again.@endif
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-6 grid gap-10 lg:grid-cols-[1fr_420px]" x-data="{ sending: false }" @submit="sending = true">
            @csrf
            <div class="space-y-10">
                <section aria-labelledby="delivery-title">
                    <h2 id="delivery-title" class="text-lg">Delivery details</h2>
                    @if ($addresses->count() > 1)
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($addresses as $saved)
                                <button type="button" class="btn btn-sm btn-outline" @click="useAddress(@js(['customer_name' => $saved->name, 'phone' => $saved->phone, 'district' => $saved->district, 'area' => $saved->area, 'address' => $saved->address]))">{{ $saved->label }}, {{ $saved->area }}</button>
                            @endforeach
                        </div>
                    @endif
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <x-field name="customer_name" label="Full name" required x-model="customer_name" autocomplete="name" />
                        <x-field name="phone" label="Mobile number" type="tel" required x-model="phone" autocomplete="tel" inputmode="tel" placeholder="01712345678" />
                        <x-field name="email" label="Email" type="email" :value="$user?->email" autocomplete="email" class="sm:col-span-2" />
                        <div>
                            <label for="district" class="field-label">District</label>
                            <select id="district" name="district" x-model="district" required class="field">
                                @foreach (App\Support\Districts::ALL as $district)<option value="{{ $district }}">{{ $district }}</option>@endforeach
                            </select>
                            @error('district')<p class="mt-1.5 text-sm text-sale-deep">{{ $message }}</p>@enderror
                        </div>
                        <x-field name="area" label="Area or upazila" required x-model="area" autocomplete="address-level2" />
                        <x-field name="address" label="House, road and details" required x-model="address" autocomplete="street-address" class="sm:col-span-2" />
                        <x-field name="note" label="Order note" type="textarea" class="sm:col-span-2" maxlength="500" rows="3" />
                    </div>
                </section>

                <section aria-labelledby="payment-title">
                    <h2 id="payment-title" class="text-lg">Payment</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($methods as $method)
                            <div class="border border-line" :class="method === '{{ $method->value }}' && 'border-brand-600! bg-lavender'">
                                <label class="flex min-h-14 cursor-pointer items-center gap-3 px-4 font-medium"><input type="radio" name="payment_method" value="{{ $method->value }}" x-model="method" class="check">{{ $method->label() }}</label>
                                @if ($method->needsTransactionId())
                                    <div x-show="method === '{{ $method->value }}'" x-cloak class="px-4 pb-4 text-sm">
                                        <p>Send <strong x-text="money(total)"></strong> to <strong>{{ setting($method->value.'_number') }}</strong> using {{ $method->label() }} Send Money, then enter the transaction ID below.</p>
                                        <label for="trx-{{ $method->value }}" class="field-label mt-3">Transaction ID</label>
                                        <input id="trx-{{ $method->value }}" name="transaction_id" value="{{ old('transaction_id') }}" :disabled="method !== '{{ $method->value }}'" required class="field max-w-xs uppercase" autocomplete="off">
                                        @error('transaction_id')<p class="mt-1.5 text-sale-deep">{{ $message }}</p>@enderror
                                    </div>
                                @else
                                    <p x-show="method === '{{ $method->value }}'" class="px-4 pb-4 text-sm text-muted">Pay the courier in cash when your parcel arrives.</p>
                                @endif
                            </div>
                        @endforeach
                        @error('payment_method')<p class="text-sm text-sale-deep">{{ $message }}</p>@enderror
                    </div>
                </section>
            </div>

            <aside class="self-start bg-lavender p-6 lg:sticky lg:top-24" aria-label="Order summary">
                <h2 class="text-lg">Your order</h2>
                <ul class="mt-4 divide-y divide-line">
                    @foreach ($summary['items'] as $item)
                        <li class="flex gap-3 py-3">
                            <span class="relative shrink-0"><img src="{{ $item['image'] }}" alt="" class="h-20 w-15 object-cover"><span class="absolute -top-2 -right-2 grid size-5 place-items-center rounded-full bg-ink text-[11px] font-bold text-white">{{ $item['quantity'] }}</span></span>
                            <span class="min-w-0 flex-1 text-sm"><span class="block font-medium">{{ $item['name'] }}</span><span class="text-muted">{{ $item['options'] }}</span></span>
                            <span class="text-sm font-semibold">{{ money($item['total']) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-3 space-y-2.5 border-t border-line pt-4">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ money($summary['subtotal']) }}</dd></div>
                    @if ($summary['discount'] > 0)<div class="flex justify-between text-success"><dt>Discount ({{ $summary['coupon'] }})</dt><dd>−{{ money($summary['discount']) }}</dd></div>@endif
                    <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd x-text="shipping === 0 ? 'Free' : money(shipping)"></dd></div>
                    <div class="flex justify-between border-t border-line pt-3 text-lg font-semibold"><dt>Total</dt><dd x-text="money(total)"></dd></div>
                </dl>
                <button class="btn btn-primary mt-5 w-full" :disabled="sending"><span x-text="sending ? 'Placing order…' : 'Place order'">Place order</span></button>
                <p class="mt-3 text-center text-xs text-muted">By placing this order you agree to our <a href="{{ url('/page/terms-and-conditions') }}" class="underline">terms</a>.</p>
            </aside>
        </form>
    </div>
@endsection
