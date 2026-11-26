<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\VendorStatus;
use App\Mail\NoticeMail;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorOrder;
use App\Models\VendorPayout;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Mail::fake();
        $this->admin = User::factory()->admin()->create();
        $this->vendor = Vendor::factory()->create(['name' => 'Karim Leather']);
    }

    private function variant(?Vendor $vendor, int $price = 1000): ProductVariant
    {
        return ProductVariant::factory()->for(Product::factory()->create(['vendor_id' => $vendor?->id, 'price' => $price]))->create();
    }

    private function order(ProductVariant ...$variants): Order
    {
        $this->app->forgetScopedInstances();
        $this->actingAs(User::factory()->create());

        foreach ($variants as $variant) {
            $this->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])->assertOk();
        }

        $this->post('/checkout', ['customer_name' => 'Buyer', 'phone' => '01712345678', 'district' => 'Dhaka', 'area' => 'U', 'address' => 'H', 'payment_method' => 'cod'])->assertSessionHasNoErrors();

        return Order::query()->latest('id')->first();
    }

    /** @return array<string, mixed> */
    private function application(array $overrides = []): array
    {
        return ['name' => 'New Store', 'phone' => '01712345678', 'email' => 'new@example.com', 'district' => 'Dhaka', 'address' => 'Road 1', 'payout_method' => 'bkash', 'payout_account' => '01712345678', 'terms' => '1', ...$overrides];
    }

    /** @return array<string, mixed> */
    private function productData(array $overrides = []): array
    {
        return ['name' => 'Seller Belt', 'sku' => 'BELT', 'category_id' => Category::factory()->create()->id, 'price' => 800, 'type' => 'simple', 'is_active' => '1', 'simple' => json_encode(['stock' => 5]), ...$overrides];
    }

    public function test_customer_can_apply_and_admin_approves(): void
    {
        $user = User::factory()->create();
        $this->get('/sell')->assertOk();
        $this->post('/sell', $this->application())->assertRedirect(route('login'));
        $this->actingAs($user)->post('/sell', $this->application(['name' => 'Karim Leather']))->assertSessionHasErrors('name');
        $this->post('/sell', $this->application())->assertRedirect(route('sell'));
        $vendor = Vendor::query()->firstWhere('name', 'New Store');

        $this->assertSame(VendorStatus::Pending, $vendor->status);
        $this->assertNotSame('01712345678', DB::table('vendors')->where('id', $vendor->id)->value('payout_account'));
        $this->get('/seller')->assertRedirect(route('sell'));
        $this->actingAs($user->refresh())->get('/sell')->assertSee('reviewing your application');
        $this->post('/sell', $this->application(['name' => 'Second']))->assertForbidden();

        $this->actingAs($this->admin)->patch("/admin/sellers/view/{$vendor->slug}", ['name' => 'New Store', 'status' => 'approved', 'commission_rate' => '12.5'])->assertSessionHasNoErrors();
        Mail::assertSent(NoticeMail::class, fn (NoticeMail $mail): bool => $mail->hasTo('new@example.com'));
        $this->assertSame(12.5, $vendor->refresh()->commissionRate());
        $this->actingAs($user->refresh())->get('/seller')->assertOk()->assertSee('New Store');
    }

    public function test_staff_cannot_become_sellers(): void
    {
        $this->actingAs($this->admin)->post('/sell', $this->application())->assertForbidden();
        $this->post('/admin/sellers', $this->application(['owner_email' => $this->admin->email]))->assertSessionHasErrors('owner_email');
        $this->post('/admin/sellers', $this->application(['owner_email' => 'nobody@example.com']))->assertSessionHasErrors('owner_email');
        $this->post('/admin/sellers', $this->application(['owner_email' => User::factory()->create()->email]))->assertSessionHasNoErrors();
        $this->assertTrue(Vendor::query()->firstWhere('name', 'New Store')->isApproved());
    }

    public function test_seller_products_wait_for_review(): void
    {
        $this->actingAs($this->vendor->user)->post('/seller/products', $this->productData(['vendor_id' => null, 'approval' => 'approved', 'is_featured' => '1']))->assertSessionHasNoErrors();
        $product = Product::query()->firstWhere('sku', 'BELT');
        $this->assertSame([$this->vendor->id, 'pending', false], [$product->vendor_id, $product->approval, (bool) $product->is_featured]);
        $this->get(route('product.show', $product))->assertNotFound();

        $this->actingAs($this->admin)->get('/admin/sellers/products')->assertOk()->assertSee('Seller Belt');
        $this->patch("/admin/sellers/products/{$product->slug}", ['approval' => 'rejected'])->assertSessionHasErrors('approval_note');
        $this->patch("/admin/sellers/products/{$product->slug}", ['approval' => 'rejected', 'approval_note' => 'Better photos please'])->assertSessionHasNoErrors();
        $this->actingAs($this->vendor->user)->get("/seller/products/{$product->slug}/edit")->assertOk()->assertSee('Better photos please');
        $this->put("/seller/products/{$product->slug}", $this->productData())->assertSessionHasNoErrors();
        $this->assertSame('pending', $product->refresh()->approval);

        $this->actingAs($this->admin)->patch("/admin/sellers/products/{$product->slug}", ['approval' => 'approved']);
        $this->get(route('product.show', $product->refresh()))->assertOk()->assertSee('Karim Leather');
        $this->get('/shop')->assertSee('Seller Belt');
    }

    public function test_sellers_only_reach_their_own_things(): void
    {
        $other = Vendor::factory()->create();
        $foreign = $this->variant($other);
        $order = $this->order($foreign);
        $part = $order->vendorOrders()->first();
        $image = $foreign->product->images()->create(['path' => 'x.jpg']);
        $this->actingAs($this->vendor->user);

        $this->get("/seller/products/{$foreign->product->slug}/edit")->assertNotFound();
        $this->put("/seller/products/{$foreign->product->slug}", $this->productData())->assertForbidden();
        $this->delete("/seller/products/{$foreign->product->slug}")->assertNotFound();
        $this->delete("/seller/products/images/{$image->id}")->assertNotFound();
        $this->post("/seller/inventory/{$foreign->id}", ['mode' => 'add', 'quantity' => 5])->assertNotFound();
        $this->get("/seller/orders/{$part->number}")->assertNotFound();
        $this->patch("/seller/orders/{$part->number}", ['status' => 'shipped'])->assertNotFound();
        $this->get('/seller/inventory')->assertOk()->assertDontSee($foreign->sku);
        $this->get('/seller/products')->assertOk()->assertDontSee($foreign->product->name);
        $this->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/seller')->assertRedirect(route('sell'));
    }

    public function test_sellers_cannot_add_values_to_shared_attributes(): void
    {
        $color = ProductAttribute::query()->create(['name' => 'Shade', 'slug' => 'shade']);
        $color->valueNamed('Red');
        $row = fn (string $value): string => (string) json_encode([['key' => 's', 'id' => $color->id, 'name' => 'Shade', 'values' => [$value]]]);

        $this->actingAs($this->vendor->user)->post('/seller/products', $this->productData(['attribute_rows' => $row('Spam')]))->assertSessionHasErrors('attribute_rows');
        $this->post('/seller/products', $this->productData(['attribute_rows' => $row('red')]))->assertSessionHasNoErrors();
        $this->assertSame(1, $color->values()->count());
        $this->get('/admin/attributes')->assertForbidden();
    }

    public function test_mixed_order_is_split_with_commission(): void
    {
        $second = Vendor::factory()->create();
        $second->forceFill(['commission_rate' => 25])->save();
        $order = $this->order($this->variant(null, 500), $this->variant($this->vendor, 1000), $this->variant($second, 300));

        $this->assertSame(3600, $order->subtotal);
        $this->assertSame([[$this->vendor->id, 2000, 200, 1800], [$second->id, 600, 150, 450]], $order->vendorOrders()->orderBy('vendor_id')->get()->map(fn (VendorOrder $part): array => [$part->vendor_id, $part->subtotal, $part->commission, $part->earning])->all());
        $this->assertSame(1, $order->items()->whereNull('vendor_order_id')->count());
        Mail::assertSent(NoticeMail::class, fn (NoticeMail $mail): bool => $mail->hasTo($this->vendor->email));
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))->assertOk()->assertSee('Sellers in this order')->assertSee('Karim Leather');
        $this->actingAs($this->vendor->user)->get('/seller/orders')->assertOk()->assertSee($order->number.'-'.$this->vendor->id)->assertDontSee($order->number.'-'.$second->id);
    }

    public function test_earnings_arrive_on_delivery_and_are_taken_back_on_return(): void
    {
        $order = $this->order($this->variant($this->vendor));
        $service = app(OrderService::class);
        $this->assertSame([0, 1800], [$this->vendor->balance(), $this->vendor->upcomingEarnings()]);

        $service->changeStatus($order, OrderStatus::Delivered);
        $this->assertSame([1800, 0], [$this->vendor->balance(), $this->vendor->upcomingEarnings()]);
        $service->changeStatus($order, OrderStatus::Delivered);
        $this->assertSame(1800, $this->vendor->balance());

        $service->changeStatus($order, OrderStatus::Returned);
        $this->assertSame([0, OrderStatus::Returned], [$this->vendor->balance(), $order->vendorOrders()->first()->status]);
        $service->changeStatus($order, OrderStatus::Delivered);
        $this->assertSame(1800, $this->vendor->balance());
    }

    public function test_seller_ships_and_the_order_follows(): void
    {
        $order = $this->order($this->variant($this->vendor));
        $part = $order->vendorOrders()->first();
        $this->actingAs($this->vendor->user);

        $this->get("/seller/orders/{$part->number}")->assertOk()->assertSee('Buyer');
        $this->patch("/seller/orders/{$part->number}", ['status' => 'delivered'])->assertSessionHasErrors('status');
        $this->patch("/seller/orders/{$part->number}", ['status' => 'processing'])->assertSessionHasNoErrors();
        $this->patch("/seller/orders/{$part->number}", ['status' => 'shipped', 'courier' => 'Pathao', 'tracking_number' => 'PX1'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Shipped, $order->refresh()->status);
        $this->patch("/seller/orders/{$part->number}", ['status' => 'processing'])->assertSessionHasErrors('status');
        $this->actingAs($order->user)->get(route('account.orders.show', $order))->assertOk()->assertSee('PX1')->assertSee('Sold by Karim Leather');
    }

    public function test_order_with_own_items_is_not_shipped_by_a_seller(): void
    {
        $order = $this->order($this->variant(null), $this->variant($this->vendor));
        $this->actingAs($this->vendor->user)->patch('/seller/orders/'.$order->vendorOrders()->first()->number, ['status' => 'shipped']);

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
    }

    public function test_payouts_are_limited_held_and_recorded(): void
    {
        $this->vendor->transactions()->create(['type' => 'earning', 'amount' => 2000]);
        $this->actingAs($this->vendor->user);

        $this->post('/seller/payouts', ['amount' => 100])->assertSessionHasErrors('amount');
        $this->post('/seller/payouts', ['amount' => 2001])->assertSessionHasErrors('amount');
        $this->post('/seller/payouts', ['amount' => 1500])->assertSessionHasNoErrors();
        $this->assertSame([2000, 500], [$this->vendor->balance(), $this->vendor->availableBalance()]);
        $this->post('/seller/payouts', ['amount' => 600])->assertSessionHasErrors('amount');
        $payout = VendorPayout::query()->first();

        $this->actingAs($this->admin)->get('/admin/sellers/payouts')->assertOk()->assertSee('01712345678');
        $this->patch("/admin/sellers/payouts/{$payout->id}", ['decision' => 'paid'])->assertSessionHasErrors('reference');
        $this->patch("/admin/sellers/payouts/{$payout->id}", ['decision' => 'paid', 'reference' => 'TRX9'])->assertSessionHasNoErrors();
        $this->assertSame([500, 'paid'], [$this->vendor->balance(), $payout->refresh()->status]);
        $this->patch("/admin/sellers/payouts/{$payout->id}", ['decision' => 'paid', 'reference' => 'TRX9'])->assertSessionHasErrors('payout');
        $this->assertSame(500, $this->vendor->balance());
    }

    public function test_rejected_payout_frees_the_money(): void
    {
        $this->vendor->transactions()->create(['type' => 'earning', 'amount' => 1000]);
        $this->actingAs($this->vendor->user)->post('/seller/payouts', ['amount' => 1000]);
        $this->actingAs($this->admin)->patch('/admin/sellers/payouts/'.VendorPayout::query()->value('id'), ['decision' => 'rejected', 'note' => 'Wrong number']);

        $this->assertSame(1000, $this->vendor->availableBalance());
        $this->post("/admin/sellers/view/{$this->vendor->slug}/adjust", ['amount' => -200, 'reason' => 'Courier fee'])->assertSessionHasNoErrors();
        $this->assertSame(800, $this->vendor->balance());
        $this->post("/admin/sellers/view/{$this->vendor->slug}/adjust", ['amount' => 0, 'reason' => 'x'])->assertSessionHasErrors('amount');
    }

    public function test_suspended_stores_disappear_with_their_products(): void
    {
        $variant = $this->variant($this->vendor);
        $this->get(route('store.show', $this->vendor))->assertOk()->assertSee($variant->product->name);
        $this->get('/stores')->assertSee('Karim Leather');
        $this->actingAs($this->admin)->patch("/admin/sellers/view/{$this->vendor->slug}", ['name' => 'Karim Leather', 'status' => 'suspended', 'status_note' => 'Late parcels']);

        $this->get(route('store.show', $this->vendor))->assertNotFound();
        $this->get(route('product.show', $variant->product))->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($this->vendor->slug);
        $this->actingAs(User::factory()->create())->postJson('/cart/items', ['variant_id' => $variant->id])->assertJsonValidationErrors('variant_id');
        $this->actingAs($this->vendor->user)->get('/seller')->assertRedirect(route('sell'));
        $this->get('/sell')->assertSee('Late parcels');
    }

    public function test_marketplace_can_be_switched_off(): void
    {
        $variant = $this->variant($this->vendor);
        Setting::put(['marketplace_enabled' => '0']);

        foreach (['/stores', '/sell', route('store.show', $this->vendor), route('product.show', $variant->product)] as $url) {
            $this->get($url)->assertNotFound();
        }

        $this->get('/')->assertOk()->assertDontSee('Sell with us');
    }

    public function test_removing_the_owner_pauses_the_store_but_keeps_its_books(): void
    {
        $this->vendor->transactions()->create(['type' => 'earning', 'amount' => 700]);
        $super = User::factory()->superAdmin()->create();
        $this->actingAs($super)->delete("/admin/users/{$this->vendor->user_id}")->assertSessionHas('status');

        $this->assertSame([null, VendorStatus::Suspended, 700], [$this->vendor->refresh()->user_id, $this->vendor->status, $this->vendor->balance()]);
        $this->get('/admin/sellers')->assertOk()->assertSee('Removed');
        $this->get("/admin/sellers/view/{$this->vendor->slug}")->assertOk();
    }

    public function test_store_profile_can_be_edited_and_old_address_redirects(): void
    {
        $old = $this->vendor->slug;
        $this->actingAs($this->vendor->user)->put('/seller/store', [...$this->application(['name' => 'Karim and Sons']), 'logo' => UploadedFile::fake()->image('l.png', 100, 100)])->assertSessionHasNoErrors();
        $this->vendor->refresh();

        $this->assertSame(['Karim and Sons', 'karim-and-sons'], [$this->vendor->name, $this->vendor->slug]);
        Storage::disk('public')->assertExists($this->vendor->logo);
        $this->get("/store/{$old}")->assertMovedPermanently()->assertRedirect(route('store.show', $this->vendor));
    }

    public function test_seller_stock_and_every_panel_page(): void
    {
        $variant = $this->variant($this->vendor);
        Review::factory()->for($variant->product)->create();
        $this->vendor->transactions()->create(['type' => 'earning', 'amount' => 900]);
        $this->order($this->variant($this->vendor));
        $this->actingAs($this->vendor->user)->post("/seller/inventory/{$variant->id}", ['mode' => 'set', 'quantity' => 40])->assertSessionHasNoErrors();
        $this->assertSame(40, $variant->refresh()->stock);

        foreach (['', '/products', '/products/create', "/products/{$variant->product->slug}/edit", '/inventory', '/inventory/history', '/orders', '/earnings', '/reviews', '/store'] as $url) {
            $this->get('/seller'.$url)->assertOk();
        }

        $this->get('/seller/inventory/export')->assertOk();
        $this->get('/account')->assertSee('Seller panel');
    }

    public function test_admin_seller_pages_need_the_permission(): void
    {
        $this->variant($this->vendor);

        foreach (['/admin/sellers', '/admin/sellers?status=approved', '/admin/sellers/create', '/admin/sellers/products', '/admin/sellers/payouts', "/admin/sellers/view/{$this->vendor->slug}", "/admin/products?vendor={$this->vendor->id}", '/admin/products?vendor=own', '/admin/settings'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }

        $this->actingAs(User::factory()->moderator()->create())->get('/admin/sellers')->assertForbidden();
    }
}
