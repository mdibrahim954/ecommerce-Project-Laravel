@extends('layouts.shop')
@section('robots', 'noindex, nofollow')

@section('content')
    <div class="grid lg:grid-cols-2">
        <div class="mx-auto flex w-full max-w-lg flex-col justify-center px-4 py-12 sm:px-8 lg:min-h-[720px]">
            @yield('form')
        </div>
        <div class="relative hidden overflow-hidden bg-brand-600 lg:block">
            <img src="{{ App\Support\Media::url('https://images.unsplash.com/photo-1768033976371-0e4ef195dfa2', 1000) }}" alt="" class="absolute bottom-0 left-1/2 h-[84%] w-[62%] -translate-x-1/2 rounded-t-full object-cover object-top">
            <p class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-brand-900/85 to-transparent px-10 pt-28 pb-10 text-center font-display text-2xl font-bold text-white">@yield('aside')</p>
        </div>
    </div>
@endsection
