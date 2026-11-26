<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function actingAsAdmin(): static
    {
        return $this->actingAs(User::factory()->admin()->create());
    }

    /** @return array<string, mixed> */
    private function productData(Category $category, array $overrides = []): array
    {
        return [
            'name' => 'Silk Panjabi', 'sku' => 'SP-1', 'category_id' => $category->id, 'price' => 2000, 'sale_price' => 1500, 'is_active' => '1',
            'size_chart' => "Size, S, M\nChest, 20, 21",
            'type' => 'variable',
            'attribute_rows' => json_encode([['key' => 's', 'name' => 'Fit', 'values' => ['M', 'L'], 'is_variation' => true]]),
            'variant_rows' => json_encode([['key' => 'v1', 'options' => ['s' => 'M'], 'sku' => 'SP-1-M', 'stock' => 5]]),
            ...$overrides,
        ];
    }

    public function test_dashboard_is_closed_to_guests_and_customers(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->post('/admin/products', [])->assertForbidden();
    }

    public function test_every_admin_page_opens(): void
    {
        $product = Product::factory()->onSale()->create(['sold_count' => 3]);
        ProductVariant::factory()->for($product)->soldOut()->create();
        $child = Category::factory()->create(['parent_id' => $product->category_id]);
        $customer = User::factory()->create();
        $orders = Order::factory()->count(2)->for($customer)->create();
        $coupon = Coupon::factory()->create();
        $banner = Banner::query()->create(['position' => 'hero', 'title' => 'W', 'image' => 'a.jpg']);
        $page = Page::query()->create(['title' => 'About', 'slug' => 'about', 'body' => 'Hi']);
        $message = ContactMessage::query()->create(['name' => 'A', 'email' => 'a@example.com', 'subject' => 'S', 'message' => 'M']);
        Review::factory()->count(2)->create();
        Subscriber::query()->create(['email' => 'a@example.com']);

        $urls = [
            '', '/orders', "/orders?status=pending&q={$orders[0]->number}", "/orders/{$orders[0]->number}", "/orders/{$orders[0]->number}/invoice",
            '/products', '/products?status=sale&category='.$product->category_id, '/products/create', "/products/{$product->slug}/edit",
            '/categories', '/categories/create', "/categories/{$child->slug}/edit", '/customers', "/customers/{$customer->id}",
            '/coupons', '/coupons/create', "/coupons/{$coupon->id}/edit", '/banners', '/banners/create', "/banners/{$banner->id}/edit",
            '/pages', '/pages/create', "/pages/{$page->slug}/edit", '/reviews', '/messages', "/messages/{$message->id}", '/subscribers', '/settings', '/profile',
        ];

        $this->actingAsAdmin();

        $this->withoutExceptionHandling();

        foreach ($urls as $url) {
            $this->assertSame(200, $this->get('/admin'.$url)->status(), "/admin{$url}");
        }
    }

    public function test_admin_can_create_edit_and_delete_a_product(): void
    {
        $category = Category::factory()->create();

        $this->actingAsAdmin()->post('/admin/products', $this->productData($category, ['images' => [UploadedFile::fake()->image('a.jpg', 300, 400)]]))->assertSessionHasNoErrors();
        $product = Product::query()->with(['images', 'variants'])->firstWhere('slug', 'silk-panjabi');
        $this->assertSame([['Size', 'S', 'M'], ['Chest', '20', '21']], $product->size_chart);
        Storage::disk('public')->assertExists($product->images[0]->path);
        $this->assertTrue($product->is_active);

        $this->put("/admin/products/{$product->slug}", $this->productData($category, [
            'name' => 'Silk Panjabi New',
            'attribute_rows' => json_encode([['key' => 's', 'id' => $product->productAttributes()->value('product_attributes.id'), 'name' => 'Fit', 'values' => ['M', 'L'], 'is_variation' => true]]),
            'variant_rows' => json_encode([
                ['key' => 'v1', 'id' => $product->variants[0]->id, 'options' => ['s' => 'M'], 'sku' => 'SP-1-M', 'stock' => 9],
                ['key' => 'v2', 'options' => ['s' => 'L'], 'sku' => 'SP-1-L', 'stock' => 2],
            ]),
        ]))->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertSame([9, 2], $product->variants()->orderBy('id')->pluck('stock')->all());

        $this->delete(route('admin.products.images.destroy', $product->images[0]))->assertSessionHas('status');
        Storage::disk('public')->assertMissing($product->images[0]->path);

        $this->delete("/admin/products/{$product->slug}")->assertSessionHas('status');
        $this->assertSoftDeleted($product);
    }

    public function test_product_form_rejects_bad_prices_and_repeated_variants(): void
    {
        $this->actingAsAdmin()->post('/admin/products', $this->productData(Category::factory()->create(), ['sale_price' => 3000]))->assertSessionHasErrors('sale_price');

        $this->post('/admin/products', $this->productData(Category::factory()->create(), [
            'variant_rows' => json_encode([['key' => 'a', 'options' => ['s' => 'M']], ['key' => 'b', 'options' => ['s' => 'm']]]),
        ]))->assertSessionHasErrors('variant_rows');
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->actingAsAdmin()->delete(route('admin.categories.destroy', $product->category))->assertSessionHasErrors('category');
        $this->assertModelExists($product->category);
    }

    public function test_admin_can_manage_categories_coupons_banners_and_pages(): void
    {
        $this->actingAsAdmin();

        $this->post('/admin/categories', ['name' => 'Shawls', 'layout' => 'topbar', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['slug' => 'shawls', 'layout' => 'topbar']);

        $this->post('/admin/coupons', ['code' => 'eid25', 'type' => 'percent', 'value' => 25, 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('coupons', ['code' => 'EID25', 'value' => 25]);
        $this->post('/admin/coupons', ['code' => 'BAD', 'type' => 'percent', 'value' => 120])->assertSessionHasErrors('value');

        $this->post('/admin/banners', ['position' => 'hero', 'title' => 'Eid', 'link' => 'javascript:alert(1)', 'image' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasErrors('link');
        $this->post('/admin/banners', ['position' => 'hero', 'title' => 'Eid', 'link' => '/sale', 'image' => UploadedFile::fake()->image('b.jpg'), 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('banners', ['title' => 'Eid', 'link' => '/sale']);

        $this->post('/admin/pages', ['title' => 'Careers', 'body' => '**Join** us <script>alert(1)</script>', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->get('/page/careers')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('<strong>Join</strong>', false);
    }

    public function test_admin_can_update_an_order_and_a_customer(): void
    {
        $order = Order::factory()->create();

        $this->actingAsAdmin()->patch(route('admin.orders.update', $order), ['status' => 'shipped', 'payment_status' => 'paid', 'note' => 'Sent by courier'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Shipped, $order->refresh()->status);
        $this->assertDatabaseHas('order_histories', ['order_id' => $order->id, 'status' => 'shipped', 'note' => 'Sent by courier']);

        $this->patch(route('admin.customers.update', $order->user), ['is_active' => '0']);
        $this->assertFalse($order->user->refresh()->is_active);
    }

    public function test_settings_change_the_store(): void
    {
        $this->actingAsAdmin()->put('/admin/settings', [...Setting::DEFAULTS, 'announcement' => 'Eid offers are live', 'tiktok' => ''])->assertSessionHasNoErrors();

        $this->get('/')->assertSee('Eid offers are live');
    }
}
