<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\VendorStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\VendorService;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $role = UserRole::tryFrom($request->string('role')->toString());
        $status = $request->string('status')->toString();

        return view('admin.users.index', [
            'users' => User::query()
                ->withCount('orders')
                ->when($role, fn (Builder $query) => $query->where('role', $role))
                ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
                ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'role' => $role,
            'counts' => User::query()->toBase()->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role'),
            'assignable' => $request->user()->assignableRoles(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.users.form', ['user' => new User, 'assignable' => $request->user()->assignableRoles(), 'isSelf' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...$this->detailRules(),
            'role' => ['required', $this->assignableRule($request)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], $this->messages());

        $user = new User;
        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => $data['password']]);
        $user->forceFill(['role' => $data['role'], 'is_active' => $request->boolean('is_active')]);
        $this->saveAvatar($request, $user);
        $user->save();

        return redirect()->route('admin.users.index')->with('status', "{$user->name} added as {$user->role->label()}.");
    }

    public function edit(Request $request, User $user): View
    {
        $isSelf = $user->is($request->user());
        abort_unless($isSelf || $request->user()->canManage($user), 403);

        return view('admin.users.form', ['user' => $user->loadCount('orders'), 'assignable' => $request->user()->assignableRoles(), 'isSelf' => $isSelf]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $isSelf = $user->is($request->user());
        abort_unless($isSelf || $request->user()->canManage($user), 403);

        $data = $request->validate([
            ...$this->detailRules($user),
            'role' => [$isSelf ? 'exclude' : 'required', $this->assignableRule($request)],
        ], $this->messages());

        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null]);

        if (! $isSelf) {
            $this->changeAccess($user, UserRole::from($data['role']), $request->boolean('is_active'));
        }

        $this->saveAvatar($request, $user);
        $user->save();

        return redirect()->route('admin.users.edit', $user)->with('status', "{$user->name} saved.");
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $this->authorizeOther($request, $user);
        $data = $request->validate(['role' => ['required', $this->assignableRule($request)]]);
        $this->changeAccess($user, UserRole::from($data['role']), $user->is_active);
        $user->save();

        return back()->with('status', "{$user->name} is now {$user->role->label()}.");
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $this->authorizeOther($request, $user);
        $this->changeAccess($user, $user->role, $request->boolean('is_active'));
        $user->save();

        return back()->with('status', $user->is_active ? "{$user->name} can sign in again." : "{$user->name} is deactivated and signed out.");
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $this->authorizeOther($request, $user);
        $data = $request->validateWithBag('password', ['password' => ['required', 'confirmed', Password::defaults()]]);
        $user->update(['password' => $data['password']]);
        $user->endSessions();

        return back()->with('status', "Password changed. {$user->name} has been signed out everywhere.");
    }

    public function sendResetLink(Request $request, User $user): RedirectResponse
    {
        $this->authorizeOther($request, $user);
        $result = PasswordBroker::sendResetLink(['email' => $user->email]);

        if ($result !== PasswordBroker::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['email' => __($result)]);
        }

        return back()->with('status', "Reset link sent to {$user->email}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->authorizeOther($request, $user);
        $this->keepOneSuperAdmin($user);
        Media::delete($user->avatar);

        if ($user->vendor !== null) {
            app(VendorService::class)->setStatus($user->vendor, VendorStatus::Suspended, 'The owner account was removed.');
        }

        $user->endSessions();
        $user->delete();

        return redirect()->route('admin.users.index')->with('status', "{$user->name} removed.");
    }

    /** Nobody changes their own access here, and only lower roles can be touched. */
    private function authorizeOther(Request $request, User $user): void
    {
        abort_if($user->is($request->user()), 403, 'You cannot do this to your own account.');
        abort_unless($request->user()->canManage($user), 403);
    }

    /** @throws ValidationException */
    private function changeAccess(User $user, UserRole $role, bool $isActive): void
    {
        $isDemoted = $role !== UserRole::SuperAdmin || ! $isActive;

        if ($isDemoted) {
            $this->keepOneSuperAdmin($user);
        }

        $hasChanged = $user->role !== $role || $user->is_active !== $isActive;
        $user->forceFill(['role' => $role, 'is_active' => $isActive]);

        if ($hasChanged) {
            $user->endSessions();
        }
    }

    /** @throws ValidationException */
    private function keepOneSuperAdmin(User $user): void
    {
        if ($user->isLastSuperAdmin()) {
            throw ValidationException::withMessages(['role' => "{$user->name} is the only active super admin. Make someone else a super admin first."]);
        }
    }

    private function assignableRule(Request $request): In
    {
        return Rule::in(array_map(fn (UserRole $role): string => $role->value, $request->user()->assignableRoles()));
    }

    /** @return array<string, list<mixed>> */
    private function detailRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users')->ignore($user)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'phone.regex' => 'Enter an 11-digit Bangladeshi mobile number, like 01712345678.',
            'role.in' => 'You cannot give this role.',
        ];
    }

    private function saveAvatar(Request $request, User $user): void
    {
        if ($request->hasFile('avatar')) {
            Media::delete($user->avatar);
            $user->avatar = Media::store($request->file('avatar'), 'avatars', 400);
        }
    }
}
