<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function edit(): View
    {
        return view('admin.roles', [
            'roles' => UserRole::cases(),
            'permissions' => Permission::cases(),
            'matrix' => RolePermission::matrix(),
            'counts' => User::query()->toBase()->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => [Rule::enum(Permission::class)],
        ]);

        RolePermission::replaceMatrix($data['permissions'] ?? []);

        return back()->with('status', 'Permissions saved.');
    }
}
