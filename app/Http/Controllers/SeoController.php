<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $products = Product::query()->active()->with('images')->latest('updated_at')->limit(45000)->get();
        $newest = $products->first()?->updated_at;

        $urls = [
            ['loc' => route('home'), 'lastmod' => $newest, 'priority' => '1.0'],
            ['loc' => route('shop'), 'lastmod' => $newest, 'priority' => '0.8'],
            ['loc' => route('new-in'), 'lastmod' => $newest, 'priority' => '0.8'],
            ['loc' => route('sale'), 'lastmod' => $newest, 'priority' => '0.8'],
            ['loc' => route('contact'), 'lastmod' => null, 'priority' => '0.4'],
        ];

        foreach (Category::query()->active()->get() as $category) {
            $urls[] = ['loc' => route('category.show', $category), 'lastmod' => $category->updated_at, 'priority' => '0.8'];
        }

        foreach ($products as $product) {
            $urls[] = ['loc' => route('product.show', $product), 'lastmod' => $product->updated_at, 'priority' => '0.7', 'images' => $product->images->map->url(1200)->all()];
        }

        if (setting('marketplace_enabled') === '1') {
            foreach (Vendor::query()->approved()->get() as $vendor) {
                $urls[] = ['loc' => route('store.show', $vendor), 'lastmod' => $vendor->updated_at, 'priority' => '0.5'];
            }
        }

        foreach (Page::query()->where('is_active', true)->get() as $page) {
            $urls[] = ['loc' => route('page.show', $page), 'lastmod' => $page->updated_at, 'priority' => '0.3'];
        }

        return response()->view('seo.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /seller',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /search',
            'Disallow: /*?*sort=',
            'Disallow: /*?*min=',
            'Disallow: /*?*max=',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => setting('store_name'),
            'short_name' => setting('store_name'),
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#6c3ce9',
            'icons' => [
                ['src' => asset('images/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => asset('images/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }
}
