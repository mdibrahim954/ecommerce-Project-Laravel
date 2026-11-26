@extends('layouts.auth')
@section('title', 'Set a new password')
@section('aside', 'Back to your wardrobe in a minute')

@section('form')
    <h1 class="text-3xl">Set a new password</h1>
    <form method="POST" action="{{ route('password.update') }}" class="mt-7 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" label="Email" type="email" required :value="$email" autocomplete="email" />
        <x-password-field name="password" label="New password" autocomplete="new-password" hint="At least 8 characters, with a letter and a number." />
        <x-password-field name="password_confirmation" label="Repeat new password" autocomplete="new-password" />
        <button class="btn btn-primary w-full">Change password</button>
    </form>
@endsection
