@extends('layouts.auth')
@section('title', 'Create account')
@section('aside', 'Faster checkout, order tracking and a wishlist that stays with you')

@section('form')
    <h1 class="text-3xl">Create account</h1>
    <p class="mt-2 text-muted">Already have one? <a href="{{ route('login') }}" class="font-medium text-brand-600 underline">Sign in</a></p>
    <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-5">
        @csrf
        <x-field name="name" label="Full name" required autofocus autocomplete="name" />
        <x-field name="email" label="Email" type="email" required autocomplete="email" />
        <x-field name="phone" label="Mobile number" type="tel" required autocomplete="tel" inputmode="numeric" placeholder="01712345678" />
        <x-password-field name="password" label="Password" autocomplete="new-password" hint="At least 8 characters, with a letter and a number." />
        <x-password-field name="password_confirmation" label="Repeat password" autocomplete="new-password" />
        <div>
            <label class="flex items-start gap-2.5 text-sm"><input type="checkbox" name="terms" value="1" required class="check mt-0.5" @checked(old('terms'))><span>I agree to the <a href="{{ url('/page/terms-and-conditions') }}" class="text-brand-600 underline">terms</a> and <a href="{{ url('/page/privacy-policy') }}" class="text-brand-600 underline">privacy policy</a></span></label>
            @error('terms')<p class="mt-1.5 text-sm text-sale-deep">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary w-full">Create account</button>
    </form>
@endsection
