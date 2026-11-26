<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, string>  $options
     */
    private function product(array $attributes = [], array $options = []): Product
    {
        $product = Product::factory()->create($attributes);
        ProductVariant::factory()->for($product)->withOptions($options)->create();

        return $product;
    }

    /** @return list<array{string}> */
    public static function publicPages(): array
    {
        return [['/'], ['/shop'], ['/sale'], ['/new-in'], ['/search?q=x'], ['/cart'], ['/track-order'], ['/contact'], ['/login'], ['/register'], ['/forgot-password']];
    }

    #[DataProvider('publicPages')]
    public function test_public_pages_open(string $url): void
    {
        $this->product(['is_new' => true, 'sale_price' => 700]);
        $this->product(['is_new' => true]);
        Banner::query()->create(['position' => 'hero', 'title' => 'Winter', 'image' => 'a.jpg', 'is_active' => true]);

        $this->get($url)->assertOk();
    }

    public function test_both_archive_layouts_list_products_of_child_categories(): void
    {
        foreach (['sidebar', 'topbar'] as $layout) {
            $parent = Category::factory()->create(['layout' => $layout]);
            $child = Category::factory()->create(['parent_id' => $parent->id]);
            $product = $this->product(['category_id' => $child->id]);

            $this->get(route('category.show', $parent))->assertOk()->assertViewIs("shop.archive-{$layout}")->assertSee($product->name);
        }
    }

    public function test_filters_narrow_the_list_by_effective_price_size_and_color(): void
    {
        $cheap = $this->product(['price' => 2000, 'sale_price' => 500], ['Size' => 'S', 'Color' => 'Red']);
        $dear = $this->product(['price' => 1500], ['Size' => 'L', 'Color' => 'Blue']);

        $this->get('/shop?max=600')->assertSee($cheap->name)->assertDontSee($dear->name);
        $this->get('/shop?attr[size][]=l')->assertSee($dear->name)->assertDontSee($cheap->name);
        $this->get('/shop?attr[color][]=red')->assertSee($cheap->name)->assertDontSee($dear->name);
        $this->get('/shop?sort=price_asc')->assertSeeInOrder([$cheap->name, $dear->name]);
    }

    public function test_malformed_filters_are_ignored(): void
    {
        $product = $this->product();

        $this->get('/shop?min=abc&sort[]=x&q[]=y&attr=M&attr[x][y][]=z')->assertOk()->assertSee($product->name);
    }

    public function test_search_finds_products_and_suggests_them(): void
    {
        $product = $this->product(['name' => 'Emerald Saree']);
        $other = $this->product(['name' => 'Canvas Shoes']);

        $this->get('/search?q=emerald')->assertSee($product->name)->assertDontSee($other->name);
        $this->getJson('/search/suggest?q=emer')->assertOk()->assertJsonCount(1)->assertJsonPath('0.name', 'Emerald Saree');
    }

    public function test_product_page_shows_approved_reviews_only(): void
    {
        $product = $this->product();
        Review::factory()->for($product)->create(['body' => 'Lovely fabric']);
        Review::factory()->for($product)->create(['body' => 'Hidden words', 'is_approved' => false]);

        $this->get(route('product.show', $product))->assertOk()->assertSee('Lovely fabric')->assertDontSee('Hidden words');
    }

    public function test_hidden_products_and_categories_are_not_found(): void
    {
        $hidden = $this->product(['is_active' => false]);
        $inHiddenCategory = $this->product(['category_id' => Category::factory()->create(['is_active' => false])->id]);

        $this->get(route('product.show', $hidden))->assertNotFound();
        $this->get(route('product.show', $inHiddenCategory))->assertNotFound();
        $this->get(route('category.show', $inHiddenCategory->category))->assertNotFound();
        $this->get('/shop')->assertDontSee($hidden->name)->assertDontSee($inHiddenCategory->name);
    }

    public function test_newsletter_and_contact_forms_store_what_is_sent(): void
    {
        $this->post('/newsletter', ['newsletter_email' => 'A@Example.com', 'consent' => '1'])->assertSessionHas('status');
        $this->assertDatabaseHas('subscribers', ['email' => 'a@example.com']);

        $this->post('/contact', ['name' => 'A', 'email' => 'a@example.com', 'subject' => 'Hi', 'message' => 'Hello'])->assertSessionHas('status');
        $this->assertDatabaseHas('contact_messages', ['subject' => 'Hi']);
    }
}
