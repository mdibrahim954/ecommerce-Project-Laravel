<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function variant(int $price = 1000, int $stock = 10): ProductVariant
    {
        return ProductVariant::factory()->for(Product::factory()->create(['price' => $price]))->create(['stock' => $stock]);
    }

    /** @param array<string, mixed> $overrides */
    private function checkout(array $overrides = []): TestResponse
    {
        return $this->post('/checkout', [
            'customer_name' => 'Sadia Rahman', 'phone' => '01712345678', 'district' => 'Dhaka', 'area' => 'Uttara',
            'address' => 'House 1', 'payment_method' => 'cod', ...$overrides,
        ]);
    }

    public function test_guest_cart_is_kept_by_cookie_and_can_be_changed(): void
    {
        $variant = $this->variant();
        $response = $this->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])->assertOk()->assertJsonPath('cart.count', 2)->assertJsonPath('cart.subtotal', 2000);
        $token = $response->getCookie(CartService::COOKIE)->getValue();
        $item = Cart::query()->first()->items()->first();

        $this->withCookie(CartService::COOKIE, $token)->withCredentials()->patchJson("/cart/items/{$item->id}", ['quantity' => 3])->assertOk()->assertJsonPath('cart.count', 3);
        $this->deleteJson("/cart/items/{$item->id}")->assertOk()->assertJsonPath('cart.count', 0);
    }

    public function test_cart_refuses_more_than_stock(): void
    {
        $variant = $this->variant(stock: 1);

        $this->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])->assertUnprocessable();
    }

    public function test_nobody_can_change_another_cart(): void
    {
        $variant = $this->variant();
        $this->actingAs(User::factory()->create())->postJson('/cart/items', ['variant_id' => $variant->id]);
        $item = Cart::query()->first()->items()->first();

        $this->app->forgetScopedInstances();
        $this->actingAs(User::factory()->create())->patchJson("/cart/items/{$item->id}", ['quantity' => 5])->assertNotFound();
        $this->deleteJson("/cart/items/{$item->id}")->assertNotFound();
    }

    public function test_guest_cart_moves_into_the_account_on_sign_in(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant();
        $token = $this->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])->getCookie(CartService::COOKIE)->getValue();

        $this->withCookie(CartService::COOKIE, $token)->post('/login', ['login' => $user->email, 'password' => 'password']);

        $this->assertSame(2, (int) Cart::query()->firstWhere('user_id', $user->id)->items()->sum('quantity'));
    }

    public function test_order_takes_stock_and_empties_the_cart(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant(price: 500);
        $this->actingAs($user)->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2]);

        $response = $this->checkout();
        $order = Order::query()->with('items')->first();

        $response->assertRedirect(route('checkout.thank-you', $order));
        $this->get(route('checkout.thank-you', $order))->assertOk()->assertSee($order->number);
        $this->assertSame([1000, 70, 1070], [$order->subtotal, $order->shipping, $order->total]);
        $this->assertSame(8, $variant->refresh()->stock);
        $this->assertSame(2, $variant->product->sold_count);
        $this->assertSame(0, Cart::query()->first()->items()->count());
    }

    public function test_guest_can_order_and_track_it_by_phone(): void
    {
        $token = $this->postJson('/cart/items', ['variant_id' => $this->variant()->id])->getCookie(CartService::COOKIE)->getValue();
        $this->withCookie(CartService::COOKIE, $token)->checkout();
        $order = Order::query()->first();

        $this->assertNull($order->user_id);
        $this->post('/track-order', ['number' => $order->number, 'phone' => '+8801712345678'])->assertOk()->assertSee($order->number);
        $this->post('/track-order', ['number' => $order->number, 'phone' => '01799999999'])->assertSessionHasErrors('number');
    }

    public function test_delivery_charge_depends_on_district_and_free_limit(): void
    {
        $user = User::factory()->create();
        $cheap = $this->variant(price: 500);
        $dear = $this->variant(price: 2000);

        $this->actingAs($user)->postJson('/cart/items', ['variant_id' => $cheap->id]);
        $this->checkout(['district' => 'Sylhet']);
        $this->postJson('/cart/items', ['variant_id' => $dear->id]);
        $this->checkout(['district' => 'Sylhet']);

        $this->assertSame([130, 0], Order::query()->orderBy('id')->pluck('shipping')->all());
    }

    public function test_coupon_is_applied_counted_and_validated(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'SAVE10', 'value' => 10, 'max_discount' => 150]);
        Coupon::factory()->expired()->create(['code' => 'OLD']);
        Coupon::factory()->create(['code' => 'BIG', 'min_order' => 9000]);
        $this->actingAs(User::factory()->create())->postJson('/cart/items', ['variant_id' => $this->variant(price: 2000)->id]);

        $this->postJson('/cart/coupon', ['code' => 'OLD'])->assertUnprocessable();
        $this->postJson('/cart/coupon', ['code' => 'BIG'])->assertUnprocessable();
        $this->postJson('/cart/coupon', ['code' => 'save10'])->assertOk()->assertJsonPath('cart.discount', 150);
        $this->checkout();

        $this->assertSame([150, 1850], [Order::query()->first()->discount, Order::query()->first()->total]);
        $this->assertSame(1, $coupon->refresh()->used_count);
    }

    public function test_mobile_payment_needs_a_transaction_id(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/cart/items', ['variant_id' => $this->variant()->id]);

        $this->checkout(['payment_method' => 'bkash'])->assertSessionHasErrors('transaction_id');
        $this->checkout(['payment_method' => 'bkash', 'transaction_id' => 'AB12CD34'])->assertSessionHasNoErrors();
        $this->assertSame('AB12CD34', Order::query()->first()->transaction_id);
    }

    public function test_order_fails_when_stock_ran_out_meanwhile(): void
    {
        $variant = $this->variant(stock: 2);
        $this->actingAs(User::factory()->create())->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2]);
        $variant->update(['stock' => 1]);

        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, $variant->refresh()->stock);
    }

    public function test_cancelling_returns_stock_and_delivery_marks_cash_paid(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant();
        $this->actingAs($user)->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 4]);
        $this->checkout();
        $order = Order::query()->first();

        $this->post(route('account.orders.cancel', $order))->assertSessionHas('status');
        $this->assertSame(10, $variant->refresh()->stock);

        app(OrderService::class)->changeStatus($order->refresh(), OrderStatus::Delivered);
        $this->assertSame(6, $variant->refresh()->stock);
        $this->assertSame(PaymentStatus::Paid, $order->refresh()->payment_status);

        $this->post(route('account.orders.cancel', $order))->assertSessionHasErrors('order');
    }

    public function test_customers_cannot_see_each_others_orders(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->create())->get(route('account.orders.show', $order))->assertNotFound();
        $this->get(route('checkout.thank-you', $order))->assertNotFound();
    }
}
