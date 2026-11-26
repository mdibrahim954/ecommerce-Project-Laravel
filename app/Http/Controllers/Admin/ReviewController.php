<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        return view('admin.reviews.index', [
            'reviews' => Review::query()->with(['product.images', 'user'])->orderBy('is_approved')->latest('id')->paginate(15),
        ]);
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $review->update(['is_approved' => $request->boolean('is_approved')]);

        return back()->with('status', $review->is_approved ? 'Review approved.' : 'Review hidden.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('status', 'Review deleted.');
    }
}
