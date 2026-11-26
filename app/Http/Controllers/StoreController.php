<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Services\ProductCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function __construct(private ProductCatalog $catalog) {}

    public function index(): View
    {
        abort_unless(setting('marketplace_enabled') === '1', 404);

        return view('shop.stores', [
            'vendors' => Vendor::query()->approved()->withCount(['products' => fn (Builder $product) => $product->active()])->withAvg(['reviews as rating' => fn (Builder $review) => $review->where('is_approved', true)], 'rating')->orderBy('name')->paginate(18),
        ]);
    }

    public function show(Request $request, Vendor $vendor): View
    {
        abort_unless($vendor->isApproved() && setting('marketplace_enabled') === '1', 404);
        $filters = $this->catalog->filtersFrom($request);
        $base = $this->catalog->base(null, null, $filters['q'])->where('products.vendor_id', $vendor->id);

        return view('shop.archive-sidebar', [
            'title' => $vendor->name,
            'category' => null,
            'vendor' => $vendor->loadAvg(['reviews as rating' => fn (Builder $review) => $review->where('is_approved', true)], 'rating')->loadCount(['reviews' => fn (Builder $review) => $review->where('is_approved', true)]),
            'filters' => $filters,
            'facets' => $this->catalog->facets($base),
            'products' => $this->catalog->paginate($base, $filters, 12),
        ]);
    }
}
