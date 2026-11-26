@extends('layouts.auth')
@section('title', 'Sign in')
@section('aside', 'Your saved sizes, orders and wishlist, in one place')

@section('form')
    <h1 class="text-3xl">Sign in</h1>
    <p class="mt-2 text-muted">New here? <a href="{{ route('register') }}" class="font-medium text-brand-600 underline">Create an account</a></p>
    @if (session('status'))<p class="mt-5 border-l-4 border-success bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-5">
        @csrf
        <x-field name="login" label="Email or mobile number" required autofocus autocomplete="username" />
        <x-password-field name="password" label="Password" autocomplete="current-password" />
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2.5"><input type="checkbox" name="remember" value="1" class="check" @checked(old('remember'))>Keep me signed in</label>
            <a href="{{ route('password.request') }}" class="font-medium text-brand-600 hover:underline">Forgot password?</a>
        </div>
        <button class="btn btn-primary w-full">Sign in</button>
    </form>
@endsection
