@extends('layouts.admin')
@section('title', 'Roles and permissions')

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($roles as $role)
            <a href="{{ route('admin.users.index', ['role' => $role->value]) }}" class="card block p-5 hover:border-brand-300"><x-badge :tone="$role->tone()">{{ $role->label() }}</x-badge><p class="mt-3 text-2xl font-bold text-gray-800 dark:text-white/90">{{ $counts[$role->value] ?? 0 }}</p><p class="text-xs text-gray-500 dark:text-gray-400">{{ $role->description() }}</p></a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.roles.update') }}" class="card">
        @csrf @method('PUT')
        <div class="p-5 sm:px-6"><h2 class="card-title">What each role can do</h2><p class="mt-1 text-gray-500 dark:text-gray-400">Super admins always have full access. Everyone else can only manage people with a lower role.</p></div>
        <div class="overflow-x-auto"><table class="table">
            <thead><tr><th>Area</th>@foreach ($roles as $role)@if ($role->isStaff())<th class="text-center!">{{ $role->label() }}</th>@endif @endforeach</tr></thead>
            <tbody>@foreach ($permissions as $permission)
                <tr>
                    <td><span class="block font-medium text-gray-800 dark:text-white/90">{{ $permission->label() }}</span><span class="text-xs text-gray-500 dark:text-gray-400">{{ $permission->description() }}</span></td>
                    @foreach ($roles as $role)
                        @if ($role->hasEditablePermissions())
                            <td class="text-center"><input type="checkbox" name="permissions[{{ $role->value }}][]" value="{{ $permission->value }}" class="check size-5!" aria-label="{{ $role->label() }}: {{ $permission->label() }}" @checked(in_array($permission->value, $matrix[$role->value] ?? [], true))></td>
                        @elseif ($role->isStaff())
                            <td class="text-center text-success"><x-icon name="check" class="mx-auto" /><span class="sr-only">Always allowed</span></td>
                        @endif
                    @endforeach
                </tr>
            @endforeach</tbody>
        </table></div>
        <div class="border-t border-gray-100 p-5 sm:px-6 dark:border-gray-800"><button class="btn btn-primary">Save permissions</button></div>
    </form>
@endsection
