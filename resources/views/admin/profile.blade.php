@extends('layouts.admin')
@section('title', 'Profile')

@section('content')
    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('account.profile.update') }}" enctype="multipart/form-data" class="card space-y-4 p-5 sm:p-6">
            @csrf @method('PATCH')
            <h2 class="card-title">Your details</h2>
            <x-field name="name" label="Full name" required :value="auth()->user()->name" autocomplete="name" />
            <x-field name="email" label="Email" type="email" required :value="auth()->user()->email" autocomplete="email" />
            <x-field name="phone" label="Mobile number" type="tel" :value="auth()->user()->phone" autocomplete="tel" />
            <x-field name="avatar" label="Photo" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, up to 2 MB." />
            <button class="btn btn-primary">Save profile</button>
        </form>
        <form method="POST" action="{{ route('account.password.update') }}" class="card space-y-4 self-start p-5 sm:p-6">
            @csrf @method('PUT')
            <h2 class="card-title">Change password</h2>
            <x-password-field name="current_password" label="Current password" autocomplete="current-password" />
            <x-password-field name="password" label="New password" autocomplete="new-password" hint="At least 8 characters, with a letter and a number." />
            <x-password-field name="password_confirmation" label="Repeat new password" autocomplete="new-password" />
            <button class="btn btn-primary">Change password</button>
        </form>
    </div>
@endsection
