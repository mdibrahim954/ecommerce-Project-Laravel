<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Support\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        $product = Product::factory()->create($attributes);
        ProductVariant::factory()->for($product)->create();
        $product->images()->create(['path' => 'https://images.unsplash.com/photo-1', 'alt' => 'Red silk saree']);

        return $product;
    }

    /** @return list<array<string, mixed>> */
    private function schemas(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

        return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
    }

    public function test_product_page_has_meta_tags_and_product_schema(): void
    {
        $product = $this->product(['name' => 'Tom & "Jerry" Tee', 'price' => 1000, 'sale_price' => 800, 'meta_title' => 'Best Tee', 'meta_description' => 'Soft </script> cotton']);
        Review::factory()->for($product)->create(['rating' => 5]);

        $html = $this->get(route('product.show', ['product' => $product, 'size' => 'M']))->assertOk()
            ->assertSee('<title>Best Tee – NShop</title>', false)
            ->assertSee('<link rel="canonical" href="'.route('product.show', $product).'">', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('alt="Red silk saree"', false)
            ->assertSee('imagesrcset=', false)
            ->getContent();

        $schema = collect($this->schemas($html))->firstWhere('@type', 'Product');
        $this->assertSame('Tom & "Jerry" Tee', $schema['name']);
        $this->assertSame([800, 'BDT', 'https://schema.org/InStock'], [$schema['offers']['price'], $schema['offers']['priceCurrency'], $schema['offers']['availability']]);
        $this->assertEquals(5, $schema['aggregateRating']['ratingValue']);
        $this->assertNotNull(collect($this->schemas($html))->firstWhere('@type', 'BreadcrumbList'));
    }

    public function test_every_public_page_has_one_heading_a_description_and_a_canonical(): void
    {
        $product = $this->product();
        $topbar = Category::factory()->create(['layout' => 'topbar']);
        $page = Page::query()->create(['title' => 'About', 'slug' => 'about', 'body' => 'We make clothes.', 'is_active' => true]);

        foreach ([route('home'), route('shop'), route('category.show', $topbar), route('category.show', $product->category), route('product.show', $product), route('page.show', $page), route('contact'), route('track')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), "h1 on {$url}");
            $this->assertSame(1, preg_match_all('/<link rel="canonical" href="[^"]+">/', $html), "canonical on {$url}");
            $this->assertMatchesRegularExpression('/<meta name="description" content="[^"]{10,}">/', $html, "description on {$url}");
            $this->assertNotEmpty($this->schemas($html));
        }
    }

    public function test_thin_and_private_pages_are_kept_out_of_search(): void
    {
        $this->product();

        foreach (['/shop?sort=price_asc', '/search?q=x', '/cart', '/login'] as $url) {
            $this->get($url)->assertSee('content="noindex', false);
        }

        $this->get('/shop')->assertSee('content="index, follow', false);
        $this->get('/shop?page=1')->assertSee('content="index, follow', false);
    }

    public function test_sitemap_lists_only_visible_addresses(): void
    {
        $visible = $this->product();
        $hidden = Product::factory()->hidden()->create();

        $response = $this->get('/sitemap.xml')->assertOk()->assertSee(route('product.show', $visible))->assertSee(route('category.show', $visible->category))->assertDontSee(route('product.show', $hidden));
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $this->assertNotFalse(simplexml_load_string($response->getContent()));
    }

    public function test_robots_and_manifest(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee(route('sitemap'));
        $this->get('/site.webmanifest')->assertOk()->assertJsonPath('name', 'NShop');
    }

    public function test_renamed_addresses_redirect_permanently(): void
    {
        $product = $this->product(['slug' => 'old-name']);
        $product->update(['slug' => 'middle-name']);
        $product->update(['slug' => 'new-name']);

        $this->get('/product/old-name')->assertMovedPermanently()->assertRedirect('/product/new-name');
        $this->get('/product/middle-name')->assertRedirect('/product/new-name');
        $this->get('/product/never-was')->assertNotFound();

        Product::factory()->create(['slug' => 'old-name']);
        $this->get('/product/old-name')->assertOk();
    }

    public function test_admin_can_edit_seo_fields(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->put('/admin/settings', [...Setting::DEFAULTS, 'meta_title' => 'Fashion in Dhaka', 'google_verification' => 'abc_123'])->assertSessionHasNoErrors();
        $this->put('/admin/settings', [...Setting::DEFAULTS, 'google_analytics_id' => '"><script>'])->assertSessionHasErrors('google_analytics_id');
        $this->get('/')->assertSee('<title>Fashion in Dhaka</title>', false)->assertSee('content="abc_123"', false);

        $this->post('/admin/categories', ['name' => 'Shawls', 'layout' => 'topbar', 'is_active' => '1', 'meta_title' => 'Warm shawls'])->assertSessionHasNoErrors();
        $this->get('/category/shawls')->assertSee('<title>Warm shawls – NShop</title>', false);
    }

    public function test_uploads_become_resized_webp(): void
    {
        Storage::fake('public');

        $path = Media::store(UploadedFile::fake()->image('big.jpg', 3000, 1500), 'products');

        $this->assertStringEndsWith('.webp', $path);
        $this->assertSame([1920, 960], array_slice(getimagesize(Storage::disk('public')->path($path)), 0, 2));
    }
}
