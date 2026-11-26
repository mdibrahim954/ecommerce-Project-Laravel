@extends('layouts.auth')
@section('title', 'Forgot password')
@section('aside', 'Back to your wardrobe in a minute')

@section('form')
    <h1 class="text-3xl">Forgot password</h1>
    <p class="mt-2 text-muted">Enter your account email and we will send a link to set a new password.</p>
    @if (session('status'))<p class="mt-5 border-l-4 border-success bg-green-50 px-4 py-3 text-sm text-green-800" role="status">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-7 space-y-5">
        @csrf
        <x-field name="email" label="Email" type="email" required autofocus autocomplete="email" />
        <button class="btn btn-primary w-full">Send reset link</button>
    </form>
    <p class="mt-5 text-sm"><a href="{{ route('login') }}" class="text-brand-600 hover:underline">Back to sign in</a></p>
@endsection
