<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShopController extends Controller
{
    public function __construct(private ProductCatalog $catalog) {}

    public function index(Request $request): View
    {
        return $this->archive($request, 'All products');
    }

    public function newIn(Request $request): View
    {
        return $this->archive($request, 'New in', collection: 'new', layout: 'topbar');
    }

    public function sale(Request $request): View
    {
        return $this->archive($request, 'Sale', collection: 'sale');
    }

    public function search(Request $request): View
    {
        return $this->archive($request, 'Search');
    }

    public function category(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        return $this->archive($request, $category->name, $category, layout: $category->layout);
    }

    public function suggest(Request $request): JsonResponse
    {
        $search = $this->catalog->filtersFrom($request)['q'];

        if (mb_strlen($search) < 2) {
            return response()->json([]);
        }

        $products = $this->catalog->base(null, null, $search)->forCard()->limit(6)->get();

        return response()->json($products->map(fn (Product $product): array => [
            'name' => $product->name,
            'url' => route('product.show', $product),
            'image' => $product->imageUrl(160),
            'price' => $product->priceLabel(),
            'category' => $product->category->name,
        ]));
    }

    private function archive(Request $request, string $title, ?Category $category = null, ?string $collection = null, string $layout = 'sidebar'): View
    {
        $filters = $this->catalog->filtersFrom($request);
        $base = $this->catalog->base($category, $collection, $filters['q']);
        $isTopbar = $layout === 'topbar';

        return view($isTopbar ? 'shop.archive-topbar' : 'shop.archive-sidebar', [
            'title' => $title,
            'category' => $category?->loadMissing('parent'),
            'filters' => $filters,
            'facets' => $this->catalog->facets($base),
            'products' => $this->catalog->paginate($base, $filters, $isTopbar ? 16 : 12),
        ]);
    }
}
