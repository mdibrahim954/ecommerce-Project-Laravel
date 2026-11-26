@extends('layouts.account')
@section('title', 'Profile')

@section('account')
    <form method="POST" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" class="grid max-w-2xl gap-4 sm:grid-cols-2">
        @csrf @method('PATCH')
        <x-field name="name" label="Full name" required :value="auth()->user()->name" autocomplete="name" />
        <x-field name="phone" label="Mobile number" type="tel" :value="auth()->user()->phone" autocomplete="tel" />
        <x-field name="email" label="Email" type="email" required :value="auth()->user()->email" autocomplete="email" class="sm:col-span-2" />
        <x-field name="avatar" label="Photo" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, up to 2 MB." class="sm:col-span-2" />
        <div class="sm:col-span-2"><button class="btn btn-primary">Save profile</button></div>
    </form>
    <h2 class="mt-12 text-xl">Change password</h2>
    <form method="POST" action="{{ route('account.password.update') }}" class="mt-5 max-w-md space-y-4">
        @csrf @method('PUT')
        <x-password-field name="current_password" label="Current password" autocomplete="current-password" />
        <x-password-field name="password" label="New password" autocomplete="new-password" hint="At least 8 characters, with a letter and a number." />
        <x-password-field name="password_confirmation" label="Repeat new password" autocomplete="new-password" />
        <button class="btn btn-primary">Change password</button>
    </form>
@endsection
