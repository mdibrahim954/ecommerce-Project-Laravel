@extends('layouts.admin')
@section('title', $user->exists ? 'Edit '.$user->name : 'Add user')
@section('back', route('admin.users.index'))

@section('content')
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
        <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" enctype="multipart/form-data" class="card grid content-start gap-5 p-5 sm:grid-cols-2 sm:p-6">
            @csrf
            @if ($user->exists) @method('PUT') @endif
            <h2 class="card-title sm:col-span-2">Details</h2>
            <x-field name="name" label="Full name" required :value="$user->name" maxlength="100" autocomplete="off" />
            <x-field name="phone" label="Mobile number" type="tel" :value="$user->phone" placeholder="01712345678" autocomplete="off" />
            <x-field name="email" label="Email" type="email" required :value="$user->email" autocomplete="off" class="sm:col-span-2" />
            @unless ($user->exists)
                <x-password-field name="password" label="Password" autocomplete="new-password" hint="At least 8 characters, with a letter and a number." />
                <x-password-field name="password_confirmation" label="Repeat password" autocomplete="new-password" />
            @endunless
            <x-field name="avatar" label="Photo" type="file" accept="image/jpeg,image/png,image/webp" hint="JPG, PNG or WebP, up to 2 MB." class="sm:col-span-2" />

            @if ($isSelf)
                <p class="sm:col-span-2">Your role is <x-badge :tone="$user->role->tone()">{{ $user->role->label() }}</x-badge>. Another super admin has to change your own access.</p>
            @else
                <fieldset class="sm:col-span-2">
                    <legend class="field-label">Role</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($assignable as $option)
                            <label class="flex cursor-pointer gap-3 rounded-xl border border-gray-200 p-4 has-checked:border-brand-600 has-checked:bg-brand-50 dark:border-gray-800 dark:has-checked:bg-brand-500/12">
                                <input type="radio" name="role" value="{{ $option->value }}" required class="check mt-0.5" @checked(old('role', $user->exists ? $user->role->value : 'customer') === $option->value)>
                                <span><span class="block font-medium text-gray-800 dark:text-white/90">{{ $option->label() }}</span><span class="text-xs text-gray-500 dark:text-gray-400">{{ $option->description() }}</span></span>
                            </label>
                        @endforeach
                    </div>
                    @error('role')<p class="mt-1.5 text-sm text-sale-deep">{{ $message }}</p>@enderror
                </fieldset>
                <div class="sm:col-span-2"><x-admin.toggle name="is_active" label="Can sign in" :checked="$user->exists ? $user->is_active : true" hint="Turn off to block this account without deleting it." /></div>
            @endif
            <div class="sm:col-span-2"><button class="btn btn-primary">{{ $user->exists ? 'Save user' : 'Add user' }}</button></div>
        </form>

        @if ($user->exists)
            <div class="space-y-6">
                @if ($isSelf)
                    <section class="card p-5 sm:p-6"><h2 class="card-title">Password</h2><p class="mt-2">Change your own password from your profile.</p><a href="{{ route('admin.profile.edit') }}" class="btn btn-outline mt-4">Open profile</a></section>
                @else
                    <section id="password" class="card scroll-mt-24 p-5 sm:p-6">
                        <h2 class="card-title">Reset password</h2>
                        <p class="mt-1 text-gray-500 dark:text-gray-400">{{ $user->name }} will be signed out everywhere.</p>
                        <form method="POST" action="{{ route('admin.users.password', $user) }}" class="mt-4 space-y-4">
                            @csrf @method('PUT')
                            <x-password-field name="password" label="New password" autocomplete="new-password" hint="At least 8 characters, with a letter and a number." />
                            <x-password-field name="password_confirmation" label="Repeat new password" autocomplete="new-password" />
                            @foreach ($errors->password->all() as $message)<p class="text-sm text-sale-deep" role="alert">{{ $message }}</p>@endforeach
                            <button class="btn btn-primary w-full">Set new password</button>
                        </form>
                        <form method="POST" action="{{ route('admin.users.reset-link', $user) }}" class="mt-3 border-t border-gray-200 pt-3 dark:border-gray-800">@csrf<button class="btn btn-outline w-full"><x-icon name="mail" />Email a reset link instead</button></form>
                    </section>
                    <section class="card p-5 sm:p-6">
                        <h2 class="card-title">Account</h2>
                        <dl class="mt-3 grid grid-cols-2 gap-4"><div><dt class="text-xs text-gray-500">Joined</dt><dd>{{ $user->created_at->format('j M Y') }}</dd></div><div><dt class="text-xs text-gray-500">Last sign-in</dt><dd>{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</dd></div><div><dt class="text-xs text-gray-500">Orders</dt><dd>{{ $user->orders_count }}</dd></div></dl>
                        <div class="mt-4 flex items-center justify-between border-t border-gray-200 pt-3 dark:border-gray-800"><span>Remove this account</span><x-admin.delete :action="route('admin.users.destroy', $user)" :title="'Remove '.$user->name.'?'" message="Their account, addresses, wishlist and reviews are deleted. Past orders stay in your records. This cannot be undone." label="Remove" /></div>
                    </section>
                @endif
            </div>
        @endif
    </div>
@endsection
