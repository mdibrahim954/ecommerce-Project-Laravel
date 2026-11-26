<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $hasReceivedProduct = $request->user()->orders()
            ->where('status', OrderStatus::Delivered)
            ->whereHas('items', fn (Builder $item) => $item->where('product_id', $product->id))
            ->exists();

        if (! $hasReceivedProduct) {
            throw ValidationException::withMessages(['body' => 'You can review this product once your order is delivered.']);
        }

        abort_if($product->vendor_id !== null && $product->vendor_id === $request->user()->vendor?->id, 403, 'You cannot review your own products.');

        $product->reviews()->updateOrCreate(['user_id' => $request->user()->id], [...$data, 'is_approved' => false]);

        return back()->with('status', 'Review sent. It appears here once we approve it.');
    }
}
