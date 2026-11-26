<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') – {{ setting('store_name') }} {{ $isVendorPanel ? 'seller' : 'admin' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <script>
        try { if (localStorage.getItem('admin-theme') === 'dark') document.documentElement.classList.add('dark'); } catch (error) {}
    </script>
    @fonts(['outfit'])
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body x-data="shell" @can('chat') x-init="$store.chatAlert.unread = {{ $badges['unreadChats'] }}; $store.chatAlert.start(@js(route('admin.chat.summary')))" @endcan>
    <div class="flex min-h-screen">
        @include('partials.admin.sidebar')
        <div class="flex min-w-0 flex-1 flex-col">
            @include('partials.admin.header')
            <main class="mx-auto w-full max-w-[1536px] flex-1 p-4 md:p-6">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        @hasSection('back')<a href="@yield('back')" class="mb-1 inline-flex items-center gap-1 text-sm text-gray-500 hover:text-brand-600 dark:text-gray-400"><x-icon name="chevron-left" class="size-4" />Back</a>@endif
                        <h1 class="text-xl font-semibold text-gray-800 dark:text-white/90">@yield('title')</h1>
                    </div>
                    <div class="flex flex-wrap gap-2">@yield('actions')</div>
                </div>
                @if (session('status'))
                    <div x-data="{ open: true }" x-show="open" class="mb-5 flex items-center justify-between gap-4 rounded-xl border border-green-500/40 bg-green-50 px-4 py-3 text-green-800 dark:bg-green-500/15 dark:text-green-300" role="status"><span class="flex items-center gap-2"><x-icon name="check" />{{ session('status') }}</span><button type="button" @click="open = false" aria-label="Dismiss"><x-icon name="close" class="size-4" /></button></div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-red-500/40 bg-red-50 px-4 py-3 text-red-800 dark:bg-red-500/15 dark:text-red-300" role="alert">
                        <p class="font-medium">Nothing was saved. Fix {{ $errors->count() === 1 ? 'this' : 'these' }} and try again:</p>
                        <ul class="mt-1 list-disc pl-5">@foreach (array_unique($errors->all()) as $message)<li>{{ $message }}</li>@endforeach</ul>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
