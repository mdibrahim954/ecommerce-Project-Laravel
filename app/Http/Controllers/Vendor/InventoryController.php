<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Admin\InventoryController as BaseController;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class InventoryController extends BaseController
{
    protected function area(): string
    {
        return 'vendor';
    }

    /** @return Builder<ProductVariant> */
    protected function variants(): Builder
    {
        return ProductVariant::query()->whereHas('product', fn (Builder $product) => $product->where('vendor_id', Auth::user()->vendor->id));
    }

    protected function authorizeVariant(ProductVariant $variant): void
    {
        abort_unless($variant->product?->vendor_id === Auth::user()->vendor->id, 404);
    }
}
