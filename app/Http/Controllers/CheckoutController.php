<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function create(Request $request, CartService $cart): View|RedirectResponse
    {
        $summary = $cart->summary();

        if ($summary['count'] === 0) {
            return redirect()->route('cart');
        }

        $user = $request->user();

        return view('shop.checkout', [
            'summary' => $summary,
            'methods' => PaymentMethod::cases(),
            'addresses' => $user?->addresses()->orderByDesc('is_default')->get() ?? collect(),
            'user' => $user,
        ]);
    }

    public function store(CheckoutRequest $request, OrderService $orders): RedirectResponse
    {
        $order = $orders->place($request->details(), $request->user());
        $request->session()->push('placed_orders', $order->number);

        return redirect()->route('checkout.thank-you', $order);
    }

    public function thankYou(Request $request, Order $order): View
    {
        $isOwner = $order->user_id !== null && $order->user_id === $request->user()?->id;
        abort_unless($isOwner || in_array($order->number, $request->session()->get('placed_orders', []), true), 404);

        return view('shop.thank-you', ['order' => $order->load('items')]);
    }
}
