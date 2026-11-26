<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.orders', [
            'orders' => $request->user()->orders()->with('items')->latest()->latest('id')->paginate(10),
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('account.order', ['order' => $order->load(['items.product', 'items.vendor', 'vendorOrders.vendor', 'histories'])]);
    }

    public function cancel(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if (! $order->canBeCancelledByCustomer()) {
            return back()->withErrors(['order' => 'This order is already being prepared. Contact us to cancel it.']);
        }

        $orders->changeStatus($order, OrderStatus::Cancelled, $request->user(), 'Cancelled by customer');

        return back()->with('status', 'Order cancelled.');
    }
}
