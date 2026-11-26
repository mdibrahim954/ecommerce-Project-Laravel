<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartService
{
    public const string COOKIE = 'cart_token';

    public const int MAX_PER_LINE = 10;

    private ?Cart $cart = null;

    /** The visitor's cart, or null when they have not added anything yet. */
    public function current(): ?Cart
    {
        if ($this->cart !== null) {
            return $this->cart;
        }

        $this->cart = Auth::check()
            ? Cart::query()->firstWhere('user_id', Auth::id())
            : $this->guestCart();

        return $this->cart;
    }

    public function currentOrCreate(): Cart
    {
        if ($cart = $this->current()) {
            return $cart;
        }

        $this->cart = Cart::query()->create(['user_id' => Auth::id(), 'token' => (string) Str::uuid()]);

        if (Auth::guest()) {
            Cookie::queue(self::COOKIE, $this->cart->token, 60 * 24 * 30);
        }

        return $this->cart;
    }

    /** @return Collection<int, CartItem> */
    public function items(): Collection
    {
        $cart = $this->current();

        if ($cart === null) {
            return new Collection;
        }

        return $cart->items()
            ->whereHas('variant', fn (Builder $variant) => $variant->where('is_active', true)->whereHas('product', fn (Builder $product) => $product->active()))
            ->with(['variant.product.images', 'variant.product.vendor', 'variant.image'])
            ->get();
    }

    /**
     * @param  array<int|string, mixed>  $choices  value id for each attribute id the variation leaves open
     *
     * @throws ValidationException
     */
    public function add(ProductVariant $variant, int $quantity = 1, array $choices = []): void
    {
        $product = $variant->product;

        if ($product === null || ! $variant->is_active || ! $product->isVisible()) {
            throw ValidationException::withMessages(['variant_id' => 'This product is no longer available.']);
        }

        [$options, $key] = $this->chosenOptions($variant, $choices);
        $item = $this->currentOrCreate()->items()->firstOrNew(['product_variant_id' => $variant->id, 'options_key' => $key], ['quantity' => 0, 'options' => $options]);
        $this->setQuantity($item, $variant, (int) $item->quantity + $quantity);
    }

    /** @throws ValidationException */
    public function update(CartItem $item, int $quantity): void
    {
        $this->setQuantity($item, $item->variant, $quantity);
    }

    /** Whether the given line is in the visitor's own cart. */
    public function owns(CartItem $item): bool
    {
        return $this->current()?->is($item->cart) ?? false;
    }

    /** @throws ValidationException */
    public function applyCoupon(string $code): Coupon
    {
        $coupon = Coupon::query()->firstWhere('code', Str::upper(trim($code)));
        $reason = $coupon === null ? 'No coupon matches this code.' : $coupon->rejectionReason($this->subtotal());

        if ($reason !== null) {
            throw ValidationException::withMessages(['code' => $reason]);
        }

        $this->currentOrCreate()->update(['coupon_id' => $coupon->id]);
        $this->current()?->setRelation('coupon', $coupon);

        return $coupon;
    }

    public function removeCoupon(): void
    {
        $this->current()?->update(['coupon_id' => null]);
        $this->current()?->unsetRelation('coupon');
    }

    public function subtotal(): int
    {
        return (int) $this->items()->sum(fn (CartItem $item): int => $item->lineTotal());
    }

    /** The applied coupon, as long as the cart still qualifies for it. */
    public function validCoupon(int $subtotal): ?Coupon
    {
        $coupon = $this->current()?->coupon;

        return $coupon !== null && $coupon->rejectionReason($subtotal) === null ? $coupon : null;
    }

    public function shippingFor(string $district, int $amount): int
    {
        $freeFrom = (int) setting('free_shipping_min');

        if ($amount === 0 || ($freeFrom > 0 && $amount >= $freeFrom)) {
            return 0;
        }

        return (int) setting($district === setting('inside_district') ? 'shipping_inside' : 'shipping_outside');
    }

    /**
     * Everything the cart drawer, cart page and checkout need.
     *
     * @return array{count: int, items: list<array<string, mixed>>, subtotal: int, discount: int, coupon: ?string, total: int, free_shipping_min: int}
     */
    public function summary(): array
    {
        $items = $this->items();
        $subtotal = (int) $items->sum(fn (CartItem $item): int => $item->lineTotal());
        $coupon = $this->validCoupon($subtotal);
        $discount = $coupon?->discountFor($subtotal) ?? 0;

        return [
            'count' => (int) $items->sum('quantity'),
            'items' => $items->map(fn (CartItem $item): array => [
                'id' => $item->id,
                'name' => $item->variant->product->name,
                'url' => route('product.show', $item->variant->product),
                'image' => $item->variant->imageUrl(240),
                'options' => $item->optionLabel(),
                'seller' => $item->variant->product->vendor?->name,
                'price' => $item->variant->currentPrice(),
                'regular_price' => $item->variant->regularPrice(),
                'quantity' => $item->quantity,
                'max' => $this->limitFor($item->variant, $this->quantityElsewhere($items, $item)),
                'total' => $item->lineTotal(),
            ])->values()->all(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $coupon?->code,
            'total' => $subtotal - $discount,
            'free_shipping_min' => (int) setting('free_shipping_min'),
        ];
    }

    /** Move whatever the visitor collected before signing in into their account's cart. */
    public function mergeGuestCartInto(User $user): void
    {
        $guestCart = $this->guestCart();
        $this->cart = null;

        if ($guestCart === null) {
            return;
        }

        $userCart = Cart::query()->firstWhere('user_id', $user->id);

        if ($userCart === null) {
            $guestCart->update(['user_id' => $user->id]);
        } else {
            foreach ($guestCart->items()->with('variant')->get() as $item) {
                $existing = $userCart->items()->firstOrNew(
                    ['product_variant_id' => $item->product_variant_id, 'options_key' => $item->options_key],
                    ['quantity' => 0, 'options' => $item->options],
                );
                $existing->quantity = max(1, min((int) $existing->quantity + $item->quantity, self::MAX_PER_LINE, max(1, $item->variant->availableStock())));
                $existing->save();
            }

            $guestCart->delete();
        }

        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /**
     * The full list of options for a line, filling in what the variation leaves open.
     *
     * @param  array<int|string, mixed>  $choices
     * @return array{list<array{name: string, value: string}>, string}
     *
     * @throws ValidationException
     */
    private function chosenOptions(ProductVariant $variant, array $choices): array
    {
        $variant->loadMissing(['values', 'product.productAttributes', 'product.attributeValues']);
        $fixed = $variant->optionMap();
        $options = [];
        $open = [];

        foreach ($variant->product->optionGroups() as $group) {
            $attribute = $group['attribute'];
            $valueId = $fixed[$attribute->id] ?? (int) ($choices[$attribute->id] ?? 0);
            $value = $group['values']->firstWhere('id', $valueId);

            if ($value === null) {
                throw ValidationException::withMessages(['options' => "Choose {$attribute->name} first."]);
            }

            if (! isset($fixed[$attribute->id])) {
                $open[$attribute->id] = $value->id;
            }

            $options[] = ['name' => $attribute->name, 'value' => $value->name];
        }

        return [$options, $open === [] ? '' : md5((string) json_encode($open))];
    }

    private function limitFor(ProductVariant $variant, int $takenElsewhere): int
    {
        return max(0, min(self::MAX_PER_LINE, $variant->availableStock() - $takenElsewhere));
    }

    /**
     * How many of the same variation sit on other lines of the cart.
     *
     * @param  Collection<int, CartItem>  $items
     */
    private function quantityElsewhere(Collection $items, CartItem $item): int
    {
        return (int) $items->where('product_variant_id', $item->product_variant_id)->where('id', '!=', $item->id)->sum('quantity');
    }

    private function guestCart(): ?Cart
    {
        $token = request()->cookie(self::COOKIE);

        return is_string($token) && $token !== ''
            ? Cart::query()->whereNull('user_id')->firstWhere('token', $token)
            : null;
    }

    /** @throws ValidationException */
    private function setQuantity(CartItem $item, ProductVariant $variant, int $quantity): void
    {
        $others = CartItem::query()
            ->where('cart_id', $item->cart_id)
            ->where('product_variant_id', $variant->id)
            ->when($item->exists, fn (Builder $query) => $query->whereKeyNot($item->id))
            ->get();
        $limit = $this->limitFor($variant, (int) $others->sum('quantity'));

        if ($quantity > $limit) {
            $item->setRelation('variant', $variant);

            throw ValidationException::withMessages([
                'quantity' => $limit < 1 ? "{$item->fullName()} is sold out." : "Only {$limit} of {$item->fullName()} can be ordered.",
            ]);
        }

        $item->quantity = $quantity;
        $item->save();
    }
}
