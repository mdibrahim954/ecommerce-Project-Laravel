<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $status = OrderStatus::tryFrom((string) $request->query('status'));

        return view('admin.orders.index', [
            'orders' => Order::query()
                ->withCount('items')
                ->when($status, fn (Builder $query) => $query->where('status', $status))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                    ->where('number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")))
                ->latest()
                ->latest('id')
                ->paginate(15)
                ->withQueryString(),
            'status' => $status,
            'counts' => Order::query()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', ['order' => $order->load(['items.product', 'items.vendor', 'vendorOrders.vendor', 'histories.user', 'user'])]);
    }

    public function update(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'payment_status' => ['required', Rule::enum(PaymentStatus::class)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $isPaymentEdited = $data['payment_status'] !== $order->payment_status->value;
        $orders->changeStatus($order, OrderStatus::from($data['status']), $request->user(), $data['note'] ?? null);

        if ($isPaymentEdited) {
            $order->update(['payment_status' => $data['payment_status']]);
        }

        return back()->with('status', 'Order updated.');
    }

    public function invoice(Order $order): View
    {
        return view('admin.orders.invoice', ['order' => $order->load('items')]);
    }
}
