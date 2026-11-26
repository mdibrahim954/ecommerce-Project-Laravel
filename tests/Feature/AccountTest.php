<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_pages_need_sign_in_and_open_for_customers(): void
    {
        $this->get('/account')->assertRedirect(route('login'));

        $user = User::factory()->create();
        $order = Order::factory()->for($user)->create();
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create();
        $user->wishlist()->attach($product);

        foreach (['/account', '/account/orders', "/account/orders/{$order->number}", '/account/wishlist', '/account/addresses', '/account/addresses/create', '/account/profile'] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }
    }

    public function test_wishlist_toggles(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->create())->postJson(route('wishlist.toggle', $product))->assertJsonPath('saved', true);
        $this->postJson(route('wishlist.toggle', $product))->assertJsonPath('saved', false);
    }

    public function test_addresses_are_saved_and_kept_private(): void
    {
        $user = User::factory()->create();
        $data = ['label' => 'Home', 'name' => 'A', 'phone' => '01712345678', 'district' => 'Dhaka', 'area' => 'Uttara', 'address' => 'House 1'];

        $this->actingAs($user)->post('/account/addresses', $data)->assertRedirect();
        $address = $user->addresses()->first();
        $this->assertTrue($address->is_default);

        $this->actingAs(User::factory()->create())->get("/account/addresses/{$address->id}/edit")->assertNotFound();
        $this->delete("/account/addresses/{$address->id}")->assertNotFound();
    }

    public function test_only_buyers_with_a_delivered_order_can_review(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $review = ['rating' => 5, 'body' => 'Great fit'];

        $this->actingAs($user)->post(route('reviews.store', $product), $review)->assertSessionHasErrors('body');

        Order::factory()->for($user)->create(['status' => OrderStatus::Delivered])->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name, 'sku' => 'X', 'options' => [['name' => 'Size', 'value' => 'M']], 'price' => 1000, 'quantity' => 1, 'total' => 1000,
        ]);

        $this->post(route('reviews.store', $product), $review)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reviews', ['product_id' => $product->id, 'is_approved' => false]);
    }

    public function test_profile_and_password_can_be_changed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/account/profile', ['name' => 'New Name', 'email' => $user->email, 'phone' => $user->phone])->assertSessionHasNoErrors();
        $this->assertSame('New Name', $user->refresh()->name);

        $this->put('/account/password', ['current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertSessionHasErrors('current_password');
        $this->put('/account/password', ['current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])->assertSessionHasNoErrors();
    }
}
