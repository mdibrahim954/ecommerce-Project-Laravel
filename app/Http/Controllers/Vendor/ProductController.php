<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Concerns\ManagesProducts;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Requests\VendorProductRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ManagesProducts;

    public function index(Request $request): View
    {
        return $this->listView($request);
    }

    public function create(): View
    {
        return $this->formView($this->emptyProduct());
    }

    public function store(VendorProductRequest $request): RedirectResponse
    {
        $product = $this->persist($request, new Product);

        return redirect()->route('vendor.products.edit', $product)->with('status', $product->approval === 'approved' ? 'Product created.' : 'Product sent for review. It goes live once approved.');
    }

    public function edit(Product $product): View
    {
        $this->authorizeProduct($product);

        return $this->formView($this->loadForForm($product));
    }

    public function update(VendorProductRequest $request, Product $product): RedirectResponse
    {
        $this->persist($request, $product);

        return redirect()->route('vendor.products.edit', $product)->with('status', $product->approval === 'pending' ? 'Product saved and sent for review.' : 'Product saved.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->authorizeProduct($product);
        $product->delete();

        return redirect()->route('vendor.products.index')->with('status', "{$product->name} deleted.");
    }

    public function destroyImage(ProductImage $image): RedirectResponse
    {
        $this->authorizeProduct($image->product);
        Media::delete($image->path);
        $image->delete();

        return back()->with('status', 'Image removed.');
    }

    protected function area(): string
    {
        return 'vendor';
    }

    /** @return Builder<Product> */
    protected function products(): Builder
    {
        return Product::query()->where('vendor_id', Auth::user()->vendor->id);
    }

    /** @return array<string, mixed> */
    protected function ownColumns(ProductRequest $request, Product $product): array
    {
        $isApproved = $product->exists ? $product->approval === 'approved' : setting('vendor_product_auto_approve') === '1';

        return [
            'vendor_id' => Auth::user()->vendor->id,
            'approval' => $isApproved ? 'approved' : 'pending',
            'approval_note' => null,
        ];
    }

    private function authorizeProduct(?Product $product): void
    {
        abort_unless($product !== null && $product->vendor_id === Auth::user()->vendor->id, 404);
    }
}
