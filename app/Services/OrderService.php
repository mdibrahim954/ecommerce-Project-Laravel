<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockReason;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private CartService $cartService, private StockService $stock, private VendorService $vendors) {}

    /**
     * Turn the visitor's cart into an order, reserving stock in the same transaction.
     *
     * @param  array{customer_name: string, email: ?string, phone: string, district: string, area: string, address: string, note: ?string, payment_method: string, transaction_id: ?string}  $details
     *
     * @throws ValidationException
     */
    public function place(array $details, ?User $user): Order
    {
        return DB::transaction(function () use ($details, $user): Order {
            $cart = $this->cartService->current();

            if ($cart === null) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            /** Locking the cart row stops a double submit from placing the same order twice. */
            Cart::query()->whereKey($cart->id)->lockForUpdate()->first();
            $items = $this->cartService->items();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            $variants = ProductVariant::query()
                ->whereKey($items->pluck('product_variant_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items->groupBy('product_variant_id') as $variantId => $lines) {
                $available = $variants[$variantId]->availableStock();

                if ($available < $lines->sum('quantity')) {
                    throw ValidationException::withMessages([
                        'cart' => $available < 1
                            ? "{$lines->first()->fullName()} is sold out. Remove it from your cart to continue."
                            : "{$lines->first()->fullName()} has only {$available} left. Update your cart to continue.",
                    ]);
                }
            }

            $subtotal = (int) $items->sum(fn (CartItem $item): int => $item->lineTotal());
            $coupon = $cart->coupon_id ? Coupon::query()->lockForUpdate()->find($cart->coupon_id) : null;
            $coupon = $coupon?->rejectionReason($subtotal) === null ? $coupon : null;
            $discount = $coupon?->discountFor($subtotal) ?? 0;
            $shipping = $this->cartService->shippingFor($details['district'], $subtotal - $discount);

            $order = Order::query()->create([
                ...$details,
                'number' => $this->newNumber(),
                'user_id' => $user?->id,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping' => $shipping,
                'total' => $subtotal - $discount + $shipping,
                'coupon_code' => $coupon?->code,
                'payment_status' => PaymentStatus::Unpaid,
                'status' => OrderStatus::Pending,
            ]);

            foreach ($items as $item) {
                $product = $item->variant->product;

                $rate = $product->vendor?->commissionRate() ?? 0.0;

                $order->items()->create([
                    'product_id' => $product->id,
                    'vendor_id' => $product->vendor_id,
                    'commission_rate' => $rate,
                    'commission' => (int) round($item->lineTotal() * $rate / 100),
                    'cost' => $variants[$item->product_variant_id]->cost,
                    'product_variant_id' => $item->product_variant_id,
                    'product_name' => $product->name,
                    'sku' => $item->variant->sku,
                    'options' => $item->options,
                    'image' => $item->variant->image->path ?? $product->images->first()?->path,
                    'price' => $item->variant->currentPrice(),
                    'quantity' => $item->quantity,
                    'total' => $item->lineTotal(),
                ]);

                $this->stock->change($item->product_variant_id, -$item->quantity, StockReason::Sale, $order->number, $order, errorField: 'cart');
                Product::query()->whereKey($product->id)->increment('sold_count', $item->quantity);
            }

            $this->vendors->splitOrder($order);
            $coupon?->increment('used_count');
            $order->histories()->create(['status' => OrderStatus::Pending, 'user_id' => $user?->id, 'note' => 'Order placed']);
            $cart->items()->delete();
            $cart->update(['coupon_id' => null]);

            return $order;
        });
    }

    /**
     * Move an order to a new status, returning or re-reserving stock when needed.
     *
     * @throws ValidationException
     */
    public function changeStatus(Order $order, OrderStatus $status, ?User $by = null, ?string $note = null): void
    {
        DB::transaction(function () use ($order, $status, $by, $note): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status === $status) {
                return;
            }

            if ($order->status->holdsStock() && ! $status->holdsStock()) {
                $order->items->each(fn (OrderItem $item) => $this->moveStock($order, $item, $item->quantity));
            } elseif (! $order->status->holdsStock() && $status->holdsStock()) {
                $order->items->each(fn (OrderItem $item) => $this->moveStock($order, $item, -$item->quantity));
            }

            $order->status = $status;

            if ($status === OrderStatus::Delivered && $order->payment_method === PaymentMethod::CashOnDelivery) {
                $order->payment_status = PaymentStatus::Paid;
            }

            $order->save();
            $order->histories()->create(['status' => $status, 'user_id' => $by?->id, 'note' => $note]);
            $this->vendors->followOrder($order);
        });

        $order->refresh();
    }

    /** @throws ValidationException */
    private function moveStock(Order $order, OrderItem $item, int $quantity): void
    {
        if ($item->product_variant_id !== null) {
            $this->stock->change($item->product_variant_id, $quantity, $quantity > 0 ? StockReason::Return : StockReason::Sale, $order->number, $order, errorField: 'status');
        }

        $product = Product::withTrashed()->find($item->product_id);
        $product?->forceFill(['sold_count' => max(0, $product->sold_count - $quantity)])->save();
    }

    private function newNumber(): string
    {
        do {
            $number = 'NS'.now()->format('ymd').Str::upper(Str::random(5));
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
