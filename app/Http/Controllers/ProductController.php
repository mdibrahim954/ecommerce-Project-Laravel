<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(Product $product): View
    {
        $product->load(['images', 'variants.values', 'variants.image', 'category.parent', 'approvedReviews.user', 'productAttributes', 'attributeValues', 'vendor']);
        abort_unless($product->isVisible(), 404);

        $siblings = Product::query()->active()->where('category_id', $product->category_id);

        return view('shop.product', [
            'product' => $product,
            'previous' => (clone $siblings)->where('id', '<', $product->id)->orderByDesc('id')->first(),
            'next' => (clone $siblings)->where('id', '>', $product->id)->orderBy('id')->first(),
            'related' => Product::query()
                ->active()
                ->forCard()
                ->whereKeyNot($product->id)
                ->whereIn('category_id', ($product->category->parent ?? $product->category)->treeIds())
                ->orderByRaw('category_id = ? DESC', [$product->category_id])
                ->orderByDesc('sold_count')
                ->limit(8)
                ->get(),
            'rating' => round((float) $product->approvedReviews->avg('rating'), 1),
            'ownReview' => Auth::user()?->reviews()->firstWhere('product_id', $product->id),
        ]);
    }
}
