<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.wishlist', [
            'products' => $request->user()->wishlist()->active()->forCard()->latest('wishlists.id')->paginate(12),
        ]);
    }

    public function toggle(Request $request, Product $product): JsonResponse
    {
        $changes = $request->user()->wishlist()->toggle($product->id);
        $isSaved = $changes['attached'] !== [];

        return response()->json([
            'saved' => $isSaved,
            'message' => $isSaved ? 'Saved to wishlist' : 'Removed from wishlist',
        ]);
    }
}
