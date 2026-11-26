<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('shop.home', [
            'slides' => Banner::query()->at('hero')->get(),
            'promos' => Banner::query()->at('promo')->limit(2)->get(),
            'looks' => Banner::query()->at('look')->limit(8)->get(),
            'circles' => Category::query()->active()->where('is_featured', true)->orderBy('sort_order')->limit(12)->get(),
            'saleProducts' => Product::query()->active()->onSale()->forCard()->orderByDesc('discount_percent')->limit(8)->get(),
            'trending' => Product::query()->active()->forCard()->orderByDesc('sold_count')->limit(8)->get(),
            'tabs' => $this->newInTabs(),
        ]);
    }

    /**
     * New products for each top-level category that has any.
     *
     * @return list<array{category: Category, products: Collection<int, Product>}>
     */
    private function newInTabs(): array
    {
        return Category::query()
            ->active()
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->limit(5)
            ->get()
            ->map(fn (Category $category): array => [
                'category' => $category,
                'products' => Product::query()
                    ->active()
                    ->whereIn('category_id', $category->treeIds())
                    ->where('is_new', true)
                    ->forCard()
                    ->latest()
                    ->limit(4)
                    ->get(),
            ])
            ->filter(fn (array $tab): bool => $tab['products']->isNotEmpty())
            ->values()
            ->all();
    }
}
