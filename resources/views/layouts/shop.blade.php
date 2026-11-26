<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.shop.seo')
    <meta name="theme-color" content="#6c3ce9">
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('images/icon-192.png') }}" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="preconnect" href="https://images.unsplash.com">
    @stack('head')
    @fonts(['red-hat-display', 'red-hat-text'])
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ App\Support\Schema::script(App\Support\Schema::store()) }}
    @stack('schema')
    <script>
        window.NShop = @js([
            'csrf' => csrf_token(),
            'signedIn' => auth()->check(),
            'wishlist' => $wishlistIds,
            'cart' => $cartSummary,
            'routes' => [
                'cartItems' => route('cart.store'),
                'coupon' => route('cart.coupon.store'),
                'checkout' => route('checkout'),
                'login' => route('login'),
                'suggest' => route('search.suggest'),
            ],
        ]);
    </script>
    @if (setting('google_analytics_id') && app()->isProduction())
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ setting('google_analytics_id') }}"></script>
        <script>window.dataLayer = window.dataLayer || []; function gtag() { dataLayer.push(arguments); } gtag('js', new Date()); gtag('config', @js(setting('google_analytics_id')));</script>
    @endif
</head>
<body class="flex min-h-dvh flex-col pb-[calc(4rem+env(safe-area-inset-bottom))] lg:pb-0" x-data :class="($store.ui.menu || $store.ui.cart || $store.ui.filters || $store.ui.search) && 'overflow-hidden'">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-100 focus:rounded-md focus:bg-white focus:px-4 focus:py-2">Skip to content</a>

    @include('partials.shop.header')

    <main id="main" class="min-w-0 flex-1">
        @yield('content')
    </main>

    @include('partials.shop.footer')
    @include('partials.shop.overlays')
    @if (setting('chat_enabled') === '1')
        @include('partials.shop.chat')
    @endif

    @if (session('status'))
        <div x-init="$store.toast.show(@js(session('status')))"></div>
    @endif
</body>
</html>
