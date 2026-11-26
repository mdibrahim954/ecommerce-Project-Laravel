<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockReason;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Vendor;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->variant = ProductVariant::factory()->for(Product::factory()->create(['name' => 'Blue Mug']))->create(['stock' => 10, 'sku' => 'MUG-1']);
    }

    public function test_stock_can_be_added_removed_and_counted_with_a_record(): void
    {
        $this->actingAs($this->admin);
        $url = "/admin/inventory/{$this->variant->id}";

        $this->post($url, ['mode' => 'add', 'quantity' => 5, 'note' => 'Found a box', 'low_stock_level' => 8, 'cost' => 300])->assertSessionHasNoErrors();
        $this->post($url, ['mode' => 'remove', 'quantity' => 3])->assertSessionHasNoErrors();
        $this->post($url, ['mode' => 'set', 'quantity' => 7])->assertSessionHasNoErrors();
        $this->post($url, ['mode' => 'remove', 'quantity' => 99])->assertSessionHasErrors('quantity');

        $this->assertSame(7, $this->variant->refresh()->stock);
        $this->assertSame([[5, 15], [-3, 12], [-5, 7]], StockMovement::query()->orderBy('id')->get()->map(fn (StockMovement $movement): array => [$movement->change, $movement->stock_after])->all());
        $this->assertSame([$this->admin->id, 'Found a box', StockReason::Found], [StockMovement::query()->first()->user_id, StockMovement::query()->first()->note, StockMovement::query()->first()->reason]);
    }

    public function test_orders_and_cancellations_are_written_down(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/cart/items', ['variant_id' => $this->variant->id, 'quantity' => 4]);
        $this->post('/checkout', ['customer_name' => 'A', 'phone' => '01712345678', 'district' => 'Dhaka', 'area' => 'U', 'address' => 'H', 'payment_method' => 'cod']);
        $order = Order::query()->first();
        app(OrderService::class)->changeStatus($order, OrderStatus::Cancelled);

        $this->assertSame(10, $this->variant->refresh()->stock);
        $this->assertSame([[StockReason::Sale, -4, $order->id], [StockReason::Return, 4, $order->id]], StockMovement::query()->orderBy('id')->get()->map(fn (StockMovement $movement): array => [$movement->reason, $movement->change, $movement->order_id])->all());
    }

    public function test_saving_a_product_does_not_undo_sales_made_meanwhile(): void
    {
        $product = $this->variant->product;
        $form = ['name' => $product->name, 'slug' => $product->slug, 'sku' => $product->sku, 'category_id' => $product->category_id, 'price' => 900, 'type' => 'simple', 'is_active' => '1'];
        $this->variant->update(['stock' => 6]);

        $this->actingAs($this->admin)->put("/admin/products/{$product->slug}", [...$form, 'simple' => json_encode(['manage_stock' => true, 'stock' => 10, 'stock_was' => 10])])->assertSessionHasNoErrors();
        $this->assertSame(6, $this->variant->refresh()->stock);
        $this->assertSame(0, StockMovement::query()->count());

        $this->put("/admin/products/{$product->slug}", [...$form, 'simple' => json_encode(['manage_stock' => true, 'stock' => 20, 'stock_was' => 6])]);
        $this->assertSame([20, 14, StockReason::Edit], [$this->variant->refresh()->stock, StockMovement::query()->first()->change, StockMovement::query()->first()->reason]);
    }

    public function test_purchases_bring_stock_in_and_average_the_cost(): void
    {
        $this->variant->update(['cost' => 100]);
        $supplier = Supplier::factory()->create();
        $this->actingAs($this->admin)->post('/admin/purchases', ['supplier_id' => $supplier->id, 'rows' => json_encode([['variant_id' => $this->variant->id, 'quantity' => 10, 'unit_cost' => 200]])])->assertSessionHasNoErrors();
        $purchase = PurchaseOrder::query()->with('items')->first();
        $item = $purchase->items[0];

        $this->post("/admin/purchases/{$purchase->id}/receive", ['received' => [$item->id => 99]])->assertSessionHasErrors('purchase');
        $this->post("/admin/purchases/{$purchase->id}/receive", ['received' => [$item->id => 0]])->assertSessionHasErrors('purchase');
        $this->post("/admin/purchases/{$purchase->id}/receive", ['received' => [$item->id => 4]])->assertSessionHasNoErrors();
        $this->assertSame(['partial', 14, 129], [$purchase->refresh()->status, $this->variant->refresh()->stock, $this->variant->cost]);

        $this->post("/admin/purchases/{$purchase->id}/receive", ['received' => [$item->id => 6]])->assertSessionHasNoErrors();
        $this->assertSame(['received', 20], [$purchase->refresh()->status, $this->variant->refresh()->stock]);
        $this->post("/admin/purchases/{$purchase->id}/receive", ['received' => [$item->id => 1]])->assertSessionHasErrors('purchase');
        $this->post("/admin/purchases/{$purchase->id}/cancel")->assertSessionHasErrors('purchase');
    }

    public function test_purchase_can_be_edited_and_cancelled_before_it_arrives(): void
    {
        $supplier = Supplier::factory()->create();
        $this->actingAs($this->admin)->post('/admin/purchases', ['supplier_id' => $supplier->id, 'rows' => json_encode([['variant_id' => $this->variant->id, 'quantity' => 1, 'unit_cost' => 5]])]);
        $purchase = PurchaseOrder::query()->first();

        $this->put("/admin/purchases/{$purchase->id}", ['supplier_id' => $supplier->id, 'rows' => json_encode([['variant_id' => $this->variant->id, 'quantity' => 8, 'unit_cost' => 50]])])->assertSessionHasNoErrors();
        $this->assertSame(400, $purchase->refresh()->load('items')->total());
        $this->post("/admin/purchases/{$purchase->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame(['cancelled', 10], [$purchase->refresh()->status, $this->variant->refresh()->stock]);
        $this->get("/admin/purchases/{$purchase->id}/edit")->assertNotFound();
    }

    public function test_seller_products_cannot_be_purchased(): void
    {
        $foreign = ProductVariant::factory()->for(Product::factory()->for(Vendor::factory())->create(['name' => 'Seller Bag']))->create();

        $this->actingAs($this->admin)->post('/admin/purchases', ['supplier_id' => Supplier::factory()->create()->id, 'rows' => json_encode([['variant_id' => $foreign->id, 'quantity' => 1, 'unit_cost' => 1]])])->assertSessionHasErrors('rows');
        $this->getJson('/admin/inventory/find?q=Bag')->assertOk()->assertJsonCount(0);
        $this->getJson('/admin/inventory/find?q=MUG')->assertJsonCount(1)->assertJsonPath('0.sku', 'MUG-1');
    }

    public function test_stock_list_filters_and_exports(): void
    {
        $low = ProductVariant::factory()->for(Product::factory()->create(['name' => 'Low Lamp']))->create(['stock' => 2, 'sku' => '=LOW()']);
        $out = ProductVariant::factory()->soldOut()->for(Product::factory()->create(['name' => 'Gone Glass']))->create();
        $this->actingAs($this->admin);

        $this->get('/admin/inventory?show=low')->assertSee('Low Lamp')->assertDontSee('Blue Mug')->assertDontSee('Gone Glass');
        $this->get('/admin/inventory?show=out')->assertSee('Gone Glass')->assertDontSee('Low Lamp');
        $this->variant->update(['low_stock_level' => 50]);
        $this->get('/admin/inventory?show=low')->assertSee('Blue Mug');
        $this->get('/admin/inventory?show=idle')->assertOk()->assertDontSee('Blue Mug');

        $csv = $this->get('/admin/inventory/export')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=LOW()", $csv);
        $this->assertStringContainsString('Blue Mug', $csv);
    }

    public function test_suppliers_can_be_managed(): void
    {
        $this->actingAs($this->admin)->post('/admin/suppliers', ['name' => 'Dhaka Mills', 'is_active' => '1'])->assertSessionHasNoErrors();
        $supplier = Supplier::query()->first();
        $this->put("/admin/suppliers/{$supplier->id}", ['name' => 'Dhaka Textile'])->assertSessionHasNoErrors();
        $this->assertSame(['Dhaka Textile', false], [$supplier->refresh()->name, $supplier->is_active]);

        $this->post('/admin/purchases', ['supplier_id' => $supplier->id, 'rows' => json_encode([['variant_id' => $this->variant->id, 'quantity' => 1, 'unit_cost' => 1]])]);
        $this->delete("/admin/suppliers/{$supplier->id}")->assertSessionHasErrors('supplier');
    }

    public function test_inventory_pages_open_for_staff_with_the_permission_only(): void
    {
        $this->actingAs($this->admin)->post("/admin/inventory/{$this->variant->id}", ['mode' => 'add', 'quantity' => 1]);
        $this->post('/admin/purchases', ['supplier_id' => Supplier::factory()->create()->id, 'rows' => json_encode([['variant_id' => $this->variant->id, 'quantity' => 1, 'unit_cost' => 1]])]);
        $purchase = PurchaseOrder::query()->first();
        $urls = ['/admin/inventory', '/admin/inventory/history', "/admin/inventory/history?variant={$this->variant->id}&reason=found", '/admin/suppliers', '/admin/purchases', '/admin/purchases?status=ordered', '/admin/purchases/create', "/admin/purchases/{$purchase->id}", "/admin/purchases/{$purchase->id}/edit"];

        foreach ($urls as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
            $this->actingAs(User::factory()->moderator()->create())->get($url)->assertForbidden();
        }
    }
}
