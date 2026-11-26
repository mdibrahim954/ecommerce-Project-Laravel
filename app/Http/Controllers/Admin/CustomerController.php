<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());

        return view('admin.customers.index', [
            'customers' => User::query()
                ->where('role', UserRole::Customer)
                ->withCount('orders')
                ->withSum(['orders as spent' => fn (Builder $order) => $order->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])], 'total')
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")))
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function show(User $user): View
    {
        abort_if($user->isStaff(), 404);

        return view('admin.customers.show', [
            'customer' => $user->load('addresses'),
            'orders' => $user->orders()->withCount('items')->latest()->latest('id')->paginate(10),
            'spent' => (int) $user->orders()->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])->sum('total'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->isStaff(), 404);
        $user->forceFill(['is_active' => $request->boolean('is_active')])->save();

        if (! $user->is_active) {
            $user->endSessions();
        }

        return back()->with('status', $user->is_active ? 'Account activated.' : 'Account deactivated.');
    }
}
