<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index(): View
    {
        return view('shop.cart');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'between:1,'.CartService::MAX_PER_LINE],
            'options' => ['nullable', 'array', 'max:12'],
            'options.*' => ['integer'],
        ]);

        $this->cart->add(ProductVariant::query()->with('product')->findOrFail($data['variant_id']), $data['quantity'] ?? 1, $data['options'] ?? []);

        return $this->summary('Added to cart');
    }

    public function update(Request $request, CartItem $item): JsonResponse
    {
        abort_unless($this->cart->owns($item), 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'between:1,'.CartService::MAX_PER_LINE]]);
        $this->cart->update($item, $data['quantity']);

        return $this->summary();
    }

    public function destroy(CartItem $item): JsonResponse
    {
        abort_unless($this->cart->owns($item), 404);
        $item->delete();

        return $this->summary('Removed from cart');
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);
        $this->cart->applyCoupon($data['code']);

        return $this->summary('Coupon applied');
    }

    public function removeCoupon(): JsonResponse
    {
        $this->cart->removeCoupon();

        return $this->summary('Coupon removed');
    }

    private function summary(?string $message = null): JsonResponse
    {
        return response()->json(['message' => $message, 'cart' => $this->cart->summary()]);
    }
}
