@extends('layouts.admin')
@section('title', 'Users')
@section('actions')<a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-icon name="plus" />Add user</a>@endsection

@section('content')
    <nav class="no-scrollbar mb-4 flex gap-2 overflow-x-auto" aria-label="Roles">
        <a href="{{ route('admin.users.index') }}" @class(['btn min-h-10 py-2', $role === null ? 'btn-primary' : 'btn-outline']) @if ($role === null) aria-current="page" @endif>All ({{ $counts->sum() }})</a>
        @foreach (App\Enums\UserRole::cases() as $case)
            <a href="{{ route('admin.users.index', ['role' => $case->value]) }}" @class(['btn min-h-10 py-2', $role === $case ? 'btn-primary' : 'btn-outline']) @if ($role === $case) aria-current="page" @endif>{{ $case->label() }} ({{ $counts[$case->value] ?? 0 }})</a>
        @endforeach
    </nav>

    <div class="card">
        <form class="flex flex-wrap gap-3 p-4 sm:px-6" role="search">
            @if ($role)<input type="hidden" name="role" value="{{ $role->value }}">@endif
            <label for="q" class="sr-only">Search users</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or phone" class="field sm:max-w-sm">
            <label for="status" class="sr-only">Status</label>
            <select id="status" name="status" class="field w-auto" onchange="this.form.submit()"><option value="">Any status</option>@foreach (['active' => 'Active', 'inactive' => 'Deactivated'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select>
            <button class="btn btn-outline">Search</button>
        </form>

        @if ($users->isEmpty())
            <x-admin.empty icon="users">No users match.</x-admin.empty>
        @else
            <div class="overflow-x-auto"><table class="table">
                <thead><tr><th>User</th><th>Phone</th><th>Role</th><th>Orders</th><th>Last sign-in</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>@foreach ($users as $user)
                    @php
                        $isSelf = $user->is(auth()->user());
                        $isManageable = ! $isSelf && auth()->user()->canManage($user);
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/3">
                        <td><div class="flex items-center gap-3">@if ($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="" class="size-10 rounded-full object-cover">@else<span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-semibold text-brand-700">{{ $user->initials() }}</span>@endif<div><p class="font-medium text-gray-800 dark:text-white/90">@if ($isManageable || $isSelf)<a href="{{ route('admin.users.edit', $user) }}" class="hover:text-brand-600">{{ $user->name }}</a>@else{{ $user->name }}@endif @if ($isSelf)<span class="font-normal text-gray-500">(you)</span>@endif</p><p class="text-xs text-gray-500">{{ $user->email }}</p></div></div></td>
                        <td class="whitespace-nowrap">{{ $user->phone }}</td>
                        <td>
                            @if ($isManageable)
                                <form method="POST" action="{{ route('admin.users.role', $user) }}" x-data="{ role: @js($user->role->value), saved: @js($user->role->value) }" class="flex items-center gap-2">
                                    @csrf @method('PATCH')
                                    <label for="role-{{ $user->id }}" class="sr-only">Role of {{ $user->name }}</label>
                                    <select id="role-{{ $user->id }}" name="role" x-model="role" class="field h-9 w-36 px-3 py-1">@foreach ($assignable as $option)<option value="{{ $option->value }}">{{ $option->label() }}</option>@endforeach</select>
                                    <button class="btn btn-primary min-h-9 px-3 py-1" x-cloak x-show="role !== saved">Save</button>
                                </form>
                            @else
                                <x-badge :tone="$user->role->tone()">{{ $user->role->label() }}</x-badge>
                            @endif
                        </td>
                        <td>{{ $user->orders_count }}</td>
                        <td class="whitespace-nowrap">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td>
                            @if ($isManageable)
                                <form method="POST" action="{{ route('admin.users.status', $user) }}">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}"><button title="{{ $user->is_active ? 'Deactivate' : 'Activate' }}" aria-label="{{ $user->is_active ? 'Deactivate' : 'Activate' }} {{ $user->name }}"><x-badge :tone="$user->is_active ? 'green' : 'red'" class="hover:underline">{{ $user->is_active ? 'Active' : 'Deactivated' }}</x-badge></button></form>
                            @else
                                <x-badge :tone="$user->is_active ? 'green' : 'red'">{{ $user->is_active ? 'Active' : 'Deactivated' }}</x-badge>
                            @endif
                        </td>
                        <td class="text-right whitespace-nowrap">
                            @if ($isManageable || $isSelf)<a href="{{ route('admin.users.edit', $user) }}" class="icon-btn" aria-label="Edit {{ $user->name }}" title="Edit"><x-icon name="edit" class="size-[18px]" /></a>@endif
                            @if ($isManageable)
                                <a href="{{ route('admin.users.edit', $user) }}#password" class="icon-btn" aria-label="Reset password of {{ $user->name }}" title="Reset password"><x-icon name="key" class="size-[18px]" /></a>
                                <x-admin.delete :action="route('admin.users.destroy', $user)" :title="'Remove '.$user->name.'?'" message="Their account, addresses, wishlist and reviews are deleted. Past orders stay in your records. This cannot be undone." label="Remove" />
                            @endif
                        </td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
    <div class="mt-6">{{ $users->links('partials.pagination') }}</div>
@endsection
