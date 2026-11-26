<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProductVariationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ProductAttribute $material;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->superAdmin()->create();
        $this->material = ProductAttribute::query()->create(['name' => 'Material', 'slug' => 'material', 'type' => 'select']);
    }

    /**
     * @param  list<array<string, mixed>>  $variants
     * @param  array<string, mixed>  $overrides
     */
    private function saveProduct(array $variants, array $overrides = [], ?Product $product = null): TestResponse
    {
        $data = [
            'name' => 'Custom Mug', 'sku' => 'MUG', 'category_id' => $product?->category_id ?? Category::factory()->create()->id, 'price' => 500, 'is_active' => '1', 'type' => 'variable',
            'attribute_rows' => json_encode([
                ['key' => 'm', 'id' => $this->material->id, 'name' => 'Material', 'values' => ['Cotton', 'Silk'], 'is_variation' => true, 'is_visible' => true],
                ['key' => 'p', 'name' => 'Print', 'type' => 'button', 'values' => ['Logo', 'Plain'], 'is_variation' => true, 'is_visible' => true],
            ]),
            'variant_rows' => json_encode($variants),
            'simple' => json_encode(['manage_stock' => true, 'stock' => 7]),
            ...$overrides,
        ];

        return $this->actingAs($this->admin)->{$product ? 'put' : 'post'}($product ? "/admin/products/{$product->slug}" : '/admin/products', $data);
    }

    private function mug(): Product
    {
        $this->saveProduct([
            ['key' => 'a', 'options' => ['m' => 'Cotton', 'p' => 'Logo'], 'sku' => 'MUG-CL', 'price' => 700, 'sale_price' => 600, 'stock' => 3, 'weight' => 250, 'description' => 'With our logo'],
            ['key' => 'b', 'options' => ['m' => 'Silk', 'p' => ''], 'price' => 900, 'stock' => 5, 'is_default' => true],
        ])->assertSessionHasNoErrors();

        return Product::query()->firstWhere('sku', 'MUG');
    }

    public function test_any_attribute_can_drive_variations(): void
    {
        $product = $this->mug();

        $this->assertSame(['Material', 'Print'], $product->productAttributes->pluck('name')->all());
        $this->assertTrue($product->productAttributes[0]->isShared());
        $this->assertSame($product->id, $product->productAttributes[1]->product_id);
        $this->assertSame(['Cotton', 'Silk'], $this->material->values()->pluck('name')->all());

        [$logo, $silk] = $product->variants()->with('values')->get()->all();
        $this->assertSame([600, 700, 14], [$logo->currentPrice(), $logo->regularPrice(), $logo->discountPercent()]);
        $this->assertCount(2, $logo->values);
        $this->assertCount(1, $silk->values);
        $this->assertSame('MUG-SILK', $silk->sku);
        $this->assertSame([600, 900, 14], [$product->min_price, $product->max_price, $product->discount_percent]);
    }

    public function test_store_page_shows_options_and_price_range(): void
    {
        $product = $this->mug();

        $this->get(route('product.show', $product))->assertOk()->assertSee('৳600 – ৳900')->assertSeeInOrder(['Material', 'Cotton', 'Silk', 'Print', 'Logo', 'Plain'])->assertSee('AggregateOffer')->assertSee('Additional information');
        $this->get('/shop')->assertSee('৳600 – ৳900');
        $this->get('/shop?attr[material][]=silk')->assertSee($product->name);
        $this->get('/shop?attr[material][]=nothing')->assertDontSee($product->name);
        $this->get('/shop?min=850&max=950')->assertSee($product->name);
    }

    public function test_variation_without_a_value_needs_the_shopper_to_choose_one(): void
    {
        $product = $this->mug();
        $silk = $product->variants()->firstWhere('sku', 'MUG-SILK');
        $print = $product->productAttributes()->firstWhere('name', 'Print');
        [$logo, $plain] = $print->values()->get()->all();
        $this->actingAs(User::factory()->create());

        $this->postJson('/cart/items', ['variant_id' => $silk->id])->assertJsonValidationErrors('options');
        $this->postJson('/cart/items', ['variant_id' => $silk->id, 'options' => [$print->id => 999999]])->assertJsonValidationErrors('options');
        $this->postJson('/cart/items', ['variant_id' => $silk->id, 'quantity' => 3, 'options' => [$print->id => $logo->id]])->assertOk()->assertJsonPath('cart.items.0.options', 'Material: Silk, Print: Logo');
        $this->postJson('/cart/items', ['variant_id' => $silk->id, 'quantity' => 2, 'options' => [$print->id => $plain->id]])->assertOk()->assertJsonCount(2, 'cart.items')->assertJsonPath('cart.subtotal', 4500);
        $this->postJson('/cart/items', ['variant_id' => $silk->id, 'options' => [$print->id => $plain->id]])->assertJsonValidationErrors('quantity');
    }

    public function test_order_uses_the_variation_price_and_keeps_its_options(): void
    {
        $variant = $this->mug()->variants()->firstWhere('sku', 'MUG-CL');
        $this->actingAs(User::factory()->create())->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 2])->assertOk()->assertJsonPath('cart.subtotal', 1200);
        $this->post('/checkout', ['customer_name' => 'A', 'phone' => '01712345678', 'district' => 'Dhaka', 'area' => 'U', 'address' => 'H', 'payment_method' => 'cod'])->assertSessionHasNoErrors();

        $item = Order::query()->first()->items()->first();
        $this->assertSame([600, 'MUG-CL', 'Material: Cotton, Print: Logo'], [$item->price, $item->sku, $item->optionLabel()]);
        $this->assertSame(1, $variant->refresh()->stock);
    }

    public function test_two_lines_of_one_variation_cannot_oversell_it(): void
    {
        $silk = $this->mug()->variants()->firstWhere('sku', 'MUG-SILK');
        $print = $silk->product->productAttributes()->firstWhere('name', 'Print');
        [$logo, $plain] = $print->values()->get()->all();
        $this->actingAs(User::factory()->create());
        $this->postJson('/cart/items', ['variant_id' => $silk->id, 'quantity' => 3, 'options' => [$print->id => $logo->id]]);
        $this->postJson('/cart/items', ['variant_id' => $silk->id, 'quantity' => 2, 'options' => [$print->id => $plain->id]]);
        $silk->update(['stock' => 4]);

        $this->post('/checkout', ['customer_name' => 'A', 'phone' => '01712345678', 'district' => 'Dhaka', 'area' => 'U', 'address' => 'H', 'payment_method' => 'cod'])->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_uncounted_stock_never_runs_out_or_changes(): void
    {
        $product = Product::factory()->create();
        $variant = ProductVariant::factory()->for($product)->create(['manage_stock' => false, 'stock' => 0]);
        $this->actingAs(User::factory()->create())->postJson('/cart/items', ['variant_id' => $variant->id, 'quantity' => 8])->assertOk();
        $this->post('/checkout', ['customer_name' => 'A', 'phone' => '01712345678', 'district' => 'Dhaka', 'area' => 'U', 'address' => 'H', 'payment_method' => 'cod']);

        app(OrderService::class)->changeStatus(Order::query()->first(), OrderStatus::Cancelled);
        $this->assertSame(0, $variant->refresh()->stock);
    }

    public function test_disabled_variations_cannot_be_bought_or_seen(): void
    {
        $product = $this->mug();
        $variant = $product->variants()->firstWhere('sku', 'MUG-CL');
        $this->actingAs($customer = User::factory()->create())->postJson('/cart/items', ['variant_id' => $variant->id]);
        $variant->update(['is_active' => false]);

        $this->postJson('/cart/items', ['variant_id' => $variant->id])->assertJsonValidationErrors('variant_id');
        $this->get('/cart')->assertOk()->assertDontSee('MUG-CL');
        $this->assertSame([900, 900], [$product->refresh()->min_price, $product->max_price]);
        $this->assertSame(1, Cart::query()->firstWhere('user_id', $customer->id)->items()->count());
    }

    public function test_variations_can_be_edited_reordered_and_removed_without_losing_ids(): void
    {
        $product = $this->mug();
        [$first, $second] = $product->variants()->get()->all();
        $print = $product->productAttributes()->firstWhere('name', 'Print');

        $this->saveProduct([
            ['key' => 'b', 'id' => $second->id, 'options' => ['m' => 'Silk', 'p' => 'Plain'], 'sku' => 'MUG-CL', 'stock' => 1],
            ['key' => 'a', 'id' => $first->id, 'options' => ['m' => 'Cotton', 'p' => 'Plain'], 'sku' => 'MUG-SILK', 'stock' => 2],
        ], ['attribute_rows' => json_encode([
            ['key' => 'm', 'id' => $this->material->id, 'name' => 'Material', 'values' => ['Silk', 'Cotton'], 'is_variation' => true],
            ['key' => 'p', 'id' => $print->id, 'name' => 'Print style', 'values' => ['Plain'], 'is_variation' => true],
        ])], $product)->assertSessionHasNoErrors();

        $this->assertSame([$second->id, $first->id], $product->variants()->pluck('id')->all());
        $this->assertSame('MUG-SILK', $first->refresh()->sku);
        $this->assertSame('Print style', $print->refresh()->name);

        $this->saveProduct([['key' => 'a', 'id' => $first->id, 'options' => ['m' => 'Cotton', 'p' => '']]], [], $product->refresh())->assertSessionHasNoErrors();
        $this->assertModelMissing($second);
    }

    public function test_variation_photo_can_be_uploaded_or_chosen(): void
    {
        $this->saveProduct([['key' => 'a', 'options' => ['m' => 'Cotton', 'p' => 'Logo'], 'stock' => 1]], ['variant_images' => ['a' => UploadedFile::fake()->image('a.jpg', 300, 400)]])->assertSessionHasNoErrors();
        $product = Product::query()->firstWhere('sku', 'MUG');
        $variant = $product->variants()->first();

        $this->assertNotNull($variant->product_image_id);
        Storage::disk('public')->assertExists($variant->image->path);

        $foreign = Product::factory()->create()->images()->create(['path' => 'x.jpg']);
        $this->saveProduct([['key' => 'a', 'id' => $variant->id, 'options' => ['m' => 'Cotton', 'p' => 'Logo'], 'image_id' => $foreign->id]], [], $product);
        $this->assertNull($variant->refresh()->product_image_id);
    }

    public function test_bad_variations_are_refused(): void
    {
        $ok = ['key' => 'a', 'options' => ['m' => 'Cotton', 'p' => 'Logo']];

        $this->saveProduct([])->assertSessionHasErrors('variant_rows');
        $this->saveProduct([['key' => 'a', 'options' => ['m' => 'Wool']]])->assertSessionHasErrors('variant_rows');
        $this->saveProduct([[...$ok, 'sale_price' => 500]])->assertSessionHasErrors('variant_rows');
        $this->saveProduct([[...$ok, 'sku' => 'X'], ['key' => 'b', 'options' => ['m' => 'Silk'], 'sku' => 'x']])->assertSessionHasErrors('variant_rows');
        $this->saveProduct([$ok], ['attribute_rows' => json_encode([['key' => 'm', 'name' => 'Material', 'values' => ['A'], 'is_variation' => false]])])->assertSessionHasErrors('attribute_rows');
        $this->saveProduct([$ok], ['attribute_rows' => json_encode([['key' => 'm', 'name' => 'Material', 'values' => []]])])->assertSessionHasErrors('attribute_rows.0.values');
        $this->assertSame(0, Product::query()->count());
    }

    public function test_simple_products_need_no_variations(): void
    {
        $this->saveProduct([], ['type' => 'simple', 'sale_price' => 400])->assertSessionHasNoErrors();
        $product = Product::query()->firstWhere('sku', 'MUG');
        $variant = $product->variants()->sole();

        $this->assertSame([7, 400, 'MUG'], [$variant->stock, $variant->currentPrice(), $variant->sku]);
        $this->assertTrue($product->optionGroups()->isEmpty());
        $this->get(route('product.show', $product))->assertOk()->assertSee('Cotton, Silk');
        $this->actingAs(User::factory()->create())->postJson('/cart/items', ['variant_id' => $variant->id])->assertOk()->assertJsonPath('cart.items.0.options', '');
        $this->get('/shop?attr[material][]=silk')->assertSee($product->name);
    }

    public function test_switching_between_simple_and_variable_keeps_one_variant(): void
    {
        $product = $this->mug();
        $keptId = $product->variants()->first()->id;

        $this->saveProduct([], ['type' => 'simple'], $product)->assertSessionHasNoErrors();
        $this->assertSame([$keptId], $product->variants()->pluck('id')->all());
        $this->assertSame(0, $product->variants()->first()->values()->count());
        $this->assertSame([500, 500], [$product->refresh()->min_price, $product->max_price]);
    }

    public function test_attributes_and_values_can_be_managed(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/attributes', ['name' => 'Scent', 'type' => 'button', 'values' => 'Rose, Musk, rose'])->assertSessionHasNoErrors();
        $scent = ProductAttribute::query()->firstWhere('slug', 'scent');
        $this->assertSame(['Rose', 'Musk'], $scent->values()->pluck('name')->all());
        $this->assertFalse($scent->is_filterable);

        $this->post('/admin/attributes', ['name' => 'Scent', 'type' => 'button'])->assertSessionHasErrors('name');
        $this->put("/admin/attributes/{$scent->id}", ['name' => 'Fragrance', 'type' => 'color', 'is_filterable' => '1'])->assertSessionHasNoErrors();
        $this->post("/admin/attributes/{$scent->id}/values", ['name' => 'Oud', 'color_hex' => '#112233'])->assertSessionHasNoErrors();
        $this->assertSame('#112233', $scent->values()->firstWhere('name', 'Oud')->color_hex);
        $this->post("/admin/attributes/{$scent->id}/values", ['name' => 'oud'])->assertSessionHasErrorsIn('value', ['name']);
        $this->get('/admin/attributes')->assertOk()->assertSee('Fragrance');
        $this->get("/admin/attributes/{$scent->id}/edit")->assertOk();
        $this->delete("/admin/attributes/{$scent->id}")->assertSessionHas('status');
        $this->assertModelMissing($scent);
    }

    public function test_used_attributes_and_values_are_protected(): void
    {
        $product = $this->mug();

        $this->delete("/admin/attributes/{$this->material->id}")->assertSessionHasErrors('attribute');
        $this->delete('/admin/attributes/values/'.$this->material->values()->first()->id)->assertSessionHasErrors('value');

        $own = $product->productAttributes()->firstWhere('name', 'Print');
        $this->get("/admin/attributes/{$own->id}/edit")->assertNotFound();
        $this->actingAs(User::factory()->moderator()->create())->get('/admin/attributes')->assertForbidden();
    }

    public function test_one_product_cannot_take_over_another_products_own_attribute(): void
    {
        $own = $this->mug()->productAttributes()->firstWhere('name', 'Print');

        $this->saveProduct([['key' => 'a', 'options' => ['m' => 'Cotton']]], ['name' => 'Other', 'sku' => 'OTHER', 'attribute_rows' => json_encode([
            ['key' => 'm', 'id' => $this->material->id, 'name' => 'Material', 'values' => ['Cotton'], 'is_variation' => true],
            ['key' => 'p', 'id' => $own->id, 'name' => 'Stolen', 'values' => ['Logo']],
        ])])->assertSessionHasNoErrors();

        $this->assertSame('Print', $own->refresh()->name);
        $this->assertSame(1, Product::query()->firstWhere('sku', 'OTHER')->productAttributes()->count());
    }

    public function test_form_opens_for_both_types_and_after_an_error(): void
    {
        $product = $this->mug();
        $this->actingAs($this->admin);

        $this->get("/admin/products/{$product->slug}/edit")->assertOk()->assertSee('Generate all variations');
        $this->get('/admin/products?type=variable')->assertOk()->assertSee('2 variations');
        $this->from("/admin/products/{$product->slug}/edit")->followingRedirects()->put("/admin/products/{$product->slug}", ['type' => 'variable', 'attribute_rows' => json_encode([['key' => 'z', 'name' => 'Kept after error', 'values' => ['One']]]), 'variant_rows' => '[]'])->assertOk()->assertSee('Kept after error');
    }
}
