@extends('layouts.shop')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="shell grid grid-cols-1 gap-8 py-8 lg:grid-cols-[250px_minmax(0,1fr)] lg:gap-12 lg:py-12">
        <aside class="min-w-0">
            <div class="flex items-center gap-3 border-b border-line pb-5">
                @if (auth()->user()->avatar)<img src="{{ App\Support\Media::url(auth()->user()->avatar) }}" alt="" class="size-12 rounded-full object-cover">@else<span class="grid size-12 place-items-center rounded-full bg-brand-100 font-semibold text-brand-700">{{ auth()->user()->initials() }}</span>@endif
                <div class="min-w-0"><p class="truncate font-semibold">{{ auth()->user()->name }}</p><p class="truncate text-sm text-muted">{{ auth()->user()->email }}</p></div>
            </div>
            <nav aria-label="Account" class="no-scrollbar -mx-4 mt-3 flex gap-1 overflow-x-auto px-4 lg:mx-0 lg:flex-col lg:px-0">
                @foreach ([['account.dashboard', 'Overview', 'home'], ['account.orders', 'Orders', 'package'], ['account.wishlist', 'Wishlist', 'heart'], ['account.addresses.index', 'Addresses', 'pin'], ['account.profile', 'Profile', 'user']] as [$routeName, $label, $icon])
                    @php($isCurrent = request()->routeIs($routeName) || ($routeName !== 'account.dashboard' && request()->routeIs(str_replace('.index', '', $routeName).'.*')))
                    <a href="{{ route($routeName) }}" @if ($isCurrent) aria-current="page" @endif @class(['flex min-h-11 shrink-0 items-center gap-3 rounded-md px-3 text-[15px]', 'bg-brand-600 font-medium text-white' => $isCurrent, 'hover:bg-lavender' => ! $isCurrent])><x-icon :name="$icon" />{{ $label }}</a>
                @endforeach
                @if (auth()->user()->vendor?->isApproved())<a href="{{ route('vendor.dashboard') }}" class="flex min-h-11 shrink-0 items-center gap-3 rounded-md px-3 hover:bg-lavender"><x-icon name="home" />Seller panel</a>@endif
                @if (auth()->user()->isStaff())<a href="{{ route('admin.dashboard') }}" class="flex min-h-11 shrink-0 items-center gap-3 rounded-md px-3 hover:bg-lavender"><x-icon name="dashboard" />Admin</a>@endif
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">@csrf<button class="flex min-h-11 w-full items-center gap-3 rounded-md px-3 text-[15px] hover:bg-lavender"><x-icon name="logout" />Sign out</button></form>
            </nav>
        </aside>
        <div class="min-w-0">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl sm:text-3xl">@yield('title')</h1>@yield('actions')</div>
            @yield('account')
        </div>
    </div>
@endsection
