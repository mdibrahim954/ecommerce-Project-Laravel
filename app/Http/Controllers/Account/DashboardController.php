<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('account.dashboard', [
            'orders' => $user->orders()->with('items')->latest()->latest('id')->limit(4)->get(),
            'orderCount' => $user->orders()->count(),
            'openCount' => $user->orders()->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled, OrderStatus::Returned])->count(),
            'wishlistCount' => $user->wishlist()->count(),
            'address' => $user->addresses()->orderByDesc('is_default')->first(),
        ]);
    }
}
